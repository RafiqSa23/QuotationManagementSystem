# 02: Sinkronisasi dokumentasi dan verifikasi akhir Fase 3–5

**What to build:** Penutup sisa MVP: seluruh test hijau pada PostgreSQL, kualitas kode bersih, dokumen (PRD, ERD, skema database, UML, `GLOSSARY.md`) dan `progress.md` sesuai implementasi Fase 3–5, serta seluruh perubahan ter-commit dan ter-push ke `origin/main`.

**Blocked by:** `.scratch/quotation-delivery/` tiket 01 — Export PDF Quotation; `.scratch/quotation-lifecycle/` tiket 02 — Revision dan Clone; `.scratch/quotation-lifecycle/` tiket 03 — Scheduler kedaluwarsa; `.scratch/quotation-builder/` tiket 01–04

**Status:** ready-for-agent

- [ ] Seluruh test lulus pada PostgreSQL `db_qms_test` (termasuk test Fase 1–5)
- [ ] `vendor/bin/pint --dirty`, `composer types:check`, `npm run types:check`, `npm run check`, dan `npm run build` lulus tanpa error baru
- [ ] PRD checklist Fase 3, 4, dan 5 ditandai selesai
- [ ] Penyimpangan dokumentasi diselaraskan, termasuk: matriks Export PDF Sales Admin menjadi `Milik` (mengikuti `quotations.view.own`) dan catatan snapshot profil perusahaan (PDF membaca profil saat dirender; hanya `tax_rate` dan data dokumen yang disalin saat dibuat)
- [ ] ERD, skema database, UML, dan `GLOSSARY.md` diperiksa dan diperbarui bila ada perilaku yang menyimpang
- [ ] `progress.md` memuat tabel irisan 3–5 (tiket, status, commit, verifikasi), status verifikasi akhir, dan limit yang diketahui
- [ ] Tiket-tiket Fase 3–5 ditandai `done` dengan catatan penyelesaian
- [ ] Semua perubahan ter-commit dengan pesan jelas dan ter-push ke `origin/main`; working tree bersih
