# QMS — Quotation Management System

Aplikasi penawaran harga B2B untuk satu perusahaan.
Stack: Laravel 13, Inertia 3, React 19 (TypeScript), Tailwind 4, shadcn/ui, Fortify, Wayfinder, Pest 5, PostgreSQL 18.

Dokumen acuan: `AGENTS.md`, `docs/`, `GLOSSARY.md`.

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
    composer dev     # php artisan dev: serve + queue + vite
    ```

    Atau frontend saja: `npm run dev`.

    Registrasi publik dimatikan. Login memakai akun Admin hasil seeder.

## Verifikasi

```bash
php artisan test --compact      # Pest pada PostgreSQL (db_qms_test)
vendor/bin/pint --dirty         # format
composer types:check            # PHPStan
npm run types:check             # tsc
npm run check                   # format + lint frontend
```

Bila mengubah route/controller, regenerasi helper Wayfinder:

```bash
php artisan wayfinder:generate --with-form
```

Build produksi: `npm run build`.
