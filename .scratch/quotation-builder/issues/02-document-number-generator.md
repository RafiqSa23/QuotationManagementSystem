# 02: DocumentNumberGenerator

**What to build:** Service penerbit nomor Quotation `QT/YYYY/MM/NNNN` yang unik per `(prefix, year, month)` berdasarkan periode tanggal dokumen (`quotation_date`, kalender WIB). Pengambilan nomor menaikkan baris `document_sequences` memakai `SELECT … FOR UPDATE` di dalam transaksi pemanggil, aman terhadap dua permintaan bersamaan, dan tidak dipakai oleh Revision.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Format nomor `QT/YYYY/MM/NNNN` dengan `NNNN` 4 digit nol-terdepan; `prefix` default `QT`
- [ ] Periode `year` dan `month` diambil dari tanggal dokumen yang diberikan (kalender WIB), bukan dari zona waktu server
- [ ] Baris `document_sequences` untuk periode baru dibuat mulai `last_sequence = 1`; periode yang sudah ada dinaikkan satu
- [ ] Pengambilan baris memakai `SELECT … FOR UPDATE` di dalam transaksi; kegagalan insert Quotation membatalkan kenaikan nomor
- [ ] Periode bulan/tahun berbeda mulai dari `0001` lagi
- [ ] Nomor yang dihasilkan tidak duplikat untuk pemanggilan berurutan; aman bila baris periode belum ada
- [ ] Revision tidak memakai service ini (didokumentasikan di service)
- [ ] Feature test PostgreSQL mencakup format, urutan, periode baru, reset bulan, dan kegagalan transaksi tidak menghabiskan nomor
