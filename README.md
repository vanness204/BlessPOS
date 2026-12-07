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

## Fitur Tersedia

### Web

- Dashboard dan laporan penjualan
- Point of Sale (POS)
- Riwayat transaksi
- Manajemen produk dan stok
- Supplier, pembelian, dan penerimaan barang
- Pelanggan/CRM
- Reservasi
- Program loyalitas
- Gift card
- Karyawan dan absensi
- Pengaturan outlet
- Manajemen tenant dan foodcourt
- Manajemen paket subscription
- Ekspor laporan Excel dan PDF
- Checkout subscription dalam mode demo lokal/testing
- Brand dan logo BlessPOS pada halaman utama, login, dashboard, dan favicon

### Mobile

- Login tenant dengan akun website
- Pemilihan tenant/outlet
- PIN karyawan enam digit
- Dashboard transaksi
- Katalog produk
- Keranjang POS per outlet
- Penjualan tunai dan pencatatan QRIS/transfer
- Riwayat transaksi
- Kategori, supplier, pelanggan, reservasi, loyalitas, dan gift card
- Cache respons API dan antrean penjualan tunai offline
- Sinkronisasi pending sales saat dashboard dimuat atau direfresh

### API

- Autentikasi bearer token melalui Sanctum
- Middleware pemblokiran tenant yang tidak aktif
- Dashboard, outlet, produk, kategori, dan karyawan
- Verifikasi PIN karyawan
- Penjualan, inventory, pembelian, dan penerimaan barang
- Pelanggan, supplier, reservasi, loyalitas, dan gift card
- Absensi, laporan, serta pengaturan outlet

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

Menambahkan tenant baru melalui menu **Tenant** belum otomatis membuat akun
login mobile untuk tenant tersebut. Hubungkan akun website ke tenant baru
melalui `tenant_id`, atau gunakan akun pemilik foodcourt/super admin agar
tenant baru muncul pada daftar outlet.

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

1. Buka website dan login dengan akun tenant.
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

- REST API: 18 test lulus, 134 assertion
- Flutter analyze: tidak ada issue
- Flutter offline store: 2 test lulus
- Website: 38 test lulus, 3 test gagal
- Kegagalan website saat ini berasal dari `LoginRequest.php` yang berisi byte NUL
  dan tidak dapat dimuat oleh autoloader.

## Backlog

- [ ] Perbaiki dan pulihkan `blessPos/app/Http/Requests/Auth/LoginRequest.php`.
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
