# Bless POS Mobile

## Memasang dan menjalankan aplikasi di HP Android

Flutter SDK dipasang di komputer, bukan di HP. HP Android menjadi perangkat
untuk menjalankan aplikasi Bless POS.

1. Pasang Flutter SDK di komputer Windows mengikuti
   [panduan resmi Flutter untuk Android](https://docs.flutter.dev/get-started/install/windows/mobile).
   Pasang juga Android Studio dan Android SDK/Platform Tools. Tambahkan
   `flutter\bin` ke `PATH`, lalu buka terminal baru dan jalankan:

   ```powershell
   flutter doctor --android-licenses
   flutter doctor
   ```

   Pada Windows, bila Flutter menampilkan pesan bahwa plugin memerlukan
   dukungan symlink, aktifkan **Developer Mode** dengan:

   ```powershell
   start ms-settings:developers
   ```

2. Di HP, aktifkan **Opsi developer** (ketuk *Build number* tujuh kali dari
   menu Tentang Ponsel), lalu aktifkan **USB debugging**. Sambungkan HP ke
   komputer dengan kabel USB dan setujui permintaan debugging. Periksa
   koneksi perangkat:

   ```powershell
   flutter devices
   ```

3. Jalankan API pada komputer dan pastikan HP berada di jaringan yang sama:

   ```powershell
   cd services/api
   php artisan serve --host 0.0.0.0 --port 8010
   ```

   Cari IPv4 komputer dengan `ipconfig`. Uji dari browser HP dengan
   `http://<IP-KOMPUTER>:8010/api/v1/health`. Buka akses firewall lokal ke
   port `8010` bila koneksi ditolak.

   Foto produk dan foto profil diambil dari penyimpanan website, bukan dari
   alamat API. Pada `services/api/.env`, isi `WEBSITE_URL` dengan alamat
   website yang bisa dibuka dari HP, misalnya `http://192.168.1.20:8000`
   (jangan gunakan `localhost` atau `127.0.0.1` untuk HP fisik). Jalankan
   website di terminal terpisah dari folder `blessPos`:

   ```powershell
   cd blessPos
   php artisan serve --host 0.0.0.0 --port 8000
   ```

   Pastikan `public/storage` sudah ditautkan dengan menjalankan
   `php artisan storage:link` dari folder website, dan izinkan port `8000`
   pada firewall. Uji satu URL file gambar dari browser HP:
   `http://<IP-KOMPUTER>:8000/storage/products/<nama-file>`.
   Isi `WEBSITE_URL` yang sama pada `.env` website agar QR meja berisi link
   pemesanan yang dapat dibuka pelanggan. Website harus dijalankan dengan
   `--host 0.0.0.0`; jika masih listen di `127.0.0.1`, HP tidak dapat memuat
   foto profil maupun foto produk.

4. Dari terminal kedua, jalankan aplikasi langsung ke HP. Ganti IP contoh
   dengan IPv4 komputer:

   ```powershell
   cd apps/mobile_desktop
   flutter pub get
   flutter run --dart-define=API_BASE_URL=http://192.168.18.14:8010/api/v1
   ```

   Perintah `flutter run` membangun, memasang, dan membuka aplikasi di HP.
   Jangan gunakan `localhost` sebagai alamat API pada HP fisik.

5. Untuk membuat APK debug yang dapat disalin ke HP:

   ```powershell
   flutter build apk --debug --dart-define=API_BASE_URL=http://192.168.1.20:8010/api/v1
   ```

   File berada di `build\app\outputs\flutter-apk\app-debug.apk` relatif ke
   folder `apps\mobile_desktop`. Salin APK ke HP dan buka file tersebut untuk
   memasang; Android mungkin meminta izin memasang aplikasi dari sumber ini.
   APK debug dengan HTTP hanya untuk jaringan lokal/pengujian. Untuk rilis,
   gunakan URL API HTTPS dan build `--release`.

## Fitur Mobile

### Cetak struk

- Setelah pembayaran, pilih **Cetak / Simpan Struk**, lalu pilih **Cetak
  Android / Simpan PDF** untuk membuka dialog cetak Android. Struk transaksi
  juga dapat dicetak dari **Riwayat Transaksi**.
- Untuk **Printer Bluetooth ESC/POS**, pasangkan printer di pengaturan
  Bluetooth Android, pilih printer tersebut dari aplikasi, lalu pilih lebar
  kertas 58 mm atau 80 mm. Printer harus mendukung ESC/POS melalui Bluetooth
  klasik; printer BLE saja atau protokol khusus mungkin tidak kompatibel.
- Cetak struk transaksi yang masih menunggu sinkronisasi menampilkan nomor
  lokal. Nomor invoice server tersedia setelah transaksi tersimpan online.
- Jika layanan cetak Android tidak tersedia atau pengguna membatalkan,
  aplikasi menampilkan pemberitahuan. Uji dengan printer/perangkat yang akan
  digunakan saat operasional.

### Foto profil dan produk

- Ketuk foto profil pada header untuk mengubah nama, email, nomor telepon, dan
  foto. Perubahan disimpan ke database website; foto disimpan di public
  storage website.
- Halaman operasional memakai latar gradasi mint-teal dengan kilau tipis di
  belakang konten. Layar kunci kasir menggunakan warna panel, keypad, dan
  indikator PIN yang sama dengan layar PIN.
- Username akun tampil baca-saja di **Pengaturan → Profil Pengguna** website
  dan halaman Profil mobile; pengelolaannya dilakukan oleh admin melalui menu
  administrasi pengguna website.
- Pastikan `WEBSITE_URL` mengarah ke website yang dapat diakses dari HP,
  jalankan `php artisan storage:link` dari folder `blessPos`, dan pastikan API
  memiliki izin tulis ke `blessPos/storage/app/public`. Jika lokasi berbeda,
  atur `WEBSITE_PUBLIC_STORAGE_PATH` pada `.env` API.
- Tombol minus dan plus pada kartu produk mengubah jumlah barang di keranjang.
  Foto yang gagal dimuat menampilkan indikator tersendiri.

### Meja dan pembayaran

- Menu **Meja & Pesanan QR** menampilkan peta lantai, status meja, sesi
  pelanggan, dan pesanan QR. Pengguna admin/non-kasir dapat membuka,
  memindahkan, atau mengosongkan meja. Saat membuka sesi, jumlah tamu harus
  sesuai kapasitas meja.
- Antrean pesanan QR juga terlihat di Dashboard Kasir. Tombol **Bayar di POS**
  membuka checkout dengan harga dan item yang disimpan pada pesanan QR;
  pembayaran online membuat transaksi, mengurangi stok, dan menandai pesanan
  lunas secara atomik. Pembayaran QR tidak disimpan offline agar tidak terjadi
  transaksi ganda.
- Dari **Transaksi POS**, pilih ikon meja untuk mengaitkan pembayaran ke sesi
  aktif.
- Pemilik tenant dapat membuka **Pembayaran Paket** dari navigasi utama pada
  HP untuk melihat status langganan, memilih paket, dan mengajukan pembayaran
  tunai atau transfer. Transfer tersedia jika rekening telah dikonfigurasi
  pada `.env` website dan API. Admin menyetujui pengajuan dari menu
  **Verifikasi Pembayaran** di website; API dan website harus memakai database
  yang sama.
- Metode pembayaran transaksi POS memisahkan **Tunai**, **Transfer Bank**, dan
  **QRIS**. Transfer dan QRIS dicatat manual; belum ada payment gateway atau
  QR pembayaran dinamis.
- Aplikasi mobile dapat mencatat pembayaran supplier (termasuk pembayaran
  parsial) dan menerima pembelian setelah lunas. Website digunakan untuk
  administrasi, bukan sebagai layar kasir POS.

## Mengatur alamat API

Alamat server dapat diatur langsung dari HP: pada halaman login pilih
**Atur koneksi server**, masukkan IP komputer (contoh `192.168.1.20:8010`),
lalu tekan **Hubungkan**. Aplikasi menguji `/api/v1/health` dan menyimpan
alamat hanya jika server merespons. Pengaturan juga tersedia dari menu
**Lainnya → Koneksi Server** setelah login. Alamat tersimpan di perangkat dan
tetap digunakan setelah aplikasi dibuka kembali; **Pulihkan alamat bawaan**
menghapus alamat yang disimpan.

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

## Memperbarui dependency dan memulihkan hot reload

Lihat pembaruan yang tersedia:

```powershell
flutter pub outdated
```

Perbarui paket dalam batas yang ditentukan `pubspec.yaml`:

```powershell
flutter pub upgrade
```

Untuk memperbarui juga batas versi di `pubspec.yaml` ke versi mayor terbaru:

```powershell
flutter pub upgrade --major-versions
```

Periksa perubahan `pubspec.yaml` dan `pubspec.lock`, lalu jalankan:

```powershell
flutter analyze
flutter test
```

Jika hot reload menampilkan **Error while starting Kernel isolate task**,
coba hot restart (`R` pada terminal `flutter run` atau **Restart** di IDE).
Jika gagal lagi, hentikan sesi debug dengan `Ctrl+C`, lalu jalankan ulang
`flutter run`. Untuk membersihkan cache build:

```powershell
flutter clean
flutter pub get
flutter run --dart-define=API_BASE_URL=http://<IP-KOMPUTER>:8010/api/v1
```

Jangan mengedit file di dalam instalasi Flutter SDK untuk mengatasi error
kompilasi framework.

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

## Memperbaiki error Flutter SDK

Jika build berhenti di file SDK
`packages/flutter/lib/src/semantics/semantics.dart` dengan pesan bahwa
`SemanticsRole.slider` tidak tercakup dalam switch, sumber Flutter framework
dan cache engine pada SDK tidak cocok. Jangan mengedit file SDK tersebut.
Pasang Flutter stable baru dari
[panduan resmi Flutter](https://docs.flutter.dev/get-started/install/windows)
di folder bersih, arahkan `PATH` ke folder `bin` yang baru, lalu buka terminal
baru dan jalankan dari `apps/mobile_desktop`:

```powershell
flutter --version
flutter doctor -v
flutter clean
flutter pub get
flutter run --dart-define=API_BASE_URL=http://<IP-KOMPUTER>:8010/api/v1
```
