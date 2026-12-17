# Sistem Reservasi Ruang Kampus

Aplikasi web untuk mengelola pengajuan dan persetujuan peminjaman ruang kampus secara terpusat. Dibangun sebagai proyek akhir mata kuliah Pemrograman Berbasis Kerangka Kerja (PBKK).

Sistem ini mencegah bentrok jadwal secara otomatis terhadap reservasi yang telah disetujui (`approved`), menegakkan jam operasional kampus (`07:00-20:00`), batas durasi maksimal 4 jam, serta kapasitas ruangan.

## Fitur Utama

### Mahasiswa
- Registrasi dan login akun (peran otomatis `mahasiswa`).
- Melihat daftar dan detail reservasi milik sendiri.
- Mengajukan reservasi ruang dengan validasi jadwal, kapasitas, deteksi bentrok otomatis, dan **rekomendasi otomatis slot kosong terdekat serta ruang alternatif (*best-fit capacity*)** saat jadwal bentrok (dengan tombol 1-klik terapkan).
- Mengubah reservasi yang masih berstatus `pending`.
- Membatalkan reservasi aktif yang belum lewat waktunya.

### Pengelola
- Melihat seluruh daftar dan detail pengajuan reservasi dari semua mahasiswa.
- Menyetujui (`approve`) atau menolak (`reject`) pengajuan reservasi yang berstatus `pending` disertai catatan/alasan.
- Deteksi bentrok ulang saat persetujuan menggunakan transaksi database.
- Membatalkan reservasi aktif bila diperlukan.
- Mengelola data ruang kampus (CRUD ruang: nama, lokasi, kapasitas, fasilitas, status aktif).

## Teknologi

- **Backend**: Laravel 12 (PHP ^8.2)
- **Autentikasi**: Laravel Breeze (Blade)
- **Frontend**: Blade Templates, Tailwind CSS, Vite
- **Database**: SQLite (default) atau MySQL/MariaDB
- **Pengujian**: PHPUnit

## Struktur Folder Singkat

```text
├── app/
│   ├── Exceptions/         # ReservationException untuk error bisnis
│   ├── Http/
│   │   ├── Controllers/    # RoomController, ReservationController, ReservationApprovalController
│   │   ├── Middleware/     # EnsureRole (role:pengelola, dll.)
│   │   └── Requests/       # RoomRequest, ReservationRequest, RejectReservationRequest
│   ├── Models/             # User, Room, Reservation
│   ├── Policies/           # ReservationPolicy
│   └── Services/           # ReservationService & ScheduleRecommendationService
├── database/
│   ├── migrations/         # Skema tabel users, rooms, reservations
│   └── seeders/            # Seeder akun contoh & data ruang
├── docs/
│   ├── ANALISIS.md         # Analisis masalah, kebutuhan, aktor, dan alur pengguna
│   ├── ARSITEKTUR.md       # Diagram arsitektur berlapis (MVC + Service + Policy)
│   ├── BACKEND.md          # Kontrak backend, hak akses, dan aturan bisnis
│   ├── ERD.md              # Entity Relationship Diagram basis data
│   └── PENGUJIAN.md        # Skenario dan hasil pengujian otomatis PHPUnit
├── resources/views/        # Tampilan Blade (Breeze, rooms, reservations)
├── routes/web.php          # Definisi rute aplikasi
└── tests/Feature/          # Pengujian fitur otomatis
```

## Dokumentasi Terkait

- [Dokumentasi Analisis Sistem](docs/ANALISIS.md)
- [Diagram Arsitektur Sistem](docs/ARSITEKTUR.md)
- [Dokumentasi Backend & Kontrak Tampilan](docs/BACKEND.md)
- [Entity Relationship Diagram (ERD)](docs/ERD.md)
- [Dokumentasi Pengujian Otomatis (QA)](docs/PENGUJIAN.md)

## Langkah Instalasi

1. **Clone repository dan masuk ke direktori proyek:**
   ```bash
   git clone <url-repository>
   cd Proyek-Akhir-PBKK-Kelompok2-main
   ```

2. **Install dependensi PHP dan Node.js:**
   ```bash
   composer install
   npm install
   ```

3. **Salin file konfigurasi environment dan buat application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows PowerShell/CMD, Anda dapat menggunakan `copy .env.example .env`.)*

4. **Konfigurasi database:**
   Secara default proyek menggunakan SQLite (`DB_CONNECTION=sqlite`). Pastikan file `database/database.sqlite` tersedia (atau buat file kosong jika belum ada). Jika ingin menggunakan MySQL, sesuaikan variabel `DB_*` pada file `.env`.

5. **Jalankan migrasi dan seeder:**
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
   Akses aplikasi melalui `http://127.0.0.1:8000`.

## Akun Contoh (Seeder)

Seeder menyediakan akun contoh berikut:
- **Pengelola**: `pengelola1@contoh.test`, `pengelola2@contoh.test`
- **Mahasiswa**: `mahasiswa1@contoh.test`, `mahasiswa2@contoh.test`

Kata sandi untuk seluruh akun contoh diambil dari variabel `SEED_PASSWORD` di file `.env`. Jika `SEED_PASSWORD` dikosongkan, seeder akan membuat kata sandi acak secara otomatis dan menampilkannya di terminal saat perintah `php artisan migrate --seed` (atau `php artisan db:seed`) dijalankan.

## Menjalankan Tes

Jalankan seluruh rangkaian tes otomatis menggunakan PHPUnit:

```bash
php artisan test
```

## Catatan Keamanan

- **Jangan pernah meng-commit file `.env`** ke repository Git. File `.env` berisi konfigurasi lokal serta kunci aplikasi (`APP_KEY`) dan sudah diabaikan di `.gitignore`.
- Jangan menyimpan kata sandi atau kredensial sensitif secara langsung di dalam kode sumber maupun dokumentasi.
