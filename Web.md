PENJELASAN GARIS BESAR KODE WEBSITE SIAKAD
==========================================

TUJUAN WEBSITE
--------------
Website ini adalah SIAKAD (Sistem Informasi Akademik), yaitu portal untuk
membantu kegiatan akademik kampus. Terdapat tiga jenis pengguna utama:
mahasiswa, dosen, dan administrator. Setiap pengguna memiliki halaman dan
wewenang yang berbeda.

Secara sederhana, mahasiswa menggunakan website untuk melihat dan mengurus
informasi akademiknya, dosen untuk mengelola kegiatan mengajar dan bimbingan,
sedangkan administrator untuk mengatur data serta proses akademik kampus.


TEKNOLOGI DAN SUSUNAN APLIKASI
------------------------------
1. Frontend: React dan JavaScript
   Folder: frontend/
   Bagian ini membentuk halaman yang dilihat dan digunakan pengguna, seperti
   menu, formulir, tabel, dashboard, notifikasi, dan tampilan login.

2. Backend: Laravel dan PHP
   Folder: backend/
   Bagian ini menerima permintaan dari frontend, memeriksa pengguna dan hak
   aksesnya, menjalankan aturan akademik, membaca atau mengubah data, lalu
   mengirim hasil kembali ke frontend.

3. Database: MongoDB
   Data disimpan dalam collection MongoDB, misalnya users, mahasiswa, dosen,
   mata_kuliah, krs, nilai, presensi, tagihan_kuliah, dan pembayaran. Nama
   collection dan struktur data disesuaikan dengan kebutuhan/ERD proyek.

4. Livewire
   Digunakan di halaman pembayaran Laravel agar formulir pembayaran dapat
   berinteraksi dengan backend tanpa harus membuat seluruh halaman tersebut
   sebagai komponen React.

Gambaran komunikasi:
Pengguna -> halaman React atau Livewire -> backend Laravel -> MongoDB
Hasil pemrosesan dikirim kembali ke halaman untuk ditampilkan.


FITUR MAHASISWA
---------------
Mahasiswa dapat menggunakan portal untuk:
- Melihat ringkasan informasi akademik.
- Melihat mata kuliah, kelas, jadwal, dan teman sekelas.
- Mengajukan KRS dan melihat status persetujuannya.
- Melihat nilai, hasil studi, dan transkrip.
- Melihat presensi serta mengajukan koreksi presensi.
- Melihat tagihan dan riwayat pembayaran.
- Mengajukan cuti kuliah.
- Mengajukan atau memantau tugas akhir dan bimbingan.
- Melihat profil, notifikasi, serta mengubah informasi akun yang diizinkan.
- Mengirim tiket bantuan kepada petugas.


FITUR DOSEN
-----------
Dosen menggunakan portal untuk:
- Melihat kelas yang diampu.
- Mencatat pertemuan kuliah dan mengelola presensi.
- Memasukkan atau memperbarui nilai mahasiswa.
- Meninjau pengajuan KRS atau perubahan KRS dari mahasiswa bimbingan.
- Menangani permintaan koreksi presensi.
- Melihat ringkasan mahasiswa bimbingan dan mencatat konsultasi perwalian.
- Mengelola tahap tugas akhir, menambah catatan bimbingan, dan mengisi hasil
  sidang jika data sidangnya tersedia.


FITUR ADMINISTRATOR
-------------------
Administrator mengelola data dan proses utama kampus, antara lain:
- Akun pengguna dan informasi akademik dasar.
- Fakultas, program studi, mata kuliah, ruangan, kelas, serta tahun akademik.
- Pengajuan cuti dan antrean pembayaran.
- Jadwal dan data sidang tugas akhir.
- Tiket bantuan yang memerlukan tindak lanjut.
- Laporan akademik yang dapat diekspor.
- Riwayat aktivitas penting melalui audit log.


PEMBAYARAN
----------
Mahasiswa dapat melihat tagihan dan mengajukan pembayaran. Untuk metode manual,
mahasiswa dapat mengisi jumlah pembayaran dan mengunggah bukti pembayaran.
Administrator kemudian meninjau dan memverifikasi pengajuan tersebut.

Integrasi DOKU disediakan untuk proses checkout elektronik. Pengaktifan integrasi
bergantung pada konfigurasi merchant dan environment; secara default, proyek
menggunakan pengaturan sandbox atau pembayaran manual/simulasi. Informasi rahasia
seperti kredensial gateway disimpan dalam konfigurasi environment, bukan ditulis
langsung di kode.


BAGIAN PENTING DI DALAM REPOSITORY
----------------------------------
frontend/src/
  Kode React untuk halaman dan komponen antarmuka. App.jsx mengatur halaman,
  navigasi, dan alur utama. Folder components berisi bagian UI yang dipakai
  ulang, sedangkan pages berisi halaman fitur mahasiswa, dosen, dan admin.

frontend/src/lib/api.js
  Helper untuk mengirim permintaan HTTP ke API, menyertakan token login,
  menangani pesan kesalahan, dan menyediakan fungsi tampilan umum seperti
  format mata uang.

backend/routes/api.php
  Daftar alamat API untuk login, mahasiswa, dosen, administrator, pembayaran,
  dan fitur lainnya. Route menghubungkan URL dengan controller yang memprosesnya.

backend/routes/web.php
  Route untuk halaman Laravel seperti pembayaran Livewire, unduhan dokumen,
  dan nota pembayaran.

backend/app/Http/Controllers/
  Controller menerima permintaan, menjalankan proses untuk suatu fitur, dan
  mengembalikan data atau respons. Controller dipisah menurut lingkup fitur
  dan peran, misalnya mahasiswa, dosen, admin, pembayaran, dan tugas akhir.

backend/app/Http/Middleware/
  Pemeriksaan sebelum pengguna mengakses route, seperti memastikan sudah login
  dan memastikan peran pengguna sesuai.

backend/app/Models/
  Model untuk berinteraksi dengan data MongoDB. AcademicRecord dipakai untuk
  collection data akademik, sedangkan User menangani akun pengguna.

backend/app/Services/
  Kumpulan proses pendukung yang dapat digunakan controller atau komponen lain,
  contohnya aturan kelayakan akademik, pencatatan audit, dan integrasi pembayaran.

backend/app/Livewire/Payments/
  Logika interaktif halaman pembayaran mahasiswa dan halaman pemeriksaan
  pembayaran oleh administrator.

backend/resources/views/
  Template HTML server-side untuk Livewire, email, tampilan dokumen, nota,
  dan beberapa halaman Laravel.

backend/config/academic.php
  Pengaturan nama collection akademik, label, identitas data, dan field yang
  digunakan oleh pengelolaan data akademik.

backend/database/seeders/
  Pengisi data awal atau akun demo untuk membantu menyiapkan database
  pengembangan/pengujian.

backend/tests/
  Tes otomatis untuk memeriksa alur seperti autentikasi, KRS, pembayaran,
  presensi, akun, laporan, dan fitur lainnya agar perubahan kode tidak merusak
  perilaku aplikasi.


ALUR UMUM SAAT FITUR DIGUNAKAN
------------------------------
1. Pengguna masuk dengan akun yang sesuai.
2. Backend memeriksa identitas dan peran pengguna.
3. Frontend menampilkan menu sesuai peran dan meminta data yang diperlukan.
4. Backend menjalankan aturan fitur dan membaca atau menyimpan data di MongoDB.
5. Backend mengirim hasil atau pesan kesalahan.
6. Frontend memperbarui tampilan agar pengguna mengetahui hasil tindakannya.

Contoh: saat mahasiswa mengirim KRS, aplikasi mengirim data pilihan kelas ke
backend. Backend memeriksa aturan pengajuan dan menyimpan KRS ke MongoDB.
Dosen wali kemudian dapat meninjau pengajuan tersebut melalui portal dosen.


RINCIAN MODUL MAHASISWA
----------------------
Halaman mahasiswa terutama disusun di frontend/src/pages/AcademicPages.jsx dan
frontend/src/pages/CourseRegistrationPage.jsx. Komponen pendukung seperti login,
profil, notifikasi, dan bantuan berada di frontend/src/components/.

- Ringkasan akademik: menampilkan informasi inti mahasiswa, jadwal, ringkasan
  kelas, tagihan, serta informasi yang perlu ditindaklanjuti.
- Perkuliahan: melihat mata kuliah dan informasi kelas yang diambil.
- Teman sekelas: melihat nama dan NIM peserta lain di kelas bersama, berdasarkan
  KRS yang disetujui di tahun akademik aktif.
- Pengambilan KRS: memilih kelas yang tersedia dan mengajukan KRS untuk diperiksa
  dosen wali.
- Perubahan KRS/KPRS: mengajukan perubahan kelas dan memantau persetujuannya.
- Nilai dan transkrip: melihat nilai semester serta ringkasan hasil studi.
- Presensi: melihat catatan kehadiran dan meminta koreksi jika ada kesalahan.
- Keuangan: melihat tagihan, jumlah yang sudah dibayar, sisa tagihan, serta
  riwayat pembayaran.
- Cuti kuliah: mengirim permohonan cuti beserta alasan dan memantau statusnya.
- Tugas akhir: melihat atau mengajukan informasi tugas akhir serta memantau
  bimbingan dan status terkait.
- Profil dan akun: melihat atau mengubah informasi yang memang diizinkan.
- Notifikasi dan bantuan: membaca pemberitahuan dan mengirim pertanyaan atau
  tiket bantuan kepada petugas kampus.


RINCIAN MODUL DOSEN
-------------------
Halaman dosen dibagi ke beberapa komponen di frontend/src/pages/, seperti
LecturerDashboard.jsx, LecturerClassList.jsx, LecturerTeaching.jsx,
LecturerAttendance.jsx, LecturerGrades.jsx, LecturerKrsRequests.jsx,
LecturerAdvising.jsx, dan LecturerThesis.jsx.

- Dashboard dosen: ringkasan kelas dan pekerjaan yang perlu ditangani.
- Kelas yang diampu: membatasi daftar kelas berdasarkan penugasan dosen.
- Pertemuan dan presensi: mencatat pertemuan, materi, serta kehadiran mahasiswa.
- Koreksi presensi: meninjau permintaan koreksi untuk kelas terkait.
- Nilai: mengisi komponen nilai dan hasil akhir; nilai yang sudah dikunci
  dilindungi agar tidak diubah sembarangan.
- KRS dan KPRS: meninjau pengajuan mahasiswa bimbingan, memberi keputusan, dan
  mencatat alasan atau catatan.
- Perwalian: melihat informasi mahasiswa bimbingan dan menyimpan catatan
  konsultasi serta tindak lanjut.
- Bimbingan tugas akhir: melihat daftar mahasiswa bimbingan, mengatur tahap TA,
  menambahkan catatan konsultasi, serta mengisi hasil sidang bila tersedia.


RINCIAN MODUL ADMINISTRATOR
---------------------------
Halaman admin disusun dalam frontend/src/pages/Admin*.jsx dan dibungkus oleh
frontend/src/pages/AdminDashboard.jsx. Admin bertanggung jawab atas pengaturan
data dan antrean proses kampus.

- Dashboard dan ringkasan: melihat keadaan umum data serta antrean.
- Akun pengguna: mencari dan mengelola akun sesuai batasan yang berlaku.
- Data akademik: mengelola data seperti fakultas, program studi, dosen,
  mahasiswa, mata kuliah, ruangan, dan data pendukung lainnya.
- Tahun akademik: membuat atau mengaktifkan periode akademik.
- Penawaran kelas: membuat kelas untuk periode tertentu, menentukan dosen,
  jadwal, ruangan, dan kuota; pembuatan beberapa kelas sekaligus juga tersedia.
- Arsip data akademik: mengarsipkan data yang sudah tidak dipakai tanpa
  menghilangkan catatan historis yang masih diperlukan.
- Tagihan: membuat atau memeriksa tagihan mahasiswa.
- Sidang tugas akhir: mengatur jadwal, ruangan, dan data sidang/yudisium.
- Cuti: meninjau permohonan dan mencatat keputusan.
- Tiket bantuan: melihat tiket mahasiswa dan memberi balasan.
- Laporan: mengekspor laporan akademik yang tersedia dengan filter tertentu.
- Audit log: memeriksa rekam perubahan penting, termasuk pelaku dan perubahan
  yang dilakukan.
- Pembayaran: meninjau bukti pembayaran manual serta memeriksa transaksi gateway.


LOGIN, HAK AKSES, DAN KEAMANAN DASAR
------------------------------------
Login ditangani backend melalui AuthController dan halaman frontend melalui
LoginPage.jsx. Setelah login, aplikasi menggunakan token untuk meminta data
yang memerlukan autentikasi. Helper frontend/src/lib/api.js menyertakan token
tersebut pada permintaan API.

Middleware EnsureAcademicUser memeriksa bahwa permintaan berasal dari pengguna
yang sudah terautentikasi. Middleware EnsureAcademicAdmin membatasi route khusus
administrator. Controller juga memeriksa peran dan hubungan data yang diperlukan,
misalnya dosen hanya mengubah kelas yang menjadi tanggung jawabnya.

PasswordResetController menangani alur permintaan reset dan penggantian kata
sandi. Pengiriman email memerlukan konfigurasi mail server yang sesuai.
Pembatasan jumlah permintaan juga diterapkan pada beberapa route untuk membantu
mencegah penyalahgunaan.


PETA BACKEND LEBIH RINCI
------------------------
backend/routes/api.php
  Pintu masuk untuk komunikasi data berbentuk JSON. Route dikelompokkan untuk
  pengguna umum yang sudah login, admin, dan dosen.

backend/routes/web.php
  Pintu masuk untuk halaman Livewire, unduhan PDF KRS/KHS, nota, serta file bukti
  pembayaran yang dilindungi autentikasi dan hak akses.

backend/app/Http/Controllers/Api/
  Logika endpoint API. Nama controller umumnya menunjukkan fitur yang dikelola:
  Auth untuk login, Student untuk fitur mahasiswa, Lecturer untuk dosen, Admin
  untuk administrator, dan controller khusus seperti pembayaran atau laporan.

backend/app/Http/Controllers/AcademicDocumentController.php
  Membuat dokumen akademik yang dapat diunduh, seperti KRS dan KHS.

backend/app/Http/Middleware/
  Pemeriksaan autentikasi dan peran sebelum controller dijalankan.

backend/app/Models/AcademicRecord.php dan User.php
  Lapisan model untuk membaca dan menyimpan data di MongoDB.

backend/app/Services/
  Proses lintas fitur yang lebih baik dipisahkan dari controller, termasuk
  kelayakan akademik, audit, instruksi pembayaran, serta komunikasi dengan DOKU.

backend/app/Services/DokuSignature.php dan DokuCheckoutService.php
  Membantu membuat permintaan checkout dan memeriksa tanda tangan/respons
  notifikasi dari payment gateway. Ini menjaga agar status pembayaran tidak
  hanya ditentukan dari tampilan browser.

backend/app/Livewire/Payments/
  Proses interaktif untuk mahasiswa yang mengirim pembayaran serta admin yang
  memeriksa pembayaran.

backend/resources/views/
  Template untuk halaman Livewire, layout pembayaran, email reset sandi, dan
  dokumen akademik.


DATA YANG DIKELOLA
------------------
Collection utama MongoDB dapat dikelompokkan menjadi:

- Akun dan struktur kampus: users, admin, dosen, mahasiswa, fakultas, prodi.
- Kalender dan penawaran akademik: tahun_akademik, mata_kuliah, ruangan,
  mengampu, dan kelas_perkuliahan.
- Proses kuliah: krs, krs_detail, perubahan_krs, pertemuan_kuliah, presensi,
  koreksi_presensi, dan nilai.
- Administrasi mahasiswa: pengajuan_cuti, perwalian, tugas_akhir,
  bimbingan_ta, dan sidang_yudisium.
- Keuangan: tagihan_kuliah dan pembayaran.
- Layanan dan jejak sistem: tiket_bantuan, riwayat_tiket, notifikasi, serta
  audit_log.

Daftar collection dan field akademik yang dapat dikelola aplikasi tercatat di
backend/config/academic.php. Seeder di backend/database/seeders/ dapat membuat
collection yang diperlukan dan mengisi data awal/demo untuk pengembangan.
Data sensitif seperti kata sandi disimpan dalam bentuk hash, bukan sebagai teks
biasa.


CONTOH ALUR DATA
----------------
Contoh pengajuan KRS:
1. Mahasiswa memilih kelas di halaman React.
2. Halaman mengirim pilihan melalui helper api.js ke endpoint KRS.
3. Middleware memeriksa login; controller memeriksa periode, kelas, kuota, dan
   aturan pengajuan.
4. Data pengajuan disimpan di collection KRS dan detail KRS.
5. Dosen wali melihat pengajuan pada portal dosen dan memberi keputusan.
6. Mahasiswa memuat ulang halaman dan melihat status terbaru.

Contoh pembayaran:
1. Mahasiswa membuka halaman pembayaran Livewire.
2. Backend menampilkan tagihan dan menghitung saldo yang belum dibayar.
3. Untuk pembayaran manual, mahasiswa mengisi jumlah dan mengunggah bukti.
4. Admin memeriksa bukti dan menerima atau menolak pembayaran.
5. Untuk DOKU, backend membuat checkout dan memverifikasi callback/status
   transaksi sebelum memperbarui pembayaran serta status tagihan.

Contoh bimbingan:
1. Dosen membuka daftar mahasiswa bimbingan.
2. Dosen menambahkan catatan atau memperbarui status TA melalui halaman React.
3. Backend memastikan dosen berhak mengelola proyek tersebut.
4. Catatan/status disimpan di MongoDB, lalu data terbaru ditampilkan kembali.


TAMPILAN DAN PENGALAMAN PENGGUNA
--------------------------------
frontend/src/App.jsx merupakan pengatur utama aplikasi React. File tersebut
mengelola sesi login, navigasi, pemilihan halaman, dan pemuatan data dasar.
Halaman-halaman dibuat sebagai komponen supaya bagian antarmuka dapat dipisah
berdasarkan tugasnya.

frontend/src/App.css dan frontend/src/index.css mengatur gaya halaman. Bootstrap
dan Bootstrap Icons membantu komponen visual seperti tombol, ikon, tabel, dan
alert. Komponen menampilkan keadaan memuat, data kosong, dan kesalahan agar
pengguna mengetahui apa yang sedang terjadi.

Vite digunakan untuk menjalankan server pengembangan dan membuat hasil build
frontend. Konfigurasi proxy mengarahkan permintaan API dari frontend ke backend
Laravel saat aplikasi dijalankan secara lokal.


TES DAN PEMELIHARAAN
--------------------
backend/tests/Feature/
  Tes alur API dan fitur penting, termasuk login, pembatasan peran, pembayaran,
  KRS, presensi, akun, laporan, dan layanan bantuan.

backend/tests/Unit/
  Tes unit untuk bagian yang dapat diuji secara terisolasi.

Perintah pemeriksaan yang tersedia:
- Backend: cd backend; php artisan test
- Format PHP: cd backend; vendor/bin/pint --test
- Lint frontend: cd frontend; npm run lint
- Build frontend: cd frontend; npm run build

Tes otomatis membantu memastikan bahwa perubahan pada satu fitur tidak
menyebabkan fitur lain berhenti bekerja.


CATATAN PENGOPERASIAN
---------------------
Frontend dan backend dijalankan sebagai bagian terpisah: server Vite menyajikan
React, sedangkan Laravel menyediakan API dan halaman Livewire. MongoDB Server
harus dapat diakses oleh backend. Alamat database, mail server, dan kredensial
gateway diatur melalui file environment lokal, bukan ditanam langsung di kode.

Pembayaran gateway memerlukan kredensial merchant dan URL callback yang benar.
Sebelum dipakai untuk transaksi nyata, integrasi harus dikonfigurasi dan diuji
sesuai lingkungan merchant. Akun demo dan konfigurasi pengembangan bukan untuk
dipakai sebagai akun produksi.


KESIMPULAN
----------
Kode website ini dibagi menjadi tiga tanggung jawab utama: React mengurus
tampilan dan interaksi pengguna, Laravel mengurus proses serta aturan bisnis,
dan MongoDB menyimpan data aplikasi. Fitur-fitur disusun berdasarkan kebutuhan
mahasiswa, dosen, dan administrator supaya proses akademik dapat dikelola dalam
satu portal. File dan folder dipisah menurut perannya agar fitur lebih mudah
dipahami, diuji, dan dikembangkan.
