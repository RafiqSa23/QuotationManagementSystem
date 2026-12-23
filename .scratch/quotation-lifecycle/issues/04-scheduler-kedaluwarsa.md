# 04: Scheduler kedaluwarsa Quotation

**What to build:** Command/penjadwal harian yang mengubah Quotation berstatus `sent` dengan `valid_until < tanggal hari ini (WIB)` menjadi `expired` melalui aksi transisi yang sama, mencatat log `expired` dengan `user_id = NULL` dan `ip_address = NULL`, terdaftar di scheduler harian, idempoten, dan hanya menyentuh status `sent`.

**Blocked by:** 01 - Submit, approve, dan reject Quotation Draft

**Status:** ready-for-agent

- [ ] Command mengubah Quotation `sent` dengan `valid_until` lebih awal dari tanggal hari ini WIB menjadi `expired`
- [ ] Quotation `sent` dengan `valid_until` hari ini (WIB) atau setelahnya tidak berubah
- [ ] Quotation berstatus lain (`draft`, `submitted`, `approved`, `rejected`, `accepted`, `declined`) atau `expired` tidak tersentuh meskipun tanggal lewat
- [ ] Setiap perubahan menulis log `expired` dengan `from_status = sent`, `to_status = expired`, `user_id = NULL`, dan `ip_address = NULL`
- [ ] Command terdaftar di scheduler harian zona waktu WIB
- [ ] Menjalankan command dua kali tidak menghasilkan perubahan status maupun log ganda (idempoten)
- [ ] Feature test HTTP/artisan (Pest, PostgreSQL) mencakup batas kemarin/hari ini/besok WIB, status lain tidak berubah, isi log `user_id = NULL`, dan idempotensi
