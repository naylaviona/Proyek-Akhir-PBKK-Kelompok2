# Dokumentasi Backend — Sistem Reservasi Ruang Kampus

Berisi: migrasi + ERD, autentikasi/otorisasi 2 peran, CRUD ruang & reservasi, logika bisnis
(deteksi bentrok jadwal), error handling, seeder sintetis, dan tes otomatis.
Dibuat untuk Laravel 11/12 + Laravel Breeze (Blade).

## 1. Penyiapan Database & Seeder

Setelah konfigurasi `.env` selesai (lihat `README.md`), jalankan migrasi, seeder, dan tes:

```bash
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

Akun contoh (kata sandi = nilai `SEED_PASSWORD` di `.env`, atau yang ditampilkan di terminal saat seeding):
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
- **Kontribusi orisinal**:
  1. Deteksi bentrok otomatis (`ReservationService`): rentang waktu bentrok jika `mulai_baru < selesai_lama AND selesai_baru > mulai_lama` terhadap reservasi `approved` pada ruang & tanggal sama. Dicek saat pengajuan, saat ubah, dan saat persetujuan (dalam transaksi dengan `lockForUpdate`).
  2. Rekomendasi slot kosong terdekat & ruang alternatif otomatis (`ScheduleRecommendationService`): menghitung maksimal 3 celah waktu kosong terdekat berdurasi sama di ruang terpilih dan maksimal 3 ruang aktif pengganti dengan kapasitas *best-fit* yang bebas bentrok pada jam yang sama. Tersedia secara langsung (*real-time*) melalui endpoint `GET /reservations/recommendations` maupun saat error bentrok `409`.
- Jadwal menempel (selesai 11:00, mulai 11:00) tidak dianggap bentrok.
- Kode status: 403 (tanpa izin), 404 (tidak ada), 409 (bentrok / sudah diproses), 422 (input tidak valid).
  `ReservationException` dirender otomatis menjadi pesan di form (atau JSON bila klien meminta JSON).
- Ruang yang punya riwayat reservasi tidak bisa dihapus (nonaktifkan saja).

## 4. Kontrak tampilan

Nama view dan variabelnya:

| View | Variabel |
|---|---|
| `rooms.index` / `create` / `edit` | `$rooms` (paginator) / - / `$room` |
| `reservations.index` | `$reservations` (paginator, relasi `room` & `user` sudah dimuat) |
| `reservations.create` / `edit` | `$rooms` (ruang aktif) / + `$reservation` |
| `reservations.show` | `$reservation` (relasi `room`, `user`, `approver`) |

Pesan: `session('success')` dan `$errors` (kunci khusus: `reservasi`, `ruang`). Helper model:
`$reservation->rentangWaktu()`, `$reservation->statusLabel()`. Pakai `@can('update'|'cancel'|'process', $reservation)`
untuk menampilkan tombol. Tambahkan menu navigasi ke `reservations.index` dan `rooms.index` (khusus pengelola).

## 5. Pengujian

Rangkaian pengujian otomatis mencakup `ReservationTest.php` (11 skenario inti), `FrontendIntegrationTest.php` (6 skenario integrasi tampilan), `QualityAssuranceTest.php` (11 skenario kasus batas, lokalisasi, & keamanan), `ScheduleRecommendationTest.php` (10 skenario fitur rekomendasi & multi-bentrok), serta pengujian autentikasi dan profil bawaan Breeze (total 63 skenario lulus). Rincian lengkap tersedia di `docs/PENGUJIAN.md`.

## 6. Keamanan repository

`.env` jangan di-commit (sudah ada di `.gitignore`). Kata sandi akun contoh tidak ditulis di kode.
