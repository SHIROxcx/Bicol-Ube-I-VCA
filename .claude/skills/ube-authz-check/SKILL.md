---
name: ube-authz-check
description: Use when adding or changing a route, controller method, Livewire action or public property, map endpoint or export in the Bicol Ube I-VCA app, and when asked whether a page or action is protected.
---

# Authorization checklist

Farmers' personal data (RA 10173) is involved, so a missing check is a data leak. Check every item for each route or action changed, and report pass, fail or not applicable.

## Who may do what

Roles `admin` (I-PLAN), `editor` (HVCDP, AMAD, PMED, Research, AMIA), `viewer` (P/MLGU). All signed-in offices view every module. Actions use permissions from `database/seeders/OfficeSeeder.php`:

`sync.run`, `sync.errors`, `kii.verify`, `scenarios.save`, `constraints.score`, `data.export`, `maps.upload`, `users.manage`, `audit.view`

AMIA's account holds `maps.upload` directly. The client has not confirmed this matrix; ask before changing it.

## Checklist

1. **Route** is inside the `auth` group. Only sign-in is public.
2. **Action** has `->middleware('can:...')`. A permission is checked, not a role name or office code.
3. **Livewire action** calls `$this->authorize(...)` itself: route middleware does not guard one method.
4. **Livewire public properties and arguments** come from the browser. Re-read the record by ID and check ownership; do not trust the value (example: `Constraints::score` lets only the session's office or an admin write).
5. **Self-protection:** an admin cannot deactivate, re-role or reset their own account.
6. **Validate** input with explicit rules; save named fields, never `$request->all()`. Role, active and lock fields are set only by `users.manage`.
7. **Data sent out:** JSON and popups carry only what is shown. No contact person, note or phone on the map. Exports need `data.export` and are audited.
8. **Throttle** anything guessable or expensive (sign-in has one, `/sync` has `throttle:6,1`).
9. **Audit** each change with `App\Support\Audit::log`.

## Prove it

Add rows to "allows each action only to the right roles" in `tests/Feature/ModulesTest.php`, plus a guest case in `AuthTest`. For Livewire:

```php
Livewire::actingAs(account('plgu'))->test(Costing::class)->set('name', 'x')->call('save')->assertForbidden();
```

Then `php artisan test` and `php artisan route:list --except-vendor -v`.

## Report

Each failure: file and line, what someone could do, the fix. List problems in unrelated routes separately and ask before changing them.
