# BlessPOS

BlessPOS adalah sistem kasir dan manajemen usaha untuk foodcourt, tenant,
dan multi-outlet. Repository ini berisi aplikasi web Laravel, REST API Laravel,
serta aplikasi mobile Flutter untuk Android.

## Platform

| Platform | Status |
|---|---|
| Web admin Laravel Blade | Tersedia |
| REST API Laravel | Tersedia |
| Android Flutter | Tersedia untuk pengembangan dan pengujian |
| Windows Flutter | Belum dikonfigurasi sebagai target platform |
| iOS | Belum dikonfigurasi |

## Teknologi

- Laravel 13 dan PHP 8.3
- Laravel Sanctum untuk autentikasi API
- Blade, Tailwind CSS, Alpine.js, dan Vite
- Flutter dan Dart
- MySQL untuk konfigurasi produksi
- SQLite untuk pengembangan dan pengujian
- DOMPDF untuk ekspor laporan PDF
- PhpSpreadsheet untuk ekspor laporan Excel

## Struktur Repository

```text
blessPos/             Website Laravel dan database bersama
services/api/         REST API untuk aplikasi mobile
apps/mobile_desktop/  Aplikasi Flutter Android
```

## Status Fitur

Status di bawah membedakan implementasi pada masing-masing aplikasi dari
integrasi data web-mobile. Fitur yang ada di API belum tentu sudah tersambung
ke tabel website atau sudah lengkap alur UI-nya.

| Fitur | Web | API | Android | Data web-mobile |
|---|---|---|---|---|
| Login dan autentikasi | 🟢 Selesai | 🟢 Selesai | 🟢 Selesai | 🟢 Selesai |
| Pilih tenant/outlet | 🟢 Kelola tenant | 🟢 Selesai | 🟢 Selesai | 🟢 Selesai untuk akun tenant/admin |
| Dashboard | 🟢 Selesai | 🟢 Selesai | 🟢 Selesai | 🟢 Data utama tersambung |
| POS dan riwayat transaksi | 🟢 Selesai | 🟢 Selesai | 🟢 Selesai | 🟢 Selesai |
| Produk dan kategori | 🟢 Selesai | 🟢 Selesai | 🟡 Tersedia | 🟡 Produk tersambung; kategori perlu verifikasi |
| Karyawan dan PIN mobile | 🟢 Selesai | 🟢 Selesai | 🟢 Selesai | 🟢 Selesai |
| Supplier dan pembelian | 🟢 Tersedia | 🟢 Endpoint tersedia | 🟡 Parsial | 🟡 Belum terintegrasi penuh |
| Inventory dan penyesuaian stok | 🟢 Tersedia | 🟢 Endpoint tersedia | 🟡 Parsial | 🟡 Belum terintegrasi penuh |
| Absensi | 🟢 Tersedia | 🟢 Endpoint tersedia | 🟡 Parsial | 🟡 Belum terintegrasi penuh |
| Pelanggan/CRM | 🟢 Tersedia | 🟢 Endpoint tersedia | 🟡 Parsial | 🟡 Belum terintegrasi penuh |
| Reservasi | 🟢 Tersedia | 🟢 Endpoint tersedia | 🟡 Parsial | 🟡 Belum terintegrasi penuh |
| Loyalitas dan gift card | 🟢 Tersedia | 🟢 Endpoint tersedia | 🟡 Parsial | 🟡 Belum terintegrasi penuh |
| Laporan | 🟢 Ekspor Excel/PDF tersedia | 🟢 Endpoint tersedia | 🟡 Ringkasan awal | 🟡 Belum terintegrasi penuh |
| Pengaturan outlet | 🟢 Tersedia | 🟢 Endpoint tersedia | 🟡 Parsial | 🟡 Belum terintegrasi penuh |
| Tenant, foodcourt, dan paket subscription | 🟢 Tersedia | 🔴 Administrasi belum tersedia | 🔴 Belum tersedia | 🟢 Web saja |
| Sinkronisasi penjualan offline | ➖ | 🟢 Idempotensi transaksi | 🟡 Tunai saja | 🟡 Belum diuji end-to-end dengan MySQL |
| Cetak struk/tiket dapur | 🔴 Belum tersedia | 🔴 Belum tersedia | 🔴 Belum tersedia | 🔴 Belum tersedia |
| Payment gateway | 🔴 Belum tersedia | 🔴 Belum tersedia | 🔴 Belum tersedia | 🟡 QRIS/transfer masih manual |
| Aplikasi Windows/iOS | 🔴 Belum tersedia | ➖ | 🔴 Belum tersedia | ➖ |

**Legenda:** 🟢 tersedia/selesai · 🟡 parsial/perlu verifikasi · 🔴 belum tersedia ·
➖ tidak berlaku. Indikator emoji tampil berwarna di GitHub dan sebagian besar
preview Markdown.

### Yang sudah terhubung antara website dan mobile

- Login tenant dan token Sanctum.
- Tenant sebagai outlet untuk akun tenant.
- Admin super admin/foodcourt dapat memilih tenant sesuai hak akses.
- Produk, PIN karyawan, dashboard utama, dan transaksi POS.
- Status tenant aktif/nonaktif.

### Yang masih perlu diselesaikan

- Integrasi inventory, pembelian, absensi, CRM, reservasi, loyalitas, gift card,
  laporan, serta pengaturan dengan skema website.
- Alur ubah/hapus data pada modul mobile yang masih list/tambah saja.
- Pembayaran non-tunai dengan payment gateway.
- Cetak struk dan tiket dapur.
- Offline penuh, konflik stok antarperangkat, dan uji sinkronisasi MySQL.
- Target Windows/iOS dan persiapan build distribusi produksi.

## Menjalankan Website Laravel

Masuk ke folder website:

```powershell
cd blessPos
```

Install dependency:

```powershell
composer install
npm install
```

Buat file environment:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database pada `.env`, misalnya untuk MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3307
DB_DATABASE=POS
DB_USERNAME=root
DB_PASSWORD=
```

Lakukan migrasi dan seeder:

```powershell
php artisan migrate
php artisan db:seed
```

Jalankan asset Vite dan server Laravel pada terminal terpisah:

```powershell
npm run dev
```

```powershell
php artisan serve
```

Website dapat dibuka di `http://127.0.0.1:8000`.

Untuk setup dan build yang terintegrasi:

```powershell
composer run setup
```

## Menjalankan REST API

API dapat menggunakan database terpisah bila diperlukan. Perintah berikut
digunakan hanya untuk database API tersendiri:

```powershell
cd services/api
composer install
php artisan migrate
php artisan db:seed
php artisan serve --host 0.0.0.0 --port 8010
```

**Peringatan:** Jangan menjalankan migrasi atau seeder API terhadap database
website. Beberapa tabel API menggunakan nama yang sama dengan tabel website,
tetapi memiliki struktur kolom yang berbeda.

API tersedia di:

```text
http://localhost:8010/api/v1
http://localhost:8010/api/v1/health
```

Endpoint yang memerlukan autentikasi harus mengirim header:

```http
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

## Menghubungkan API dengan Database Website

Untuk penggunaan database website bersama, jalankan migrasi kompatibilitas dari
folder `blessPos`:

```powershell
php artisan migrate --path=database/migrations/2026_12_07_000004_create_personal_access_tokens_table.php
php artisan migrate --path=database/migrations/2026_12_07_000005_add_mobile_employee_and_transaction_fields.php
php artisan migrate --path=database/migrations/2026_12_07_000006_create_subscription_plans_table.php
```

Migrasi harus dijalankan pada server PHP yang sama dan database yang sama dengan
website. Jangan menjalankan seluruh migrasi folder `services/api` pada database
website.

Integrasi database yang sudah dipetakan meliputi:

- Login tenant dan token Sanctum
- Tenant sebagai outlet tunggal
- Produk dan kategori website
- PIN mobile karyawan
- Dashboard dan transaksi POS
- Status aktif/nonaktif tenant

Integrasi inventory, pembelian, absensi, pelanggan/CRM, reservasi, loyalitas,
gift card, laporan lanjutan, dan pengaturan outlet masih bertahap.

Pemilihan outlet pada aplikasi mobile mengikuti akun yang login:

- Akun pemilik tenant hanya menampilkan tenant/outlet miliknya.
- Akun pemilik foodcourt menampilkan seluruh tenant aktif dalam foodcourt-nya.
- Akun super admin dapat menampilkan seluruh tenant/outlet aktif.

Untuk melihat lebih dari satu tenant, login dengan akun super admin atau admin
foodcourt. Akun `tenant@blesspos.test` adalah pemilik satu tenant dan hanya
menampilkan tenant yang terhubung melalui `users.tenant_id`. Akun demo super
admin adalah `admin@blesspos.test` dengan password `password` setelah database
website di-seed. Email pada data tenant tidak menentukan cakupan login; API
memeriksa akun pada tabel `users` beserta role dan relasi foodcourt/tenant.

Tenant baru harus aktif. Untuk akun foodcourt admin, tenant juga harus memiliki
`foodcourt_id` yang sama dengan akun pengelola. Setelah memilih outlet di
aplikasi, tenant yang dipilih akan dipakai untuk memuat karyawan dan data
operasional.

## Menjalankan Aplikasi Flutter

Install dependency:

```powershell
cd apps/mobile_desktop
flutter pub get
```

Jalankan dengan alamat API emulator:

```powershell
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8010/api/v1
```

Untuk perangkat fisik:

```powershell
flutter run --dart-define=API_BASE_URL=http://<IP-LAN-KOMPUTER>:8010/api/v1
```

Detail konfigurasi jaringan tersedia di
[README aplikasi mobile](apps/mobile_desktop/README.md).

Pastikan API dijalankan pada interface jaringan lokal:

```powershell
cd services/api
php artisan serve --host 0.0.0.0 --port 8010
```

Dari browser HP, uji:

```text
http://<IP-LAN-KOMPUTER>:8010/api/v1/health
```

Jika Windows Firewall memblokir port 8010, tambahkan aturan sebagai
Administrator:

```powershell
netsh advfirewall firewall add rule name="BlessPOS API TCP 8010" dir=in action=allow protocol=TCP localport=8010 profile=private,public enable=yes
```

## Login Mobile Pertama Kali

1. Login mobile dengan akun super admin/admin foodcourt jika perlu memilih di
   antara beberapa tenant. Gunakan akun tenant untuk akses satu tenant saja.
2. Buka menu **Karyawan**.
3. Pastikan setiap karyawan memiliki PIN mobile enam digit.
4. Buka menu **Produk** dan pastikan produk aktif memiliki harga serta stok.
5. Login pada aplikasi Flutter menggunakan email dan password akun website.
6. Pilih tenant/outlet, pilih karyawan, lalu masukkan PIN.

Akun demo berikut hanya tersedia jika seeder API dijalankan pada database API
terpisah:

- Email: `tenant@blesspos.test`
- Password: `password`
- PIN karyawan: `123456`

## Endpoint API Utama

- `GET /api/v1/health`
- `POST /api/v1/login`
- `POST /api/v1/logout`
- `GET /api/v1/user`
- `GET /api/v1/dashboard`
- `GET /api/v1/outlets`
- `GET|POST /api/v1/outlets/{outlet}/employees`
- `POST /api/v1/outlets/{outlet}/employees/{employee}/verify-pin`
- `GET|POST /api/v1/sales`
- `GET /api/v1/sales/{sale}`
- `GET|POST /api/v1/categories`
- `GET|POST /api/v1/products`
- `GET|POST /api/v1/suppliers`
- `GET|POST /api/v1/customers`
- `GET|POST /api/v1/purchases`
- `POST /api/v1/purchases/{purchase}/receive`
- `GET /api/v1/outlets/{outlet}/inventory`
- `POST /api/v1/outlets/{outlet}/inventory/adjustments`
- `GET|POST /api/v1/outlets/{outlet}/attendances`
- `GET|POST /api/v1/outlets/{outlet}/reservations`
- `GET|POST /api/v1/loyalty/programs`
- `GET|POST /api/v1/outlets/{outlet}/gift-cards`
- `GET|PATCH /api/v1/outlets/{outlet}/settings`
- `GET /api/v1/reports`

## Pengujian

Jalankan tes website:

```powershell
cd blessPos
php artisan test
```

Jalankan tes API:

```powershell
cd services/api
php artisan test
```

Jalankan analisis dan tes Flutter:

```powershell
cd apps/mobile_desktop
flutter analyze
flutter test
```

Hasil terakhir:

- REST API: 18 test lulus, 135 assertion
- Flutter analyze: tidak ada issue
- Flutter: 3 test lulus
- Website: 41 test lulus, 171 assertion

## Backlog

- [ ] Lengkapi sinkronisasi offline untuk pembayaran non-tunai.
- [ ] Tangani konflik stok antarperangkat.
- [ ] Tambahkan indikator koneksi global dan retry/push antrean offline.
- [ ] Tambahkan cetak struk dan tiket dapur.
- [ ] Hubungkan QRIS dan transfer ke payment gateway.
- [ ] Selesaikan target Windows Flutter, installer, dan alur pembaruan.
- [ ] Tambahkan ubah/hapus pada modul yang saat ini hanya memiliki list/create.
- [ ] Selesaikan shift, status reservasi, penukaran poin, penukaran gift card,
  dan detail transaksi.
- [ ] Perluas laporan mobile dan fitur ekspor/berbagi.
- [ ] Verifikasi MySQL, isolasi tenant, hak akses, dan seluruh migrasi produksi.
- [ ] Siapkan HTTPS, environment production, backup, dan pemulihan database.
- [ ] Uji build Android rilis dan dokumentasikan distribusi aplikasi.
