<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Services\DemoPaymentInstructions;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PaymentInvoiceController extends Controller
{
    public function download(Request $request, int $invoiceId): Response
    {
        $user = $request->attributes->get('academic_user');
        abort_unless($user?->role === 'mahasiswa', 403, 'Nota hanya tersedia untuk mahasiswa.');

        $student = $this->collection('mahasiswa')->where('id_user', $user->id_user)->firstOrFail();
        $invoice = $this->collection('tagihan_kuliah')
            ->where('id_tagihan', $invoiceId)
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->firstOrFail();
        $payments = $this->collection('pembayaran')
            ->where('id_tagihan', $invoice->id_tagihan)
            ->orderBy('id_pembayaran')
            ->get();
        $paidAmount = $this->sumPayments($payments, 'valid');
        $pendingAmount = $this->sumPayments($payments, 'pending');
        $remainingAmount = max((int) $invoice->nominal_tagihan - $paidAmount - $pendingAmount, 0);
        $paymentInstructions = app(DemoPaymentInstructions::class)
            ->forInvoice($invoice, $student, $remainingAmount);

        $pdf = new Dompdf(['isRemoteEnabled' => false]);
        $pdf->loadHtml(view('payments.invoice', [
            'student' => $student,
            'invoice' => $invoice,
            'payments' => $payments,
            'paidAmount' => $paidAmount,
            'pendingAmount' => $pendingAmount,
            'remainingAmount' => $remainingAmount,
            'paymentInstructions' => $paymentInstructions,
        ])->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.Str::slug('nota-'.$invoice->no_invoice).'.pdf"',
        ]);
    }

    private function sumPayments(Collection $payments, string $status): int
    {
        return (int) $payments
            ->where('status_verifikasi', $status)
            ->sum(fn (AcademicRecord $payment) => (int) $payment->jumlah_bayar);
    }

    private function collection(string $name): AcademicRecord
    {
        return (new AcademicRecord)->setTable($name);
    }
}
