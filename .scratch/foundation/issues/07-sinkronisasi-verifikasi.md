# 07: Sinkronisasi dokumentasi dan verifikasi akhir

**What to build:** Fondasi irisan 1 selesai dan terbukti: seluruh test hijau, kualitas kode bersih, dokumen sesuai implementasi, dan pekerjaan terdorong ke repo.

**Blocked by:** 05 — Manajemen user oleh Admin; 06 — Profil perusahaan

**Status:** ready-for-agent

- [ ] Seluruh test lulus pada database PostgreSQL
- [ ] Pint dan PHPStan lulus tanpa error baru
- [ ] PRD, ERD, skema database, UML, dan `GLOSSARY.md` disesuaikan bila implementasi menyimpang (mis. nama kolom, permission, perilaku login)
- [ ] README/instruksi setup singkat mencakup env yang wajib diisi (`ADMIN_EMAIL`, `ADMIN_PASSWORD`, kredensial DB) dan perintah migrasi + seed
- [ ] Semua perubahan ter-commit dengan pesan jelas dan ter-push ke `origin/main`
