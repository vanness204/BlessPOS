# BlessPOS

**BlessPOS** adalah sistem kasir dan manajemen usaha untuk foodcourt, tenant, dan multi-outlet. Repository ini berisi aplikasi web berbasis Laravel, REST API Laravel, serta aplikasi Flutter untuk Android dan Windows.

---

## Daftar Isi

1. [Platform dan Teknologi](#1-platform-dan-teknologi)
2. [Struktur Repository](#2-struktur-repository)
3. [Status Fitur](#3-status-fitur)
4. [Integrasi Website dan Mobile](#4-integrasi-website-dan-mobile)
5. [Hak Akses Berdasarkan Peran](#5-hak-akses-berdasarkan-peran)
6. [Menyiapkan Website](#6-menyiapkan-website)
7. [Menyiapkan REST API](#7-menyiapkan-rest-api)
8. [Menghubungkan API ke Database Website](#8-menghubungkan-api-ke-database-website)
9. [Menjalankan Aplikasi Flutter](#9-menjalankan-aplikasi-flutter)
10. [Login Mobile Pertama Kali](#10-login-mobile-pertama-kali)
11. [Endpoint API Utama](#11-endpoint-api-utama)
12. [Pengujian](#12-pengujian)
13. [Backlog](#13-backlog)

---

## 1. Platform dan Teknologi

### 1.1 Platform

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="left">Platform</th>
            <th align="center">Status</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Web Admin (Laravel Blade)</td>
            <td align="center">🟢 Tersedia</td>
        </tr>
        <tr>
            <td>REST API (Laravel)</td>
            <td align="center">🟢 Tersedia</td>
        </tr>
        <tr>
            <td>Android (Flutter)</td>
            <td align="center">🟢 Pengembangan dan pengujian</td>
        </tr>
        <tr>
            <td>Windows (Flutter)</td>
            <td align="center">🟡 Target tersedia, build belum diverifikasi</td>
        </tr>
        <tr>
            <td>iOS (Flutter)</td>
            <td align="center">🔴 Belum dikonfigurasi</td>
        </tr>
    </tbody>
</table>

### 1.2 Teknologi yang Digunakan

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="left">Komponen</th>
            <th align="left">Teknologi</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>Backend</td><td>Laravel 13</td></tr>
        <tr><td>Bahasa Backend</td><td>PHP 8.3</td></tr>
        <tr><td>Autentikasi API</td><td>Laravel Sanctum</td></tr>
        <tr><td>Frontend Web</td><td>Blade, Tailwind CSS, Alpine.js</td></tr>
        <tr><td>Asset Bundler</td><td>Vite</td></tr>
        <tr><td>Mobile</td><td>Flutter dan Dart</td></tr>
        <tr><td>Database Produksi</td><td>MySQL</td></tr>
        <tr><td>Database Development dan Testing</td><td>SQLite</td></tr>
        <tr><td>Ekspor PDF</td><td>DOMPDF</td></tr>
        <tr><td>Ekspor Excel</td><td>PhpSpreadsheet</td></tr>
    </tbody>
</table>

---

## 2. Struktur Repository

```text
blessPos/
├── blessPos/              # Website Laravel dan database bersama
├── services/
│   └── api/               # REST API Laravel
└── apps/
    └── mobile_desktop/    # Aplikasi Flutter Android
```

---

## 3. Status Fitur

Bagian ini menunjukkan status implementasi fitur pada masing-masing platform serta status integrasi data antara website dan aplikasi mobile.

### 3.1 Status Implementasi Fitur

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">No.</th>
            <th align="left">Fitur</th>
            <th align="center">Web</th>
            <th align="center">REST API</th>
            <th align="center">Android</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">1</td><td>Login dan autentikasi</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">2</td><td>Pilih tenant/outlet</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">3</td><td>Dashboard</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">4</td><td>Kasir POS (kasir menggunakan aplikasi Flutter)</td><td align="center">➖ Admin saja</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">5</td><td>Produk, foto produk, kategori, dan submenu</td><td align="center">🟢 Admin</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">6</td><td>Karyawan, status aktif/nonaktif, dan PIN mobile</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">7</td><td>Supplier</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">8</td><td>Pembelian dan gudang</td><td align="center">🟢 Admin</td><td align="center">🟢</td><td align="center">🟢 Pembayaran dan penerimaan</td></tr>
        <tr><td align="center">9</td><td>Inventory dan penyesuaian stok</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">10</td><td>Absensi</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">11</td><td>Pelanggan / CRM</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">12</td><td>Reservasi</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">13</td><td>Loyalitas dan gift card</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">14</td><td>Laporan</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢</td></tr>
        <tr><td align="center">15</td><td>Pengaturan outlet</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟡</td></tr>
        <tr><td align="center">16</td><td>Tenant, foodcourt, dan paket langganan</td><td align="center">🟢</td><td align="center">🟢 Pengajuan paket tenant</td><td align="center">🟢 Pembayaran paket untuk pemilik tenant</td></tr>
        <tr><td align="center">17</td><td>Sinkronisasi penjualan offline</td><td align="center">➖</td><td align="center">🟢</td><td align="center">🟡</td></tr>
        <tr><td align="center">18</td><td>Cetak struk / tiket dapur</td><td align="center">🟢</td><td align="center">➖</td><td align="center">🟢 Struk dan tiket dapur dapat dicetak melalui Android/PDF atau Bluetooth ESC/POS; perlu diuji pada perangkat sasaran</td></tr>
        <tr><td align="center">19</td><td>Meja dan pemesanan QR pelanggan</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢 Detail pesanan tampil di menu Meja & Pesanan QR</td></tr>
        <tr><td align="center">20</td><td>Akun admin tenant dengan username</td><td align="center">🟢</td><td align="center">🟢</td><td align="center">🟢 Username/email dan password</td></tr>
        <tr><td align="center">21</td><td>Payment gateway</td><td align="center">🔴</td><td align="center">🔴</td><td align="center">🔴</td></tr>
        <tr><td align="center">22</td><td>Windows / iOS Flutter</td><td align="center" colspan="3">🟡 Windows target tersedia tetapi build belum diverifikasi; iOS belum dikonfigurasi</td></tr>
        <tr><td align="center">23</td><td>Navigasi khusus kasir, kunci layar, dan logout</td><td align="center">➖</td><td align="center">🟢 Verifikasi PIN dan logout</td><td align="center">🟢 Dashboard, POS, riwayat, profil, kunci layar, dan logout</td></tr>
    </tbody>
</table>

#### Ekspor Laporan dan Karyawan

Laporan penjualan dan daftar karyawan dapat diunduh dalam format Excel atau PDF. Pada file Excel, warna memenuhi seluruh baris data: transaksi tunai berwarna hijau dan QRIS berwarna biru; baris karyawan dibedakan menurut jabatan (Kasir, Barista, Koki, Supervisor, atau Manajer). Ekspor mengikuti cakupan tenant pengguna.

### 3.2 Status Integrasi Website dan Mobile

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">No.</th>
            <th align="left">Fitur</th>
            <th align="center">Integrasi</th>
            <th align="left">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">1</td><td>Login dan autentikasi</td><td align="center">🟢</td><td>Menggunakan akun website; login mobile menerima username atau email. Username akun dapat dilihat di halaman Profil mobile</td></tr>
        <tr><td align="center">2</td><td>Tenant/outlet</td><td align="center">🟢</td><td>Sesuai cakupan akun tenant/admin</td></tr>
        <tr><td align="center">3</td><td>Dashboard</td><td align="center">🟢</td><td>Data utama sudah tersambung</td></tr>
        <tr><td align="center">4</td><td>POS dan transaksi</td><td align="center">🟢</td><td>Transaksi mobile terintegrasi dengan website</td></tr>
        <tr><td align="center">5</td><td>Produk dan kategori</td><td align="center">🟢</td><td>Menggunakan data produk dan kategori website</td></tr>
        <tr><td align="center">6</td><td>Karyawan dan PIN</td><td align="center">🟢</td><td>Status aktif/nonaktif tersinkron dan karyawan nonaktif dicegah dari login/absensi</td></tr>
        <tr><td align="center">7</td><td>Supplier</td><td align="center">🟢</td><td>Memetakan kolom <code>contact_name</code> website</td></tr>
        <tr><td align="center">8</td><td>Pembelian dan gudang</td><td align="center">🟢</td><td>Website admin dan aplikasi Flutter memakai API/data pembelian yang sama; pembayaran parsial dan penerimaan tersedia</td></tr>
        <tr><td align="center">9</td><td>Inventory</td><td align="center">🟢</td><td>Memetakan kolom <code>products.stock</code></td></tr>
        <tr><td align="center">10</td><td>Absensi</td><td align="center">🟢</td><td>Menggunakan kolom absensi website</td></tr>
        <tr><td align="center">11</td><td>Pelanggan / CRM</td><td align="center">🟢</td><td>Menggunakan tabel pelanggan website</td></tr>
        <tr><td align="center">12</td><td>Reservasi</td><td align="center">🟢</td><td>Tenant-scoped, tanpa <code>outlet_id</code></td></tr>
        <tr><td align="center">13</td><td>Loyalitas dan gift card</td><td align="center">🟢</td><td>Menggunakan tabel website</td></tr>
        <tr><td align="center">14</td><td>Laporan</td><td align="center">🟢</td><td>Membaca data transaksi website</td></tr>
        <tr><td align="center">15</td><td>Pengaturan outlet</td><td align="center">🟡</td><td>Profil tenant tersedia, pengaturan pajak/layanan belum tersedia</td></tr>
        <tr><td align="center">16</td><td>Tenant dan foodcourt</td><td align="center">🟡</td><td>Administrasi tetap dilakukan melalui website</td></tr>
        <tr><td align="center">17</td><td>Penjualan offline</td><td align="center">🟡</td><td>Idempotensi transaksi tersedia, belum diuji end-to-end dengan MySQL</td></tr>
        <tr><td align="center">18</td><td>Cetak struk dan tiket dapur</td><td align="center">🟢</td><td>Tiket dapur tanpa harga dapat dicetak sesudah pembayaran atau dibuka kembali dari riwayat transaksi melalui Android/PDF maupun Bluetooth ESC/POS</td></tr>
        <tr><td align="center">19</td><td>Pembayaran</td><td align="center">🟡</td><td>QRIS dan transfer masih dilakukan secara manual</td></tr>
        <tr><td align="center">20</td><td>Meja dan pesanan QR</td><td align="center">🟢</td><td>Kasir dapat membayar pesanan QR dari Dashboard mobile; transaksi, status lunas, dan stok dicatat bersama serta pembayaran ganda dicegah. Admin mobile/web dapat mengubah status pesanan</td></tr>
    </tbody>
</table>

### 3.3 Keterangan Status

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">Indikator</th>
            <th align="left">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">🟢</td><td>Selesai / tersedia</td></tr>
        <tr><td align="center">🟡</td><td>Parsial / memerlukan verifikasi</td></tr>
        <tr><td align="center">🔴</td><td>Belum tersedia</td></tr>
        <tr><td align="center">➖</td><td>Tidak berlaku pada platform tersebut</td></tr>
    </tbody>
</table>

**Catatan:** Status fitur menunjukkan ketersediaan implementasi dasar, bukan jaminan bahwa seluruh skenario penggunaan sudah diuji. Integrasi MySQL produksi dan pengujian end-to-end masih perlu dilakukan.

---

## 4. Integrasi Website dan Mobile

REST API dapat menggunakan database website yang sama apabila konfigurasi koneksi database keduanya diarahkan ke database yang sama.

Website BlessPOS digunakan oleh super admin, pengelola foodcourt, dan admin/pengelola tenant untuk mengelola data serta operasional. Aplikasi Flutter di HP/tablet adalah antarmuka kasir POS. Jangan jalankan migrasi skema API mandiri terhadap database website bersama.

Pada aplikasi Flutter, karyawan dengan jabatan **Kasir** hanya melihat Dashboard, Transaksi POS, Riwayat Transaksi, dan Profil. Layar PIN setelah memilih karyawan serta tombol kunci menggunakan latar gradasi dan foto profil akun; kasir perlu memasukkan PIN enam digit untuk melanjutkan. Tombol logout tetap tersedia di semua ukuran layar HP, berdampingan dengan tombol kunci. Menu operasional lainnya tetap tersedia bagi pengguna non-kasir sesuai perannya.

Username akun ditampilkan sebagai kolom baca-saja pada bagian **Pengaturan → Profil Pengguna** dan halaman **Profil** website, serta halaman **Profil** mobile. Pengelolaan username tetap dilakukan oleh admin melalui menu administrasi pengguna website.

Latar halaman website admin dan autentikasi memakai gradasi animasi lembut, dengan
dukungan pengurangan gerakan perangkat. Kolom password di web dan halaman login
mobile memiliki tombol maskot gembok untuk menampilkan/menyembunyikan password;
tatapannya bergerak ke kiri saat password terlihat dan ke kanan saat tersembunyi.
Halaman depan, login, dan dashboard website kini memakai palet mint, navy, dan
teal yang selaras dengan aplikasi mobile. Navigasi, tombol, kartu, dan panel
dashboard pemilik tenant/admin menggunakan permukaan mint terang dengan teks
navy agar konsisten serta mudah dibaca; status stok habis tetap ditandai merah
agar peringatannya jelas.
Login mobile menggunakan header gradasi dan kartu login yang lebih ringkas untuk
layar HP, dilengkapi pengaturan koneksi server serta autofill username/password.
Kartu promosi dan status paket di navigasi/dashboard website hanya tampil untuk
pemilik tenant; menu administrasi dan verifikasi paket untuk admin tetap tersedia.
Halaman login, koneksi server, pemilihan outlet/karyawan, dan PIN mobile memakai
gradasi navy-teal sesuai tema aplikasi, kartu mint terang, serta kilau tipis di
tepi belakang konten agar tulisan dan angka tetap jelas.
Latar seluruh halaman operasional mobile kini memakai gradasi mint-teal dengan
kilau halus di belakang konten; layar kunci kasir menggunakan warna kartu, tombol
PIN, dan indikator yang sama dengan layar PIN.

Adapter API menghubungkan data berikut:

- Produk dan stok.
- Kategori.
- Supplier.
- Karyawan dan absensi.
- Reservasi.
- Gift card dan loyalitas.
- Pelanggan.
- Pembelian dan gudang.
- Transaksi penjualan.
- Laporan.
- Pengaturan tenant.
- Daftar foodcourt.
- Paket langganan dan permintaan pembayaran dari mobile.
- Meja, sesi meja, dan transaksi POS yang ditautkan ke sesi meja.
- Pesanan QR pelanggan yang dikelola melalui website dan dibayar di kasir.
- Akun admin tenant tambahan dikelola dari menu **Akun Pengguna**; login bisa menggunakan username atau email dan password.

Konfirmasi QR pelanggan pada gambar hanya memberi nomor pesanan dan instruksi
pembayaran di kasir; halaman itu tidak membuka aplikasi kasir. Staf melihat dan
mengelola antreannya di menu web **Meja & QR Pelanggan** (`/dining-tables`) atau
di aplikasi HP. Admin/non-kasir memakai menu **Meja & Pesanan QR** untuk melihat
detail dan mengubah status; Kasir melihat antrean QR secara baca-saja di
**Dashboard**. Daftar diperbarui secara berkala tanpa menambah menu baru untuk
Kasir.

> **Penting untuk sinkronisasi:** koneksi ke server yang sama belum menjamin data
> sama. Website dan API harus memakai host, nama database, dan kredensial database
> yang sama. Jika pesanan ada di website tetapi tidak muncul di HP, pastikan kedua
> aplikasi membaca database yang sama, lalu buka menu **Meja & Pesanan QR** atau
> tarik layar ke bawah untuk memuat ulang.

Pembayaran langganan diajukan melalui transfer bank atau tunai dan tetap
menunggu verifikasi admin. Untuk menampilkan pengajuan mobile di panel admin
website, API dan website harus menggunakan database yang sama; persetujuan admin
akan memperpanjang masa langganan. Pemilik tenant membuka menu **Pembayaran
Paket** di web atau mobile; admin memeriksa pengajuan melalui **Verifikasi
Pembayaran** pada website.

### 4.1 Alur Pembelian Stok

Pembayaran pembelian supplier dapat dicatat dari website maupun aplikasi
Flutter. Barang hanya dapat diterima setelah pembayaran lunas; stok bertambah
setelah barang diterima.

### 4.2 Migrasi Database

Migrasi website berikut menyiapkan tabel pelanggan, inventori/pembelian, voucher, dan loyalitas:

| File Migrasi | Keterangan |
|---|---|
| `2026_12_07_000003_create_reservation_loyalty_gift_card_tables.php` | Membuat tabel reservasi, program loyalitas, dan gift card |
| `2026_12_07_000007_create_customers_table.php` | Membuat tabel pelanggan |
| `2026_12_07_000008_create_purchasing_tables.php` | Membuat tabel pembelian dan gudang |
| `2026_12_18_000002_create_dining_tables_and_qr_orders.php` | Membuat meja, sesi meja, pesanan QR, dan pengaitan transaksi ke sesi |
| `2026_12_22_000003_add_payment_fields_to_customer_qr_orders.php` | Mencatat status pembayaran dan ID transaksi pesanan QR |
| `2026_12_22_000001_add_category_parent_and_order_notes.php` | Menambahkan kategori induk/submenu dan catatan per item pesanan |
| `2026_12_22_000002_add_username_to_users_table.php` | Menambahkan username unik untuk login web dan aplikasi mobile |
| `2026_12_15_000003_create_gift_card_transactions_table.php` | Mencatat penukaran saldo gift card |
| `2026_12_15_000005_add_customer_loyalty_to_transactions.php` | Menambahkan saldo poin pelanggan, relasi pelanggan-transaksi, dan ledger poin |
| `2026_12_15_000006_create_vouchers_tables.php` | Membuat voucher dan klaim voucher serta menghubungkannya ke transaksi |
| `2026_12_17_000001_add_admin_audit_fields_to_loyalty_point_transactions.php` | Menyimpan alasan penyesuaian poin dan akun pengelola |

Jalankan `php artisan migrate` dari direktori `blessPos` untuk menerapkan migrasi website sesuai urutan sebelum menggunakan modul terkait.

> **Peringatan:**
>
> - Pengaturan pajak dan layanan belum tersedia pada skema website.
> - Sinkronisasi MySQL produksi belum diverifikasi.
> - Jangan melakukan pengujian dengan menulis data ke database produksi.
> - Jangan menjalankan seluruh migrasi `services/api` pada database website bersama karena beberapa tabel memiliki nama sama tetapi struktur berbeda.
> - Jika migrasi berhenti dengan pesan tabel sudah ada, jangan menghapus tabel atau mengulang migrasi API. Periksa tabel `migrations`; migrasi API yang selesai sebelum error mungkin sudah tercatat.

---

## 5. Hak Akses Berdasarkan Peran

Hak akses ditentukan berdasarkan role akun serta cakupan tenant dan foodcourt yang ditautkan ke akun.

### 5.1 Jenis Role

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="left">Role</th>
            <th align="left">Nama Role Database</th>
            <th align="left">Hak Akses</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Super Admin</strong></td>
            <td><code>bless-pos-super-admin</code></td>
            <td>Mengelola seluruh tenant dan foodcourt yang diizinkan</td>
        </tr>
        <tr>
            <td><strong>Admin Foodcourt</strong></td>
            <td><code>foodcourt-owner-admin</code></td>
            <td>Mengelola tenant dalam foodcourt yang ditautkan</td>
        </tr>
        <tr>
            <td><strong>Pemilik Tenant</strong></td>
            <td><code>tenant-owner</code></td>
            <td>Mengelola operasional tenant sendiri</td>
        </tr>
    </tbody>
</table>

### 5.2 Matriks Hak Akses

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="left">Fitur / Hak Akses</th>
            <th align="center">Super Admin</th>
            <th align="center">Admin Foodcourt</th>
            <th align="center">Pemilik Tenant</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>Melihat dashboard</td><td align="center">Semua tenant</td><td align="center">Tenant foodcourt</td><td align="center">Tenant sendiri</td></tr>
        <tr><td>Melihat laporan</td><td align="center">Semua tenant</td><td align="center">Tenant foodcourt</td><td align="center">Tenant sendiri</td></tr>
        <tr><td>Mengelola POS</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Ya</td></tr>
        <tr><td>Mengelola produk</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Ya</td></tr>
        <tr><td>Mengelola karyawan</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Ya</td></tr>
        <tr><td>Mengelola stok dan inventory</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Ya</td></tr>
        <tr><td>Mengelola CRM</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Ya</td></tr>
        <tr><td>Mengelola voucher dan program loyalitas</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Ya</td></tr>
        <tr><td>Melihat riwayat dan menyesuaikan poin pelanggan</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Ya</td></tr>
        <tr><td>Mengelola pembelian</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Ya</td></tr>
        <tr><td>Mengelola foodcourt</td><td align="center">Ya</td><td align="center">Miliknya</td><td align="center">Tidak</td></tr>
        <tr><td>Menambah tenant</td><td align="center">Ya</td><td align="center">Foodcourt miliknya</td><td align="center">Tidak</td></tr>
        <tr><td>Memperbarui status tenant</td><td align="center">Ya</td><td align="center">Foodcourt miliknya</td><td align="center">Tidak</td></tr>
        <tr><td>Membuat akun pemilik tenant</td><td align="center">Ya</td><td align="center">Foodcourt miliknya</td><td align="center">Tidak</td></tr>
        <tr><td>Mengelola paket subscription</td><td align="center">Ya</td><td align="center">Ya</td><td align="center">Tidak</td></tr>
        <tr><td>Memilih tenant di mobile</td><td align="center">Semua tenant aktif</td><td align="center">Tenant aktif dalam foodcourt</td><td align="center">Tenant tertaut</td></tr>
    </tbody>
</table>

### 5.3 Pengelolaan Akun Pemilik Tenant

Super Admin dan Admin Foodcourt dapat membuat akun pemilik tenant melalui menu **Pengelolaan Tenant**.

Langkah-langkah:

1. Buka menu **Pengelolaan Tenant**.
2. Pilih tenant yang akan dikelola.
3. Klik **Tambah akun login**.
4. Masukkan email yang belum terdaftar.
5. Masukkan password minimal delapan karakter.
6. Simpan akun.

Akun baru akan ditautkan melalui kolom `users.tenant_id`.

Admin Foodcourt hanya dapat mengelola tenant yang berada dalam foodcourt miliknya.

### 5.4 Ketentuan Tambahan

- Admin Foodcourt saat ini dapat mengelola paket langganan yang berlaku secara global.
- Halaman voucher dan loyalitas menyediakan pemilih tenant untuk admin; tenant yang dapat dipilih tetap dibatasi berdasarkan cakupan akun.
- Modul operasional lain yang belum menyediakan pemilih tenant masih dapat menggunakan tenant pertama yang dapat diakses sebagai tenant kerja.
- Periksa tenant sasaran sebelum menyimpan data.
- Aplikasi mobile menyediakan pemilih tenant sesuai cakupan role.
- Pemilik tenant mengikuti `users.tenant_id` untuk akses melalui web.
- Pada mobile, pemilik tenant juga dapat melihat tenant lain dengan email kontak yang sama dengan email login.
- Tenant baru harus berstatus aktif.
- Untuk akun Admin Foodcourt, tenant juga harus memiliki `foodcourt_id` yang sama dengan akun pengelola.

### 5.5 Voucher dan Loyalitas Pelanggan

#### Voucher

- Pengelola dapat membuat dan mengedit kode/nama voucher, diskon nominal atau persentase, tanggal berlaku, dan batas penggunaan.
- Voucher dapat diaktifkan atau dinonaktifkan tanpa menghapus riwayat klaimnya.
- Halaman voucher menampilkan jumlah klaim dan jumlah penggunaan, serta menyediakan riwayat pelanggan yang mengklaim dan status pemakaiannya.
- Pengelola mengklaimkan voucher untuk pelanggan aktif di tenant yang dipilih. Saat transaksi POS, pelanggan harus dipilih dan menggunakan kode voucher yang sudah diklaim; satu klaim hanya dapat digunakan sekali.
- Voucher yang nonaktif, belum mulai berlaku, kedaluwarsa, atau telah mencapai batas penggunaan tidak dapat diklaim/digunakan.

#### Poin loyalitas

- Program menentukan nilai belanja untuk memperoleh poin, poin yang diperoleh, dan nilai reward saat penukaran.
- Transaksi POS dapat menambah poin dan menukarkan poin pelanggan; saldo diperbarui bersama riwayat transaksi poin.
- CRM menampilkan saldo poin pelanggan. Halaman Program Loyalitas menampilkan saldo per pelanggan dan riwayat poin.
- Pengelola dapat menambah atau mengurangi saldo secara manual. Jumlah dan alasan wajib diisi; setiap perubahan dicatat dengan akun pengelola yang melakukan penyesuaian.

Admin dengan akses ke beberapa tenant memilih tenant terlebih dahulu di halaman Voucher atau Program Loyalitas. Data, pelanggan, dan aksi pada halaman tersebut dibatasi ke tenant terpilih serta cakupan akun.

---

## 6. Menyiapkan Website

Masuk ke folder website:

```powershell
cd blessPos
```

### 6.1 Instalasi Dependency

```powershell
composer install
npm install
```

### 6.2 Konfigurasi Environment

Buat file `.env`:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Atur koneksi database pada file `.env`:
env dibawah ini yang dimana memakai laragon atau XAMPP
```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=blesspos
DB_USERNAME=your_user
DB_PASSWORD=your_password
```
sedangkan env di bawah ini dipakai oleh mariadb
```
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3307
DB_DATABASE=blesspos
DB_USERNAME=your_user
DB_PASSWORD=your_password
```
### 6.3 Migrasi dan Seeder

```powershell
php artisan migrate
php artisan db:seed
php artisan storage:link
```

Foto produk dapat ditambahkan saat membuat produk atau diperbarui dari daftar produk (JPG, PNG, GIF, atau WEBP, maksimal 2 MB). File disimpan pada public storage. Jalankan `php artisan storage:link` pada setiap environment agar foto dapat diakses melalui web.

### 6.4 Menjalankan Website

Jalankan Vite pada terminal pertama:

```powershell
npm run dev
```

Jalankan Laravel pada terminal kedua:

```powershell
php artisan serve --host 0.0.0.0 --port 8000
```

Website dapat diakses melalui:

```text
http://127.0.0.1:8000
```

Untuk akses dari aplikasi pada HP di jaringan lokal, gunakan
`http://<IP-KOMPUTER>:8000` dan izinkan port `8000` di firewall jaringan
privat. Hentikan server lalu jalankan ulang dengan perintah di atas jika
sebelumnya hanya terikat ke `127.0.0.1`.

### 6.5 Setup Terintegrasi

Untuk menjalankan proses setup yang sudah disediakan:

```powershell
composer run setup
```

---

## 7. Menyiapkan REST API

API dapat menggunakan database terpisah apabila diperlukan.

Masuk ke folder API:

```powershell
cd services/api
```

Instalasi dependency:

```powershell
composer install
```

Jalankan migrasi dan seeder hanya untuk database API tersendiri:

```powershell
php artisan migrate
php artisan db:seed
```

Jalankan server API:

```powershell
php artisan serve --host 0.0.0.0 --port 8010
```

### 7.1 Alamat API

```text
http://localhost:8010/api/v1
http://localhost:8010/api/v1/health
```

### 7.2 Header Autentikasi

Endpoint yang membutuhkan autentikasi harus menyertakan header:

```http
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

> **Peringatan:** Jangan menjalankan migrasi atau seeder API terhadap database website. Beberapa tabel API memiliki nama yang sama dengan tabel website, tetapi struktur kolomnya berbeda.

---

## 8. Menghubungkan API ke Database Website

Atur konfigurasi database pada `services/api/.env` agar menggunakan database yang sama dengan website.

Setelah itu, dari folder `blessPos`, jalankan migrasi kompatibilitas berikut:

```powershell
php artisan migrate --path=database/migrations/2026_12_07_000004_create_personal_access_tokens_table.php

php artisan migrate --path=database/migrations/2026_12_07_000005_add_mobile_employee_and_transaction_fields.php

php artisan migrate --path=database/migrations/2026_12_07_000006_create_subscription_plans_table.php

php artisan migrate --path=database/migrations/2026_12_07_000007_create_customers_table.php

php artisan migrate --path=database/migrations/2026_12_07_000008_create_purchasing_tables.php

php artisan migrate --path=database/migrations/2026_12_07_000009_add_image_path_to_products_table.php

php artisan migrate --path=database/migrations/2026_12_18_000001_create_subscription_payment_requests_table.php

php artisan migrate --path=database/migrations/2026_12_18_000002_create_dining_tables_and_qr_orders.php

php artisan migrate --path=database/migrations/2026_12_22_000001_add_category_parent_and_order_notes.php
```

Semua perintah di atas dijalankan dari folder `blessPos`, menggunakan koneksi
database website. Jangan menjalankan `php artisan migrate` dari folder
`services/api` saat API memakai database yang sama.

> **Penting:** Jangan menjalankan seluruh migrasi dalam folder `services/api` pada database website. Jika sudah terlanjur dan muncul `Table 'tenants' already exists`, hentikan proses; jangan drop tabel `tenants`.

Atur `WEBSITE_URL` di `services/api/.env` ke URL dasar website yang dapat dijangkau dari perangkat Android (misalnya `http://192.168.1.20:8000`, bukan `localhost`). URL ini digunakan API untuk memberikan tautan foto produk dan avatar profil dari public storage website. Jalankan website dengan host `0.0.0.0`, izinkan port website di firewall, pastikan direktori `storage/app/public` tersedia, dan jalankan `php artisan storage:link` pada folder website agar `public/storage` terhubung.
Gunakan alamat website yang sama pada `blessPos/.env`; API memakainya untuk URL gambar dan website memakainya untuk membentuk link QR meja.
Pengubahan profil dari aplikasi HP memakai database website yang sama dan menyimpan foto pada `blessPos/storage/app/public`. API menggunakan lokasi tersebut secara default; jika website berada di lokasi berbeda, atur `WEBSITE_PUBLIC_STORAGE_PATH` pada `services/api/.env` dan pastikan proses API memiliki izin tulis.

Isi `BLESSPOS_SUBSCRIPTION_BANK_NAME`, `BLESSPOS_SUBSCRIPTION_ACCOUNT_NAME`,
dan `BLESSPOS_SUBSCRIPTION_ACCOUNT_NUMBER` di `.env` website serta
`services/api/.env`. Transfer hanya ditampilkan jika ketiga nilai rekening
diatur; tunai tetap tersedia. Jangan masukkan nomor rekening ke kode sumber.
Admin memeriksa pengajuan di **Verifikasi Pembayaran** sebelum paket
diperpanjang.

---

## 9. Menjalankan Aplikasi Flutter

Masuk ke folder aplikasi Flutter:

```powershell
cd apps/mobile_desktop
```

Flutter SDK dijalankan dari komputer, bukan dipasang langsung di HP. Untuk
menjalankan aplikasi di HP, aktifkan USB debugging dan gunakan
`flutter run` seperti langkah di bawah. Petunjuk setup SDK, API lokal, dan
pemasangan APK tersedia di
[apps/mobile_desktop/README.md](./apps/mobile_desktop/README.md).

Instalasi dependency:

```powershell
flutter pub get
```

### 9.1 Menjalankan pada Emulator Android

```powershell
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8010/api/v1
```

### 9.2 Menjalankan pada Perangkat Android Fisik

Gunakan alamat IP LAN komputer:

```powershell
flutter run --dart-define=API_BASE_URL=http://<IP-LAN-KOMPUTER>:8010/api/v1
```

Pastikan API dijalankan dengan interface jaringan lokal:

```powershell
cd services/api
php artisan serve --host 0.0.0.0 --port 8010
```

### 9.3 Pengujian Koneksi

Buka browser pada HP dan akses:

```text
http://<IP-LAN-KOMPUTER>:8010/api/v1/health
```

Jika Windows Firewall memblokir koneksi port 8010, tambahkan aturan berikut melalui Command Prompt sebagai Administrator:

```cmd
netsh advfirewall firewall add rule name="BlessPOS API TCP 8010" dir=in action=allow protocol=TCP localport=8010 profile=private,public enable=yes
```

Detail konfigurasi jaringan tersedia pada:

`apps/mobile_desktop/README.md`

### 9.4 Membuat APK untuk HP Android

Untuk pengujian pada jaringan lokal, buat APK debug dengan URL IPv4 komputer:

```powershell
cd apps/mobile_desktop
flutter build apk --debug --dart-define=API_BASE_URL=http://<IP-LAN-KOMPUTER>:8010/api/v1
```

Salin `apps/mobile_desktop/build/app/outputs/flutter-apk/app-debug.apk` ke HP
lalu buka file tersebut untuk memasangnya. Untuk distribusi rilis, gunakan URL
API HTTPS dan build `--release`; jangan gunakan APK debug untuk produksi.

---

## 10. Login Mobile Pertama Kali

1. Buka aplikasi BlessPOS.
2. Login menggunakan email dan password akun website.
3. Pilih tenant/outlet sesuai cakupan role akun.
4. Pastikan produk yang akan dijual memiliki status aktif, harga, dan stok.
5. Pastikan karyawan berstatus aktif dan sudah memiliki PIN mobile enam digit.
6. Saat mencatat penjualan, pilih karyawan dan masukkan PIN.

### 10.1 Akun Demo

Akun demo berikut hanya tersedia jika seeder API dijalankan pada database API terpisah.

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="left">Informasi</th>
            <th align="left">Data</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>Email</td><td><code>tenant@blesspos.test</code></td></tr>
        <tr><td>Password</td><td><code>password</code></td></tr>
        <tr><td>PIN Karyawan</td><td><code>123456</code></td></tr>
    </tbody>
</table>

---

## 11. Endpoint API Utama

Seluruh endpoint berikut menggunakan prefix:

```text
/api/v1
```

### 11.1 Autentikasi dan Dashboard

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">Method</th>
            <th align="left">Endpoint</th>
            <th align="left">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">GET</td><td><code>/health</code></td><td>Memeriksa status API</td></tr>
        <tr><td align="center">POST</td><td><code>/login</code></td><td>Login pengguna</td></tr>
        <tr><td align="center">POST</td><td><code>/logout</code></td><td>Logout pengguna</td></tr>
        <tr><td align="center">GET</td><td><code>/user</code></td><td>Informasi pengguna</td></tr>
        <tr><td align="center">GET</td><td><code>/dashboard</code></td><td>Data dashboard</td></tr>
        <tr><td align="center">GET</td><td><code>/subscription</code></td><td>Paket, status, rekening transfer, dan riwayat pembayaran tenant</td></tr>
        <tr><td align="center">POST</td><td><code>/subscription/requests</code></td><td>Mengajukan pembayaran tunai atau transfer untuk verifikasi admin</td></tr>
        <tr><td align="center">GET</td><td><code>/outlets</code></td><td>Daftar tenant/outlet</td></tr>
    </tbody>
</table>

### 11.2 POS dan Data Master

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">Method</th>
            <th align="left">Endpoint</th>
            <th align="left">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">GET, POST</td><td><code>/sales</code></td><td>Daftar dan membuat transaksi</td></tr>
        <tr><td align="center">GET</td><td><code>/sales/{sale}</code></td><td>Detail transaksi</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/categories</code></td><td>Daftar dan membuat kategori</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/products</code></td><td>Daftar dan membuat produk</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/suppliers</code></td><td>Daftar dan membuat supplier</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/customers</code></td><td>Daftar dan membuat pelanggan</td></tr>
    </tbody>
</table>

### 11.3 Operasional

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">Method</th>
            <th align="left">Endpoint</th>
            <th align="left">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">GET, POST</td><td><code>/outlets/{outlet}/employees</code></td><td>Data karyawan</td></tr>
        <tr><td align="center">POST</td><td><code>/outlets/{outlet}/employees/{employee}/verify-pin</code></td><td>Verifikasi PIN</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/purchases</code></td><td>Data pembelian</td></tr>
        <tr><td align="center">POST</td><td><code>/purchases/{purchase}/payment</code></td><td>Mencatat pembayaran pembelian; dapat dilakukan sebagian melalui API</td></tr>
        <tr><td align="center">POST</td><td><code>/purchases/{purchase}/receive</code></td><td>Menerima barang setelah pembayaran lunas</td></tr>
        <tr><td align="center">GET</td><td><code>/outlets/{outlet}/inventory</code></td><td>Data inventory</td></tr>
        <tr><td align="center">POST</td><td><code>/outlets/{outlet}/inventory/adjustments</code></td><td>Penyesuaian stok</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/outlets/{outlet}/attendances</code></td><td>Data absensi</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/outlets/{outlet}/reservations</code></td><td>Data reservasi</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/loyalty/programs</code></td><td>Program loyalitas</td></tr>
        <tr><td align="center">GET, POST</td><td><code>/outlets/{outlet}/gift-cards</code></td><td>Gift card</td></tr>
        <tr><td align="center">GET</td><td><code>/reports</code></td><td>Data laporan</td></tr>
        <tr><td align="center">GET, PATCH</td><td><code>/outlets/{outlet}/settings</code></td><td>Pengaturan outlet</td></tr>
    </tbody>
</table>

---

## 12. Pengujian

### 12.1 Pengujian Website

```powershell
cd blessPos
php artisan test
```

### 12.2 Pengujian REST API

```powershell
cd services/api
php artisan test
```

### 12.3 Pengujian Flutter

```powershell
cd apps/mobile_desktop
flutter analyze
flutter test
```

### 12.4 Memeriksa Hasil

Jumlah test dapat berubah saat fitur berkembang. Jalankan perintah pada
bagian ini sebelum rilis dan periksa hasilnya langsung di lingkungan yang
akan digunakan.

---


## 13. Backlog

Status backlog mencerminkan implementasi dan verifikasi yang telah dilakukan. 🟢 berarti tersedia dan diuji pada kode terkait, 🟡 berarti parsial atau menunggu verifikasi/infrastruktur, dan 🔴 berarti masih terbuka.

### 13.1 Sinkronisasi dan Database

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">No.</th>
            <th align="left">Pekerjaan</th>
            <th align="center">Status</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">1</td><td>Lengkapi sinkronisasi offline untuk pembayaran non-tunai</td><td align="center">🟡 Antrean/retry tersedia; gateway nyata belum terhubung</td></tr>
        <tr><td align="center">2</td><td>Tangani konflik stok antarperangkat</td><td align="center">🟢</td></tr>
        <tr><td align="center">3</td><td>Tambahkan indikator koneksi global</td><td align="center">🟢</td></tr>
        <tr><td align="center">4</td><td>Tambahkan mekanisme retry dan push antrean offline</td><td align="center">🟢</td></tr>
        <tr><td align="center">5</td><td>Verifikasi MySQL dan seluruh migrasi produksi</td><td align="center">🔴</td></tr>
        <tr><td align="center">6</td><td>Pastikan isolasi tenant dan hak akses berjalan dengan benar</td><td align="center">🟢 Skenario isolasi tenant diuji</td></tr>
    </tbody>
</table>

### 13.2 POS dan Operasional

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">No.</th>
            <th align="left">Pekerjaan</th>
            <th align="center">Status</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">1</td><td>Uji cetak struk pada perangkat dan printer sasaran</td><td align="center">🟡 Cetak Android/PDF dan Bluetooth tersedia; pengujian fisik bergantung pada perangkat</td></tr>
        <tr><td align="center">2</td><td>Tambahkan cetak tiket dapur mobile</td><td align="center">🟢 **Sudah** — tersedia setelah transaksi dan dari riwayat melalui Android/PDF atau printer Bluetooth ESC/POS; tiket memuat jumlah dan catatan menu tanpa harga.</td></tr>
        <tr><td align="center">3</td><td>Tambahkan fitur ubah dan hapus pada modul yang masih terbatas pada list/create</td><td align="center">🟡 Voucher mendukung edit/nonaktif; CRUD modul lain belum seluruhnya lengkap</td></tr>
        <tr><td align="center">4</td><td>Selesaikan fitur shift karyawan</td><td align="center">🔴</td></tr>
        <tr><td align="center">5</td><td>Selesaikan status reservasi</td><td align="center">🟢</td></tr>
        <tr><td align="center">6</td><td>Selesaikan penukaran poin loyalitas</td><td align="center">🟢</td></tr>
        <tr><td align="center">7</td><td>Selesaikan penukaran gift card</td><td align="center">🟢</td></tr>
        <tr><td align="center">8</td><td>Lengkapi detail transaksi</td><td align="center">🟢</td></tr>
    </tbody>
</table>

### 13.3 Pembayaran

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">No.</th>
            <th align="left">Pekerjaan</th>
            <th align="center">Status</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">1</td><td>Integrasikan QRIS dengan payment gateway</td><td align="center">🔴</td></tr>
        <tr><td align="center">2</td><td>Integrasikan transfer dengan payment gateway</td><td align="center">🔴</td></tr>
        <tr><td align="center">3</td><td>Lengkapi sinkronisasi pembayaran non-tunai</td><td align="center">🟡 Retry tersedia; menunggu provider gateway untuk konfirmasi pembayaran</td></tr>
    </tbody>
</table>

### 13.4 Aplikasi Mobile dan Desktop

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">No.</th>
            <th align="left">Pekerjaan</th>
            <th align="center">Status</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">1</td><td>Perluas laporan mobile</td><td align="center">🟢</td></tr>
        <tr><td align="center">2</td><td>Tambahkan fitur ekspor dan berbagi laporan</td><td align="center">🟢 Laporan CSV dapat dibagikan</td></tr>
        <tr><td align="center">3</td><td>Selesaikan target Windows Flutter</td><td align="center">🟡 Target dikonfigurasi; build belum diverifikasi karena toolchain Windows belum tersedia</td></tr>
        <tr><td align="center">4</td><td>Buat installer aplikasi Windows</td><td align="center">🔴</td></tr>
        <tr><td align="center">5</td><td>Tambahkan mekanisme pembaruan aplikasi</td><td align="center">🔴</td></tr>
        <tr><td align="center">6</td><td>Uji build Android versi rilis</td><td align="center">🟡 Build berhasil; signing masih debug dan belum siap distribusi</td></tr>
        <tr><td align="center">7</td><td>Dokumentasikan proses distribusi aplikasi</td><td align="center">🟢</td></tr>
    </tbody>
</table>

### 13.5 Keamanan dan Produksi

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">No.</th>
            <th align="left">Pekerjaan</th>
            <th align="center">Status</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">1</td><td>Siapkan konfigurasi HTTPS</td><td align="center">🟢 Konfigurasi aplikasi tersedia; sertifikat/domain produksi perlu disediakan pemilik</td></tr>
        <tr><td align="center">2</td><td>Siapkan environment production</td><td align="center">🔴</td></tr>
        <tr><td align="center">3</td><td>Implementasikan backup database otomatis</td><td align="center">🟢</td></tr>
        <tr><td align="center">4</td><td>Siapkan prosedur pemulihan database</td><td align="center">🟢</td></tr>
        <tr><td align="center">5</td><td>Lakukan pengujian end-to-end sebelum deployment produksi</td><td align="center">🔴</td></tr>
    </tbody>
</table>

### 13.6 Penyempurnaan Fitur dan Perbaikan Sistem

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">No.</th>
            <th align="left">Modul</th>
            <th align="left">Pekerjaan / Perbaikan</th>
            <th align="center">Status</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">1</td><td>Pembelian</td><td>Catat pembayaran sebelum barang diterima dan stok diperbarui saat penerimaan</td><td align="center">🟢 Website admin dan aplikasi Flutter</td></tr>
        <tr>
    <td align="center">2</td>
    <td>Pembelian</td>
    <td>
        Setelah pembayaran dikonfirmasi, periksa jumlah dan kondisi barang.
        Barang hanya dapat dimasukkan ke stok setelah penerimaan berhasil
        dicatat.
    </td>
    <td align="center">🟢</td>
</tr>
        <tr><td align="center">2</td><td>Voucher</td><td>Perbaiki fitur penggunaan voucher agar dapat diterapkan pada transaksi</td><td align="center">🟢</td></tr>
        <tr><td align="center">3</td><td>Reservasi</td><td>Tambahkan aksi untuk menandai pelanggan yang sudah datang dan menempati tempat reservasi</td><td align="center">🟢</td></tr>
        <tr><td align="center">4</td><td>Voucher</td><td>Tambahkan aksi untuk mengambil atau mengklaim voucher oleh pelanggan</td><td align="center">🟢</td></tr>
        <tr><td align="center">5</td><td>Loyalty Program</td><td>Perjelas alur penggunaan loyalty program, mulai dari mendapatkan poin hingga menukarkan poin</td><td align="center">🟢</td></tr>
        <tr><td align="center">6</td><td>Laporan Excel</td><td>Perbaiki file hasil ekspor Excel yang corrupt dan tidak dapat dibuka</td><td align="center">🟢</td></tr>
        <tr><td align="center">7</td><td>Profil</td><td>Perbaiki navigasi setelah menyimpan perubahan profil agar kembali ke halaman profil yang benar</td><td align="center">🟢</td></tr>
        <tr><td align="center">8</td><td>Absensi</td><td>Tambahkan tampilan riwayat absensi karyawan agar dapat dilihat oleh pengelola tenant</td><td align="center">🟢</td></tr>
        <tr><td align="center">9</td><td>Absensi</td><td>Tampilkan jam masuk dan jam keluar dalam bentuk tabel untuk Admin dan Pemilik Tenant</td><td align="center">🟢</td></tr>
        <tr><td align="center">10</td><td>Karyawan</td><td>Ubah pilihan jabatan menjadi dropdown dan simpan ke database dengan jabatan default Kasir</td><td align="center">🟢</td></tr>
        <tr><td align="center">11</td><td>Admin</td><td>Berikan hak akses kepada Admin untuk menambahkan dan mengelola seluruh data yang diperlukan</td><td align="center">🟡 Voucher dan poin pelanggan tersedia dengan pembatasan tenant; modul lain perlu diverifikasi</td></tr>
        <tr><td align="center">12</td><td>Produk</td><td>Tambahkan dropdown kategori default untuk produk tanpa kategori, yaitu Makanan atau Minuman</td><td align="center">🟢</td></tr>
        <tr><td align="center">13</td><td>Inventory</td><td>Jika stok berada di bawah atau sama dengan batas minimum, tampilkan status Stok Menipis</td><td align="center">🟢</td></tr>
        <tr><td align="center">14</td><td>Inventory</td><td>Jika stok mencapai 0, tampilkan status Habis tanpa menonaktifkan produk</td><td align="center">🟢</td></tr>
        <tr><td align="center">15</td><td>Absensi</td><td>Tambahkan tiga status absensi: Hadir, Terlambat, dan Alpha</td><td align="center">🟢</td></tr>
        <tr><td align="center">16</td><td>Absensi</td><td>Jika karyawan terlambat, wajib memberikan laporan kepada Pemilik Tenant</td><td align="center">🟢</td></tr>
        <tr><td align="center">17</td><td>Absensi</td><td>Jika karyawan tidak masuk dan tidak memberikan laporan dalam waktu 24 jam, status otomatis menjadi Alpha</td><td align="center">🟢</td></tr>
        <tr><td align="center">18</td><td>Absensi</td><td>Atur status default absensi menjadi Alpha sebelum karyawan melakukan absensi</td><td align="center">🟢</td></tr>
        <tr><td align="center">19</td><td>POS</td><td>Tambahkan gambar produk pada halaman transaksi POS agar produk lebih mudah dikenali</td><td align="center">🟢</td></tr>
        <tr>
    <td align="center">20</td>
    <td>Retur Barang ke Supplier</td>
    <td>
        Buat fitur pengembalian barang kepada supplier apabila terdapat barang rusak
        atau mendekati tanggal kedaluwarsa (expired). Sediakan form retur yang berisi
        supplier, tanggal retur, barang, jumlah barang yang dikembalikan, tanggal expired,
        alasan retur, dan keterangan tambahan. Jumlah barang yang diretur tidak boleh
        melebihi stok yang tersedia. Setelah retur dikonfirmasi, stok barang otomatis
        berkurang sesuai jumlah yang dikembalikan dan transaksi retur tersimpan dalam
        riwayat retur supplier.
    </td>
    <td align="center">🟢</td>
</tr>
<tr>
    <td align="center">21</td>
    <td>Informasi Tanggal Expired Barang</td>
    <td>
        Tambahkan kolom tanggal expired pada tabel barang dan tampilkan tanggal
        kedaluwarsa setiap barang. Jika satu jenis barang memiliki beberapa tanggal
        expired atau batch berbeda, sistem harus menyimpan dan menampilkan stok
        berdasarkan batch beserta tanggal expired masing-masing. Berikan indikator
        untuk barang yang mendekati expired dan barang yang sudah expired agar
        memudahkan admin melakukan pemeriksaan serta retur kepada supplier.
    </td>
    <td align="center">🟢</td>
</tr>
        <tr>
            <td align="center">22</td>
            <td>Menambahkan Foto pada Produk</td>
            <td>
                tambahkan kolom untuk menampilkan gambar menu
            </td>
            <td align="center">🟢</td>
        </tr>
        <tr>
            <td align="center">23</td>
            <td>Stok barang</td>
            <td>Stok Pembelian maksimal sesuai dengan yanmg ada di data stok</td>
            <td align="center">🟢 Retur dibatasi jumlah stok tersedia</td>
        </tr>
    </tbody>
</table>

### 13.7 Keterangan Status

<table>
    <thead>
        <tr bgcolor="#E8F1FC">
            <th align="center">Indikator</th>
            <th align="left">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <tr><td align="center">🟢</td><td>Selesai / sudah tersedia</td></tr>
        <tr><td align="center">🟡</td><td>Sedang dikerjakan / parsial</td></tr>
        <tr><td align="center">🔴</td><td>Belum dikerjakan / memerlukan perbaikan</td></tr>
    </tbody>
</table>

**Catatan:** Status permintaan di atas diperbarui berdasarkan implementasi; status fitur dan perangkat lain tetap mengikuti hasil pengujian masing-masing platform.

<p align="center">
    <strong>BlessPOS</strong><br>
    <sub>Integrated Point of Sale and Business Management System</sub>
    <strong><sub>DIBUAT OLEH Senko :)</sub></strong>
</p>
