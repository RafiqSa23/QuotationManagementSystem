# Spec: Foundation (Irisan 1)

**Type:** spec
**Status:** ready-for-agent
**Feature:** `foundation`

## Problem Statement

Tim sales perusahaan masih membuat penawaran harga manual di Excel/Word. Tidak ada kontrol approval diskon, perhitungan PPN tidak konsisten, dan riwayat revisi hilang. Sebelum fitur bisnis bisa dibangun, aplikasi belum punya fondasi: belum ada proyek Laravel, belum ada login, hak akses, maupun profil perusahaan.

## Solution

Sebuah instalasi Laravel 13 + Inertia React (TypeScript) untuk satu perusahaan, berisi fondasi yang dapat dipakai irisan fitur berikutnya: autentikasi tanpa registrasi publik, RBAC enam role, pengelolaan akun oleh Admin, profil perusahaan satu baris (kop surat + tarif PPN), serta skema database penawaran yang sudah dimigrasikan. Tidak ada fitur quotation yang aktif di irisan ini.

## User Stories

### Autentikasi

1. Sebagai user aktif, saya ingin login dengan email dan password, supaya saya bisa mengakses aplikasi.
2. Sebagai user, saya ingin pesan kesalahan jelas saat kredensial salah, supaya saya tahu apa yang harus diperbaiki.
3. Sebagai user nonaktif, saya ingin ditolak saat login dengan pesan "akun dinonaktifkan", supaya saya tidak mengira itu kesalahan password.
4. Sebagai user yang dinonaktifkan saat masih login, saya ingin sesi saya langsung ditolak pada request berikutnya, supaya akses terhenti tanpa menunggu logout manual.
5. Sebagai user, saya ingin logout, supaya sesi berakhir.
6. Sebagai user, saya ingin melakukan reset password lewat email, supaya saya bisa masuk kembali saat lupa password.
7. Sebagai pengunjung, saya tidak ingin menemukan halaman registrasi publik, supaya akun hanya dibuat Admin.
8. Sebagai user, saya ingin halaman profil menampilkan nama dan email saya, supaya datanya bisa diverifikasi.

### Pengelolaan user oleh Admin

9. Sebagai Admin, saya ingin membuat user baru dengan nama, email, password awal, dan satu role, supaya anggota tim bisa mulai bekerja.
10. Sebagai Admin, saya ingin mengubah nama dan email user, supaya data tetap akurat.
11. Sebagai Admin, saya ingin menonaktifkan user, supaya aksesnya dicabut tanpa menghapus histori.
12. Sebagai Admin, saya ingin mengaktifkan kembali user, supaya akses bisa dipulihkan.
13. Sebagai Admin, saya ingin mengganti role user, supaya tanggung jawab bisa dipindahkan.
14. Sebagai Admin, saya ingin melihat daftar user beserta role dan status aktifnya, supaya mudah diaudit.
15. Sebagai Admin, saya ingin dicegah menonaktifkan atau menghapus akun sendiri dan Admin terakhir, supaya sistem tidak terkunci.
16. Sebagai Admin, saya ingin reset password user lain, supaya user yang terkunci bisa dibantu.

### Hak akses

17. Sebagai non-Admin, saya ingin mendapat 403 saat membuka halaman manajemen user atau profil perusahaan, supaya batas wewenang jelas.
18. Sebagai Sales Executive, saya ingin menu dan tombol yang tidak menjadi hak saya tidak tampil, supaya UI tidak menyesatkan.
19. Sebagai pemilik sistem, saya ingin enam role tersedia dengan izin sesuai matriks PRD, supaya aturan bisnis bisa ditegakkan sejak awal.
20. Sebagai Sales Executive, saya ingin policy hanya mengizinkan data milik saya (`sales_owner_id`/`created_by`), supaya saya tidak melihat penawaran rekan lain.
21. Sebagai Sales Manager, saya ingin policy mengizinkan akses seluruh data dan pemindahan kepemilikan pelanggan, supaya tim bisa dikelola.
22. Sebagai Finance/Director, saya ingin izin melihat data seluruh perusahaan dan HPP, tanpa izin membuat atau menyetujui penawaran, supaya peran verifikasi tidak bercampur dengan operasional.

### Profil perusahaan

23. Sebagai Admin, saya ingin melihat profil perusahaan saat ini, supaya saya tahu data apa yang akan tercetak di dokumen.
24. Sebagai Admin, saya ingin mengubah nama, kode, NPWP, alamat, telepon, email, informasi rekening, dan template S&K, supaya kop surat benar.
25. Sebagai Admin, saya ingin mengunggah dan mengganti logo perusahaan, supaya dokumen beridentitas resmi.
26. Sebagai Admin, saya ingin menghapus logo, supaya bisa kembali ke kop tanpa logo.
27. Sebagai Admin, saya ingin mengatur tarif PPN default 0–100%, supaya perhitungan pajak mengikuti aturan yang berlaku.
28. Sebagai Admin, saya ingin perubahan profil langsung dipakai dokumen baru tanpa mengubah dokumen lama, supaya histori tetap konsisten.

### Profil pribadi

29. Sebagai user, saya ingin mengubah nama saya sendiri, supaya profil akurat.
30. Sebagai user, saya ingin mengubah password dengan konfirmasi password lama, supaya akun aman.
31. Sebagai user, saya ingin mengunggah avatar opsional, supaya mudah dikenali.

### Fondasi teknis

32. Sebagai developer, saya ingin database PostgreSQL terisi skema final (profil perusahaan, user, pelanggan, produk, penomoran, penawaran, item, log, tabel RBAC), supaya irisan berikutnya tidak perlu migrasi ulang besar.
33. Sebagai developer, saya ingin enum `QuotationStatus` beserta transisi sahnya tersedia, supaya state machine irisan berikutnya punya satu sumber kebenaran.
34. Sebagai developer, saya ingin timestamp disimpan UTC sejak awal, supaya deploy di cloud tidak menggeser tanggal; konversi tampilan ke WIB diterapkan saat fitur dokumen menampilkan tanggal (irisan 3).
35. Sebagai developer, saya ingin seeder menghasilkan Admin dari `ADMIN_EMAIL`/`ADMIN_PASSWORD`, supaya instalasi baru langsung bisa dipakai.
36. Sebagai developer, saya ingin seeder gagal cepat bila `ADMIN_PASSWORD` kosong, supaya tidak ada password default yang bocor.
37. Sebagai developer, saya ingin seluruh route terlindungi middleware status aktif, supaya penonaktifan user berlaku menyeluruh.
38. Sebagai developer, saya ingin dokumen PRD/ERD/skema/UML/glosarium mencerminkan keputusan single-company, supaya tidak ada spesifikasi yang bertentangan.

## Implementation Decisions

### Stack & lingkungan

- Laravel 13, Inertia.js, React 19 + TypeScript, Tailwind + shadcn/ui, PostgreSQL 18, Pest.
- Laravel React starter kit sebagai basis; hapus route, halaman, dan tautan registrasi. Autentikasi lain (login, logout, reset password, verifikasi email, settings) tetap.
- Database `db_qms` (PostgreSQL melipat nama unquoted); `.env` memakai driver `pgsql`.
- `APP_TIMEZONE=UTC` untuk penyimpanan; konversi eksplisit ke Asia/Jakarta baru dipakai saat halaman dokumen menampilkan tanggal (irisan 3), bukan dengan mengubah timezone aplikasi.

### Model domain (mengikuti `GLOSSARY.md`)

- Single-company: `company_profiles` singleton (satu baris, `id = 1`), tanpa `company_id` di tabel mana pun.
- `users` memiliki `is_active`; role via `spatie/laravel-permission`, **satu role per user** (divalidasi di UI dan server meski tabel mendukung banyak).
- Enam role kanonik: `sales_executive`, `sales_manager`, `admin`, `director`, `finance`, `sales_admin`; label dua bahasa hanya di lapisan tampilan.
- Permission granular, penamaan `domain.action` + cakupan: `customers.view.own`, `customers.view.all`, `customers.manage`, `customers.transfer`, `products.view`, `products.manage`, `products.view_cost`, `quotations.view.own`, `quotations.view.all`, `quotations.manage.own`, `quotations.manage.all`, `quotations.submit`, `quotations.approve`, `quotations.revise`, `quotations.export`, `quotations.close`, `company_profile.manage`, `users.manage`, `logs.view`. Pemetaan role mengikuti matriks PRD.
- Batas kepemilikan: `customers.sales_owner_id` dan `quotations.created_by`; ditegakkan lewat Policy, bukan filter query yang tersebar.
- `QuotationStatus` enum: `draft`, `submitted`, `approved`, `rejected`, `sent`, `accepted`, `declined`, `expired`, dengan tabel transisi sah:

```text
draft      → submitted
submitted  → approved | rejected
approved   → sent | draft
rejected   → draft
sent       → accepted | declined | expired | draft
expired    → draft
```

Status akhir (`accepted`, `declined`, `expired`) tidak punya transisi keluar kecuali `expired → draft` (revisi).

- Nilai uang `NUMERIC(19,4)` sejak migrasi awal; aturan hitung (BCMath, alokasi diskon proporsional, pembulatan half-up 0 desimal) belum diimplementasikan.
- `quotations.uuid` untuk URL publik; `document_sequences` unik `(prefix, year, month)`; `products.cost_price` ada dengan izin baca terbatas.
- `company_profiles.default_tax_rate` `NUMERIC(5,2)`, validasi 0–100, default 11.00.

### Antarmuka HTTP (Inertia)

- Halaman baru: manajemen user (index + form), profil perusahaan (edit), profil pribadi (sudah ada di starter kit).
- Semua route aplikasi memakai middleware `auth` + `EnsureUserIsActive`; halaman admin memakai otorisasi permission, bukan pengecekan nama role.
- Navigasi menyembunyikan item tanpa izin; server tetap menolak dengan 403.
- Nonaktifkan diri sendiri dan menonaktifkan Admin terakhir ditolak di level request.
- Perubahan profil perusahaan langsung terlihat pada form penawaran berikutnya karena dokumen menyimpan salinan nilai.

### Data & seed

- Satu seeder idempoten: 1 baris profil perusahaan placeholder, 6 role + permission, 1 Admin dari env.
- Seeder menghentikan proses dengan pesan jelas bila `ADMIN_PASSWORD` kosong.

### Dokumentasi

- PRD/ERD/skema/UML/`GLOSSARY.md` adalah sumber kebenaran; setiap penyimpangan implementasi harus memperbarui dokumen pada commit yang sama.

## Testing Decisions

- **Seam tunggal:** feature test HTTP Laravel + Pest. Test menembak route sungguhan (`actingAs`, kirim request, assert status/redirect/Inertia props/DB state). Tidak ada test yang memanggil method controller langsung.
- Yang diuji adalah perilaku yang bisa diamati user: login, penolakan akun nonaktif, 404 route registrasi, 403 pada route admin, CRUD user + validasi role tunggal, perlindungan Admin terakhir, simpan profil perusahaan + validasi tarif PPN, upload/hapus logo, dan seeder menghasilkan Admin + 6 role.
- Satu pengecualian di bawah seam HTTP: unit test murni untuk tabel transisi `QuotationStatus` (fungsi tanpa I/O), karena perilakunya adalah tabel, bukan interaksi.
- Tidak ada test komponen React di irisan ini; kontrak halaman diuji dari sisi server lewat Inertia props.
- Prior art: test bawaan starter kit (auth, email verification, settings/profile) menjadi pola; semua test baru memakai Pest dan `RefreshDatabase`.
- Setiap test harus tetap lulus dengan database PostgreSQL, bukan SQLite, karena constraint dan tipe kolom berbeda.

## Out of Scope

- CRUD master pelanggan dan produk (irisan 2).
- Quotation builder, kalkulasi, penomoran otomatis (irisan 3).
- State machine runtime, approval/reject UI, revisi, clone, scheduler kedaluwarsa (irisan 4).
- Export PDF.
- Dashboard, portal klien, email/WhatsApp, e-signature, QR, sales order, pengingat (fase 2 PRD).
- Halaman penampil log aktivitas; tabel log sudah ada, UI menyusul.
- Multi-tenant/SaaS, API token, notifikasi realtime.
- Penerjemahan penuh UI (label role dua bahasa saja).

## Further Notes

- Kredensial database (`db_qms`, user PostgreSQL + password) diperlukan sebelum migrasi; password diserahkan pemilik mesin, bukan disimpan di repo.
- Repo: `https://github.com/RafiqSa23/QuotationManagementSystem`, branch `main`.
- Scaffold harus dibuat di direktori sementara lalu dipindahkan ke root agar dokumen yang ada tidak tertimpa; riwayat git dipertahankan.
