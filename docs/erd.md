# Entity Relationship Diagram (ERD)

**Database Engine:** PostgreSQL 18
**Produk:** Enterprise Quotation Management System (QMS)
**Arsitektur:** Single-company (satu instalasi = satu perusahaan, tanpa `company_id`)

---

## 1. Visualisasi ERD (Mermaid)

```mermaid
erDiagram
    users ||--o{ customers : "manages (sales_owner)"
    users ||--o{ quotations : "creates"
    users ||--o{ quotations : "approves"
    users ||--o{ quotation_logs : "performs"
    users ||--o{ model_has_roles : "assigned"

    roles ||--o{ model_has_roles : "granted_to"
    roles ||--o{ role_has_permissions : "has"
    permissions ||--o{ role_has_permissions : "assigned_to"

    customers ||--o{ quotations : "receives"
    quotations ||--o{ quotation_items : "contains"
    quotations ||--o{ quotation_logs : "records"
    quotations ||--o{ quotations : "revises (root & parent)"
    products ||--o{ quotation_items : "referenced_in"

    company_profiles {
        bigint id PK
        varchar name
        varchar code UK
        varchar npwp
        text address
        varchar phone
        varchar email
        varchar logo_path
        text bank_account_info
        text default_terms
        numeric default_tax_rate
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    roles {
        bigint id PK
        varchar name UK
        varchar guard_name
        timestamp created_at
        timestamp updated_at
    }

    permissions {
        bigint id PK
        varchar name UK
        varchar guard_name
        timestamp created_at
        timestamp updated_at
    }

    model_has_roles {
        bigint role_id FK
        varchar model_type
        bigint model_id FK
    }

    role_has_permissions {
        bigint permission_id FK
        bigint role_id FK
    }

    customers {
        bigint id PK
        bigint sales_owner_id FK
        varchar company_name
        varchar pic_name
        varchar pic_title
        varchar email
        varchar phone
        varchar npwp
        text billing_address
        varchar default_payment_terms
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    products {
        bigint id PK
        varchar sku
        varchar name
        text description
        varchar type
        varchar unit
        numeric base_price
        numeric cost_price
        boolean is_taxable
        boolean is_active
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    document_sequences {
        bigint id PK
        varchar prefix
        smallint year
        smallint month
        int last_sequence
        timestamp created_at
        timestamp updated_at
    }

    quotations {
        bigint id PK
        uuid uuid UK
        bigint customer_id FK
        bigint created_by FK
        bigint approved_by FK
        bigint root_quotation_id FK
        bigint parent_quotation_id FK
        varchar quotation_number UK
        int revision_number
        boolean is_latest
        varchar status
        date quotation_date
        date valid_until
        varchar payment_terms
        text terms_and_conditions
        text rejection_reason
        numeric subtotal
        varchar discount_type
        numeric discount_value
        numeric discount_amount
        numeric dpp_amount
        numeric tax_rate
        numeric tax_amount
        numeric grand_total
        timestamp submitted_at
        timestamp approved_at
        timestamp sent_at
        timestamp accepted_at
        timestamp created_at
        timestamp updated_at
    }

    quotation_items {
        bigint id PK
        bigint quotation_id FK
        bigint product_id FK
        int sort_order
        varchar item_name
        text description
        varchar unit
        numeric quantity
        numeric unit_price
        varchar discount_type
        numeric discount_value
        numeric discount_amount
        boolean is_taxable
        numeric line_total
        timestamp created_at
        timestamp updated_at
    }

    quotation_logs {
        bigint id PK
        bigint quotation_id FK
        bigint user_id FK
        varchar action
        varchar from_status
        varchar to_status
        text notes
        varchar ip_address
        timestamp created_at
    }
```

---

## 2. Ringkasan Kardinalitas Relasi

- **`company_profiles`:** tabel konfigurasi satu baris (`singleton`). Tidak berelasi ke tabel lain; hanya `tax_rate` dan data dokumen yang disalin saat Quotation dibuat, sedangkan export PDF membaca profil terkini saat dirender.
- **`users` → `customers` (`1:N`):** satu user sales (`sales_executive`/`sales_manager`) memegang banyak pelanggan (`sales_owner_id`, `NOT NULL`).
- **`users` → `quotations` (`1:N`, dua relasi):** `created_by` pembuat dokumen, `approved_by` penyetuju (`NULL` selama belum disetujui).
- **`users` ↔ `roles` (`N:M`):** melalui `model_has_roles` (tabel bawaan `spatie/laravel-permission`); `roles` ↔ `permissions` melalui `role_has_permissions`.
- **`customers` → `quotations` (`1:N`):** satu pelanggan menerima banyak penawaran.
- **`quotations` → `quotations` (`self-referencing 1:N`):**
    - `root_quotation_id` menunjuk dokumen awal (`Rev 0`) sebagai pengelompok seluruh rantai revisi (`NULL` pada Rev 0).
    - `parent_quotation_id` menunjuk versi persis sebelumnya (`NULL` pada Rev 0).
    - Hanya satu baris per rantai dengan `is_latest = true`.
- **`quotations` → `quotation_items` (`1:N`, minimal 1):** baris item; `product_id` `NULL` untuk item kustom (_snapshot_ nama/harga tetap tersimpan).
- **`products` → `quotation_items` (`1:N`):** `product_id` `NULL ON DELETE SET NULL` agar riwayat tidak rusak saat produk dihapus.
- **`quotations` → `quotation_logs` (`1:N`):** audit trail _immutable_, `user_id` `NULL` untuk aksi sistem/cron.
- **`document_sequences`:** penomoran; tidak berelasi FK, unik per `(prefix, year, month)`.

---

## 3. Constraint & Aturan Integritas

| Tabel                | Constraint                                                                                                                                                                                    |
| :------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `company_profiles`   | tepat satu baris (dijaga seeder + aksi update, bukan insert)                                                                                                                                  |
| `users`              | `email` unik                                                                                                                                                                                  |
| `customers`          | soft delete (`deleted_at`); `sales_owner_id` wajib                                                                                                                                            |
| `products`           | `sku` unik di antara baris belum dihapus (partial unique index `WHERE deleted_at IS NULL`, SKU boleh dipakai ulang setelah soft delete); soft delete; `cost_price` hanya dibaca role tertentu |
| `document_sequences` | `UNIQUE (prefix, year, month)`                                                                                                                                                                |
| `quotations`         | `uuid` unik (ID URL), `quotation_number` unik, `status` ∈ 8 status, `discount_type` ∈ (`percentage`, `fixed`), `revision_number ≥ 0`                                                          |
| `quotation_items`    | `discount_type` ∈ (`percentage`, `fixed`), `quantity > 0`, `line_total = (unit_price × quantity) − discount_amount`                                                                           |
| `quotation_logs`     | append-only; tidak ada update/delete dari aplikasi                                                                                                                                            |

Konvensi umum: `snake_case`, nama tabel jamak, seluruh nilai uang `NUMERIC(19,4)`, timestamp disimpan UTC dan ditampilkan WIB.
