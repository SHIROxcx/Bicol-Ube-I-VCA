# Bicol Ube I-VCA

Private web app for the DA-RFO 5 Technical Working Group. It reads the TWG's sheet, validates it, stores it in MySQL, computes costing and rankings, and shows everything, including maps.

Stack: Laravel 13, PHP 8.3+, MySQL 8, Livewire 4, Tailwind 3, Leaflet, Chart.js, Pest.

## Run it on this PC (WAMP)

Start WAMP first (Apache and MySQL green). In a terminal in this folder:

```bash
composer install
npm install
npm run build
copy .env.example .env        # only if .env does not exist yet
php artisan key:generate      # only for a new .env
```

Create the two databases once (phpMyAdmin or the MySQL console):

```sql
CREATE DATABASE bicol_ube_ivca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE bicol_ube_ivca_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then:

```bash
php artisan migrate --seed                  # tables, offices, one account per office
php artisan sheet:sync                      # load the sheet
php artisan office:passcode TWG-IPLAN-05    # one-time passcode for the admin
php artisan serve --port=8010
```

Open <http://127.0.0.1:8010>, choose I-PLAN, sign in and set a new passcode. Reset the other offices from **Accounts & Offices**, or with `php artisan office:passcode <user id>`.

Through Apache instead: <http://localhost/Bicol%20Ube%20I-VCA/public/>. The root `.htaccess` blocks everything outside `public/`. Keep it.

For automatic sync every 5 minutes, leave these running in two more terminals:

```bash
php artisan schedule:work
php artisan queue:work
```

## The screen you see

The main screen is a replica of the TWG prototype: `resources/views/dashboard.blade.php` and `resources/js/dashboard.js`, filled with database records by `DashboardController`.

- **Adding or editing on screen is not saved.** A reload brings the database records back. Saving is still to be built.
- Some overview text (PSA baseline, lead buyer, province table, MC1–MC4) is fixed, as in the prototype.
- The earlier per-module pages still open by address (`/overview`, `/masterlist`, `/map`, `/admin/users`, `/admin/sync`), but the main screen does not link to them.

## Accounts and roles

| Office | User ID | Role |
|---|---|---|
| I-PLAN | TWG-IPLAN-05 | admin |
| HVCDP | TWG-HVCDP-05 | editor |
| AMAD | TWG-AMAD-05 | editor |
| PMED | TWG-PMED-05 | editor |
| FOD Research | TWG-RES-05 | editor |
| AMIA | TWG-AMIA-05 | editor, plus map upload |
| P/MLGU | TWG-LGU-05 | viewer |

The permission list is `ROLES` in `database/seeders/OfficeSeeder.php`. After editing it, run `php artisan db:seed --class=OfficeSeeder`.

| Ability | admin | editor | viewer |
|---|---|---|---|
| View all modules | yes | yes | yes |
| Mark KII verified | yes | yes | yes |
| Sync now, see sync errors, export CSV | yes | yes | no |
| Save cost scenarios, score constraints | yes | yes | no |
| Upload map layers | yes | AMIA only | no |
| Accounts, offices, audit log, remove a KII verification | yes | no | no |

Five sign-in attempts a minute; ten straight failures lock an account for 30 minutes.

## The sheet

**Local files (default, `SHEET_DRIVER=csv`).** The app reads `storage/app/sheet/*.csv`, one file per tab. Edit a file, save it as CSV UTF-8, then press **Sync now**. The originals are in `database/sheet-templates/`.

**Google Sheet.**

1. In Google Cloud, create a project, enable the **Google Sheets API**, and create a **service account** with a JSON key.
2. Save the key **outside any web folder**, for example `C:\secrets\ube-sheets.json`. Never under `C:\wamp64\www`.
3. Create a Google Sheet with one tab per file in `database/sheet-templates/` (same tab names; import each CSV).
4. Share the sheet as **Viewer** with the service account's email address.
5. In `.env`:

   ```ini
   SHEET_DRIVER=google
   GOOGLE_SHEET_ID=the-long-id-from-the-sheet-address
   GOOGLE_CREDENTIALS_PATH=C:/secrets/ube-sheets.json
   GOOGLE_SHEET_URL=https://docs.google.com/spreadsheets/d/.../edit
   ```

6. Run `php artisan sheet:sync`.

The Google connection has not yet been tested against a real sheet.

### Rules the sync follows

- Header row first. Column order is free, extra columns are ignored.
- A row with an **error** is not imported; the last good version stays. A **warning** row is imported with that field blank.
- Duplicate IDs are errors. Removed rows are hidden (soft delete) and come back if they return.
- A tab that is unreadable, missing a required column, or empty while the database has rows is skipped; nothing is deleted. To really empty a tab, keep one row until another replaces it.
- Dates: `2027-03-15`, `Mar 2027`, `Mar–May 2027`, `Dec 2026–Feb 2027`, `Jan 12–16, 2027`.
- Numbers: `1,200` or `15 MT` are read. Ranges (`4–8 MT`) are kept as text and flagged.
- Coordinates need both latitude and longitude. `province` must be one of the six or `Outside Bicol`.

## Maps

- Actors appear once the masterlist has `latitude` and `longitude`. Others are listed under **Missing location**.
- Boundaries (GeoJSON, WGS84, with PSGC codes) are loaded once with the command below. Region V files (6 provinces, 114 towns and cities, source and license in `database/map-data/NOTICE.md`) are included:

  ```bash
  php artisan map:import-boundaries database/map-data/region5-provinces.geojson province --code=adm2_psgc --name=adm2_en
  php artisan map:import-boundaries database/map-data/region5-municipalities.geojson municipality --code=adm3_psgc --name=adm3_en --province=province_name
  ```

  To use another file, check its property names first; they differ between sources.
- Hazard layers are polygon GeoJSON uploaded on the Maps page. WAMP limits uploads to 2 MB by default: raise `upload_max_filesize` and `post_max_size` in the PHP settings (the app accepts up to 10 MB).
- Map tiles come from OpenStreetMap, so the map needs internet access.

## Tests

```bash
php artisan test
composer audit
```

Tests use the `bicol_ube_ivca_test` database and **wipe it**.

## Not built yet

Webhook and Apps Script trigger, CI pipeline, and server deployment steps.

## Before this holds real data on a server

- Set `APP_ENV=production` and `APP_DEBUG=false`. Production forces **HTTPS**, so sign-in fails without a certificate.
- Give MySQL a password and a dedicated user for this app. WAMP's default `root` has none.
- Point an Apache virtual host at `public/`.
- WampServer is built for development; a Linux server is the safer home for personal data (RA 10173).
- Schedule `php artisan schedule:run` every minute (Task Scheduler) and keep `php artisan queue:work` running.
- Back up the database. KII verifications, scoring sessions, saved scenarios, hazard layers and the audit log exist only there.
