# 05: Ubah Draft, otorisasi kepemilikan, dan log updated

**What to build:** Pengguna berizin mengubah Draft Quotation yang sudah ada lewat form edit yang terisi seluruh header, baris item snapshot, dan Discount. Server mengganti seluruh baris item secara utuh, menghitung ulang total, mempertahankan `tax_rate` yang tersalin saat Draft dibuat, mencatat log `updated`, dan menolak perubahan dari pengguna/status yang tidak berhak. Item yang produknya kemudian dinonaktifkan tetap tampil di form edit sebagai snapshot dan tidak hilang.

**Blocked by:** 04 — Diskon baris/global, kalkulasi proporsional, dan preview live

**Status:** ready-for-agent

- [ ] Form edit memuat prefilled header, seluruh item snapshot (termasuk ad-hoc), dan Discount; tombol ubah pada daftar/detail hanya tampil bila `QuotationPolicy::update` mengizinkan
- [ ] Sales Executive dan Sales Admin hanya bisa mengubah Draft miliknya; Sales Manager dan Admin bisa mengubah Draft siapa pun; Director/Finance dan pengguna lain mendapat 403
- [ ] Draft milik sales lain, Quotation berstatus selain Draft, dan pengguna tanpa izin mendapat 403 tanpa mengubah data
- [ ] Update mengganti seluruh baris item secara utuh (tidak menyisakan baris yatim), mempertahankan `sort_order`, dan menghitung ulang seluruh total di server; total kiriman klien diabaikan
- [ ] `tax_rate`, `quotation_number`, `created_by`, `uuid`, dan `status = draft` tidak berubah saat update
- [ ] Produk yang sudah nonaktif/terhapus pada item lama tetap tampil sebagai snapshot, tetapi tidak dapat dipilih untuk baris baru
- [ ] Log `updated` tercatat dengan `user_id` pelaku dan `ip_address`; log `created` sebelumnya tetap ada
- [ ] Validasi header/item/Discount yang sama berlaku saat update dengan pesan galat per kolom
- [ ] Feature test HTTP (Pest, PostgreSQL) mencakup update sukses oleh pemilik dan Sales Manager/Admin, penggantian baris utuh, rekalkulasi total, `tax_rate` tidak berubah, snapshot produk nonaktif tetap tampil, 403 lintas pemilik/non-Draft/Director/Finance, dan log `updated`
- [ ] `npm run build`, `npm run types:check`, dan `npm run check` bersih
