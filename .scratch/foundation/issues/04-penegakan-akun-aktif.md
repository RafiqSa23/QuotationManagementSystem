# 04: Penegakan akun aktif

**What to build:** Akun nonaktif tidak bisa masuk, dan user yang dinonaktifkan saat sedang login langsung kehilangan akses pada request berikutnya.

**Blocked by:** 02 — Skema domain, model, dan enum status

**Status:** done

**Catatan penyelesaian:**

- Middleware `App\Http\Middleware\EnsureUserIsActive` ditambahkan ke grup `web` di `bootstrap/app.php`; guest diloloskan lebih dulu (`! $request->user()`), jadi halaman publik (login, reset password) tetap dapat diakses user nonaktif.
- User yang dinonaktifkan di tengah sesi: middleware memanggil `Auth::logout()`, `session()->invalidate()`, dan `regenerateToken()`, lalu redirect ke `login` dengan error.
- Penolakan login user `is_active = false` memakai `Fortify::$authenticateUsingCallback`: kredensial dicek `Hash::check`, bila valid tapi nonaktif dilempar `ValidationException` dengan pesan "Akun Anda dinonaktifkan. Silakan hubungi administrator." (bukan salah password).
- `UserFactory` diberi default `is_active => true` agar user hasil factory dianggap aktif oleh middleware.
- Test baru `tests/Feature/Auth/InactiveAccountTest.php`: login nonaktif ditolak + pesan, login aktif sukses, sesi user yang dinonaktifkan diputus pada request berikutnya.
- Semua 71 Pest tests lulus.

- [x] Login dengan user `is_active = false` ditolak dengan pesan yang menyebut akun dinonaktifkan (bukan salah password)
- [x] Middleware status aktif terpasang pada seluruh route aplikasi; request dari sesi user yang baru dinonaktifkan ditolak dan sesinya diakhiri
- [x] Halaman publik (login, reset password) tetap dapat diakses user nonaktif
- [x] Test mencakup: login nonaktif, login aktif, dan sesi yang diputus setelah dinonaktifkan
