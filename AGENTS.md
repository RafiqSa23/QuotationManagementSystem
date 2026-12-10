# QMS — Agent Guide

Enterprise Quotation Management System: aplikasi penawaran harga B2B untuk **satu perusahaan**.
Stack: Laravel 13, Inertia 3, React 19 (TS), Tailwind 4, shadcn/ui, Fortify, Wayfinder, Pest 5, PostgreSQL 18 (`DB_QMS`).

## Dokumentasi (sumber kebenaran)

| File | Isi |
| :--- | :--- |
| `docs/prd.md` | Ruang lingkup, 6 role, matriks hak akses, aturan bisnis |
| `docs/erd.md` | ERD, kardinalitas, constraint |
| `docs/database-schema.md` | Tabel, rumus perhitungan, indeks, seed |
| `docs/uml.md` | State machine, sequence, use case |
| `GLOSSARY.md` | Istilah domain — pakai di kode, test, tiket |
| `.scratch/foundation/spec.md` | Spec irisan 1 |
| `.scratch/foundation/issues/` | Tiket; kerjakan blockers-first |

## Aturan domain

- **Single-company.** Jangan pernah menambah `company_id`, tabel `companies`, atau scoping tenant.
- Timestamp disimpan **UTC**, ditampilkan **WIB**. Tanggal dokumen = kalender WIB.
- Uang: `NUMERIC(19,4)`, hitung `BCMath`, bulat *half-up* ke 0 desimal saat simpan.
- Diskon global dialokasikan proporsional; PPN dihitung dari DPP (hanya baris `is_taxable`).
- 6 role slug: `sales_executive`, `sales_manager`, `admin`, `director`, `finance`, `sales_admin`. **Satu role per user.**
- Kepemilikan data: `customers.sales_owner_id` dan `quotations.created_by`, ditegakkan lewat Policy.
- Nomor dokumen `QT/YYYY/MM/NNNN`; revisi memakai nomor root + `-RevN`, tanpa nomor baru.
- **Registrasi publik dimatikan**; akun dibuat Admin.

## Konvensi kerja

- Satu tiket per sesi; ambil hanya tiket yang semua blocker-nya selesai. Ubah `Status:` di file tiket saat mulai/selesai.
- Test feature lewat HTTP (Pest) pada PostgreSQL, bukan SQLite. Uji perilaku yang terlihat user, bukan detail implementasi.
- Frontend memakai helper Wayfinder (`@/routes`, `@/actions`), jangan URL hardcoded.
- Bila perilaku menyimpang dari dokumen, perbarui dokumen di commit yang sama.
- Jangan menambah dependency atau membuat dokumentasi baru tanpa persetujuan.
- Bentuk matang: `vendor/bin/pint --dirty`, `composer types:check`, `php artisan test --compact` hijau.

## Perintah

```bash
composer dev            # serve + queue + vite
npm run build           # cek manifest Vite
php artisan migrate --seed
php artisan test --compact
vendor/bin/pint --dirty
composer types:check
```

Env wajib: `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `DB_DATABASE=DB_QMS` (koneksi `pgsql`).

## Agent skills

### Issue tracker

Issues live as markdown files under `.scratch/<feature>/`. See `docs/agents/issue-tracker.md`.

### Domain docs

Single-context: `GLOSSARY.md` + `docs/adr/` at repo root. See `docs/agents/domain.md`.
