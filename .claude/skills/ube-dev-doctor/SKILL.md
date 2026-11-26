---
name: ube-dev-doctor
description: Use when asked to start, run or restart the Bicol Ube I-VCA app, to set it up on a PC, or when it fails with startup or configuration errors such as a missing app key, unknown database, connection refused, missing Vite manifest or missing PHP extension.
---

# Check the environment, then start

Work in order. Fix only what is broken and never overwrite a valid value.

## Rules

- Copy `.env` to `.env.backup` before editing it (ask if that file exists).
- Report whether secrets are set, never their values.
- Ask before `migrate`; never `migrate:fresh`, `db:seed` or `office:passcode` without a clear yes.
- Do not stop other `php`, `node` or `mysqld` processes: other projects use them.

## Checks

| # | Check | Fix |
|---|---|---|
| 1 | MySQL listening on 3306 (not MariaDB on 3307) | ask the user to start WAMP |
| 2 | `.env` exists and `APP_KEY` is set | copy `.env.example`; `php artisan key:generate` only if empty |
| 3 | `DB_CONNECTION=mysql`, `127.0.0.1:3306`, `DB_DATABASE=bicol_ube_ivca` | correct those lines |
| 4 | databases `bicol_ube_ivca` and `bicol_ube_ivca_test` exist | create with `utf8mb4_unicode_ci` |
| 5 | PHP 8.3+ with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip` | enable in that PHP's `php.ini` |
| 6 | `vendor/` and `node_modules/` | `composer install`, `npm install` |
| 7 | `php artisan migrate:status` shows nothing pending | ask, then `php artisan migrate` |
| 8 | `public/build/manifest.json` exists | `npm run build` |
| 9 | no leftover `public/hot` while `npm run dev` is not running | delete the file |
| 10 | stale settings after an `.env` change | `php artisan config:clear` |
| 11 | CSV files in `storage/app/sheet/` (driver `csv`) | `php artisan db:seed` copies missing ones (ask) |
| 12 | driver `google`: sheet ID set, key file exists outside any web folder | see README |
| 13 | root `.htaccess` present; `.env` returns 403 under Apache | restore from git |

## Start

- Apache: <http://localhost/Bicol%20Ube%20I-VCA/public/>
- Or `php artisan serve --port=8010` (8000 belongs to other projects).
- Automatic sync also needs `php artisan schedule:work` and `php artisan queue:work`.

## Report

A short table of each check and its result, what you changed, what still needs the user, and the address.

For wrong behaviour in a running app use `ube-debug`; to check a page in a browser use `ube-run`.
