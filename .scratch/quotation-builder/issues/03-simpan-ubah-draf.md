# 03: Simpan dan ubah Draft Quotation

**What to build:** Backend Quotation Builder: route daftar, detail, tambah, dan ubah Draft (URL memakai `uuid`), controller dengan otorisasi `QuotationPolicy`, validasi header dan item (katalog aktif atau ad-hoc snapshot), perhitungan ulang total server, penomoran otomatis saat create, penggantian seluruh baris saat update, pencatatan `quotation_logs` (`created`/`updated`), serta halaman placeholder Inertia agar respons halaman dapat dirender.

**Blocked by:** 01 — QuotationCalculatorService, 02 — DocumentNumberGenerator

**Status:** ready-for-agent

- [ ] Daftar Quotation menampilkan Quotation yang boleh dilihat sesuai `QuotationPolicy::view` (SE/Sales Admin miliknya, SM/Admin/Director/Finance semua) dengan props aman tanpa `cost_price`
- [ ] Detail Quotation (read-only) menampilkan header, item snapshot, total tersimpan, dan status; pengguna tanpa hak lihat mendapat 403
- [ ] Semua role berizin `create` (SE, SM, Admin, Sales Admin) dapat menyimpan Draft; `created_by` = user pembuat; Director/Finance mendapat 403
- [ ] Customer yang dipilih wajib ada, belum di-soft-delete, dan boleh dilihat pengguna sesuai scoping pelanggan (SE hanya pelanggan miliknya)
- [ ] `valid_until` wajib tanggal dan tidak lebih awal dari `quotation_date`; `payment_terms` wajib; `terms_and_conditions` opsional
- [ ] `tax_rate` disalin dari `company_profiles.default_tax_rate` saat Draft dibuat dan tidak berubah saat update
- [ ] Minimal satu item; item katalog hanya dari produk belum terhapus dan `is_active = true`, snapshot nama/deskripsi/satuan/harga/`is_taxable`/`product_id`; item ad-hoc `product_id = NULL` boleh
- [ ] Validasi item: quantity > 0 (maks 2 desimal), `unit_price` ≥ 0, `discount_type` ∈ `percentage`/`fixed`, `discount_value` ≥ 0, persentase ≤ 100, Discount fixed baris ≤ `gross_line`, Discount fixed global ≤ `subtotal`; galat per kolom
- [ ] Total (`subtotal`, `discount_amount`, `dpp_amount`, `tax_amount`, `grand_total`, `line_total`, `discount_amount` baris) selalu dihitung ulang server; angka total dari request diabaikan
- [ ] Nomor Quotation dibuat lewat `DocumentNumberGenerator` dalam transaksi yang sama dengan insert; `status = draft`, `uuid` baru, `revision_number = 0`, `is_latest = true`
- [ ] Update hanya untuk Draft milik/kelola pengguna (`QuotationPolicy::update`), mengganti seluruh baris item, menghitung ulang total, dan menulis log `updated`
- [ ] Request update Draft milik sales lain atau non-Draft mendapat 403; Director/Finance 403
- [ ] Log `created` dan `updated` tercatat dengan `user_id` pelaku dan `ip_address`
- [ ] Shared prop sidebar untuk menu Quotation (`canViewQuotations`) mengikuti izin lihat; menu tampil hanya bila berhak
- [ ] Feature test HTTP (Pest, PostgreSQL) mencakup props daftar/detail, buat sukses + nomor otomatis, snapshot produk & ad-hoc, validasi header/item/Discount, 403 lintas pemilik dan peran, update Draft, dan total tersimpan
- [ ] `npm run build` sukses untuk halaman placeholder yang dirender test
