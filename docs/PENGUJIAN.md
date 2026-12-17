# Dokumentasi Pengujian Sistem — Sistem Reservasi Ruang Kampus

Dokumen ini merangkum seluruh skenario dan hasil pengujian teknis otomatis menggunakan **PHPUnit** (Laravel Testing Framework) pada basis data SQLite in-memory (`RefreshDatabase`), dijalankan setelah seluruh fitur utama, kontribusi orisinal, dan revisi UI/UX selesai diimplementasikan.

---

## 1. Ringkasan Hasil Eksekusi Terakhir

Perintah eksekusi:
```bash
php artisan test
```

Hasil nyata eksekusi:
- **Total Pengujian**: `63 passed (236 assertions)` — `0 failed`, `0 skipped`
- **Durasi**: `2.76s`
- **Rincian Suite**:
  - `Tests\Feature\ReservationTest`: 11 skenario lulus (alur inti reservasi & otorisasi awal)
  - `Tests\Feature\FrontendIntegrationTest`: 6 skenario lulus (integrasi Blade, navigasi peran, retensi input)
  - `Tests\Feature\QualityAssuranceTest`: 11 skenario lulus (kasus batas, validasi input, keamanan mass-assignment, paginasi Bahasa Indonesia, CRUD ruang & penolakan)
  - `Tests\Feature\ScheduleRecommendationTest`: 10 skenario lulus (kontribusi orisinal rekomendasi slot kosong terdekat, ruang alternatif, & multi-bentrok)
  - `Tests\Feature\Auth\*`, `ProfileTest`, `ExampleTest`, `Unit\ExampleTest`: 25 skenario lulus (autentikasi & profil bawaan Laravel Breeze)

---

## 2. Daftar Skenario Pengujian Aplikasi (38 Method Uji Inti + QA + Rekomendasi)

Seluruh pengujian dikelompokkan ke dalam empat kategori wajib: **Normal**, **Input Tidak Valid**, **Akses Tanpa Izin**, dan **Kasus Batas**.

### A. Skenario Kondisi Normal

| No | Skenario Pengujian | File & Method Uji | Hasil |
|---|---|---|---|
| 1 | Mahasiswa mengajukan reservasi valid dan tersimpan berstatus `pending` | `ReservationTest::test_mahasiswa_dapat_mengajukan_reservasi_valid` | Lulus |
| 2 | Pengelola menyetujui pengajuan `pending` hingga status menjadi `approved` | `ReservationTest::test_pengelola_dapat_menyetujui_dan_mahasiswa_tidak` | Lulus |
| 3 | Pemilik membatalkan reservasi aktif hingga status menjadi `cancelled` | `ReservationTest::test_pemilik_dapat_membatalkan_reservasi` | Lulus |
| 4 | Mahasiswa mengubah data reservasi miliknya yang masih berstatus `pending` | `QualityAssuranceTest::test_mahasiswa_dapat_mengubah_reservasi_pending_miliknya` | Lulus |
| 5 | Pengelola menolak reservasi dengan alasan valid (>= 5 karakter) | `QualityAssuranceTest::test_pengelola_dapat_menolak_reservasi_dengan_alasan_valid` | Lulus |
| 6 | Pengelola menambah, mengubah, dan menghapus ruang yang belum memiliki riwayat | `QualityAssuranceTest::test_pengelola_dapat_menambah_mengubah_dan_menghapus_ruang_tanpa_riwayat` | Lulus |
| 7 | Filter status pada halaman daftar reservasi menyaring data dengan tepat | `QualityAssuranceTest::test_filter_status_pada_daftar_reservasi_bekerja_sesuai_parameter` | Lulus |
| 8 | Halaman utama menampilkan judul aplikasi serta tautan masuk dan daftar | `FrontendIntegrationTest::test_landing_page_menampilkan_judul_dan_tautan_masuk_daftar` | Lulus |
| 9 | Dasbor dan navigasi mahasiswa hanya menampilkan reservasi miliknya tanpa menu ruang | `FrontendIntegrationTest::test_dashboard_dan_navigasi_mahasiswa_hanya_menampilkan_miliknya_tanpa_menu_ruang` | Lulus |
| 10 | Dasbor dan navigasi pengelola menampilkan seluruh reservasi dan menu ruang | `FrontendIntegrationTest::test_dashboard_dan_navigasi_pengelola_menampilkan_semua_reservasi_dan_menu_ruang` | Lulus |
| 11 | Halaman daftar reservasi menampilkan label filter Bahasa Indonesia | `FrontendIntegrationTest::test_halaman_daftar_reservasi_menampilkan_label_filter_indonesia` | Lulus |
| 12 | Halaman detail menampilkan tombol aksi sesuai peran dan Policy | `FrontendIntegrationTest::test_halaman_detail_menampilkan_tombol_sesuai_peran_dan_policy` | Lulus |
| 13 | Endpoint cek rekomendasi mengembalikan `has_conflict: false` bila jadwal tersedia | `ScheduleRecommendationTest::test_endpoint_rekomendasi_mengembalikan_tersedia_bila_tidak_bentrok` | Lulus |
| 14 | Paginasi daftar reservasi menampilkan navigasi dalam Bahasa Indonesia | `QualityAssuranceTest::test_paginasi_daftar_reservasi_menggunakan_bahasa_indonesia` | Lulus |

### B. Skenario Input Tidak Valid

| No | Skenario Pengujian | File & Method Uji | Hasil |
|---|---|---|---|
| 15 | Jam selesai sebelum jam mulai dan peserta melebihi kapasitas ditolak (`422`) | `ReservationTest::test_input_tidak_valid_ditolak` | Lulus |
| 16 | Penolakan oleh pengelola tanpa alasan ditolak sistem | `ReservationTest::test_penolakan_wajib_disertai_alasan` | Lulus |
| 17 | Tanggal masa lalu, ruang nonaktif, dan keperluan < 5 karakter ditolak | `QualityAssuranceTest::test_tanggal_masa_lalu_ruang_nonaktif_dan_keperluan_pendek_ditolak` | Lulus |
| 18 | Jumlah peserta bernilai 0 ditolak validasi server | `QualityAssuranceTest::test_batas_kapasitas_tepat_sama_diterima_sedangkan_nol_ditolak` | Lulus |
| 19 | Error validasi form tetap mempertahankan input sebelumnya (`old()`) | `FrontendIntegrationTest::test_error_validasi_form_reservasi_mempertahankan_input_dan_tampil_di_form` | Lulus |

### C. Skenario Akses Tanpa Izin & Keamanan

| No | Skenario Pengujian | File & Method Uji | Hasil |
|---|---|---|---|
| 20 | Tamu belum login diarahkan ke halaman login saat membuka daftar reservasi | `ReservationTest::test_tamu_diarahkan_ke_halaman_login` | Lulus |
| 21 | Mahasiswa mengakses daftar atau tambah data ruang ditolak (`403 Forbidden`) | `ReservationTest::test_mahasiswa_tidak_dapat_mengakses_manajemen_ruang` | Lulus |
| 22 | Mahasiswa membuka detail reservasi milik mahasiswa lain ditolak (`403 Forbidden`) | `ReservationTest::test_mahasiswa_tidak_dapat_melihat_reservasi_milik_orang_lain` | Lulus |
| 23 | Mahasiswa mencoba menyetujui reservasi ditolak (`403 Forbidden`) | `ReservationTest::test_pengelola_dapat_menyetujui_dan_mahasiswa_tidak` | Lulus |
| 24 | Endpoint JSON rekomendasi menolak permintaan tamu belum login (`401 Unauthorized`) | `ScheduleRecommendationTest::test_endpoint_rekomendasi_memerlukan_autentikasi` | Lulus |
| 25 | Mass assignment `role=pengelola` saat registrasi dan `status=approved` saat pengajuan diabaikan | `QualityAssuranceTest::test_pencegahan_mass_assignment_status_dan_role_saat_pengajuan_dan_registrasi` | Lulus |
| 26 | Mahasiswa tidak dapat mengubah reservasi `approved` atau membatalkan milik orang lain (`403`) | `QualityAssuranceTest::test_mahasiswa_tidak_dapat_mengubah_reservasi_yang_sudah_diproses_atau_membatalkan_milik_orang_lain` | Lulus |
| 27 | Pengelola tidak dapat memproses ulang reservasi yang sudah diproses (`403`) | `QualityAssuranceTest::test_pengelola_tidak_dapat_memproses_ulang_reservasi_yang_sudah_diproses` | Lulus |

### D. Skenario Kasus Batas & Fitur Rekomendasi Otomatis

| No | Skenario Pengujian | File & Method Uji | Hasil |
|---|---|---|---|
| 28 | Jadwal menempel (`09:00-11:00` dan `11:00-12:00`) diizinkan; beririsan ditolak | `ReservationTest::test_jadwal_menempel_diperbolehkan_tetapi_beririsan_ditolak` | Lulus |
| 29 | Reservasi `pending` yang bentrok dengan jadwal `approved` lain ditolak saat persetujuan | `ReservationTest::test_reservasi_bentrok_tidak_dapat_disetujui` | Lulus |
| 30 | Ruang yang sudah memiliki riwayat reservasi tidak dapat dihapus | `ReservationTest::test_ruang_dengan_riwayat_reservasi_tidak_dapat_dihapus` | Lulus |
| 31 | Batas jam operasional (`07:00-20:00`) dan durasi tepat 4 jam diterima; 1 menit lebih ditolak | `QualityAssuranceTest::test_batas_jam_operasional_dan_durasi_maksimal_4_jam_ditegakkan` | Lulus |
| 32 | Jumlah peserta tepat sama dengan kapasitas ruang diterima | `QualityAssuranceTest::test_batas_kapasitas_tepat_sama_diterima_sedangkan_nol_ditolak` | Lulus |
| 33 | Pengajuan bentrok menyertakan rekomendasi slot terdekat dan ruang alternatif di session | `ScheduleRecommendationTest::test_pengajuan_bentrok_menyertakan_rekomendasi_slot_terdekat_dan_ruang_alternatif` | Lulus |
| 34 | Algoritma *Best-Fit Capacity* mengurutkan ruang alternatif dari kapasitas terkecil yang mencukupi serta mengabaikan ruang nonaktif/terlalu kecil/bentrok | `ScheduleRecommendationTest::test_rekomendasi_ruang_alternatif_memprioritaskan_kapasitas_paling_sesuai_dan_mengabaikan_ruang_tidak_layak` | Lulus |
| 35 | Pencarian slot terdekat menemukan celah kosong sebelum dan sesudah jadwal bentrok | `ScheduleRecommendationTest::test_rekomendasi_slot_memilih_celah_terdekat_sebelum_dan_sesudah_jadwal_bentrok` | Lulus |
| 36 | Ruang yang terisi penuh seharian mengembalikan daftar slot kosong `[]` namun tetap menyarankan ruang alternatif | `ScheduleRecommendationTest::test_rekomendasi_slot_kosong_ketika_ruang_penuh_namun_tetap_sarankan_ruang_lain` | Lulus |
| 37 | Endpoint cek ketersediaan mengembalikan status bentrok, rentang konflik, dan daftar saran JSON | `ScheduleRecommendationTest::test_endpoint_rekomendasi_mengembalikan_status_bentrok_dan_saran_json` | Lulus |
| 38 | Pengajuan bentrok via permintaan JSON mengembalikan HTTP `409` beserta objek `recommendations` | `ScheduleRecommendationTest::test_pengajuan_bentrok_json_mengembalikan_409_dengan_rekomendasi` | Lulus |
| 39 | Persetujuan bentrok oleh pengelola menyertakan saran alternatif di session halaman detail | `ScheduleRecommendationTest::test_persetujuan_bentrok_oleh_pengelola_menyertakan_saran_alternatif_di_session` | Lulus |
| 40 | Pengajuan yang beririsan dengan dua jadwal sekaligus menampilkan seluruh rentang bentrok | `ScheduleRecommendationTest::test_pengajuan_beririsan_dua_jadwal_menampilkan_seluruh_rentang_bentrok` | Lulus |
