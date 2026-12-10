# 04: Penegakan akun aktif

**What to build:** Akun nonaktif tidak bisa masuk, dan user yang dinonaktifkan saat sedang login langsung kehilangan akses pada request berikutnya.

**Blocked by:** 02 — Skema domain, model, dan enum status

**Status:** ready-for-agent

- [ ] Login dengan user `is_active = false` ditolak dengan pesan yang menyebut akun dinonaktifkan (bukan salah password)
- [ ] Middleware status aktif terpasang pada seluruh route aplikasi; request dari sesi user yang baru dinonaktifkan ditolak dan sesinya diakhiri
- [ ] Halaman publik (login, reset password) tetap dapat diakses user nonaktif
- [ ] Test mencakup: login nonaktif, login aktif, dan sesi yang diputus setelah dinonaktifkan
