# Bless POS Mobile

## Mengatur alamat API

### Android Emulator

Emulator Android tidak memakai alamat LAN komputer sebagai `localhost`.
Jalankan aplikasi dengan alamat khusus emulator:

```powershell
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8010/api/v1
```

### HP fisik

Gunakan alamat IPv4 komputer yang menjalankan API. Cari dengan `ipconfig` pada
Windows dan pilih alamat adapter Wi-Fi/LAN yang berada di jaringan yang sama
dengan HP, bukan alamat VPN atau adapter virtual. Jalankan aplikasi dengan:

```powershell
flutter run --dart-define=API_BASE_URL=http://192.168.1.20:8010/api/v1
```

Ganti `192.168.1.20` dengan alamat komputer yang benar. `API_BASE_URL` akan
menggantikan alamat fallback di `lib/core/api/api_config.dart`.

Jalankan Laravel API agar dapat diakses dari jaringan lokal:

```powershell
cd services/api
php artisan serve --host 0.0.0.0 --port 8010
```

Pastikan HP dan komputer terhubung ke jaringan Wi-Fi yang sama (bukan jaringan
guest/client-isolated), VPN dimatikan untuk pengujian, dan Windows Firewall
mengizinkan koneksi masuk TCP ke port `8010` dari jaringan lokal.
Jika perlu membuat aturan firewall pada komputer server, jalankan PowerShell
sebagai Administrator:

```powershell
netsh advfirewall firewall add rule name="BlessPOS API TCP 8010 - LocalSubnet" dir=in action=allow protocol=TCP localport=8010 remoteip=localsubnet profile=public enable=yes
```

Uji koneksi dari browser HP dengan membuka
`http://<IP-KOMPUTER>:8010/api/v1/health`. Jika pesan `Bless POS API is running.`
tidak muncul, masalah masih pada alamat, server, jaringan, atau firewall—bukan
proses login. Contoh: `http://192.168.1.20:8010/api/v1/health`.

Untuk mengganti alamat tanpa mengubah file, berikan nilai saat menjalankan atau
membangun Flutter:

```powershell
flutter run --dart-define=API_BASE_URL=http://192.168.1.20:8010/api/v1
flutter build apk --debug --dart-define=API_BASE_URL=http://192.168.1.20:8010/api/v1
```

Gunakan alamat HTTPS untuk server produksi. HTTP lokal hanya diizinkan pada
build debug Android.

## Windows desktop

Aktifkan dukungan desktop Windows pada Flutter dan pastikan `flutter doctor`
menyatakan Visual Studio dengan workload **Desktop development with C++** siap:

```powershell
flutter config --enable-windows-desktop
flutter doctor
flutter devices
```

Jika Flutter melaporkan bahwa plugin memerlukan symlink, aktifkan Windows
Developer Mode pada mesin build lalu jalankan kembali perintahnya.

Bangun versi rilis dengan URL API produksi yang menggunakan HTTPS:

```powershell
flutter build windows --release --dart-define=API_BASE_URL=https://api.example.com/api/v1
```

Hasil aplikasi beserta runtime berada di
`build\windows\x64\runner\Release\`. Distribusikan seluruh folder tersebut,
bukan hanya `BlessPOS.exe`; untuk memudahkan unduhan, folder dapat dikemas
sebagai ZIP. Versi produk dan nomor build diambil dari `version` pada
`pubspec.yaml` dan dapat ditimpa dengan `--build-name` serta `--build-number`.

Pembaruan saat ini dilakukan dengan menerbitkan ulang paket versi baru dan
mengganti instalasi lama setelah aplikasi ditutup. Aplikasi belum memiliki
mekanisme pembaruan otomatis atau installer. Penandatanganan kode, sertifikat
installer, kredensial toko, dan kanal distribusi perlu disediakan saat proses
rilis; jangan gunakan konfigurasi signing debug untuk distribusi produksi.
