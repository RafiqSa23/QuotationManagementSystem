# 05: Manajemen user oleh Admin

**What to build:** Admin dapat mengelola akun tim sepenuhnya lewat UI: melihat daftar, membuat, mengubah, mengaktifkan/menonaktifkan, mengganti role, dan mereset password. Non-Admin ditolak baik dari menu maupun server.

**Blocked by:** 03 — Matriks role dan permission; 04 — Penegakan akun aktif

**Status:** ready-for-agent

- [ ] Daftar user menampilkan nama, email, role, dan status aktif
- [ ] Admin dapat membuat user dengan nama, email, password awal, dan tepat satu role
- [ ] Admin dapat mengubah nama, email, dan role user
- [ ] Admin dapat menonaktifkan dan mengaktifkan kembali user
- [ ] Admin dapat mereset password user lain
- [ ] Menonaktifkan akun sendiri dan menonaktifkan Admin aktif terakhir ditolak dengan pesan jelas
- [ ] Non-Admin mendapat 403 pada seluruh route manajemen user; menu tidak muncul bagi mereka
- [ ] Validasi email unik, password minimal, dan role wajib; pesan galat tampil di form
- [ ] Feature test menembak route sungguhan untuk semua perilaku di atas
