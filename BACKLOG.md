# Backlog Pengembangan SIAKAD

Daftar ini merangkum celah fitur dan alur yang perlu diperbaiki atau dilengkapi berdasarkan pemeriksaan codebase. Prioritas:

- **P0** — menghambat penggunaan alur inti.
- **P1** — penting untuk kelengkapan operasional.
- **P2** — pengembangan lanjutan atau prasyarat sebelum produksi.

## Prioritas tinggi

### 1. [P0] Rapikan navigasi halaman pembayaran

Halaman Livewire menggunakan layout Laravel terpisah dari navigasi React. Navigasi pembayaran sudah ada, tetapi menu mahasiswa belum mencakup semua bagian (misalnya Profil dan Cuti) dan bisa perlu digulir pada layar kecil.

- Samakan perilaku navigasi pembayaran dengan portal utama.
- Pastikan tombol kembali membawa pengguna ke bagian yang tepat sesuai role.
- Pastikan menu dan tombol keluar dapat diakses di desktop maupun mobile.
- Periksa tautan untuk mahasiswa dan admin.

Rujukan: `backend/resources/views/layouts/payments.blade.php`.

### 2. [P0] Reproduksi dan perbaiki bug admin membuat akun mahasiswa

Form pemilihan role Mahasiswa dan API pembuatan record mahasiswa sudah tersedia. Keluhan bahwa admin tidak dapat membuat akun mahasiswa perlu direproduksi sebagai bug alur.

- Uji pembuatan akun dari portal admin sampai selesai.
- Pastikan akun muncul pada daftar, dapat login, dan memiliki profil mahasiswa yang terhubung.
- Pastikan program studi, angkatan, dan dosen wali tersimpan dengan benar.
- Tampilkan error jika pemuatan pilihan dosen wali gagal; jangan menelan error tanpa pesan.

Rujukan: `frontend/src/pages/AdminAccounts.jsx`, `backend/app/Http/Controllers/Api/AdminMasterController.php`.

### 3. [P1] Buat halaman Perwalian

Belum ditemukan halaman/API Perwalian khusus; yang tersedia saat ini adalah alur persetujuan KRS dosen wali.

- Buat daftar mahasiswa perwalian untuk dosen.
- Tampilkan ringkasan KRS, nilai, presensi, cuti, dan tagihan mahasiswa.
- Sediakan catatan konsultasi/pertemuan perwalian.
- Tampilkan identitas dosen wali dan status tindak lanjut pada portal mahasiswa.
- Batasi akses agar dosen hanya melihat mahasiswa perwaliannya.

Rujukan alur terkait: `frontend/src/pages/LecturerDashboard.jsx`, `backend/app/Http/Controllers/Api/LecturerKrsController.php`.

### 4. [P1] Tambahkan edit profil mahasiswa dan penugasan ulang dosen wali oleh admin

Admin dapat membuat akun dan mengubah status aktif, tetapi belum memiliki alur edit data akun/mahasiswa yang lengkap.

- Tambahkan edit data kontak dan data akademik mahasiswa.
- Tambahkan aksi mengganti dosen wali.
- Validasi perubahan dan tampilkan konfirmasi sebelum menyimpan.
- Lindungi data historis yang bergantung pada identitas mahasiswa.

### 5. [P1] Tambahkan pengajuan koreksi presensi mahasiswa

Dosen dapat mencatat presensi, tetapi belum ditemukan alur koreksi presensi yang diajukan mahasiswa.

- Mahasiswa dapat melaporkan presensi yang dianggap salah dengan alasan.
- Dosen dapat meninjau dan menyetujui/menolak koreksi.
- Simpan status dan riwayat perubahan presensi.
- Batasi pengajuan pada kelas dan pertemuan milik mahasiswa tersebut.

### 6. [P1] Tambahkan alasan penolakan pembayaran

Admin sudah dapat menyetujui atau menolak pembayaran, tetapi alur penolakan belum meminta alasan.

- Wajibkan catatan alasan ketika menolak pembayaran.
- Tampilkan alasan dan status terbaru di riwayat pembayaran mahasiswa.
- Simpan catatan pada riwayat verifikasi.

Rujukan: `backend/app/Livewire/Payments/AdminPaymentReviewPage.php`, `backend/resources/views/livewire/payments/admin-payment-review-page.blade.php`.

### 7. [P1] Buat alur lupa/reset kata sandi

Fitur ubah kata sandi setelah login sudah ada; formulir pemulihan saat pengguna tidak bisa login belum ditemukan.

- Sediakan alur permintaan reset yang aman.
- Gunakan token sekali pakai dengan masa berlaku.
- Jangan mengungkap apakah alamat email terdaftar.
- Sediakan pengiriman email atau prosedur bantuan petugas yang jelas.

### 8. [P1] Tambahkan tes alur end-to-end tiga role

Uji alur utama lintas role, bukan hanya halaman secara terpisah.

- Admin membuat akun mahasiswa.
- Mahasiswa login dan mengajukan KRS.
- Dosen wali meninjau pengajuan KRS.
- Mahasiswa mengajukan pembayaran.
- Admin memverifikasi atau menolak pembayaran.
- Pastikan akses endpoint ditolak untuk role yang tidak berwenang.
- Uji navigasi pembayaran pada desktop dan layar kecil.

## Pekerjaan lanjutan

### 9. [P1] Tambahkan edit/arsip data akademik

Endpoint admin yang ditemukan untuk mata kuliah, ruangan, penawaran kelas, dan tahun akademik terutama menangani pembuatan data atau aktivasi tahun.

- Tambahkan edit data yang aman.
- Tambahkan nonaktif/arsip alih-alih menghapus data yang sudah dipakai.
- Cegah perubahan yang merusak jadwal atau rekam akademik historis.

### 10. [P1] Tangani lebih dari 200 akun pada halaman admin

Endpoint daftar akun saat ini membatasi hasil hingga 200 akun.

- Tambahkan pagination di API dan UI.
- Pindahkan pencarian/filter ke server agar mencakup semua akun.
- Pastikan perubahan status akun bekerja pada halaman berikutnya.

Rujukan: `backend/app/Http/Controllers/Api/AdminDashboardController.php`, `frontend/src/pages/AdminAccounts.jsx`.

### 11. [P2] Tambahkan ekspor laporan admin

Sediakan ekspor CSV/XLSX untuk daftar mahasiswa/dosen, KRS, cuti, tagihan, dan pembayaran, dengan filter periode serta role.

### 12. [P2] Tambahkan tindak lanjut bantuan

Asisten bantuan saat ini menjawab dari FAQ lokal dan menyediakan tautan email.

- Tambahkan formulir tiket bantuan.
- Simpan kategori, pesan, status, dan riwayat tindak lanjut petugas.
- Sediakan antrean tiket untuk admin/petugas dan status tiket bagi pengguna.

### 13. [P2] Integrasikan payment gateway sebelum transaksi nyata

QR, VA, dan rekening pada aplikasi saat ini merupakan simulasi; pembayaran diproses melalui verifikasi manual.

- Pilih penyedia gateway dan integrasikan pembayaran.
- Verifikasi callback secara aman dan idempoten.
- Tambahkan rekonsiliasi, status gagal/kedaluwarsa, dan pencatatan transaksi.
- Jangan aktifkan transaksi uang sungguhan sebelum pengujian dan konfigurasi produksi selesai.

### 14. [P2] Tambahkan audit log tindakan penting

Catat aktor, waktu, jenis tindakan, dan perubahan sebelum/sesudah untuk:

- Perubahan akun dan penetapan dosen wali.
- Persetujuan/penolakan KRS dan cuti.
- Perubahan nilai dan presensi.
- Verifikasi/penolakan pembayaran.

## Catatan fitur yang sudah tersedia

- Portal mahasiswa, dosen, dan admin.
- Pengelolaan dasar akun: pembuatan akun dan aktif/nonaktifkan akun.
- KRS mahasiswa dan persetujuan dosen wali.
- Pengajuan serta persetujuan cuti.
- Presensi dan pengelolaan nilai dosen.
- Alur tugas akhir dan sidang.
- Halaman verifikasi pembayaran admin dan riwayat pembayaran.
- Pembayaran saat ini masih simulasi/manual, bukan payment gateway.
