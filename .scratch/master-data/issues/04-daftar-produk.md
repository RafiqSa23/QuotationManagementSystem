# 04: Daftar produk dengan HPP tersembunyi

**What to build:** Halaman Produk & Jasa menampilkan katalog dengan SKU, nama, tipe, satuan, harga jual standar, status objek PPN, status aktif, dan HPP hanya bagi pengguna yang berhak melihat HPP. Sales Executive dan Sales Admin menerima katalog tanpa `cost_price` sama sekali di data yang dikirim ke browser. Daftar bisa disaring berdasarkan status aktif dan dicari berdasarkan SKU atau nama.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Route daftar produk dapat diakses semua role dengan izin lihat produk
- [x] Daftar menampilkan SKU, nama, tipe, satuan, harga jual, status objek PPN, dan status aktif
- [x] `cost_price` hanya dikirim ke pengguna dengan izin lihat HPP; Sales Executive dan Sales Admin tidak menerimanya di props
- [x] Filter status aktif dan pencarian SKU/nama bekerja
- [x] Menu Produk di sidebar hanya muncul bagi pengguna yang berhak
- [x] Feature test HTTP mencakup props HPP untuk Sales Manager vs Sales Executive dan hasil filter

## Comments

Selesai: route `products.index` + `ProductController@index`. Otorisasi lewat `ProductPolicy` (`viewAny` untuk `products.view`, `viewCost` untuk `products.view_cost`). Pencarian `ilike` pada `sku`/`name` dengan wildcard di-escape, filter `active` (`1`/`0`, nilai lain diabaikan), soft-deleted produk otomatis tidak ikut. `cost_price` hanya di-merge ke props bila `viewCost`; mask di server (bukan CSS). Halaman `resources/js/pages/products/index.tsx` berupa tabel dengan form cari + filter status dan badge PPN/aktif. Sidebar memakai shared prop `auth.canViewProducts` (`checkPermissionTo` agar aman saat permission belum di-seed). 14 feature test HTTP (`ProductIndexTest`): 6 role, masking HPP, pencarian, filter, soft delete, wildcard, 403, flag menu.
