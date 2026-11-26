---
name: ube-run
description: Use when asked to run, start, open, screenshot or try out the Bicol Ube I-VCA app, or to confirm in a real browser that a change works.
---

# Running the Ube I-VCA app

WAMP must be running (MySQL on port 3306).

## For the user

- Apache: <http://localhost/Bicol%20Ube%20I-VCA/public/>
- Or `php artisan serve --port=8010` (port 8000 belongs to other projects on this PC).
- Sheet files: `storage/app/sheet/*.csv`, loaded with `php artisan sheet:sync`.
- Passcodes cannot be read back. `php artisan office:passcode <user id>` **replaces** one: ask first if that account has signed in.
- After changing views' classes, CSS or JavaScript: `npm run build`.

## For your own browser checks

Use the test database so the user's accounts and data stay untouched (Git Bash):

```bash
export DB_DATABASE=bicol_ube_ivca_test
php artisan migrate:fresh --seed --force
php artisan sheet:sync
php artisan tinker --execute="App\Models\User::where('username','TWG-IPLAN-05')->first()->update(['password'=>'Local-Check-2026','must_change_password'=>false]);"
php artisan serve --no-reload --port=8011   # run in the background
```

`--no-reload` is required, or the server ignores `DB_DATABASE`. Sign in at `http://127.0.0.1:8011` as `TWG-IPLAN-05` / `Local-Check-2026`.

## Afterwards

1. Stop the server on 8011.
2. **Close the Playwright browser.** It keeps a forced window size that the user may mistake for a layout bug.
3. Delete the `.playwright-mcp` folder if one appeared.
