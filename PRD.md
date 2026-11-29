# PRD — Fitur Peminjaman Alat Laboratorium (Equipment Borrowing)

## 1. Masalah
Saat ini aplikasi Lab Equipment Tracker hanya mencatat daftar alat dan jumlah total unit (`quantity`), namun belum melacak siapa yang sedang meminjam alat tersebut dan berapa unit yang masih tersedia di laboratorium. Akibatnya, petugas lab kesulitan mencegah peminjaman alat yang kondisinya `rusak_berat`, mencegah peminjaman melebihi stok tersisa, dan membatasi penumpukan peminjaman oleh satu orang.

## 2. Penggunanya Siapa
- **Petugas / Admin Laboratorium** (pengguna terautentikasi melalui Laravel Sanctum) yang bertugas mencatat transaksi peminjaman dan pengembalian alat oleh mahasiswa/peneliti melalui dashboard web.

## 3. Out of Scope
- Self-service booking/request oleh mahasiswa tanpa melalui admin lab.
- Perhitungan denda keterlambatan atau sistem notifikasi email/WhatsApp pengingat pengembalian.
- Peminjaman lintas laboratorium atau transfer stok antar gudang.

## 4. Acceptance Criteria
1. **Peminjaman valid berhasil dicatat (`201 Created`)**: Admin yang terautentikasi dapat mencatat peminjaman alat berstatus `baik` atau `rusak_ringan` selama jumlah pinjam ≥ 1 dan tidak melebihi sisa stok tersedia; status awal peminjaman otomatis `borrowed` dan `returned_at` bernilai `null`.
2. **Batas kuota maksimal 3 peminjaman aktif per peminjam (`422`)** *(aturan bisnis)*: Seorang peminjam (diidentifikasi berdasarkan `borrower_identifier`, mis. NIM/NIP) hanya boleh memiliki maksimal **3 transaksi berstatus `borrowed`** secara bersamaan. Permintaan peminjaman **ke-4** untuk `borrower_identifier` yang sama wajib ditolak dengan HTTP `422 Unprocessable Entity`.
3. **Larangan meminjam alat rusak berat (`422`)** *(aturan bisnis)*: Permintaan peminjaman untuk alat dengan kondisi `rusak_berat` wajib ditolak dengan HTTP `422 Unprocessable Entity` meskipun `quantity` alat ≥ 1.
4. **Validasi sisa stok tersedia (`422`)**: Jika jumlah yang diminta melebihi sisa stok (`equipments.quantity - total quantity peminjaman aktif alat tersebut`), permintaan ditolak dengan HTTP `422 Unprocessable Entity`.
5. **Pengembalian alat (`200 OK` / `422`)**: Memanggil endpoint pengembalian mengubah status menjadi `returned` dan mengisi `returned_at` (`200 OK`), sehingga kuota peminjam berkurang 1 dan stok tersedia bertambah kembali. Mengembalikan transaksi yang sudah `returned` ditolak dengan HTTP `422`.
6. **Proteksi autentikasi (`401`)**: Seluruh endpoint `/api/borrowings*` menolak akses tanpa Bearer token Sanctum yang valid dengan HTTP `401 Unauthorized`.
