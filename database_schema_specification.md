# Database Schema Specification (PostgreSQL 16)
**Produk:** Enterprise Quotation Management System (QMS)  
**Konvensi:** `snake_case`, jamak untuk nama tabel, `NUMERIC(19,4)` untuk seluruh nilai uang.  

---

## 1. Spesifikasi Detail Tabel

### 1.1 `companies` (Profil Perusahaan & Pengaturan Default)
Menyimpan identitas kop surat perusahaan untuk dicetak pada dokumen penawaran.

| Kolom | Tipe Data PostgreSQL | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | ID internal perusahaan |
| `name` | `VARCHAR(150)` | `NOT NULL` | Nama resmi PT/CV |
| `code` | `VARCHAR(10)` | `UNIQUE NOT NULL` | Kode singkat perusahaan (misal: `KREV`) |
| `npwp` | `VARCHAR(30)` | `NULL` | Nomor Pokok Wajib Pajak perusahaan |
| `address` | `TEXT` | `NOT NULL` | Alamat lengkap untuk kop surat |
| `phone` | `VARCHAR(30)` | `NOT NULL` | Nomor telepon kantor |
| `email` | `VARCHAR(150)` | `NOT NULL` | Email resmi perusahaan |
| `logo_path` | `VARCHAR(255)` | `NULL` | Path file logo di `storage/app/public/logos` |
| `bank_account_info` | `TEXT` | `NULL` | Informasi rekening tujuan pembayaran |
| `default_terms` | `TEXT` | `NULL` | Template bawaan Syarat & Ketentuan |
| `default_tax_rate` | `NUMERIC(5,2)` | `NOT NULL DEFAULT 11.00` | Tarif PPN default (%) |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu diperbarui |

### 1.2 `users` (Pengguna Aplikasi)

| Kolom | Tipe Data PostgreSQL | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | ID internal user |
| `company_id` | `BIGINT` | `NOT NULL REFERENCES companies(id)` | Perusahaan tempat user bekerja |
| `name` | `VARCHAR(150)` | `NOT NULL` | Nama lengkap user |
| `email` | `VARCHAR(150)` | `UNIQUE NOT NULL` | Email login |
| `password` | `VARCHAR(255)` | `NOT NULL` | Hash password (Bcrypt/Argon2) |
| `is_active` | `BOOLEAN` | `NOT NULL DEFAULT TRUE` | Status aktif akun |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu diperbarui |

### 1.3 `customers` (Master Pelanggan)

| Kolom | Tipe Data PostgreSQL | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | ID internal pelanggan |
| `company_id` | `BIGINT` | `NOT NULL REFERENCES companies(id)` | Pemilik data master |
| `sales_owner_id` | `BIGINT` | `NOT NULL REFERENCES users(id)` | PIC Sales yang memegang klien |
| `company_name` | `VARCHAR(200)` | `NOT NULL` | Nama perusahaan klien |
| `pic_name` | `VARCHAR(150)` | `NOT NULL` | Nama kontak PIC klien |
| `pic_title` | `VARCHAR(100)` | `NULL` | Jabatan PIC (misal: *Purchasing Manager*) |
| `email` | `VARCHAR(150)` | `NULL` | Email PIC klien |
| `phone` | `VARCHAR(30)` | `NULL` | Nomor telepon / WhatsApp klien |
| `npwp` | `VARCHAR(30)` | `NULL` | NPWP perusahaan klien |
| `billing_address` | `TEXT` | `NOT NULL` | Alamat penagihan klien |
| `default_payment_terms` | `VARCHAR(100)` | `NULL` | Termin default (misal: `Net 30`, `DP 50%`) |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu diperbarui |
| `deleted_at` | `TIMESTAMP` | `NULL` | Soft delete agar histori lama tetap aman |

### 1.4 `products` (Master Produk & Jasa)

| Kolom | Tipe Data PostgreSQL | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | ID internal produk |
| `company_id` | `BIGINT` | `NOT NULL REFERENCES companies(id)` | Pemilik katalog |
| `sku` | `VARCHAR(50)` | `NOT NULL` | Kode SKU unik per perusahaan |
| `name` | `VARCHAR(200)` | `NOT NULL` | Nama produk atau layanan jasa |
| `description` | `TEXT` | `NULL` | Spesifikasi standar item |
| `type` | `VARCHAR(20)` | `NOT NULL` | `goods` atau `service` |
| `unit` | `VARCHAR(30)` | `NOT NULL` | Satuan (`unit`, `pcs`, `paket`, `mandays`) |
| `base_price` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Harga jual standar sebelum pajak |
| `is_taxable` | `BOOLEAN` | `NOT NULL DEFAULT TRUE` | Status objek PPN |
| `is_active` | `BOOLEAN` | `NOT NULL DEFAULT TRUE` | Status aktif di pilihan dropdown |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu diperbarui |
| `deleted_at` | `TIMESTAMP` | `NULL` | Soft delete |

### 1.5 `document_sequences` (Penomoran Urut Terkunci)

| Kolom | Tipe Data PostgreSQL | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | ID urutan |
| `company_id` | `BIGINT` | `NOT NULL REFERENCES companies(id)` | ID perusahaan |
| `prefix` | `VARCHAR(20)` | `NOT NULL DEFAULT 'QT'` | Awalan dokumen |
| `year` | `SMALLINT` | `NOT NULL` | Tahun 4 digit (misal: `2026`) |
| `month` | `SMALLINT` | `NOT NULL` | Bulan 1–12 |
| `last_sequence` | `INTEGER` | `NOT NULL DEFAULT 0` | Nomor urut terakhir yang terbit |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu diperbarui |

* **Unique Constraint:** `UNIQUE (company_id, prefix, year, month)`

### 1.6 `quotations` (Header Penawaran & Rantai Revisi)

| Kolom | Tipe Data PostgreSQL | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | ID internal |
| `uuid` | `UUID` | `UNIQUE NOT NULL` | ID publik di URL untuk mencegah enumerasi |
| `company_id` | `BIGINT` | `NOT NULL REFERENCES companies(id)` | Perusahaan penerbit |
| `customer_id` | `BIGINT` | `NOT NULL REFERENCES customers(id)` | Pelanggan penerima |
| `created_by` | `BIGINT` | `NOT NULL REFERENCES users(id)` | Sales pembuat penawaran |
| `approved_by` | `BIGINT` | `NULL REFERENCES users(id)` | Manager/Admin penyetuju |
| `root_quotation_id` | `BIGINT` | `NULL REFERENCES quotations(id)` | Menunjuk ke dokumen induk (`Rev 0`) |
| `parent_quotation_id` | `BIGINT` | `NULL REFERENCES quotations(id)` | Menunjuk ke versi persis sebelumnya |
| `quotation_number` | `VARCHAR(50)` | `UNIQUE NOT NULL` | Contoh: `QT/2026/12/0001-Rev1` |
| `revision_number` | `INTEGER` | `NOT NULL DEFAULT 0` | Urutan revisi (`0` = dokumen awal) |
| `is_latest` | `BOOLEAN` | `NOT NULL DEFAULT TRUE` | Penanda versi terbaru di daftar utama |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'draft'` | `draft`, `submitted`, `approved`, `rejected`, `sent`, `accepted`, `declined`, `expired` |
| `quotation_date` | `DATE` | `NOT NULL` | Tanggal penerbitan penawaran |
| `valid_until` | `DATE` | `NOT NULL` | Batas akhir masa berlaku penawaran |
| `payment_terms` | `VARCHAR(150)` | `NOT NULL` | Syarat pembayaran transaksi |
| `terms_and_conditions` | `TEXT` | `NULL` | Syarat & ketentuan khusus dokumen ini |
| `rejection_reason` | `TEXT` | `NULL` | Alasan jika ditolak saat `Submitted` |
| `subtotal` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Total seluruh baris setelah diskon item |
| `discount_type` | `VARCHAR(20)` | `NOT NULL DEFAULT 'fixed'` | `percentage` atau `fixed` |
| `discount_value` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Nilai input diskon global |
| `discount_amount` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Nominal Rupiah diskon global |
| `dpp_amount` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Dasar Pengenaan Pajak |
| `tax_rate` | `NUMERIC(5,2)` | `NOT NULL DEFAULT 0` | Persentase PPN yang berlaku saat dibuat |
| `tax_amount` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Nominal Rupiah PPN |
| `grand_total` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Total akhir penawaran |
| `submitted_at` | `TIMESTAMP` | `NULL` | Waktu diajukan ke manager |
| `approved_at` | `TIMESTAMP` | `NULL` | Waktu disetujui |
| `sent_at` | `TIMESTAMP` | `NULL` | Waktu dikirim ke klien |
| `accepted_at` | `TIMESTAMP` | `NULL` | Waktu disetujui klien (*deal*) |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu diperbarui |

### 1.7 `quotation_items` (Detail Baris Item Penawaran)

| Kolom | Tipe Data PostgreSQL | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | ID baris item |
| `quotation_id` | `BIGINT` | `NOT NULL REFERENCES quotations(id) ON DELETE CASCADE` | Header penawaran |
| `product_id` | `BIGINT` | `NULL REFERENCES products(id) ON DELETE SET NULL` | Nullable untuk item kustom (*ad-hoc*) |
| `sort_order` | `INTEGER` | `NOT NULL DEFAULT 0` | Urutan tampilan baris |
| `item_name` | `VARCHAR(200)` | `NOT NULL` | Snapshot nama item saat penawaran dibuat |
| `description` | `TEXT` | `NULL` | Deskripsi spesifikasi item |
| `unit` | `VARCHAR(30)` | `NOT NULL` | Satuan kuantitas |
| `quantity` | `NUMERIC(12,2)` | `NOT NULL` | Jumlah item |
| `unit_price` | `NUMERIC(19,4)` | `NOT NULL` | Harga satuan |
| `discount_type` | `VARCHAR(20)` | `NOT NULL DEFAULT 'fixed'` | `percentage` atau `fixed` |
| `discount_value` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Nilai input diskon baris |
| `discount_amount` | `NUMERIC(19,4)` | `NOT NULL DEFAULT 0` | Nominal Rupiah diskon baris |
| `is_taxable` | `BOOLEAN` | `NOT NULL DEFAULT TRUE` | Status kena PPN pada baris ini |
| `line_total` | `NUMERIC(19,4)` | `NOT NULL` | `(unit_price * quantity) - discount_amount` |
| `created_at` | `TIMESTAMP` | `NULL` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu diperbarui |

### 1.8 `quotation_logs` (Immutable Audit Trail)

| Kolom | Tipe Data PostgreSQL | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | ID log |
| `quotation_id` | `BIGINT` | `NOT NULL REFERENCES quotations(id) ON DELETE CASCADE` | Dokumen terkait |
| `user_id` | `BIGINT` | `NULL REFERENCES users(id) ON DELETE SET NULL` | Pelaku aksi (`NULL` jika oleh sistem/cron) |
| `action` | `VARCHAR(50)` | `NOT NULL` | `created`, `updated`, `submitted`, `approved`, `rejected`, `revised`, `expired` |
| `from_status` | `VARCHAR(20)` | `NULL` | Status sebelum aksi |
| `to_status` | `VARCHAR(20)` | `NULL` | Status sesudah aksi |
| `notes` | `TEXT` | `NULL` | Catatan tambahan atau alasan penolakan |
| `ip_address` | `VARCHAR(45)` | `NULL` | Alamat IP pengguna |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Waktu kejadian |

---

## 2. Indeks Performa PostgreSQL

```sql
CREATE INDEX idx_quotations_list ON quotations (company_id, is_latest, status, created_at DESC);
CREATE INDEX idx_quotations_expiry ON quotations (status, valid_until) WHERE status = 'sent';
CREATE INDEX idx_quotations_root ON quotations (root_quotation_id, revision_number);
CREATE INDEX idx_customers_company_name ON customers (company_id, company_name);
CREATE UNIQUE INDEX idx_products_company_sku ON products (company_id, sku) WHERE deleted_at IS NULL;
```