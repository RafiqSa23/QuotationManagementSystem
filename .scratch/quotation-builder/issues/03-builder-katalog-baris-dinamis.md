# 03: Builder katalog produk dan baris item dinamis

**What to build:** Form Draft memiliki baris item dinamis yang bisa ditambah/dihapus/diurutkan. Setiap baris bisa memilih produk dari katalog aktif (hanya produk belum terhapus dengan `is_active = true`, tanpa `cost_price` di props) yang otomatis mengisi snapshot nama, deskripsi, satuan, harga jual standar, dan status PPN, atau diisi manual sebagai item ad-hoc tanpa `product_id`. Perubahan katalog setelah item masuk tidak mengubah snapshot; total tersimpan dihitung ulang server untuk banyak baris dengan diskon nol.

**Blocked by:** 02 — Buat Draft minimal dan penomoran otomatis

**Status:** ready-for-agent

- [ ] Pilihan produk di form hanya memuat produk belum terhapus dan `is_active = true`; props katalog tidak pernah memuat `cost_price`
- [ ] Memilih produk mengisi snapshot `item_name`, `description`, `unit`, `unit_price`, dan `is_taxable`; perubahan katalog kemudian tidak mengubah snapshot item pada Draft
- [ ] Item ad-hoc dapat ditambah tanpa `product_id` dengan nama, deskripsi opsional, satuan, harga satuan, dan status PPN
- [ ] Baris item dapat ditambah, dihapus, dan diurutkan; `sort_order` mengikuti urutan kiriman; minimal satu item tetap divalidasi
- [ ] Validasi item berjalan per kolom dan per baris (quantity > 0 maks 2 desimal, `unit_price` ≥ 0, `is_taxable` boolean), galat tampil jelas di form
- [ ] Server menghitung ulang `line_total`, `subtotal`, `dpp_amount`, `tax_amount`, dan `grand_total` dari seluruh baris; total kiriman klien tetap diabaikan
- [ ] Detail Draft menampilkan seluruh item snapshot termasuk item ad-hoc
- [ ] Feature test HTTP (Pest, PostgreSQL) mencakup snapshot produk, item ad-hoc, multi-baris, produk nonaktif/terhapus tidak muncul di pilihan, `cost_price` absen dari props, validasi item, dan total tersimpan
- [ ] `npm run build`, `npm run types:check`, dan `npm run check` bersih
