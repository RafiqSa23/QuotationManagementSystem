# 02: Send dan Close Quotation

**What to build:** Quotation `approved` dapat ditandai `sent` oleh Sales Executive pemilik, Sales Manager, Admin, atau Sales Admin pemiliknya, lalu Quotation `sent` dapat ditutup menjadi `accepted` atau `declined` oleh Sales Executive pemilik atau Sales Manager/Admin. Send mengisi `sent_at`; Accepted mengisi `accepted_at` sedangkan Declined tidak. Setiap transisi memakai state machine, otorisasi Policy, transaksi, log, dan tombol aksi detail sesuai status dan izin.

**Blocked by:** 01 - Submit, approve, dan reject Quotation Draft

**Status:** done

- [x] Send pada Quotation `approved` oleh Sales Executive pemilik, Sales Manager/Admin, atau Sales Admin pemilik: status `sent`, `sent_at` terisi, dan log `sent` tertulis
- [x] Sales Executive/Sales Admin atas Quotation milik sales lain serta Director/Finance mendapat 403 saat mencoba Send; Send pada status selain `approved` ditolak tanpa mengubah data maupun menulis log
- [x] Close `sent -> accepted` oleh Sales Executive pemilik atau Sales Manager/Admin: status `accepted`, `accepted_at` terisi, dan log `accepted` tertulis
- [x] Close `sent -> declined` oleh Sales Executive pemilik atau Sales Manager/Admin: status `declined`, `accepted_at` tetap kosong, dan log `declined` tertulis
- [x] Sales Admin, Director, Finance, dan Sales Executive atas Quotation sales lain mendapat 403 saat Close; Close pada status selain `sent` ditolak tanpa mengubah data maupun menulis log
- [x] Setiap transisi memeriksa `canTransitionTo`/`allowedTransitions()`, berjalan dalam transaksi, dan mencatat `action`, `from_status`, `to_status`, `notes`, `ip_address`, dan `user_id` pelaku
- [x] Halaman detail Quotation menampilkan tombol Send, Accepted, dan Declined hanya bila Policy mengizinkan dan status sesuai, lalu aksi kembali ke halaman detail dengan umpan balik sukses
- [x] Feature test HTTP (Pest, PostgreSQL) mencakup Send dan Close per peran, 403 lintas pemilik/peran, transisi tidak sah, kolom `sent_at`/`accepted_at`, dan isi `quotation_logs`

## Comments

- Commit `20e77bc`: aksi `send`/`accept`/`decline` di `QuotationController` memakai `TransitionQuotationStatusAction`, `QuotationPolicy::send`/`close` dengan `is_latest` + kepemilikan, dan tombol aksi + toast di halaman detail. Feature test Send/Close mencakup matriks peran, 403 lintas pemilik, transisi tidak sah, kolom waktu, dan log.
