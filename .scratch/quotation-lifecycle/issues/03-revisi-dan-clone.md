# 03: Revision `-RevN` dan Clone

**What to build:** Revision membuat Draft baru bernomor `<nomor root>-RevN` dengan rantai `root_quotation_id`/`parent_quotation_id`/`revision_number` yang benar dan menandai dokumen lama `is_latest = false` sebagai arsip baca-saja tanpa mengambil nomor urut baru. Clone membuat Quotation Draft bernomor baru `QT/YYYY/MM/NNNN` untuk Customer yang sama atau berbeda dari salinan dokumen yang boleh dilihat pelaku.

**Blocked by:** 01 - Submit, approve, dan reject Quotation Draft

**Status:** done

- [x] Revision dapat dibuat dari Quotation `rejected`, `approved`, `sent`, atau `expired` oleh Sales Executive/Sales Admin pemilik atau Sales Manager/Admin (`QuotationPolicy::revise`); status Draft dan peran tanpa izin atau pemilik lain mendapat 403
- [x] Revision membuat Quotation baru: `uuid` baru, status `draft`, `is_latest = true`, `revision_number = parent + 1`, `root_quotation_id` = root (`root_quotation_id ?? parent.id`), `parent_quotation_id` = dokumen yang direvisi, dan `created_by` = pelaku
- [x] Nomor Revision = nomor root + `-Rev<n>` (`-Rev1`, `-Rev2`, dst.) tanpa mengubah `document_sequences`
- [x] Dokumen lama ditandai `is_latest = false`, statusnya tidak diubah, dan menjadi arsip baca-saja: tidak dapat diedit, di-submit, atau direvisi ulang
- [x] Revision menyalin header (Customer, tanggal, `valid_until`, termin, S&K, Discount global, `tax_rate`) dan seluruh item snapshot Parent, menghitung ulang total server, serta mengosongkan `rejection_reason` pada Draft baru
- [x] Log `revised` tercatat pada Quotation baru dengan pelaku dan IP
- [x] Clone dapat dibuat oleh pengguna berizin membuat Quotation yang boleh melihat Quotation sumber; dokumen baru berstatus `draft`, `revision_number = 0`, `root_quotation_id`/`parent_quotation_id = NULL`, bernomor baru dari `DocumentNumberGenerator` sesuai periode tanggal dokumen baru, dan `created_by` = pelaku
- [x] Clone menyalin Customer, header, dan item snapshot; boleh mengganti Customer ke Customer lain yang boleh dilihat pelaku; total dihitung ulang server; log `cloned` tercatat pada Quotation baru dengan pelaku dan IP
- [x] Halaman detail dan daftar menampilkan tombol Revision/Clone hanya sesuai izin dan status, penanda Revision/arsip, serta rantai revisi dapat ditelusuri
- [x] Feature test HTTP (Pest, PostgreSQL) mencakup Revision dari keempat status sah, nomor `-RevN` berurutan, relasi root/parent/revision, penandaan `is_latest`, salinan item dan total, 403 Draft/tanpa izin, arsip lama tidak dapat diubah, Clone nomor baru + Draft, dan Clone lintas Customer

## Comments

- Commit `37ecc42`: `CreateQuotationRevisionAction` dan `CloneQuotationAction` transaksional; revisi memakai nomor root + `-RevN` tanpa `document_sequences`, menandai dokumen lama `is_latest = false` sebagai arsip baca-saja; Clone selalu Draft bernomor baru lintas Customer. Halaman detail/daftar menampilkan tombol, penanda Revision/arsip, dan rantai revisi. Feature test Revision/Clone mencakup keempat status sah, rantai relasi, 403, dan Clone lintas Customer.
