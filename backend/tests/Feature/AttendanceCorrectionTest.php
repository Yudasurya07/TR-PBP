<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
{
    public function test_student_can_request_correction_and_assigned_lecturer_can_approve_it(): void
    {
        $lecturerUser = (new User)->where('role', 'dosen')->where('is_active', true)->first();
        $lecturer = $lecturerUser
            ? (new AcademicRecord)->setTable('dosen')->where('id_user', $lecturerUser->id_user)->first()
            : null;
        $program = (new AcademicRecord)->setTable('prodi')->first();
        $this->assertNotNull($lecturerUser);
        $this->assertNotNull($lecturer);
        $this->assertNotNull($program);

        $users = new User;
        $students = (new AcademicRecord)->setTable('mahasiswa');
        $courses = (new AcademicRecord)->setTable('mata_kuliah');
        $classes = (new AcademicRecord)->setTable('kelas_perkuliahan');
        $registrations = (new AcademicRecord)->setTable('krs');
        $details = (new AcademicRecord)->setTable('krs_detail');
        $meetings = (new AcademicRecord)->setTable('pertemuan_kuliah');
        $attendances = (new AcademicRecord)->setTable('presensi');
        $corrections = (new AcademicRecord)->setTable('koreksi_presensi');

        $userId = ((int) $users->max('id_user')) + 1;
        $studentId = ((int) $students->max('id_mahasiswa')) + 1;
        $courseId = ((int) $courses->max('id_matkul')) + 1;
        $classId = ((int) $classes->max('id_kelas')) + 1;
        $registrationId = ((int) $registrations->max('id_krs')) + 1;
        $detailId = ((int) $details->max('id_krs_detail')) + 1;
        $meetingId = ((int) $meetings->max('id_pertemuan')) + 1;
        $attendanceId = ((int) $attendances->max('id_presensi')) + 1;
        $correctionId = ((int) $corrections->max('id_koreksi_presensi')) + 1;
        $username = 'attendance-'.Str::lower(Str::random(8));
        $studentToken = $this->tokenFor($userId);
        $lecturerToken = $this->tokenFor((int) $lecturerUser->id_user);

        try {
            $users->create([
                'id_user' => $userId,
                'username' => $username,
                'email' => $username.'@example.invalid',
                'password_hash' => Hash::make('TestAccount123!'),
                'role' => 'mahasiswa',
                'is_active' => true,
            ]);
            $students->create([
                'id_mahasiswa' => $studentId,
                'id_user' => $userId,
                'id_prodi' => $program->id_prodi,
                'id_dosen_wali' => $lecturer->id_dosen,
                'nim' => $username,
                'nama_lengkap' => 'Mahasiswa Koreksi Presensi',
                'angkatan' => 2026,
                'jenis_kelamin' => 'L',
                'status_mahasiswa' => 'aktif',
            ]);
            $courses->create([
                'id_matkul' => $courseId,
                'kode_matkul' => 'TEST-'.Str::upper(Str::random(5)),
                'nama_matkul' => 'Mata Kuliah Koreksi',
                'sks' => 2,
            ]);
            $classes->create([
                'id_kelas' => $classId,
                'id_matkul' => $courseId,
                'id_dosen' => $lecturer->id_dosen,
                'id_tahun_akademik' => 1,
                'nama_kelas' => 'ZZ',
            ]);
            $registrations->create([
                'id_krs' => $registrationId,
                'id_mahasiswa' => $studentId,
                'id_tahun_akademik' => 1,
                'status_persetujuan' => 'disetujui',
            ]);
            $details->create([
                'id_krs_detail' => $detailId,
                'id_krs' => $registrationId,
                'id_kelas' => $classId,
            ]);
            $meetings->create([
                'id_pertemuan' => $meetingId,
                'id_kelas' => $classId,
                'pertemuan_ke' => 1,
                'tanggal' => now()->toDateString(),
                'materi_pembahasan' => 'Materi pengujian',
            ]);
            $attendances->create([
                'id_presensi' => $attendanceId,
                'id_pertemuan' => $meetingId,
                'id_mahasiswa' => $studentId,
                'status_kehadiran' => 'Alpa',
                'keterangan' => '',
            ]);
            $attendances->create([
                'id_presensi' => $attendanceId + 1,
                'id_pertemuan' => $meetingId,
                'id_mahasiswa' => $studentId + 99999,
                'status_kehadiran' => 'Alpa',
            ]);

            $this->withToken($studentToken)
                ->postJson('/api/attendance/corrections', [
                    'id_presensi' => $attendanceId + 1,
                    'status_diminta' => 'Hadir',
                    'alasan' => 'Saya hadir pada pertemuan ini.',
                ])
                ->assertNotFound();

            $this->withToken($studentToken)
                ->postJson('/api/attendance/corrections', [
                    'id_presensi' => $attendanceId,
                    'status_diminta' => 'Hadir',
                    'alasan' => 'Saya hadir pada pertemuan ini.',
                ])
                ->assertCreated()
                ->assertJsonPath('correction.status', 'pending');

            $this->withToken($lecturerToken)
                ->getJson('/api/dosen/attendance-corrections')
                ->assertOk()
                ->assertJsonPath('corrections.0.student.nim', $username)
                ->assertJsonPath('corrections.0.current_status', 'Alpa');

            $this->withToken($lecturerToken)
                ->postJson("/api/dosen/attendance-corrections/{$correctionId}/review", [
                    'decision' => 'reject',
                ])
                ->assertUnprocessable();

            $this->withToken($lecturerToken)
                ->postJson("/api/dosen/attendance-corrections/{$correctionId}/review", [
                    'decision' => 'approve',
                ])
                ->assertOk()
                ->assertJsonPath('correction.status', 'disetujui');

            $this->assertSame(
                'Hadir',
                $attendances->where('id_presensi', $attendanceId)->first()->status_kehadiran,
            );
            $this->assertSame(
                'disetujui',
                $corrections->where('id_koreksi_presensi', $correctionId)->first()->status,
            );
        } finally {
            $corrections->where('id_koreksi_presensi', $correctionId)->delete();
            $attendances->whereIn('id_presensi', [$attendanceId, $attendanceId + 1])->delete();
            $meetings->where('id_pertemuan', $meetingId)->delete();
            $details->where('id_krs_detail', $detailId)->delete();
            $registrations->where('id_krs', $registrationId)->delete();
            $classes->where('id_kelas', $classId)->delete();
            $courses->where('id_matkul', $courseId)->delete();
            $students->where('id_user', $userId)->delete();
            $users->where('id_user', $userId)->delete();
        }
    }

    private function tokenFor(int $userId): string
    {
        return Crypt::encryptString(json_encode([
            'id_user' => $userId,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));
    }
}
