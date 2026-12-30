# 01: Export PDF Quotation

**What to build:** Unduhan PDF resmi A4 untuk Quotation berstatus `approved` atau `sent`: kop surat dengan logo dan identitas perusahaan, data Customer, metadata dokumen, tabel item snapshot multi-halaman, ringkasan Subtotal/Discount/DPP/PPN/Grand Total dari nilai tersimpan, informasi rekening, S&K, dan blok tanda tangan. Tombol "Unduh PDF" tampil di halaman detail hanya bila pengguna berhak dan status sah.

**Blocked by:** `.scratch/quotation-lifecycle/` tiket 01 — State machine QuotationStatus dan aksi transisi

**Status:** done

- [x] Dependency `spatie/laravel-pdf` terpasang dan terkonfigurasi sesuai kebutuhan render PDF
- [x] Route `GET /quotations/{quotation}/export` (nama `quotations.export`, kunci `uuid`) mengembalikan file PDF (`Content-Type: application/pdf`, `Content-Disposition: attachment`) dengan nama file berbasis nomor Quotation yang aman untuk filesystem
- [x] Policy/Gate export mensyaratkan izin `quotations.export`, status `approved` atau `sent`, dan kepemilikan: SE/Sales Admin hanya miliknya, SM/Admin/Director/Finance semua
- [x] Status `draft`, `rejected`, `expired`, `accepted`, `declined` dan pengguna tanpa hak/kepemilikan mendapat 403 tanpa menghasilkan file
- [x] PDF memuat kop surat (logo bila ada + nama, NPWP, alamat, telepon, email profil perusahaan), blok Customer (nama perusahaan, PIC, alamat penagihan, NPWP/kontak bila ada), nomor + akhiran Revision, tanggal, `valid_until`, termin, status
- [x] PDF memuat tabel item snapshot: nama, deskripsi, satuan, quantity, harga satuan, Discount, status PPN, `line_total`; serta ringkasan Subtotal, Discount global, DPP, tarif PPN, PPN, Grand Total yang sama dengan nilai tersimpan
- [x] PDF memuat informasi rekening, S&K dokumen (fallback profil bila kosong sesuai keputusan), dan blok tanda tangan; item banyak terpecah rapi multi-halaman A4
- [x] `cost_price`/HPP tidak pernah muncul di PDF maupun props halaman
- [x] Halaman detail menerima prop `canExport` dari server dan menampilkan tombol "Unduh PDF" hanya bila true; tautan memakai Wayfinder
- [x] Feature test HTTP (Pest, PostgreSQL) mencakup unduhan sukses (header + file `%PDF`), nama file, matriks 6 role untuk `approved`/`sent`, 403 status lain, 403 lintas pemilik SE/Sales Admin, dan prop `canExport`
- [x] `npm run build`, `npm run types:check`, `npm run check` bersih

## Comments

- Commit `a43d9cd`: `spatie/laravel-pdf` + driver `dompdf/dompdf`, route `quotations.export`, `QuotationController@export`, prop `canExport` + tombol "Unduh PDF" via Wayfinder, template `resources/views/pdfs/quotation.blade.php`, dan `QuotationPolicy::export` (izin + status `approved`/`sent` + hak lihat; arsip `is_latest = false` tetap dapat diekspor).
- Test `tests/Feature/Quotations/QuotationExportTest.php`: 43 lulus / 234 assertions, memakai DOMPDF nyata untuk header + `%PDF`, `Pdf::fake()` untuk konten HTML, matriks 6 role, 403 status/lintas pemilik, dan absensi `cost_price`.
