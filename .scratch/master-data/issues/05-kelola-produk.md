# 05: Tambah, ubah, nonaktifkan, dan hapus produk

**What to build:** Sales Manager dan Admin dapat menambah produk atau jasa, mengubahnya, menonaktifkannya, dan menghapus salah input. Form memuat SKU, nama, deskripsi, tipe (`goods`/`service`), satuan (`pcs`/`unit`/`paket`/`mandays`), harga jual standar, harga modal (HPP), status objek PPN, dan status aktif. SKU harus unik di antara produk yang belum dihapus. Role tanpa izin kelola hanya bisa melihat.

**Blocked by:** 04 — Daftar produk dengan HPP tersembunyi

**Status:** done

- [x] Sales Manager dan Admin dapat menyimpan produk/jasa baru dan melihatnya di daftar
- [x] Validasi menolak SKU kosong atau duplikat, nama kosong, tipe di luar `goods`/`service`, satuan di luar `pcs`/`unit`/`paket`/`mandays`, serta harga negatif
- [x] Form memungkinkan pengaturan harga jual, HPP, status objek PPN, dan status aktif
- [x] Produk yang dinonaktifkan tetap ada di daftar tetapi ditandai tidak aktif dan tidak ikut pilihan item baru
- [x] Hapus produk bersifat soft delete: hilang dari daftar, baris tetap ada
- [x] SKU milik produk yang sudah dihapus boleh dipakai ulang
- [x] Sales Executive, Director, Finance, dan Sales Admin tidak bisa menambah, mengubah, atau menghapus produk (403)
- [x] Feature test HTTP mencakup simpan sukses, validasi SKU duplikat, ubah, nonaktifkan, hapus, SKU dipakai ulang, dan 403 tanpa izin

## Comments

Selesai: route `products.store`/`update`/`destroy` + `ProductController@store/update/destroy`, otorisasi `ProductPolicy` (`create`/`update`/`delete` via `products.manage`). Validasi `sku` unik dengan `withoutTrashed()` (SKU produk terhapus boleh dipakai ulang), enum tipe/satuan, harga numerik `min:0`. Form dialog tambah/ubah di halaman produk; checkbox PPN & aktif dinormalisasi `$request->boolean()`; soft delete via `delete()`. `is_active=false` tetap tampil dengan badge Nonaktif dan tersaring keluar dari filter Aktif (nanti dipakai pemilih item Quotation Builder). 10 feature test HTTP (`ProductManagementTest`): create SM/Admin, validasi, update, nonaktifkan, soft delete + reuse SKU, 403 4 role tanpa izin.
