<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminClassBatchTest extends TestCase
{
    public function test_admin_can_create_multiple_sections_for_one_course_with_different_lecturers(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $program = (new AcademicRecord)->setTable('prodi')->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($program);

        $users = new User;
        $courses = (new AcademicRecord)->setTable('mata_kuliah');
        $lecturers = (new AcademicRecord)->setTable('dosen');
        $rooms = (new AcademicRecord)->setTable('ruangan');
        $years = (new AcademicRecord)->setTable('tahun_akademik');
        $classes = (new AcademicRecord)->setTable('kelas_perkuliahan');
        $userId = ((int) $users->max('id_user')) + 1;
        $courseId = ((int) $courses->max('id_matkul')) + 1;
        $lecturerId = ((int) $lecturers->max('id_dosen')) + 1;
        $roomId = ((int) $rooms->max('id_ruangan')) + 1;
        $yearId = ((int) $years->max('id_tahun_akademik')) + 1;
        $username = 'batch-lecturer-'.Str::lower(Str::random(8));
        $code = 'BATCH-'.Str::upper(Str::random(6));
        $firstLecturer = $lecturers->where('status_aktif', 'aktif')->first();
        $this->assertNotNull($firstLecturer);
        $token = Crypt::encryptString(json_encode([
            'id_user' => $admin->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        try {
            $users->create([
                'id_user' => $userId,
                'username' => $username,
                'email' => $username.'@example.invalid',
                'password_hash' => Hash::make('TestAccount123!'),
                'role' => 'dosen',
                'is_active' => true,
            ]);
            $courses->create([
                'id_matkul' => $courseId,
                'kode_matkul' => $code,
                'nama_matkul' => 'Mata Kuliah Multi Kelas',
                'sks' => 3,
                'semester_paket' => 3,
                'jenis' => 'Wajib',
            ]);
            $lecturers->create([
                'id_dosen' => $lecturerId,
                'id_user' => $userId,
                'id_prodi' => $program->id_prodi,
                'nidn' => $code,
                'nama_lengkap' => 'Dosen Pengampu Batch',
                'status_aktif' => 'aktif',
            ]);
            $rooms->create([
                'id_ruangan' => $roomId,
                'kode_ruangan' => $code,
                'nama_ruangan' => 'Ruangan Multi Kelas',
                'gedung' => 'Gedung Uji',
                'kapasitas' => 40,
            ]);
            $years->create([
                'id_tahun_akademik' => $yearId,
                'kode_tahun' => $code,
                'nama_tahun' => '2027/2028',
                'semester' => 'Ganjil',
                'tgl_mulai_krs' => now()->toDateString(),
                'tgl_selesai_krs' => now()->addMonth()->toDateString(),
                'is_aktif' => false,
            ]);

            $response = $this->withToken($token)->postJson('/api/admin/classes/batch', [
                'id_matkul' => $courseId,
                'id_tahun_akademik' => $yearId,
                'classes' => [
                    [
                        'id_dosen' => $firstLecturer->id_dosen,
                        'id_ruangan' => $roomId,
                        'nama_kelas' => 'A',
                        'hari' => 'Senin',
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '10:00',
                        'kuota' => 30,
                    ],
                    [
                        'id_dosen' => $lecturerId,
                        'id_ruangan' => $roomId,
                        'nama_kelas' => 'B',
                        'hari' => 'Senin',
                        'jam_mulai' => '10:00',
                        'jam_selesai' => '12:00',
                        'kuota' => 25,
                    ],
                ],
            ])->assertCreated()
                ->assertJsonPath('created_count', 2);

            $created = $response->json('classes');
            $this->assertCount(2, $created);
            $this->assertSame(
                [(int) $firstLecturer->id_dosen, $lecturerId],
                array_map('intval', array_column($created, 'id_dosen')),
            );
            $this->assertSame([$courseId, $courseId], array_map('intval', array_column($created, 'id_matkul')));

            $this->withToken($token)->postJson('/api/admin/classes/batch', [
                'id_matkul' => $courseId,
                'id_tahun_akademik' => $yearId,
                'classes' => [
                    [
                        'id_dosen' => $firstLecturer->id_dosen,
                        'id_ruangan' => $roomId,
                        'nama_kelas' => 'C',
                        'hari' => 'Selasa',
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '10:00',
                        'kuota' => 30,
                    ],
                    [
                        'id_dosen' => $lecturerId,
                        'id_ruangan' => $roomId,
                        'nama_kelas' => 'C',
                        'hari' => 'Selasa',
                        'jam_mulai' => '10:00',
                        'jam_selesai' => '12:00',
                        'kuota' => 25,
                    ],
                ],
            ])->assertStatus(409);

            $this->assertSame(2, $classes->where('id_matkul', $courseId)->where('id_tahun_akademik', $yearId)->count());
        } finally {
            $classes->where('id_matkul', $courseId)->where('id_tahun_akademik', $yearId)->delete();
            $years->where('id_tahun_akademik', $yearId)->delete();
            $rooms->where('id_ruangan', $roomId)->delete();
            $lecturers->where('id_dosen', $lecturerId)->delete();
            $courses->where('id_matkul', $courseId)->delete();
            $users->where('id_user', $userId)->delete();
        }
    }
}
