<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

class EnsureAcademicUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->cookie('siasat_token');

        if (! $token) {
            return $this->unauthorized($request, 'Silakan masuk untuk melanjutkan.');
        }

        try {
            $payload = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            return $this->unauthorized($request, 'Sesi tidak valid. Silakan masuk kembali.');
        }

        if (! isset($payload['id_user'], $payload['expires_at']) || $payload['expires_at'] < time()) {
            return $this->unauthorized($request, 'Sesi telah berakhir. Silakan masuk kembali.');
        }

        $user = (new User)->where('id_user', $payload['id_user'])->first();

        if (! $user || ! $user->is_active) {
            return $this->unauthorized($request, 'Akun tidak aktif atau tidak ditemukan.');
        }

        $request->attributes->set('academic_user', $user);
        Auth::setUser($user);

        return $next($request);
    }

    private function unauthorized(Request $request, string $message): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $message], 401);
        }

        return response()->view('errors.unauthenticated', ['message' => $message], 401);
    }
}
