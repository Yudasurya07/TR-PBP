<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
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

        $this->withToken($token)
            ->getJson('/api/records/pembayaran')
            ->assertOk()
            ->assertJsonIsArray();

        $this->withToken($token)
            ->getJson('/api/records/bimbingan_ta')
            ->assertOk()
            ->assertJsonIsArray();
    }

    public function test_student_can_view_basic_identities_of_participants_in_approved_classes(): void
    {
        $studentUser = (new User)->where('username', '2310101001')->first();
        $student = $studentUser
            ? (new AcademicRecord)->setTable('mahasiswa')->where('id_user', $studentUser->id_user)->first()
            : null;
        $this->assertNotNull($studentUser);
        $this->assertNotNull($student);

        $years = (new AcademicRecord)->setTable('tahun_akademik');
        $registrations = (new AcademicRecord)->setTable('krs');
        $details = (new AcademicRecord)->setTable('krs_detail');
        $students = (new AcademicRecord)->setTable('mahasiswa');
        $users = new User;
        $year = $years->where('is_aktif', true)->first();
        $studentRegistration = $registrations
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->where('id_tahun_akademik', $year?->id_tahun_akademik)
            ->where('status_persetujuan', 'disetujui')
            ->first();
        $ownDetail = $studentRegistration
            ? $details->where('id_krs', $studentRegistration->id_krs)->first()
            : null;
        $this->assertNotNull($year);
        $this->assertNotNull($studentRegistration);
        $this->assertNotNull($ownDetail);

        $userId = ((int) $users->max('id_user')) + 1;
        $studentId = ((int) $students->max('id_mahasiswa')) + 1;
        $registrationId = ((int) $registrations->max('id_krs')) + 1;
        $detailId = ((int) $details->max('id_krs_detail')) + 1;
        $username = 'classmate-test-'.$userId;

        try {
            $users->create([
                'id_user' => $userId,
                'username' => $username,
                'email' => $username.'@example.invalid',
                'password_hash' => Hash::make('TestPassword123!'),
                'role' => 'mahasiswa',
                'is_active' => true,
            ]);
            $students->create([
                'id_mahasiswa' => $studentId,
                'id_user' => $userId,
                'id_prodi' => $student->id_prodi,
                'id_dosen_wali' => $student->id_dosen_wali,
                'nim' => 'T'.$studentId,
                'nama_lengkap' => 'Teman Sekelas Uji',
                'angkatan' => 2026,
                'status_mahasiswa' => 'aktif',
            ]);
            $registrations->create([
                'id_krs' => $registrationId,
                'id_mahasiswa' => $studentId,
                'id_tahun_akademik' => $year->id_tahun_akademik,
                'status_persetujuan' => 'disetujui',
            ]);
            $details->create([
                'id_krs_detail' => $detailId,
                'id_krs' => $registrationId,
                'id_kelas' => $ownDetail->id_kelas,
                'status_ambil' => 'baru',
            ]);

            $response = $this->withToken($this->tokenFor($studentUser))
                ->getJson('/api/classmates')
                ->assertOk()
                ->assertJsonStructure([
                    'classes' => [[
                        'id_kelas',
                        'kode_matkul',
                        'nama_matkul',
                        'nama_kelas',
                        'hari',
                        'jam_mulai',
                        'jam_selesai',
                        'participants_count',
                        'participants' => [['nim', 'nama_lengkap', 'is_me']],
                    ]],
                ]);

            $classes = $response->json('classes');
            $participants = collect($classes)->flatMap(fn (array $class) => $class['participants']);
            $this->assertTrue($participants->contains(fn (array $participant) => $participant['nim'] === $student->nim && $participant['is_me']));
            $this->assertTrue($participants->contains(fn (array $participant) => $participant['nim'] === 'T'.$studentId && ! $participant['is_me']));

            foreach ($participants as $participant) {
                $this->assertEqualsCanonicalizing(['nim', 'nama_lengkap', 'is_me'], array_keys($participant));
            }
        } finally {
            $details->where('id_krs_detail', $detailId)->delete();
            $registrations->where('id_krs', $registrationId)->delete();
            $students->where('id_mahasiswa', $studentId)->delete();
            $users->where('id_user', $userId)->delete();
        }
    }

    public function test_classmates_endpoint_is_not_available_to_lecturers(): void
    {
        $lecturerUser = (new User)->where('role', 'dosen')->where('is_active', true)->first();
        $this->assertNotNull($lecturerUser);

        $this->withToken($this->tokenFor($lecturerUser))
            ->getJson('/api/classmates')
            ->assertForbidden();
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
