# Spec irisan 5: Export PDF & Verifikasi (Fase 5)

**Type:** spec
**Status:** ready-for-agent
**Feature:** `quotation-delivery`

## Problem Statement

Quotation yang sudah `Approved` atau `Sent` belum bisa diunduh sebagai dokumen resmi ber-kop surat perusahaan. Pengguna juga belum punya bukti akhir bahwa seluruh sisa MVP (Fase 3–5) berjalan sesuai PRD: test hijau, kualitas kode bersih, dokumen dan `progress.md` sinkron, serta perubahan ter-push.

## Solution

Modul output dan penutup MVP sesuai MVP-06 dan checklist Fase 5:

- **Export PDF** — Quotation berstatus `Approved` atau `Sent` dapat diunduh sebagai PDF A4 ber-kop surat: logo dan identitas perusahaan, data Customer, header dokumen, rincian item multi-halaman, Subtotal/Discount/DPP/PPN/Grand Total, informasi rekening, S&K, dan blok tanda tangan. Tombol unduh hanya tampil bagi pengguna yang berhak dan hanya pada status yang sah.
- **Verifikasi akhir** — dokumentasi (PRD, ERD, skema database, UML, `GLOSSARY.md`) diselaraskan dengan implementasi Fase 3–5, `progress.md` diperbarui, seluruh pemeriksaan kualitas dijalankan, dan semua commit di-push ke `origin/main`.

## User Stories

1. Sebagai Sales Executive, saya ingin mengunduh PDF Quotation `Approved`/`Sent` milik saya, supaya saya bisa mengirim penawaran resmi ke Customer.
2. Sebagai Sales Manager, Admin, Director, dan Finance, saya ingin mengunduh PDF Quotation berstatus `Approved`/`Sent` milik siapa pun, supaya saya bisa meninjau atau meneruskan dokumen resmi.
3. Sebagai Sales Admin, saya ingin mengunduh PDF Quotation `Approved`/`Sent` milik saya, supaya saya bisa membantu proses pengiriman tanpa melewati batas kepemilikan.
4. Sebagai pengguna, saya ingin Quotation berstatus `Draft`, `Rejected`, `Expired`, `Accepted`, atau `Declined` tidak bisa diunduh PDF-nya, supaya hanya dokumen sah yang keluar dari sistem.
5. Sebagai Sales Executive, saya ingin mendapat 403 saat mencoba mengunduh PDF Quotation milik sales lain, supaya data penawaran tetap terpisah.
6. Sebagai Director dan Finance, saya ingin dapat mengunduh PDF tanpa bisa mengubah Quotation, supaya peran lihat-saja tetap aman.
7. Sebagai pengguna, saya ingin PDF memuat kop surat berisi logo perusahaan (bila ada), nama, NPWP, alamat, telepon, dan email dari profil perusahaan, supaya dokumen terlihat resmi.
8. Sebagai pengguna, saya ingin PDF memuat data Customer (nama perusahaan, PIC, alamat penagihan, NPWP bila ada, kontak), supaya dokumen bisa dikirim ke alamat yang benar.
9. Sebagai pengguna, saya ingin PDF memuat nomor Quotation (termasuk akhiran `-RevN` untuk Revision), tanggal Quotation, `valid_until`, termin pembayaran, dan status, supaya identitas dokumen jelas.
10. Sebagai pengguna, saya ingin PDF menampilkan tabel item dengan nama snapshot, deskripsi, satuan, quantity, harga satuan, Discount baris, status PPN, dan `line_total`, supaya rincian perhitungan dapat diaudit Customer.
11. Sebagai pengguna, saya ingin PDF menampilkan ringkasan Subtotal, Discount global, DPP, tarif PPN, PPN, dan Grand Total yang sama persis dengan angka tersimpan, supaya tidak ada selisih antara layar dan cetakan.
12. Sebagai pengguna, saya ingin PDF menampilkan informasi rekening pembayaran dan S&K dari profil/dokumen, supaya Customer tahu cara membayar dan syarat yang berlaku.
13. Sebagai pengguna, saya ingin PDF memuat blok tanda tangan, supaya format penawaran sesuai kebiasaan bisnis.
14. Sebagai pengguna, saya ingin rincian item yang banyak terpecah rapi ke beberapa halaman A4 tanpa memotong baris di tengah, supaya PDF tetap terbaca.
15. Sebagai pengguna, saya ingin nama file unduhan memuat nomor Quotation, supaya file mudah dikenali dan diarsipkan.
16. Sebagai Sales Executive, saya ingin PDF tidak pernah memuat HPP (`cost_price`) meskipun saya tidak berhak melihatnya, supaya tidak ada kebocoran informasi sensitif.
17. Sebagai pengguna, saya ingin tombol "Unduh PDF" di halaman detail hanya muncul bila Quotation berstatus `Approved`/`Sent` dan saya berhak mengekspornya, supaya UI konsisten dengan server.
18. Sebagai pengguna, saya ingin tombol unduh tetap berfungsi pada Revision `Approved`/`Sent` yang berhak saya lihat, supaya arsip revisi bisa dicetak.
19. Sebagai pengguna, saya ingin akses unduh langsung tanpa izin atau pada status salah mendapat 403 (bukan file kosong), supaya kontrol akses terlihat jelas.
20. Sebagai pengguna, saya ingin unduhan tidak bergantung pada state React (dapat diakses lewat URL langsung), supaya tautan unduhan bisa dipakai ulang.
21. Sebagai tim pengembang, saya ingin dokumentasi Fase 3–5 mencerminkan perilaku nyata (termasuk penyesuaian matriks export Sales Admin dan catatan snapshot profil bila ada), supaya dokumen tetap jadi sumber kebenaran.
22. Sebagai tim pengembang, saya ingin `progress.md` mencatat tiket irisan 3–5 selesai beserta commit hash dan batas yang diketahui, supaya status proyek mudah dilacak.
23. Sebagai tim pengembang, saya ingin seluruh test Pest lulus pada PostgreSQL `db_qms_test`, supaya regresi sisa MVP tertangkap.
24. Sebagai tim pengembang, saya ingin Pint, PHPStan, `tsc`, `vp check`, dan `npm run build` bersih, supaya kualitas kode terjaga.
25. Sebagai tim pengembang, saya ingin semua perubahan ter-commit dengan pesan jelas dan ter-push ke `origin/main`, supaya pekerjaan tersimpan di remote.

## Implementation Decisions

- **Ruang lingkup**: export PDF Fase 5 dan verifikasi penutup sisa MVP; tidak ada fitur baru di luar MVP-06 dan penyesuaian dokumentasi.
- **Dependency**: menambah `spatie/laravel-pdf` dan driver `dompdf/dompdf` sesuai PRD Fase 5 (driver pure PHP dipilih agar tidak bergantung pada binary browser/CI). Template PDF dirender dari Blade/HTML yang mengonsumsi data Quotation, item snapshot, dan profil perusahaan. Konfigurasi default memakai driver `dompdf`, dengan opsi env untuk mengganti driver di lingkungan lain.
- **Data profil perusahaan**: tabel tidak memiliki kolom snapshot profil pada `quotations`; PDF membaca `company_profiles` saat dirender (kecuali angka dan `tax_rate` yang tetap dari dokumen). Bila perlu, catatan "disalin ke dokumen" di dokumen skema/ERD diselaraskan pada tiket verifikasi agar merujuk pada `tax_rate` dan data dokumen yang benar-benar disimpan.
- **Otorisasi export**: `QuotationPolicy::export` mensyaratkan izin `quotations.export`, status Quotation `Approved` atau `Sent`, dan hak akses dokumen: Sales Executive hanya miliknya (`created_by`), Sales Manager/Admin/Director/Finance seluruh Quotation, Sales Admin hanya miliknya (`created_by`, mengikuti `quotations.view.own` yang sudah di-seed). Status lain atau bukan pemilik → 403. Bila matriks PRD menyebut Sales Admin "Semua" pada baris Export, tiket verifikasi menyelaraskan matriks tersebut ke "Milik" agar konsisten dengan permission seeder.
- **Route & respons**: satu route unduh `/quotations/{quotation}/export` (nama `quotations.export`, `uuid` sebagai kunci). Respons berupa unduhan PDF (`Content-Type: application/pdf`, `Content-Disposition: attachment`) dengan nama file berbasis nomor Quotation yang aman untuk filesystem (garis miring dinormalkan). Controller memeriksa Gate lalu mengembalikan PDF. Endpoint tersedia untuk semua pengguna login berizin; tidak ada state khusus di frontend.
- **Konten PDF**: halaman A4; kop surat dengan logo (bila `logo_path` ada dan file tersedia), identitas perusahaan; blok Customer; metadata dokumen; tabel item dengan snapshot; ringkasan total tersimpan (tidak dihitung ulang untuk ditampilkan); rekening; S&K; blok tanda tangan. Tidak pernah memuat `cost_price`. CSS cetak menangani pindah halaman tabel multi-halaman.
- **UI**: halaman detail Quotation menampilkan tombol "Unduh PDF" hanya bila `canExport` (dihitung server dari Gate) true; tombol berupa tautan/form GET ke route export. Tidak ada perubahan pada builder.
- **Dokumentasi & verifikasi**: PRD checklist Fase 3–5, catatan penyimpangan (matriks export Sales Admin, snapshot profil), `progress.md` (tabel irisan 3–5, status verifikasi, limit), dan dokumen lain hanya diubah bila perilaku nyata menyimpang. Satu tiket verifikasi menutup dengan full test suite PostgreSQL, Pint, PHPStan, `tsc`, `vp check`, `npm run build`, commit, dan push.

## Testing Decisions

- **Seam utama**: HTTP feature test (Pest, PostgreSQL, `RefreshDatabase`) — `GET` route export, status 200/403, header `Content-Type`/`Content-Disposition`, isi response PDF valid (`%PDF`), dan props `canExport` pada halaman detail. Prior art: `tests/Feature/Authorization/PolicyTest.php`, feature test pelanggan/produk/quotation.
- **Isi PDF**: karena PDF dihasilkan oleh renderer eksternal, pengujian fokus pada perilaku HTTP (status, header, file valid, nama file) dan keberadaan data melalui view/render atau fakta bahwa total tersimpan yang dipakai; hindari menguji detail CSS/HTML yang rapuh.
- **Matriks akses**: dataset peran pada 6 role untuk status `Approved`/`Sent` (diizinkan) dan `Draft`/`Rejected`/`Expired`/`Accepted`/`Declined` (403); Sales Executive/Sales Admin tidak boleh mengunduh milik orang lain; Director/Finance boleh mengunduh tanpa izin ubah.
- **Verifikasi**: seluruh suite Pest hijau (PostgreSQL), Pint, PHPStan, `tsc`, `vp check`, `npm run build` bersih; `git status` bersih dan branch `main` sinkron dengan `origin/main`.
- **Yang tidak diuji terpisah**: tidak ada unit test policy/tampilan; tidak ada snapshot test visual PDF.

## Out of Scope

- Approval bertingkat dan ambang diskon/nilai (ADV-01).
- Pengiriman email/WhatsApp, portal klien, tanda tangan digital/QR (ADV-02/03), konversi Sales Order (ADV-04), dashboard pipeline (ADV-05), pengingat otomatis (ADV-06).
- Pengarsipan PDF ke storage, watermark, enkripsi PDF, atau pengiriman otomatis.
- Perubahan data Quotation di luar pembacaan untuk export.
- Fitur baru di luar MVP dan refactor besar yang tidak diminta.

## Further Notes

- Spec ini adalah penutup rangkaian `.scratch/quotation-builder/spec.md` → `.scratch/quotation-lifecycle/spec.md` → `.scratch/quotation-delivery/spec.md`; checklist PRD Fase 3–5 ditandai selesai pada tiket verifikasi.
- Instalasi `spatie/laravel-pdf` memakai driver `dompdf/dompdf` sehingga render PDF dan test tidak memerlukan browser/headless atau layanan eksternal. Template dibatasi pada dukungan CSS DOMPDF (tabel/layout statis, page-break) dan logo lokal perlu disematkan agar tidak bergantung pada request eksternal.
- `npm run build` dan Wayfinder perlu dijalankan ulang bila route/halaman berubah.
