# Quotation Management System

Aplikasi penawaran harga B2B untuk satu perusahaan. Konteks ini mencakup pembuatan penawaran, persetujuan, revisi, dan status akhirnya.

## Language

### Dokumen

**Quotation**:
Dokumen penawaran harga resmi yang dikirim ke satu Customer.
_Avoid_: Penawaran (di kode), Quote, Offer

**Revision**:
Salinan Quotation yang diterbitkan ulang setelah perubahan; nomornya memakai nomor akar dengan sufiks `-RevN`.
_Avoid_: Versi, Amendemen, Rework

**Root Quotation**:
Quotation berstatus `revision_number = 0` yang menjadi induk seluruh Revision dalam satu rantai.
_Avoid_: Original, Parent (untuk Rev 0)

**Parent Quotation**:
Revision tepat sebelum Revision ini; `NULL` untuk Root Quotation.
_Avoid_: Previous, Predecessor

**Clone**:
Quotation baru dari salinan dokumen lama untuk Customer yang sama atau berbeda; selalu bernomor baru dan berstatus `draft`.
_Avoid_: Duplicate, Copy

### Uang

**Subtotal**:
Jumlah seluruh `line_total` sebelum diskon global dan PPN.

**Discount**:
Potongan harga, tingkat baris atau tingkat dokumen, dengan tipe `percentage` atau `fixed`.
_Avoid_: Rabat, Diskon (di kode)

**DPP**:
Dasar Pengenaan Pajak — jumlah nilai bersih seluruh item yang `is_taxable` setelah porsi diskon global.
_Avoid_: Tax base, Nilai kena pajak

**PPN**:
Pajak Pertambahan Nilai yang dihitung dari DPP dengan `tax_rate` yang disalin saat Quotation dibuat.
_Avoid_: VAT, Tax

**Grand Total**:
Jumlah nilai bersih seluruh item ditambah PPN.

**HPP**:
Harga Pokok Penjualan — nilai `cost_price` produk; hanya terlihat oleh role tertentu.
_Avoid_: Cost, Modal (di kode)

### Status

**Draft**:
Quotation yang masih dapat diedit dan belum diajukan.

**Submitted**:
Quotation yang menunggu keputusan Sales Manager.

**Approved**:
Quotation yang disetujui dan boleh dikirim ke Customer.

**Rejected**:
Quotation yang ditolak; `rejection_reason` wajib terisi.

**Sent**:
Quotation yang sudah dikirim ke Customer dan menunggu keputusan mereka.

**Accepted**:
Quotation yang disetujui Customer (deal/PO terbit).

**Declined**:
Quotation yang ditolak Customer.

**Expired**:
Quotation `Sent` yang melewati `valid_until` dan diubah otomatis oleh scheduler.

### Peran

**Sales Owner**:
User pemegang sebuah Customer (`customers.sales_owner_id`); menentukan batas data milik Sales Executive.
_Avoid_: Account owner, PIC sales

**Creator**:
User pembuat sebuah Quotation (`quotations.created_by`); menentukan batas data milik Sales Executive dan Sales Admin.

**Approver**:
User berwenang memindahkan Quotation dari `Submitted` ke `Approved` atau `Rejected`.
_Avoid_: Checker, Reviewer
