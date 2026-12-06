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

Pemulihan kata sandi mengirim tautan sekali pakai yang berlaku 60 menit. Atur `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, kredensial SMTP, dan `MAIL_FROM_ADDRESS` di `backend/.env` untuk mengirim email. Mailer `log`/`array` sengaja tidak mengaktifkan reset karena dapat membocorkan token ke log; jika email belum tersedia, pengguna harus menghubungi petugas akademik. `APP_URL` backend harus menunjuk ke origin frontend agar tautan reset membuka aplikasi.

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

Mahasiswa dapat mengajukan pembayaran dan mengunggah bukti di `/pembayaran`. Administrator meninjau bukti dan menyelesaikan status tagihan di `/admin/pembayaran`. Transfer/VA manual tetap simulasi; sebelum digunakan, isi `PAYMENT_BANK_NAME`, `PAYMENT_ACCOUNT_NAME`, dan `PAYMENT_ACCOUNT_NUMBER` dengan rekening resmi kampus di `backend/.env`.

DOKU Checkout default-nya menggunakan sandbox. Untuk mengujinya, atur `PAYMENT_DOKU_ENABLED=true`, `DOKU_CLIENT_ID`, `DOKU_SECRET_KEY`, dan `DOKU_NOTIFICATION_URL` di `backend/.env`. URL notifikasi wajib HTTPS dan dapat dijangkau publik dari DOKU; daftarkan URL yang sama di DOKU Back Office. `DOKU_RETURN_URL` dapat diarahkan ke halaman pembayaran. Jangan kirim atau commit kredensial.

Endpoint API dan host checkout dapat ditentukan melalui `DOKU_API_BASE_URL` dan `DOKU_CHECKOUT_HOST`; nilai contoh pada `.env.example` tetap memakai sandbox. Untuk produksi, isi keduanya menggunakan host yang diberikan DOKU untuk merchant dan lingkungan produksi, kemudian gunakan kredensial merchant produksi. Aplikasi hanya menerima URL checkout HTTPS dengan host yang sama persis seperti konfigurasi. Jangan aktifkan transaksi produksi sebelum ada persetujuan kampus, callback publik, serta uji transaksi dan rekonsiliasi end-to-end.

## Alur administrator

Administrator masuk ke portal untuk melihat periode akademik aktif dan antrean KRS, cuti, serta pembayaran. Di **Data akademik**, admin dapat menambah/mengaktifkan periode dan membuat satu atau beberapa kelas untuk satu mata kuliah sekaligus, masing-masing dengan dosen, ruang, jadwal, dan kuota sendiri; sistem memeriksa bentrok dosen/ruangan dan kapasitas ruangan sebelum menyimpan batch. Mata kuliah, ruangan, kelas, dan periode yang belum dipakai dapat diedit; data yang sudah dipakai tidak diubah agar riwayat tetap utuh. Data yang tidak lagi dipakai dapat diarsipkan, bukan dihapus. Periode aktif dan kelas yang masih memiliki KRS pending/disetujui tidak dapat diarsipkan. Data arsip tidak tersedia untuk penawaran kelas atau jadwal sidang baru. Di **Akun pengguna**, daftar dapat dicari dan difilter di server serta dipaginasi; admin dapat mengedit kontak, program studi, angkatan, dan dosen wali mahasiswa tanpa mengubah NIM/ID historis, atau mengaktifkan maupun menonaktifkan akun. Akun yang sedang dipakai dan akun administrator aktif terakhir dilindungi. Di **Pengajuan cuti**, admin memberi keputusan dan catatan. Cuti yang disetujui mengubah status mahasiswa menjadi `cuti`. Pengguna yang sudah masuk dapat membuat tiket lewat widget **Bantuan** dan melihat status serta balasan; menu **Tiket bantuan** menjadi antrean tindak lanjut admin. Menu **Ekspor laporan** menyediakan unduhan CSV akun, KRS, cuti, tagihan, dan pembayaran dengan filter periode/role yang sesuai. **Audit log** menyimpan serta menampilkan aktor, waktu, jenis perubahan, dan nilai sebelum/sesudah untuk tindakan penting. Di `/admin/pembayaran`, admin memverifikasi pembayaran manual serta memeriksa status transaksi DOKU sesuai endpoint yang dikonfigurasi.

## Alur dosen

Dosen wali meninjau KRS mahasiswa bimbingan dan memberi keputusan beserta catatan. Di **Perwalian**, dosen melihat ringkasan KRS, nilai, presensi, cuti, dan tagihan mahasiswa bimbingan, lalu menyimpan catatan konsultasi beserta status tindak lanjut. Mahasiswa melihat identitas dosen wali dan catatan terbaru di ringkasan portalnya. Di **Kelas dan nilai**, dosen hanya melihat kelas yang diampu; dosen dapat mencatat pertemuan, mengisi atau memperbarui presensi mahasiswa dengan KRS yang disetujui, dan memasukkan komponen serta nilai akhir. Mahasiswa dapat mengajukan koreksi atas presensinya dengan alasan; hanya dosen pengampu kelas terkait yang dapat menyetujui atau menolak, dan persetujuan menyimpan riwayat koreksi. Nilai dapat dikunci setelah final; nilai terkunci tidak dapat diubah lewat portal. Perubahan keputusan KRS/KPRS, nilai, dan presensi juga dicatat pada audit log. Di **Bimbingan TA**, dosen pembimbing melihat riwayat konsultasi dan menambahkan catatan serta status revisi/persetujuan.

## Collection

`users`, `admin`, `fakultas`, `prodi`, `dosen`, `mahasiswa`, `mata_kuliah`, `tahun_akademik`, `ruangan`, `mengampu`, `pengajuan_cuti`, `krs`, `kelas_perkuliahan`, `pertemuan_kuliah`, `presensi`, `koreksi_presensi`, `perubahan_krs`, `krs_detail`, `nilai`, `tagihan_kuliah`, `pembayaran`, `tugas_akhir`, `bimbingan_ta`, `perwalian`, `sidang_yudisium`, `tiket_bantuan`, `riwayat_tiket`, dan `audit_log`.

## Pemeriksaan

- Backend: `cd backend; php artisan test`
- Format PHP: `cd backend; vendor/bin/pint --test`
- Frontend: `cd frontend; npm run lint; npm run build`
