# Product Requirements Document (PRD)

**Nama Produk:** Enterprise Quotation Management System (QMS)
**Versi:** 2.0 (MVP Single-Company)
**Tech Stack:** Laravel 13, Inertia.js, React 19 (TypeScript), Tailwind CSS, shadcn/ui, PostgreSQL 18

---

## 1. Ringkasan & Tujuan Produk

### 1.1 Latar Belakang Masalah

Proses pembuatan penawaran harga (_quotation_) secara manual menggunakan Excel atau Word di perusahaan menimbulkan tiga masalah utama: kebocoran margin akibat diskon tanpa persetujuan, ketidakkonsistenan perhitungan pajak (PPN), serta hilangnya jejak revisi dokumen selama negosiasi dengan klien.

### 1.2 Tujuan Produk

Membangun aplikasi web B2B terpusat yang mempercepat pembuatan penawaran harga, mengontrol siklus persetujuan (_approval_), menjaga riwayat revisi secara otomatis, dan menghasilkan dokumen PDF resmi ber-kop surat perusahaan.

### 1.3 Batasan Arsitektur

- **Single-company (bukan SaaS).** Satu instalasi melayani satu perusahaan. Tidak ada tabel `companies`, tidak ada `company_id`, tidak ada _tenant switcher_. Profil perusahaan disimpan sebagai satu baris di `company_profiles`.
- **Zona waktu:** seluruh timestamp disimpan dalam **UTC** dan ditampilkan dalam **WIB (Asia/Jakarta)**. Tanggal dokumen (`quotation_date`, `valid_until`) adalah tanggal kalender WIB.
- **Mata uang:** IDR. Nilai uang disimpan `NUMERIC(19,4)`, dihitung dengan `BCMath`, dan dibulatkan _half-up_ ke 0 desimal saat disimpan (nilai tersimpan = nilai tercetak).

---

## 2. Peran Pengguna & Matriks Hak Akses

RBAC memakai `spatie/laravel-permission`. Nama role kanonik (slug) dipakai di kode; label ditampilkan dalam dua bahasa.

| Slug              | Label                               |
| :---------------- | :---------------------------------- |
| `sales_executive` | Sales Executive / Account Executive |
| `sales_manager`   | Sales Manager / Supervisor          |
| `admin`           | System Admin / IT Admin             |
| `director`        | Director / Head of Sales            |
| `finance`         | Finance / Commercial Controller     |
| `sales_admin`     | Sales Admin / Presales              |

### 2.1 Tanggung Jawab & Batasan

**Sales Executive / Account Executive** — ujung tombak negosiasi klien.

- Mengelola pelanggan miliknya, membuat draf, submit, membuat revisi, mengunduh PDF yang sudah `Approved`/`Sent`, memperbarui status akhir `Accepted`/`Declined`.
- Tidak boleh mengubah harga katalog, tidak melihat penawaran sales lain, tidak boleh menyetujui, tidak melihat `cost_price`.

**Sales Manager / Supervisor** — pengendali target dan margin tim.

- Melihat seluruh penawaran tim, meninjau kewajaran diskon, menyetujui/menolak penawaran standar (diskon ≤ 15%), memindahkan kepemilikan pelanggan (`sales_owner_id`).

**System Admin / IT Admin** — pengelola konfigurasi.

- Profil perusahaan, akun pengguna, penetapan role, log aktivitas.

**Director / Head of Sales** — approver tier 2 (fase lanjutan).

- Persetujuan akhir untuk penawaran bernilai > **Rp1.000.000.000** atau diskon di atas kewenangan Sales Manager.

**Finance / Commercial Controller** — penjaga kepatuhan pajak dan arus kas (fase lanjutan).

- Verifikasi termin pembayaran, kesesuaian PPN, pemantauan HPP (`cost_price`) vs harga jual.

**Sales Admin / Presales** — pendukung administratif (fase lanjutan).

- Menyusun rincian item teknis dan draf atas instruksi Sales Executive; tanpa wewenang approval dan tanpa wewenang negosiasi akhir.

### 2.2 Matriks Hak Akses

`Milik` = hanya data dengan `sales_owner_id` / `created_by` miliknya. `Semua` = seluruh data. `—` = tidak diizinkan.

| Fitur / Aksi                              |  SE   |  SM   | Admin | Director | Finance |        Sales Admin        |
| :---------------------------------------- | :---: | :---: | :---: | :------: | :-----: | :-----------------------: |
| Kelola master pelanggan                   | Milik | Semua | Semua |  Lihat   |  Lihat  |           Lihat           |
| Lihat `cost_price` (HPP)                  |   —   |  Ya   |  Ya   |    Ya    |   Ya    |             —             |
| Kelola master produk & harga              | Lihat |  Ya   |  Ya   |  Lihat   |  Lihat  |           Lihat           |
| Buat & edit draf penawaran                | Milik | Semua | Semua |    —     |    —    | Ya (`created_by` dirinya) |
| Submit ke Manager                         | Milik | Semua | Semua |    —     |    —    |            Ya             |
| Approve / Reject (single-tier)            |   —   |  Ya   |  Ya   |   Ya¹    |    —    |             —             |
| Buat revisi (`Rev N`)                     | Milik | Semua | Semua |    —     |    —    |            Ya             |
| Export PDF (`Approved`/`Sent`)            | Milik | Semua | Semua |  Semua   |  Semua  |           Milik           |
| Update status akhir `Accepted`/`Declined` | Milik | Semua | Semua |    —     |    —    |             —             |
| Pindahkan kepemilikan pelanggan           |   —   |  Ya   |  Ya   |    —     |    —    |             —             |
| Profil perusahaan & tarif PPN             |   —   |   —   |  Ya   |    —     |    —    |             —             |
| Manajemen user & role                     |   —   |   —   |  Ya   |    —     |    —    |             —             |
| Lihat log aktivitas                       |   —   |  Ya   |  Ya   |    Ya    |   Ya    |             —             |

¹ MVP: satu tingkat approval (Sales Manager/Admin). Ambang Director Rp1.000.000.000 dan batas diskon bertingkat aktif di fase lanjutan (ADV-01).

---

## 3. Ruang Lingkup Fase 1: MVP

### MVP-01: Login & Hak Akses per Peran

- Autentikasi berbasis sesi Laravel + Inertia; registrasi publik **dimatikan** (akun dibuat Admin).
- `users.is_active`; user nonaktif tidak boleh login dan sesi aktifnya ditolak pada request berikutnya.
- Otorisasi berbasis Laravel Policies + `spatie/laravel-permission`.

### MVP-02: Master Data Pelanggan, Produk/Jasa, & Harga

- **Pelanggan (`customers`):** nama perusahaan, PIC, jabatan, email, telepon/WhatsApp, NPWP, alamat penagihan, termin pembayaran bawaan, `sales_owner_id`.
- **Produk/Jasa (`products`):** SKU unik, nama item, deskripsi standar, tipe (`goods`/`service`), satuan (`pcs`, `unit`, `paket`, `mandays`), harga jual standar (`base_price`), harga modal (`cost_price`), status objek PPN (`is_taxable`), status aktif.

### MVP-03: Pembuatan Penawaran (_Quotation Builder_)

- **Header:** pelanggan, tanggal penawaran, masa berlaku (`valid_until`), syarat pembayaran, syarat & ketentuan.
- **Item:** tambah/hapus baris, diskon per baris (`percentage`/`fixed`), diskon global, PPN otomatis dengan tarif dari `company_profiles.default_tax_rate`.
- Item kustom (_ad-hoc_) tanpa `product_id` diperbolehkan; `item_name`, `unit`, `unit_price`, `is_taxable` disalin sebagai _snapshot_.

### MVP-04: Penomoran Otomatis & Sistem Revisi

- Format: `QT/YYYY/MM/NNNN` (contoh `QT/2026/12/0001`), urut per `(prefix, year, month)`.
- **Revisi** menyalin dokumen menjadi `QT/2026/12/0001-Rev1`, `-Rev2`, dst. Revisi **tidak** mengambil nomor urut baru; nomor urut baru hanya untuk dokumen baru atau _clone_.
- Versi lama ditandai `is_latest = false` dan bersifat arsip baca-saja.
- Rantai revisi: `root_quotation_id` → dokumen Rev 0; `parent_quotation_id` → versi persis sebelumnya.

### MVP-05: Siklus Status Penawaran

`Draft` → `Submitted` → `Approved` / `Rejected` → `Sent` → `Accepted` / `Declined` / `Expired`.
Transisi sah didefinisikan di enum `QuotationStatus`; setiap transisi menulis `quotation_logs`.

### MVP-06: Export PDF Resmi

- A4 ber-kop surat, logo perusahaan, rincian item multi-halaman, informasi rekening, syarat & ketentuan, blok tanda tangan.
- Hanya untuk status `Approved` dan `Sent`.

### MVP-07: Pelengkap Wajib MVP

- **Profil Perusahaan:** logo, alamat kop surat, NPWP, info rekening bank, template Syarat & Ketentuan, tarif PPN default.
- **Duplikasi Penawaran (_Clone_):** menyalin penawaran lama untuk klien baru, selalu menghasilkan nomor baru berstatus `Draft`.
- **Otomatisasi Kedaluwarsa:** _cron_ harian mengubah `Sent` → `Expired` bila melewati `valid_until` (perbandingan tanggal WIB).
- **Log Aktivitas Dokumen:** waktu, pelaku, aksi, status asal/tujuan, catatan, IP.

---

## 4. Aturan Bisnis (Wajib Dipatuhi Implementasi)

### 4.1 Perhitungan

```
gross_line      = unit_price × quantity
discount_amount = (percentage) gross_line × discount_value / 100
                = (fixed)      discount_value
line_total      = gross_line − discount_amount

subtotal        = Σ line_total
discount_amount (global) = (percentage) subtotal × discount_value / 100
                         = (fixed)      discount_value
```

- **Diskon global dialokasikan proporsional** ke setiap baris berdasarkan `line_total`. Contoh: baris kena PPN 1.000.000 dan baris non-PPN 500.000, diskon global 150.000 → 100.000 ke baris kena PPN, 50.000 ke baris non-PPN.
- **DPP** = Σ (`line_total` − porsi diskon global) untuk baris `is_taxable = true`.
- **PPN** = DPP × `tax_rate` / 100.
- **Grand total** = Σ (`line_total` − porsi diskon global) + PPN.
- Tarif PPN disalin ke `quotations.tax_rate` saat dibuat, sehingga perubahan pengaturan tidak mengubah dokumen lama.
- Seluruh perhitungan dengan `BCMath` skala 4; pembulatan _half-up_ ke 0 desimal pada nilai yang disimpan (`line_total`, `discount_amount`, `dpp_amount`, `tax_amount`, `subtotal`, `grand_total`).
- Server menghitung ulang total saat submit; angka dari klien tidak dipercaya.

### 4.2 Penomoran & Revisi

- `document_sequences` unik per `(prefix, year, month)`; pengambilan nomor memakai `SELECT … FOR UPDATE` di dalam transaksi.
- Revisi hanya sah dari status `Rejected`, `Approved`, `Sent`, dan `Expired`.
- Dokumen lama yang sudah direvisi tidak dapat diedit maupun dihapus.

### 4.3 Kedaluwarsa

- Scheduler harian: `Sent` + `valid_until < hari ini (WIB)` → `Expired`, dicatat di log dengan `user_id = NULL`.

---

## 5. Ruang Lingkup Fase 2: Lanjutan (Enterprise & Automation)

- **ADV-01 — Approval Bertingkat:** matrix approval berdasarkan nilai total (> Rp1.000.000.000 → Director), persentase diskon, atau batas minimum _gross margin_ (`cost_price`).
- **ADV-02 — Kirim via Email/WhatsApp & Tautan Klien:** portal publik tanpa login berbasis _signed token_.
- **ADV-03 — Tanda Tangan Digital & QR Code Verifikasi.**
- **ADV-04 — Konversi ke Sales Order / Proforma Invoice** (pemilik proses: Finance).
- **ADV-05 — Dashboard Win Rate & Pipeline** (pemilik proses: Director).
- **ADV-06 — Pengingat Otomatis** follow-up H+3 dan H−3 sebelum kedaluwarsa.

---

## 6. Implementation Checklist (TODO)

- [x] Dokumen: PRD, ERD, skema DB, UML, glosarium (single-company, Laravel 13, PostgreSQL 18)
- [x] **Fase 1:** Scaffold Laravel 13 React starter kit, PostgreSQL 18 (`DB_QMS`), Spatie RBAC, migrasi, seeder admin + 6 role, middleware `is_active`, register dimatikan
- [x] **Fase 2:** Profil perusahaan, CRUD master pelanggan, CRUD master produk/jasa
- [x] **Fase 3:** `QuotationCalculatorService` (BCMath + alokasi diskon proporsional), `DocumentNumberGenerator` (`FOR UPDATE`), UI _Quotation Builder_
- [x] **Fase 4:** State machine `QuotationStatus`, approval/reject, revisi (`-RevN`), scheduler `Expired`
- [x] **Fase 5:** Export PDF A4 (`spatie/laravel-pdf`, driver `dompdf`), automated feature tests (Pest)
