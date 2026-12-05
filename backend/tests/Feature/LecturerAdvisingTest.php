<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\TestCase;

class LecturerAdvisingTest extends TestCase
{
    public function test_lecturer_can_record_advising_and_student_can_see_follow_up(): void
    {
        $lecturerUser = (new User)->where('role', 'dosen')->where('is_active', true)->first();
        $this->assertNotNull($lecturerUser);
        $lecturer = (new AcademicRecord)->setTable('dosen')->where('id_user', $lecturerUser->id_user)->first();
        $this->assertNotNull($lecturer);
        $student = (new AcademicRecord)
            ->setTable('mahasiswa')
            ->where('id_dosen_wali', $lecturer->id_dosen)
            ->first();
        $this->assertNotNull($student);
        $studentUser = (new User)->where('id_user', $student->id_user)->first();
        $this->assertNotNull($studentUser);

        $lecturerToken = $this->tokenFor($lecturerUser);
        $studentToken = $this->tokenFor($studentUser);
        $this->withToken($lecturerToken)
            ->getJson('/api/dosen/perwalian')
            ->assertOk()
            ->assertJsonStructure(['students' => [['id_mahasiswa', 'nim', 'krs', 'grades', 'attendance', 'leave', 'invoice']]]);

        $note = 'Susun rencana studi dan pantau kehadiran.';
        $consultations = (new AcademicRecord)->setTable('perwalian');
        $consultationId = ((int) $consultations->max('id_perwalian')) + 1;

        try {
            $this->withToken($lecturerToken)
                ->postJson("/api/dosen/perwalian/{$student->id_mahasiswa}/consultations", [
                    'topik' => 'Evaluasi akademik',
                    'catatan' => $note,
                    'status_tindak_lanjut' => 'perlu_tindak_lanjut',
                ])
                ->assertCreated()
                ->assertJsonPath('consultation.id_mahasiswa', $student->id_mahasiswa);

            $this->withToken($studentToken)
                ->getJson('/api/dashboard')
                ->assertOk()
                ->assertJsonPath('academic_advisor.nama_lengkap', $lecturer->nama_lengkap)
                ->assertJsonPath('advising.catatan', $note)
                ->assertJsonPath('advising.status_tindak_lanjut', 'perlu_tindak_lanjut');
        } finally {
            $consultations->where('id_perwalian', $consultationId)->delete();
        }
    }

    public function test_lecturer_cannot_access_an_unassigned_student(): void
    {
        $lecturerUser = (new User)->where('role', 'dosen')->where('is_active', true)->first();
        $this->assertNotNull($lecturerUser);
        $lecturer = (new AcademicRecord)->setTable('dosen')->where('id_user', $lecturerUser->id_user)->first();
        $this->assertNotNull($lecturer);
        $program = (new AcademicRecord)->setTable('prodi')->first();
        $this->assertNotNull($program);

        $students = (new AcademicRecord)->setTable('mahasiswa');
        $studentId = ((int) $students->max('id_mahasiswa')) + 1;
        $nim = 'unassigned-'.Str::lower(Str::random(8));
        $students->create([
            'id_mahasiswa' => $studentId,
            'id_user' => 999999999,
            'id_prodi' => $program->id_prodi,
            'id_dosen_wali' => ((int) $lecturer->id_dosen) + 999999,
            'nim' => $nim,
            'nama_lengkap' => 'Mahasiswa Bukan Perwalian',
            'angkatan' => 2026,
            'status_mahasiswa' => 'aktif',
        ]);

        try {
            $this->withToken($this->tokenFor($lecturerUser))
                ->getJson('/api/dosen/perwalian')
                ->assertOk()
                ->assertJsonMissing(['nim' => $nim]);

            $this->withToken($this->tokenFor($lecturerUser))
                ->postJson("/api/dosen/perwalian/{$studentId}/consultations", [
                    'catatan' => 'Percobaan akses.',
                    'status_tindak_lanjut' => 'selesai',
                ])
                ->assertNotFound();
        } finally {
            $students->where('id_mahasiswa', $studentId)->delete();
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
