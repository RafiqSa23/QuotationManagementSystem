# 03: Builder katalog produk dan baris item dinamis

**What to build:** Form Draft memiliki baris item dinamis yang bisa ditambah/dihapus/diurutkan. Setiap baris bisa memilih produk dari katalog aktif (hanya produk belum terhapus dengan `is_active = true`, tanpa `cost_price` di props) yang otomatis mengisi snapshot nama, deskripsi, satuan, harga jual standar, dan status PPN, atau diisi manual sebagai item ad-hoc tanpa `product_id`. Perubahan katalog setelah item masuk tidak mengubah snapshot; total tersimpan dihitung ulang server untuk banyak baris dengan diskon nol.

**Blocked by:** 02 — Buat Draft minimal dan penomoran otomatis

**Status:** done

- [x] Pilihan produk di form hanya memuat produk belum terhapus dan `is_active = true`; props katalog tidak pernah memuat `cost_price`
- [x] Memilih produk mengisi snapshot `item_name`, `description`, `unit`, `unit_price`, dan `is_taxable`; perubahan katalog kemudian tidak mengubah snapshot item pada Draft
- [x] Item ad-hoc dapat ditambah tanpa `product_id` dengan nama, deskripsi opsional, satuan, harga satuan, dan status PPN
- [x] Baris item dapat ditambah, dihapus, dan diurutkan; `sort_order` mengikuti urutan kiriman; minimal satu item tetap divalidasi
- [x] Validasi item berjalan per kolom dan per baris (quantity > 0 maks 2 desimal, `unit_price` ≥ 0, `is_taxable` boolean), galat tampil jelas di form
- [x] Server menghitung ulang `line_total`, `subtotal`, `dpp_amount`, `tax_amount`, dan `grand_total` dari seluruh baris; total kiriman klien tetap diabaikan
- [x] Detail Draft menampilkan seluruh item snapshot termasuk item ad-hoc
- [x] Feature test HTTP (Pest, PostgreSQL) mencakup snapshot produk, item ad-hoc, multi-baris, produk nonaktif/terhapus tidak muncul di pilihan, `cost_price` absen dari props, validasi item, dan total tersimpan
- [x] `npm run build`, `npm run types:check`, dan `npm run check` bersih

## Comments

- Baris katalog: snapshot diambil server dari `Product` berdasarkan `product_id`; field snapshot kiriman klien tetap divalidasi formatnya bila dikirim lalu diabaikan. Produk nonaktif/terhapus ditolak lewat rule `exists` dan query katalog eksplisit `whereNull('deleted_at')->where('is_active', true)`.
- Props katalog hanya memuat `id`, `sku`, `name`, `description`, `unit`, `base_price`, `is_taxable`; `cost_price` tidak pernah dikirim ke halaman builder.
- Urutan baris mengikuti urutan kiriman (`sort_order = index + 1`); tombol Naik/Turun/Hapus dan Tambah Item memakai state Inertia form.
- Total multi-baris dihitung ulang server dengan BCMath dan pembulatan half-up; ekstraksi `QuotationCalculatorService` bersama diskon tetap di tiket 04.
- Verifikasi akhir: 211 test / 1755 assertions lulus, Pint/PHPStan/tsc/`vp check`/build bersih.
