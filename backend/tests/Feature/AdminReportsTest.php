<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    public function test_admin_can_download_role_filtered_csv_with_formula_safe_cells(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $this->assertNotNull($admin);
        $users = (new User)->setTable('users');
        $students = (new AcademicRecord)->setTable('mahasiswa');
        $userId = ((int) $users->max('id_user')) + 1;
        $studentId = ((int) $students->max('id_mahasiswa')) + 1;
        $username = '=2+2';
        $email = Str::uuid().'@example.test';
        $users->create([
            'id_user' => $userId,
            'username' => $username,
            'email' => $email,
            'password_hash' => 'not-used-in-this-test',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        $students->create([
            'id_mahasiswa' => $studentId,
            'id_user' => $userId,
            'nim' => 'TEST'.$studentId,
            'nama_lengkap' => 'Akun Ekspor Uji',
            'id_prodi' => 1,
            'angkatan' => 2026,
        ]);

        try {
            $token = $this->tokenFor($admin);
            $response = $this->withToken($token)->get('/api/admin/reports/accounts/export?role=mahasiswa');

            $response->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8')
                ->assertHeader('content-disposition');
            $csv = $response->streamedContent();
            $this->assertStringContainsString('Peran,Username,Email', $csv);
            $this->assertStringContainsString("'=2+2", $csv);
            $this->assertStringNotContainsString('admin12345', $csv);
        } finally {
            $students->where('id_mahasiswa', $studentId)->delete();
            $users->where('id_user', $userId)->delete();
        }
    }

    private function tokenFor(User $user): string
    {
        return Crypt::encryptString(json_encode([
            'id_user' => $user->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));
    }
}
