# 02: Buat Draft minimal dan penomoran otomatis

**What to build:** Pengguna berizin membuat Draft Quotation dari form tambah: pilih Customer yang boleh dilihat, isi `quotation_date`, `valid_until`, termin pembayaran (terisi awal dari `default_payment_terms` Customer), S&K (terisi awal dari `default_terms` profil perusahaan), dan satu item ad-hoc. Saat disimpan server menerbitkan nomor `QT/YYYY/MM/NNNN` secara transaksional berdasarkan periode `quotation_date` (kalender WIB), menyalin `tax_rate` dari profil perusahaan, menghitung total dasar di server, mencatat log `created`, lalu mengarah ke halaman detail. Tombol buat pada daftar hanya tampil bagi pengguna berizin `create`.

**Blocked by:** 01 — Daftar dan detail Quotation (read-only)

**Status:** done

- [x] Tombol buat pada daftar tampil hanya bagi pengguna berizin `create`; Director/Finance mendapat 403 saat mencoba membuat
- [x] Sales Executive hanya bisa memilih Customer miliknya; Customer mengikuti `CustomerPolicy` untuk peran lain (Sales Admin memiliki `customers.view.all` menurut role seeder); Sales Manager/Admin bisa memilih Customer mana pun yang belum di-soft-delete; Customer di luar hak akses ditolak validasi
- [x] Validasi header: `customer_id` wajib, `quotation_date` dan `valid_until` tanggal valid dengan `valid_until >= quotation_date`, `payment_terms` wajib, `terms_and_conditions` opsional
- [x] Validasi item minimal: minimal satu item, `item_name`/`unit` wajib, `quantity` numerik > 0 (maks 2 desimal), `unit_price` numerik ≥ 0 (maks 4 desimal sesuai `NUMERIC(19,4)`), `is_taxable` boolean; pesan galat per kolom
- [x] Nomor `QT/YYYY/MM/NNNN` terbit lewat generator `document_sequences` dengan `SELECT … FOR UPDATE` di transaksi yang sama dengan insert; periode baru mulai `0001`, ganti bulan/tahun reset, rollback transaksi tidak menghabiskan nomor
- [x] Draft tersimpan dengan `uuid` baru, `created_by` = pelaku, `status = draft`, `revision_number = 0`, `is_latest = true`, `product_id = NULL` untuk item ad-hoc, snapshot item sesuai input
- [x] `tax_rate` disalin dari `company_profiles.default_tax_rate` saat Draft dibuat
- [x] Total dasar (`line_total`, `subtotal`, `dpp_amount`, `tax_amount`, `grand_total`, diskon nol) dihitung server tanpa float; angka total kiriman klien diabaikan
- [x] Log `created` tercatat dengan `user_id` pelaku dan `ip_address` request
- [x] Form memakai Inertia + shadcn/ui dan Wayfinder; redirect ke detail dengan umpan balik sukses
- [x] Feature test HTTP (Pest, PostgreSQL) mencakup buat sukses + nomor otomatis, default termin/S&K, validasi header/item, scoping Customer, 403 peran/lintas pemilik, rollback penomoran, total tersimpan, dan log `created`
- [x] `npm run build`, `npm run types:check`, dan `npm run check` bersih

## Comments

- Scoping Customer mengikuti `CustomerPolicy` dan `RolePermissionSeeder` (sumber kebenaran PRD/foundation): `sales_admin` punya `customers.view.all`, sedangkan kepemilikan Quotation tetap `created_by` dirinya lewat `QuotationPolicy`.
- Kalkulasi total dasar dilakukan inline di `QuotationController` dengan BCMath; `QuotationCalculatorService` dan diskon proporsional dikerjakan pada tiket 04.
- `unit_price` dibatasi maksimal 4 desimal agar konsisten dengan kolom `NUMERIC(19,4)` dan skala BCMath.
- Rollback penomoran diuji lewat kegagalan request `store` (setelah nomor terbit) dan langsung terhadap `DocumentNumberGenerator`.
