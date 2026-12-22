# 03: Scheduler kedaluwarsa Quotation

**What to build:** Command/penjadwal harian yang mengubah Quotation berstatus `sent` dengan `valid_until < tanggal hari ini (WIB)` menjadi `expired` melalui aksi transisi yang sama (`user_id = NULL` di log), idempoten, dan hanya menyentuh status `sent`.

**Blocked by:** 01 — State machine QuotationStatus dan aksi transisi

**Status:** ready-for-agent

- [ ] Command mengubah `sent` dengan `valid_until` lebih awal dari tanggal hari ini WIB menjadi `expired`
- [ ] `sent` dengan `valid_until` hari ini (WIB) atau setelahnya tidak berubah
- [ ] Quotation berstatus lain (`draft`, `submitted`, `approved`, `rejected`, `accepted`, `declined`) tidak tersentuh meskipun tanggal lewat
- [ ] Setiap perubahan menulis log `expired` dengan `from_status = sent`, `to_status = expired`, `user_id = NULL`, dan `ip_address = NULL`
- [ ] Command terdaftar di scheduler harian (zona waktu WIB)
- [ ] Menjalankan command dua kali tidak menghasilkan perubahan/log ganda (idempoten)
- [ ] Feature test HTTP/artisan (Pest, PostgreSQL) mencakup batas kemarin/hari ini/besok WIB, status lain tidak berubah, isi log `user_id = NULL`, dan idempotensi
