# Backlog Pengembangan SIAKAD

Fitur yang telah diimplementasikan dari backlog sebelumnya sudah dikeluarkan dari daftar ini. Berikut pekerjaan yang masih belum selesai atau belum dapat diverifikasi.

## Pekerjaan tersisa

### 1. [P1] Jalankan seluruh tes backend pada environment dengan ekstensi MongoDB

Tes fitur baru sudah ditambahkan, tetapi belum dapat divalidasi penuh pada komputer ini karena ekstensi PHP MongoDB tidak dapat dimuat (`MongoDB\Driver\Manager` tidak ditemukan). Jalankan kembali seluruh suite setelah ekstensi tersedia dan aktif.

### 2. [P2] Aktifkan DOKU produksi setelah prasyarat merchant tersedia

DOKU Checkout sekarang dapat diarahkan ke endpoint dan host checkout sesuai environment. Transaksi produksi belum boleh diaktifkan sampai prasyarat merchant tersedia.

- Sediakan kredensial merchant produksi dan persetujuan kampus.
- Atur `DOKU_API_BASE_URL` dan `DOKU_CHECKOUT_HOST` sesuai dokumentasi merchant DOKU.
- Daftarkan callback HTTPS publik dan lakukan uji transaksi serta rekonsiliasi end-to-end.
- Jangan aktifkan transaksi produksi sebelum pengujian dan rekonsiliasi berhasil.

## Catatan

- `backend/.env.example` memakai endpoint sandbox sebagai default. Setiap environment memerlukan `PAYMENT_DOKU_ENABLED`, kredensial yang sesuai, `DOKU_API_BASE_URL`, `DOKU_CHECKOUT_HOST`, dan URL callback HTTPS yang dapat dijangkau publik.
- QR, VA, dan rekening manual tetap merupakan simulasi.
