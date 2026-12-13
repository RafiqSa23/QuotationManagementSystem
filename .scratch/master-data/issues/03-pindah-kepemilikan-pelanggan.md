# 03: Pindah kepemilikan pelanggan

**What to build:** Sales Manager dan Admin dapat memindahkan Sales Owner sebuah pelanggan ke user aktif lain, misalnya saat ada rotasi tim. Aksi ini tersedia dari halaman pelanggan dan langsung mengubah batas data yang terlihat oleh Sales Executive terkait.

**Blocked by:** 02 — Tambah, ubah, dan hapus pelanggan

**Status:** ready-for-agent

- [ ] Sales Manager dan Admin dapat memilih Sales Owner baru dari daftar user aktif
- [ ] Setelah dipindahkan, Sales Executive lama tidak lagi melihat pelanggan tersebut dan Sales Executive baru melihatnya
- [ ] Sales Executive dan role lain tanpa izin pindah kepemilikan mendapat 403
- [ ] Owner tidak bisa dipindahkan ke user nonaktif atau ke user tanpa role sales terkait
- [ ] Feature test HTTP mencakup pindah sukses, efek terhadap scoping daftar, dan penolakan tanpa izin
