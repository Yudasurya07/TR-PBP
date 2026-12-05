<?php

namespace App\Livewire\Payments;

use App\Exceptions\DokuGatewayException;
use App\Models\AcademicRecord;
use App\Services\AuditLogger;
use App\Services\DokuCheckoutService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AdminPaymentReviewPage extends Component
{
    public array $rejectionReasons = [];

    public function mount(): void
    {
        abort_unless($this->isAdmin(), 403);
    }

    public function verify(int $paymentId): void
    {
        abort_unless($this->isAdmin(), 403);
        $payment = $this->collection('pembayaran')->where('id_pembayaran', $paymentId)->first();

        if (! $payment || $payment->status_verifikasi !== 'pending') {
            $this->addError('verification', 'Pembayaran tidak ditemukan atau sudah diproses.');

            return;
        }
        abort_if($payment->gateway_provider === 'doku', 409, 'Pembayaran DOKU hanya dapat diselesaikan melalui notifikasi gateway.');

        $before = ['status_verifikasi' => $payment->status_verifikasi, 'catatan_verifikasi' => $payment->catatan_verifikasi];
        $payment->status_verifikasi = 'valid';
        $payment->save();
        app(AuditLogger::class)->record(request(), 'verified', 'pembayaran', $paymentId, $before, [
            'status_verifikasi' => $payment->status_verifikasi,
            'catatan_verifikasi' => $payment->catatan_verifikasi,
        ]);
        $this->syncInvoiceStatus((int) $payment->id_tagihan);

        session()->flash('success', 'Pembayaran berhasil diverifikasi. Status tagihan telah diperbarui.');
    }

    public function reject(int $paymentId): void
    {
        abort_unless($this->isAdmin(), 403);
        $payment = $this->collection('pembayaran')->where('id_pembayaran', $paymentId)->first();

        if (! $payment || $payment->status_verifikasi !== 'pending') {
            $this->addError('verification', 'Pembayaran tidak ditemukan atau sudah diproses.');

            return;
        }
        abort_if($payment->gateway_provider === 'doku', 409, 'Pembayaran DOKU tidak dapat ditolak secara manual.');

        $reasonKey = "rejectionReasons.{$paymentId}";
        $validated = $this->validate([
            $reasonKey => ['required', 'string', 'max:500'],
        ], [
            "{$reasonKey}.required" => 'Alasan penolakan wajib diisi.',
            "{$reasonKey}.max" => 'Alasan penolakan tidak boleh lebih dari 500 karakter.',
        ]);

        $before = ['status_verifikasi' => $payment->status_verifikasi, 'catatan_verifikasi' => $payment->catatan_verifikasi];
        $payment->status_verifikasi = 'ditolak';
        $payment->catatan_verifikasi = trim($validated['rejectionReasons'][$paymentId]);
        $payment->save();
        app(AuditLogger::class)->record(request(), 'rejected', 'pembayaran', $paymentId, $before, [
            'status_verifikasi' => $payment->status_verifikasi,
            'catatan_verifikasi' => $payment->catatan_verifikasi,
        ]);
        unset($this->rejectionReasons[$paymentId]);

        session()->flash('success', 'Pengajuan pembayaran ditolak. Alasan penolakan dapat dilihat mahasiswa.');
    }

    public function reconcile(int $paymentId): void
    {
        abort_unless($this->isAdmin(), 403);
        $payment = $this->collection('pembayaran')->where('id_pembayaran', $paymentId)->firstOrFail();

        try {
            $status = app(DokuCheckoutService::class)->reconcile($payment);
            session()->flash('success', "Status transaksi DOKU: {$status}.");
        } catch (DokuGatewayException $exception) {
            $this->addError('verification', $exception->getMessage());
        }
    }

    public function render()
    {
        abort_unless($this->isAdmin(), 403);

        $payments = $this->collection('pembayaran')->orderByDesc('id_pembayaran')->limit(100)->get();
        $rows = $payments->map(function (AcademicRecord $payment) {
            $invoice = $this->collection('tagihan_kuliah')->where('id_tagihan', $payment->id_tagihan)->first();
            $student = $invoice
                ? $this->collection('mahasiswa')->where('id_mahasiswa', $invoice->id_mahasiswa)->first()
                : null;

            return [
                'payment' => $payment,
                'invoice' => $invoice,
                'student' => $student,
            ];
        });

        return view('livewire.payments.admin-payment-review-page', [
            'pendingPayments' => $rows->filter(fn (array $row) => in_array($row['payment']->status_verifikasi, ['pending', 'pending_gateway'], true))->values(),
            'paymentHistory' => $rows->reject(fn (array $row) => in_array($row['payment']->status_verifikasi, ['pending', 'pending_gateway'], true))->values(),
        ])->layout('layouts.payments', ['title' => 'Verifikasi pembayaran']);
    }

    private function syncInvoiceStatus(int $invoiceId): void
    {
        $invoice = $this->collection('tagihan_kuliah')->where('id_tagihan', $invoiceId)->first();

        if (! $invoice) {
            $this->addError('verification', 'Tagihan terkait pembayaran tidak ditemukan.');

            return;
        }

        $paid = $this->collection('pembayaran')
            ->where('id_tagihan', $invoiceId)
            ->where('status_verifikasi', 'valid')
            ->get()
            ->sum(fn (AcademicRecord $payment) => (int) $payment->jumlah_bayar);
        $before = ['status_bayar' => $invoice->status_bayar];
        $invoice->status_bayar = $paid >= (int) $invoice->nominal_tagihan
            ? 'lunas'
            : ($paid > 0 ? 'cicilan' : 'belum_lunas');
        $invoice->save();
        app(AuditLogger::class)->record(request(), 'updated', 'tagihan_kuliah', $invoiceId, $before, [
            'status_bayar' => $invoice->status_bayar,
        ]);
    }

    private function collection(string $name): AcademicRecord
    {
        return (new AcademicRecord)->setTable($name);
    }

    private function isAdmin(): bool
    {
        $user = Auth::user() ?? request()->attributes->get('academic_user');

        return $user?->role === 'admin';
    }
}
