# 02: Skema domain, model, dan enum status

**What to build:** Database memiliki seluruh tabel domain sesuai `docs/database-schema.md` beserta model Eloquent, factory, dan enum status penawaran. Menjadi fondasi bagi fitur pelanggan, produk, dan penawaran berikutnya.

**Blocked by:** 01 — Baseline proyek

**Status:** done

- [x] `migrate:fresh` berhasil membuat `company_profiles`, `users` (+`is_active`), `customers`, `products` (+`cost_price`), `document_sequences`, `quotations`, `quotation_items`, `quotation_logs`
- [x] Unique constraint `document_sequences (prefix, year, month)`, `products.sku` (partial, hanya baris belum terhapus), `quotations.uuid`, `quotations.quotation_number` terpasang
- [x] Model tersedia dengan relasi: Quotation → Customer/Creator/Approver/Root/Parent/Items/Logs, Customer → Sales Owner, Product → Items
- [x] Factory tersedia untuk Customer, Product, Quotation, QuotationItem
- [x] Enum `QuotationStatus` memuat 8 status dengan label tampilan; fungsi pengecekan transisi sah mengikuti tabel di spec
- [x] Unit test tabel transisi hijau (termasuk penolakan transisi dari status akhir)
- [x] Satu baris `company_profiles` ter-seed dengan nilai placeholder

**Catatan penyelesaian:**

- Nama indeks dan indeks parsial dibuat lewat `DB::statement` karena `Blueprint` tidak mendukung `DESC` maupun `WHERE`.
- `expired` tetap punya satu transisi keluar (`→ draft`) sesuai spec; status akhir murni hanya `accepted` dan `declined`.
- `QuotationLog` memakai `UPDATED_AT = null` karena tabel hanya punya `created_at`.
- `DatabaseSeeder` tidak lagi membuat user `test@example.com`; Admin dari `ADMIN_EMAIL` menyusul di tiket role/user.
- `vp check` menemukan format markdown docs yang belum rapi; seluruh `docs/*.md` diformat ulang (perubahan kosmetik) agar `npm run check` hijau.
- CI `tests` diberi service `postgres:18`, `env DB_*`, dan step pembuatan `db_qms_test` supaya `composer setup` tidak lagi gagal koneksi.
- `tests/Feature/DomainSchemaTest.php` menembak model/constraint langsung (belum ada endpoint HTTP). Pengecualian seam ini dicatat karena spec hanya mengizinkan pengecualian unit test transisi.
