# Entity Relationship Diagram (ERD)
**Database Engine:** PostgreSQL 16  
**Produk:** Enterprise Quotation Management System (QMS)  

---

## 1. Visualisasi ERD (Mermaid)

```mermaid
erDiagram
    companies ||--o{ users : "has employees"
    companies ||--o{ customers : "owns"
    companies ||--o{ products : "manages"
    companies ||--o{ quotations : "issues"
    companies ||--o{ document_sequences : "tracks"

    users ||--o{ customers : "manages (sales_owner)"
    users ||--o{ quotations : "creates (created_by)"
    users ||--o{ quotations : "approves (approved_by)"
    users ||--o{ quotation_logs : "performs"

    customers ||--o{ quotations : "receives"
    quotations ||--o{ quotation_items : "contains"
    quotations ||--o{ quotation_logs : "records"
    quotations ||--o{ quotations : "revises (root & parent)"
    products ||--o{ quotation_items : "referenced in"

    companies {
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
        bigint company_id FK
        varchar name
        varchar email UK
        varchar password
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    customers {
        bigint id PK
        bigint company_id FK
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
        bigint company_id FK
        varchar sku
        varchar name
        text description
        varchar type
        varchar unit
        numeric base_price
        boolean is_taxable
        boolean is_active
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    document_sequences {
        bigint id PK
        bigint company_id FK
        varchar prefix
        int year
        int month
        int last_sequence
        timestamp created_at
        timestamp updated_at
    }

    quotations {
        bigint id PK
        uuid uuid UK
        bigint company_id FK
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

* **`companies` $\rightarrow$ `users`, `customers`, `products`, `quotations`, `document_sequences` (`1:N`):** Setiap data terisolasi berdasarkan `company_id` untuk mendukung ekspansi *multi-company* / SaaS.
* **`users` $\rightarrow$ `customers` (`1:N`):** Satu *Sales Executive* dapat memegang banyak pelanggan (`sales_owner_id`).
* **`quotations` $\rightarrow$ `quotations` (`Self-Referencing 1:N`):**
  * `root_quotation_id` menunjuk ke dokumen awal (`Rev 0`) untuk mengelompokkan seluruh rantai revisi dalam satu grup.
  * `parent_quotation_id` menunjuk ke versi persis sebelumnya untuk melacak silsilah perubahan.
* **`quotations` $\rightarrow$ `quotation_items` (`1:N`):** Satu penawaran memiliki minimal satu baris item produk/jasa.
* **`quotations` $\rightarrow$ `quotation_logs` (`1:N`):** Menyimpan jejak audit (*immutable*) setiap perubahan status dokumen.