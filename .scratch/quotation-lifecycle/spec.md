# Spec irisan 4: Quotation Lifecycle (Fase 4)

## Problem Statement

Draft Quotation sudah bisa dibuat dan dihitung, tetapi belum ada kendali siklus hidup: siapa yang boleh mengajukan, menyetujui, menolak, mengirim, dan menutup penawaran; bagaimana riwayat revisi dan clone dijaga; serta bagaimanaQuotation `Sent` yang lewat `valid_until` otomatis menjadi `Expired`. Tanpa ini, penawaran tidak bisa diproses secara resmi dan jejak audit tidak lengkap.

## Solution

Modul siklus status sesuai MVP-05 dan MVP-04/07:

- **State machine `QuotationStatus`** — transisi sah `Draft → Submitted → Approved|Rejected`, `Approved → Sent`, `Sent → Accepted|Declined|Expired`, `Expired → Draft` (via Revision); setiap transisi memvalidasi izin, menulis `quotation_logs`, dan memperbarui kolom waktu/approver/`rejection_reason` yang relevan.
- **Revision & Clone** — Revision membuat Quotation baru bernomor `<nomor root>-RevN`, menandai dokumen lama `is_latest = false`, menyalin header dan item; Clone membuat Quotation baru bernomor baru berstatus `draft` untuk Customer yang sama/berbeda.
- **Kedaluwarsa otomatis** — scheduler harian mengubah `Sent` dengan `valid_until < hari ini (WIB)` menjadi `Expired` dan mencatat log dengan `user_id = NULL`.
- **UI aksi** — tombol aksi pada halaman detail Quotation sesuai status dan izin pengguna.

## User Stories

1. Sebagai Sales Executive, saya ingin mengajukan Draft milik saya ke Manager, supaya penawaran masuk antrean persetujuan.
2. Sebagai Sales Manager dan Admin, saya ingin mengajukan Draft siapa pun, supaya saya bisa membantu tim menyelesaikan draf.
3. Sebagai Sales Admin, saya ingin mengajukan Draft milik saya sendiri, supaya draf yang saya siapkan bisa diproses.
4. Sebagai Sales Manager, saya ingin melihat Draft yang sudah diajukan berstatus `Submitted`, supaya saya tahu mana yang menunggu keputusan.
5. Sebagai pengguna, saya ingin total Quotation dihitung ulang server saat submit, supaya angka yang diajukan selalu benar dan tidak bisa dimanipulasi.
6. Sebagai Sales Manager dan Admin, saya ingin menyetujui Quotation `Submitted` dengan satu klik, supaya penawaran boleh dikirim ke Customer.
7. Sebagai Sales Manager dan Admin, saya ingin menolak Quotation `Submitted` dengan alasan wajib, supaya sales tahu apa yang harus diperbaiki.
8. Sebagai pengguna, saya ingin penolakan tanpa alasan ditolak validasi, supaya `rejection_reason` selalu terisi pada status `Rejected`.
9. Sebagai Director, saya ingin tidak bisa menyetujui/menolak pada MVP single-tier, supaya kewenangan approval mengikuti matriks (`sales_manager`/`admin`).
10. Sebagai pengguna, saya ingin Quotation `Approved` bisa ditandai `Sent` oleh Sales Executive pemiliknya, Sales Manager, Admin, atau Sales Admin yang berhak, supaya status pengiriman ke Customer tercatat.
11. Sebagai Sales Executive, saya ingin menandai Quotation `Sent` milik saya sebagai `Accepted` atau `Declined`, supaya keputusan Customer tercatat.
12. Sebagai Sales Manager dan Admin, saya ingin menutup Quotation `Sent` siapa pun sebagai `Accepted` atau `Declined`, supaya data tim tetap mutakhir.
13. Sebagai Sales Admin, saya ingin tidak bisa menutup Quotation, supaya keputusan akhir tetap di tangan sales/manager.
14. Sebagai Director dan Finance, saya ingin semua aksi transisi mengembalikan 403, supaya peran lihat-saja tidak mengubah dokumen.
15. Sebagai pengguna, saya ingin setiap transisi menulis `quotation_logs` berisi pelaku, aksi, status asal/tujuan, catatan, dan IP, supaya jejak audit lengkap.
16. Sebagai pengguna, saya ingin transisi dari status yang tidak sah ditolak (403/422) tanpa mengubah status, supaya state machine tidak bisa dilompati.
17. Sebagai pengguna, saya ingin kolom waktu (`submitted_at`, `approved_at`, `sent_at`, `accepted_at`), `approved_by`, dan `rejection_reason` terisi sesuai transisi, supaya riwayat waktu dokumen akurat.
18. Sebagai Sales Executive, saya ingin membuat Revision dari Quotation `Rejected`, `Approved`, `Sent`, atau `Expired` milik saya, supaya penawaran bisa dinegosiasikan ulang.
19. Sebagai Sales Manager dan Admin, saya ingin membuat Revision dari Quotation siapa pun pada status sah, supaya negosiasi tim tetap bisa ditindaklanjuti.
20. Sebagai Sales Admin, saya ingin membuat Revision dari Quotation milik saya pada status sah, supaya saya bisa membantu memperbarui draf.
21. Sebagai pengguna, saya ingin Revision selalu bernomor `<nomor root>-Rev1`, `-Rev2`, dst. tanpa mengambil nomor urut baru di `document_sequences`, supaya penomoran revisi konsisten.
22. Sebagai pengguna, saya ingin Revision membawa `root_quotation_id`, `parent_quotation_id`, dan `revision_number` yang benar, supaya rantai revisi bisa ditelusuri.
23. Sebagai pengguna, saya ingin dokumen lama yang sudah direvisi ditandai `is_latest = false` dan bersifat arsip baca-saja, supaya tidak ada dua versi aktif dan riwayat tidak berubah.
24. Sebagai Sales Executive, saya ingin tidak bisa mengedit atau menghapus dokumen lama hasil revisi, supaya arsip aman.
25. Sebagai Sales Manager dan Admin, saya ingin melihat seluruh Revision dalam rantai, supaya saya bisa membandingkan versi.
26. Sebagai pengguna, saya ingin Revision baru menyalin seluruh item snapshot dan header (Customer, tanggal, termin, S&K, Discount, `tax_rate`) dari Parent, lalu bisa diedit sebagai Draft baru, supaya negosiasi berlanjut tanpa mengetik ulang.
27. Sebagai pengguna berizin, saya ingin membuat Clone dari Quotation mana pun yang boleh saya lihat, supaya penawaran serupa untuk Customer sama/berbeda bisa cepat dibuat.
28. Sebagai pengguna, saya ingin Clone selalu mendapat nomor `QT/YYYY/MM/NNNN` baru dan berstatus `draft`, supaya clone adalah dokumen mandiri, bukan Revision.
29. Sebagai pengguna, saya ingin log `revised` dan `cloned` tercatat pada Quotation baru, supaya asal dokumen bisa diaudit.
30. Sebagai sistem/scheduler, saya ingin setiap hari mengubah `Sent` yang `valid_until`-nya sudah lewat tanggal WIB hari ini menjadi `Expired`, supaya penawaran basi tidak menunggu selamanya.
31. Sebagai sistem, saya ingin transisi `Expired` otomatis menulis log dengan `user_id = NULL` dan status asal/tujuan, supaya audit membedakan aksi sistem dan manusia.
32. Sebagai pengguna, saya ingin `Sent` yang `valid_until` masih hari ini (WIB) belum dianggap kedaluwarsa, supaya batas tanggal dihitung benar.
33. Sebagai Sales Executive, saya ingin Quotation `Expired` milik saya bisa direvisi menjadi Draft baru `Rev N+1`, supaya peluang yang masih hidup bisa dilanjutkan.
34. Sebagai pengguna, saya ingin halaman detail menampilkan tombol aksi yang relevan dengan status dan izin saya saja, supaya tidak ada tombol yang pasti gagal 403.
35. Sebagai pengguna, saya ingin aksi transisi mengembalikan ke halaman detail dengan umpan balik sukses, supaya alur kerja tetap di tempat yang sama.

## Implementation Decisions

- **Ruang lingkup**: seluruh aksi siklus hidup Quotation di atas Draft Builder. Tidak menambah tabel/kolom baru; memakai enum `QuotationStatus`, tabel `quotations`, `quotation_items`, `quotation_logs`, `document_sequences` yang sudah ada.
- **State machine**: transisi sah mengikuti `QuotationStatus::allowedTransitions()` dan `docs/uml.md` §1. Aksi yang disediakan:
    - Submit (`draft → submitted`): Policy `submit`; hitung ulang total server sebelum menyimpan; isi `submitted_at`.
    - Approve (`submitted → approved`): Policy `approve` (`sales_manager`/`admin`); isi `approved_by` dan `approved_at`.
    - Reject (`submitted → rejected`): Policy `approve`; `rejection_reason` wajib dan disimpan; `approved_by` tidak diisi; catatan log berisi alasan.
    - Send (`approved → sent`): Policy khusus/`export`+kepemilikan; isi `sent_at`. Peran yang boleh: Sales Executive pemilik, Sales Manager, Admin, Sales Admin sesuai kepemilikan; Director/Finance ditolak.
    - Close (`sent → accepted|declined`): Policy `close`; isi `accepted_at` hanya untuk `accepted`; `declined` tidak mengisi `accepted_at`. Sales Admin ditolak (tanpa `quotations.close`).
    - Expire (`sent → expired`): hanya scheduler; `user_id = NULL` pada log.
    - Revision membentuk Draft baru (`Rejected/Approved/Sent/Expired → Draft` baru): dokumen lama tidak diubah statusnya; Draft baru yang mewarisi rantai revisi.
- **Kolom waktu & pengisi**: `submitted_at`, `approved_at`, `sent_at`, `accepted_at` disimpan UTC; `approved_by` hanya diisi saat approve. `rejection_reason` diisi saat reject dan dikosongkan saat Revision dibuat (Draft baru tidak membawa alasan penolakan) atau tetap tersimpan di dokumen lama.
- **Policy penyesuaian**: `QuotationPolicy::update` dan `submit` mensyaratkan Draft `is_latest = true` dan kepemilikan yang sama seperti sekarang; aksi `send` memakai izin/aksi baru yang mengikuti matriks PRD (SE pemilik, SM/Admin semua, Sales Admin miliknya); `close` sesuai policy eksisting (`quotations.close` + kepemilikan, Sales Admin tanpa izin); `approve` tetap single-tier SM/Admin; `revise` dan `export` memakai policy eksisting. Semua otorisasi lewat Policy/Gate, bukan cek peran langsung di controller.
- **Action/Service**: satu `TransitionQuotationStatusAction` (atau ekuivalen) menangani perpindahan status: memeriksa transisi `allowedTransitions()`, mengisi kolom waktu/approver/alasan, dan menulis `quotation_logs` (`action`, `from_status`, `to_status`, `notes`, `ip_address`, `user_id`) dalam satu transaksi; dipakai oleh controller approver, submit, send, close, dan scheduler (`user_id = null`).
- **Revision**: service/action `CreateQuotationRevisionAction`: memeriksa status sah + izin `revise`; dalam transaksi memindai dokumen root (`root_quotation_id ?? id`), menghitung `revision_number = parent.revision_number + 1` untuk parent terbaru pada rantai (dokumen `is_latest`), membuat Quotation baru dengan `uuid` baru, `created_by` = pelaku, `root_quotation_id` = root id, `parent_quotation_id` = dokumen yang direvisi, `quotation_number = root.quotation_number + '-Rev' . n`, status Draft, `is_latest = true`, `revision_number = n`, menyalin header dan item Parent (termasuk `tax_rate`, total dihitung ulang server), menandai dokumen lama `is_latest = false`, dan menulis log `revised` pada Quotation baru. Nomor urut `document_sequences` tidak disentuh.
- **Clone**: `CloneQuotationAction`: membuat Quotation baru berstatus Draft dengan `uuid` baru, `created_by` = pelaku, nomor baru dari `DocumentNumberGenerator` dengan `quotation_date` hari ini (WIB) atau tanggal yang ditentukan user, `root_quotation_id`/`parent_quotation_id` `NULL`, `revision_number = 0`, menyalin header & item (snapshot) serta `tax_rate` dari sumber, menghitung ulang total server, dan menulis log `cloned`. Clone boleh untuk Customer mana pun yang boleh dilihat pelaku; izin clone mengikuti izin membuat Quotation (`create`) dan melihat sumber (`view`).
- **Dokumen lama read-only**: dokumen `is_latest = false` tidak bisa diedit, di-submit, atau direvisi ulang; hanya bisa dilihat dan diekspor bila berhak. UI menampilkan penanda arsip.
- **Scheduler**: command/console kernel harian (zona waktu WIB) mencari Quotation `status = sent` dan `valid_until < tanggal hari ini WIB`, lalu mentransisikan ke `expired` lewat action yang sama dengan `user_id = null`; aman dijalankan berulang (idempoten). Daftar `Sent` yang sudah lewat tidak pernah mengubah status lain.
- **UI**: halaman detail Quotation menampilkan header, item, total, status, riwayat log, dan tombol aksi (Submit, Approve, Reject dengan dialog alasan, Send, Accepted/Declined, Revision, Clone) sesuai Policy; daftar menampilkan status dan penanda Revision/arsip. Semua form memakai helper Wayfinder dan Inertia.
- **Log**: aksi yang dicatat sesuai skema: `submitted`, `approved`, `rejected`, `sent`, `accepted`, `declined`, `expired`, `revised`, `cloned`; `from_status`/`to_status` diisi sesuai transisi; `notes` untuk alasan reject/catatan opsional.

## Testing Decisions

- **Seam utama**: HTTP Inertia feature test (Pest, PostgreSQL, `RefreshDatabase`) — `actingAs` user ber-role, aksi HTTP, status code/redirect, props Inertia, status & kolom `quotations`, isi `quotation_items`, dan baris `quotation_logs`. Prior art: `tests/Feature/Authorization/PolicyTest.php`, `tests/Feature/Admin/UserManagementTest.php`, test pelanggan/produk.
- **Scheduler**: feature test memanggil command/scheduler (misalnya `artisan('quotations:expire')` atau `schedule:run` bila command terdaftar) dengan perjalanan waktu WIB (`valid_until` kemarin, hari ini, besok), lalu memastikan hanya `Sent` kedaluwarsa yang berubah dan log `user_id = NULL` tertulis. Idempotensi diuji dengan menjalankan command dua kali.
- **Revision/Clone**: lewat HTTP; memeriksa nomor `-RevN`, `root_quotation_id`, `parent_quotation_id`, `revision_number`, `is_latest` lama/baru, item tersalin, total dihitung ulang, dan dokumen lama tetap bisa dilihat namun 403 untuk edit/submit/revisi.
- **Yang tidak diuji terpisah**: tidak ada unit test policy; matriks izin diuji via HTTP 403/200. Tampilan React dibuktikan lewat props Inertia dan `npm run check`/`types:check`/`build`.
- **Cakupan wajib**: seluruh transisi sah per peran (termasuk 403 SE/SA/Director/Finance sesuai matriks), transisi tidak sah (misalnya approve Draft, send Submitted, close Approved, submit ulang Submitted) ditolak tanpa mengubah status, reject tanpa alasan ditolak, penulisan log dan IP, `approved_by`/waktu terisi, revision dari keempat status sah, revision dari status Draft ditolak, clone menghasilkan nomor baru + draft, dan scheduler WIB batas hari.

## Out of Scope

- Export PDF dan verifikasi akhir Fase 5 (`.scratch/quotation-delivery/spec.md`).
- Approval bertingkat, ambang Director Rp1.000.000.000, dan batas diskon (ADV-01).
- Notifikasi email/WhatsApp, portal klien bertanda tangan (ADV-02, ADV-03), konversi Sales Order (ADV-04), dashboard win rate (ADV-05), pengingat otomatis (ADV-06).
- Penghapusan Quotation dan soft delete Quotation.
- Perubahan master data dan builder Draft di luar penyesuaian Policy `is_latest`.

## Further Notes

- Rujukan aturan bisnis: `docs/prd.md` §4.2–4.3, `docs/uml.md` §1, `docs/database-schema.md` §1.7/1.9, dan `docs/erd.md`.
- `QuotationStatus` sudah memiliki `allowedTransitions()` dan `canTransitionTo()` dari fondasi; gunakan keduanya sebagai sumber tunggal transisi sah.
- Spec ini bergantung pada `.scratch/quotation-builder/spec.md` (Draft builder, calculator, numbering, model item snapshot); blocker tiap tiket ditulis eksplisit.
