# Bless POS

Sistem kasir dan manajemen usaha terintegrasi untuk tenant, outlet, dan foodcourt.

## Platform

- 🟢 Android melalui aplikasi Flutter
- 🔴 Windows desktop: layout responsif Flutter tersedia, tetapi target Windows belum dikonfigurasi
- Web admin melalui Laravel Blade
- REST API berbasis Laravel untuk aplikasi mobile/desktop

## Teknologi

- Flutter dan Dart
- Laravel 13
- Sanctum untuk autentikasi API
- SQLite untuk pengembangan/lokal
- MySQL dapat digunakan untuk lingkungan produksi

## Struktur Proyek

```text
apps/mobile_desktop/  Aplikasi Flutter Android; target Windows belum tersedia
blessPos/             Aplikasi web Laravel
services/api/         REST API Laravel untuk aplikasi mobile/desktop
```

## Status Pengembangan

Status saat ini: **MVP (Minimum Viable Product) inti sudah berjalan**.

Keterangan: 🟢 selesai/tersedia · 🟡 implementasi awal · 🔴 belum selesai.

| Area | Status |
|---|---|
| Autentikasi tenant dan token Sanctum | 🟢 Selesai |
| Pemilihan outlet dan PIN karyawan | 🟢 Selesai |
| Dashboard | 🟢 Selesai |
| POS dan penyimpanan transaksi | 🟢 Selesai |
| Riwayat transaksi | 🟢 Selesai |
| Produk, kategori, dan SKU | 🟢 Selesai |
| Inventory dan penyesuaian stok | 🟢 Selesai |
| Pembelian, penerimaan barang, dan supplier | 🟢 Selesai |
| Pelanggan/CRM | 🟢 Selesai |
| Karyawan, absensi, dan shift | 🟢 Selesai |
| Laporan transaksi | 🟢 Selesai |
| Pengaturan outlet | 🟢 Selesai |
| Reservasi | 🟢 Selesai |
| Program loyalitas | 🟢 Selesai |
| Gift card | 🟢 Selesai |
| Web dashboard dan modul manajemen | 🟡 Selesai sebagai implementasi awal |
| Multi-tenant dan foodcourt | 🟡 Implementasi awal tersedia |
| Integrasi data mobile dengan website | 🟡 Login, outlet tunggal per tenant, produk, PIN karyawan, dan transaksi POS sudah dipetakan; modul operasional lainnya masih perlu integrasi |
| Printer kasir/dapur | 🔴 Belum terimplementasi |
| Sinkronisasi offline mobile | 🔴 Belum terimplementasi |
| Finalisasi UI dan alur operasional lanjutan | 🔴 Dalam pengembangan |

🟢 Brand Bless POS menggunakan ikon kasir yang sama pada aplikasi mobile dan website
(halaman utama, login, navigasi dashboard, dan favicon).

Status modul mobile berwarna hijau menunjukkan implementasi pada skema API.
Integrasi skema API dengan database website masih bertahap; inventori,
pembelian, absensi, pelanggan/CRM, reservasi, loyalitas, gift card, laporan,
dan pengaturan belum seluruhnya menggunakan tabel website.

## Backlog Pengembangan

Daftar berikut merangkum kekurangan aplikasi Flutter yang diverifikasi dari
implementasi saat ini, serta pekerjaan yang perlu disiapkan sebelum rilis:

### Mobile (Android)

- [ ] 🟡 Lengkapi mode offline. Aplikasi sekarang menyimpan cache respons GET,
  keranjang POS per outlet, dan antrean transaksi tunai dengan `local_id` untuk
  sinkronisasi saat dashboard dimuat/di-refresh. Katalog memakai cache terakhir
  dan stok dikurangi oleh transaksi yang masih antre. Belum mendukung penjualan
  non-tunai offline, konflik stok antarperangkat, indikator status koneksi global,
  atau uji integrasi sinkronisasi dengan API/MySQL.
- [ ] 🔴 Tambahkan cetak struk dan tiket dapur. Belum ada integrasi printer.
- [ ] 🔴 Hubungkan pembayaran non-tunai ke payment gateway. Saat ini QRIS/transfer
  hanya dicatat manual dengan nomor referensi.
- [ ] 🔴 Lengkapi modul foodcourt. Menu sudah ada, tetapi belum mengambil atau
  mengelola data tenant.
- [ ] 🔴 Tambahkan alur ubah/hapus data untuk modul yang saat ini hanya menyediakan
  daftar dan/atau tambah data, seperti produk, kategori, supplier, pelanggan,
  karyawan, reservasi, loyalitas, dan gift card.
- [ ] 🔴 Lengkapi alur bisnis yang belum ada di aplikasi: pengelolaan shift,
  perubahan status reservasi, penukaran poin dan gift card, serta detail transaksi.
- [ ] 🔴 Perluas laporan mobile dan tambahkan ekspor/berbagi laporan bila dibutuhkan.
- [ ] 🟡 Tambahkan pengujian untuk login, pemilihan outlet/karyawan, PIN, transaksi,
  pembayaran, dan modul operasional. Pengujian API sudah mencakup alur inti
  login, produk, PIN karyawan, dan transaksi; integrasi MySQL bersama serta
  modul operasional lainnya belum memiliki pengujian end-to-end. Tes lokal baru
  mencakup penyimpanan keranjang dan antrean transaksi offline.

### Desktop (Windows)

- [ ] 🔴 Siapkan target/platform Windows Flutter. Folder platform `windows/` belum
  tersedia, sehingga aplikasi Windows belum dapat dibangun dari proyek ini.
- [ ] 🔴 Setelah target Windows tersedia, uji build, navigasi desktop, ukuran layar,
  keyboard, dan perangkat POS yang didukung; siapkan installer serta alur update.

### Persiapan bersama sebelum produksi

- [ ] 🔴 Verifikasi migrasi dan seluruh alur aplikasi menggunakan MySQL, bukan
  hanya SQLite lokal.
- [ ] 🔴 Tinjau isolasi data antar-tenant dan hak akses setiap peran pada web dan API.
- [ ] 🔴 Dokumentasikan konfigurasi deployment, HTTPS, environment variables,
  penyimpanan file, serta proses backup dan pemulihan database.
- [ ] 🔴 Uji build rilis Android dan dokumentasikan langkah distribusi serta
  pembaruan aplikasi.
- [ ] 🔴 penambahan id user melalui admin blm tersedia.

## Modul yang Tersedia

- Dashboard
- Point of Sale
- Riwayat transaksi
- Produk dan kategori
- Stok dan inventory
- Supplier dan pembelian
- Pelanggan/CRM
- Reservasi
- Loyalitas
- Gift card
- Karyawan dan absensi
- Shift
- Laporan
- Pengaturan outlet
- Manajemen tenant dan foodcourt

## Menjalankan REST API

```powershell
cd services/api
# Hanya untuk database API terpisah, bukan database website bersama.
php artisan migrate
php artisan db:seed
php artisan serve --host 0.0.0.0 --port 8010
```

Jangan jalankan migrasi atau seeder API di database website BlessPOS. Sejumlah
migrasi API menggunakan nama tabel yang sama dengan skema website tetapi
struktur kolom berbeda. Untuk database website bersama, migrasi kompatibilitas
berikut dijalankan dari folder root repository:

```powershell
cd blessPos
php artisan migrate --path=database/migrations/2026_12_07_000004_create_personal_access_tokens_table.php
php artisan migrate --path=database/migrations/2026_12_07_000005_add_mobile_employee_and_transaction_fields.php
```

Kedua migrasi tersebut sudah diterapkan pada database lokal di sesi
pengembangan ini. Akun demo berikut hanya tersedia setelah seeder API dijalankan
pada database API terpisah:

- Email: `tenant@blesspos.test`
- Password: `password`
- PIN karyawan: `123456`

API tersedia di `http://localhost:8010/api/v1`.

## Menjalankan Aplikasi Flutter

```powershell
cd apps/mobile_desktop
flutter pub get
flutter run
```

Untuk Android emulator:

```text
http://10.0.2.2:8010/api/v1
```

Untuk perangkat fisik atau build produksi, gunakan konfigurasi pada
[README aplikasi mobile](apps/mobile_desktop/README.md).

## Menjalankan Web Laravel

```powershell
cd blessPos
composer install
php artisan migrate
php artisan db:seed
npm install
npm run dev
php artisan serve
```

## Pengujian Saat Ini

- 🟢 REST API: **14 test lulus, 104 assertion**
- 🟢 Website Laravel: **34 test lulus, 115 assertion**
- 🟢 Analisis Flutter: **Tidak ada masalah ditemukan**
- 🟢 Flutter widget test: **1 test halaman login lulus**
