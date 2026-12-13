# 04: Daftar produk dengan HPP tersembunyi

**What to build:** Halaman Produk & Jasa menampilkan katalog dengan SKU, nama, tipe, satuan, harga jual standar, status objek PPN, status aktif, dan HPP hanya bagi pengguna yang berhak melihat HPP. Sales Executive dan Sales Admin menerima katalog tanpa `cost_price` sama sekali di data yang dikirim ke browser. Daftar bisa disaring berdasarkan status aktif dan dicari berdasarkan SKU atau nama.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Route daftar produk dapat diakses semua role dengan izin lihat produk
- [ ] Daftar menampilkan SKU, nama, tipe, satuan, harga jual, status objek PPN, dan status aktif
- [ ] `cost_price` hanya dikirim ke pengguna dengan izin lihat HPP; Sales Executive dan Sales Admin tidak menerimanya di props
- [ ] Filter status aktif dan pencarian SKU/nama bekerja
- [ ] Menu Produk di sidebar hanya muncul bagi pengguna yang berhak
- [ ] Feature test HTTP mencakup props HPP untuk Sales Manager vs Sales Executive dan hasil filter
