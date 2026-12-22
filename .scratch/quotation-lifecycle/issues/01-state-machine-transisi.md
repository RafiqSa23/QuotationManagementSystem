# 01: State machine QuotationStatus dan aksi transisi

**What to build:** Aksi transisi siklus hidup Quotation mengikuti `QuotationStatus::allowedTransitions()`: Submit (`draft → submitted`), Approve/Reject (`submitted → approved|rejected`), Send (`approved → sent`), Close (`sent → accepted|declined`), masing-masing dengan otorisasi `QuotationPolicy`, validasi, perhitungan ulang total saat submit, pengisian kolom waktu/`approved_by`/`rejection_reason`, penulisan `quotation_logs`, dan tombol aksi pada halaman detail.

**Blocked by:** `.scratch/quotation-builder/` tiket 04 — UI Quotation Builder

**Status:** ready-for-agent

- [ ] Submit oleh SE/Sales Admin pemilik atau SM/Admin pada Draft (`is_latest = true`) berhasil: status `submitted`, `submitted_at` terisi, total dihitung ulang server, log `submitted` tertulis
- [ ] Approve oleh Sales Manager/Admin pada `submitted`: status `approved`, `approved_by` dan `approved_at` terisi, log `approved`; Director/Finance/SE/Sales Admin mendapat 403
- [ ] Reject oleh Sales Manager/Admin pada `submitted`: `rejection_reason` wajib (tanpa alasan ditolak validasi), status `rejected`, log `rejected` dengan catatan alasan; `approved_by` tetap kosong
- [ ] Send pada `approved` oleh SE pemilik, SM/Admin, atau Sales Admin pemilik: status `sent`, `sent_at` terisi, log `sent`; Director/Finance 403
- [ ] Close `sent → accepted|declined` oleh SE pemilik, SM/Admin: `accepted` mengisi `accepted_at`, `declined` tidak; log `accepted`/`declined`; Sales Admin/Director/Finance 403
- [ ] Transisi dari status tidak sah (approve Draft, send Submitted, close Approved, submit ulang, dan sejenisnya) ditolak tanpa mengubah status maupun menulis log
- [ ] Seluruh aksi memeriksa `canTransitionTo`/`allowedTransitions()`; transisi dan perubahan data terjadi dalam transaksi
- [ ] Policy `update` dan `submit` mensyaratkan Draft `is_latest = true`; dokumen `is_latest = false` tidak bisa diedit/di-submit
- [ ] Setiap log mencatat `action`, `from_status`, `to_status`, `notes` (bila ada), `ip_address`, `user_id` pelaku
- [ ] Halaman detail menampilkan tombol aksi hanya bila Policy mengizinkan dan status sesuai; aksi mengembalikan ke halaman detail dengan umpan balik sukses
- [ ] Feature test HTTP (Pest, PostgreSQL) mencakup seluruh transisi sah per peran, 403 peran tanpa izin, transisi tidak sah, validasi reject, kolom waktu/approver, dan isi `quotation_logs`
