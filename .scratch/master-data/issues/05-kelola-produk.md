# 05: Tambah, ubah, nonaktifkan, dan hapus produk

**What to build:** Sales Manager dan Admin dapat menambah produk atau jasa, mengubahnya, menonaktifkannya, dan menghapus salah input. Form memuat SKU, nama, deskripsi, tipe (`goods`/`service`), satuan (`pcs`/`unit`/`paket`/`mandays`), harga jual standar, harga modal (HPP), status objek PPN, dan status aktif. SKU harus unik di antara produk yang belum dihapus. Role tanpa izin kelola hanya bisa melihat.

**Blocked by:** 04 — Daftar produk dengan HPP tersembunyi

**Status:** ready-for-agent

- [ ] Sales Manager dan Admin dapat menyimpan produk/jasa baru dan melihatnya di daftar
- [ ] Validasi menolak SKU kosong atau duplikat, nama kosong, tipe di luar `goods`/`service`, satuan di luar `pcs`/`unit`/`paket`/`mandays`, serta harga negatif
- [ ] Form memungkinkan pengaturan harga jual, HPP, status objek PPN, dan status aktif
- [ ] Produk yang dinonaktifkan tetap ada di daftar tetapi ditandai tidak aktif dan tidak ikut pilihan item baru
- [ ] Hapus produk bersifat soft delete: hilang dari daftar, baris tetap ada
- [ ] SKU milik produk yang sudah dihapus boleh dipakai ulang
- [ ] Sales Executive, Director, Finance, dan Sales Admin tidak bisa menambah, mengubah, atau menghapus produk (403)
- [ ] Feature test HTTP mencakup simpan sukses, validasi SKU duplikat, ubah, nonaktifkan, hapus, SKU dipakai ulang, dan 403 tanpa izin
