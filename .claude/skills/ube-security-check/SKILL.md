---
name: ube-security-check
description: Use when asked for a security check of the Bicol Ube I-VCA app, before real farmer data goes in, before a demo on a shared network or any deployment, and after changing sign-in, roles, routes, uploads, exports, the map or sheet importers.
---

# Security check for the Ube I-VCA app

The data holds farmers' personal details (RA 10173). Run every step, then report each as pass or fail with the output that shows it. Report only; ask before changing code.

## 1. Tests and dependencies

```bash
php artisan test
composer audit
npm audit
```

Expected: all tests pass, no advisories. The tests cover roles, lockout, headers, escaping, export limits and map popup fields.

## 2. Web server exposure (WAMP running)

```bash
B="http://localhost/Bicol%20Ube%20I-VCA"
for u in .env composer.json storage/logs/laravel.log database/sheet-templates/Masterlist.csv .claude/skills/x; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "$B/$u") $u"; done
curl -sI "$B/public/login" | grep -iE "^(content-security|x-frame|x-content|referrer)"
```

Expected: every file `403`. Headers present; the policy has no `unsafe-eval` and no outside host except `tile.openstreetmap.org` for images.

## 3. Code

Search `resources/views` for `{!!`, `<script` and `on...=` handlers, and `resources/js` for `innerHTML`, `outerHTML`, `insertAdjacentHTML`. Expected: no matches.

Search `app` and `routes` for `Raw(` and `DB::`. Each value from a user or the sheet must be a `?` binding. Interpolating a fixed column name (as in `OverviewController`) is fine.

## 4. Access

```bash
php artisan route:list --except-vendor -v
```

Expected without sign-in: only `login`. This list hides the framework's `/up` health check and package routes (`livewire-*`, `storage/{path}`). Every other route sits behind `auth`; every change has `can:` middleware or `$this->authorize()` in the Livewire action; hiding a button is not enough.

## 5. Personal data and secrets

- Map popups return only record ID, organization, type, municipality, province, evidence stage and link (`MapService::actors`). Never contact person, note or phone.
- Exports need `data.export` and write an `export` audit entry. CSV cells starting `= + - @` are neutralized.
- Sheet links accept only `http`/`https` (importer rules).
- `git ls-files | grep -E '(^|/)\.env$|service-account|\.key$'` returns nothing.
- The Google key file is outside `C:\wamp64\www`.

## 6. Before real data on a server

`APP_DEBUG=false`; `APP_ENV=production` with HTTPS; MySQL user with a password (not `root` with none); Apache virtual host pointing at `public/`; backups.

Known and accepted so far: the sign-in page lists user IDs, so anyone who can open it can lock an office for 30 minutes. Shared office accounts mean the audit log names an office, not a person.

## 7. Review the change itself

For uncommitted or branch changes, also run `/security-review`, and `/code-review` for correctness.
