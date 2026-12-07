<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_reset_link_is_sent_and_token_can_only_be_used_once(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp']);

        $users = new User;
        $userId = ((int) $users->max('id_user')) + 1;
        $username = 'password-reset-'.Str::lower(Str::random(8));
        $email = $username.'@example.invalid';

        try {
            $users->create([
                'id_user' => $userId,
                'username' => $username,
                'email' => $email,
                'password_hash' => Hash::make('old-password'),
                'role' => 'mahasiswa',
                'is_active' => true,
            ]);

            $knownResponse = $this->postJson('/api/password/forgot', ['email' => $email])
                ->assertAccepted()
                ->assertJsonPath(
                    'message',
                    'Jika email terdaftar, instruksi reset akan dikirim. Hubungi petugas akademik jika email tidak dapat diakses.',
                );
            $unknownResponse = $this->postJson('/api/password/forgot', ['email' => 'missing@example.invalid'])
                ->assertAccepted();
            $this->assertSame($knownResponse->json('message'), $unknownResponse->json('message'));

            $token = null;
            Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use (&$token): bool {
                parse_str((string) parse_url($mail->resetUrl, PHP_URL_QUERY), $query);
                $token = $query['token'] ?? null;

                return is_string($token) && strlen($token) === 64;
            });
            $this->assertNotNull($token);

            $this->postJson('/api/password/reset', [
                'token' => $token,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertOk();

            $this->postJson('/api/password/reset', [
                'token' => $token,
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
            ])->assertUnprocessable();

            $this->postJson('/api/login', [
                'identifier' => $username,
                'password' => 'new-password',
            ])->assertOk();
        } finally {
            (new AcademicRecord)->setTable('password_reset_tokens')->where('id_user', $userId)->delete();
            $users->where('id_user', $userId)->delete();
        }
    }

    public function test_reset_request_does_not_disclose_email_registration_and_is_disabled_without_mailer(): void
    {
        config(['mail.default' => 'log']);
        $existingUser = (new User)->where('is_active', true)->first();
        $this->assertNotNull($existingUser);
        $unknownResponse = $this->postJson('/api/password/forgot', ['email' => 'missing@example.invalid']);
        $existingResponse = $this->postJson('/api/password/forgot', ['email' => $existingUser->email]);

        $unknownResponse->assertStatus(503);
        $existingResponse->assertStatus(503);
        $this->assertSame($unknownResponse->json('message'), $existingResponse->json('message'));
    }
}
