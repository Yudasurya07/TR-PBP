<?php

return [
    'eligibility' => [
        'thesis_minimum_credits' => (int) env('THESIS_MINIMUM_CREDITS', 110),
        'thesis_minimum_gpa' => (float) env('THESIS_MINIMUM_GPA', 2.0),
    ],
    'resources' => [
        'users' => ['label' => 'Pengguna', 'id' => 'id_user', 'fields' => ['username', 'email', 'role', 'is_active', 'created_at']],
        'admin' => ['label' => 'Administrator', 'id' => 'id_admin', 'fields' => ['id_user', 'nip_admin', 'nama_lengkap', 'jabatan', 'no_hp']],
        'fakultas' => ['label' => 'Fakultas', 'id' => 'id_fakultas', 'fields' => ['kode_fakultas', 'nama_fakultas']],
        'prodi' => ['label' => 'Program studi', 'id' => 'id_prodi', 'fields' => ['id_fakultas', 'kode_prodi', 'nama_prodi', 'jenjang']],
        'dosen' => ['label' => 'Dosen', 'id' => 'id_dosen', 'fields' => ['id_user', 'id_prodi', 'nidn', 'nip', 'nama_lengkap', 'gelar_depan', 'gelar_belakang', 'no_hp', 'status_aktif']],
        'mahasiswa' => ['label' => 'Mahasiswa', 'id' => 'id_mahasiswa', 'fields' => ['id_user', 'id_prodi', 'id_dosen_wali', 'nim', 'nama_lengkap', 'angkatan', 'jenis_kelamin', 'alamat', 'no_hp', 'status_mahasiswa']],
        'mata_kuliah' => ['label' => 'Mata kuliah', 'id' => 'id_matkul', 'fields' => ['kode_matkul', 'nama_matkul', 'sks', 'semester_paket', 'jenis']],
        'tahun_akademik' => ['label' => 'Tahun akademik', 'id' => 'id_tahun_akademik', 'fields' => ['kode_tahun', 'nama_tahun', 'semester', 'tgl_mulai_krs', 'tgl_selesai_krs', 'is_aktif']],
        'ruangan' => ['label' => 'Ruangan', 'id' => 'id_ruangan', 'fields' => ['kode_ruangan', 'nama_ruangan', 'gedung', 'kapasitas']],
        'mengampu' => ['label' => 'Pengampu', 'id' => 'id_mengampu', 'fields' => ['id_dosen', 'id_matkul', 'id_tahun_akademik']],
        'pengajuan_cuti' => ['label' => 'Pengajuan cuti', 'id' => 'id_cuti', 'fields' => ['id_mahasiswa', 'id_tahun_akademik', 'tgl_pengajuan', 'alasan_cuti', 'dokumen_pendukung', 'status_persetujuan', 'catatan_approval']],
        'krs' => ['label' => 'KRS', 'id' => 'id_krs', 'fields' => ['id_mahasiswa', 'id_tahun_akademik', 'tgl_pengajuan', 'total_sks', 'status_persetujuan', 'catatan_dosen_wali', 'tgl_persetujuan']],
        'kelas_perkuliahan' => ['label' => 'Kelas perkuliahan', 'id' => 'id_kelas', 'fields' => ['id_matkul', 'id_dosen', 'id_tahun_akademik', 'id_ruangan', 'nama_kelas', 'hari', 'jam_mulai', 'jam_selesai', 'kuota']],
        'pertemuan_kuliah' => ['label' => 'Pertemuan kuliah', 'id' => 'id_pertemuan', 'fields' => ['id_kelas', 'pertemuan_ke', 'tanggal', 'materi_pembahasan', 'metode']],
        'presensi' => ['label' => 'Presensi', 'id' => 'id_presensi', 'fields' => ['id_pertemuan', 'id_mahasiswa', 'status_kehadiran', 'keterangan']],
        'perubahan_krs' => ['label' => 'Perubahan KRS', 'id' => 'id_kprs', 'fields' => ['id_krs', 'id_kelas', 'jenis_perubahan', 'tgl_pengajuan', 'alasan', 'status_persetujuan', 'tgl_persetujuan']],
        'krs_detail' => ['label' => 'Detail KRS', 'id' => 'id_krs_detail', 'fields' => ['id_krs', 'id_kelas', 'status_ambil']],
        'nilai' => ['label' => 'Nilai', 'id' => 'id_nilai', 'fields' => ['id_krs_detail', 'nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir', 'nilai_huruf', 'bobot_mutu', 'is_terkunci', 'updated_at']],
        'tagihan_kuliah' => ['label' => 'Tagihan kuliah', 'id' => 'id_tagihan', 'fields' => ['id_mahasiswa', 'id_tahun_akademik', 'no_invoice', 'nominal_tagihan', 'batas_pembayaran', 'status_bayar']],
        'pembayaran' => ['label' => 'Pembayaran', 'id' => 'id_pembayaran', 'fields' => ['id_tagihan', 'tgl_bayar', 'jumlah_bayar', 'metode_bayar', 'bukti_bayar', 'status_verifikasi']],
        'tugas_akhir' => ['label' => 'Tugas akhir', 'id' => 'id_tugas_akhir', 'fields' => ['id_mahasiswa', 'id_dosen_pembimbing_1', 'id_dosen_pembimbing_2', 'id_tahun_akademik', 'judul_ta', 'tgl_pengajuan', 'status_ta']],
        'bimbingan_ta' => ['label' => 'Bimbingan tugas akhir', 'id' => 'id_bimbingan', 'fields' => ['id_tugas_akhir', 'id_dosen', 'tgl_bimbingan', 'catatan_revisi', 'status_acc']],
        'sidang_yudisium' => ['label' => 'Sidang dan yudisium', 'id' => 'id_sidang', 'fields' => ['id_tugas_akhir', 'id_ruangan', 'tgl_sidang', 'nilai_sidang', 'status_kelulusan', 'no_sk_yudisium', 'tgl_yudisium']],
    ],
];
