# Rencana Implementasi — Fitur Peminjaman Alat Laboratorium (`plan.md`)

Setiap langkah di bawah ini bersifat independen, dapat diverifikasi selesai/gagalnya secara terpisah, dan di-commit menjadi **tepat SATU commit** secara berurutan.

---

## Langkah 1: Dokumen Spesifikasi, ERD, Kontrak API, dan Rencana Kerja
- **Artefak**: `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`.
- **Kriteria Selesai**: Keempat dokumen tersimpan di root repository sebelum ada kode fitur yang ditulis.
- **Target Commit**: `docs(p11b): add PRD, ERD, OpenAPI contract, and implementation plan`

## Langkah 2: Penulisan Tes Acceptance Criteria Lebih Dulu (TDD Red Phase)
- **Artefak**: `backend/tests/Feature/BorrowingApiTest.php` yang menguji seluruh acceptance criteria di `PRD.md` (401, 201, penolakan 422 permintaan ke-4, penolakan 422 `rusak_berat`, penolakan 422 stok kurang, pengembalian 200 & 422).
- **Kriteria Selesai**: File tes ter-commit lebih dulu dari migrasi maupun implementasi, dan `php artisan test --filter BorrowingApiTest` **terbukti GAGAL (MERAH)**.
- **Target Commit**: `test(p11b): add failing feature tests for borrowing acceptance criteria`

## Langkah 3: Skema Database & Model Eloquent
- **Artefak**: Migrasi `create_borrowings_table`, model `App\Models\Borrowing`, relasi `borrowings()` pada `App\Models\Equipment`.
- **Kriteria Selesai**: `php artisan migrate` berjalan sukses dan constraint database (`foreignId`, `enum`, `unsignedInteger`, `nullable`, `index`) terpasang tanpa error.
- **Target Commit**: `feat(p11b): add borrowings migration and Eloquent models`

## Langkah 4: Implementasi Backend API & Aturan Bisnis (TDD Green Phase)
- **Artefak**: `App\Http\Controllers\Api\BorrowingController`, pendaftaran route `/api/borrowings` dan `/api/borrowings/{id}/return` di `backend/routes/api.php`, serta pencatatan log terstruktur (P10).
- **Kriteria Selesai**: Seluruh tes pada `BorrowingApiTest` dan test suite existing **terbukti LULUS (HIJAU)** tanpa mengubah file tes.
- **Target Commit**: `feat(p11b): implement BorrowingController and routes for equipment borrowing`

## Langkah 5: Integrasi Frontend Vue & Verifikasi End-to-End Docker Compose
- **Artefak**: Pembaruan `frontend/src/App.vue` (form catat peminjaman, tabel peminjaman aktif/riwayat, tombol kembalikan, penanganan error 422) serta build & uji jalan melalui `docker compose`.
- **Kriteria Selesai**: Fitur peminjaman dan pengembalian berjalan penuh dari antarmuka web melalui `docker compose`.
- **Target Commit**: `feat(p11b): add borrowing management UI to Vue frontend`
