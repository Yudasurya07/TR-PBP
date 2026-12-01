<?php

namespace App\Services;

use App\Models\AcademicRecord;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class DemoPaymentInstructions
{
    public function forInvoice(AcademicRecord $invoice, AcademicRecord $student, int $amount): array
    {
        $virtualAccount = config('payment.demo.virtual_account_prefix')
            .str_pad((string) $invoice->id_tagihan, 12, '0', STR_PAD_LEFT);
        $payload = implode('|', [
            'SIMULASI SIAKAD',
            'INVOICE:'.$invoice->no_invoice,
            'NIM:'.$student->nim,
            'VA:'.$virtualAccount,
            'JUMLAH:'.$amount,
        ]);
        $qrCode = new QrCode(
            data: $payload,
            encoding: new Encoding('ISO-8859-1'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 220,
            margin: 8,
        );

        return [
            'bank_name' => config('payment.demo.bank_name'),
            'account_name' => config('payment.demo.account_name'),
            'account_number' => config('payment.demo.account_number'),
            'virtual_account' => $virtualAccount,
            'qr_data_uri' => (new PngWriter)->write($qrCode)->getDataUri(),
        ];
    }
}
