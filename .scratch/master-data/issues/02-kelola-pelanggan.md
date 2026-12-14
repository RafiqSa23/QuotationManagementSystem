# 02: Tambah, ubah, dan hapus pelanggan

**What to build:** Pengguna berizin dapat menambah pelanggan baru, mengubah data pelanggan yang boleh dikelolanya, dan menghapusnya. Form mencakup nama perusahaan, PIC, jabatan, email, telepon, NPWP, alamat penagihan, dan termin pembayaran bawaan. Sales Executive yang membuat pelanggan otomatis menjadi Sales Owner dan hanya bisa mengubah atau menghapus miliknya; Sales Manager dan Admin bisa mengelola semua pelanggan. Penghapusan bersifat soft delete sehingga pelanggan hilang dari daftar tetapi barisnya tetap ada untuk riwayat penawaran.

**Blocked by:** 01 — Daftar pelanggan dengan scoping kepemilikan

**Status:** done

- [x] Pengguna berizin dapat menyimpan pelanggan baru dan langsung melihatnya di daftar
- [x] Sales Executive yang membuat pelanggan menjadi Sales Owner-nya; Sales Manager/Admin dapat menentukan owner
- [x] Form menampilkan dan menyimpan seluruh kolom pelanggan: nama perusahaan, PIC, jabatan, email, telepon, NPWP, alamat penagihan, termin pembayaran
- [x] Validasi menolak nama perusahaan, PIC, dan alamat penagihan yang kosong, serta email yang tidak berformat email
- [x] Sales Executive tidak bisa mengubah atau menghapus pelanggan milik sales lain (403)
- [x] Sales Manager dan Admin dapat mengubah serta menghapus pelanggan siapa pun
- [x] Pelanggan yang dihapus tidak muncul lagi di daftar, dan barisnya hanya terisi `deleted_at`
- [x] Pesan galat tampil per kolom, dan penyimpanan sukses memberi umpan balik
- [x] Feature test HTTP mencakup simpan sukses, validasi, ubah, hapus, dan 403 lintas pemilik

## Comments

Selesai: `store`/`update`/`destroy` di `CustomerController` dengan `Gate::authorize` lewat `CustomerPolicy`. SE selalu jadi owner saat membuat; SM/Admin memilih owner aktif ber-role sales dari `owners` prop (pindah owner saat edit ditangani tiket 03 lewat `customers.transfer`). Soft delete + toast sukses. Dialog form di halaman daftar, `canManageCustomers` mengatur tombol. 14 feature test HTTP baru (`CustomerManagementTest`), termasuk validasi owner sales, matriks role, dan 403 lintas pemilik.
