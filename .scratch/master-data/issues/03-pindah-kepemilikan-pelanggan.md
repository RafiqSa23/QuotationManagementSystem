# 03: Pindah kepemilikan pelanggan

**What to build:** Sales Manager dan Admin dapat memindahkan Sales Owner sebuah pelanggan ke user aktif lain, misalnya saat ada rotasi tim. Aksi ini tersedia dari halaman pelanggan dan langsung mengubah batas data yang terlihat oleh Sales Executive terkait.

**Blocked by:** 02 — Tambah, ubah, dan hapus pelanggan

**Status:** done

- [x] Sales Manager dan Admin dapat memilih Sales Owner baru dari daftar user aktif
- [x] Setelah dipindahkan, Sales Executive lama tidak lagi melihat pelanggan tersebut dan Sales Executive baru melihatnya
- [x] Sales Executive dan role lain tanpa izin pindah kepemilikan mendapat 403
- [x] Owner tidak bisa dipindahkan ke user nonaktif atau ke user tanpa role sales terkait
- [x] Feature test HTTP mencakup pindah sukses, efek terhadap scoping daftar, dan penolakan tanpa izin

## Comments

Selesai: route `PATCH /customers/{customer}/transfer` (`customers.transfer`) + `CustomerController@transfer` dengan `Gate::authorize('transfer', Customer::class)` lewat `CustomerPolicy::transfer`. Target dibatasi `Rule::in` pada owner options (user aktif ber-role `sales_executive`/`sales_manager`). Halaman daftar menampilkan tombol "Pindah" dan dialog pilih owner hanya bagi pemegang `canTransferCustomers`. 9 feature test HTTP (`CustomerTransferTest`): matriks role, perpindahan scoping daftar SE, target nonaktif/non-sales ditolak.
