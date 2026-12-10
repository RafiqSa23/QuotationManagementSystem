# 01: Baseline proyek

**What to build:** Proyek dapat dijalankan sebagai satu aplikasi Laravel 13 + Inertia React dengan database PostgreSQL, tanpa registrasi publik, dan terhubung ke repo GitHub. Menjadi titik awal yang bersih untuk seluruh pekerjaan berikutnya.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Repo git diinisialisasi ulang pada branch `main`, remote `origin` menunjuk ke repo GitHub, seluruh isi proyek saat ini ter-commit dan ter-push sebagai baseline baru
- [ ] `APP_NAME=QMS`, `APP_TIMEZONE=UTC`, koneksi database `pgsql` ke database `DB_QMS`; `php artisan migrate` berhasil
- [ ] `spatie/laravel-permission` terpasang dan migrasinya ter-publish
- [ ] Registrasi publik hilang: route, halaman, tautan navigasi, dan test registrasi dihapus/disesuaikan; `/register` mengembalikan 404
- [ ] Login, logout, reset password, verifikasi email, dan halaman pengaturan tetap berfungsi (test bawaan hijau)
- [ ] Timestamp tetap disimpan UTC; helper konversi tampilan ke WIB tersedia
- [ ] Pint dan PHPStan lulus pada perubahan yang dibuat
