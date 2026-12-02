---
name: ube-module-change
description: Use when the client asks to add, change, rename or remove a module, page, menu item, role permission, sheet tab or sheet column in the Bicol Ube I-VCA app.
---

# Changing a module

Write or adjust the test first, then touch every row that applies. Ask before removing stored data. File placement: `ube-architecture-guard`. New routes and actions: `ube-authz-check`. Business rules: `ube-vca-rules`.

## The main screen

The main screen is a replica of the prototype: markup in `resources/views/dashboard.blade.php`, behaviour in `resources/js/dashboard.js`, data from `DashboardController` (field names as in the prototype). Change a tab there. Keep it looking like the prototype and add nothing the user did not ask for. The Overview tab (province table, baseline, lead buyer, channels) is built from the sheet tabs and masterlist in `DashboardController::overview()`; do not type figures into the view. Only constraint scores and costing scenarios are saved from this screen (`dashboard.score`, `dashboard.scenario`); every other edit on it lasts until reload, because the rest belongs to the sheet. Buttons use `data-click`; text written as HTML goes through the `html` tag. Styles come from `tailwind.dashboard.config.js`.

The sidebar links to the pages that open on their own screen (Maps, Sync Runs & Errors, Accounts & Offices, Audit Log, Change Passcode), shown by the same permissions as the classic menu; a new page of that kind needs a row in that list in `dashboard.blade.php` as well as in `$pages`. Script addresses come from `data.urls`, never typed as `/path`, so the app also works in the WAMP sub-folder. The sections below describe the earlier per-module pages, which stay reachable by address and through those links.

## Add a page

1. Route inside the `auth` group in `routes/web.php`.
2. Controller (read-only page) or Livewire class in `app/Livewire` (interactive page). Calculations go in `app/Services`.
3. View, using `<x-layouts.app>`, `<x-card>`, `<x-button>`, `<x-badge>` (colours in `components/badge.blade.php`) and the classes `vca-table`, `field`, `label`.
4. Menu entry in `$pages` in `resources/views/components/layouts/app.blade.php`: label, breadcrumb, title, permission or `null`, icon path.
5. Add its address to the "shows every module" lists in `tests/Feature/ModulesTest.php`.

## Remove a page

Remove the route, menu entry, controller or Livewire class, view and its tests. Search for `route('name')` first. Keep its table and importer unless the user says the data can go.

## Add or change a sheet column

1. `database/sheet-templates/<Tab>.csv`, the working copy in `storage/app/sheet/`, and tell the user to change the Google Sheet.
2. The tab's importer in `app/Services/Sheets/Importers`: `rules()` and `map()`. Text kept in a short column needs `max:255`. Optional numbers and dates use `$row->number()` and `$row->dates()`; required numbers go in `numberColumns()`.
3. Migration; add a model cast for any number or date, or every sync reports the row as changed.
4. View; `ActorController::EXPORT_COLUMNS` if a masterlist column should be exported.
5. Test in `tests/Feature/SheetSyncTest.php`.

## Add a sheet tab

All of the above, plus: a model extending `SheetModel`; a table with the same sheet-row, sync-time and soft-delete columns as the others; register the importer in `SheetSync::IMPORTERS` (after any tab it refers to).

## Migrations

| State | Do |
|---|---|
| Only sample data | edit the migration, then `php artisan migrate:fresh --seed` (ask first: erases passcodes and app-only data) |
| Real data entered | write a new migration, `php artisan migrate`; never `migrate:fresh` |

## Permissions

Add the name to `OfficeSeeder::ROLES` (the `admin` list creates it) and to the other roles that need it; run `php artisan db:seed --class=OfficeSeeder`; protect the route with `can:` and Livewire actions with `$this->authorize()`; add rows to the role test in `ModulesTest`.

## Rules

- Output with `{{ }}` only; no inline scripts; no CDN files; ask before adding a package.
- Log every in-app change with `App\Support\Audit::log`. To show it on the Overview, add the event to `OverviewController::PUBLIC_EVENTS`.
- Two columns side by side start at `xl:`; the sidebar leaves too little room at `lg:`.
- Tests expect counts from the template files (20 records, 11 sections, 38% average). Update them when template data changes.

## Finish

```bash
npm run build
php vendor/bin/pint
php artisan test
```

Look at the page at 390, 1024 and 1366 pixels wide, then commit with a conventional message.
