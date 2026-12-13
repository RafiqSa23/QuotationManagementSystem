# 01: Daftar pelanggan dengan scoping kepemilikan

**What to build:** Halaman Pelanggan menampilkan daftar klien yang boleh dilihat pengguna, dengan pencarian nama perusahaan. Sales Executive hanya melihat pelanggan dengan Sales Owner dirinya; Sales Manager, Admin, Director, Finance, dan Sales Admin melihat seluruh pelanggan. Menu sidebar Pelanggan muncul hanya bagi pengguna yang punya izin lihat, dan akses langsung tanpa izin ditolak.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Route daftar pelanggan hanya bisa diakses pengguna dengan izin lihat pelanggan; tanpa izin mendapat 403
- [ ] Sales Executive hanya menerima pelanggan dengan `sales_owner_id` miliknya
- [ ] Sales Manager, Admin, Director, Finance, dan Sales Admin menerima seluruh pelanggan
- [ ] Daftar menampilkan nama perusahaan, PIC, telepon, termin pembayaran, dan nama Sales Owner
- [ ] Pencarian berdasarkan nama perusahaan menyaring hasil tanpa mengubah batas kepemilikan
- [ ] Menu Pelanggan di sidebar hanya muncul bagi pengguna yang berhak
- [ ] Feature test HTTP mencakup scoping Sales Executive vs Sales Manager dan penolakan role tanpa izin
