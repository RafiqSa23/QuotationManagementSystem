# 02: Revision `-RevN` dan Clone

**What to build:** Aksi Revision dan Clone Quotation. Revision membuat Draft baru bernomor `<nomor root>-RevN` dengan rantai `root_quotation_id`/`parent_quotation_id`/`revision_number` yang benar dan menandai dokumen lama `is_latest = false` (arsip baca-saja), tanpa mengambil nomor urut baru. Clone membuat Quotation baru bernomor baru berstatus `draft` dari salinan dokumen lama untuk Customer yang sama atau berbeda.

**Blocked by:** 01 — State machine QuotationStatus dan aksi transisi

**Status:** ready-for-agent

- [ ] Revision dapat dibuat dari Quotation berstatus `rejected`, `approved`, `sent`, atau `expired` oleh SE/Sales Admin pemilik atau SM/Admin (`QuotationPolicy::revise`); status lain dan peran tanpa izin mendapat 403
- [ ] Revision membuat Quotation baru: `uuid` baru, `status = draft`, `is_latest = true`, `revision_number = parent + 1`, `root_quotation_id` = root (`root_quotation_id ?? parent.id`), `parent_quotation_id` = dokumen yang direvisi, `created_by` = pelaku
- [ ] Nomor Revision = nomor root + `-Rev<n>` (`-Rev1`, `-Rev2`, …) tanpa mengubah `document_sequences`
- [ ] Dokumen lama ditandai `is_latest = false`, statusnya tidak diubah, dan menjadi arsip baca-saja: tidak bisa diedit, di-submit, atau direvisi ulang
- [ ] Revision menyalin header (Customer, tanggal, `valid_until`, termin, S&K, Discount global, `tax_rate`) dan seluruh item snapshot Parent, menghitung ulang total server, serta mengosongkan `rejection_reason` di Draft baru
- [ ] Log `revised` tercatat pada Quotation baru dengan pelaku dan IP
- [ ] Clone dapat dibuat oleh pengguna berizin membuat Quotation (`create`) yang boleh melihat Quotation sumber (`view`); Dokumen baru berstatus `draft`, `revision_number = 0`, `root_quotation_id`/`parent_quotation_id = NULL`, nomor baru dari `DocumentNumberGenerator` (periode tanggal dokumen baru), `created_by` = pelaku
- [ ] Clone menyalin Customer, header, dan item snapshot; boleh mengganti Customer ke Customer lain yang boleh dilihat pelaku; total dihitung ulang server; log `cloned` tercatat pada Quotation baru
- [ ] Halaman detail/daftar menampilkan tombol Revision/Clone sesuai izin dan status, penanda Revision/arsip, serta rantai revisi dapat ditelusuri
- [ ] Feature test HTTP (Pest, PostgreSQL) mencakup Revision dari keempat status sah, nomor `-RevN` berurutan, relasi root/parent/revision, penandaan `is_latest`, salinan item + total, 403 Draft/tanpa izin, arsip lama tidak dapat diubah, Clone nomor baru + draft, dan Clone lintas Customer
