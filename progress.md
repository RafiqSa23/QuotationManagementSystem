# Progress fondasi QMS

Rangkuman tiket `.scratch/foundation/issues/` (irisan 1). Spec: `.scratch/foundation/spec.md`.

| Tiket | Judul                                         | Status | Commit                                                                           | Verifikasi                                                                                                                                                                                |
| :---- | :-------------------------------------------- | :----- | :------------------------------------------------------------------------------- | :---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 01    | Baseline proyek                               | done   | `070a1c4`, `06b9ad0`, `bf960a5`                                                  | Scaffold Laravel 13 + React starter kit, PostgreSQL `db_qms`, registrasi dimatikan                                                                                                        |
| 02    | Skema domain, model, dan enum status          | done   | `eb089cf`, `fedb729`, `ae5ee95`                                                  | Migrasi + model + factory + `QuotationStatus`; kolom MySQL-only dibuang, seed id dipin, periode WIB                                                                                       |
| 03    | Matriks role dan permission                   | done   | `2bbf018`, `eaf2004`                                                             | 6 role kanonik, permission sesuai PRD, Policy kepemilikan; seluruh test hijau                                                                                                             |
| 04    | Penegakan akun aktif                          | done   | `5c198bb`, `e1eeb46`                                                             | Middleware `is_active`, login Fortify menolak akun nonaktif, passkey ikut dijaga, rehash password dipertahankan                                                                           |
| 05    | Manajemen user oleh Admin                     | done   | `a73aee8`, `1fcd65f`                                                             | CRUD user Admin via middleware `EnsureUserIsAdmin` + flag `auth.canManageUsers`; 403 non-Admin; menu kondisional; 14 feature test HTTP                                                    |
| 06    | Profil perusahaan                             | done   | `56b2fda`                                                                        | `CompanyProfileController`, FormRequest + trait validasi, rule `TaxRate` 0–100, halaman Inertia, menu Admin; 99 test hijau. Limit: tanpa feature test HTTP, unggah/hapus logo belum nyata |
| 07    | Sinkronisasi dokumentasi dan verifikasi akhir | done   | commit `docs: setup README, env admin vars, and foundation progress (ticket 07)` | 99 test lulus (PostgreSQL), Pint/PHPStan/tsc/lint bersih, `README.md` + `.env.example` memuat env wajib & perintah migrasi/seed, Fase 1 PRD ditandai selesai                              |

## Status verifikasi akhir

- `php artisan test --compact` → 99/99 lulus, 337 assertions (PostgreSQL `db_qms_test`).
- `vendor/bin/pint --dirty` → bersih.
- `composer types:check` (PHPStan) → 0 error.
- `npm run types:check` (tsc) → 0 error.
- `npm run check` → format + lint bersih.

## Limit yang diketahui

1. `resources/js/pages/settings/company-profile.tsx:91` membaca `profile.address` saat props `profile` `undefined` → halaman blank. Perbaikan: route ke `CompanyProfileController@edit` (bukan `Route::inertia`) dan/atau `profile?.address ?? ''`. Belum diperbaiki atas permintaan.
2. Tiket 06 belum punya feature test HTTP (simpan sukses, validasi tarif, unggah/hapus logo, non-Admin 403); upload/hapus logo belum diimplementasikan di controller.
3. Fase 2–5 PRD (pelanggan, produk, kalkulasi quotation, state machine, PDF) belum dikerjakan.
