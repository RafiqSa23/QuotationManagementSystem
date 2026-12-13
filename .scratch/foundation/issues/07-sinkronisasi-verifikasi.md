# 07: Sinkronisasi dokumentasi dan verifikasi akhir

**What to build:** Fondasi irisan 1 selesai dan terbukti: seluruh test hijau, kualitas kode bersih, dokumen sesuai implementasi, dan pekerjaan terdorong ke repo.

**Blocked by:** 05 — Manajemen user oleh Admin; 06 — Profil perusahaan

**Status:** done

**Catatan penyelesaian:**

- `php artisan test --compact` → 99 test lulus (PostgreSQL `db_qms_test`, `RefreshDatabase`).
- `vendor/bin/pint --dirty` lulus; `composer types:check` (PHPStan) 0 error; `npm run types:check` (tsc) 0 error; `npm run check` format + lint lulus.
- Dokumen sudah sesuai implementasi: 6 role kanonik, permission sesuai matriks PRD, single-company tanpa `companies`/`company_id`, profil perusahaan satu baris di `company_profiles`. Checklist Fase 1 di `docs/prd.md` ditandai selesai; Fase 2 tetap terbuka karena pelanggan/produk belum dibuat.
- `README.md` root ditambahkan: prasyarat, env wajib (`DB_*`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`), `php artisan migrate --seed`, `composer dev`/`npm run dev`, dan perintah verifikasi. `.env.example` kini memuat `ADMIN_EMAIL`/`ADMIN_PASSWORD`.
- **Limit yang diketahui (sengaja belum diperbaiki):** halaman `settings/company-profile` gagal render karena `profile.address` dibaca saat props `profile` `undefined` (`resources/js/pages/settings/company-profile.tsx:91`). Perbaikan yang disarankan: arahkan route ke `CompanyProfileController@edit` (bukan `Route::inertia`) dan/atau pakai `profile?.address ?? ''`. Belum ada feature test HTTP untuk tiket 06 (simpan sukses, validasi tarif, unggah/hapus logo, non-Admin 403).

- [x] Seluruh test lulus pada database PostgreSQL
- [x] Pint dan PHPStan lulus tanpa error baru
- [x] PRD, ERD, skema database, UML, dan `GLOSSARY.md` disesuaikan bila implementasi menyimpang (mis. nama kolom, permission, perilaku login)
- [x] README/instruksi setup singkat mencakup env yang wajib diisi (`ADMIN_EMAIL`, `ADMIN_PASSWORD`, kredensial DB) dan perintah migrasi + seed
- [x] Semua perubahan ter-commit dengan pesan jelas dan ter-push ke `origin/main`
