# 01: Daftar dan detail Quotation (read-only)

**What to build:** Jalur baca Quotation end-to-end: menu Quotation di sidebar sesuai izin, halaman daftar yang hanya menampilkan Quotation yang boleh dilihat pengguna sesuai `QuotationPolicy::view` (dengan kondisi kosong yang jelas), serta halaman detail read-only berisi header, item snapshot, total tersimpan, dan status. Sales Executive dan Sales Admin hanya melihat miliknya; Sales Manager, Admin, Director, dan Finance melihat semua. Pengguna tanpa hak lihat mendapat 403 pada daftar/detail.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Menu Quotation muncul di sidebar hanya bila shared prop izin lihat Quotation (`canViewQuotations`) true; seluruh navigasi memakai helper Wayfinder
- [x] Halaman daftar menampilkan nomor, Customer, tanggal, status, dan Grand Total hanya untuk Quotation yang lolos `QuotationPolicy::view`; urutan terbaru masuk akal dan kondisi kosong punya pesan jelas
- [x] Sales Executive dan Sales Admin hanya melihat Quotation dengan `created_by` dirinya; Sales Manager, Admin, Director, dan Finance melihat seluruh Quotation
- [x] Halaman detail read-only memakai `uuid` dan menampilkan header, daftar item snapshot, ringkasan total tersimpan, dan status
- [x] Pengguna tanpa hak lihat mendapat 403 pada daftar/detail
- [x] Props halaman tidak memuat `cost_price`/HPP
- [x] Feature test HTTP (Pest, PostgreSQL) mencakup matriks 6 role untuk daftar dan detail, scoping kepemilikan SE/Sales Admin, kondisi kosong, dan 403
- [x] `npm run build`, `npm run types:check`, dan `npm run check` bersih untuk halaman baru

## Comments

Selesai: `QuotationController@index/show`, route `quotations.index`/`quotations.show` dengan constraint UUID, `QuotationPolicy::viewAny/viewAll/view`, shared prop `auth.canViewQuotations`, menu sidebar, halaman `quotations/index` dan `quotations/show`, helper format `resources/js/lib/format.ts`. Feature test `tests/Feature/Quotations/QuotationReadTest.php` mencakup 6 role, scoping SE/Sales Admin, urutan & kondisi kosong, 403, UUID, soft-deleted customer, dan tanpa `cost_price`.
