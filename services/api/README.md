# BlessPOS REST API

REST API Laravel untuk aplikasi Flutter BlessPOS. Endpoint berada di bawah
prefix `/api/v1` dan memakai Laravel Sanctum. API dapat memakai database
sendiri untuk development atau memakai database website BlessPOS.

## Persyaratan

- PHP 8.3 atau lebih baru dan Composer 2.
- Database SQLite/MySQL sesuai konfigurasi.
- Website BlessPOS yang dapat dijangkau dari HP jika API berbagi database
  website atau menyajikan foto produk/profil dari website.

## Menyiapkan API

Jalankan dari folder ini:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Atur `DB_CONNECTION` dan variabel database pada `.env`. Untuk menjalankan
server di jaringan lokal:

```powershell
php artisan serve --host 0.0.0.0 --port 8010
```

Health check tidak memerlukan login:

```text
http://127.0.0.1:8010/api/v1/health
```

Untuk akses dari HP fisik, ganti `127.0.0.1` dengan IP LAN komputer. Uji
koneksi dari browser HP dan izinkan TCP port `8010` pada Windows Firewall.
Android Emulator menggunakan `http://10.0.2.2:8010/api/v1`.

## Menggunakan Database Website

Untuk menggunakan data website, atur koneksi pada `services/api/.env` agar
menunjuk ke database yang sama dengan `blessPos/.env`. Jalankan migrasi dari
folder website saja, dengan migrasi yang direkomendasikan di README utama.
Untuk menambahkan kategori submenu dan catatan item:

```powershell
cd ..\..\blessPos
php artisan migrate --path=database/migrations/2026_12_22_000001_add_category_parent_and_order_notes.php
```

Jangan jalankan semua migrasi atau seeder dari `services/api` ke database
website. Beberapa tabel API mandiri memiliki nama yang sama dengan tabel
website namun struktur berbeda. Gunakan migrasi website sebagai sumber skema
bersama dan backup database sebelum menerapkan migrasi pada data penting.
Jika migrasi API sudah terlanjur dijalankan dan gagal dengan pesan tabel sudah
ada, jangan menghapus tabel atau mengulang migrasi. Periksa dahulu catatan
migrasi yang berhasil pada tabel `migrations`; sebagian migrasi sebelum error
mungkin sudah diterapkan.

API menyediakan adapter untuk membaca/menulis data website, termasuk
autentikasi, tenant/outlet, produk, karyawan/PIN, transaksi POS, pembelian,
stok, meja, paket langganan, dan data operasional yang didukung oleh skema
website. Endpoint yang memerlukan tabel atau kolom yang tidak tersedia akan
mengembalikan error secara eksplisit; jangan mengasumsikan database API
terpisah otomatis kompatibel dengan database website.

### Foto produk dan profil

Atur `WEBSITE_URL` pada `services/api/.env` ke alamat website yang dapat
diakses HP, misalnya `http://192.168.1.20:8000`. Jangan gunakan `localhost`
untuk perangkat fisik.

API memakai direktori public storage website untuk menyimpan foto profil.
Default-nya adalah `blessPos/storage/app/public` relatif terhadap folder API.
Jika lokasi berbeda, atur `WEBSITE_PUBLIC_STORAGE_PATH` dan pastikan proses
PHP memiliki izin tulis. Jalankan `php artisan storage:link` dari folder
website agar file dapat dilihat melalui `/storage`.

### Pembayaran paket langganan

Isi konfigurasi berikut pada `.env` website dan API:

```dotenv
BLESSPOS_SUBSCRIPTION_BANK_NAME=
BLESSPOS_SUBSCRIPTION_ACCOUNT_NAME=
BLESSPOS_SUBSCRIPTION_ACCOUNT_NUMBER=
```

Transfer bank ditampilkan jika ketiga nilai terisi; pembayaran tunai tetap
tersedia. Pemilik tenant mengajukan pembayaran melalui aplikasi mobile atau
website. Admin memeriksa dan menyetujui/menolak permintaan melalui website.
Pengajuan tidak mengaktifkan paket sebelum disetujui. API dan website harus
menggunakan database yang sama agar riwayat serta persetujuan terlihat di
keduanya.

## Autentikasi

`GET /api/v1/health` dan `POST /api/v1/login` tidak membutuhkan bearer token.
Endpoint lain memerlukan token Sanctum:

```http
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

Jangan membagikan token, file `.env`, atau kredensial database.

## Endpoint Utama

Semua endpoint di bawah memakai prefix `/api/v1`.

| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/health` | Status API |
| `POST` | `/login` | Login dan memperoleh token |
| `POST` | `/logout` | Menghapus token aktif |
| `GET` | `/user` | Profil pengguna |
| `POST` | `/user/profile` | Memperbarui profil/foto pengguna |
| `GET` | `/dashboard` | Ringkasan dashboard |
| `GET` | `/subscription` | Paket, rekening, status, dan riwayat permintaan tenant |
| `POST` | `/subscription/requests` | Mengajukan pembayaran paket tunai/transfer |
| `GET` | `/outlets`, `/foodcourts` | Tenant/outlet dan foodcourt sesuai akses |
| `GET` | `/outlets/{outlet}/employees` | Daftar karyawan |
| `POST` | `/outlets/{outlet}/employees/{employee}/verify-pin` | Verifikasi PIN karyawan |
| `GET` | `/products`, `/outlets/{outlet}/products` | Katalog produk |
| `GET`, `POST` | `/sales` | Riwayat dan pembuatan penjualan |
| `GET` | `/sales/{sale}` | Detail transaksi |
| `GET` | `/outlets/{outlet}/tables` | Peta meja dan sesi aktif |
| `POST` | `/tables/{table}/sessions` | Membuka sesi meja |
| `POST` | `/table-sessions/{session}/move` | Memindahkan sesi |
| `POST` | `/table-sessions/{session}/close` | Menutup sesi |
| `GET`, `POST` | `/purchases` | Daftar dan membuat pembelian |
| `GET` | `/purchases/{purchase}` | Detail pembelian |
| `POST` | `/purchases/{purchase}/payment` | Mencatat pembayaran pembelian |
| `POST` | `/purchases/{purchase}/receive` | Menerima barang yang sudah dibayar |
| `GET` | `/outlets/{outlet}/inventory` | Ringkasan inventory |
| `POST` | `/outlets/{outlet}/inventory/adjustments` | Penyesuaian stok |
| `GET`, `POST` | `/outlets/{outlet}/attendances` | Riwayat dan pencatatan absensi |
| `GET`, `POST` | `/outlets/{outlet}/reservations` | Reservasi |
| `GET` | `/reports` | Laporan, dapat memakai filter tanggal |
| `GET`, `PATCH` | `/outlets/{outlet}/settings` | Pengaturan outlet |

Endpoint data operasional lain meliputi kategori, supplier, pelanggan, loyalty,
gift card, dan voucher. Lihat `routes/api.php` untuk daftar route lengkap dan
`tests/Feature` untuk contoh request dan cakupan skenario.

### Alur pembelian melalui API

1. Buat pesanan melalui `POST /purchases`.
2. Catat pembayaran melalui `POST /purchases/{purchase}/payment`. API
   mendukung pembayaran sebagian; barang hanya dapat diterima setelah status
   pembayaran menjadi `paid`.
3. Kirim item dan jumlah penerimaan ke `POST /purchases/{purchase}/receive`.
   API membatasi jumlah agar tidak melebihi pesanan dan memperbarui stok/batch
   sesuai skema yang digunakan.

## PIN Mobile dan Login

1. Buat/aktifkan karyawan dan tetapkan PIN mobile enam digit dari website.
2. Pastikan tenant, produk, serta stok aktif tersedia.
3. Login ke aplikasi menggunakan akun website, pilih tenant/karyawan, lalu
   masukkan PIN.

Seeder API demo hanya digunakan untuk database API terpisah. Jangan jalankan
seeder demo pada database website atau produksi.

## Pengujian

```powershell
php artisan test
```

Periksa juga route yang tersedia:

```powershell
php artisan route:list --path=api/v1
```

Tes lokal tidak menggantikan validasi koneksi jaringan, database MySQL
produksi, upload foto, printer, atau pembayaran nyata.
