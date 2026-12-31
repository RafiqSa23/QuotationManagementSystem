# QMS — Quotation Management System

Aplikasi penawaran harga B2B untuk satu perusahaan.

Stack: Laravel 13, Inertia 3, React 19 (TypeScript), Tailwind 4, shadcn/ui, Fortify, Wayfinder, Pest 5, PostgreSQL 18.

Dokumen acuan: `AGENTS.md`, `docs/`, `GLOSSARY.md`.

## Fitur

- **Pelanggan** — CRUD, pencarian, kepemilikan Sales Owner, transfer pelanggan.
- **Produk & Jasa** — katalog barang/jasa, harga jual, HPP (sesuai izin), PPN, status aktif.
- **Quotation** — builder item dinamis, diskon baris/global proporsional, PPN dari DPP, snapshot data, nomor `QT/YYYY/MM/NNNN`.
- **Lifecycle** — Draft, Submitted, Approved, Rejected, Sent, Accepted, Declined, Expired; revisi `-RevN`, clone, riwayat log.
- **Export PDF** — quotation `Approved`/`Sent` siap diunduh.
- **Dashboard** — ringkasan quotation dan workspace per role (antrean approval, tindak lanjut, siap export, ringkasan akun).
- **UI** — tema hijau emerald/forest, light/dark mode, layout responsive.
- **Users & Settings** — manajemen akun/role oleh Admin, profil, keamanan, profil perusahaan.

## Role

| Role              | Akses utama                                                                  |
| :---------------- | :--------------------------------------------------------------------------- |
| `sales_executive` | Pelanggan & quotation milik sendiri, submit, revisi, export, close           |
| `sales_manager`   | Semua pelanggan & quotation, approve, transfer pelanggan, kelola produk, log |
| `admin`           | Seperti manager + manajemen user & profil perusahaan                         |
| `director`        | Lihat semua data, export quotation, log                                      |
| `finance`         | Lihat semua data, export quotation, log                                      |
| `sales_admin`     | Pelanggan semua (lihat), quotation milik sendiri, submit, revisi, export     |

Satu user hanya punya satu role. Registrasi publik dimatikan; akun dibuat oleh Admin.

## Prasyarat

- PHP 8.3+, Composer
- Node.js 20+, npm
- PostgreSQL 18, database `db_qms` (dan `db_qms_test` untuk test)

## Setup

1. Salin env lalu isi kredensial:

    ```bash
    cp .env.example .env
    ```

    Env wajib:

    | Variabel                     | Keterangan                                                       |
    | :--------------------------- | :--------------------------------------------------------------- |
    | `DB_CONNECTION=pgsql`        | koneksi PostgreSQL                                               |
    | `DB_DATABASE`                | minimal `db_qms`                                                 |
    | `DB_USERNAME`, `DB_PASSWORD` | kredensial PostgreSQL                                            |
    | `ADMIN_EMAIL`                | email akun Admin awal                                            |
    | `ADMIN_PASSWORD`             | **wajib**; seeder berhenti dengan `RuntimeException` bila kosong |

2. Pasang dependency dan kunci aplikasi:

    ```bash
    composer install
    npm install
    php artisan key:generate
    ```

3. Migrasi + seed (roles/permissions, Admin dari `ADMIN_EMAIL`/`ADMIN_PASSWORD`, profil perusahaan contoh):

    ```bash
    php artisan migrate --seed
    ```

    Reset penuh bila perlu: `php artisan migrate:fresh --seed`.

4. Tautkan storage untuk logo perusahaan (diunggah ke disk `public`):

    ```bash
    php artisan storage:link
    ```

5. Jalankan:

    ```bash
    composer dev     # serve + queue + vite
    ```

    Atau frontend saja: `npm run dev`.

    **Catatan lokal:** `npm run dev` menulis `public/hot` dan menunjuk ke Vite di port 5173. Pastikan Vite sudah siap (`VITE ready`) sebelum membuka aplikasi. Jika tidak menjalankan Vite, hapus `public/hot` dan pakai hasil `npm run build` agar Laravel menyajikan aset dari `public/build`.

## Data dummy (opsional)

Seeder demo terpisah dan idempoten:

```bash
php artisan db:seed --class=DemoDataSeeder
```

Akun demo (password semua `password`):

| Email                          | Role                         |
| :----------------------------- | :--------------------------- |
| `sales.executive@example.test` | `sales_executive`            |
| `sales.manager@example.test`   | `sales_manager`              |
| `sales.admin@example.test`     | `sales_admin`                |
| `director@example.test`        | `director`                   |
| `finance@example.test`         | `finance`                    |
| `inactive.sales@example.test`  | `sales_executive` (nonaktif) |

Akun Admin memakai `ADMIN_EMAIL` / `ADMIN_PASSWORD` dari `.env`.

## Verifikasi

```bash
php artisan test --compact      # Pest pada PostgreSQL (db_qms_test)
vendor/bin/pint --dirty         # format PHP
composer types:check            # PHPStan
npm run types:check             # tsc
npm run check                   # format + lint frontend
npm run build                   # build produksi
```

Status terakhir: 345 test lulus (3882 assertions).

### Test E2E (Playwright + axe)

Butuh aplikasi berjalan di `http://quotationweb.test` (atau set `E2E_BASE_URL`), data demo sudah di-seed, dan akun Admin (`ADMIN_EMAIL` / `ADMIN_PASSWORD` di `.env`).

```bash
npm run test:e2e          # headless, desktop + mobile 390px
npm run test:e2e:ui       # mode UI
npm run test:e2e:report   # buka laporan HTML
```

Cakupan read-only: auth, matriks 6 role, permission, detail quotation, responsive 390px, dark mode, dan axe (violation serious/critical).

CI GitHub Actions (`tests.yml`) menjalankan dua job: `ci` (Pest, Pint, PHPStan, tsc, vp check, build) dan `e2e` (Playwright + axe terhadap database `db_qms_e2e` yang di-seed demo).

Bila mengubah route/controller, regenerasi helper Wayfinder:

```bash
php artisan wayfinder:generate --with-form
```

## Scheduler

Quotation `Sent` yang melewati `valid_until` diubah menjadi `Expired` oleh command:

```bash
php artisan quotations:expire
```

Lokal: `php artisan schedule:work`. Produksi: cron `* * * * * php artisan schedule:run`.

## Deploy

Kebutuhan minimum:

- PHP 8.3+ dengan ekstensi PostgreSQL, Composer
- PostgreSQL
- Node.js saat build aset: `npm ci && npm run build`
- `composer install --no-dev --optimize-autoloader`
- `php artisan migrate --force` (dan `storage:link`)
- Writable `storage/` dan `bootstrap/cache/`
- Cron scheduler `* * * * * php artisan schedule:run`
- `APP_URL` sesuai domain, `APP_ENV=production`, `APP_DEBUG=false`

Opsi hosting gratis: Oracle Cloud Always Free (VPS) untuk pemakaian jangka panjang; Render + Neon/Supabase untuk demo (catat limit spin-down, database, dan cron). Laravel Cloud berbasis bayar sesuai pemakaian, bukan gratis permanen.
