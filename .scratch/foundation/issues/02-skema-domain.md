# 02: Skema domain, model, dan enum status

**What to build:** Database memiliki seluruh tabel domain sesuai `docs/database-schema.md` beserta model Eloquent, factory, dan enum status penawaran. Menjadi fondasi bagi fitur pelanggan, produk, dan penawaran berikutnya.

**Blocked by:** 01 — Baseline proyek

**Status:** ready-for-agent

- [ ] `migrate:fresh` berhasil membuat `company_profiles`, `users` (+`is_active`), `customers`, `products` (+`cost_price`), `document_sequences`, `quotations`, `quotation_items`, `quotation_logs`
- [ ] Unique constraint `document_sequences (prefix, year, month)`, `products.sku` (partial, hanya baris belum terhapus), `quotations.uuid`, `quotations.quotation_number` terpasang
- [ ] Model tersedia dengan relasi: Quotation → Customer/Creator/Approver/Root/Parent/Items/Logs, Customer → Sales Owner, Product → Items
- [ ] Factory tersedia untuk Customer, Product, Quotation, QuotationItem
- [ ] Enum `QuotationStatus` memuat 8 status dengan label tampilan; fungsi pengecekan transisi sah mengikuti tabel di spec
- [ ] Unit test tabel transisi hijau (termasuk penolakan transisi dari status akhir)
- [ ] Satu baris `company_profiles` ter-seed dengan nilai placeholder
