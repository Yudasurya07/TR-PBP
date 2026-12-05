<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetMail;
use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    private const RESET_MESSAGE = 'Jika email terdaftar, instruksi reset akan dikirim. Hubungi petugas akademik jika email tidak dapat diakses.';

    public function requestReset(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:120']]);
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return response()->json([
                'message' => 'Pemulihan melalui email belum diaktifkan. Hubungi petugas akademik.',
            ], 503);
        }

        $user = (new User)->where('email', trim($validated['email']))->where('is_active', true)->first();
        if (! $user) {
            return response()->json(['message' => self::RESET_MESSAGE], 202);
        }

        $tokens = (new AcademicRecord)->setTable('password_reset_tokens');
        $recent = $tokens->where('id_user', $user->id_user)
            ->where('created_at', '>=', now()->subMinute()->toDateTimeString())
            ->exists();
        if ($recent) {
            return response()->json(['message' => self::RESET_MESSAGE], 202);
        }

        $tokens->where('id_user', $user->id_user)->delete();
        $plainToken = Str::random(64);
        $tokens->create([
            'id_user' => $user->id_user,
            'token_hash' => hash('sha256', $plainToken),
            'created_at' => now()->toDateTimeString(),
            'expires_at' => now()->addMinutes(60)->toDateTimeString(),
        ]);
        $resetUrl = rtrim(config('app.url'), '/').'/reset-password?token='.urlencode($plainToken);

        try {
            Mail::to($user->email)->send(new PasswordResetMail($resetUrl));
        } catch (TransportExceptionInterface $exception) {
            $tokens->where('id_user', $user->id_user)->delete();
            report($exception);
        }

        return response()->json(['message' => self::RESET_MESSAGE], 202);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:6', 'max:255', 'confirmed'],
        ]);
        $tokens = (new AcademicRecord)->setTable('password_reset_tokens');
        $record = $tokens->where('token_hash', hash('sha256', $validated['token']))->first();

        abort_if(
            ! $record || ! $record->expires_at || now()->greaterThanOrEqualTo($record->expires_at),
            422,
            'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
        );
        $user = (new User)->where('id_user', $record->id_user)->where('is_active', true)->first();
        abort_unless($user, 422, 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.');

        $deleted = $tokens->where('token_hash', hash('sha256', $validated['token']))->delete();
        abort_if(! $deleted, 422, 'Tautan reset tidak valid atau sudah digunakan.');

        $user->password_hash = Hash::make($validated['password']);
        $user->save();
        $tokens->where('id_user', $user->id_user)->delete();

        return response()->json(['message' => 'Kata sandi berhasil direset. Silakan masuk dengan kata sandi baru.']);
    }
}
