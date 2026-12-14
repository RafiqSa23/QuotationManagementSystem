# 01: Daftar pelanggan dengan scoping kepemilikan

**What to build:** Halaman Pelanggan menampilkan daftar klien yang boleh dilihat pengguna, dengan pencarian nama perusahaan. Sales Executive hanya melihat pelanggan dengan Sales Owner dirinya; Sales Manager, Admin, Director, Finance, dan Sales Admin melihat seluruh pelanggan. Menu sidebar Pelanggan muncul hanya bagi pengguna yang punya izin lihat, dan akses langsung tanpa izin ditolak.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Route daftar pelanggan hanya bisa diakses pengguna dengan izin lihat pelanggan; tanpa izin mendapat 403
- [x] Sales Executive hanya menerima pelanggan dengan `sales_owner_id` miliknya
- [x] Sales Manager, Admin, Director, Finance, dan Sales Admin menerima seluruh pelanggan
- [x] Daftar menampilkan nama perusahaan, PIC, telepon, termin pembayaran, dan nama Sales Owner
- [x] Pencarian berdasarkan nama perusahaan menyaring hasil tanpa mengubah batas kepemilikan
- [x] Menu Pelanggan di sidebar hanya muncul bagi pengguna yang berhak
- [x] Feature test HTTP mencakup scoping Sales Executive vs Sales Manager dan penolakan role tanpa izin

## Comments

Selesai: `CustomerController@index` + route `customers.index`, scoping via permission (`customers.view.own` vs `customers.view.all`), pencarian `ilike` nama perusahaan. Sidebar memakai shared prop `auth.canViewCustomers`. Halaman `resources/js/pages/customers/index.tsx` (tabel + form cari). 8 test HTTP (`tests/Feature/Customers/CustomerIndexTest.php`): scoping SE, 5 role view-all, pencarian tidak melebarkan scope, 403 tanpa izin.
