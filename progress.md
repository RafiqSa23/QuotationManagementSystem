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
| 05    | Tambah, ubah, nonaktifkan, dan hapus produk      | done   | `71f147b` | CRUD + dialog form; SKU unik non-terhapus (reuse setelah soft delete); validasi enum/harga; 403 non-manager; 10 feature test HTTP          |
| 06    | Sinkronisasi dokumentasi dan verifikasi irisan 2 | done   | `f35c52a` | 161 test lulus (PostgreSQL), Pint/PHPStan/tsc/lint bersih; PRD Fase 2, UML RBAC, dan progress disinkronkan; seluruh perubahan ter-push     |

## Irisan 3: Quotation Builder

Rangkuman tiket `.scratch/quotation-builder/issues/`. Spec: `.scratch/quotation-builder/spec.md`.

| Tiket | Judul                                                     | Status | Commit    | Verifikasi                                                                                                                                                                         |
| :---- | :-------------------------------------------------------- | :----- | :-------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 01    | Daftar dan detail Quotation (read-only)                   | done   | `5d422d6` | Menu sidebar kondisional, daftar + detail read-only sesuai `QuotationPolicy`, 403 tanpa izin; 20 feature test HTTP                                                                 |
| 02    | Buat Draft minimal dan penomoran otomatis                 | done   | `3f78104` | Form create + store, validasi header/item, penomoran transaksional `QT/YYYY/MM/NNNN`, total BCMath, snapshot `tax_rate`, log `created`; 22 feature test HTTP                       |
| 03    | Builder katalog produk dan baris item dinamis             | done   | `ed2374a` | Katalog aktif non-terhapus tanpa `cost_price`, baris dinamis tambah/hapus/urut, snapshot produk server-side, item ad-hoc, multi-baris + total BCMath; 8 test HTTP                  |
| 04    | Diskon baris/global, kalkulasi proporsional, preview live | done   | `73a21b7` | Service BCMath proporsional + diskon baris/global, validasi batas per kolom, preview live; 8 unit + 5 HTTP test                                                                    |
| 05    | Ubah Draft, otorisasi kepemilikan, dan log updated        | done   | `7d13983` | Form edit prefilled + reuse builder, update transaksional ganti item/rekalkulasi, snapshot produk nonaktif/terhapus dipertahankan, 403 policy, log `updated`; 10 feature test HTTP |

## Irisan 4: Quotation Lifecycle

Rangkuman tiket `.scratch/quotation-lifecycle/issues/`. Spec: `.scratch/quotation-lifecycle/spec.md`.

| Tiket | Judul                                       | Status | Commit    | Verifikasi                                                                                                                                                                                                                              |
| :---- | :------------------------------------------ | :----- | :-------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 01    | Submit, approve, dan reject Quotation Draft | done   | `2e325c6` | `TransitionQuotationStatusAction` transaksional + state machine, Policy `is_latest` untuk update/submit, rekalkulasi total saat submit, tombol aksi + form alasan + riwayat log di detail; 27 feature test HTTP (368 assertions)        |
| 02    | Send dan close Quotation                    | done   | `20e77bc` | Policy `send`/`close` dengan `is_latest` + kepemilikan, transisi `sent`/`accepted`/`declined` mengisi `sent_at`/`accepted_at` dan log, tombol aksi + toast detail; 8 feature test HTTP (329 assertions)                                 |
| 03    | Revision `-RevN` dan Clone                  | done   | `37ecc42` | Action revisi/clone transaksional, nomor `-RevN` tanpa `document_sequences`, arsip `is_latest=false` read-only, rantai revisi + tombol/marka UI, Clone lintas Customer; 24 feature test HTTP (619 assertions)                           |
| 04    | Scheduler kedaluwarsa Quotation             | done   | `dbce424` | Command `quotations:expire` via `TransitionQuotationStatusAction` (actor/IP NULL), hanya `sent` dengan `valid_until` sebelum hari ini WIB, terdaftar scheduler harian `Asia/Jakarta`, idempoten; 3 feature test artisan (33 assertions) |

## Irisan 5: Quotation Delivery

Rangkuman tiket `.scratch/quotation-delivery/issues/`. Spec: `.scratch/quotation-delivery/spec.md`.

| Tiket | Judul                                         | Status | Commit                                                          | Verifikasi                                                                                                                                                                                                                                                                                                                                                                   |
| :---- | :-------------------------------------------- | :----- | :-------------------------------------------------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 01    | Export PDF Quotation                          | done   | `a43d9cd`                                                       | `spatie/laravel-pdf` + driver `dompdf/dompdf`, route `quotations.export` (UUID), policy izin + status `approved`/`sent` + hak lihat, kop/logo, Customer, metadata, item snapshot multi-halaman, total tersimpan, rekening, S&K fallback profil, tanda tangan, tanpa `cost_price`; prop `canExport` + tombol "Unduh PDF" via Wayfinder; 43 feature test HTTP (234 assertions) |
| 02    | Sinkronisasi dokumentasi dan verifikasi akhir | done   | `docs: sync milestone 3-5 documentation and verify final build` | 339 test lulus (3759 assertions, PostgreSQL), Pint/PHPStan/tsc/`vp check`/build bersih; PRD Fase 3-5 selesai, matriks Export Sales Admin `Milik`, catatan profil terkini di ERD/skema, UML + `progress.md` sinkron; seluruh perubahan ter-push ke `origin/main`                                                                                                              |

## Data dummy untuk pengecekan manual

Seeder terpisah `database/seeders/DemoDataSeeder.php` (idempoten):

```bash
php artisan db:seed --class=DemoDataSeeder
php artisan storage:link   # bila belum ada, agar logo tampil di browser
```

Isi data:

- Profil perusahaan demo lengkap: logo PNG, NPWP, alamat, rekening, S&K, PPN 11%.
- Akun demo (password semua `password`): `sales.executive@example.test`, `sales.manager@example.test`, `sales.admin@example.test`, `director@example.test`, `finance@example.test`, dan akun nonaktif `inactive.sales@example.test`. Admin tetap memakai akun dari `.env`.
- 4 pelanggan aktif (tersebar pada SE/Sales Manager) + 1 pelanggan soft-delete; 7 produk (goods/service, taxable/non-taxable, 1 nonaktif).
- 13 Quotation: semua status (`draft`, `submitted`, `approved`, `rejected`, `sent`, `accepted`, `declined`, `expired`), 1 quotation 35 item untuk uji PDF multi-halaman, rantai revisi root → `-Rev1` → `-Rev2` dengan arsip `is_latest = false`, 1 Clone, dan riwayat `quotation_logs`.
- Perbaikan pendukung: `RolePermissionSeeder` memakai kolom polymorphic `model_id`/`model_type` saat membersihkan multi-role, sehingga seeder aman dijalankan ulang saat user sudah ada.
- Test seeder: `tests/Feature/Seeders/DemoDataSeederTest.php` memverifikasi kelengkapan data dan idempotensi.

## Status verifikasi akhir

- `php artisan test --compact` → 340/340 lulus, 3772 assertions (PostgreSQL `db_qms_test`).
- `vendor/bin/pint --dirty` → bersih.
- `composer types:check` (PHPStan) → 0 error.
- `npm run types:check` (tsc) → 0 error.
- `npm run check` → format + lint bersih.
- `npm run build` → sukses.

## UI/UX tema hijau

- Token global `resources/css/app.css`: palet emerald/forest green light & dark, radius 0.75rem, focus ring hijau, background off-white hangat.
- Branding & shell: logo baru, sidebar hijau dengan item aktif solid, header sticky blur, menu starter kit (Repository/Documentation) dihapus.
- Dashboard baru: ringkasan quotation dan workspace per role (`DashboardController`), tanpa hero dan grid tombol aksi; data dibatasi sesuai `quotations.view.all` / `quotations.view.own`.
- Halaman utama dirapikan: container konsisten, card/table/empty state, badge status quotation semantik (`resources/js/lib/status.ts`), form quotation, users, settings, auth, dan landing page.
- Verifikasi: `npm run check`, `npm run types:check`, `npm run build` bersih; test fitur terkait 241 lulus (3382 assertions).

## QA otomatis

- E2E Playwright (`tests/e2e/app.spec.ts`, `playwright.config.ts`) + axe: auth, matriks 6 role, permission, detail quotation, responsive 390px, dark mode, aksesibilitas login/dashboard.
- GitHub Actions `.github/workflows/tests.yml` job `e2e` memakai PostgreSQL `db_qms_e2e`, seed demo, dan Chromium; job `ci` tetap menjalankan Pest + static check + build.
- Verifikasi lokal: `npx playwright test` 16 desktop + 1 mobile lulus; sesi login per role disimpan sekali via `tests/e2e/auth.setup.ts` (`playwright/.auth`, tidak di-commit) agar tidak kena rate limit login.

## Limit yang diketahui

1. Fase 3 PRD selesai tiket 01-05; Fase 4 selesai tiket 01-04 (submit/approve/reject, send/close, revision/clone, scheduler kedaluwarsa); Fase 5 selesai tiket 01-02 (export PDF + verifikasi akhir).
2. `README.md` menyebut `php artisan storage:link`; tanpa itu logo tersimpan tapi tidak tampil di browser.
3. Export PDF membaca profil perusahaan terkini saat dirender dan hanya tersedia untuk status `Approved`/`Sent`; logo memakai disk `public` sehingga file logo harus ada saat ekspor.
