# SIM FTTH

Aplikasi internal untuk mengelola dan menelusuri data infrastruktur FTTH dan pelanggan. Proyek ini menggunakan Laravel 12, Blade, Livewire 3, Tailwind CSS, dan Vite. Fondasi database mencakup wilayah, OLT, PON, ODP, port, pelanggan, riwayat, audit, serta role/permission sesuai [PRD](prd.md).

## Persyaratan sistem

- PHP 8.2 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, dan `dom`
- Ekstensi `sqlite3` dan `pdo_sqlite` untuk menjalankan automated tests yang memakai database in-memory
- Composer
- Node.js 20 atau lebih baru dan npm
- MariaDB 11

SQLite tidak digunakan oleh aplikasi target; test suite mengaktifkan koneksi SQLite in-memory agar tidak menyentuh database MariaDB.

## Instalasi

Dari direktori proyek:

```sh
composer install
npm install
```

Salin `.env.example` menjadi `.env`, lalu sesuaikan konfigurasi untuk environment lokal. Contoh PowerShell:

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}
```

Buat database dan akun MariaDB untuk aplikasi, lalu isi nilai koneksi di `.env`:

```dotenv
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sim_ftth
DB_USERNAME=sim_ftth
DB_PASSWORD=isi_password_lokal
```

Jangan menyimpan `.env` atau kredensial produksi ke repository. Setelah `.env` siap:

```sh
php artisan key:generate
php artisan migrate
```

Perintah migrasi tersebut menjalankan migration framework, role/permission, akun aktif, dan skema domain FTTH. Pastikan koneksi `.env` mengarah ke database development yang benar sebelum menjalankannya. Jangan gunakan `migrate:fresh` atau `db:wipe`, dan jangan arahkan migration ke database produksi tanpa proses deployment dan backup yang disetujui.

Setelah migration berhasil, buat administrator pertama melalui prompt aman (kata sandi tidak ditampilkan dan tidak ditulis ke source code):

```sh
php artisan app:create-admin
```

Command tersebut menyiapkan role dan permission `admin`, `operator`, dan `teknisi`, lalu membuat akun admin pertama. Jika admin aktif sudah ada, command berhenti tanpa mengubah role atau permission yang telah disesuaikan.

## Menjalankan aplikasi

Jalankan server Laravel:

```sh
php artisan serve
```

Jalankan Vite dalam terminal lain saat pengembangan:

```sh
npm run dev
```

Buka URL yang ditampilkan oleh `php artisan serve`. Di production, gunakan HTTPS, set `APP_ENV=production`, `APP_DEBUG=false`, dan `SESSION_SECURE_COOKIE=true`.

## Autentikasi dan akses

- Halaman login: `/login`; halaman internal memerlukan akun aktif.
- Admin mengelola akun melalui menu **Manajemen pengguna**: pencarian, tambah, detail, edit role/status, dan reset kata sandi.
- Admin dapat membaca **Activity log**; daftar ini hanya-baca dan menyaring berdasarkan tindakan atau pengguna.
- Setiap pengguna dapat melihat dan mengubah profil serta kata sandinya sendiri melalui **Profil**.
- Role dasar: `admin`, `operator`, dan `teknisi`. Hak akses server-side menggunakan Laravel Gate dan Spatie Permission.
- Role awal operator tidak mendapat permission import/export. Antarmuka untuk mengubah permission role belum tersedia; perubahan permission belum dapat dilakukan dari UI pada tahap ini.
- Halaman pengaturan izin role, jaringan, import/export, dan CRUD domain FTTH belum termasuk dalam Tahap 1C.

Gunakan `SESSION_ENCRYPT=true`. Untuk production, pastikan cookie session hanya dikirim melalui HTTPS (`SESSION_SECURE_COOKIE=true`) dan gunakan `APP_DEBUG=false`.

## Testing

Pastikan ekstensi `pdo_sqlite` dan `sqlite3` aktif pada PHP CLI. Test menggunakan SQLite in-memory dan tidak mengubah database MariaDB.

Jalankan test suite:

```sh
php artisan test
```

## Build frontend

Buat aset produksi:

```sh
npm run build
```

Livewire 3 menyediakan Alpine.js untuk direktif interaktif pada Blade; Alpine tidak dimuat ulang secara terpisah agar tidak terjadi inisialisasi ganda.
