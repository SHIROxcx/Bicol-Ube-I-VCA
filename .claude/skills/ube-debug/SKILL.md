---
name: ube-debug
description: Use when something in the Bicol Ube I-VCA app is broken or behaves oddly - error pages, failed or partial sheet sync, sign-in problems, empty map, unstyled or odd-looking pages, dead buttons, failing tests, or anything that works in tests but not under WAMP.
---

# Debugging the Ube I-VCA app

Follow `superpowers:systematic-debugging` (find the cause before fixing, reproduce it with a failing test). This file says where to look here.

## Evidence

| Source | Command or place |
|---|---|
| Application errors | `tail -50 storage/logs/laravel.log` |
| Apache and PHP errors | `C:\wamp64\logs\apache_error.log`, `php_error.log` |
| Sheet rows that failed | `php artisan sheet:sync` prints them; page `/admin/sync`; tables `sync_runs`, `sync_errors` |
| Who did what | page `/admin/audit` (table `activity_log`) |
| Blocked scripts or styles | browser console (Content Security Policy messages) |
| One test | `php artisan test --filter="part of the test name"` |

## Known causes

| Symptom | Cause | Check or fix |
|---|---|---|
| Page unstyled, new classes have no effect | assets not rebuilt | `npm run build` |
| `Table ... doesn't exist` | database not migrated | `php artisan migrate --seed` |
| `Specified key was too long`, foreign keys ignored | WAMP MySQL defaults to MyISAM | `engine` must stay `InnoDB` in `config/database.php` |
| Sync `failed`: "tab has no data rows but the database does" | safety guard, nothing was deleted | fix that tab's CSV or Google tab |
| Sync `partial` | row errors | read the row and column on `/admin/sync` |
| Edits in phpMyAdmin disappear | the sheet is the source of truth | edit `storage/app/sheet/*.csv` or the Google Sheet |
| No automatic sync | scheduler or worker not running | `php artisan schedule:work` and `php artisan queue:work` |
| "A sync is already running" and none is | a killed run left its 10-minute lock | wait, or delete row `bicol-ube-i-vca-cache-sheet-sync` from `cache_locks` |
| "Account is temporarily locked" | ten failed sign-ins | wait 30 minutes; a reset (`office:passcode`) unlocks but changes the passcode |
| Sign-in loops with `APP_ENV=production` | production uses secure cookies | needs HTTPS |
| Button or select does nothing on Costing, Masterlist, Constraints | Livewire runs in CSP-safe mode | keep `wire:` expressions simple; check the console |
| Inline script or CDN file ignored | Content Security Policy | put code in `resources/js`, add to `vite.config.js`, build |
| Map empty | records lack coordinates, no boundaries imported, or no internet for tiles | "Missing location" panel |
| Upload "failed to upload" under Apache | WAMP PHP limit is 2 MB | raise `upload_max_filesize` and `post_max_size` in Apache's `php.ini` |
| Works in tests, fails in the browser | tests skip CSRF and never run JavaScript or the CSP | reproduce in a browser (`ube-run`) |
| Blank strip or wrong width in one browser window | a Playwright test window kept a forced viewport | close that window |

Apache runs PHP 8.3 while the terminal may run 8.4, each with its own `php.ini`.

Do not reset passcodes or run `migrate:fresh` on `bicol_ube_ivca` while debugging without asking: both destroy things the user holds. Use the test database (see `ube-run`).
