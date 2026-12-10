# 01: Baseline proyek

**What to build:** Proyek dapat dijalankan sebagai satu aplikasi Laravel 13 + Inertia React dengan database PostgreSQL, tanpa registrasi publik, dan terhubung ke repo GitHub. Menjadi titik awal yang bersih untuk seluruh pekerjaan berikutnya.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Repo git diinisialisasi ulang pada branch `main`, remote `origin` menunjuk ke repo GitHub, seluruh isi proyek saat ini ter-commit dan ter-push sebagai baseline baru
- [x] `APP_NAME=QMS`, `APP_TIMEZONE=UTC`, koneksi database `pgsql` ke database `db_qms`; `php artisan migrate` berhasil
- [x] `spatie/laravel-permission` terpasang dan migrasinya ter-publish
- [x] Registrasi publik hilang: route, halaman, tautan navigasi, dan test registrasi dihapus/disesuaikan; `/register` mengembalikan 404
- [x] Login, logout, reset password, verifikasi email, dan halaman pengaturan tetap berfungsi (test bawaan hijau)
- [x] Timestamp disimpan UTC (`APP_TIMEZONE` default UTC); konversi tampilan ke WIB menyusul di fitur dokumen
- [x] Pint dan PHPStan lulus pada perubahan yang dibuat

**Catatan penyelesaian:**

- Database fisik: `db_qms` dan `db_qms_test` (PostgreSQL melipat nama unquoted). Test berjalan di PostgreSQL, bukan SQLite.
- `RegistrationTest` diubah menjadi penegasan 404 untuk GET/POST `/register`.
- `composer types:check` memakai `--memory-limit=1G` agar PHPStan tidak crash pada batas 128M bawaan.
- Helper konversi WIB belum dibuat; penyimpanan UTC sudah aktif (`config/app.php` membaca `APP_TIMEZONE` default UTC). Konversi tampilan menyusul bersama fitur dokumen.
