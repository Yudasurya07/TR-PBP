<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
    public function download(Request $request, int $paymentId): StreamedResponse
    {
        abort_unless($request->attributes->get('academic_user')?->role === 'admin', 403);

        $payment = (new AcademicRecord)->setTable('pembayaran')
            ->where('id_pembayaran', $paymentId)
            ->firstOrFail();
        $path = $payment->bukti_bayar;

        abort_unless(
            is_string($path) && Str::startsWith($path, 'payment-proofs/') && ! Str::contains($path, '..'),
            404,
            'Bukti pembayaran tidak ditemukan.',
        );
        abort_unless(Storage::disk('local')->exists($path), 404, 'Berkas bukti pembayaran tidak ditemukan.');

        return Storage::disk('local')->download($path, basename($path));
    }
}
