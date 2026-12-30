# 02: Sinkronisasi dokumentasi dan verifikasi akhir Fase 3–5

**What to build:** Penutup sisa MVP: seluruh test hijau pada PostgreSQL, kualitas kode bersih, dokumen (PRD, ERD, skema database, UML, `GLOSSARY.md`) dan `progress.md` sesuai implementasi Fase 3–5, serta seluruh perubahan ter-commit dan ter-push ke `origin/main`.

**Blocked by:** `.scratch/quotation-delivery/` tiket 01 — Export PDF Quotation; `.scratch/quotation-lifecycle/` tiket 02 — Revision dan Clone; `.scratch/quotation-lifecycle/` tiket 03 — Scheduler kedaluwarsa; `.scratch/quotation-builder/` tiket 01–04

**Status:** done

- [x] Seluruh test lulus pada PostgreSQL `db_qms_test` (termasuk test Fase 1-5)
- [x] `vendor/bin/pint --dirty`, `composer types:check`, `npm run types:check`, `npm run check`, dan `npm run build` lulus tanpa error baru
- [x] PRD checklist Fase 3, 4, dan 5 ditandai selesai
- [x] Penyimpangan dokumentasi diselaraskan, termasuk: matriks Export PDF Sales Admin menjadi `Milik` (mengikuti `quotations.view.own`) dan catatan snapshot profil perusahaan (PDF membaca profil saat dirender; hanya `tax_rate` dan data dokumen yang disalin saat dibuat)
- [x] ERD, skema database, UML, dan `GLOSSARY.md` diperiksa dan diperbarui bila ada perilaku yang menyimpang
- [x] `progress.md` memuat tabel irisan 3-5 (tiket, status, commit, verifikasi), status verifikasi akhir, dan limit yang diketahui
- [x] Tiket-tiket Fase 3-5 ditandai `done` dengan catatan penyelesaian
- [x] Semua perubahan ter-commit dengan pesan jelas dan ter-push ke `origin/main`; working tree bersih

## Comments

- Verifikasi penuh: `php artisan test --compact` 339 lulus / 3759 assertions, `vendor/bin/pint --dirty` bersih, PHPStan 0 error, `npm run types:check` 0 error (setelah Wayfinder diregenerasi oleh build), `npm run check` bersih, `npm run build` sukses.
- Dokumen disinkronkan: PRD (matriks Export Sales Admin `Milik`, checklist Fase 3-5), ERD/skema database (profil terkini saat render PDF, hanya `tax_rate`/data dokumen yang disalin), UML (controller/route aktual + sequence Export PDF + RBAC Sales Admin), `GLOSSARY.md` tanpa penyimpangan, `progress.md` irisan 5 + limit.
- Catatan penyelesaian ditambahkan pada tiket Fase 3-5 yang belum memilikinya (delivery 01, lifecycle 02-04).
