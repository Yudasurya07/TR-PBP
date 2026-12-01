# SIAKAD API

API akademik berbasis Laravel 13 dan MongoDB. Data disimpan dalam collection terpisah sesuai ERD pada dokumen proyek.

## Menjalankan backend

1. Pastikan MongoDB Server aktif di `mongodb://127.0.0.1:27017`.
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan `DB_URI` dan `DB_DATABASE` jika diperlukan.
3. Jalankan `composer install`.
4. Jalankan `php artisan key:generate`.
5. Jalankan `php artisan db:seed` untuk membuat collection dan data demo.
6. Jalankan `php artisan serve`.

Endpoint API tersedia di `/api`. Akses data memerlukan token yang diperoleh dari `POST /api/login`.
Untuk halaman pembayaran Livewire, jalankan frontend Vite dan buka halaman melalui alamat frontend tersebut; `APP_URL` di `.env` harus sesuai dengan origin frontend.

## Akun demo

- Mahasiswa utama: `2310101001` / `password`
- Mahasiswa pengujian KRS: `2310101002` / `password`
- Dosen wali: `dosen` / `dosen12345`
- Administrator: `admin` / `admin12345`

Jalankan `php artisan db:seed --class=DemoAccountsSeeder` untuk menyiapkan akun pada database lokal yang sudah ada. Seeder hanya berjalan pada environment `local` dan `testing`; periode KRS demo dibuka dari kemarin sampai 30 hari setelah seeder dijalankan.

## Alur pembayaran

Mahasiswa mengajukan pembayaran di `/pembayaran`, melampirkan bukti transfer, lalu administrator meninjau dan mengubah status tagihan di `/admin/pembayaran`. Penyimpanan bukti bersifat privat. Halaman menampilkan rekening, virtual account, dan QR simulasi saja; detail tersebut tidak dapat menerima dana dan tidak terhubung ke payment gateway. Nota tagihan dapat diunduh sebagai PDF dari formulir pembayaran. Jangan gunakan data demo ini untuk transaksi sungguhan.

Ganti kredensial demo dan konfigurasi rekening sebelum deployment.

Menu pengisian KRS hanya tersedia untuk mahasiswa aktif saat periode KRS tahun akademik aktif dibuka dan belum mengajukan KRS pada periode tersebut. Pengajuan memeriksa bentrok jadwal, batas 24 SKS, dan kuota kelas. Dosen wali meninjau pengajuan melalui `GET /api/krs/review` dan `POST /api/krs/{id}/review`; mahasiswa melihat hasilnya pada dashboard. Menu tugas akhir tersedia bagi mahasiswa yang sudah memiliki pengajuan tugas akhir atau memenuhi syarat minimal SKS dan IPK; ambang default dapat disesuaikan melalui `THESIS_MINIMUM_CREDITS` dan `THESIS_MINIMUM_GPA` sesuai peraturan kampus.

## Pengujian

Jalankan `php artisan test`.
