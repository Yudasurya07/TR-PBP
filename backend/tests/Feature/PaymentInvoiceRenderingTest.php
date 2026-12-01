<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Services\DemoPaymentInstructions;
use Dompdf\Dompdf;
use Tests\TestCase;

class PaymentInvoiceRenderingTest extends TestCase
{
    public function test_demo_payment_qr_and_invoice_render_as_downloadable_pdf(): void
    {
        $invoice = new AcademicRecord([
            'id_tagihan' => 17,
            'no_invoice' => 'INV/2026/0017',
            'nominal_tagihan' => 4500000,
            'batas_pembayaran' => '2026-12-10',
            'status_bayar' => 'cicilan',
        ]);
        $student = new AcademicRecord([
            'nim' => '20260017',
            'nama_lengkap' => 'Mahasiswa Demo',
        ]);
        $paymentInstructions = app(DemoPaymentInstructions::class)
            ->forInvoice($invoice, $student, 2000000);

        $qrImage = base64_decode(substr($paymentInstructions['qr_data_uri'], strlen('data:image/png;base64,')), true);
        $this->assertIsString($qrImage);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($qrImage, 0, 8));

        $html = view('payments.invoice', [
            'student' => $student,
            'invoice' => $invoice,
            'payments' => collect(),
            'paidAmount' => 1500000,
            'pendingAmount' => 1000000,
            'remainingAmount' => 2000000,
            'paymentInstructions' => $paymentInstructions,
        ])->render();
        $pdf = new Dompdf(['isRemoteEnabled' => false]);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        $contents = $pdf->output();

        $this->assertStringStartsWith('%PDF-', $contents);
        $this->assertGreaterThan(1000, strlen($contents));
    }
}
