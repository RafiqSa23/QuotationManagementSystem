# Product Requirements Document (PRD)
**Nama Produk:** Enterprise Quotation Management System (QMS)  
**Versi:** 1.1 (MVP & Enterprise Roadmap)  
**Tech Stack:** Laravel 12, Inertia.js, React 19 (TypeScript), Tailwind CSS, shadcn/ui, PostgreSQL 16  

---

## 1. Ringkasan & Tujuan Produk
### 1.1 Latar Belakang Masalah
Proses pembuatan penawaran harga (*quotation*) secara manual menggunakan Excel atau Word di perusahaan menimbulkan tiga masalah utama: kebocoran margin akibat diskon tanpa persetujuan, ketidakkonsistenan perhitungan pajak (PPN), serta hilangnya jejak revisi dokumen selama negosiasi dengan klien.

### 1.2 Tujuan Produk
Membangun aplikasi web B2B terpusat yang mempercepat pembuatan penawaran harga, mengontrol siklus persetujuan (*approval*), menjaga riwayat revisi secara otomatis, dan menghasilkan dokumen PDF resmi ber-kop surat perusahaan.

---

## 2. Peran Pengguna & Matriks Hak Akses (RBAC)
Sistem menerapkan pemisahan tugas (*Segregation of Duties*) menggunakan paket `spatie/laravel-permission`:

| Fitur / Aksi | Sales Executive | Sales Manager | Admin |
| :--- | :---: | :---: | :---: |
| Kelola Master Pelanggan | Ya (Miliknya) | Ya (Semua) | Ya (Semua) |
| Kelola Master Produk & Harga | Lihat Saja | Ya | Ya |
| Buat & Edit Draft Penawaran | Ya (Miliknya) | Ya | Ya |
| Buat Revisi (`Rev 1`, `Rev 2`) | Ya (Miliknya) | Ya | Ya |
| Submit Penawaran ke Manager | Ya | Ya | Ya |
| Approve / Reject Penawaran | Tidak | Ya | Ya |
| Export PDF | Ya (`Approved`/`Sent`) | Ya | Ya |
| Pengaturan Profil & Kop Surat | Tidak | Tidak | Ya |
| Manajemen User & Role | Tidak | Tidak | Ya |

---

## 3. Ruang Lingkup Fase 1: MVP (Core Release)

### MVP-01: Login & Hak Akses per Peran
* Autentikasi berbasis sesi Laravel + Inertia, pengaturan status aktif akun (`is_active`), dan pembatasan akses data berbasis *Laravel Policies*.

### MVP-02: Master Data Pelanggan, Produk/Jasa, & Harga
* **Pelanggan (`customers`):** Nama perusahaan, PIC, jabatan, email, telepon/WhatsApp, NPWP, alamat penagihan, dan termin pembayaran bawaan.
* **Produk/Jasa (`products`):** Kode SKU, nama item, deskripsi standar, tipe (`goods` / `service`), satuan (`pcs`, `unit`, `paket`, `mandays`), harga jual standar, dan status objek PPN.

### MVP-03: Pembuatan Penawaran (*Quotation Builder*)
* **Header:** Pemilihan pelanggan, tanggal penawaran, masa berlaku (`valid_until`), syarat pembayaran (`payment_terms`), dan syarat & ketentuan (`terms_and_conditions`).
* **Item & Kalkulasi:** Tambah/hapus baris item, diskon per baris (`%` atau `Rp`), diskon global, serta kalkulasi PPN otomatis (tarif PPN dinamis dari pengaturan perusahaan, misal 11% atau 12%).

### MVP-04: Penomoran Otomatis & Sistem Revisi
* Format penomoran otomatis per bulan (contoh: `QT/2026/12/0001`).
* Fitur **"Buat Revisi"** yang menyalin dokumen menjadi `QT/2026/12/0001-Rev1`, `Rev2`, dst., serta mengunci dokumen versi lama sebagai arsip baca-saja (*read-only*).

### MVP-05: Siklus Status Penawaran
* Alur status ketat: `Draft` $\rightarrow$ `Submitted` $\rightarrow$ `Approved` / `Rejected` $\rightarrow$ `Sent` $\rightarrow$ `Accepted` / `Declined` / `Expired`.

### MVP-06: Export PDF Resmi
* Cetak dokumen A4 ber-kop surat, logo perusahaan, rincian item multi-halaman, informasi rekening pembayaran, syarat ketentuan, dan blok tanda tangan.

### MVP-07: Pelengkap Wajib MVP
* **Pengaturan Profil Perusahaan:** Upload logo, alamat kop surat, NPWP, info rekening bank, dan template Syarat & Ketentuan.
* **Duplikasi Penawaran (*Clone*):** Menyalin penawaran lama untuk dibuatkan ke klien baru dalam 1 klik.
* **Otomatisasi Kedaluwarsa:** *Cron job* harian yang otomatis mengubah status `Sent` menjadi `Expired` jika melewati `valid_until`.
* **Log Aktivitas Dokumen:** Mencatat riwayat waktu, pelaku, dan alasan setiap perubahan status.

---

## 4. Ruang Lingkup Fase 2: Lanjutan (Enterprise & Automation)
* **ADV-01 — Approval Bertingkat (*Multi-Tier Approval Matrix*):** Aturan persetujuan dinamis berdasarkan nilai total penawaran, persentase diskon, atau batas minimum *Gross Margin* (HPP).
* **ADV-02 — Kirim via Email/WhatsApp & Tautan Klien:** Portal publik tanpa login berbasis *signed token* agar klien dapat melihat penawaran, mengunduh PDF, dan menekan tombol Setuju/Minta Revisi.
* **ADV-03 — Tanda Tangan Digital & QR Code Verifikasi:** Penyematan *e-signature* internal & klien serta QR Code unik di PDF untuk memvalidasi keaslian dokumen.
* **ADV-04 — Konversi ke Sales Order / Proforma Invoice:** Konversi 1-klik dari penawaran berstatus `Accepted` ke dokumen pesanan penjualan atau tagihan uang muka.
* **ADV-05 — Dashboard Win Rate & Pipeline Penjualan:** Grafik nilai *pipeline* aktif, rasio keberhasilan (*Win Rate %*), performa per *sales*, dan analisis alasan penolakan.
* **ADV-06 — Pengingat Otomatis:** Notifikasi pengingat *follow-up* (H+3 setelah dikirim) dan peringatan H-3 sebelum masa berlaku penawaran habis.

---

## 5. Implementation Checklist (TODO)
* [ ] **Fase 1:** Setup Laravel 12 + Inertia React (TS) + PostgreSQL 16 + Spatie RBAC + Migrasi Database.
* [ ] **Fase 2:** Halaman Pengaturan Perusahaan, CRUD Master Pelanggan, dan CRUD Master Produk/Jasa.
* [ ] **Fase 3:** Implementasi `QuotationCalculatorService` (`BCMath`), `DocumentNumberGenerator` (`lockForUpdate`), dan UI *Quotation Builder*.
* [ ] **Fase 4:** State Machine `QuotationStatus`, alur *Approval/Reject*, fitur *Revise* (`-Rev1`), dan *Scheduler* status `Expired`.
* [ ] **Fase 5:** Export PDF A4 (`spatie/laravel-pdf`) dan *Automated Feature Tests* dengan Pest PHP.