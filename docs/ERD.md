# ERD Sistem Reservasi Ruang Kampus

```mermaid
erDiagram
    USERS ||--o{ RESERVATIONS : "mengajukan (user_id)"
    ROOMS ||--o{ RESERVATIONS : "dipesan (room_id)"
    USERS |o--o{ RESERVATIONS : "memproses (approved_by)"

    USERS {
        bigint id PK
        string name
        string email UK
        string password "hash"
        string role "mahasiswa | pengelola"
    }
    ROOMS {
        bigint id PK
        string nama UK
        string lokasi
        smallint kapasitas
        text fasilitas
        boolean is_active
    }
    RESERVATIONS {
        bigint id PK
        bigint user_id FK
        bigint room_id FK
        date tanggal
        time jam_mulai
        time jam_selesai
        smallint jumlah_peserta
        string keperluan
        string status "pending | approved | rejected | cancelled"
        text catatan_pengelola
        bigint approved_by FK "nullable"
        timestamp approved_at "nullable"
    }
```

Aturan integritas: `rooms` -> `reservations` memakai `RESTRICT` (ruang berriwayat tidak bisa dihapus);
`users` -> `reservations` memakai `CASCADE`; `approved_by` memakai `SET NULL`.
