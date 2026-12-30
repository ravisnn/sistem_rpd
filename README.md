<p align="center">
  <h1 align="center">Sistem RPD</h1>
  <p align="center">
    Sistem perencanaan, realisasi, dan monitoring RPD — Pusdiklat APU-PPT PPATK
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

- PHP **8.2** atau lebih baru
- [Composer](https://getcomposer.org)
- Node.js & npm (untuk aset frontend via Vite)
- Database: SQLite (default) atau MySQL/PostgreSQL

## Instalasi

```bash
# 1. Clone repository
git clone https://github.com/ravisnn/sistem_rpd.git
cd sistem_rpd

# 2. Dependency PHP
composer install

# 3. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 4. Database
touch database/database.sqlite   # atau sesuaikan DB_* di .env untuk MySQL
php artisan migrate --seed

# 5. Dependency & aset frontend
npm install
npm run build

# 6. Jalankan
php artisan serve
```

Aplikasi tersedia di `http://127.0.0.1:8000`.

### Mode pengembangan

```bash
composer dev
```

Menjalankan server Laravel, queue worker, dan Vite secara bersamaan.

## Konfigurasi

Variasi penting di `.env`:

| Variabel | Keterangan |
| --- | --- |
| `DB_CONNECTION` | `sqlite` (default), `mysql`, atau `pgsql` |
| `SESSION_DRIVER` | `database` — sesi disimpan di tabel `sessions` |
| `SESSION_LIFETIME` | Masa aktif sesi dalam menit (default `120`) |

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
