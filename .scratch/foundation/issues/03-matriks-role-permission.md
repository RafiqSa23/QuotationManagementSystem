# 03: Matriks role dan permission

**What to build:** Instalasi baru memiliki enam role kanonik dengan izin sesuai matriks PRD, satu Admin dari environment, dan aturan kepemilikan data yang ditegakkan lewat Policy. Membuat batas wewenang bisa diuji sebelum UI fitur dibangun.

**Blocked by:** 02 — Skema domain, model, dan enum status

**Status:** done

**Catatan penyelesaian:**

- `RolePermissionSeeder` membuat 6 role kanonik dan permission granular memakai nama exact (mis. `customers.view.own`), lalu `syncPermissions()` per role sesuai matriks PRD. Sebelumnya nama permission meleset (mis. `customers.view_own`) sehingga tak ada yang ter-assign; diperbaiki.
- `DatabaseSeeder::createAdmin()` membaca `config('app.admin.*')` (dari `ADMIN_EMAIL`/`ADMIN_PASSWORD`), membuat admin via `firstOrCreate()`, dan memberinya role `admin`. Jika `ADMIN_PASSWORD` kosong, seeding berhenti dengan `RuntimeException` pesan jelas.
- `User` memakai trait `Spatie\Permission\Traits\HasRoles`; `assignRole()` di-override untuk menolak penugasan role kedua (`InvalidArgumentException`), menegakkan satu role per user di server.
- `CustomerPolicy` & `QuotationPolicy` memakai permission granular (`hasPermissionTo`, `hasAnyPermission`) yang bersumber dari `RolePermissionSeeder`, bukan cek role tersebar — selaras matriks PRD §2.2. Aturan kepemilikan: SE hanya miliknya, SM/Admin seluruhnya, Director/Finance baca semua, Sales Admin hanya draf miliknya; Director/Finance tidak mengubah/menghapus. Approve satu tingkat (SM/Admin) sesuai MVP.
- `Product::canViewCostPrice(User)` mengembalikan true hanya bila user punya permission `products.view_cost` (SM, Admin, Director, Finance).
- `pint --dirty` & `composer types:check` hijau; 85 Pest tests lulus (13 test otorisasi di `tests/Feature/Authorization/`).

- [x] Seeder idempoten membuat 6 role: `sales_executive`, `sales_manager`, `admin`, `director`, `finance`, `sales_admin`
- [x] Permission granular sesuai spec terdaftar dan terpetakan ke setiap role persis seperti matriks PRD
- [x] Seeder membuat Admin dari `ADMIN_EMAIL` (default `admin@qms.local`) + `ADMIN_PASSWORD`; proses berhenti dengan pesan jelas bila `ADMIN_PASSWORD` kosong
- [x] User hanya boleh memiliki satu role; penugasan ganda ditolak di server
- [x] Policy pelanggan dan penawaran: Sales Executive hanya data miliknya (`sales_owner_id`/`created_by`), Sales Manager/Admin seluruh data, Director/Finance baca seluruh data, Sales Admin mengelola draf miliknya
- [x] `cost_price` hanya dapat dibaca role manager, admin, director, finance
- [x] Test membuktikan izin tiap role menerima/menolak aksi yang tepat
