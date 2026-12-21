# Progress fondasi QMS

Rangkuman tiket `.scratch/foundation/issues/` (irisan 1). Spec: `.scratch/foundation/spec.md`.

| Tiket | Judul                                         | Status | Commit                                                                           | Verifikasi                                                                                                                                                               |
| :---- | :-------------------------------------------- | :----- | :------------------------------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 01    | Baseline proyek                               | done   | `070a1c4`, `06b9ad0`, `bf960a5`                                                  | Scaffold Laravel 13 + React starter kit, PostgreSQL `db_qms`, registrasi dimatikan                                                                                       |
| 02    | Skema domain, model, dan enum status          | done   | `eb089cf`, `fedb729`, `ae5ee95`                                                  | Migrasi + model + factory + `QuotationStatus`; kolom MySQL-only dibuang, seed id dipin, periode WIB                                                                      |
| 03    | Matriks role dan permission                   | done   | `2bbf018`, `eaf2004`                                                             | 6 role kanonik, permission sesuai PRD, Policy kepemilikan; seluruh test hijau                                                                                            |
| 04    | Penegakan akun aktif                          | done   | `5c198bb`, `e1eeb46`                                                             | Middleware `is_active`, login Fortify menolak akun nonaktif, passkey ikut dijaga, rehash password dipertahankan                                                          |
| 05    | Manajemen user oleh Admin                     | done   | `a73aee8`, `1fcd65f`                                                             | CRUD user Admin via middleware `EnsureUserIsAdmin` + flag `auth.canManageUsers`; 403 non-Admin; menu kondisional; 14 feature test HTTP                                   |
| 06    | Profil perusahaan                             | done   | `56b2fda`, `8604a03`                                                             | `CompanyProfileController`, FormRequest + trait validasi, rule `TaxRate` 0–100, halaman Inertia, upload/ganti/hapus logo ke disk `public`, menu Admin; 7 test HTTP lulus |
| 07    | Sinkronisasi dokumentasi dan verifikasi akhir | done   | commit `docs: setup README, env admin vars, and foundation progress (ticket 07)` | 99 test lulus (PostgreSQL), Pint/PHPStan/tsc/lint bersih, `README.md` + `.env.example` memuat env wajib & perintah migrasi/seed, Fase 1 PRD ditandai selesai             |

## Irisan 2: Master data pelanggan & produk

Rangkuman tiket `.scratch/master-data/issues/`. Spec: `.scratch/master-data/spec.md`.

| Tiket | Judul                                            | Status | Commit    | Verifikasi                                                                                                                                 |
| :---- | :----------------------------------------------- | :----- | :-------- | :----------------------------------------------------------------------------------------------------------------------------------------- |
| 01    | Daftar pelanggan dengan scoping kepemilikan      | done   | `f5d9a39` | Route + halaman + pencarian; SE hanya miliknya, 5 role lihat semua, 403 tanpa izin; menu sidebar kondisional; 8 feature test HTTP          |
| 02    | Tambah, ubah, dan hapus pelanggan                | done   | `716f7d8` | Form lengkap + validasi; SE pemilik otomatis, SM/Admin pilih owner; policy 403 lintas pemilik; soft delete; 13 feature test HTTP           |
| 03    | Pindah kepemilikan pelanggan                     | done   | `d49a558` | Tombol + dialog Pindah; policy `customers.transfer`; target hanya sales aktif; scoping daftar SE ikut berpindah; 9 feature test HTTP       |
| 04    | Daftar produk dengan HPP tersembunyi             | done   | `e0e65c4` | Halaman + pencarian SKU/nama + filter aktif; `cost_price` hanya untuk `products.view_cost`; menu sidebar kondisional; 14 feature test HTTP |
| 05    | Tambah, ubah, nonaktifkan, dan hapus produk      | done   | —         | CRUD + dialog form; SKU unik non-terhapus (reuse setelah soft delete); validasi enum/harga; 403 non-manager; 10 feature test HTTP          |
| 06    | Sinkronisasi dokumentasi dan verifikasi irisan 2 | ready  | —         | —                                                                                                                                          |

## Status verifikasi akhir

- `php artisan test --compact` → 161/161 lulus, 989 assertions (PostgreSQL `db_qms_test`).
- `vendor/bin/pint --dirty` → bersih.
- `composer types:check` (PHPStan) → 0 error.
- `npm run types:check` (tsc) → 0 error.
- `npm run check` → format + lint bersih.

## Limit yang diketahui

1. Fase 2–5 PRD (pelanggan, produk, kalkulasi quotation, state machine, PDF) belum dikerjakan.
2. `README.md` menyebut `php artisan storage:link`; tanpa itu logo tersimpan tapi tidak tampil di browser.
