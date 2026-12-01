# SIAKAD — Sistem Informasi Akademik

Portal akademik dengan frontend React JavaScript terpisah dari backend Laravel API. MongoDB digunakan sebagai database; collection dan field mengikuti ERD proyek.

## Kebutuhan

- PHP 8.3 atau lebih baru dan Composer
- Node.js 22 atau lebih baru
- MongoDB Server yang dapat diakses melalui URI lokal atau URI lain

MongoDB Compass adalah aplikasi pengelola database; pastikan MongoDB Server juga berjalan.

## Menyiapkan proyek

### Backend

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Atur `DB_URI` dan `DB_DATABASE` pada `backend/.env`, kemudian buat collection beserta data awal:

```powershell
php artisan db:seed
php artisan serve
```

### Frontend

Buka terminal baru dari folder proyek:

```powershell
cd frontend
npm install
npm run dev
```

Buka alamat Vite yang ditampilkan di terminal. Permintaan `/api`, halaman Livewire (`/pembayaran` dan `/admin/pembayaran`), serta endpoint Livewire diteruskan ke Laravel di `http://127.0.0.1:8000`. `APP_URL` backend harus memakai alamat frontend Vite agar interaksi Livewire tetap melalui proxy yang sama.

## Akun demo

- Mahasiswa utama: `2310101001` / `password`
- Mahasiswa untuk mencoba pengisian KRS: `2310101002` / `password`
- Dosen wali: `dosen` / `dosen12345`
- Administrator: `admin` / `admin12345`

Untuk menyiapkan akun demo pada database lokal yang sudah ada, jalankan `cd backend; php artisan db:seed --class=DemoAccountsSeeder`. Seeder membuka periode KRS demo mulai kemarin sampai 30 hari ke depan. Pengajuan mahasiswa kedua masuk ke daftar persetujuan dosen wali. Seeder akun demo hanya aktif pada environment `local` dan `testing`.

Seeder dapat dijalankan kembali tanpa menghapus data yang sudah ada. Ganti akun demo sebelum aplikasi digunakan di lingkungan produksi.

## Alur KRS

Mahasiswa kedua dapat memilih kelas pada menu **Ambil mata kuliah** dan mengirim pengajuan. Pengajuan berstatus menunggu dan menahan kuota kelas. Dosen wali masuk ke portal dosen untuk menyetujui atau menolak pengajuan dengan catatan; keputusan dan status KRS kemudian tampil pada dashboard mahasiswa. Pengajuan yang ditolak tidak menahan kuota dan dapat diajukan ulang selama periode masih dibuka.

## Pembayaran

Mahasiswa dapat mengajukan pembayaran dan mengunggah bukti di `/pembayaran`. Administrator meninjau bukti dan menyelesaikan status tagihan di `/admin/pembayaran`. Ini alur transfer manual, bukan gateway. Sebelum digunakan, isi `PAYMENT_BANK_NAME`, `PAYMENT_ACCOUNT_NAME`, dan `PAYMENT_ACCOUNT_NUMBER` dengan rekening resmi kampus di `backend/.env`.

## Alur administrator

Administrator masuk ke portal untuk melihat periode akademik aktif dan antrean KRS, cuti, serta pembayaran. Di **Data akademik**, admin dapat menambah/mengaktifkan periode dan membuat penawaran kelas; sistem memeriksa bentrok dosen/ruangan dan kapasitas ruangan. Di **Akun pengguna**, admin dapat mengaktifkan atau menonaktifkan akun tanpa menghapus riwayat; akun yang sedang dipakai dan akun administrator aktif terakhir dilindungi. Di **Pengajuan cuti**, admin memberi keputusan dan catatan. Cuti yang disetujui mengubah status mahasiswa menjadi `cuti`. Verifikasi bukti pembayaran tetap tersedia di `/admin/pembayaran`.

## Alur dosen

Dosen wali meninjau KRS mahasiswa bimbingan dan memberi keputusan beserta catatan. Di **Kelas dan nilai**, dosen hanya melihat kelas yang diampu; dosen dapat mencatat pertemuan, mengisi atau memperbarui presensi mahasiswa dengan KRS yang disetujui, dan memasukkan komponen serta nilai akhir. Nilai dapat dikunci setelah final; nilai terkunci tidak dapat diubah lewat portal. Skema nilai akhir, huruf, dan bobot mutu mengikuti pedoman program studi dan diisi manual karena ERD tidak menetapkan rumusnya. Di **Bimbingan TA**, dosen pembimbing melihat riwayat konsultasi dan menambahkan catatan serta status revisi/persetujuan.

## Collection

`users`, `admin`, `fakultas`, `prodi`, `dosen`, `mahasiswa`, `mata_kuliah`, `tahun_akademik`, `ruangan`, `mengampu`, `pengajuan_cuti`, `krs`, `kelas_perkuliahan`, `pertemuan_kuliah`, `presensi`, `perubahan_krs`, `krs_detail`, `nilai`, `tagihan_kuliah`, `pembayaran`, `tugas_akhir`, `bimbingan_ta`, dan `sidang_yudisium`.

## Pemeriksaan

- Backend: `cd backend; php artisan test`
- Format PHP: `cd backend; vendor/bin/pint --test`
- Frontend: `cd frontend; npm run lint; npm run build`
