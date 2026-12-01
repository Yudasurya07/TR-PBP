<?php

namespace App\Livewire\Payments;

use App\Models\AcademicRecord;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AdminPaymentReviewPage extends Component
{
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

        $payment->status_verifikasi = 'valid';
        $payment->save();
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

        $payment->status_verifikasi = 'ditolak';
        $payment->save();

        session()->flash('success', 'Pengajuan pembayaran ditolak. Mahasiswa dapat mengajukan kembali.');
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
            'pendingPayments' => $rows->filter(fn (array $row) => $row['payment']->status_verifikasi === 'pending')->values(),
            'paymentHistory' => $rows->reject(fn (array $row) => $row['payment']->status_verifikasi === 'pending')->values(),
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
        $invoice->status_bayar = $paid >= (int) $invoice->nominal_tagihan
            ? 'lunas'
            : ($paid > 0 ? 'cicilan' : 'belum_lunas');
        $invoice->save();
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
