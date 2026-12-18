# BlessPOS

BlessPOS adalah sistem kasir dan manajemen operasional untuk tenant dan
foodcourt. Repository ini berisi aplikasi website Laravel, REST API Laravel,
serta aplikasi Flutter untuk Android dan Windows.

## Isi Repository

| Direktori | Aplikasi |
|---|---|
| `blessPos/` | Website, dashboard admin, POS, dan database utama |
| `services/api/` | API untuk aplikasi Flutter |
| `apps/mobile_desktop/` | Aplikasi Flutter Android/Windows |

Panduan khusus tersedia di [website](./blessPos/README.md),
[API](./services/api/README.md), dan
[aplikasi Flutter](./apps/mobile_desktop/README.md).

## Fitur

### Website

- Dashboard dan POS dengan riwayat transaksi.
- Katalog produk, kategori, foto produk, stok, gudang, pembelian, supplier,
  retur supplier, dan batch kedaluwarsa.
- Pelanggan/CRM, reservasi, loyalty points, gift card, dan voucher.
- Meja, sesi pelanggan, QR meja, dan antrean pesanan pelanggan.
- Laporan serta ekspor Excel/PDF.
- Pengelolaan tenant, foodcourt, karyawan, profil, dan langganan.
- Menu **Pembayaran Paket** untuk pemilik tenant dan **Verifikasi Pembayaran**
  untuk admin.

### Android

- Login menggunakan akun website, pemilihan tenant/karyawan, dan PIN mobile.
- POS, riwayat transaksi, katalog dengan foto, serta sinkronisasi transaksi
  tertunda saat koneksi kembali tersedia.
- Menu **Pembayaran Paket** untuk pemilik tenant.
- Meja dan sesi pelanggan, profil, laporan, serta fitur operasional yang
  disediakan API. Menu pembelian mobile belum menyediakan aksi pembayaran;
  lakukan pembayaran pembelian di website sebelum menerima barang dari HP.
- Cetak struk melalui dialog cetak Android/Simpan PDF atau printer Bluetooth
  ESC/POS yang sudah dipasangkan.

### Pembelian dan stok

Untuk pembelian yang dibuat melalui website, alurnya:

1. Catat pesanan pembelian.
2. Konfirmasi pembayaran. Tombol pembayaran kemudian nonaktif.
3. Setelah dibayar, periksa jumlah/kondisi barang dan pilih **Terima Barang**.
   Tombol ini nonaktif sebelum pembayaran dicatat.
4. Stok bertambah saat barang diterima, bukan saat pesanan dibuat atau dibayar.

Server juga menolak penerimaan sebelum pembayaran, pembayaran ganda, dan
penerimaan ganda. API memiliki endpoint pembayaran dan penerimaan terpisah;
pembayaran sebagian didukung pada alur API, tetapi website mencatat pembayaran
sekaligus. Lihat [dokumentasi API](./services/api/README.md).

### Pembayaran

- Pembayaran transaksi POS dapat dicatat sebagai tunai, transfer, atau QRIS
  sesuai opsi yang tersedia pada platform.
- Konfirmasi transfer/QRIS saat ini manual; payment gateway dan QRIS dinamis
  belum terhubung.
- Pengajuan langganan mendukung tunai atau transfer bank. Pengajuan harus
  diverifikasi admin sebelum masa langganan diperpanjang.

## Arsitektur Data

Website adalah sumber data utama untuk implementasi penggunaan bersama.
API dapat memakai database terpisah untuk pengembangan, tetapi beberapa nama
tabel API berbeda struktur dengan tabel website. Jangan menjalankan semua
migrasi `services/api` terhadap database website.

Untuk menyambungkan aplikasi mobile ke data website:

1. Arahkan koneksi database API ke database website melalui
   `services/api/.env`.
2. Jalankan migrasi kompatibilitas dari folder `blessPos` sesuai panduan
   [API](./services/api/README.md).
3. Jalankan website dan API pada alamat yang dapat dijangkau HP.
4. Isi `WEBSITE_URL` pada `.env` API dan website agar URL gambar serta QR meja
   dapat diakses dari jaringan perangkat.
5. Untuk transfer langganan, isi variabel rekening pada `.env` website dan
   API. Jangan simpan kredensial atau rekening produksi di repository.

## Persyaratan

- PHP 8.3 atau lebih baru dan Composer 2.
- MySQL/MariaDB untuk deployment; SQLite dapat dipakai untuk pengembangan
  sesuai konfigurasi `.env`.
- Node.js LTS dan npm untuk aset website.
- Flutter SDK dan Android SDK untuk menjalankan aplikasi Android.
- Pada Windows, aktifkan Developer Mode bila Flutter meminta dukungan symlink
  untuk plugin.

## Menyiapkan Website

Buka PowerShell pada root repository:

```powershell
cd blessPos
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Atur koneksi database pada `blessPos/.env`. Jika menggunakan SQLite, buat file
database terlebih dahulu:

```powershell
New-Item -ItemType File -Force database\database.sqlite
```

Jalankan migrasi, buat storage link, dan build aset:

```powershell
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve --host 0.0.0.0 --port 8000
```

Website tersedia di `http://127.0.0.1:8000` pada komputer. Dari HP, gunakan
IP LAN komputer, misalnya `http://192.168.1.20:8000`. Untuk QR meja, setel
`WEBSITE_URL` ke alamat yang dapat dibuka pelanggan.

Akun seeder hanya untuk pengembangan:

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@blesspos.test` | `password` |
| Pemilik tenant | `tenant@blesspos.test` | `password` |

Ganti kredensial demo sebelum deployment.

## Menyiapkan REST API

```powershell
cd services/api
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Atur koneksi DB dan `WEBSITE_URL` pada `.env` API. Jika menggunakan database
website bersama, **jangan** menjalankan `php artisan migrate` atau `db:seed`
dari API. Terapkan migrasi kompatibilitas website yang diperlukan sebagaimana
dijelaskan di [README API](./services/api/README.md).

Jalankan server API:

```powershell
php artisan serve --host 0.0.0.0 --port 8010
```

Periksa koneksi tanpa login:

```text
http://<IP-KOMPUTER>:8010/api/v1/health
```

API menggunakan bearer token Sanctum untuk endpoint selain health check dan
login. Jangan bagikan token atau file `.env`.

## Menjalankan Aplikasi Flutter

```powershell
cd apps/mobile_desktop
flutter pub get
```

Emulator Android:

```powershell
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8010/api/v1
```

HP fisik pada jaringan yang sama dengan komputer:

```powershell
flutter run --dart-define=API_BASE_URL=http://<IP-KOMPUTER>:8010/api/v1
```

Jangan gunakan `localhost` pada HP fisik. Pastikan API dan website berjalan,
perangkat dapat mengakses port yang digunakan, serta Windows Firewall
mengizinkan koneksi. Petunjuk gambar, printer, pembayaran langganan, build
APK, dan pemecahan masalah ada di
[README mobile](./apps/mobile_desktop/README.md).

### Memperbarui dependency Flutter

Periksa paket yang dapat diperbarui dan batas versinya:

```powershell
flutter pub outdated
```

Perbarui sesuai batas versi di `pubspec.yaml`:

```powershell
flutter pub upgrade
```

Untuk memperbarui juga batas versi di `pubspec.yaml` ke versi mayor yang
tersedia:

```powershell
flutter pub upgrade --major-versions
```

Tinjau perubahan `pubspec.yaml` dan `pubspec.lock`, lalu jalankan
`flutter analyze` serta `flutter test`. Pada Windows, jika muncul pesan
“Building with plugins requires symlink support”, aktifkan **Developer Mode**
melalui `start ms-settings:developers`, buka ulang terminal, lalu jalankan
`flutter pub get`.

## Migrasi dan Database Bersama

Migrasi aplikasi website dijalankan dari `blessPos`:

```powershell
php artisan migrate
```

Migrasi API untuk database API tersendiri hanya dijalankan bila memang
menggunakan database API terpisah. Untuk mode berbagi database, ikuti daftar
migrasi kompatibilitas terkini pada
[README API](./services/api/README.md). Backup database sebelum migrasi pada
lingkungan yang berisi data penting dan jangan jalankan seeder demo di
produksi.

## Pengujian

Jalankan pengujian dari direktori masing-masing:

```powershell
cd blessPos
php artisan test

cd ..\services\api
php artisan test

cd ..\apps\mobile_desktop
flutter analyze
flutter test
```

Sebelum rilis, jalankan pengujian ulang pada database dan perangkat sasaran.
Hasil tes lokal bukan pengganti pengujian printer, jaringan, maupun
deployment produksi.

## Batasan dan Catatan Rilis

- QRIS/transfer transaksi POS belum memakai payment gateway.
- Transfer langganan dicatat sebagai pengajuan dan menunggu persetujuan admin.
- Ketersediaan cetak Android bergantung pada layanan cetak Android atau printer
  Bluetooth ESC/POS yang kompatibel dan sudah dipasangkan.
- Build debug Android menggunakan konfigurasi pengembangan. Untuk rilis,
  gunakan API HTTPS dan konfigurasi signing resmi.
- Windows desktop tersedia sebagai target Flutter, tetapi distribusi
  membutuhkan pemeriksaan build pada toolchain Windows dan paket runtime.
- iOS belum dikonfigurasi.
- Verifikasi migrasi dan perilaku penuh pada MySQL/MariaDB produksi masih
  menjadi tanggung jawab proses deployment.

## Lisensi

Lihat lisensi dan pemberitahuan dependency pada file terkait. Jangan
menghapus atribusi atau lisensi third-party.
