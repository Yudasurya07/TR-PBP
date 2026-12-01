<?php

namespace Database\Seeders;

use App\Models\AcademicRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $database = DB::connection('mongodb')->getDatabase();
        $existing = iterator_to_array($database->listCollectionNames(), false);

        foreach (array_keys(config('academic.resources')) as $name) {
            if (! in_array($name, $existing, true)) {
                $database->createCollection($name);
            }
        }

        $this->put('users', 'id_user', 1, [
            'username' => 'admin',
            'email' => 'admin@siasat.ac.id',
            'password_hash' => Hash::make('admin12345'),
            'role' => 'admin',
            'is_active' => true,
            'created_at' => '2025-08-01T08:00:00+07:00',
        ]);
        $this->put('users', 'id_user', 2, [
            'username' => '2310101001',
            'email' => 'nabila.rahma@kampus.ac.id',
            'password_hash' => Hash::make('password'),
            'role' => 'mahasiswa',
            'is_active' => true,
            'created_at' => '2025-08-01T08:00:00+07:00',
        ]);
        $this->put('users', 'id_user', 3, [
            'username' => 'dosen',
            'email' => 'aditya.pratama@kampus.ac.id',
            'password_hash' => Hash::make('dosen12345'),
            'role' => 'dosen',
            'is_active' => true,
            'created_at' => '2025-08-01T08:00:00+07:00',
        ]);
        $this->put('admin', 'id_admin', 1, [
            'id_user' => 1,
            'nip_admin' => '198901012020011001',
            'nama_lengkap' => 'Rina Kusumawardani',
            'jabatan' => 'Administrator Akademik',
            'no_hp' => '081234567890',
        ]);
        $this->put('fakultas', 'id_fakultas', 1, [
            'kode_fakultas' => 'FTI',
            'nama_fakultas' => 'Fakultas Teknologi Informasi',
        ]);
        $this->put('prodi', 'id_prodi', 1, [
            'id_fakultas' => 1,
            'kode_prodi' => 'IF-S1',
            'nama_prodi' => 'Informatika',
            'jenjang' => 'S1',
        ]);
        $this->put('dosen', 'id_dosen', 1, [
            'id_user' => 3,
            'id_prodi' => 1,
            'nidn' => '0415088802',
            'nip' => '198808152015041002',
            'nama_lengkap' => 'Aditya Pratama',
            'gelar_depan' => '',
            'gelar_belakang' => 'S.Kom., M.Kom.',
            'no_hp' => '081298765432',
            'status_aktif' => 'aktif',
        ]);
        $this->put('mahasiswa', 'id_mahasiswa', 1, [
            'id_user' => 2,
            'id_prodi' => 1,
            'id_dosen_wali' => 1,
            'nim' => '2310101001',
            'nama_lengkap' => 'Nabila Rahma',
            'angkatan' => 2023,
            'jenis_kelamin' => 'P',
            'alamat' => 'Bandung, Jawa Barat',
            'no_hp' => '081234567891',
            'status_mahasiswa' => 'aktif',
        ]);
        $this->put('tahun_akademik', 'id_tahun_akademik', 1, [
            'kode_tahun' => '2026/2027-G',
            'nama_tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'tgl_mulai_krs' => '2026-08-01',
            'tgl_selesai_krs' => '2026-08-15',
            'is_aktif' => true,
        ]);
        $this->put('ruangan', 'id_ruangan', 1, [
            'kode_ruangan' => 'LAB-301',
            'nama_ruangan' => 'Laboratorium 301',
            'gedung' => 'Gedung Utama',
            'kapasitas' => 36,
        ]);
        $this->put('ruangan', 'id_ruangan', 2, [
            'kode_ruangan' => 'R-204',
            'nama_ruangan' => 'Ruang 204',
            'gedung' => 'Gedung B',
            'kapasitas' => 40,
        ]);

        $courses = [
            1 => ['IF2101', 'Basis Data', 3, 3, 'Wajib'],
            2 => ['IF2102', 'Rekayasa Perangkat Lunak', 3, 3, 'Wajib'],
            3 => ['IF2103', 'Jaringan Komputer', 3, 3, 'Wajib'],
            4 => ['IF2104', 'Interaksi Manusia dan Komputer', 2, 3, 'Wajib'],
            5 => ['IF2105', 'Kecerdasan Buatan', 3, 3, 'Pilihan'],
            6 => ['IF2106', 'Analisis dan Desain Sistem', 3, 3, 'Wajib'],
        ];

        foreach ($courses as $id => [$code, $name, $credits, $semester, $type]) {
            $this->put('mata_kuliah', 'id_matkul', $id, [
                'kode_matkul' => $code,
                'nama_matkul' => $name,
                'sks' => $credits,
                'semester_paket' => $semester,
                'jenis' => $type,
            ]);
            $this->put('mengampu', 'id_mengampu', $id, [
                'id_dosen' => 1,
                'id_matkul' => $id,
                'id_tahun_akademik' => 1,
            ]);
        }

        $this->put('krs', 'id_krs', 1, [
            'id_mahasiswa' => 1,
            'id_tahun_akademik' => 1,
            'tgl_pengajuan' => '2026-08-10 09:00:00',
            'total_sks' => 17,
            'status_persetujuan' => 'disetujui',
            'catatan_dosen_wali' => 'KRS telah disetujui.',
            'tgl_persetujuan' => '2026-08-11 13:30:00',
        ]);
        $classes = [
            1 => [1, 'A', 'Senin', '08:00', '10:30', 1],
            2 => [2, 'A', 'Selasa', '10:00', '12:30', 2],
            3 => [3, 'A', 'Rabu', '08:00', '10:30', 1],
            4 => [4, 'A', 'Kamis', '13:00', '14:40', 2],
            5 => [5, 'A', 'Jumat', '09:00', '11:30', 1],
            6 => [6, 'A', 'Jumat', '13:00', '15:30', 2],
        ];

        foreach ($classes as $id => [$courseId, $section, $day, $start, $end, $roomId]) {
            $this->put('kelas_perkuliahan', 'id_kelas', $id, [
                'id_matkul' => $courseId,
                'id_dosen' => 1,
                'id_tahun_akademik' => 1,
                'id_ruangan' => $roomId,
                'nama_kelas' => $section,
                'hari' => $day,
                'jam_mulai' => $start,
                'jam_selesai' => $end,
                'kuota' => 36,
            ]);
        }

        foreach ([1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5, 6 => 6] as $detailId => $classId) {
            $this->put('krs_detail', 'id_krs_detail', $detailId, [
                'id_krs' => 1,
                'id_kelas' => $classId,
                'status_ambil' => 'baru',
            ]);
            $this->put('pertemuan_kuliah', 'id_pertemuan', $detailId, [
                'id_kelas' => $classId,
                'pertemuan_ke' => 1,
                'tanggal' => '2026-09-08',
                'materi_pembahasan' => 'Pengantar perkuliahan',
                'metode' => 'Luring',
            ]);
            $this->put('presensi', 'id_presensi', $detailId, [
                'id_pertemuan' => $detailId,
                'id_mahasiswa' => 1,
                'status_kehadiran' => $detailId === 6 ? 'Izin' : 'Hadir',
                'keterangan' => $detailId === 6 ? 'Surat izin telah dikirim.' : '',
            ]);
        }

        foreach ([1 => [88, 85, 90, 88, 'A', 4.0], 2 => [82, 84, 86, 84, 'A', 4.0], 3 => [78, 80, 82, 80, 'A-', 3.7]] as $id => [$assignment, $midterm, $final, $finalGrade, $letter, $weight]) {
            $this->put('nilai', 'id_nilai', $id, [
                'id_krs_detail' => $id,
                'nilai_tugas' => $assignment,
                'nilai_uts' => $midterm,
                'nilai_uas' => $final,
                'nilai_akhir' => $finalGrade,
                'nilai_huruf' => $letter,
                'bobot_mutu' => $weight,
                'is_terkunci' => true,
                'updated_at' => '2026-10-10 16:00:00',
            ]);
        }

        $this->put('tagihan_kuliah', 'id_tagihan', 1, [
            'id_mahasiswa' => 1,
            'id_tahun_akademik' => 1,
            'no_invoice' => 'INV/2025/0001',
            'nominal_tagihan' => 4500000,
            'batas_pembayaran' => '2026-12-10',
            'status_bayar' => 'cicilan',
        ]);
        $this->put('pembayaran', 'id_pembayaran', 1, [
            'id_tagihan' => 1,
            'tgl_bayar' => '2026-09-02 10:30:00',
            'jumlah_bayar' => 2500000,
            'metode_bayar' => 'Transfer',
            'bukti_bayar' => 'bukti-transfer-0001.jpg',
            'status_verifikasi' => 'valid',
        ]);
        $this->put('tugas_akhir', 'id_tugas_akhir', 1, [
            'id_mahasiswa' => 1,
            'id_dosen_pembimbing_1' => 1,
            'id_dosen_pembimbing_2' => null,
            'id_tahun_akademik' => 1,
            'judul_ta' => 'Pengembangan Sistem Informasi Akademik Berbasis Web',
            'tgl_pengajuan' => '2026-10-12',
            'status_ta' => 'bimbingan',
        ]);
        $this->put('bimbingan_ta', 'id_bimbingan', 1, [
            'id_tugas_akhir' => 1,
            'id_dosen' => 1,
            'tgl_bimbingan' => '2026-11-18',
            'catatan_revisi' => 'Perjelas batasan masalah dan tujuan penelitian.',
            'status_acc' => 'revisi',
        ]);
        $this->put('bimbingan_ta', 'id_bimbingan', 2, [
            'id_tugas_akhir' => 1,
            'id_dosen' => 1,
            'tgl_bimbingan' => '2026-11-20',
            'catatan_revisi' => 'Bab pendahuluan sudah sesuai, lanjutkan kajian pustaka.',
            'status_acc' => 'acc',
        ]);

        $this->call(DemoAccountsSeeder::class);
    }

    private function put(string $collection, string $key, int $id, array $attributes): void
    {
        $record = (new AcademicRecord)->setTable($collection)->firstOrNew([$key => $id]);
        $record->fill([$key => $id, ...$attributes]);
        $record->save();
    }
}
