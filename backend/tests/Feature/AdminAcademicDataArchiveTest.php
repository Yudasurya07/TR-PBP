<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAcademicDataArchiveTest extends TestCase
{
    public function test_admin_can_edit_and_archive_unused_academic_records_without_deleting_them(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $lecturer = (new AcademicRecord)->setTable('dosen')->where('status_aktif', 'aktif')->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($lecturer);

        $courses = (new AcademicRecord)->setTable('mata_kuliah');
        $rooms = (new AcademicRecord)->setTable('ruangan');
        $years = (new AcademicRecord)->setTable('tahun_akademik');
        $classes = (new AcademicRecord)->setTable('kelas_perkuliahan');
        $registrations = (new AcademicRecord)->setTable('krs');
        $details = (new AcademicRecord)->setTable('krs_detail');
        $courseId = ((int) $courses->max('id_matkul')) + 1;
        $roomId = ((int) $rooms->max('id_ruangan')) + 1;
        $yearId = ((int) $years->max('id_tahun_akademik')) + 1;
        $classId = ((int) $classes->max('id_kelas')) + 1;
        $krsId = ((int) $registrations->max('id_krs')) + 1;
        $detailId = ((int) $details->max('id_krs_detail')) + 1;
        $code = 'AR-'.Str::upper(Str::random(6));
        $token = Crypt::encryptString(json_encode([
            'id_user' => $admin->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        try {
            $courses->create([
                'id_matkul' => $courseId,
                'kode_matkul' => $code,
                'nama_matkul' => 'Mata Kuliah Arsip',
                'sks' => 2,
                'semester_paket' => 2,
                'jenis' => 'Wajib',
            ]);
            $rooms->create([
                'id_ruangan' => $roomId,
                'kode_ruangan' => $code,
                'nama_ruangan' => 'Ruangan Arsip',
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

            $this->withToken($token)->patchJson("/api/admin/academic-data/courses/{$courseId}", [
                'kode_matkul' => $code.'-EDIT',
                'nama_matkul' => 'Mata Kuliah Diperbarui',
                'sks' => 3,
                'semester_paket' => 3,
                'jenis' => 'Pilihan',
            ])->assertOk();
            $this->withToken($token)->patchJson("/api/admin/academic-data/rooms/{$roomId}", [
                'kode_ruangan' => $code.'-EDIT',
                'nama_ruangan' => 'Ruangan Diperbarui',
                'gedung' => 'Gedung Baru',
                'kapasitas' => 45,
            ])->assertOk();
            $this->withToken($token)->patchJson("/api/admin/academic-data/years/{$yearId}", [
                'kode_tahun' => $code.'-EDIT',
                'nama_tahun' => '2027/2028',
                'semester' => 'Genap',
                'tgl_mulai_krs' => now()->toDateString(),
                'tgl_selesai_krs' => now()->addMonth()->toDateString(),
            ])->assertOk();

            $classes->create([
                'id_kelas' => $classId,
                'id_matkul' => $courseId,
                'id_dosen' => $lecturer->id_dosen,
                'id_tahun_akademik' => $yearId,
                'id_ruangan' => $roomId,
                'nama_kelas' => 'AR',
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'kuota' => 20,
            ]);

            $this->withToken($token)->patchJson("/api/admin/academic-data/classes/{$classId}", [
                'id_matkul' => $courseId,
                'id_dosen' => $lecturer->id_dosen,
                'id_tahun_akademik' => $yearId,
                'id_ruangan' => $roomId,
                'nama_kelas' => 'AR',
                'hari' => 'Senin',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'kuota' => 25,
            ])->assertOk();

            $registrations->create([
                'id_krs' => $krsId,
                'id_mahasiswa' => 999999999,
                'id_tahun_akademik' => $yearId,
                'status_persetujuan' => 'pending',
            ]);
            $details->create([
                'id_krs_detail' => $detailId,
                'id_krs' => $krsId,
                'id_kelas' => $classId,
            ]);

            $this->withToken($token)->patchJson("/api/admin/academic-data/classes/{$classId}", [
                'id_matkul' => $courseId,
                'id_dosen' => $lecturer->id_dosen,
                'id_tahun_akademik' => $yearId,
                'id_ruangan' => $roomId,
                'nama_kelas' => 'AR',
                'hari' => 'Senin',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'kuota' => 25,
            ])->assertStatus(409);
            $this->withToken($token)->postJson("/api/admin/academic-data/classes/{$classId}/archive")->assertStatus(409);

            $details->where('id_krs_detail', $detailId)->delete();
            $registrations->where('id_krs', $krsId)->delete();
            $this->withToken($token)->postJson("/api/admin/academic-data/classes/{$classId}/archive")->assertOk();
            $this->withToken($token)->postJson("/api/admin/academic-data/courses/{$courseId}/archive")->assertOk();
            $this->withToken($token)->postJson("/api/admin/academic-data/rooms/{$roomId}/archive")->assertOk();
            $this->withToken($token)->postJson("/api/admin/academic-data/years/{$yearId}/archive")->assertOk();
            $this->withToken($token)->postJson("/api/admin/academic-years/{$yearId}/activate")->assertUnprocessable();

            $this->assertTrue((bool) $classes->where('id_kelas', $classId)->first()->is_arsip);
            $this->assertTrue((bool) $courses->where('id_matkul', $courseId)->first()->is_arsip);
            $this->assertTrue((bool) $rooms->where('id_ruangan', $roomId)->first()->is_arsip);
            $this->assertTrue((bool) $years->where('id_tahun_akademik', $yearId)->first()->is_arsip);
        } finally {
            $details->where('id_krs_detail', $detailId)->delete();
            $registrations->where('id_krs', $krsId)->delete();
            $classes->where('id_kelas', $classId)->delete();
            $years->where('id_tahun_akademik', $yearId)->delete();
            $rooms->where('id_ruangan', $roomId)->delete();
            $courses->where('id_matkul', $courseId)->delete();
        }
    }

    public function test_active_academic_year_cannot_be_archived(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $year = (new AcademicRecord)->setTable('tahun_akademik')->where('is_aktif', true)->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($year);
        $token = Crypt::encryptString(json_encode([
            'id_user' => $admin->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));

        $this->withToken($token)
            ->postJson("/api/admin/academic-data/years/{$year->id_tahun_akademik}/archive")
            ->assertStatus(409);
    }
}
