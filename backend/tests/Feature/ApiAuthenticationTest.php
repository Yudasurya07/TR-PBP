<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    public function test_academic_data_requires_a_bearer_token(): void
    {
        $this->getJson('/api/dashboard')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Silakan masuk untuk melanjutkan.']);
    }

    public function test_login_requires_an_identifier_and_password(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['identifier', 'password']);
    }

    public function test_invalid_bearer_tokens_are_rejected(): void
    {
        $this->withToken('invalid-token')
            ->getJson('/api/dashboard')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Sesi tidak valid. Silakan masuk kembali.']);
    }

    public function test_payment_pages_require_an_authenticated_user(): void
    {
        $this->get('/pembayaran')->assertUnauthorized();
        $this->get('/pembayaran/1/nota')->assertUnauthorized();
        $this->get('/admin/pembayaran')->assertUnauthorized();
    }

    public function test_unauthenticated_browser_payment_request_renders_html_back_page(): void
    {
        $response = $this->get('/pembayaran');

        $response->assertUnauthorized()
            ->assertSee('Kembali ke halaman masuk');
    }

    public function test_leave_and_thesis_endpoints_require_an_authenticated_user(): void
    {
        $this->getJson('/api/leave-requests')->assertUnauthorized();
        $this->postJson('/api/leave-requests', ['alasan_cuti' => 'Alasan cuti akademik.'])->assertUnauthorized();
        $this->getJson('/api/thesis/options')->assertUnauthorized();
        $this->postJson('/api/thesis', ['judul_ta' => 'Judul tugas akhir contoh'])->assertUnauthorized();
        $this->patchJson('/api/dosen/thesis/1/status', ['status_ta' => 'bimbingan'])->assertUnauthorized();
        $this->patchJson('/api/dosen/thesis/1/defense', ['nilai_sidang' => 85, 'status_kelulusan' => 'lulus'])->assertUnauthorized();
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->patchJson('/api/profile', ['email' => 'a@b.com'])->assertUnauthorized();
        $this->putJson('/api/profile/password', [])->assertUnauthorized();
        $this->getJson('/api/transcript')->assertUnauthorized();
        $this->getJson('/api/kprs')->assertUnauthorized();
        $this->postJson('/api/kprs', [])->assertUnauthorized();
        $this->getJson('/api/dosen/kprs')->assertUnauthorized();
        $this->postJson('/api/dosen/kprs/1/review', ['decision' => 'disetujui'])->assertUnauthorized();
        $this->postJson('/api/admin/accounts', [])->assertUnauthorized();
        $this->postJson('/api/admin/courses', [])->assertUnauthorized();
        $this->postJson('/api/admin/rooms', [])->assertUnauthorized();
        $this->getJson('/api/admin/invoices')->assertUnauthorized();
        $this->postJson('/api/admin/invoices', [])->assertUnauthorized();
        $this->getJson('/api/admin/thesis-defenses')->assertUnauthorized();
        $this->postJson('/api/admin/thesis-defenses', [])->assertUnauthorized();
        $this->get('/dokumen/krs/1/pdf')->assertUnauthorized();
        $this->get('/dokumen/khs/1/pdf')->assertUnauthorized();
    }

    public function test_course_registration_options_require_an_authenticated_user(): void
    {
        $this->getJson('/api/krs/options')->assertUnauthorized();
        $this->postJson('/api/krs', ['class_ids' => [1]])->assertUnauthorized();
    }

    public function test_krs_review_requires_an_authenticated_user(): void
    {
        $this->getJson('/api/krs/review')->assertUnauthorized();
        $this->postJson('/api/krs/1/review', [
            'decision' => 'disetujui',
        ])->assertUnauthorized();
    }

    public function test_staff_workflows_require_an_authenticated_user(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->getJson('/api/admin/accounts')->assertUnauthorized();
        $this->patchJson('/api/admin/accounts/1', ['is_active' => false])->assertUnauthorized();
        $this->getJson('/api/admin/academic-data')->assertUnauthorized();
        $this->postJson('/api/admin/academic-years', [])->assertUnauthorized();
        $this->postJson('/api/admin/academic-years/1/activate')->assertUnauthorized();
        $this->postJson('/api/admin/classes', [])->assertUnauthorized();
        $this->getJson('/api/admin/leave-requests')->assertUnauthorized();
        $this->postJson('/api/admin/leave-requests/1/review', ['decision' => 'disetujui'])->assertUnauthorized();
        $this->getJson('/api/dosen/classes')->assertUnauthorized();
        $this->postJson('/api/dosen/classes/1/meetings', [])->assertUnauthorized();
        $this->putJson('/api/dosen/meetings/1/attendance', [])->assertUnauthorized();
        $this->putJson('/api/dosen/grades/1', [])->assertUnauthorized();
        $this->getJson('/api/dosen/thesis')->assertUnauthorized();
        $this->postJson('/api/dosen/thesis/1/consultations', [])->assertUnauthorized();
    }
}
