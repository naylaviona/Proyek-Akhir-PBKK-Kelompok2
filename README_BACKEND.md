# Backend Reservasi Ruang Kampus (Laravel) - Paket Anggota 1

Berisi: migrasi + ERD, autentikasi/otorisasi 2 peran, CRUD ruang & reservasi, logika bisnis
(deteksi bentrok jadwal), error handling, seeder sintetis, dan 11 tes otomatis.
Dibuat untuk Laravel 11/12 + Laravel Breeze (Blade).

## 1. Pemasangan

```bash
composer create-project laravel/laravel reservasi-ruang
cd reservasi-ruang
composer require laravel/breeze --dev
php artisan breeze:install blade          # pilih PHPUnit saat ditanya

# SALIN isi paket ini ke root proyek SETELAH breeze:install (menimpa routes/web.php, dll.)
# lalu tambahkan isi .env.additions.example ke file .env

php artisan key:generate                  # jika belum
# atur DB_* di .env (MySQL) atau biarkan SQLite bawaan
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

Akun contoh (kata sandi = nilai `SEED_PASSWORD`, atau yang ditampilkan di terminal saat seeding):
`pengelola1@contoh.test`, `pengelola2@contoh.test`, `mahasiswa1@contoh.test`, `mahasiswa2@contoh.test`.

## 2. Hak akses

| Aksi | Mahasiswa | Pengelola | Penegakan di server |
|---|---|---|---|
| Registrasi/login | Ya (role otomatis `mahasiswa`) | Dibuat lewat seeder | `role` tidak ada di `$fillable` |
| Lihat daftar reservasi | Hanya miliknya | Semua | query difilter di `ReservationController@index` |
| Lihat detail | Hanya miliknya | Semua | `ReservationPolicy@view` |
| Ajukan reservasi | Ya | Ya | `ReservationRequest` + `ReservationService@create` |
| Ubah reservasi | Miliknya, status pending | Tidak | `ReservationPolicy@update` |
| Batalkan (DELETE) | Miliknya, belum lewat | Semua yang aktif | `ReservationPolicy@cancel` |
| Setujui / tolak | Tidak | Ya (status pending) | middleware `role:pengelola` + `ReservationPolicy@process` |
| CRUD ruang | Tidak | Ya | middleware `role:pengelola` + `RoomRequest@authorize` |

## 3. Aturan bisnis dan penanganan kesalahan

- Validasi: ruang aktif, tanggal tidak di masa lalu, jam selesai > jam mulai, jam operasional 07:00-20:00,
  durasi maks. 4 jam, jumlah peserta <= kapasitas, jam mulai belum lewat jika tanggal hari ini.
- **Kontribusi orisinal (kandidat)**: deteksi bentrok otomatis. Rentang waktu bentrok jika
  `mulai_baru < selesai_lama AND selesai_baru > mulai_lama` terhadap reservasi `approved` pada ruang & tanggal sama.
  Dicek saat pengajuan, saat ubah, dan saat persetujuan (dalam transaksi dengan `lockForUpdate`).
- Jadwal menempel (selesai 11:00, mulai 11:00) tidak dianggap bentrok.
- Kode status: 403 (tanpa izin), 404 (tidak ada), 409 (bentrok / sudah diproses), 422 (input tidak valid).
  `ReservationException` dirender otomatis menjadi pesan di form (atau JSON bila klien meminta JSON).
- Ruang yang punya riwayat reservasi tidak bisa dihapus (nonaktifkan saja).

## 4. Kontrak tampilan untuk Anggota 2 (Frontend)

View minimal sudah disediakan agar aplikasi bisa dicoba; tinggal diperindah. Nama view dan variabelnya:

| View | Variabel |
|---|---|
| `rooms.index` / `create` / `edit` | `$rooms` (paginator) / - / `$room` |
| `reservations.index` | `$reservations` (paginator, relasi `room` & `user` sudah dimuat) |
| `reservations.create` / `edit` | `$rooms` (ruang aktif) / + `$reservation` |
| `reservations.show` | `$reservation` (relasi `room`, `user`, `approver`) |

Pesan: `session('success')` dan `$errors` (kunci khusus: `reservasi`, `ruang`). Helper model:
`$reservation->rentangWaktu()`, `$reservation->statusLabel()`. Pakai `@can('update'|'cancel'|'process', $reservation)`
untuk menampilkan tombol. Tambahkan menu navigasi ke `reservations.index` dan `rooms.index` (khusus pengelola).

## 5. Untuk Anggota 3 (QA)

`tests/Feature/ReservationTest.php` berisi 11 skenario (normal, input tidak valid, akses tanpa izin, kasus batas)
sebagai titik awal. Tambahkan skenario lain dan catat hasilnya untuk laporan.

## 6. Keamanan repository

`.env` jangan di-commit (sudah ada di `.gitignore` bawaan Laravel). Kata sandi akun contoh tidak ditulis di kode.
