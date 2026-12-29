# FCA Net: Sistem Informasi Billing & Administrasi Jaringan Internet

Aplikasi web untuk digitalisasi administrasi pelanggan WiFi lokal **FCA Net Karangpakis**, meliputi pengelolaan data pelanggan, paket internet, tagihan bulanan otomatis, pencatatan pembayaran, pengingat tagihan via WhatsApp, serta laporan bulanan.

Proyek ini dibuat untuk mata kuliah **Software Development**, Program Studi Teknik Informatika, Fakultas Teknik dan Ilmu Komputer, Universitas Nusantara PGRI Kediri.

## Latar Belakang

FCA Net melayani sekitar 220 pelanggan dengan dua siklus jatuh tempo, yaitu tanggal **5** dan **21** setiap bulan. Sebelumnya pembayaran dicatat manual di buku sehingga status lunas/menunggak sulit dipastikan dan rekap memakan waktu. Aplikasi ini menggantikan pencatatan manual tersebut tanpa mengubah layanan jaringan.

## Fitur

### Autentikasi & Peran
- Login untuk **admin** dan **pelanggan** (pelanggan menggunakan nomor HP sebagai username).
- Registrasi mandiri pelanggan menggunakan nomor HP terdaftar, kode aktivasi dari admin, dan hanya untuk pelanggan aktif yang belum memiliki akun.
- Pembatasan akses berbasis peran (`admin` / `pelanggan`) dan throttling percobaan login/registrasi.

### Admin
- **Dashboard**: ringkasan jumlah pelanggan, paket, tagihan bulan berjalan, kas masuk, dan daftar penunggak.
- **Manajemen Paket**: tambah, ubah, hapus paket beserta kecepatan (Mbps) dan tarif standar.
- **Manajemen Pelanggan**: data pelanggan, paket, tarif khusus (opsional), alamat, nomor HP, siklus tagihan (tanggal 5/21), serta status aktif/nonaktif.
- **Tagihan Bulanan**: generate tagihan untuk semua pelanggan aktif (manual atau terjadwal otomatis), dengan status dinamis:
  - `Lunas`: total pembayaran aktif ≥ jumlah tagihan
  - `Kurang Bayar`: sudah ada pembayaran tetapi belum mencapai jumlah tagihan
  - `Menunggak`: belum ada pembayaran dan sudah melewati jatuh tempo
  - `Belum Bayar`: belum ada pembayaran dan belum melewati jatuh tempo
- **Pembayaran**: pencatatan pembayaran tunai/transfer, termasuk pembayaran sebagian, serta pembatalan pembayaran.
- **Matriks Pembayaran**: rekap status pembayaran seluruh pelanggan per bulan dalam satu tahun.
- **Pengingat Tagihan**: kirim pengingat ke pelanggan melalui link WhatsApp (`wa.me`) dengan riwayat pengingat yang tercatat.
- **Laporan Bulanan**: rekap pendapatan dan tunggakan, serta ekspor CSV untuk matriks pembayaran, pendapatan, dan tunggakan.

### Pelanggan
- Dashboard ringkasan tagihan dan status pembayaran pribadi.
- Melihat detail tagihan dan riwayat pembayaran.

## Teknologi

- **Backend**: PHP 8.3+, Laravel 13, Eloquent ORM
- **Frontend**: Blade, Tailwind CSS 4, Vite 8
- **Database**: SQLite (default), MySQL, atau PostgreSQL
- **Pengujian**: PHPUnit 12

## Prasyarat

- PHP `>= 8.3` beserta ekstensi umum Laravel (PDO, mbstring, openssl, dll.)
- Composer 2
- Node.js & npm (versi LTS terbaru)
- Database: SQLite (bawaan), atau MySQL/PostgreSQL bila ingin menggunakan database server

## Instalasi

```bash
# 1. Clone repository
git clone https://github.com/Alfiq123/SoftDev_FCA-NET.git
cd SoftDev_FCA-NET

# 2. Install dependensi PHP
composer install

# 3. Siapkan environment
cp .env.example .env
php artisan key:generate

# 4. Siapkan database (default SQLite)
touch database/database.sqlite

# 5. Jalankan migrasi dan data awal
php artisan migrate --seed

# 6. Install dependensi frontend dan build aset
npm install
npm run build

# 7. Jalankan server
php artisan serve
```

Buka `http://localhost:8000`.

> Alternatif cepat: jalankan `composer setup` untuk install dependensi, membuat `.env`, generate key, migrasi, dan build aset sekaligus (tanpa seeder). Setelah itu jalankan `php artisan db:seed` bila membutuhkan data contoh.

### Menggunakan MySQL/PostgreSQL

Ubah konfigurasi berikut di `.env` sesuai database yang digunakan, lalu jalankan `php artisan migrate --seed`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fcanet
DB_USERNAME=root
DB_PASSWORD=
```

## Menjalankan Mode Pengembangan

```bash
composer dev
```

Perintah tersebut menjalankan server Laravel, queue listener, log (`pail`), dan Vite secara bersamaan. Atau jalankan secara terpisah:

```bash
php artisan serve
npm run dev
```

## Akun Demo (Hasil Seeder)

| Peran     | Username        | Password   |
|-----------|-----------------|------------|
| Admin     | `admin`         | `admin123` |
| Pelanggan | `081234567890`  | `12345678` |

> **Penting:** Segera ubah kata sandi akun demo sebelum aplikasi digunakan di lingkungan produksi.

## Perintah Artisan

| Perintah | Keterangan |
|----------|------------|
| `php artisan tagihan:generate [periode]` | Membuat tagihan untuk semua pelanggan aktif. `periode` berformat `YYYY-MM` (default: bulan berjalan). Aman dijalankan berulang karena pelanggan yang sudah memiliki tagihan akan dilewati. |
| `php artisan impor:buku2025 {file?} {--dry-run}` | Impor data pelanggan dan riwayat pembayaran buku catatan tahun 2025 dari CSV. |
| `php artisan impor:csv {path?} {--dry-run}` | Impor seluruh file CSV pembayaran dengan pola nama `{No}_{Area}{Tahun}-{Siklus}.csv`. |
| `php artisan schedule:work` | Menjalankan scheduler secara lokal (pengganti cron). |
| `php artisan test` | Menjalankan pengujian. |

### Penjadwalan Tagihan Otomatis

Tagihan bulanan dijadwalkan otomatis setiap tanggal **1 pukul 00:05 WIB** (`Asia/Jakarta`) melalui `routes/console.php`. Untuk lingkungan produksi, tambahkan cron:

```cron
* * * * * cd /path/to/SoftDev_FCA-NET && php artisan schedule:run >> /dev/null 2>&1
```

## Struktur Proyek

```text
app/
├── Console/Commands/       # Perintah generate tagihan & impor CSV
├── Http/Controllers/       # AuthController, Admin/, Pelanggan/
├── Http/Middleware/        # RoleMiddleware
├── Models/                 # User, Pelanggan, Paket, Tagihan, Pembayaran, Pengingat
├── Services/               # TagihanGeneratorService
└── Support/                # PhoneHelper (normalisasi nomor HP/WhatsApp)
database/
├── migrations/             # Skema tabel
└── seeders/                # Data awal (user, paket, pelanggan contoh)
resources/views/            # Tampilan Blade (admin, pelanggan, auth, komponen)
routes/
├── web.php                 # Routing web
└── console.php             # Penjadwalan tagihan bulanan
_Notes/                     # Catatan proyek, skema SQL, dan contoh CSV
```

## Ruang Lingkup

**Termasuk:** administrasi pelanggan/paket/tarif, tagihan bulanan otomatis, pencatatan pembayaran, pengingat WhatsApp, halaman pelanggan, dashboard, dan laporan bulanan.

**Tidak termasuk:** monitoring perangkat jaringan, pembatasan bandwidth otomatis, dan pembayaran online melalui payment gateway.

## Tim Pengembang

| Nama | NPM | Peran |
|------|-----|-------|
| Agastya Sabira Anwar | 2413020091 | Project Manager |
| Adetya Yanuarico | 2413020072 | Front-End Developer |
| Muhammad Fauzi Taufiqurahman | 2413020083 | Back-End Developer |

## Catatan

- Dokumentasi bawaan Laravel disimpan di [`README_LARAVEL.md`](README_LARAVEL.md).
- Dokumen pendukung proyek (peran anggota, skema database, contoh data CSV) tersedia di folder `_Notes/`.
