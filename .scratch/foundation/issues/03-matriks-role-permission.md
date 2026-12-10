# 03: Matriks role dan permission

**What to build:** Instalasi baru memiliki enam role kanonik dengan izin sesuai matriks PRD, satu Admin dari environment, dan aturan kepemilikan data yang ditegakkan lewat Policy. Membuat batas wewenang bisa diuji sebelum UI fitur dibangun.

**Blocked by:** 02 — Skema domain, model, dan enum status

**Status:** ready-for-agent

- [ ] Seeder idempoten membuat 6 role: `sales_executive`, `sales_manager`, `admin`, `director`, `finance`, `sales_admin`
- [ ] Permission granular sesuai spec terdaftar dan terpetakan ke setiap role persis seperti matriks PRD
- [ ] Seeder membuat Admin dari `ADMIN_EMAIL` (default `admin@qms.local`) + `ADMIN_PASSWORD`; proses berhenti dengan pesan jelas bila `ADMIN_PASSWORD` kosong
- [ ] User hanya boleh memiliki satu role; penugasan ganda ditolak di server
- [ ] Policy pelanggan dan penawaran: Sales Executive hanya data miliknya (`sales_owner_id`/`created_by`), Sales Manager/Admin seluruh data, Director/Finance baca seluruh data, Sales Admin mengelola draf miliknya
- [ ] `cost_price` hanya dapat dibaca role manager, admin, director, finance
- [ ] Test membuktikan izin tiap role menerima/menolak aksi yang tepat
