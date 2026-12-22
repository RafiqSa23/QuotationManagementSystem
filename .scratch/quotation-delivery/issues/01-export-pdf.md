# 01: Export PDF Quotation

**What to build:** Unduhan PDF resmi A4 untuk Quotation berstatus `approved` atau `sent`: kop surat dengan logo dan identitas perusahaan, data Customer, metadata dokumen, tabel item snapshot multi-halaman, ringkasan Subtotal/Discount/DPP/PPN/Grand Total dari nilai tersimpan, informasi rekening, S&K, dan blok tanda tangan. Tombol "Unduh PDF" tampil di halaman detail hanya bila pengguna berhak dan status sah.

**Blocked by:** `.scratch/quotation-lifecycle/` tiket 01 — State machine QuotationStatus dan aksi transisi

**Status:** ready-for-agent

- [ ] Dependency `spatie/laravel-pdf` terpasang dan terkonfigurasi sesuai kebutuhan render PDF
- [ ] Route `GET /quotations/{quotation}/export` (nama `quotations.export`, kunci `uuid`) mengembalikan file PDF (`Content-Type: application/pdf`, `Content-Disposition: attachment`) dengan nama file berbasis nomor Quotation yang aman untuk filesystem
- [ ] Policy/Gate export mensyaratkan izin `quotations.export`, status `approved` atau `sent`, dan kepemilikan: SE/Sales Admin hanya miliknya, SM/Admin/Director/Finance semua
- [ ] Status `draft`, `rejected`, `expired`, `accepted`, `declined` dan pengguna tanpa hak/kepemilikan mendapat 403 tanpa menghasilkan file
- [ ] PDF memuat kop surat (logo bila ada + nama, NPWP, alamat, telepon, email profil perusahaan), blok Customer (nama perusahaan, PIC, alamat penagihan, NPWP/kontak bila ada), nomor + akhiran Revision, tanggal, `valid_until`, termin, status
- [ ] PDF memuat tabel item snapshot: nama, deskripsi, satuan, quantity, harga satuan, Discount, status PPN, `line_total`; serta ringkasan Subtotal, Discount global, DPP, tarif PPN, PPN, Grand Total yang sama dengan nilai tersimpan
- [ ] PDF memuat informasi rekening, S&K dokumen (fallback profil bila kosong sesuai keputusan), dan blok tanda tangan; item banyak terpecah rapi multi-halaman A4
- [ ] `cost_price`/HPP tidak pernah muncul di PDF maupun props halaman
- [ ] Halaman detail menerima prop `canExport` dari server dan menampilkan tombol "Unduh PDF" hanya bila true; tautan memakai Wayfinder
- [ ] Feature test HTTP (Pest, PostgreSQL) mencakup unduhan sukses (header + file `%PDF`), nama file, matriks 6 role untuk `approved`/`sent`, 403 status lain, 403 lintas pemilik SE/Sales Admin, dan prop `canExport`
- [ ] `npm run build`, `npm run types:check`, `npm run check` bersih
