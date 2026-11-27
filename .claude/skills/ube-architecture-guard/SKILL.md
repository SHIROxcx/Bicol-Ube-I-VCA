---
name: ube-architecture-guard
description: Use before creating, moving or renaming any file in app/, routes/, resources/, database/ or tests/ of the Bicol Ube I-VCA app, when asked where something belongs, or when reviewing whether code follows the project's structure.
---

# Where code goes (Laravel 13 + Blade + Livewire)

Find the kind of file below, open its nearest sibling and follow that style. If no row fits, do not invent a top-level folder: name the gap, propose a place and ask.

| What | Where |
|---|---|
| Main screen (replica of the prototype) | `resources/views/dashboard.blade.php`, `resources/js/dashboard.js`, `DashboardController` |
| Read-only page from sheet data | method in `app/Http/Controllers/PageController.php` |
| Module with its own actions | `app/Http/Controllers/{Thing}Controller.php` |
| Interactive page | `app/Livewire/{Thing}.php` + `resources/views/livewire/{thing}.blade.php` |
| Calculations, queries shared by pages | `app/Services/{Thing}Service.php` |
| Sheet reading and validation | `app/Services/Sheets/`; one `Importers/{Tab}Importer.php` per tab, extending `BaseImporter` |
| Small helpers | `app/Support/` |
| Models | `app/Models/`, singular; sheet-filled ones extend `SheetModel` |
| Middleware, form requests, jobs | `app/Http/Middleware/`, `app/Http/Requests/`, `app/Jobs/` |
| Pages and posts | `routes/web.php`, inside the `auth` group, always named |
| Sign-in routes | `routes/auth.php` |
| Commands and schedules | `routes/console.php` |
| Views | `resources/views/` (`admin/`, `auth/`, `components/`, `components/layouts/`) |
| Page script | `resources/js/{page}.js`, added to `vite.config.js`; tiny shared behaviour in `app.js` |
| Shared styles | component classes in `resources/css/app.css` |
| Sheet tab template | `database/sheet-templates/{Tab}.csv` |
| Tests | `tests/Unit/` for pure services, `tests/Feature/` for the rest (Pest) |

## Hard rules

- Controllers and Livewire classes validate, authorize, call a service and return. Logic used twice or longer than a few lines goes in a service.
- Authorization is on the server (see `ube-authz-check`). Hiding a button is for display only.
- Blade `{{ }}` only; no inline `<script>`, no CDN files.
- Sync never writes to app-owned tables (KII verifications, scoring, map layers, app-saved scenarios, audit log).
- MySQL: InnoDB; avoid reserved table names (hence `source_references`); map geometry is SRID 0 with longitude first.
- No new package without the user's agreement. Never edit `vendor/`, `node_modules/` or `public/build/`.

## Known deviations (do not copy)

- The app layout queries `SyncRun` inside Blade.
- `OverviewController` assembles the province table itself.
- `MapController::index` computes clusters and flows only to list what is missing.

## Reviewing

List each file that breaks a rule, the rule, and where it should be. Move nothing unless asked.
