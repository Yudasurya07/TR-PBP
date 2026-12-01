<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class NavigationAndWorkflowAuthTest extends TestCase
{
    public function test_me_endpoint_restores_siasat_token_cookie_when_authenticated_via_bearer(): void
    {
        $user = (new User)->where('role', 'mahasiswa')->where('is_active', true)->first();
        $this->assertNotNull($user);

        $token = Crypt::encryptString(json_encode([
            'id_user' => $user->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        $response = $this->withToken($token)->getJson('/api/me');

        $response->assertOk()
            ->assertJson(['id_user' => $user->id_user])
            ->assertPlainCookie('siasat_token', $token);
    }

    public function test_payment_pages_render_role_navigation_and_back_links(): void
    {
        $studentUser = (new User)->where('role', 'mahasiswa')->where('is_active', true)->first();
        $adminUser = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $this->assertNotNull($studentUser);
        $this->assertNotNull($adminUser);

        $studentToken = Crypt::encryptString(json_encode([
            'id_user' => $studentUser->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        $this->withUnencryptedCookie('siasat_token', $studentToken)
            ->get('/pembayaran')
            ->assertOk()
            ->assertSee('Kembali ke keuangan')
            ->assertSee('Cuti kuliah');

        $adminToken = Crypt::encryptString(json_encode([
            'id_user' => $adminUser->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        $this->withUnencryptedCookie('siasat_token', $adminToken)
            ->get('/admin/pembayaran')
            ->assertOk()
            ->assertSee('Kembali ke ikhtisar admin')
            ->assertSee('Pengajuan cuti');
    }

    public function test_student_leave_and_thesis_options_enforce_role_and_return_expected_shape(): void
    {
        $studentUser = (new User)->where('role', 'mahasiswa')->where('is_active', true)->first();
        $adminUser = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $this->assertNotNull($studentUser);
        $this->assertNotNull($adminUser);

        $studentToken = Crypt::encryptString(json_encode([
            'id_user' => $studentUser->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        $adminToken = Crypt::encryptString(json_encode([
            'id_user' => $adminUser->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        $this->withToken($studentToken)
            ->getJson('/api/leave-requests')
            ->assertOk()
            ->assertJsonStructure(['student_status', 'active_year', 'can_submit', 'requests']);

        $this->withToken($studentToken)
            ->getJson('/api/thesis/options')
            ->assertOk()
            ->assertJsonStructure(['eligibility', 'lecturers']);

        $this->withToken($adminToken)
            ->getJson('/api/leave-requests')
            ->assertForbidden();

        $this->withToken($studentToken)
            ->patchJson('/api/dosen/thesis/1/status', ['status_ta' => 'bimbingan'])
            ->assertForbidden();
    }
}
