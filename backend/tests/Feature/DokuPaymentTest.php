<?php

namespace Tests\Feature;

use App\Exceptions\DokuGatewayException;
use App\Models\AcademicRecord;
use App\Models\User;
use App\Services\DokuCheckoutService;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DokuPaymentTest extends TestCase
{
    public function test_checkout_uses_configured_signed_endpoint_and_callback_is_idempotent(): void
    {
        $studentUser = (new User)->where('role', 'mahasiswa')->where('is_active', true)->first();
        $this->assertNotNull($studentUser);
        $student = (new AcademicRecord)->setTable('mahasiswa')->where('id_user', $studentUser->id_user)->first();
        $this->assertNotNull($student);
        $invoices = (new AcademicRecord)->setTable('tagihan_kuliah');
        $payments = (new AcademicRecord)->setTable('pembayaran');
        $invoiceId = ((int) $invoices->max('id_tagihan')) + 1;
        $reference = sprintf('SIAKAD-%d-%d', $invoiceId, ((int) $payments->max('id_pembayaran')) + 1);
        $this->configureDoku('https://api.doku.com', 'checkout.doku.com');
        $invoices->create([
            'id_tagihan' => $invoiceId,
            'id_mahasiswa' => $student->id_mahasiswa,
            'id_tahun_akademik' => 1,
            'no_invoice' => 'DOKU-TEST-'.$invoiceId,
            'nominal_tagihan' => 1000,
            'status_bayar' => 'belum_lunas',
        ]);

        Http::fake(function (ClientRequest $request) use ($reference) {
            $this->assertSame('https://api.doku.com/checkout/v1/payment', $request->url());
            $this->assertSame($reference, data_get(json_decode($request->body(), true), 'order.invoice_number'));
            $this->assertSame(
                $this->requestSignature(
                    $request->header('Client-Id')[0],
                    $request->header('Request-Id')[0],
                    $request->header('Request-Timestamp')[0],
                    '/checkout/v1/payment',
                    $request->body(),
                ),
                $request->header('Signature')[0],
            );

            return $this->signedResponse([
                'message' => ['SUCCESS'],
                'response' => [
                    'order' => ['invoice_number' => $reference, 'amount' => '1000', 'session_id' => 'session-1'],
                    'payment' => ['url' => 'https://checkout.doku.com/checkout-link-v2/session-1', 'expired_date' => '20261231120000'],
                ],
            ], $request->header('Request-Id')[0], '/checkout/v1/payment');
        });

        try {
            $url = app(DokuCheckoutService::class)->start($student, $invoices->where('id_tagihan', $invoiceId)->first(), 1000);
            $this->assertSame('https://checkout.doku.com/checkout-link-v2/session-1', $url);
            $payment = $payments->where('gateway_reference', $reference)->first();
            $this->assertNotNull($payment);
            $this->assertSame('pending_gateway', $payment->status_verifikasi);
            $this->assertSame($url, $payment->gateway_url);

            $payload = [
                'transaction' => ['status' => 'SUCCESS', 'original_request_id' => $payment->gateway_request_id],
                'order' => ['invoice_number' => $reference, 'amount' => 1000],
            ];
            $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $notificationId = (string) Str::uuid();
            $timestamp = now('UTC')->format('Y-m-d\TH:i:s\Z');
            $headers = $this->notificationHeaders($notificationId, $timestamp, '/api/payments/doku/callback', $body);

            $mismatchedPayload = $payload;
            $mismatchedPayload['transaction']['original_request_id'] = 'another-request';
            $mismatchedBody = json_encode($mismatchedPayload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $mismatchedHeaders = $this->notificationHeaders($notificationId, $timestamp, '/api/payments/doku/callback', $mismatchedBody);
            $this->call('POST', '/api/payments/doku/callback', [], [], [], $mismatchedHeaders, $mismatchedBody)->assertStatus(422);

            $this->call('POST', '/api/payments/doku/callback', [], [], [], $headers, $body)->assertOk();
            $this->call('POST', '/api/payments/doku/callback', [], [], [], $headers, $body)->assertOk();

            $this->assertSame('valid', $payments->where('gateway_reference', $reference)->first()->status_verifikasi);
            $this->assertSame('lunas', $invoices->where('id_tagihan', $invoiceId)->first()->status_bayar);

            $headers['HTTP_SIGNATURE'] = 'HMACSHA256=invalid';
            $this->call('POST', '/api/payments/doku/callback', [], [], [], $headers, $body)->assertUnauthorized();
        } finally {
            $payments->where('gateway_reference', $reference)->delete();
            $invoices->where('id_tagihan', $invoiceId)->delete();
        }
    }

    public function test_admin_status_reconciliation_verifies_signed_get_response_and_updates_invoice(): void
    {
        $studentUser = (new User)->where('role', 'mahasiswa')->where('is_active', true)->first();
        $this->assertNotNull($studentUser);
        $student = (new AcademicRecord)->setTable('mahasiswa')->where('id_user', $studentUser->id_user)->first();
        $this->assertNotNull($student);
        $invoices = (new AcademicRecord)->setTable('tagihan_kuliah');
        $payments = (new AcademicRecord)->setTable('pembayaran');
        $invoiceId = ((int) $invoices->max('id_tagihan')) + 1;
        $paymentId = ((int) $payments->max('id_pembayaran')) + 1;
        $reference = sprintf('SIAKAD-%d-%d', $invoiceId, $paymentId);
        $requestId = (string) Str::uuid();
        $this->configureDoku();
        $invoices->create([
            'id_tagihan' => $invoiceId,
            'id_mahasiswa' => $student->id_mahasiswa,
            'id_tahun_akademik' => 1,
            'no_invoice' => 'DOKU-TEST-'.$invoiceId,
            'nominal_tagihan' => 1000,
            'status_bayar' => 'belum_lunas',
        ]);
        $payments->create([
            'id_pembayaran' => $paymentId,
            'id_tagihan' => $invoiceId,
            'tgl_bayar' => now()->toDateTimeString(),
            'jumlah_bayar' => 1000,
            'metode_bayar' => 'DOKU',
            'status_verifikasi' => 'pending_gateway',
            'gateway_provider' => 'doku',
            'gateway_request_id' => $requestId,
            'gateway_reference' => $reference,
            'gateway_status' => 'PENDING',
        ]);

        Http::fake(function (ClientRequest $request) use ($reference) {
            $target = '/orders/v1/status/'.$reference;
            $this->assertSame('GET', $request->method());
            $this->assertSame('https://api-sandbox.doku.com'.$target, $request->url());
            $this->assertSame(
                $this->requestSignature(
                    $request->header('Client-Id')[0],
                    $request->header('Request-Id')[0],
                    $request->header('Request-Timestamp')[0],
                    $target,
                    null,
                ),
                $request->header('Signature')[0],
            );

            return $this->signedResponse([
                'transaction' => ['status' => 'SUCCESS'],
                'order' => ['invoice_number' => $reference, 'amount' => 1000],
            ], $request->header('Request-Id')[0], $target, false);
        });

        try {
            $payment = $payments->where('id_pembayaran', $paymentId)->first();
            $this->assertSame('valid', app(DokuCheckoutService::class)->reconcile($payment));
            $this->assertSame('valid', $payments->where('id_pembayaran', $paymentId)->first()->status_verifikasi);
            $this->assertSame('lunas', $invoices->where('id_tagihan', $invoiceId)->first()->status_bayar);
        } finally {
            $payments->where('id_pembayaran', $paymentId)->delete();
            $invoices->where('id_tagihan', $invoiceId)->delete();
        }
    }

    public function test_checkout_does_not_accept_unverified_provider_responses_or_oversized_amounts(): void
    {
        $studentUser = (new User)->where('role', 'mahasiswa')->where('is_active', true)->first();
        $this->assertNotNull($studentUser);
        $student = (new AcademicRecord)->setTable('mahasiswa')->where('id_user', $studentUser->id_user)->first();
        $this->assertNotNull($student);
        $invoices = (new AcademicRecord)->setTable('tagihan_kuliah');
        $payments = (new AcademicRecord)->setTable('pembayaran');
        $invoiceId = ((int) $invoices->max('id_tagihan')) + 1;
        $this->configureDoku();
        $invoices->create([
            'id_tagihan' => $invoiceId,
            'id_mahasiswa' => $student->id_mahasiswa,
            'id_tahun_akademik' => 1,
            'no_invoice' => 'DOKU-TEST-'.$invoiceId,
            'nominal_tagihan' => 1000,
            'status_bayar' => 'belum_lunas',
        ]);

        try {
            try {
                app(DokuCheckoutService::class)->start($student, $invoices->where('id_tagihan', $invoiceId)->first(), 1001);
                $this->fail('Overpayment should not be sent to DOKU.');
            } catch (HttpException $exception) {
                $this->assertSame(422, $exception->getStatusCode());
            }

            Http::fake([
                'https://api-sandbox.doku.com/checkout/v1/payment' => Http::response([
                    'response' => ['payment' => ['url' => 'https://example.test/checkout']],
                ], 200),
            ]);
            $this->expectException(DokuGatewayException::class);
            app(DokuCheckoutService::class)->start($student, $invoices->where('id_tagihan', $invoiceId)->first(), 1000);
        } finally {
            $payments->where('id_tagihan', $invoiceId)->delete();
            $invoices->where('id_tagihan', $invoiceId)->delete();
        }
    }

    private function configureDoku(string $baseUrl = 'https://api-sandbox.doku.com', string $checkoutHost = 'sandbox.doku.com'): void
    {
        config([
            'services.doku.enabled' => true,
            'services.doku.client_id' => 'MCH-TEST-123',
            'services.doku.secret_key' => 'test-secret',
            'services.doku.notification_url' => 'https://siakad.example.test/api/payments/doku/callback',
            'services.doku.return_url' => 'https://siakad.example.test/pembayaran',
            'services.doku.base_url' => $baseUrl,
            'services.doku.checkout_host' => $checkoutHost,
            'services.doku.checkout_path' => '/checkout/v1/payment',
            'services.doku.status_path' => '/orders/v1/status',
            'services.doku.timeout' => 5,
        ]);
    }

    private function signedResponse(array $payload, string $requestId, string $target, bool $hasBody = true)
    {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $timestamp = now('UTC')->format('Y-m-d\TH:i:s\Z');
        $digest = $hasBody ? base64_encode(hash('sha256', $body, true)) : null;

        return Http::response($body, 200, [
            'Content-Type' => 'application/json',
            'Client-Id' => 'MCH-TEST-123',
            'Request-Id' => $requestId,
            'Response-Timestamp' => $timestamp,
            ...($digest === null ? [] : ['Digest' => $digest]),
            'Signature' => $this->signature('MCH-TEST-123', $requestId, 'Response-Timestamp', $timestamp, $target, $digest),
        ]);
    }

    private function notificationHeaders(string $requestId, string $timestamp, string $target, string $body): array
    {
        $digest = base64_encode(hash('sha256', $body, true));

        return [
            'HTTP_CLIENT_ID' => 'MCH-TEST-123',
            'HTTP_REQUEST_ID' => $requestId,
            'HTTP_REQUEST_TIMESTAMP' => $timestamp,
            'HTTP_SIGNATURE' => $this->signature('MCH-TEST-123', $requestId, 'Request-Timestamp', $timestamp, $target, $digest),
            'CONTENT_TYPE' => 'application/json',
        ];
    }

    private function requestSignature(string $clientId, string $requestId, string $timestamp, string $target, ?string $body): string
    {
        $digest = $body === null ? null : base64_encode(hash('sha256', $body, true));

        return $this->signature($clientId, $requestId, 'Request-Timestamp', $timestamp, $target, $digest);
    }

    private function signature(string $clientId, string $requestId, string $timestampHeader, string $timestamp, string $target, ?string $digest): string
    {
        $parts = [
            "Client-Id:{$clientId}",
            "Request-Id:{$requestId}",
            "{$timestampHeader}:{$timestamp}",
            "Request-Target:{$target}",
        ];
        if ($digest !== null) {
            $parts[] = "Digest:{$digest}";
        }

        return 'HMACSHA256='.base64_encode(hash_hmac('sha256', implode("\n", $parts), 'test-secret', true));
    }
}
