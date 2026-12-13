# 06: Profil perusahaan

**What to build:** Admin dapat mengelola identitas perusahaan yang akan tercetak pada dokumen penawaran: kop surat, logo, rekening, template S&K, dan tarif PPN default. Nilai tersimpan sebagai satu baris dan disalin ke dokumen saat dokumen dibuat.

**Blocked by:** 03 — Matriks role dan permission

**Status:** done

**Catatan penyelesaian:**

- Route `company-profile.edit` (GET), `company-profile.update` (PATCH), `company-profile.destroy` (DELETE) didaftarkan di `routes/settings.php` dalam grup `auth, verified` + middleware `admin`; non-Admin mendapat 403.
- `App\Http\Controllers\Settings\CompanyProfileController` menangani edit dan reset profil perusahaan. Method `edit` menampilkan form dengan nilai saat ini (menggunakan `firstOrCreate`), method `update` memvalidasi dan memperbarui data perusahaan, method `destroy` mereset logo, rekening, dan terms.
- Validasi di `app/Concerns/CompanyProfileValidationRules.php` memastikan: nama (max 150), kode (unique, max 10), NPWP (max 30), alamat (required), telepon (required, max 30), email (unique, max 150), tarif PPN (numeric 0-100 via `TaxRate` rule).
- `app/Validation/Rules/TaxRate.php` validasi tarif PPN rentang 0-100 dengan pesan error yang jelas.
- `resources/js/pages/settings/company-profile.tsx` — halaman Inertia berisi form: nama, kode, NPWP, alamat, telepon, email, unggah/hapus logo, rekening bank, terms default, dan tarif PPN default. Logo diunggah lewat `<input type="file" name="logo">`, pratinjau memakai `logo_url` dari disk `public`, tombol Hapus memanggil `company-profile.logo.destroy`. Tarif PPN memakai `<select name="default_tax_rate">` native agar nilainya ikut terkirim. Error validasi ditampilkan melalui `InputError`. Props `profile` diberi default `{}` sehingga halaman tidak crash bila data belum ada.
- `resources/js/components/app-sidebar.tsx` — menu "Profil Perusahaan" hanya muncul di sidebar untuk pengguna yang memiliki `auth.canManageUsers` (hanya role `admin`).
- `app/Http/Requests/Settings/CompanyProfileUpdateRequest.php` dan `CompanyProfileDeleteRequest.php` — FormRequest dengan rules inline yang memakai `CompanyProfileValidationRules` trait.
- `tests/Feature/Settings/CompanyProfileTest.php` — 7 test HTTP: tampil profil, simpan sukses (tetap satu baris), tarif PPN di luar 0–100 ditolak, unggah logo + file lama terhapus saat diganti, hapus logo, validasi file logo harus gambar, non-Admin 403 untuk GET/PATCH/DELETE logo.
- Storage: logo disimpan di disk `public` (`storage/app/public/logos`); `php artisan storage:link` wajib dijalankan sekali (tercatat di `README.md`).
- Seluruh 106 Pest tests hijau; `vendor/bin/pint --dirty` bersih; `composer types:check` & `npm run types:check` 0 error; `npm run check` formatting & lint lulus.

- [x] Halaman profil perusahaan menampilkan nilai saat ini kepada Admin
- [x] Admin dapat mengubah nama, kode, NPWP, alamat, telepon, email, informasi rekening, dan template S&K
- [x] Admin dapat mengunggah logo, menggantinya, dan menghapusnya; file lama dibersihkan saat diganti
- [x] Tarif PPN default divalidasi 0–100 dengan pesan galat yang jelas
- [x] Non-Admin mendapat 403; menu tidak muncul bagi mereka
- [x] Data tetap satu baris (update, bukan insert baru)
- [x] Feature test mencakup simpan sukses, validasi tarif, unggah/hapus logo, dan penolakan non-Admin
