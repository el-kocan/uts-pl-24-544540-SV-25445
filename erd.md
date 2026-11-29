# ERD — Fitur Peminjaman Alat Laboratorium

## Diagram Relasi Entitas

```mermaid
erDiagram
    USERS ||--o{ BORROWINGS : "mencatat"
    EQUIPMENTS ||--o{ BORROWINGS : "dipinjam dalam"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        timestamps created_at_updated_at
    }

    EQUIPMENTS {
        bigint id PK
        string name
        string category
        string serial_number UK
        enum condition "baik, rusak_ringan, rusak_berat"
        unsignedInteger quantity
        timestamps created_at_updated_at
    }

    BORROWINGS {
        bigint id PK
        bigint equipment_id FK "NOT NULL"
        bigint user_id FK "NOT NULL"
        string borrower_name "NOT NULL"
        string borrower_identifier "NOT NULL, INDEX"
        unsignedInteger quantity "NOT NULL, default 1"
        enum status "borrowed, returned (default borrowed)"
        timestamp borrowed_at "NOT NULL"
        timestamp returned_at "NULLABLE"
        text notes "NULLABLE"
        timestamps created_at_updated_at
    }
```

## Rincian Tabel `borrowings` & Aturan yang Ditegakkan di Database

| Kolom | Tipe Data | Constraint Database | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY, AUTO_INCREMENT` | ID unik transaksi peminjaman |
| `equipment_id` | `BIGINT UNSIGNED` | `NOT NULL, FOREIGN KEY -> equipments(id) ON DELETE CASCADE` | Referensi alat yang dipinjam; menolak ID alat yang tidak ada di level DB |
| `user_id` | `BIGINT UNSIGNED` | `NOT NULL, FOREIGN KEY -> users(id) ON DELETE CASCADE` | Admin/petugas yang mencatat transaksi |
| `borrower_name` | `VARCHAR(255)` | `NOT NULL` | Nama lengkap peminjam |
| `borrower_identifier` | `VARCHAR(100)` | `NOT NULL, INDEX` | NIM/NIP peminjam (di-index untuk pengecekan kuota aktif) |
| `quantity` | `INT UNSIGNED` | `NOT NULL, DEFAULT 1` | Jumlah unit dipinjam (tidak boleh negatif di level DB) |
| `status` | `ENUM('borrowed','returned')` | `NOT NULL, DEFAULT 'borrowed'` | Status peminjaman hanya boleh dua nilai valid |
| `borrowed_at` | `TIMESTAMP` | `NOT NULL` | Waktu mulai peminjaman |
| `returned_at` | `TIMESTAMP` | `NULLABLE` | Waktu pengembalian (`NULL` selama masih dipinjam) |
| `notes` | `TEXT` | `NULLABLE` | Catatan opsional keperluan peminjaman |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamp standar Laravel |

### Catatan Desain
- Sisa stok tersedia **tidak** disimpan sebagai kolom `available_quantity` di `equipments` untuk menghindari inkonsistensi data (*derived state*), melainkan dihitung dari `equipments.quantity - SUM(borrowings.quantity WHERE status = 'borrowed')` di dalam transaksi database.
