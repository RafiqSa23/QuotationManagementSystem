# 05: Manajemen user oleh Admin

**What to build:** Admin dapat mengelola akun tim sepenuhnya lewat UI: melihat daftar, membuat, mengubah, mengaktifkan/menonaktifkan, mengganti role, dan mereset password. Non-Admin ditolak baik dari menu maupun server.

**Blocked by:** 03 — Matriks role dan permission; 04 — Penegakan akun aktif

**Status:** done

**Catatan penyelesaian:**

- Route `users.*` (`index`, `store`, `update`, `status`, `password`) di `routes/web.php` berada di grup `auth, verified, admin`; alias `admin` → `EnsureUserIsAdmin` yang membalas 403 untuk non-Admin.
- `Admin\UserController` menangani daftar (nama, email, role, status), buat user (`assignRole`, tepat satu role), ubah nama/email/role (`syncRoles`), aktif/nonaktif, dan reset password. Validasi inline: email unik (abaikan diri sendiri saat update), `Password::default()` + konfirmasi, role wajib dan harus ada di tabel `roles`.
- Penonaktifan ditolak: Admin aktif terakhir → "You cannot deactivate the last active Admin."; akun sendiri (saat masih ada Admin lain) → "You cannot deactivate your own account." Urutan cek last-active dulu agar kedua pesan tercapai.
- `HandleInertiaRequests` membagikan `auth.canManageUsers`; menu "Users" di sidebar hanya muncul untuk Admin (klik server tetap 403).
- Halaman `resources/js/pages/users/index.tsx`: tabel user + dialog tambah/edit/reset password + tombol aktif/nonaktif memakai `Form` Wayfinder, error validasi ditampilkan via `InputError`.
- 11 feature test HTTP di `tests/Feature/Admin/UserManagementTest.php` menembak route sungguhan untuk semua perilaku. Total 96 test hijau; `pint --dirty`, `composer types:check`, `npm run types:check`, dan `npm run check` hijau.

- [x] Daftar user menampilkan nama, email, role, dan status aktif
- [x] Admin dapat membuat user dengan nama, email, password awal, dan tepat satu role
- [x] Admin dapat mengubah nama, email, dan role user
- [x] Admin dapat menonaktifkan dan mengaktifkan kembali user
- [x] Admin dapat mereset password user lain
- [x] Menonaktifkan akun sendiri dan menonaktifkan Admin aktif terakhir ditolak dengan pesan jelas
- [x] Non-Admin mendapat 403 pada seluruh route manajemen user; menu tidak muncul bagi mereka
- [x] Validasi email unik, password minimal, dan role wajib; pesan galat tampil di form
- [x] Feature test menembak route sungguhan untuk semua perilaku di atas
