# Database Schema Specification (PostgreSQL 18)

**Produk:** Enterprise Quotation Management System (QMS)
**Arsitektur:** Single-company (tanpa `company_id`)
**Konvensi:** `snake_case`, nama tabel jamak, `NUMERIC(19,4)` untuk seluruh nilai uang, timestamp disimpan **UTC** (ditampilkan WIB), tanggal dokumen adalah kalender WIB.

---

## 1. Spesifikasi Detail Tabel

### 1.1 `company_profiles` (Profil Perusahaan — Singleton)

Satu baris untuk seluruh instalasi. Saat penawaran dibuat, hanya tarif PPN (`default_tax_rate`) yang disalin ke `quotations.tax_rate`; export PDF membaca profil perusahaan terkini saat dokumen dirender.

| Kolom               | Tipe Data PostgreSQL | Constraint               | Keterangan                              |
| :------------------ | :------------------- | :----------------------- | :-------------------------------------- |
| `id`                | `BIGSERIAL`          | `PRIMARY KEY`            | Selalu `1`                              |
| `name`              | `VARCHAR(150)`       | `NOT NULL`               | Nama resmi PT/CV                        |
| `code`              | `VARCHAR(10)`        | `UNIQUE NOT NULL`        | Kode singkat perusahaan (misal: `KREV`) |
| `npwp`              | `VARCHAR(30)`        | `NULL`                   | NPWP perusahaan                         |
| `address`           | `TEXT`               | `NOT NULL`               | Alamat lengkap untuk kop surat          |
| `phone`             | `VARCHAR(30)`        | `NOT NULL`               | Telepon kantor                          |
| `email`             | `VARCHAR(150)`       | `NOT NULL`               | Email resmi                             |
| `logo_path`         | `VARCHAR(255)`       | `NULL`                   | Path di `storage/app/public/logos`      |
| `bank_account_info` | `TEXT`               | `NULL`                   | Informasi rekening pembayaran           |
| `default_terms`     | `TEXT`               | `NULL`                   | Template Syarat & Ketentuan             |
| `default_tax_rate`  | `NUMERIC(5,2)`       | `NOT NULL DEFAULT 11.00` | Tarif PPN default (%)                   |
| `created_at`        | `TIMESTAMP`          | `NULL`                   |                                         |
| `updated_at`        | `TIMESTAMP`          | `NULL`                   |                                         |

### 1.2 `users` (Pengguna Aplikasi)

| Kolom               | Tipe Data PostgreSQL | Constraint              | Keterangan                     |
| :------------------ | :------------------- | :---------------------- | :----------------------------- |
| `id`                | `BIGSERIAL`          | `PRIMARY KEY`           |                                |
| `name`              | `VARCHAR(150)`       | `NOT NULL`              | Nama lengkap                   |
| `email`             | `VARCHAR(150)`       | `UNIQUE NOT NULL`       | Email login                    |
| `email_verified_at` | `TIMESTAMP`          | `NULL`                  | Bawaan starter kit             |
| `password`          | `VARCHAR(255)`       | `NOT NULL`              | Hash (Argon2/Bcrypt)           |
| `remember_token`    | `VARCHAR(100)`       | `NULL`                  | Bawaan starter kit             |
| `is_active`         | `BOOLEAN`            | `NOT NULL DEFAULT TRUE` | User nonaktif tidak bisa login |
| `created_at`        | `TIMESTAMP`          | `NULL`                  |                                |
| `updated_at`        | `TIMESTAMP`          | `NULL`                  |                                |

### 1.3 `roles`, `permissions`, `model_has_roles`, `role_has_permissions`

Tabel bawaan `spatie/laravel-permission` (jalankan publish migration sebelum migrate). Role yang di-seed:

| `roles.name`      | Label UI                            |
| :---------------- | :---------------------------------- |
| `sales_executive` | Sales Executive / Account Executive |
| `sales_manager`   | Sales Manager / Supervisor          |
| `admin`           | System Admin / IT Admin             |
| `director`        | Director / Head of Sales            |
| `finance`         | Finance / Commercial Controller     |
| `sales_admin`     | Sales Admin / Presales              |

### 1.4 `customers` (Master Pelanggan)

| Kolom                   | Tipe Data PostgreSQL | Constraint                      | Keterangan                                |
| :---------------------- | :------------------- | :------------------------------ | :---------------------------------------- |
| `id`                    | `BIGSERIAL`          | `PRIMARY KEY`                   |                                           |
| `sales_owner_id`        | `BIGINT`             | `NOT NULL REFERENCES users(id)` | PIC Sales pemegang klien                  |
| `company_name`          | `VARCHAR(200)`       | `NOT NULL`                      | Nama perusahaan klien                     |
| `pic_name`              | `VARCHAR(150)`       | `NOT NULL`                      | Nama kontak PIC                           |
| `pic_title`             | `VARCHAR(100)`       | `NULL`                          | Jabatan PIC                               |
| `email`                 | `VARCHAR(150)`       | `NULL`                          | Email PIC                                 |
| `phone`                 | `VARCHAR(30)`        | `NULL`                          | Telepon / WhatsApp                        |
| `npwp`                  | `VARCHAR(30)`        | `NULL`                          | NPWP klien                                |
| `billing_address`       | `TEXT`               | `NOT NULL`                      | Alamat penagihan                          |
| `default_payment_terms` | `VARCHAR(100)`       | `NULL`                          | Misal `Net 30`, `DP 50%`                  |
| `created_at`            | `TIMESTAMP`          | `NULL`                          |                                           |
| `updated_at`            | `TIMESTAMP`          | `NULL`                          |                                           |
| `deleted_at`            | `TIMESTAMP`          | `NULL`                          | Soft delete; histori penawaran tetap aman |

### 1.5 `products` (Master Produk & Jasa)

| Kolom         | Tipe Data PostgreSQL | Constraint              | Keterangan                                                     |
| :------------ | :------------------- | :---------------------- | :------------------------------------------------------------- |
| `id`          | `BIGSERIAL`          | `PRIMARY KEY`           |                                                                |
| `sku`         | `VARCHAR(50)`        | `NOT NULL`              | Kode unik (`UNIQUE` dengan partial index `deleted_at IS NULL`) |
| `name`        | `VARCHAR(200)`       | `NOT NULL`              | Nama produk/layanan                                            |
| `description` | `TEXT`               | `NULL`                  | Spesifikasi standar                                            |
| `type`        | `VARCHAR(20)`        | `NOT NULL`              | `goods` atau `service`                                         |
| `unit`        | `VARCHAR(30)`        | `NOT NULL`              | `unit`, `pcs`, `paket`, `mandays`                              |
| `base_price`  | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`    | Harga jual standar sebelum pajak                               |
| `cost_price`  | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`    | Harga modal (HPP); visibel terbatas, dasar margin ADV-01       |
| `is_taxable`  | `BOOLEAN`            | `NOT NULL DEFAULT TRUE` | Objek PPN                                                      |
| `is_active`   | `BOOLEAN`            | `NOT NULL DEFAULT TRUE` | Muncul di dropdown                                             |
| `created_at`  | `TIMESTAMP`          | `NULL`                  |                                                                |
| `updated_at`  | `TIMESTAMP`          | `NULL`                  |                                                                |
| `deleted_at`  | `TIMESTAMP`          | `NULL`                  | Soft delete                                                    |

### 1.6 `document_sequences` (Penomoran Terkunci)

| Kolom           | Tipe Data PostgreSQL | Constraint              | Keterangan            |
| :-------------- | :------------------- | :---------------------- | :-------------------- |
| `id`            | `BIGSERIAL`          | `PRIMARY KEY`           |                       |
| `prefix`        | `VARCHAR(20)`        | `NOT NULL DEFAULT 'QT'` | Awalan dokumen        |
| `year`          | `SMALLINT`           | `NOT NULL`              | Tahun 4 digit         |
| `month`         | `SMALLINT`           | `NOT NULL`              | Bulan 1–12            |
| `last_sequence` | `INTEGER`            | `NOT NULL DEFAULT 0`    | Nomor terakhir terbit |
| `created_at`    | `TIMESTAMP`          | `NULL`                  |                       |
| `updated_at`    | `TIMESTAMP`          | `NULL`                  |                       |

- **Unique:** `UNIQUE (prefix, year, month)`
- Pengambilan nomor: `SELECT … FOR UPDATE` dalam transaksi yang sama dengan insert penawaran.
- Revisi **tidak** memakai baris ini; nomor revisi = nomor dokumen root + `-RevN`.

### 1.7 `quotations` (Header Penawaran & Rantai Revisi)

| Kolom                  | Tipe Data PostgreSQL | Constraint                          | Keterangan                             |
| :--------------------- | :------------------- | :---------------------------------- | :------------------------------------- |
| `id`                   | `BIGSERIAL`          | `PRIMARY KEY`                       |                                        |
| `uuid`                 | `UUID`               | `UNIQUE NOT NULL`                   | ID publik di URL                       |
| `customer_id`          | `BIGINT`             | `NOT NULL REFERENCES customers(id)` | Pelanggan penerima                     |
| `created_by`           | `BIGINT`             | `NOT NULL REFERENCES users(id)`     | Pembuat dokumen                        |
| `approved_by`          | `BIGINT`             | `NULL REFERENCES users(id)`         | Penyetuju                              |
| `root_quotation_id`    | `BIGINT`             | `NULL REFERENCES quotations(id)`    | Rev 0 rantai revisi                    |
| `parent_quotation_id`  | `BIGINT`             | `NULL REFERENCES quotations(id)`    | Versi sebelumnya                       |
| `quotation_number`     | `VARCHAR(50)`        | `UNIQUE NOT NULL`                   | `QT/2026/12/0001`, `…-Rev1`            |
| `revision_number`      | `INTEGER`            | `NOT NULL DEFAULT 0`                | `0` = dokumen awal                     |
| `is_latest`            | `BOOLEAN`            | `NOT NULL DEFAULT TRUE`             | Penanda versi aktif                    |
| `status`               | `VARCHAR(20)`        | `NOT NULL DEFAULT 'draft'`          | Lihat §1.7.1                           |
| `quotation_date`       | `DATE`               | `NOT NULL`                          | Tanggal terbit (WIB)                   |
| `valid_until`          | `DATE`               | `NOT NULL`                          | Batas berlaku (WIB)                    |
| `payment_terms`        | `VARCHAR(150)`       | `NOT NULL`                          | Syarat pembayaran                      |
| `terms_and_conditions` | `TEXT`               | `NULL`                              | S&K khusus dokumen                     |
| `rejection_reason`     | `TEXT`               | `NULL`                              | Wajib saat `rejected`                  |
| `subtotal`             | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`                | Σ `line_total`                         |
| `discount_type`        | `VARCHAR(20)`        | `NOT NULL DEFAULT 'fixed'`          | `percentage` / `fixed`                 |
| `discount_value`       | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`                | Nilai input diskon global              |
| `discount_amount`      | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`                | Nominal diskon global                  |
| `dpp_amount`           | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`                | Dasar Pengenaan Pajak (basis kena PPN) |
| `tax_rate`             | `NUMERIC(5,2)`       | `NOT NULL DEFAULT 0`                | Tarif PPN saat dokumen dibuat          |
| `tax_amount`           | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`                | Nominal PPN                            |
| `grand_total`          | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`                | Total akhir                            |
| `submitted_at`         | `TIMESTAMP`          | `NULL`                              |                                        |
| `approved_at`          | `TIMESTAMP`          | `NULL`                              |                                        |
| `sent_at`              | `TIMESTAMP`          | `NULL`                              |                                        |
| `accepted_at`          | `TIMESTAMP`          | `NULL`                              |                                        |
| `created_at`           | `TIMESTAMP`          | `NULL`                              |                                        |
| `updated_at`           | `TIMESTAMP`          | `NULL`                              |                                        |

#### 1.7.1 Nilai `status`

`draft`, `submitted`, `approved`, `rejected`, `sent`, `accepted`, `declined`, `expired`.

Transisi sah (lihat `uml.md`): `draft → submitted → approved|rejected`; `rejected → draft` (via revisi); `approved → sent|draft` (revisi); `sent → accepted|declined|expired|draft` (revisi). Status akhir: `accepted`, `declined`, `expired`.

### 1.8 `quotation_items` (Detail Baris)

| Kolom             | Tipe Data PostgreSQL | Constraint                                             | Keterangan                                  |
| :---------------- | :------------------- | :----------------------------------------------------- | :------------------------------------------ |
| `id`              | `BIGSERIAL`          | `PRIMARY KEY`                                          |                                             |
| `quotation_id`    | `BIGINT`             | `NOT NULL REFERENCES quotations(id) ON DELETE CASCADE` | Header                                      |
| `product_id`      | `BIGINT`             | `NULL REFERENCES products(id) ON DELETE SET NULL`      | `NULL` = item ad-hoc                        |
| `sort_order`      | `INTEGER`            | `NOT NULL DEFAULT 0`                                   | Urutan tampilan                             |
| `item_name`       | `VARCHAR(200)`       | `NOT NULL`                                             | Snapshot nama                               |
| `description`     | `TEXT`               | `NULL`                                                 | Spesifikasi                                 |
| `unit`            | `VARCHAR(30)`        | `NOT NULL`                                             | Satuan                                      |
| `quantity`        | `NUMERIC(12,2)`      | `NOT NULL`                                             | Jumlah                                      |
| `unit_price`      | `NUMERIC(19,4)`      | `NOT NULL`                                             | Harga satuan (snapshot)                     |
| `discount_type`   | `VARCHAR(20)`        | `NOT NULL DEFAULT 'fixed'`                             | `percentage` / `fixed`                      |
| `discount_value`  | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`                                   | Input diskon baris                          |
| `discount_amount` | `NUMERIC(19,4)`      | `NOT NULL DEFAULT 0`                                   | Nominal diskon baris                        |
| `is_taxable`      | `BOOLEAN`            | `NOT NULL DEFAULT TRUE`                                | Kena PPN                                    |
| `line_total`      | `NUMERIC(19,4)`      | `NOT NULL`                                             | `(unit_price × quantity) − discount_amount` |
| `created_at`      | `TIMESTAMP`          | `NULL`                                                 |                                             |
| `updated_at`      | `TIMESTAMP`          | `NULL`                                                 |                                             |

### 1.9 `quotation_logs` (Audit Trail Immutable)

| Kolom          | Tipe Data PostgreSQL | Constraint                                             | Keterangan                                                                                                                |
| :------------- | :------------------- | :----------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------ |
| `id`           | `BIGSERIAL`          | `PRIMARY KEY`                                          |                                                                                                                           |
| `quotation_id` | `BIGINT`             | `NOT NULL REFERENCES quotations(id) ON DELETE CASCADE` | Dokumen                                                                                                                   |
| `user_id`      | `BIGINT`             | `NULL REFERENCES users(id) ON DELETE SET NULL`         | `NULL` = sistem/cron                                                                                                      |
| `action`       | `VARCHAR(50)`        | `NOT NULL`                                             | `created`, `updated`, `submitted`, `approved`, `rejected`, `revised`, `sent`, `accepted`, `declined`, `expired`, `cloned` |
| `from_status`  | `VARCHAR(20)`        | `NULL`                                                 | Status asal                                                                                                               |
| `to_status`    | `VARCHAR(20)`        | `NULL`                                                 | Status tujuan                                                                                                             |
| `notes`        | `TEXT`               | `NULL`                                                 | Catatan / alasan penolakan                                                                                                |
| `ip_address`   | `VARCHAR(45)`        | `NULL`                                                 | IPv4/IPv6                                                                                                                 |
| `created_at`   | `TIMESTAMP`          | `NOT NULL DEFAULT CURRENT_TIMESTAMP`                   |                                                                                                                           |

---

## 2. Aturan Perhitungan (dipakai `QuotationCalculatorService`)

```
gross_line       = unit_price × quantity
discount_amount  = percentage ? gross_line × discount_value / 100 : discount_value
line_total       = gross_line − discount_amount

subtotal         = Σ line_total
discount_amount  = percentage ? subtotal × discount_value / 100 : discount_value
share_i          = discount_amount × line_total_i / subtotal        (alokasi proporsional)
net_i            = line_total_i − share_i
dpp_amount       = Σ net_i  untuk baris is_taxable = true
tax_amount       = dpp_amount × tax_rate / 100
grand_total      = Σ net_i + tax_amount
```

Contoh: baris kena PPN 1.000.000 + baris non-PPN 500.000, diskon global 150.000 → share 100.000 / 50.000; DPP = 900.000; PPN 11% = 99.000; grand total = (1.500.000 - 150.000) + 99.000 = 1.449.000.

- Semua operasi `BCMath` skala 4; pembulatan _half-up_ ke 0 desimal saat menyimpan.
- Nilai uang dari klien selalu dihitung ulang di server.

---

## 3. Indeks Performa PostgreSQL

```sql
CREATE INDEX idx_quotations_list ON quotations (is_latest, status, created_at DESC);
CREATE INDEX idx_quotations_expiry ON quotations (status, valid_until) WHERE status = 'sent';
CREATE INDEX idx_quotations_customer ON quotations (customer_id, created_at DESC);
CREATE INDEX idx_quotations_root ON quotations (root_quotation_id, revision_number);
CREATE INDEX idx_quotations_created_by ON quotations (created_by, created_at DESC);
CREATE INDEX idx_customers_company_name ON customers (company_name);
CREATE INDEX idx_customers_sales_owner ON customers (sales_owner_id);
CREATE UNIQUE INDEX idx_products_sku ON products (sku) WHERE deleted_at IS NULL;
CREATE UNIQUE INDEX idx_document_sequences_period ON document_sequences (prefix, year, month);
CREATE INDEX idx_quotation_logs_quotation ON quotation_logs (quotation_id, created_at);
```

---

## 4. Seed Wajib

- 1 baris `company_profiles` (nilai placeholder, diisi Admin lewat UI).
- 6 role + permission mapping sesuai matriks di `prd.md`.
- 1 user Admin dari `ADMIN_EMAIL` (default `admin@qms.local`) + `ADMIN_PASSWORD` (wajib diisi di `.env`; seeder gagal bila kosong).
