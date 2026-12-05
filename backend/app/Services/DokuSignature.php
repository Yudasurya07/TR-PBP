<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;

class DokuSignature
{
    public function requestHeaders(string $requestId, string $timestamp, string $target, ?string $body): array
    {
        $clientId = (string) config('services.doku.client_id');
        $digest = $body === null ? null : $this->digest($body);
        $signature = $this->signature($clientId, $requestId, 'Request-Timestamp', $timestamp, $target, $digest);

        return [
            'Client-Id' => $clientId,
            'Request-Id' => $requestId,
            'Request-Timestamp' => $timestamp,
            'Signature' => $signature,
            ...($digest === null ? [] : ['Digest' => $digest]),
        ];
    }

    public function verifiesNotification(Request $request, string $target): bool
    {
        $clientId = (string) $request->header('Client-Id');
        $requestId = (string) $request->header('Request-Id');
        $timestamp = (string) $request->header('Request-Timestamp');
        $actual = (string) $request->header('Signature');
        $expectedClientId = (string) config('services.doku.client_id');

        if ($clientId === '' || $requestId === '' || $timestamp === '' || $actual === '' || ! hash_equals($expectedClientId, $clientId)) {
            return false;
        }

        $expected = $this->signature(
            $clientId,
            $requestId,
            'Request-Timestamp',
            $timestamp,
            $target,
            $this->digest($request->getContent()),
        );

        return hash_equals($expected, $actual);
    }

    public function verifiesResponse(Response $response, string $requestId, string $target, bool $hasBody): bool
    {
        $clientId = (string) $response->header('Client-Id');
        $responseRequestId = (string) $response->header('Request-Id');
        $timestamp = (string) $response->header('Response-Timestamp');
        $actual = (string) $response->header('Signature');
        $expectedClientId = (string) config('services.doku.client_id');

        if (
            $clientId === ''
            || $responseRequestId === ''
            || $timestamp === ''
            || $actual === ''
            || ! hash_equals($expectedClientId, $clientId)
            || ! hash_equals($requestId, $responseRequestId)
        ) {
            return false;
        }

        $digest = $hasBody
            ? ((string) $response->header('Digest') ?: $this->digest($response->body()))
            : null;
        $expected = $this->signature($clientId, $responseRequestId, 'Response-Timestamp', $timestamp, $target, $digest);

        return hash_equals($expected, $actual);
    }

    private function signature(
        string $clientId,
        string $requestId,
        string $timestampHeader,
        string $timestamp,
        string $target,
        ?string $digest,
    ): string {
        $components = [
            "Client-Id:{$clientId}",
            "Request-Id:{$requestId}",
            "{$timestampHeader}:{$timestamp}",
            "Request-Target:{$target}",
        ];
        if ($digest !== null) {
            $components[] = "Digest:{$digest}";
        }
        $canonical = implode("\n", $components);
        $secret = (string) config('services.doku.secret_key');

        return 'HMACSHA256='.base64_encode(hash_hmac('sha256', $canonical, $secret, true));
    }

    private function digest(string $body): string
    {
        return base64_encode(hash('sha256', $body, true));
    }
}
