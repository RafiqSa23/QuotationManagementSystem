# 02: Tambah, ubah, dan hapus pelanggan

**What to build:** Pengguna berizin dapat menambah pelanggan baru, mengubah data pelanggan yang boleh dikelolanya, dan menghapusnya. Form mencakup nama perusahaan, PIC, jabatan, email, telepon, NPWP, alamat penagihan, dan termin pembayaran bawaan. Sales Executive yang membuat pelanggan otomatis menjadi Sales Owner dan hanya bisa mengubah atau menghapus miliknya; Sales Manager dan Admin bisa mengelola semua pelanggan. Penghapusan bersifat soft delete sehingga pelanggan hilang dari daftar tetapi barisnya tetap ada untuk riwayat penawaran.

**Blocked by:** 01 — Daftar pelanggan dengan scoping kepemilikan

**Status:** ready-for-agent

- [ ] Pengguna berizin dapat menyimpan pelanggan baru dan langsung melihatnya di daftar
- [ ] Sales Executive yang membuat pelanggan menjadi Sales Owner-nya; Sales Manager/Admin dapat menentukan owner
- [ ] Form menampilkan dan menyimpan seluruh kolom pelanggan: nama perusahaan, PIC, jabatan, email, telepon, NPWP, alamat penagihan, termin pembayaran
- [ ] Validasi menolak nama perusahaan, PIC, dan alamat penagihan yang kosong, serta email yang tidak berformat email
- [ ] Sales Executive tidak bisa mengubah atau menghapus pelanggan milik sales lain (403)
- [ ] Sales Manager dan Admin dapat mengubah serta menghapus pelanggan siapa pun
- [ ] Pelanggan yang dihapus tidak muncul lagi di daftar, dan barisnya hanya terisi `deleted_at`
- [ ] Pesan galat tampil per kolom, dan penyimpanan sukses memberi umpan balik
- [ ] Feature test HTTP mencakup simpan sukses, validasi, ubah, hapus, dan 403 lintas pemilik
