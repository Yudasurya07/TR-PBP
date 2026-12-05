<?php

namespace App\Http\Controllers\Api;

use App\Services\DokuCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DokuPaymentController extends AcademicRecordApiController
{
    public function callback(Request $request, DokuCheckoutService $gateway): JsonResponse
    {
        $gateway->handleNotification($request);

        return response()->json(['message' => 'Notifikasi DOKU diterima.']);
    }

    public function reconcile(int $paymentId, DokuCheckoutService $gateway): JsonResponse
    {
        $payment = $this->collection('pembayaran')->where('id_pembayaran', $paymentId)->firstOrFail();

        return response()->json([
            'message' => 'Status DOKU berhasil diperiksa.',
            'status' => $gateway->reconcile($payment),
        ]);
    }
}
