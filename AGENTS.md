# AGENTS.md — Peramalan Inventory ("Wijaya Inventory")

Laravel 12 / PHP ^8.2 app with a hand-rolled Indonesian-language admin UI for vouchers, cabang, and voucher-stock distribution. `README.md` is stock boilerplate — `composer.json`, `routes/web.php`, and migrations are the source of truth.

## Commands
- `composer setup` — installs PHP deps, copies `.env.example` → `.env` only if missing, `key:generate`, `migrate --force`, `npm install`, `npm run build`.
- `composer dev` — `artisan serve` + `queue:listen --tries=1 --timeout=0` + `npm run dev` via `npx concurrently` (needs Node).
- `composer test` — `artisan config:clear` then `artisan test`; prefer it when config may be cached. Green baseline: 13 tests.
- Pest 3 (`test()` / `expect()`), not PHPUnit classes. Focus: `php artisan test tests/Feature/ExampleTest.php` or `php artisan test --filter=<name>`. Feature tests cover the `/Admin` dashboard, cabang edit, penerimaan validation/detail, and WIB timezone.
- `vendor/bin/pint` formats PHP (default config; no `pint.json`). Assets: `npm run build` / `npm run dev`.

## Environment / database
- `.env` is gitignored. This workspace: MySQL `wijaya_inventory`, user `root`, empty password, `APP_URL=http://peramalan-inventory.test`, `APP_TIMEZONE=Asia/Jakarta` (WIB). `.env.example` defaults to SQLite; `composer setup` won't overwrite an existing `.env`.
- `.env` sets `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` to `database` → `cache`/`jobs` migrations are required at runtime, not just `users`. `config/app.php` defaults to `env('APP_TIMEZONE', 'Asia/Jakarta')` so PHP dates match the "WIB" labels in the views.
- `phpunit.xml` pins `APP_TIMEZONE=Asia/Jakarta`, array cache/session and sync queue, but no longer overrides `DB_CONNECTION` — tests use the MySQL settings from `.env`.

## Architecture / conventions
- Every route is explicit in `routes/web.php` — no resource routes, no auth middleware/scaffolding. `/` is 404; `/Admin` renders `welcome.blade.php` as "Dashboard Pusat". `/login`, `/voucher/tambah`, `/karyawan`, `/karyawan/voucher`, `/karyawan/stok`, `/owner` are view-only closures — don't add controllers for them.
- Four controllers: `VoucherController`, `CabangController` (CRUD), `DistribusiStokController` (`index`/`kirim`), `PenerimaanStokController` (`index`/`show`/`terima`). `VoucherController` has no `create()`. Flash/error copy is Indonesian.
- Stock flow: `Menunggu` → `Dikirim` (`POST /distribusi-stok/{id}/kirim`) → `Diterima` (`POST /karyawan/penerimaan/{id}/terima`, requires `jumlah_diterima`). `terima()` only accepts status `Dikirim` and `jumlah_diterima` ≤ `jumlah_dikirim` (shortfalls allowed); errors are Indonesian. `GET /karyawan/penerimaan/{id}` is the per-DO detail page: prices are looked up in `vouchers` by case-insensitive `nama_voucher` and valued at `harga_jual` (missing voucher → `—`). Karyawan list hides `Menunggu`. `DistribusiStokSeeder` (called by `DatabaseSeeder`) is idempotent per `kode_pengiriman`; `composer setup` does not seed — run `php artisan db:seed` for sample stock rows.
- Duplicate checks are app-level and case/whitespace-insensitive: voucher uniqueness = `operator` + `nama_voucher`; cabang = `nama_cabang` (trimmed, internal whitespace collapsed). Only `cabangs.nama_cabang` has a DB unique constraint.
- Views: layouts `layouts/{admin,karyawan,owner}`; controllers/closures mostly render top-level Blade files, except `DistribusiStokController` → `Admin.DistribusiStok` and `PenerimaanStokController` → `karyawan.penerimaan` / `karyawan.penerimaan-detail`. `Admin/*` is a mostly dead duplicate — only `Admin.DistribusiStok` (returned by the controller) and `Admin.sidebarAdmin` (included by the admin layout) are live; `Admin/CabangEdit.blade.php` and `resources/views/blade.php` are unused empty files. View names must match filenames exactly (Laravel does not strip hyphens) — use `Admin.DistribusiStok`, not `Admin.distribusi-stok`. Keep UI copy and comments in Indonesian.
- Frontend: Bootstrap 5 via `resources/js/app.js` + `@vite` in admin/karyawan/login layouts, Bootstrap Icons via CDN, mostly inline `<style>`. The owner layout is standalone inline CSS with no `@vite`. Tailwind is installed but not registered in `vite.config.js` and `resources/css/app.css` is empty — don't assume Tailwind is compiled.

## Gotchas
- `owner.sidebarowner` / `Admin.sidebarAdmin` resolve only because Windows is case-insensitive (files: `SidebarOwner.blade.php`, `SidebarAdmin.blade.php`); will fail on a case-sensitive deploy target.
- Fresh checkout: `.env.example` uses SQLite but `database/database.sqlite` is gitignored via `database/.gitignore`; `composer setup`'s `migrate --force` fails until you create that file or point `.env` at MySQL.
- `public/build` is gitignored; `@vite` views throw "Vite manifest not found" until `npm install && npm run build` (or `dev`). `/owner` renders without it.
- `cabangs` schema evolved: `status` was dropped but remains in `Cabang::$fillable` (don't use it); legacy `alamat` column still exists while controllers use `alamat_jalan`, `rt`, `rw`, …
- No `pdo_sqlite` in this PHP: `tests/Pest.php` uses `DatabaseTransactions` on the migrated MySQL DB from `.env` (changes roll back per test) — don't switch to `RefreshDatabase`/SQLite without enabling the driver. Call `$this->withoutVite()` in tests that render `@vite` views.
- `boost.json` enables Boost guidelines/MCP with extra skills; there is no repo-local `opencode.json`, CI workflow, or pre-commit hook.
