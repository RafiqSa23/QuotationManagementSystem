# UML Diagrams — Enterprise Quotation Management System (QMS)

**Produk:** Enterprise Quotation Management System (QMS)
**Arsitektur:** Single-company
**Cakupan:** State Machine, Sequence Diagram, Use Case Diagram

---

## 1. State Diagram (Siklus Status Penawaran)

Transisi ini didefinisikan di enum PHP `QuotationStatus`; transisi di luar diagram = ditolak.

```mermaid
stateDiagram-v2
    [*] --> Draft : Buat Baru / Clone
    Draft --> Submitted : Sales Submit
    Submitted --> Approved : Manager/Admin Approve
    Submitted --> Rejected : Reject (alasan wajib)
    Rejected --> Draft : Buat Revisi (Rev N+1)
    Approved --> Sent : Kirim ke Klien
    Approved --> Draft : Buat Revisi (Rev N+1)
    Sent --> Accepted : Klien Deal / PO Terbit
    Sent --> Declined : Klien Menolak
    Sent --> Expired : Cron lewat valid_until
    Sent --> Draft : Negosiasi -> Revisi (Rev N+1)
    Expired --> Draft : Buat Revisi (Rev N+1)
    Accepted --> [*]
    Declined --> [*]
    Expired --> [*]
```

Catatan:

- Revisi hanya boleh dari status `Rejected`, `Approved`, `Sent`, `Expired`; dokumen lama menjadi arsip `is_latest = false`.
- MVP: satu tingkat approval. Ambang Director (Rp1.000.000.000) masuk fase ADV-01.
- Setiap transisi menulis `quotation_logs` (pelaku, status asal/tujuan, catatan, IP).

---

## 2. Sequence Diagram — Pembuatan Penawaran & Penomoran Otomatis

Simpan penawaran berstatus `Draft` (nomor diterbitkan saat dokumen dibuat); submit adalah aksi terpisah dari halaman detail. Penguncian baris mencegah duplikasi nomor.

```mermaid
sequenceDiagram
    actor Sales as Sales Executive
    participant UI as React QuotationBuilder
    participant Ctrl as QuotationController
    participant Seq as DocumentNumberGenerator
    participant DB as PostgreSQL

    Sales->>UI: Isi pelanggan, item, diskon, PPN
    UI->>UI: Preview live (Subtotal, DPP, PPN, Total)
    Sales->>UI: Klik "Simpan Draft"
    UI->>Ctrl: POST /quotations (Inertia)
    Ctrl->>Ctrl: Otorisasi (Policy) + validasi request
    Ctrl->>DB: BEGIN
    Ctrl->>Seq: generate('QT', tahun, bulan)
    Seq->>DB: SELECT last_sequence FROM document_sequences FOR UPDATE
    DB-->>Seq: row terkunci (seq = 4)
    Seq->>DB: UPDATE last_sequence = 5
    Seq-->>Ctrl: "QT/2026/12/0005"
    Ctrl->>Ctrl: Hitung ulang total (BCMath, alokasi diskon proporsional)
    Ctrl->>DB: INSERT quotations (status draft) & quotation_items
    Ctrl->>DB: INSERT quotation_logs (created)
    Ctrl->>DB: COMMIT
    Ctrl-->>UI: Redirect /quotations/{uuid}
```

---

## 3. Sequence Diagram — Pembuatan Revisi (`Rev N+1`)

Revisi tidak mengambil nomor baru: nomor root + sufiks `-RevN`.

```mermaid
sequenceDiagram
    actor Sales as Sales Executive
    participant UI as React QuotationDetail
    participant Ctrl as QuotationController
    participant Act as CreateQuotationRevisionAction
    participant DB as PostgreSQL

    Sales->>UI: Klik "Buat Revisi" (Rejected/Approved/Sent/Expired)
    UI->>Ctrl: POST /quotations/{uuid}/revise
    Ctrl->>Ctrl: Otorisasi (Policy) + cek status sah
    Ctrl->>Act: execute(quotation, user)
    Act->>DB: BEGIN
    Act->>DB: UPDATE quotations SET is_latest = false WHERE id = prev.id
    Act->>DB: INSERT quotations (revision_number = prev + 1, root = prev.root ?? prev.id, parent = prev.id, status = 'draft', is_latest = true, quotation_number = root_number + '-RevN')
    Act->>DB: INSERT quotation_items (salinan prev.items)
    Act->>DB: INSERT quotation_logs (revised)
    Act->>DB: COMMIT
    Act-->>Ctrl: Quotation baru
    Ctrl-->>UI: Redirect /quotations/{new_uuid}/edit
```

---

## 4. Sequence Diagram — Approval / Rejection

```mermaid
sequenceDiagram
    actor Manager as Sales Manager
    participant UI as React QuotationDetail
    participant Ctrl as QuotationController
    participant Act as TransitionQuotationStatusAction
    participant DB as PostgreSQL

    Manager->>UI: Approve / Reject (alasan wajib)
    UI->>Ctrl: POST /quotations/{uuid}/approve|reject
    Ctrl->>Ctrl: Otorisasi (Policy: sales_manager/admin) + validasi transisi
    Ctrl->>Act: execute(quotation, to, user, notes)
    Act->>DB: BEGIN
    Act->>DB: UPDATE quotations (status, approved_by, approved_at | rejection_reason)
    Act->>DB: INSERT quotation_logs (approved | rejected)
    Act->>DB: COMMIT
    Act-->>Ctrl: Quotation
    Ctrl-->>UI: Redirect + toast
```

---

## 4a. Sequence Diagram — Export PDF Resmi

```mermaid
sequenceDiagram
    actor User as Pengguna berizin
    participant UI as React QuotationDetail
    participant Ctrl as QuotationController
    participant Pol as QuotationPolicy
    participant PDF as spatie/laravel-pdf (DOMPDF)
    participant DB as PostgreSQL

    User->>UI: Klik "Unduh PDF" (status Approved/Sent)
    UI->>Ctrl: GET /quotations/{uuid}/export
    Ctrl->>Pol: authorize export (permission + status + hak lihat)
    Pol-->>Ctrl: diizinkan
    Ctrl->>DB: Muat Quotation, Customer, item snapshot, CompanyProfile terkini
    Ctrl->>PDF: Render view pdfs.quotation (A4)
    PDF-->>Ctrl: Berkas PDF (nama berbasis nomor Quotation)
    Ctrl-->>UI: Content-Disposition: attachment
```

---

## 5. Use Case Diagram (RBAC & Aktor)

```mermaid
flowchart LR
    SE([Sales Executive])
    SM([Sales Manager])
    AD([System Admin])
    DIR([Director])
    FIN([Finance])
    SA([Sales Admin / Presales])
    SYS([Scheduler / Cron])

    subgraph QMS["Quotation Management System"]
        UC1(Kelola Master Pelanggan)
        UC2(Kelola Master Produk & Harga)
        UC3(Buat, Edit & Clone Penawaran)
        UC4(Ajukan Penawaran / Submit)
        UC5(Approve / Reject)
        UC6(Buat Revisi Penawaran)
        UC7(Export PDF Ber-Kop Surat)
        UC8(Update Status Akhir Klien)
        UC9(Pengaturan Profil Perusahaan & PPN)
        UC10(Manajemen User & Role)
        UC11(Otomatisasi Status Expired)
        UC12(Verifikasi Pajak & HPP)
        UC13(Pindah Kepemilikan Pelanggan)
    end

    SE --> UC1
    SE --> UC3
    SE --> UC4
    SE --> UC6
    SE --> UC7
    SE --> UC8

    SM --> UC1
    SM --> UC2
    SM --> UC3
    SM --> UC5
    SM --> UC6
    SM --> UC7
    SM --> UC8
    SM --> UC13

    AD --> UC1
    AD --> UC2
    AD --> UC5
    AD --> UC7
    AD --> UC9
    AD --> UC10
    AD --> UC13

    DIR --> UC5
    DIR --> UC7
    DIR --> UC12

    FIN --> UC7
    FIN --> UC12

    SA --> UC3
    SA --> UC4
    SA --> UC6
    SA --> UC7

    SYS --> UC11
```

Catatan RBAC:

- `sales_executive` dan `sales_admin` hanya melihat data `sales_owner_id` / `created_by` miliknya, termasuk export PDF; `sales_manager`, `admin`, `director`, dan `finance` dapat mengekspor seluruh Quotation berstatus `Approved`/`Sent`.
- `sales_admin` membuat draf atas instruksi sales; `created_by` = dirinya.
- Pindah kepemilikan pelanggan (`UC13`) hanya untuk `sales_manager` dan `admin`; target wajib user aktif ber-role `sales_executive` atau `sales_manager`.
- Katalog produk dapat dilihat semua role ber-permission `products.view`; hanya `sales_manager` dan `admin` yang mengelola (`products.manage`).
- `cost_price` (HPP) hanya tampil untuk `sales_manager`, `admin`, `director`, `finance`.
