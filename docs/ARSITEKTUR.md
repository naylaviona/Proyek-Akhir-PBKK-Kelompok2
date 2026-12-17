# Diagram Arsitektur Sistem — Sistem Reservasi Ruang Kampus

Aplikasi dibangun menggunakan pola **MVC Laravel** yang diperkuat dengan lapisan **Middleware**, **Form Request**, **Policy**, dan **Service Layer** agar kontrol akses dan logika bisnis terpusat serta mudah diuji otomatis.

```mermaid
flowchart TD
    U["Pengguna (Mahasiswa / Pengelola) via Browser"] --> V["Blade Views + Tailwind CSS + Alpine.js"]
    V -- "HTTP Request (Form / GET JSON)" --> R["Routes (routes/web.php & routes/auth.php)"]
    R --> MW["Middleware (auth & role:pengelola / EnsureRole)"]
    MW --> FR["Form Request (ReservationRequest & RoomRequest - Validasi 422)"]
    FR --> C["Controllers (ReservationController, ReservationApprovalController, RoomController)"]
    C --> P["Policy (ReservationPolicy - Otorisasi per data 403)"]
    C --> RS["ReservationService (Logika Bisnis, Deteksi Bentrok, DB::transaction + lockForUpdate)"]
    C --> SRS["ScheduleRecommendationService (Slot Kosong Terdekat & Ruang Best-Fit)"]
    RS --> SRS
    RS --> M["Eloquent Models (User, Room, Reservation)"]
    SRS --> M
    M --> DB[("Basis Data Relasional: SQLite / MySQL")]
```

## Ringkasan Tanggung Jawab Tiap Lapisan

1. **Routes & Middleware (`routes/web.php`, `EnsureRole`)**: Memastikan seluruh rute manajemen ruang dan persetujuan hanya dapat diakses pengguna terautentikasi dengan peran `pengelola`.
2. **Form Request (`ReservationRequest`, `RoomRequest`)**: Menegakkan validasi input dasar dan aturan operasional (`07:00–20:00`, durasi maks 4 jam, kapasitas ruang, tanggal tidak lampau) dengan respons `422` berbahasa Indonesia.
3. **Policy (`ReservationPolicy`)**: Menegakkan kepemilikan dan status data (`view`, `update` hanya milik sendiri saat `pending`, `cancel` aktif belum lewat, `process` hanya `pengelola` saat `pending`).
4. **Service Layer (`ReservationService`, `ScheduleRecommendationService`)**: Memusatkan logika deteksi bentrok multi-rentang, penguncian transaksi saat persetujuan (`lockForUpdate`), dan perhitungan rekomendasi slot kosong terdekat serta ruang alternatif *best-fit*.
5. **View (`resources/views/...`)**: Antarmuka responsif berbahasa Indonesia menggunakan Blade dan Alpine.js yang terhubung langsung ke endpoint `GET /reservations/recommendations`.
