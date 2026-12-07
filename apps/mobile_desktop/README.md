# Bless POS Mobile

## Mengatur alamat API

Untuk memakai HP fisik, ubah `serverHost` di
`lib/core/api/api_config.dart` menjadi alamat IPv4 komputer yang menjalankan
API. Cari alamatnya dengan `ipconfig` pada Windows dan gunakan alamat adapter
Wi-Fi/LAN yang sama dengan HP.

Jalankan Laravel API agar dapat diakses dari jaringan lokal:

```powershell
cd services/api
php artisan serve --host 0.0.0.0 --port 8010
```

Pastikan HP dan komputer terhubung ke jaringan yang sama dan firewall komputer
mengizinkan koneksi masuk ke port `8010`. Base URL di aplikasi otomatis
menggunakan `http://<serverHost>:8010/api/v1`.

Untuk mengganti alamat tanpa mengubah file, berikan nilai saat menjalankan atau
membangun Flutter:

```powershell
flutter run --dart-define=API_BASE_URL=http://192.168.1.20:8010/api/v1
flutter build apk --debug --dart-define=API_BASE_URL=http://192.168.1.20:8010/api/v1
```

Gunakan alamat HTTPS untuk server produksi. HTTP lokal hanya diizinkan pada
build debug Android.
