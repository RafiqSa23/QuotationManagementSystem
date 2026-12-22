# 04: UI Quotation Builder

**What to build:** Halaman React/Inertia Quotation Builder: daftar Quotation, form tambah/ubah Draft dengan baris item dinamis (pilih produk aktif atau item ad-hoc), input Discount baris dan global, header Customer/tanggal/termin/S&K, preview live Subtotal/Discount/DPP/PPN/Grand Total, serta halaman detail read-only. Memakai helper Wayfinder, komponen shadcn/ui, dan tidak pernah menampilkan HPP.

**Blocked by:** 03 — Simpan dan ubah Draft Quotation

**Status:** ready-for-agent

- [ ] Halaman daftar Quotation menampilkan nomor, Customer, tanggal, status, Grand Total, dan kondisi kosong yang jelas; tombol buat tampil hanya bagi pengguna berizin `create`
- [ ] Form tambah/ubah Draft memuat Customer (hanya Customer yang boleh dilihat pengguna), `quotation_date`, `valid_until`, termin pembayaran, S&K
- [ ] Memilih Customer mengisi awal termin pembayaran dari `default_payment_terms` Customer (dapat diubah)
- [ ] Baris item dapat ditambah/dihapus dan diurutkan; pilihan produk hanya katalog aktif (tanpa `cost_price`) dan mengisi snapshot nama/deskripsi/satuan/harga/`is_taxable`
- [ ] Item ad-hoc dapat diisi manual tanpa `product_id` dengan nama, deskripsi, satuan, harga satuan, dan status PPN
- [ ] Setiap baris mendukung quantity, Discount (`percentage`/`fixed`), dan nilai Discount; header mendukung Discount global (`percentage`/`fixed`)
- [ ] Preview live menampilkan Subtotal, Discount, DPP, PPN, Grand Total mengikuti rumus yang sama dengan server; perubahan baris/Discount langsung memperbarui ringkasan
- [ ] Galat validasi server tampil per kolom, termasuk galat khusus item
- [ ] Halaman detail menampilkan header, snapshot item, ringkasan total, status, dan penanda arsip/revisi bila ada
- [ ] Tombol aksi/ubah tampil sesuai izin (`canManage`/Policy) dan status Draft
- [ ] `cost_price` tidak ada di props katalog maupun tampilan halaman Builder
- [ ] Seluruh navigasi memakai Wayfinder (`@/routes`, `@/actions`); tidak ada URL hardcoded
- [ ] `npm run build`, `npm run types:check`, `npm run check` bersih; feature test props diperbarui bila props berubah dan tetap hijau
