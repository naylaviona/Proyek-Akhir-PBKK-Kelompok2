# Dokumen Analisis Sistem — Sistem Reservasi Ruang Kampus

Dokumen ini disusun sebagai bahan proposal dan laporan proyek akhir mata kuliah Pemrograman Berbasis Kerangka Kerja (PBKK). Seluruh spesifikasi di bawah mengacu langsung pada implementasi kode aplikasi.

---

## 1. Analisis Masalah

### 1.1 Kondisi Pemesanan Ruang Kampus Secara Manual
Pada proses peminjaman ruang kampus yang masih dilakukan secara manual (menggunakan formulir kertas, buku agenda, atau pesan singkat kepada pengelola), mahasiswa harus mendatangi atau menghubungi pengelola untuk menanyakan ketersediaan ruang, mencatat jadwal peminjaman, lalu menunggu konfirmasi tanpa sistem terpusat.

### 1.2 Permasalahan yang Muncul
1. **Risiko jadwal bentrok:** Pengelola sulit memeriksa seluruh jadwal aktif secara cepat, sehingga dua kegiatan berpotensi disetujui pada ruang, tanggal, dan rentang waktu yang saling beririsan.
2. **Tidak ada jejak persetujuan (audit trail):** Tidak tercatat secara sistematis siapa yang memproses pengajuan, kapan diproses, serta alasan penolakan atau catatan pengelola.
3. **Sulit melacak status pengajuan:** Mahasiswa tidak dapat memantau secara langsung apakah pengajuannya masih menunggu persetujuan (`pending`), disetujui (`approved`), ditolak (`rejected`), atau dibatalkan (`cancelled`).
4. **Validasi aturan peminjaman rawan terlewat:** Pemeriksaan jam operasional, batas durasi maksimal, kapasitas ruang, dan status aktif ruang harus dicek manual satu per satu.

### 1.3 Solusi yang Ditawarkan Sistem
**Sistem Reservasi Ruang Kampus** berbasis web (Laravel + Blade + Tailwind CSS) menyediakan pengelolaan pengajuan dan persetujuan ruang secara terpusat dengan:
- **Deteksi bentrok otomatis** terhadap reservasi berstatus `approved` pada ruang dan tanggal yang sama (termasuk penguncian baris pada transaksi database saat persetujuan).
- **Rekomendasi slot kosong terdekat & ruang alternatif (*best-fit capacity*)** saat jadwal bentrok (baik secara *real-time* sebelum submit maupun saat validasi server `409`) dengan tombol 1-klik terapkan di formulir pengajuan.
- **Penegakan aturan bisnis di server** (jam operasional `07:00-20:00`, durasi maksimal 4 jam, peserta tidak melebihi kapasitas, tanggal tidak di masa lalu, dan jam mulai belum lewat untuk hari ini).
- **Jejak persetujuan lengkap** (`approved_by`, `approved_at`, `catatan_pengelola`) serta pembatalan non-destruktif (`cancelled`) agar riwayat tetap tersimpan.
- **Dasbor dan filter status** agar mahasiswa dan pengelola dapat memantau status pengajuan secara langsung.

---

## 2. Spesifikasi Kebutuhan

### 2.1 Kebutuhan Fungsional

| Kode | Kebutuhan Fungsional | Peran | Implementasi di Kode |
|---|---|---|---|
| FR-01 | Registrasi akun baru mahasiswa (peran otomatis `mahasiswa`) dan login/logout pengguna | Mahasiswa, Pengelola (login) | Laravel Breeze (`routes/auth.php`), `User::$fillable` mengecualikan `role` |
| FR-02 | Melihat ringkasan jumlah reservasi per status dan 5 reservasi terbaru di dasbor sesuai peran | Mahasiswa, Pengelola | `routes/web.php` (`/dashboard`), `resources/views/dashboard.blade.php` |
| FR-03 | Melihat daftar reservasi dengan filter status (`pending`, `approved`, `rejected`, `cancelled`) dan paginasi | Mahasiswa (miliknya), Pengelola (semua) | `ReservationController@index`, `reservations/index.blade.php` |
| FR-04 | Melihat detail reservasi beserta informasi ruang, pemohon, status, catatan pengelola, dan pemroses | Mahasiswa (miliknya), Pengelola (semua) | `ReservationController@show`, `ReservationPolicy@view` |
| FR-05 | Mengajukan reservasi ruang aktif dengan validasi jam operasional (`07:00-20:00`), durasi maks 4 jam, kapasitas, tanggal/jam tidak lampau, dan deteksi bentrok | Mahasiswa, Pengelola | `ReservationRequest`, `ReservationService@create`, `reservations/_form.blade.php` |
| FR-06 | Melihat jadwal ruang yang sudah disetujui dan rekomendasi otomatis slot/ruang alternatif saat jadwal bentrok | Mahasiswa, Pengelola | `ReservationController::approvedSchedules()`, `ReservationController@recommendations`, `ScheduleRecommendationService`, `reservations/_form.blade.php` |
| FR-07 | Mengubah pengajuan reservasi yang masih berstatus `pending` | Pemilik (`mahasiswa` / pemohon) | `ReservationController@edit/update`, `ReservationPolicy@update`, `ReservationService@update` |
| FR-08 | Membatalkan reservasi aktif (`pending`/`approved`) yang tanggalnya belum lewat (status berubah menjadi `cancelled`) | Pemilik, Pengelola | `ReservationController@destroy`, `ReservationPolicy@cancel`, `ReservationService@cancel` |
| FR-09 | Menyetujui pengajuan reservasi `pending` (dengan catatan opsional) disertai pengecekan bentrok ulang dalam transaksi `lockForUpdate` | Pengelola | `ReservationApprovalController@approve`, `ReservationService@approve` |
| FR-10 | Menolak pengajuan reservasi `pending` dengan alasan penolakan wajib (minimal 5 karakter) | Pengelola | `ReservationApprovalController@reject`, `ReservationService@reject` |
| FR-11 | Mengelola data ruang kampus (tambah, lihat daftar, ubah, aktif/nonaktif, dan hapus ruang tanpa riwayat reservasi) | Pengelola | `RoomController`, `RoomRequest`, middleware `role:pengelola` |

### 2.2 Kebutuhan Non-Fungsional

| Kategori | Spesifikasi | Penerapan di Sistem |
|---|---|---|
| **Keamanan & Otorisasi** | Pemisahan hak akses berbasis peran (`mahasiswa` dan `pengelola`), pencegahan eskalasi hak akses, proteksi CSRF, dan pembatasan akses kepemilikan data | Middleware `EnsureRole` (`role:pengelola`), `ReservationPolicy`, `role` tidak berada di `User::$fillable`, `status` & `approved_by` tidak berada di `Reservation::$fillable` |
| **Validasi & Integritas Data** | Validasi input dilakukan di server sebagai sumber kebenaran, dilengkapi atribut HTML5 di sisi klien; integritas relasi dijaga di level database dan transaksi | `ReservationRequest`, `RoomRequest`, `ReservationService` (`DB::transaction` + `lockForUpdate`), foreign key `RESTRICT` pada `rooms -> reservations` |
| **Kegunaan (Usability)** | Seluruh antarmuka menggunakan Bahasa Indonesia, menampilkan badge status berwarna, pesan error per kolom dengan retensi input `old()`, serta responsif di layar desktop maupun ponsel | `resources/views/components/status-badge.blade.php`, `partials/alerts.blade.php`, `x-input-error`, tata letak kartu (HP) & tabel (desktop) Tailwind CSS |
| **Kinerja** | Menghindari query N+1 pada daftar reservasi dan membatasi jumlah item per halaman | Eager loading (`with(['room', 'user'])` dan `load(['room', 'user', 'approver'])`), `withCount('reservations')`, dan `paginate(10)` |

---

## 3. Aktor dan Hak Akses

Sumber: [docs/BACKEND.md](BACKEND.md)

| Aksi | Mahasiswa | Pengelola | Penegakan di Server |
|---|---|---|---|
| Registrasi/login | Ya (role otomatis `mahasiswa`) | Dibuat lewat seeder | `role` tidak ada di `$fillable` |
| Lihat daftar reservasi | Hanya miliknya | Semua | Query difilter di `ReservationController@index` |
| Lihat detail | Hanya miliknya | Semua | `ReservationPolicy@view` |
| Ajukan reservasi | Ya | Ya | `ReservationRequest` + `ReservationService@create` |
| Ubah reservasi | Miliknya, status `pending` | Tidak | `ReservationPolicy@update` |
| Batalkan (`DELETE`) | Miliknya, belum lewat | Semua yang aktif | `ReservationPolicy@cancel` |
| Setujui / tolak | Tidak | Ya (status `pending`) | Middleware `role:pengelola` + `ReservationPolicy@process` |
| CRUD ruang | Tidak | Ya | Middleware `role:pengelola` + `RoomRequest@authorize` |

---

## 4. Diagram Alur Pengguna (User Flow)

### 4.1 Alur Mahasiswa

```mermaid
flowchart TD
    A["Mulai: Halaman Utama"] --> B{"Sudah punya akun?"}
    B -- "Belum" --> C["Registrasi Akun (Role Mahasiswa)"]
    B -- "Sudah" --> D["Login"]
    C --> E["Dasbor / Daftar Reservasi"]
    D --> E
    E --> F["Ajukan Reservasi Baru"]
    F --> G["Pilih Ruang, Tanggal, Jam, Peserta, Keperluan"]
    G --> H{"Validasi Server & Cek Bentrok"}
    H -- "Gagal / Bentrok" --> I["Tampilkan Pesan Error di Form"]
    I --> G
    H -- "Lolos" --> J["Status: Menunggu Persetujuan (pending)"]
    J --> K["Lihat Detail & Status Reservasi"]
    K --> L{"Masih pending & ingin ubah?"}
    L -- "Ya" --> M["Ubah Reservasi"]
    M --> H
    L -- "Tidak" --> N{"Ingin membatalkan & belum lewat?"}
    N -- "Ya" --> O["Batalkan Reservasi (status: cancelled)"]
    N -- "Tidak" --> P["Pantau Hasil: Disetujui / Ditolak + Catatan"]
```

### 4.2 Alur Pengelola

```mermaid
flowchart TD
    A["Login Akun Pengelola"] --> B["Dasbor Ringkasan Semua Reservasi"]
    B --> C{"Pilih Menu"}
    C -- "Kelola Ruang" --> D["Daftar Ruang"]
    D --> E["Tambah / Ubah / Nonaktifkan Ruang"]
    E --> F{"Hapus Ruang?"}
    F -- "Ada riwayat reservasi" --> G["Ditolak: Nonaktifkan Ruang Saja"]
    F -- "Belum ada riwayat" --> H["Ruang Berhasil Dihapus"]
    C -- "Tinjau Reservasi" --> I["Daftar Semua Reservasi (Filter Status)"]
    I --> J["Buka Detail Pengajuan (status: pending)"]
    J --> K{"Keputusan Pengelola"}
    K -- "Tolak" --> L["Isi Alasan Penolakan (min. 5 karakter)"]
    L --> M["Status: Ditolak (rejected)"]
    K -- "Setujui" --> N["Transaksi DB + Lock Ruang & Cek Bentrok Ulang"]
    N -- "Bentrok dengan Approved Lain" --> O["Gagal (409): Tampilkan Pesan Bentrok"]
    N -- "Tidak Bentrok" --> P["Status: Disetujui (approved) + Catat Pemroses"]
```

---

## 5. Desain Basis Data

Struktur tabel, tipe kolom, kunci utama/asing, serta aturan integritas referensial (`RESTRICT`, `CASCADE`, dan `SET NULL`) dijelaskan lengkap pada dokumen [Entity Relationship Diagram (ERD)](ERD.md).
