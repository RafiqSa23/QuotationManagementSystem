# 01: Submit, approve, dan reject Quotation Draft

**What to build:** Sales Executive dan Sales Admin pemilik atau Sales Manager dan Admin dapat mengajukan Draft terbaru menjadi `submitted`, lalu Sales Manager dan Admin dapat menyetujui atau menolak Quotation `submitted`. Submit menghitung ulang total di server, mengisi `submitted_at`, dan menulis log `submitted`; approve mengisi `approved_by` dan `approved_at`; reject mewajibkan `rejection_reason` dan menulis catatannya pada log. Seluruh transisi memakai state machine `QuotationStatus` dalam transaksi, dan halaman detail menampilkan tombol aksi serta riwayat log sesuai status dan izin.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Submit oleh Sales Executive/Sales Admin pemilik atau Sales Manager/Admin pada Draft `is_latest = true` berhasil: status `submitted`, `submitted_at` terisi, seluruh total dihitung ulang server, dan log `submitted` tertulis
- [x] Policy `update` dan `submit` mensyaratkan Draft `is_latest = true`; dokumen `is_latest = false` tidak bisa diedit atau di-submit dan mendapat 403
- [x] Pengguna tanpa izin, Sales Executive/Sales Admin atas Draft sales lain, dan Submit pada status selain Draft ditolak tanpa mengubah data maupun menulis log
- [x] Approve oleh Sales Manager/Admin pada `submitted`: status `approved`, `approved_by` dan `approved_at` terisi, log `approved` tertulis; Sales Executive, Sales Admin, Director, dan Finance mendapat 403
- [x] Reject oleh Sales Manager/Admin pada `submitted`: `rejection_reason` wajib (tanpa alasan ditolak validasi), status `rejected`, alasan tersimpan, `approved_by` tetap kosong, dan log `rejected` memuat alasan pada catatan; peran lain mendapat 403
- [x] Transisi tidak sah seperti approve/reject Draft atau submit ulang Quotation `submitted`/`approved` ditolak tanpa mengubah status maupun menulis log
- [x] Setiap transisi memeriksa `canTransitionTo`/`allowedTransitions()`, menjalankan perubahan status dan log dalam satu transaksi, serta mencatat `action`, `from_status`, `to_status`, `notes`, `ip_address`, dan `user_id` pelaku
- [x] Halaman detail Quotation menampilkan tombol Submit/Approve/Reject dan form alasan Reject hanya bila Policy mengizinkan dan status sesuai, lalu aksi kembali ke halaman detail dengan umpan balik sukses
- [x] Riwayat log transisi tampil di halaman detail Quotation
- [x] Feature test HTTP (Pest, PostgreSQL) mencakup Submit/Approve/Reject per peran, 403 lintas pemilik/peran, transisi tidak sah, validasi alasan Reject, kolom waktu/approver/alasan, dan isi `quotation_logs`

## Comments

- `TransitionQuotationStatusAction` memeriksa `canTransitionTo`, mengunci baris Quotation, mengisi kolom status/waktu/approver/alasan, dan menulis log dalam satu transaksi; `ip_address` dikirim controller agar transisi sistem bisa menyimpan `NULL` pada tiket berikutnya.
- Submit menghitung ulang total item dan header lewat `QuotationCalculatorService` di dalam transaksi sebelum transisi.
- Policy `update` dan `submit` kini mensyaratkan `is_latest = true`.
- Detail Quotation mengirim flag `canSubmit`/`canApprove`, tombol aksi, form alasan Reject, dan riwayat log.
- Verifikasi: 27 test lifecycle lulus (368 assertions).
