# Bless POS

Bless POS adalah aplikasi Point of Sale (POS) dan manajemen operasional bisnis berbasis Laravel. Aplikasi pada direktori ini menyediakan dashboard, kasir, katalog produk, pengelolaan persediaan, pembelian, pelanggan, reservasi, loyalitas, gift card, laporan, dan administrasi tenant/foodcourt.

> **Cakupan paket:** arsip ini berisi aplikasi web Laravel `blessPos`. Layanan API terpisah dan aplikasi Flutter/mobile tidak disertakan di dalam ZIP ini.

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Persyaratan](#persyaratan)
- [Instalasi Lokal](#instalasi-lokal)
- [Konfigurasi Lingkungan](#konfigurasi-lingkungan)
- [Akun Demo](#akun-demo)
- [Perintah Pengembangan](#perintah-pengembangan)
- [Struktur Direktori](#struktur-direktori)
- [Aturan Stok](#aturan-stok)
- [Pengujian](#pengujian)
- [Keamanan dan Deployment](#keamanan-dan-deployment)
- [Status Integrasi](#status-integrasi)

## Fitur

### Operasional kasir
- Katalog produk untuk transaksi kasir.
- Pembuatan transaksi dan penyimpanan detail item.
- Perhitungan subtotal, diskon, pajak/biaya layanan sesuai konfigurasi alur kasir, pembayaran, dan kembalian.
- Metode web POS: tunai, QRIS, dan kartu. Untuk QRIS, nominal bayar otomatis mengikuti total akhir setelah diskon, voucher, dan penukaran poin; metode lain tetap memakai nominal bayar yang dimasukkan kasir.
- Riwayat transaksi.
- Meja pelanggan per lantai dengan QR unik, peta status meja, serta antrean pesanan QR yang dibayar di kasir.

### Produk dan persediaan
- Pengelolaan produk, kategori, SKU, barcode, harga modal, harga jual, dan foto produk.
- Pengaturan jumlah stok dan batas minimum stok per produk.
- Halaman Inventory dengan pencarian nama/SKU/barcode dan filter status.
- Ringkasan stok menipis, stok habis, dan stok cukup.
- Peringatan stok pada dashboard untuk tenant yang sedang masuk.
- Pembelian dan gudang dengan alur bayar sebelum terima: tombol bayar aktif
  saat pesanan belum dibayar; setelah pembayaran dicatat, tombol bayar
  dinonaktifkan dan tombol terima barang diaktifkan. Stok bertambah setelah
  barang diterima dan lolos pemeriksaan.

### Modul bisnis
- Supplier dan karyawan, dengan jabatan karyawan yang ditandai menggunakan warna.
- Absensi karyawan.
- CRM/pelanggan.
- Reservasi.
- Program loyalitas, saldo/riwayat poin pelanggan, dan penyesuaian poin yang diaudit.
- Gift card.
- Voucher dengan riwayat klaim, pengeditan, dan kontrol status.
- Pengaturan tenant, foodcourt, pengguna, peran, dan paket langganan.
- Status foodcourt dapat diaktifkan/nonaktifkan dari halaman **Foodcourt**;
  hanya foodcourt aktif yang tersedia saat membuat tenant.
- Menu **Pembayaran Paket** untuk pemilik tenant serta **Verifikasi
  Pembayaran** untuk admin. Pengajuan tunai/transfer menunggu persetujuan
  sebelum masa langganan diperpanjang.
- Dashboard tenant menampilkan nama paket dan tanggal akhir langganan setelah pembayaran disetujui admin.
- Profil pengguna dapat diperbarui dari aplikasi mobile; perubahan nama, email, telepon, dan foto tersimpan ke database dan public storage website yang sama.
- Laporan penjualan serta ekspor Excel/PDF.
- Ekspor laporan penjualan dan daftar karyawan mengikuti cakupan tenant; baris Excel diberi warna berdasarkan metode pembayaran (tunai/QRIS) atau jabatan karyawan.

#### Alur voucher dan poin

- Voucher mendukung diskon nominal/persentase, tanggal berlaku, batas penggunaan, edit, aktivasi/nonaktivasi, klaim pelanggan, dan riwayat pemakaian. Menonaktifkan voucher tidak menghapus riwayat klaim.
- Pengelola mengklaimkan voucher untuk pelanggan aktif sebelum dipakai di POS. Klaim hanya dapat digunakan sekali dan tunduk pada masa berlaku serta batas penggunaan voucher.
- Program loyalitas mengatur perolehan dan penukaran poin. POS mencatat poin yang didapat/ditukar, sementara CRM dan halaman Program Loyalitas menampilkan saldo pelanggan.
- Pengelola dapat menyesuaikan poin secara manual dengan mengisi jumlah dan alasan. Riwayat mencatat arah penyesuaian, alasan, waktu, dan akun pengelola.

### Akses dan isolasi data
- Autentikasi berbasis sesi Laravel.
- Middleware status tenant dan pembatasan peran.
- Data operasional difilter berdasarkan tenant atau foodcourt yang menjadi cakupan pengguna.
- Admin multi-tenant dapat memilih tenant pada modul voucher dan loyalitas; daftar, pelanggan, dan aksi dibatasi sesuai cakupan akun dan tenant terpilih.

## Teknologi

- PHP `^8.3`
- Laravel `^13.17`
- SQLite atau MySQL
- Composer
- Node.js dan npm
- Vite, Tailwind CSS, dan Alpine.js
- PHPUnit untuk pengujian

Versi paket yang tepat tercatat di `composer.lock` dan `package-lock.json`.

## Persyaratan

Pastikan lingkungan pengembangan menyediakan:

- PHP 8.3 atau lebih baru dengan ekstensi PHP yang dibutuhkan Laravel, termasuk PDO driver database yang dipilih, `mbstring`, `dom`, `xml`, `fileinfo`, `openssl`, dan `tokenizer`.
- Composer 2.
- Node.js versi LTS dan npm.
- SQLite untuk konfigurasi bawaan, atau MySQL jika menggunakan database server.

Periksa versi:

```bash
php -v
composer --version
node --version
npm --version
```

## Instalasi Lokal

1. Clone repository dan masuk ke direktori aplikasi:

   ```bash
   git clone https://github.com/vanness204/BlessPOS.git
   cd BlessPOS/blessPos
   ```

   Jika Anda menggunakan ZIP, ekstrak ZIP lalu masuk ke direktori `blessPos`.

2. Pasang dependensi PHP:

   ```bash
   composer install
   ```

3. Buat file konfigurasi lokal:

   ```bash
   cp .env.example .env
   ```

   Pada Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Buat file SQLite jika menggunakan database bawaan:

   ```bash
   # Linux/macOS
   touch database/database.sqlite
   ```

   Pada Windows PowerShell:

   ```powershell
   New-Item -ItemType File -Force database/database.sqlite
   ```

5. Buat application key:

   ```bash
   php artisan key:generate
   ```

6. Jalankan migrasi dan data demo:

   ```bash
   php artisan migrate --seed
   ```

   Pada instalasi yang sudah berjalan, jalankan `php artisan migrate` dari direktori aplikasi untuk menerapkan migrasi yang belum diterapkan, termasuk meja, sesi meja, dan pesanan QR.

   Atur `WEBSITE_URL` di `.env` website ke alamat host/domain yang bisa dibuka dari HP pelanggan. Alamat ini digunakan sebagai tujuan QR meja; untuk pengujian LAN gunakan IP komputer, bukan `localhost`.

7. Pasang dependensi frontend dan buat aset:

   ```bash
   npm install
   npm run build
   ```

8. Buat symbolic link untuk file publik:

   ```bash
   php artisan storage:link
   ```

9. Jalankan server lokal:

   ```bash
   php artisan serve
   ```

Buka `http://127.0.0.1:8000`.

## Konfigurasi Lingkungan

Konfigurasi utama berada di `.env`. Jangan commit file `.env` atau membagikan kredensial produksi.

### SQLite (bawaan)

```dotenv
APP_NAME="Bless POS"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

### MySQL (opsional)

Ubah konfigurasi database di `.env`, misalnya:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=blesspos
DB_USERNAME=blesspos
DB_PASSWORD=isi_password_lokal_anda
```

Buat database dan user MySQL terlebih dahulu, lalu jalankan migrasi.

### Variabel aplikasi tambahan

| Variabel | Kegunaan |
|---|---|
| `BLESSPOS_SUPPORT_WHATSAPP` | Nomor WhatsApp pusat bantuan; gunakan format nomor internasional tanpa tanda `+` dan spasi. |
| `BLESSPOS_SUBSCRIPTION_BANK_NAME` | Nama bank untuk transfer langganan; kosongkan untuk menonaktifkan transfer. |
| `BLESSPOS_SUBSCRIPTION_ACCOUNT_NAME` | Nama pemilik rekening pembayaran langganan. |
| `BLESSPOS_SUBSCRIPTION_ACCOUNT_NUMBER` | Nomor rekening tujuan transfer langganan. |
| `DB_BACKUP_PATH` | Direktori untuk menyimpan backup database terkompresi. |
| `MYSQL_DUMP_BINARY` | Nama/path utilitas `mysqldump` untuk backup MySQL/MariaDB. |

Isi tiga variabel rekening pada `.env` website dan `services/api/.env`.
Transfer hanya tersedia jika semua nilainya diisi. Semua pengajuan pembayaran
tetap menunggu verifikasi admin; jangan menaruh informasi rekening dalam kode
sumber.

Setelah mengubah konfigurasi, jalankan:

```bash
php artisan config:clear
php artisan cache:clear
```

Jika mengubah `.env` API, jalankan perintah yang sama dari folder
`services/api`, lalu mulai ulang server API.

## Akun Demo

Seeder menyediakan akun pengembangan berikut:

| Peran | Email | Password |
|---|---|---|
| Super Admin | `admin@blesspos.test` | `password` |
| Tenant Owner | `tenant@blesspos.test` | `password` |

Akun tersebut hanya untuk lingkungan lokal/pengujian. Segera ganti atau nonaktifkan sebelum aplikasi dipublikasikan.

## Perintah Pengembangan

Jalankan server Laravel:

```bash
php artisan serve
```

Jalankan Vite dalam mode pengembangan:

```bash
npm run dev
```

Buat ulang aset frontend:

```bash
npm run build
```

Periksa route yang terdaftar:

```bash
php artisan route:list
```

Periksa migrasi:

```bash
php artisan migrate:status
```

Format kode PHP dengan Laravel Pint:

```bash
vendor/bin/pint
```

## Struktur Direktori

```text
blessPos/
├── app/
│   ├── Http/Controllers/    # Controller web
│   ├── Http/Middleware/     # Middleware autentikasi/otorisasi tenant
│   ├── Models/              # Model Eloquent
│   └── Providers/
├── bootstrap/               # Bootstrap aplikasi Laravel
├── config/                  # Konfigurasi aplikasi
├── database/
│   ├── migrations/          # Skema database
│   └── seeders/             # Data awal/demo
├── public/                  # Entry point dan aset publik
├── resources/
│   ├── views/               # Blade views
│   ├── css/
│   └── js/
├── routes/                  # Definisi route web/auth
├── storage/                 # File runtime dan upload
├── tests/
│   ├── Feature/
│   └── Unit/
├── composer.json
├── package.json
└── README.md
```

## Aturan Stok

Status persediaan menggunakan `stock` dan `minimum_stock` pada produk aktif:

| Kondisi | Status |
|---|---|
| `stock <= 0` | Habis |
| `stock > 0`, `minimum_stock > 0`, dan `stock <= minimum_stock` | Menipis |
| `stock > 0` dan stok di atas batas minimum, atau batas minimum belum diatur (`0`) | Cukup |

Produk dengan batas minimum `0` tidak dihitung sebagai stok menipis. Produk habis dihitung secara terpisah agar ringkasan dashboard tidak mencampur stok habis dengan stok menipis.

Halaman Inventory mendukung:
- Filter **Semua status**, **Stok menipis**, **Stok habis**, dan **Stok cukup**.
- Pencarian berdasarkan nama produk, SKU, dan barcode.
- Ringkasan jumlah produk pada masing-masing status.
- Urutan daftar yang memprioritaskan produk habis dan menipis.

Dashboard menampilkan peringatan dan daftar produk menipis sesuai cakupan tenant/foodcourt pengguna.

### Alur pembelian stok

1. Buat catatan pembelian dari menu **Pembelian** dan pilih supplier, gudang,
   produk, jumlah, serta harga modal.
2. Pilih **Bayar Pembelian** untuk mencatat bahwa pembayaran telah dilakukan.
   Pembayaran tidak menambah stok.
3. Setelah pembayaran dicatat, periksa jumlah barang yang datang dan tanggal
   kedaluwarsanya, lalu pilih **Terima Barang**.
4. Hanya jumlah yang diterima yang ditambahkan ke stok dan batch persediaan.

Tombol **Terima Barang** tidak dapat digunakan sebelum pembayaran dicatat.
Server juga memeriksa status agar penerimaan atau pembayaran tidak dapat
diulang melalui permintaan langsung.

## Pengujian

Jalankan seluruh pengujian:

```bash
php artisan test
```

Atau jalankan satu file pengujian:

```bash
php artisan test --filter=LowStockInventoryTest
```

Pengujian inventory mencakup:
- Klasifikasi stok menipis, habis, dan cukup.
- Filter status stok.
- Pencarian berdasarkan SKU dan barcode.
- Peringatan stok pada dashboard tenant.

Pastikan ekstensi PHP yang dibutuhkan PHPUnit tersedia, terutama `dom`, `mbstring`, dan `xmlwriter`.

## Keamanan dan Deployment

Sebelum deployment:

1. Gunakan `APP_ENV=production` dan `APP_DEBUG=false`.
2. Buat `APP_KEY` yang unik dan rahasiakan file `.env`.
3. Gunakan database produksi dengan kredensial terbatas.
4. Jalankan migrasi melalui proses deployment yang terkontrol.
5. Jalankan `npm run build` dan optimasi konfigurasi Laravel.
6. Pastikan direktori `storage` dan `bootstrap/cache` dapat ditulis oleh user proses web.
7. Aktifkan HTTPS dan atur domain/cookie/session sesuai lingkungan.
8. Ganti akun demo dan kata sandi bawaan.
9. Jalankan scheduler Laravel setiap menit agar backup database dan penandaan Alpha otomatis berjalan.
10. Sertakan file upload dalam rencana backup terpisah.

Backup database dapat dijalankan manual dengan `php artisan db:backup`. Scheduler
membuat backup harian pada pukul 01.00. SQLite disalin dan dikompresi; MySQL/MariaDB
membutuhkan utilitas `mysqldump` yang dapat dijalankan oleh user aplikasi dan akun
database dengan hak baca yang sesuai. Uji pemulihan backup di lingkungan nonproduksi
secara berkala.

Pada server Linux, daftarkan scheduler menggunakan cron:

```cron
* * * * * cd /path/ke/blessPos && php artisan schedule:run >> /dev/null 2>&1
```

Di produksi, URL Laravel dipaksa menggunakan HTTPS dan cookie sesi secara default
ditandai `Secure`. Pastikan reverse proxy mengirim header HTTPS yang benar dan
setel `SESSION_SECURE_COOKIE=true` pada environment produksi.

Untuk pemulihan, aktifkan maintenance mode, simpan salinan database saat ini,
dekompresi file backup ke database SQLite atau impor dump SQL menggunakan klien
MySQL/MariaDB, lalu jalankan `php artisan migrate:status` dan verifikasi data
sebelum membuka aplikasi kembali.

Perintah optimasi yang umum digunakan:

```bash
php artisan optimize
```

Jangan jalankan seeder demo pada database produksi.

## Status Integrasi

Paket ZIP yang menjadi dasar dokumentasi ini hanya memuat aplikasi web Laravel. Integrasi dengan service API dan aplikasi Flutter/mobile perlu dikelola dan diuji dari source repository masing-masing apabila tersedia.
