<?php

namespace App\Livewire\Payments;

use App\Exceptions\DokuGatewayException;
use App\Models\AcademicRecord;
use App\Services\DemoPaymentInstructions;
use App\Services\DokuCheckoutService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class StudentPaymentPage extends Component
{
    use WithFileUploads;

    public string $selectedInvoiceId = '';

    public string $amount = '';

    public string $method = 'Transfer';

    public $proof = null;

    public function mount(): void
    {
        $student = $this->student();
        abort_unless($student, 404, 'Profil mahasiswa belum tersedia.');

        $invoice = $this->collection('tagihan_kuliah')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->orderByDesc('id_tagihan')
            ->first();

        if ($invoice) {
            $this->selectedInvoiceId = (string) $invoice->id_tagihan;
            $this->amount = (string) $this->amountForInvoice($invoice);
        }
    }

    public function updatedSelectedInvoiceId(): void
    {
        $invoice = $this->selectedInvoice();
        $this->amount = $invoice ? (string) $this->amountForInvoice($invoice) : '';
        $this->resetValidation();
    }

    public function submit(): void
    {
        $validated = $this->validate([
            'selectedInvoiceId' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', 'in:Transfer,VA,Tunai'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.config('payment.maximum_proof_size_kb')],
        ]);

        if (in_array($validated['method'], ['Transfer', 'VA'], true) && ! $this->proof) {
            throw ValidationException::withMessages([
                'proof' => ['Unggah bukti pembayaran untuk mengajukan pembayaran.'],
            ]);
        }

        $invoice = $this->selectedInvoice();

        if (! $invoice) {
            throw ValidationException::withMessages([
                'selectedInvoiceId' => ['Tagihan tidak ditemukan.'],
            ]);
        }

        $balance = $this->balanceFor($invoice);

        if ((int) $validated['amount'] > $balance) {
            throw ValidationException::withMessages([
                'amount' => ['Jumlah pembayaran melebihi sisa tagihan sebesar Rp '.number_format($balance, 0, ',', '.').'.'],
            ]);
        }

        if ($balance < 1) {
            throw ValidationException::withMessages([
                'amount' => ['Tagihan ini sudah lunas.'],
            ]);
        }

        $proofPath = $this->proof?->store('payment-proofs', 'local');

        if ($this->proof && ! $proofPath) {
            throw new \RuntimeException('Bukti pembayaran gagal disimpan. Silakan coba kembali.');
        }

        try {
            $collection = $this->collection('pembayaran');
            $nextId = ((int) $collection->max('id_pembayaran')) + 1;
            $collection->create([
                'id_pembayaran' => $nextId,
                'id_tagihan' => $invoice->id_tagihan,
                'tgl_bayar' => now()->toDateTimeString(),
                'jumlah_bayar' => (int) $validated['amount'],
                'metode_bayar' => $validated['method'],
                'bukti_bayar' => $proofPath,
                'status_verifikasi' => 'pending',
            ]);
        } catch (Throwable $exception) {
            if ($proofPath) {
                Storage::disk('local')->delete($proofPath);
            }

            throw $exception;
        }

        $this->reset('proof');
        $this->method = 'Transfer';
        $this->amount = (string) $this->balanceFor($invoice);
        session()->flash('success', 'Pengajuan pembayaran berhasil dikirim dan menunggu verifikasi.');
    }

    public function startDokuPayment(): ?RedirectResponse
    {
        $this->validate([
            'amount' => ['required', 'integer', 'min:1'],
        ]);
        $student = $this->student();
        $invoice = $this->selectedInvoice();
        abort_unless($student && $invoice, 404, 'Tagihan tidak ditemukan.');

        try {
            $url = app(DokuCheckoutService::class)->start($student, $invoice, (int) $this->amount);

            return redirect()->away($url);
        } catch (DokuGatewayException $exception) {
            $this->addError('gateway', $exception->getMessage());

            return null;
        }
    }

    public function render()
    {
        $student = $this->student();
        $invoices = $student
            ? $this->collection('tagihan_kuliah')->where('id_mahasiswa', $student->id_mahasiswa)->orderByDesc('id_tagihan')->get()
            : collect();
        $invoiceIds = $invoices->pluck('id_tagihan')->all();
        $payments = $invoiceIds
            ? $this->collection('pembayaran')->whereIn('id_tagihan', $invoiceIds)->orderByDesc('id_pembayaran')->get()
            : collect();
        $invoice = $this->selectedInvoice();
        $paymentInstructions = $invoice && $student && in_array($this->method, ['Transfer', 'VA'], true) && (int) $this->amount > 0
            ? app(DemoPaymentInstructions::class)->forInvoice($invoice, $student, (int) $this->amount)
            : null;

        return view('livewire.payments.student-payment-page', [
            'student' => $student,
            'invoices' => $invoices,
            'payments' => $payments,
            'invoice' => $invoice,
            'balance' => $invoice ? $this->balanceFor($invoice) : 0,
            'canResumeDoku' => $invoice && $payments->contains(fn (AcademicRecord $payment) => (int) $payment->id_tagihan === (int) $invoice->id_tagihan
                && $payment->gateway_provider === 'doku'
                && $payment->status_verifikasi === 'pending_gateway'),
            'paymentInstructions' => $paymentInstructions,
            'dokuEnabled' => (bool) config('services.doku.enabled'),
        ])->layout('layouts.payments', ['title' => 'Pembayaran kuliah']);
    }

    private function student(): ?AcademicRecord
    {
        $user = Auth::user() ?? request()->attributes->get('academic_user');
        abort_unless($user?->role === 'mahasiswa', 403, 'Halaman ini hanya tersedia untuk mahasiswa.');

        return $this->collection('mahasiswa')->where('id_user', $user->id_user)->first();
    }

    private function selectedInvoice(): ?AcademicRecord
    {
        $student = $this->student();

        if (! $student || $this->selectedInvoiceId === '') {
            return null;
        }

        return $this->collection('tagihan_kuliah')
            ->where('id_tagihan', (int) $this->selectedInvoiceId)
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->first();
    }

    private function balanceFor(AcademicRecord $invoice): int
    {
        $reserved = $this->collection('pembayaran')
            ->where('id_tagihan', $invoice->id_tagihan)
            ->whereIn('status_verifikasi', ['pending', 'pending_gateway', 'valid'])
            ->get()
            ->sum(fn (AcademicRecord $payment) => (int) $payment->jumlah_bayar);

        return max((int) $invoice->nominal_tagihan - $reserved, 0);
    }

    private function amountForInvoice(AcademicRecord $invoice): int
    {
        $pendingGateway = $this->collection('pembayaran')
            ->where('id_tagihan', $invoice->id_tagihan)
            ->where('gateway_provider', 'doku')
            ->where('status_verifikasi', 'pending_gateway')
            ->first();

        return $pendingGateway ? (int) $pendingGateway->jumlah_bayar : $this->balanceFor($invoice);
    }

    private function collection(string $name): AcademicRecord
    {
        return (new AcademicRecord)->setTable($name);
    }
}
