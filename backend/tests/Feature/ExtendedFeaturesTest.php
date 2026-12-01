<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class ExtendedFeaturesTest extends TestCase
{
    public function test_student_transcript_kprs_notifications_and_profile_endpoints(): void
    {
        $studentUser = (new User)->where('role', 'mahasiswa')->where('is_active', true)->first();
        $this->assertNotNull($studentUser);
        $token = $this->tokenFor($studentUser);

        $this->withToken($token)
            ->getJson('/api/transcript')
            ->assertOk()
            ->assertJsonStructure(['semesters', 'cumulative' => ['total_sks', 'graded_sks', 'ipk']]);

        $this->withToken($token)
            ->getJson('/api/kprs')
            ->assertOk()
            ->assertJsonStructure(['can_request', 'current_classes', 'addable_classes', 'changes']);

        $this->withToken($token)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonStructure(['unread_count', 'items']);

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('user.id_user', $studentUser->id_user);
    }

    public function test_lecturer_and_admin_endpoints_enforce_roles_and_return_expected_structures(): void
    {
        $lecturerUser = (new User)->where('role', 'dosen')->where('is_active', true)->first();
        $adminUser = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $this->assertNotNull($lecturerUser);
        $this->assertNotNull($adminUser);

        $lecturerToken = $this->tokenFor($lecturerUser);
        $adminToken = $this->tokenFor($adminUser);

        $this->withToken($lecturerToken)
            ->getJson('/api/dosen/kprs')
            ->assertOk()
            ->assertJsonStructure(['requests']);

        $this->withToken($lecturerToken)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonStructure(['unread_count', 'items']);

        $this->withToken($lecturerToken)
            ->getJson('/api/admin/invoices')
            ->assertForbidden();

        $this->withToken($adminToken)
            ->getJson('/api/admin/invoices')
            ->assertOk()
            ->assertJsonStructure(['students', 'years', 'invoices']);

        $this->withToken($adminToken)
            ->getJson('/api/admin/thesis-defenses')
            ->assertOk()
            ->assertJsonStructure(['rooms', 'projects']);

        $this->withToken($adminToken)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonStructure(['unread_count', 'items']);
    }

    public function test_krs_and_khs_templates_render_as_valid_pdfs(): void
    {
        $student = new AcademicRecord([
            'nim' => '2310101001',
            'nama_lengkap' => 'Mahasiswa Uji',
        ]);
        $krs = new AcademicRecord([
            'id_krs' => 1,
            'total_sks' => 3,
            'status_persetujuan' => 'disetujui',
            'catatan_dosen_wali' => 'Disetujui',
        ]);
        $year = new AcademicRecord([
            'nama_tahun' => '2026/2027',
            'semester' => 'Ganjil',
        ]);
        $faculty = new AcademicRecord([
            'jenjang' => 'S1',
            'nama_prodi' => 'Teknik Informatika',
        ]);
        $grade = new AcademicRecord([
            'nilai_akhir' => 88,
            'nilai_huruf' => 'A',
            'bobot_mutu' => 4.0,
        ]);
        $rows = collect([[
            'kode_matkul' => 'TI101',
            'nama_matkul' => 'Algoritma',
            'sks' => 3,
            'nama_kelas' => 'A',
            'jadwal' => 'Senin, 08:00–10:30',
            'dosen' => 'Dosen Uji',
            'grade' => $grade,
        ]]);

        foreach ([
            view('documents.krs', compact('student', 'krs', 'year', 'faculty', 'rows'))->render(),
            view('documents.khs', [...compact('student', 'krs', 'year', 'faculty', 'rows'), 'ips' => 4.0])->render(),
        ] as $html) {
            $pdf = new Dompdf(['isRemoteEnabled' => false]);
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->setPaper('A4');
            $pdf->render();
            $output = $pdf->output();
            $this->assertStringStartsWith('%PDF-', $output);
            $this->assertGreaterThan(1000, strlen($output));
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
