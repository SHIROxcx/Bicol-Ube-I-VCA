---
name: ube-run
description: Use when asked to try out or screenshot a page of the Bicol Ube I-VCA app, or to confirm in a real browser that a change works.
---

# Checking the app in a browser

WAMP must be running. For startup problems use `ube-dev-doctor`.

Use the test database so the user's accounts and data stay untouched (Git Bash). **Keep the prefix on every line:** an `export` can be lost between commands, and then `migrate:fresh` would wipe the real database.

```bash
DB_DATABASE=bicol_ube_ivca_test php artisan migrate:fresh --seed --force
DB_DATABASE=bicol_ube_ivca_test php artisan sheet:sync
DB_DATABASE=bicol_ube_ivca_test php artisan tinker --execute="App\Models\User::where('username','TWG-IPLAN-05')->first()->update(['password'=>'Local-Check-2026','must_change_password'=>false]);"
DB_DATABASE=bicol_ube_ivca_test php artisan serve --no-reload --port=8011   # run in the background
```

`--no-reload` is required, or the server ignores `DB_DATABASE`. Sign in at `http://127.0.0.1:8011` as `TWG-IPLAN-05` / `Local-Check-2026`.

After changing views' classes, CSS or JavaScript, run `npm run build` first. Check the browser console for blocked scripts, and widths 390, 1024 and 1366.

## Afterwards

1. Stop the server on 8011.
2. **Close the Playwright browser.** It keeps a forced window size that the user may mistake for a layout bug.
3. Delete the `.playwright-mcp` folder if one appeared.

Never run `office:passcode` or `migrate:fresh` against `bicol_ube_ivca` for a check: passcodes cannot be read back, and both destroy things the user holds.
