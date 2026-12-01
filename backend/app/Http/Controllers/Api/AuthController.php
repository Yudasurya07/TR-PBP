<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $user = (new User)
            ->where('username', $credentials['identifier'])
            ->orWhere('email', $credentials['identifier'])
            ->first();

        if (
            ! $user
            || ! $user->is_active
            || ! in_array($user->role, ['admin', 'mahasiswa', 'dosen'], true)
            || ! Hash::check($credentials['password'], $user->password_hash)
        ) {
            throw ValidationException::withMessages([
                'identifier' => ['Nama pengguna atau kata sandi tidak sesuai.'],
            ]);
        }

        $token = Crypt::encryptString(json_encode([
            'id_user' => $user->id_user,
            'expires_at' => now()->addHours(12)->timestamp,
        ], JSON_THROW_ON_ERROR));

        return response()->json([
            'token' => $token,
            'user' => $user->makeHidden(['password_hash'])->toArray(),
        ])->withCookie($this->tokenCookie($request, $token));
    }

    public function me(Request $request): JsonResponse
    {
        $response = response()->json(
            $request->attributes->get('academic_user')->makeHidden(['password_hash'])->toArray()
        );

        $bearer = $request->bearerToken();
        if ($bearer && ! $request->cookie('siasat_token')) {
            $response->withCookie($this->tokenCookie($request, $bearer));
        }

        return $response;
    }

    public function logout(): JsonResponse
    {
        return response()->json(['message' => 'Anda telah keluar.'])
            ->withCookie(cookie()->forget('siasat_token'));
    }

    private function tokenCookie(Request $request, string $token)
    {
        return cookie(
            'siasat_token',
            $token,
            720,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );
    }
}
