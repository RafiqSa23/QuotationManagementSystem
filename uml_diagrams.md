# UML Diagrams — Enterprise Quotation Management System (QMS)

**Produk:** Enterprise Quotation Management System (QMS)  
**Cakupan:** State Machine, Sequence Diagram, dan Use Case Diagram  

---

## 1. UML State Diagram (Siklus Status Penawaran)

Diagram ini mendefinisikan seluruh transisi status yang sah di dalam PHP Enum `QuotationStatus`:

```mermaid
stateDiagram-v2
    [*] --> Draft : Buat Baru / Clone
    Draft --> Submitted : Sales Submit
    Submitted --> Approved : Manager Approve
    Submitted --> Rejected : Manager Reject (Wajib Alasan)
    Rejected --> Draft : Buat Revisi (Rev N+1)
    Approved --> Sent : Kirim ke Klien
    Approved --> Draft : Buat Revisi (Rev N+1)
    Sent --> Accepted : Klien Deal / PO Terbit
    Sent --> Declined : Klien Menolak
    Sent --> Expired : Cron Job Lewat Valid Until
    Sent --> Draft : Negosiasi -> Buat Revisi (Rev N+1)
    Accepted --> [*]
    Declined --> [*]
    Expired --> [*]
```

---

## 2. UML Sequence Diagram — Pembuatan Penawaran & Penomoran Otomatis

Menggambarkan alur penyimpanan transaksi ACID dan penguncian baris (`FOR UPDATE`) pada PostgreSQL untuk mencegah duplikasi nomor urut dokumen:

```mermaid
sequenceDiagram
    actor Sales as Sales Executive
    participant UI as React QuotationBuilder
    participant Ctrl as QuotationController
    participant Act as CreateQuotationAction
    participant Seq as DocumentNumberGenerator
    participant DB as PostgreSQL

    Sales->>UI: Isi form pelanggan, item, diskon, PPN
    UI->>UI: Hitung live preview (Subtotal, DPP, PPN, Total)
    Sales->>UI: Klik "Simpan & Ajukan (Submit)"
    UI->>Ctrl: POST /quotations (Inertia Request)
    Ctrl->>Ctrl: Validasi via StoreQuotationRequest
    Ctrl->>Act: execute(data, user)
    Act->>DB: BEGIN TRANSACTION
    Act->>Seq: generate(company_id, 'QT')
    Seq->>DB: SELECT last_sequence FROM document_sequences FOR UPDATE
    DB-->>Seq: Row locked (seq = 4)
    Seq->>DB: UPDATE last_sequence = 5
    Seq-->>Act: "QT/2026/12/0005"
    Act->>Act: Hitung ulang total via BCMath
    Act->>DB: INSERT INTO quotations & quotation_items
    Act->>DB: INSERT INTO quotation_logs (action: 'submitted')
    Act->>DB: COMMIT TRANSACTION
    Act-->>Ctrl: Quotation Model
    Ctrl-->>UI: Redirect ke /quotations/{uuid} + Toast Sukses
```

---

## 3. UML Sequence Diagram — Pembuatan Revisi (`Rev N+1`)

Menggambarkan proses kloning dokumen lama menjadi versi revisi baru sambil mengunci dokumen versi sebelumnya:

```mermaid
sequenceDiagram
    actor Sales as Sales Executive
    participant UI as React QuotationDetail
    participant Ctrl as QuotationRevisionController
    participant Act as CreateQuotationRevisionAction
    participant DB as PostgreSQL

    Sales->>UI: Klik "Buat Revisi" pada dokumen (Sent/Rejected/Approved)
    UI->>Ctrl: POST /quotations/{uuid}/revise
    Ctrl->>Act: execute(quotation, user)
    Act->>DB: BEGIN TRANSACTION
    Act->>DB: UPDATE quotations SET is_latest = false WHERE id = prev.id
    Act->>DB: INSERT INTO quotations (revision_number = prev + 1, status = 'draft', is_latest = true)
    Act->>DB: INSERT INTO quotation_items (copy dari prev.items)
    Act->>DB: INSERT INTO quotation_logs (action: 'revised')
    Act->>DB: COMMIT TRANSACTION
    Act-->>Ctrl: New Revision Quotation
    Ctrl-->>UI: Redirect ke /quotations/{new_uuid}/edit
```

---

## 4. UML Use Case Diagram (RBAC & Aktor Sistem)

```mermaid
flowchart LR
    Sales([Sales Executive])
    Manager([Sales Manager])
    Admin([System Admin])
    Scheduler([System Cron Job])

    subgraph QMS["Quotation Management System (MVP)"]
        UC1(Kelola Master Pelanggan)
        UC2(Kelola Master Produk & Harga)
        UC3(Buat, Edit & Clone Penawaran)
        UC4(Ajukan Penawaran / Submit)
        UC5(Approve / Reject Penawaran)
        UC6(Buat Revisi Penawaran)
        UC7(Export PDF Ber-Kop Surat)
        UC8(Pengaturan Profil & Pajak Perusahaan)
        UC9(Manajemen User & Role)
        UC10(Otomatisasi Status Expired)
    end

    Sales --> UC1
    Sales --> UC3
    Sales --> UC4
    Sales --> UC6
    Sales --> UC7

    Manager --> UC1
    Manager --> UC2
    Manager --> UC3
    Manager --> UC5
    Manager --> UC6
    Manager --> UC7

    Admin --> UC1
    Admin --> UC2
    Admin --> UC5
    Admin --> UC7
    Admin --> UC8
    Admin --> UC9

    Scheduler --> UC10
```