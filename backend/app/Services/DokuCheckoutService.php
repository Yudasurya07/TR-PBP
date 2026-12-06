<?php

namespace App\Services;

use App\Exceptions\DokuGatewayException;
use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DokuCheckoutService
{
    public function start(AcademicRecord $student, AcademicRecord $invoice, int $amount): string
    {
        $this->ensureEnabled();
        abort_unless((int) $invoice->id_mahasiswa === (int) $student->id_mahasiswa, 404, 'Tagihan tidak ditemukan.');
        abort_if($amount < 1, 422, 'Jumlah pembayaran harus lebih dari nol.');

        $payments = $this->collection('pembayaran');
        $pending = $payments->where('id_tagihan', $invoice->id_tagihan)
            ->where('gateway_provider', 'doku')
            ->where('status_verifikasi', 'pending_gateway')
            ->first();

        if ($pending) {
            abort_if((int) $pending->jumlah_bayar !== $amount, 409, 'Selesaikan atau tunggu kedaluwarsa pembayaran DOKU yang sedang berjalan.');
            if ($pending->gateway_url) {
                return $this->validatedCheckoutUrl((string) $pending->gateway_url);
            }
            $payment = $pending;
        } else {
            $reserved = $payments->where('id_tagihan', $invoice->id_tagihan)
                ->whereIn('status_verifikasi', ['pending', 'pending_gateway', 'valid'])
                ->get()
                ->sum(fn (AcademicRecord $record) => (int) $record->jumlah_bayar);
            $balance = max((int) $invoice->nominal_tagihan - $reserved, 0);
            abort_if($amount > $balance, 422, 'Jumlah pembayaran melebihi sisa tagihan.');
            abort_if($balance === 0, 409, 'Tagihan ini sudah lunas atau sedang menunggu pembayaran.');

            $payment = $payments->create([
                'id_pembayaran' => ((int) $payments->max('id_pembayaran')) + 1,
                'id_tagihan' => $invoice->id_tagihan,
                'tgl_bayar' => now()->toDateTimeString(),
                'jumlah_bayar' => $amount,
                'metode_bayar' => 'DOKU',
                'status_verifikasi' => 'pending_gateway',
                'gateway_provider' => 'doku',
                'gateway_request_id' => (string) Str::uuid(),
                'gateway_reference' => sprintf('SIAKAD-%d-%d', $invoice->id_tagihan, ((int) $payments->max('id_pembayaran')) + 1),
                'gateway_status' => 'PENDING',
                'created_at' => now()->toDateTimeString(),
            ]);
        }

        return $this->createCheckout($payment, $student);
    }

    public function handleNotification(Request $request): void
    {
        $this->ensureEnabled();
        $callbackUrl = (string) config('services.doku.notification_url');
        $target = parse_url($callbackUrl, PHP_URL_PATH);
        abort_unless(is_string($target) && $target !== '', 503, 'URL notifikasi DOKU belum dikonfigurasi.');
        abort_unless(app(DokuSignature::class)->verifiesNotification($request, $target), 401, 'Signature notifikasi DOKU tidak valid.');

        $payload = json_decode($request->getContent(), true);
        abort_unless(is_array($payload), 400, 'Notifikasi DOKU tidak berisi JSON yang valid.');
        $reference = data_get($payload, 'order.invoice_number');
        $amount = data_get($payload, 'order.amount');
        $originalRequestId = data_get($payload, 'transaction.original_request_id');
        $status = strtoupper((string) data_get($payload, 'transaction.status'));
        abort_unless(
            is_string($reference) && is_numeric($amount) && is_string($originalRequestId) && $originalRequestId !== '' && $status !== '',
            422,
            'Data transaksi DOKU tidak lengkap.',
        );

        $payment = $this->collection('pembayaran')
            ->where('gateway_provider', 'doku')
            ->where('gateway_reference', $reference)
            ->first();
        abort_unless($payment, 404, 'Referensi pembayaran DOKU tidak ditemukan.');
        abort_unless(
            hash_equals((string) $payment->gateway_request_id, $originalRequestId),
            422,
            'ID permintaan notifikasi DOKU tidak sesuai.',
        );
        abort_unless((int) $payment->jumlah_bayar === (int) $amount, 422, 'Nominal notifikasi DOKU tidak sesuai.');
        $this->applyStatus($payment, $status);
    }

    public function reconcile(AcademicRecord $payment): string
    {
        $this->ensureEnabled();
        abort_unless($payment->gateway_provider === 'doku', 422, 'Pembayaran ini bukan transaksi DOKU.');
        if ($payment->status_verifikasi !== 'pending_gateway') {
            return (string) $payment->status_verifikasi;
        }

        $requestId = (string) Str::uuid();
        $path = rtrim((string) config('services.doku.status_path'), '/').'/'.rawurlencode((string) $payment->gateway_reference);
        $timestamp = now('UTC')->format('Y-m-d\TH:i:s\Z');
        $headers = app(DokuSignature::class)->requestHeaders($requestId, $timestamp, $path, null);

        try {
            $response = Http::connectTimeout(5)
                ->timeout((int) config('services.doku.timeout'))
                ->withHeaders($headers)
                ->get(rtrim((string) config('services.doku.base_url'), '/').$path);
        } catch (ConnectionException $exception) {
            Log::warning('DOKU status inquiry connection failed.', ['payment_id' => $payment->id_pembayaran]);
            throw new DokuGatewayException('Status DOKU belum dapat diperiksa. Coba kembali beberapa saat lagi.', previous: $exception);
        }

        if (! $response->successful() || ! app(DokuSignature::class)->verifiesResponse($response, $requestId, $path, false)) {
            Log::warning('DOKU status inquiry could not be verified.', [
                'payment_id' => $payment->id_pembayaran,
                'http_status' => $response->status(),
            ]);
            throw new DokuGatewayException('Respons pemeriksaan status DOKU tidak valid. Coba kembali atau hubungi petugas.');
        }

        $payload = $response->json();
        $this->assertAmountMatches($payment, $payload);
        $this->applyStatus($payment, strtoupper((string) data_get($payload, 'transaction.status')));
        $payment->gateway_last_checked_at = now()->toDateTimeString();
        $payment->save();

        return (string) $payment->status_verifikasi;
    }

    private function createCheckout(AcademicRecord $payment, AcademicRecord $student): string
    {
        $path = (string) config('services.doku.checkout_path');
        $requestId = (string) $payment->gateway_request_id;
        $timestamp = now('UTC')->format('Y-m-d\TH:i:s\Z');
        $payload = [
            'order' => [
                'amount' => (int) $payment->jumlah_bayar,
                'invoice_number' => (string) $payment->gateway_reference,
                'callback_url' => (string) config('services.doku.return_url'),
                'callback_url_result' => (string) config('services.doku.return_url'),
                'auto_redirect' => true,
            ],
            'payment' => ['payment_due_date' => 60],
            'customer' => [
                'id' => (string) $student->nim,
                'name' => (string) $student->nama_lengkap,
                'email' => (string) ((new User)->where('id_user', $student->id_user)->first()?->email ?? ''),
            ],
        ];
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $headers = app(DokuSignature::class)->requestHeaders($requestId, $timestamp, $path, $body);

        try {
            $response = Http::connectTimeout(5)
                ->timeout((int) config('services.doku.timeout'))
                ->withHeaders($headers)
                ->withBody($body, 'application/json')
                ->post(rtrim((string) config('services.doku.base_url'), '/').$path);
        } catch (ConnectionException $exception) {
            Log::warning('DOKU checkout connection failed.', ['payment_id' => $payment->id_pembayaran]);
            throw new DokuGatewayException('Checkout DOKU belum dapat dibuat. Coba lagi; transaksi akan memakai request ID yang sama.', previous: $exception);
        }

        $signature = app(DokuSignature::class)->verifiesResponse($response, $requestId, $path, true);
        if ((! $response->successful() && $response->status() !== 409) || ! $signature) {
            Log::warning('DOKU checkout response was not accepted.', [
                'payment_id' => $payment->id_pembayaran,
                'http_status' => $response->status(),
                'signature_valid' => $signature,
            ]);
            throw new DokuGatewayException('Checkout DOKU gagal atau responsnya tidak dapat diverifikasi. Coba lagi atau hubungi petugas.');
        }

        $checkoutUrl = data_get($response->json(), 'response.payment.url');
        abort_unless(is_string($checkoutUrl) && $checkoutUrl !== '', 502, 'DOKU tidak mengembalikan URL checkout.');
        $checkoutUrl = $this->validatedCheckoutUrl($checkoutUrl);
        $payment->gateway_url = $checkoutUrl;
        $payment->gateway_session_id = data_get($response->json(), 'response.order.session_id');
        $payment->gateway_expires_at = data_get($response->json(), 'response.payment.expired_date');
        $payment->save();

        return $checkoutUrl;
    }

    private function applyStatus(AcademicRecord $payment, string $status): void
    {
        $payment->gateway_status = $status;
        if ($payment->status_verifikasi !== 'pending_gateway') {
            $payment->save();

            return;
        }

        if ($status === 'SUCCESS') {
            $payment->status_verifikasi = 'valid';
            $payment->tgl_verifikasi = now()->toDateTimeString();
            $payment->save();
            $this->syncInvoiceStatus((int) $payment->id_tagihan);

            return;
        }

        if ($status === 'EXPIRED') {
            $payment->status_verifikasi = 'expired';
        }
        $payment->save();
    }

    private function assertAmountMatches(AcademicRecord $payment, mixed $payload): void
    {
        $amount = data_get($payload, 'order.amount');
        abort_unless(is_numeric($amount) && (int) $payment->jumlah_bayar === (int) $amount, 422, 'Nominal status DOKU tidak sesuai.');
    }

    private function syncInvoiceStatus(int $invoiceId): void
    {
        $invoice = $this->collection('tagihan_kuliah')->where('id_tagihan', $invoiceId)->firstOrFail();
        $paid = $this->collection('pembayaran')
            ->where('id_tagihan', $invoiceId)
            ->where('status_verifikasi', 'valid')
            ->get()
            ->sum(fn (AcademicRecord $record) => (int) $record->jumlah_bayar);
        $invoice->status_bayar = $paid >= (int) $invoice->nominal_tagihan
            ? 'lunas'
            : ($paid > 0 ? 'cicilan' : 'belum_lunas');
        $invoice->save();
    }

    private function validatedCheckoutUrl(string $url): string
    {
        $parts = parse_url($url);
        abort_unless(
            ($parts['scheme'] ?? null) === 'https'
                && isset($parts['host'])
                && strcasecmp($parts['host'], (string) config('services.doku.checkout_host')) === 0,
            502,
            'URL checkout DOKU bukan host tepercaya yang dikonfigurasi.',
        );

        return $url;
    }

    private function ensureEnabled(): void
    {
        if (! config('services.doku.enabled')) {
            throw new DokuGatewayException('DOKU Checkout belum dikonfigurasi. Pembayaran simulasi/manual tetap tersedia.');
        }

        $apiUrl = parse_url((string) config('services.doku.base_url'));
        $notificationUrl = parse_url((string) config('services.doku.notification_url'));
        if (
            ! is_array($apiUrl)
            || ($apiUrl['scheme'] ?? null) !== 'https'
            || empty($apiUrl['host'])
            || isset($apiUrl['user'])
            || isset($apiUrl['pass'])
            || ! in_array($apiUrl['path'] ?? '', ['', '/'], true)
            || isset($apiUrl['query'])
            || isset($apiUrl['fragment'])
            || empty(config('services.doku.checkout_host'))
            || ! is_array($notificationUrl)
            || ($notificationUrl['scheme'] ?? null) !== 'https'
            || empty($notificationUrl['host'])
            || ($notificationUrl['path'] ?? null) !== config('services.doku.callback_path')
            || isset($notificationUrl['query'])
            || isset($notificationUrl['fragment'])
        ) {
            throw new DokuGatewayException('Endpoint API, host checkout, dan URL callback DOKU harus dikonfigurasi dengan aman.');
        }
    }

    private function collection(string $name): AcademicRecord
    {
        return (new AcademicRecord)->setTable($name);
    }
}
