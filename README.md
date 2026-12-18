# Sistem Reservasi Ruang Kampus

Aplikasi web untuk mengelola pengajuan dan persetujuan peminjaman ruang kampus secara terpusat. Dibangun sebagai Proyek Akhir mata kuliah **Pemrograman Berbasis Kerangka Kerja (PBKK)** — Program Studi Informatika, Fakultas Teknik, Universitas Bengkulu.

Sistem ini mengubah proses peminjaman ruang manual menjadi layanan digital berbasis **Laravel 12** dengan validasi aturan bisnis di server (jam operasional `07:00–20:00`, durasi maksimal 4 jam, kapasitas ruang), deteksi bentrok jadwal otomatis terhadap reservasi berstatus `approved`, penguncian transaksi (`lockForUpdate`) saat persetujuan, serta **rekomendasi otomatis slot kosong terdekat dan ruang alternatif (*best-fit capacity*)**.

## Anggota Kelompok 2

| Nama | NPM | Peran Utama |
|---|---|---|
| Nayla Viona Azahra | G1A024045 | Backend & Data (arsitektur, basis data, logika bisnis, kontrol akses) |
| Muhammad Abel Cakrawangsa | G1A024077 | Frontend & Integrasi (antarmuka Blade/Tailwind, integrasi validasi, analisis) |
| Gusti Revalion Putrada | G1A024081 | QA & Pengembangan (fitur rekomendasi alternatif, pengujian otomatis, uji efektivitas, dokumentasi) |

## Fitur Utama

### Mahasiswa
- Registrasi dan login akun (peran otomatis `mahasiswa`, kolom `role` dilindungi dari *mass assignment*).
- Melihat ringkasan dasbor, daftar reservasi dengan filter status (`pending`, `approved`, `rejected`, `cancelled`), dan detail reservasi milik sendiri.
- Mengajukan reservasi ruang aktif dengan validasi jam operasional (`07:00–20:00`), durasi maksimal 4 jam, kapasitas peserta, dan tanggal/jam tidak lampau.
- Melihat jadwal yang sudah disetujui pada ruang dan tanggal terpilih, serta menerima **rekomendasi otomatis hingga 3 slot kosong terdekat dan hingga 3 ruang alternatif (*best-fit capacity*)** saat terjadi bentrok (secara *real-time* maupun saat validasi server `409`) dengan tombol 1-klik terapkan.
- Mengubah pengajuan reservasi yang masih berstatus `pending`.
- Membatalkan reservasi aktif (`pending`/`approved`) yang tanggalnya belum lewat (status berubah menjadi `cancelled` agar riwayat tetap tersimpan).

### Pengelola
- Melihat ringkasan dasbor dan seluruh daftar/detail pengajuan reservasi dari semua mahasiswa.
- Menyetujui (`approve`) atau menolak (`reject`) pengajuan reservasi berstatus `pending` (alasan wajib diisi minimal 5 karakter saat menolak).
- Pemeriksaan bentrok ulang otomatis saat persetujuan di dalam transaksi database dengan penguncian baris (`DB::transaction` + `lockForUpdate`).
- Membatalkan reservasi aktif bila diperlukan.
- Mengelola data ruang kampus (CRUD ruang: nama, lokasi, kapasitas, fasilitas, status aktif; ruang yang sudah memiliki riwayat reservasi hanya dapat dinonaktifkan dan tidak dapat dihapus).

## Teknologi

- **Backend**: Laravel 12 (`^12.0`), PHP `^8.2`
- **Autentikasi**: Laravel Breeze (`^2.4`, Blade)
- **Frontend**: Blade Templates, Tailwind CSS, Alpine.js (`^3.4.2`), Vite (`^7.0.7`)
- **Database**: SQLite (default) atau MySQL/MariaDB
- **Pengujian**: PHPUnit (`^11.5`)

## Struktur Folder Singkat

```text
├── app/
│   ├── Exceptions/         # ReservationException & ReservationConflictException (HTTP 422 / 409)
│   ├── Http/
│   │   ├── Controllers/    # RoomController, ReservationController, ReservationApprovalController
│   │   ├── Middleware/     # RoleMiddleware (alias: role:pengelola)
│   │   └── Requests/       # RoomRequest, ReservationRequest
│   ├── Models/             # User, Room, Reservation
│   ├── Policies/           # ReservationPolicy
│   └── Services/           # ReservationService & ScheduleRecommendationService
├── database/
│   ├── migrations/         # Skema tabel users (+role), rooms, reservations
│   └── seeders/            # UserSeeder, RoomSeeder, ReservationSeeder (data sintetis)
├── docs/
│   ├── ANALISIS.md         # Analisis masalah, kebutuhan fungsional/non-fungsional, dan alur pengguna
│   ├── ARSITEKTUR.md       # Diagram arsitektur berlapis (MVC + Middleware + Form Request + Policy + Service)
│   ├── BACKEND.md          # Kontrak backend, hak akses, dan aturan bisnis
│   ├── ERD.md              # Entity Relationship Diagram basis data
│   └── PENGUJIAN.md        # Skenario dan hasil pengujian otomatis PHPUnit
├── lang/                   # Lokalisasi Bahasa Indonesia (validasi & paginasi)
├── resources/views/        # Tampilan Blade (Breeze, dashboard, rooms, reservations, errors)
├── routes/web.php          # Definisi rute aplikasi & endpoint rekomendasi JSON
└── tests/Feature/          # Pengujian otomatis (ReservationTest, FrontendIntegrationTest, QualityAssuranceTest, ScheduleRecommendationTest, Auth)
```

## Dokumentasi & Berkas Proyek Terkait

- [Analisis Sistem](docs/ANALISIS.md)
- [Diagram Arsitektur Sistem](docs/ARSITEKTUR.md)
- [Dokumentasi Backend & Kontrak Tampilan](docs/BACKEND.md)
- [Entity Relationship Diagram (ERD)](docs/ERD.md)
- [Dokumentasi Pengujian Otomatis (QA)](docs/PENGUJIAN.md)
- `Proposal_PBKK_Kelompok_2.docx` — Proposal 1 halaman
- `Laporan_Project_Akhir_PBKK_Kelompok_2.docx` — Laporan akhir kelompok
- `Logbook_dan_Refleksi_PBKK_Kelompok_2.docx` — Logbook kontribusi, refleksi individu, dan *peer assessment*
- `PPT_PBKK_Kelompok_2.pdf` — Salindia presentasi

## Langkah Instalasi (Lokal)

### Prasyarat
- PHP `>= 8.2` (dengan ekstensi `pdo_sqlite` / `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`)
- Composer
- Node.js & npm

### Tahapan Instalasi

1. **Clone repository dan masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/naylaviona/Proyek-Akhir-PBKK-Kelompok2.git
   cd Proyek-Akhir-PBKK-Kelompok2
   ```

2. **Install dependensi PHP dan Node.js:**
   ```bash
   composer install
   npm install
   ```

3. **Salin file konfigurasi environment dan buat application key:**
   - Linux / macOS / Git Bash:
     ```bash
     cp .env.example .env
     ```
   - Windows PowerShell / CMD:
     ```powershell
     copy .env.example .env
     ```
   Lalu jalankan:
   ```bash
   php artisan key:generate
   ```

4. **Siapkan basis data:**
   Secara default aplikasi menggunakan SQLite (`DB_CONNECTION=sqlite` pada `.env.example`). Buat file `database/database.sqlite` jika belum tersedia:
   - Linux / macOS / Git Bash:
     ```bash
     touch database/database.sqlite
     ```
   - Windows PowerShell:
     ```powershell
     New-Item -ItemType File -Path database/database.sqlite -Force
     ```
   *(Jika ingin menggunakan MySQL/MariaDB, sesuaikan variabel `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di file `.env`.)*

5. **Jalankan migrasi dan seeder data contoh:**
   *(Opsional)* Isi `SEED_PASSWORD=<kata_sandi_lokal>` di file `.env` sebelum seeding. Jika dibiarkan kosong, seeder akan membuat kata sandi acak dan menampilkannya di terminal.
   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan aset frontend dan server pengembangan:**
   Buka dua terminal terpisah:
   ```bash
   npm run dev
   ```
   ```bash
   php artisan serve
   ```
   Atau gunakan perintah build statis jika hanya ingin menjalankan satu terminal:
   ```bash
   npm run build
   php artisan serve
   ```
   Akses aplikasi di `http://127.0.0.1:8000`.

## Akun Contoh (Data Sintetis / Seeder)

Seeder membuat 2 akun pengelola, 8 akun mahasiswa sintetis, 6 ruang kampus (5 aktif, 1 nonaktif), dan 8 reservasi contoh:

- **Pengelola**: `pengelola1@contoh.test`, `pengelola2@contoh.test`
- **Mahasiswa utama**: `mahasiswa1@contoh.test`, `mahasiswa2@contoh.test` (+ 6 akun mahasiswa acak)

Kata sandi seluruh akun contoh diambil dari `SEED_PASSWORD` di `.env` (atau dibuat acak dan dicetak ke terminal saat `php artisan migrate --seed` dijalankan jika `SEED_PASSWORD` kosong).

## Menjalankan Pengujian Otomatis

Jalankan seluruh rangkaian pengujian PHPUnit (menggunakan SQLite *in-memory* sesuai `phpunit.xml`):

```bash
php artisan test
```

## Catatan Keamanan

- **Jangan pernah meng-commit file `.env`** atau file database `*.sqlite` ke repository Git (keduanya sudah diabaikan di `.gitignore`).
- Jangan menyimpan kata sandi atau kredensial sensitif secara langsung di dalam kode sumber maupun dokumentasi.
- Kolom sensitif seperti `User::$fillable` (`role`) dan `Reservation::$fillable` (`user_id`, `status`, `approved_by`, `approved_at`, `catatan_pengelola`) sengaja dibatasi untuk mencegah *mass assignment*.