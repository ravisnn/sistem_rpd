<p align="center">
  <h1 align="center">Sistem RPD</h1>
  <p align="center">
    Sistem perencanaan, realisasi, dan monitoring RPD - Pusdiklat APU-PPT PPATK
  </p>
  <p align="center">
    <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel 12"></a>
    <a href="https://www.php.net/releases/"><img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.2+"></a>
    <a href="https://github.com/ravisnn/sistem_rpd/blob/main/LICENSE"><img src="https://img.shields.io/badge/License-MIT-green" alt="License MIT"></a>
  </p>
</p>

## Tentang

Sistem RPD adalah aplikasi web internal untuk mengelola siklus RPD: dari **rencana kegiatan**, **realisasi**, **kertas kerja**, hingga **monitoring dan pelaporan**. Data direkam satu kali dan digunakan konsisten di seluruh modul, sehingga proses penyusunan laporan menjadi lebih cepat dan terdokumentasi.

## Fitur

| Modul | Keterangan |
| --- | --- |
| **Authentication** | Login terbatas, manajemen sesi dengan auto-logout, proteksi CSRF, dan log aktivitas pengguna |
| **Dashboard** | Ringkasan capaian untuk admin dan tampilan terbatas untuk user biasa |
| **Rencana Kegiatan** | CRUD rencana kegiatan per tahun, validasi duplikasi via endpoint JSON |
| **Realisasi** | Pencatatan realisasi atas rencana kegiatan yang sudah terdata |
| **Kertas Kerja** | Rekap kertas kerja sebagai dasar pengisian dan verifikasi data |
| **Monitoring RPD** | Pemantauan progres perencanaan vs realisasi secara menyeluruh |
| **Laporan** | Penyusunan laporan termasuk ekspor **PDF** (Dompdf) |

## Kebutuhan Sistem

- PHP **8.2, 8.3, atau 8.4** (sesuai `composer.json`: `^8.2`; PHP 8.5 bisa butuh `composer update` karena `composer.lock` saat ini)
- [Composer](https://getcomposer.org)
- Node.js & npm (untuk aset frontend via Vite)
- Database: SQLite (default) atau MySQL/PostgreSQL

## Instalasi

Ikuti langkah ini **secara berurutan dari atas ke bawah**. Jangan lompat langkah, karena langkah setelahnya bergantung pada langkah sebelumnya.

### Langkah 1. Pastikan aplikasi pendukung sudah terpasang

Aplikasi yang dibutuhkan:

- PHP **8.2, 8.3, atau 8.4** (disarankan; hindari PHP 8.5 jika masih memakai `composer.lock` bawaan proyek)
- Composer
- Node.js dan npm
- Git (jika clone dari GitHub)

Cek di terminal/PowerShell:

```powershell
php -v
composer -V
node -v
npm -v
git --version
```

Jika ada perintah yang tidak dikenali, pasang aplikasi tersebut dulu sebelum lanjut.

### Langkah 2. Download project dan masuk ke folder project

Jika clone dari GitHub:

```powershell
git clone https://github.com/ravisnn/sistem_rpd.git
cd sistem_rpd
```

Jika download ZIP, extract dulu, lalu buka terminal di folder project (folder yang berisi file `artisan` dan `composer.json`).

Contoh:

```powershell
cd C:\Users\lenovo\Downloads\sistem_rpd-main\sistem_rpd-main
```

### Langkah 3. Install dependency PHP

Jalankan:

```powershell
composer install
```

Tunggu sampai selesai tanpa error.

#### Jika `composer install` gagal karena versi PHP tidak cocok

Contoh error:

```text
Your lock file does not contain a compatible set of packages. Please run composer update.

  Problem 1
    - nette/schema is locked to version v1.3.2 and an update of this package was not requested.
    - nette/schema v1.3.2 requires php 8.1 - 8.4 -> your php version (8.5.12) does not satisfy that requirement.
```

Artinya: PHP yang aktif tidak cocok dengan paket di `composer.lock`. Pada contoh di atas, PHP aktif adalah 8.5.12, tetapi ada paket yang hanya mendukung sampai PHP 8.4.

Lakukan langkah berikut:

1. Cek versi PHP aktif:
   ```powershell
   php -v
   ```
2. Cek lokasi PHP yang dipakai terminal:
   ```powershell
   where.exe php
   ```
3. Pilih salah satu solusi:
   - **Opsi A (disarankan): ganti ke PHP 8.2, 8.3, atau 8.4.**
     - Laragon: pilih PHP 8.2/8.3/8.4 dari menu Laragon, lalu buka terminal baru.
     - XAMPP: pastikan `PATH` menunjuk ke folder PHP XAMPP yang versinya 8.2–8.4.
     - Windows manual: ubah `PATH` ke folder PHP 8.2–8.4, lalu buka terminal baru.
     - Setelah itu cek lagi `php -v`, lalu jalankan ulang:
       ```powershell
       composer install
       ```
   - **Opsi B: tetap pakai PHP 8.5, lalu perbarui dependency.**
     ```powershell
     composer update
     ```
     Perintah ini memperbarui `composer.lock` agar cocok dengan PHP yang aktif. Jika bekerja dalam tim, commit perubahan `composer.lock`.
4. Jangan gunakan `composer install --ignore-platform-req=php` sebagai solusi utama. Paket bisa terpasang, tetapi berisiko error saat aplikasi dijalankan.

### Langkah 4. Buat file `.env` dan application key

File `.env` wajib ada sebelum menjalankan aplikasi.

**Windows (PowerShell):**

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

**Mac/Linux/Git Bash:**

```bash
cp .env.example .env
php artisan key:generate
```

Jika langkah ini belum dilakukan, perintah seperti `php artisan test` atau menjalankan aplikasi bisa gagal dengan error:

```text
MissingAppKeyException
No application encryption key has been specified.
```

### Langkah 5. Siapkan database

Secara default proyek ini memakai SQLite.

**Windows (PowerShell):**

```powershell
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File -Path database/database.sqlite | Out-Null }
php artisan migrate --seed
```

**Mac/Linux/Git Bash:**

```bash
touch database/database.sqlite
php artisan migrate --seed
```

Jika ingin memakai MySQL/PostgreSQL, ubah pengaturan `DB_*` di file `.env` terlebih dahulu, lalu jalankan `php artisan migrate --seed`.

### Langkah 6. Install dependency frontend

Jalankan:

```powershell
npm install
npm run build
```

Langkah ini wajib sebelum menjalankan `composer dev` atau `npm run dev`. Jika belum dijalankan, bisa muncul error seperti:

```text
'vite' is not recognized as an internal or external command
```

### Langkah 7. Jalankan aplikasi

Pilih salah satu cara:

**Cara A (paling sederhana):**

```powershell
php artisan serve
```

Lalu buka browser ke `http://127.0.0.1:8000`.

**Cara B (mode pengembangan, semua proses sekaligus):**

```powershell
composer dev
```

Perintah ini menjalankan server Laravel, queue worker, dan Vite bersamaan. Pastikan Langkah 3 sampai Langkah 6 sudah selesai sebelum memakai cara ini.

### Cek cepat jika masih error

- `composer install` gagal karena PHP: kembali ke **Langkah 3**.
- `No application encryption key has been specified.`: kembali ke **Langkah 4**.
- `'vite' is not recognized ...`: jalankan **Langkah 6** (`npm install`).
- `php artisan migrate` gagal: pastikan file `.env` ada (Langkah 4) dan database sudah disiapkan (Langkah 5).
- Setelah mengubah `.env`, jika konfigurasi terasa tidak terbaca, jalankan:
  ```powershell
  php artisan config:clear
  ```

## Konfigurasi

Variasi penting di `.env`:

| Variabel | Keterangan |
| --- | --- |
| `DB_CONNECTION` | `sqlite` (default), `mysql`, atau `pgsql` |
| `SESSION_DRIVER` | `database` — sesi disimpan di tabel `sessions` |
| `SESSION_LIFETIME` | Masa aktif sesi dalam menit (default `120`) |

## Akun Demo

Setelah `php artisan migrate --seed` berhasil, Anda bisa login dengan akun berikut:

| Role | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `admin123` |
| User | `user` | `user123` |

Catatan:
- Akun ini dibuat oleh `database/seeders/DatabaseSeeder.php` untuk kebutuhan pengembangan/demo lokal.
- Ganti password akun ini sebelum aplikasi dipakai di lingkungan nyata.

## Struktur Proyek

```
app/Http/Controllers/    # Controller per modul (rencana, realisasi, laporan, ...)
app/Http/Middleware/     # Autentikasi, cache, dan proteksi sesi
app/Models/              # Model Eloquent (Kegiatan, Realisasi, RencanaKegiatan, ...)
resources/views/         # Template Blade per modul
routes/web.php           # Seluruh route aplikasi
database/migrations/     # Skema database
```

## Teknologi

- **Backend:** Laravel 12, Eloquent ORM
- **Frontend:** Blade, Tailwind CSS, Vite, JavaScript modular per halaman
- **Pelaporan:** barryvdh/laravel-dompdf
- **Log aktivitas:** spatie/laravel-activitylog

## Kontribusi

Kontribusi dipersilakan. Buka *issue* terlebih dahulu untuk diskusi perubahan besar, lalu kirim *pull request*.

## Keamanan

Menemukan kerentanan keamanan? Jangan buka *issue* publik. Hubungi tim pengembang secara langsung.

## Lisensi

Proyek ini dilisensikan di bawah [MIT](LICENSE).
