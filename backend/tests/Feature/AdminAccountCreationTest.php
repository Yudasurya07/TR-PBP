<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAccountCreationTest extends TestCase
{
    public function test_admin_can_create_a_student_account_with_an_academic_profile_and_login(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $program = (new AcademicRecord)->setTable('prodi')->first();
        $lecturer = (new AcademicRecord)->setTable('dosen')->where('status_aktif', 'aktif')->first();

        $this->assertNotNull($admin);
        $this->assertNotNull($program);
        $this->assertNotNull($lecturer);

        $username = 'test-mahasiswa-'.Str::lower(Str::random(10));
        $password = 'TestAccount123!';
        $token = Crypt::encryptString(json_encode([
            'id_user' => $admin->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));
        $audit = (new AcademicRecord)->setTable('audit_log');

        try {
            $this->withToken($token)
                ->postJson('/api/admin/accounts', [
                    'role' => 'mahasiswa',
                    'username' => $username,
                    'email' => $username.'@example.invalid',
                    'password' => $password,
                    'nama_lengkap' => 'Mahasiswa Pengujian',
                    'id_prodi' => $program->id_prodi,
                    'id_dosen_wali' => $lecturer->id_dosen,
                    'angkatan' => 2026,
                ])
                ->assertCreated()
                ->assertJsonPath('account.role', 'mahasiswa');

            $studentUser = (new User)->where('username', $username)->first();
            $this->assertNotNull($studentUser);

            $student = (new AcademicRecord)
                ->setTable('mahasiswa')
                ->where('id_user', $studentUser->id_user)
                ->first();
            $this->assertNotNull($student);
            $this->assertSame((int) $program->id_prodi, (int) $student->id_prodi);
            $this->assertSame((int) $lecturer->id_dosen, (int) $student->id_dosen_wali);
            $this->assertSame(2026, (int) $student->angkatan);

            $login = $this->postJson('/api/login', [
                'identifier' => $username,
                'password' => $password,
            ])->assertOk();

            $this->withToken($login->json('token'))
                ->getJson('/api/me')
                ->assertOk()
                ->assertJsonPath('username', $username)
                ->assertJsonPath('role', 'mahasiswa');
        } finally {
            $studentUser = (new User)->where('username', $username)->first();
            if ($studentUser) {
                $audit->where('entity', 'users')->where('entity_id', (string) $studentUser->id_user)->delete();
                (new AcademicRecord)
                    ->setTable('mahasiswa')
                    ->where('id_user', $studentUser->id_user)
                    ->delete();
                $studentUser->delete();
            }
        }
    }

    public function test_admin_can_edit_student_profile_and_reassign_adviser_without_changing_historical_ids(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $currentLecturer = (new AcademicRecord)->setTable('dosen')->where('status_aktif', 'aktif')->first();
        $program = (new AcademicRecord)->setTable('prodi')->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($currentLecturer);
        $this->assertNotNull($program);

        $users = new User;
        $students = (new AcademicRecord)->setTable('mahasiswa');
        $lecturers = (new AcademicRecord)->setTable('dosen');
        $consultations = (new AcademicRecord)->setTable('perwalian');
        $audit = (new AcademicRecord)->setTable('audit_log');
        $userId = ((int) $users->max('id_user')) + 1;
        $studentId = ((int) $students->max('id_mahasiswa')) + 1;
        $adviserId = ((int) $lecturers->max('id_dosen')) + 1;
        $consultationId = ((int) $consultations->max('id_perwalian')) + 1;
        $username = 'edit-mahasiswa-'.Str::lower(Str::random(8));
        $email = $username.'@example.invalid';
        $token = Crypt::encryptString(json_encode([
            'id_user' => $admin->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        try {
            $users->create([
                'id_user' => $userId,
                'username' => $username,
                'email' => $email,
                'password_hash' => Hash::make('TestAccount123!'),
                'role' => 'mahasiswa',
                'is_active' => true,
            ]);
            $students->create([
                'id_mahasiswa' => $studentId,
                'id_user' => $userId,
                'id_prodi' => $program->id_prodi,
                'id_dosen_wali' => $currentLecturer->id_dosen,
                'nim' => $username,
                'nama_lengkap' => 'Mahasiswa Profil Edit',
                'angkatan' => 2025,
                'jenis_kelamin' => 'L',
                'alamat' => 'Alamat lama',
                'no_hp' => '0811111111',
                'status_mahasiswa' => 'aktif',
            ]);
            $lecturers->create([
                'id_dosen' => $adviserId,
                'id_user' => 999999999,
                'id_prodi' => $program->id_prodi,
                'nama_lengkap' => 'Dosen Wali Pengganti',
                'status_aktif' => 'aktif',
            ]);
            $consultations->create([
                'id_perwalian' => $consultationId,
                'id_mahasiswa' => $studentId,
                'id_dosen' => $currentLecturer->id_dosen,
                'tanggal' => now()->toDateTimeString(),
                'catatan' => 'Riwayat konsultasi tetap tersimpan.',
                'status_tindak_lanjut' => 'selesai',
            ]);

            $accountsResponse = $this->withToken($token)->getJson('/api/admin/accounts')->assertOk();
            $listedAccount = collect($accountsResponse->json('data'))->firstWhere('id_user', $userId);
            $this->assertNotNull($listedAccount);
            $this->assertSame($studentId, (int) $listedAccount['student_profile']['id_mahasiswa']);

            $this->withToken($token)
                ->patchJson("/api/admin/accounts/{$userId}/profile", [
                    'email' => $admin->email,
                    'no_hp' => '0822222222',
                    'alamat' => 'Alamat baru',
                    'id_prodi' => $program->id_prodi,
                    'id_dosen_wali' => $adviserId,
                    'angkatan' => 2026,
                    'jenis_kelamin' => 'P',
                ])
                ->assertUnprocessable();

            $this->withToken($token)
                ->patchJson("/api/admin/accounts/{$userId}/profile", [
                    'email' => 'updated-'.$email,
                    'no_hp' => '0822222222',
                    'alamat' => 'Alamat baru',
                    'id_prodi' => $program->id_prodi,
                    'id_dosen_wali' => $adviserId,
                    'angkatan' => 2026,
                    'jenis_kelamin' => 'P',
                ])
                ->assertOk()
                ->assertJsonPath('account.student_profile.id_mahasiswa', $studentId)
                ->assertJsonPath('account.student_profile.id_dosen_wali', $adviserId);

            $updatedStudent = $students->where('id_user', $userId)->first();
            $this->assertSame($username, $updatedStudent->nim);
            $this->assertSame($studentId, (int) $updatedStudent->id_mahasiswa);
            $this->assertSame('Alamat baru', $updatedStudent->alamat);
            $this->assertSame(2026, (int) $updatedStudent->angkatan);
            $this->assertSame('updated-'.$email, (new User)->where('id_user', $userId)->first()->email);
            $this->assertNotNull($consultations->where('id_perwalian', $consultationId)->where('id_mahasiswa', $studentId)->first());
        } finally {
            $audit->where('entity', 'mahasiswa')->where('entity_id', (string) $studentId)->delete();
            $consultations->where('id_perwalian', $consultationId)->delete();
            $students->where('id_user', $userId)->delete();
            $lecturers->where('id_dosen', $adviserId)->delete();
            $users->where('id_user', $userId)->delete();
        }
    }

    public function test_admin_account_list_paginates_and_searches_beyond_two_hundred_accounts(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $this->assertNotNull($admin);

        $users = new User;
        $firstId = ((int) $users->max('id_user')) + 1;
        $ids = range($firstId, $firstId + 204);
        $prefix = 'pagination-test-'.Str::lower(Str::random(6));
        $token = Crypt::encryptString(json_encode([
            'id_user' => $admin->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        try {
            foreach ($ids as $index => $userId) {
                $users->create([
                    'id_user' => $userId,
                    'username' => "{$prefix}-{$index}",
                    'email' => "{$prefix}-{$index}@example.invalid",
                    'password_hash' => 'unused',
                    'role' => 'mahasiswa',
                    'is_active' => true,
                ]);
            }

            $response = $this->withToken($token)
                ->getJson('/api/admin/accounts?search='.$prefix.'&role=mahasiswa&per_page=50&page=5')
                ->assertOk();

            $response->assertJsonPath('pagination.total', 205)
                ->assertJsonPath('pagination.current_page', 5)
                ->assertJsonCount(5, 'data');
            $this->assertSame("{$prefix}-0", $response->json('data.4.username'));
        } finally {
            $users->whereIn('id_user', $ids)->delete();
        }
    }
}
