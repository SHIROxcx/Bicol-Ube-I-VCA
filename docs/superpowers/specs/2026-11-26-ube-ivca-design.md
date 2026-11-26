# Bicol Ube I-VCA web app: design

Date: 26 November 2026.

## Decisions after review (these override anything below)

1. Laravel 13, Livewire 4, `pest-plugin-laravel`: approved.
2. **WAMP and MySQL**, including production for now. No Docker, Sail or PostGIS. Spatial queries use MySQL functions on planar geometry (x = longitude).
3. **One shared account per office**, signing in as in the prototype (office list, user ID, passcode).
4. Roles not decided; section 8 is implemented as proposed and is one list in `database/seeders/OfficeSeeder.php`.
5. No deployment yet. Goal: a working app to adjust, add or remove modules as the client asks.
6. Not answered, so the proposals were used: sheet columns as in section 6; no phone numbers; vision and target year seeded as 2028.
7. The 78 records will follow.

Built: sections 6–10, except the webhook, CI and deployment steps. Run steps are in `README.md`.

## 1. Intent

A private, production web app for the DA-RFO 5 TWG (about 7 offices). A private Google Sheet is the source of truth. The app syncs it into PostgreSQL/PostGIS, validates it, computes results and shows them, including maps. Usable for KII fieldwork by January 2027; VCA draft March, validation April, release May 2027.

**Non-goals (v1):** public access, self-registration, public API, writing to the sheet, AI, payments, mobile app.

**Flow:** Google Sheet → `SyncSheetJob` (5-minute schedule, "Sync now", webhook) → one `SheetImporter` per tab → PostGIS → services (Costing, Ranking, Map) → Livewire pages.

## 2. Approaches (your decision)

### 2.1 Framework versions

Checked on this PC with `composer require --dry-run` (nothing installed):

- Laravel 11 security fixes ended 12 March 2026. Composer 2.11.2 refuses to install it: every 11.x release is blocked by security advisories.
- Livewire 3.8.12 has no CSP-safe build, so a Content Security Policy would need `'unsafe-eval'`. Livewire 4.4.10 has one (`csp_safe`).

| Option | Trade-off |
|---|---|
| **A. Laravel 13 + Livewire 4 (recommended)** | Supported to March 2028, strict CSP possible. Differs from your fixed stack. |
| B. Laravel 12 + Livewire 3 | Security fixes end February 2027, before the May release. CSP stays weaker. |
| C. Laravel 11, advisories ignored | Matches the brief. Ships known holes with farmers' personal data; `composer audit` in CI fails. |

Option A resolves cleanly on PHP 8.3: laravel/framework 13.44.1, livewire 4.4.10, breeze 2.4.2 (Tailwind 3, same as the prototype), spatie/laravel-permission 8.5.0, spatie/laravel-activitylog 4.12.3 (5.x needs PHP 8.4), google/apiclient 2.20.1, pest 4.7.8, sail 1.71.0.

**One extra package to approve:** `pestphp/pest-plugin-laravel` 4.1.0 (Pest's Laravel test helpers). Leaflet and Chart.js come from npm as listed. Inter font files are copied into the repo (no package, no CDN).

### 2.2 Local development

Docker and WSL are not installed here. The PC has 24 GB RAM, virtualization on, and your account is in the Administrators group.

| Option | Trade-off |
|---|---|
| **A. WSL2 + Docker Engine, then Sail (recommended)** | Matches the brief and the server. Free. One-time admin install and reboot; code should live inside WSL for speed. |
| B. WAMP PHP 8.3.28 + PostgreSQL 16/PostGIS Windows installer | No Docker; `pdo_pgsql` is present. Drops Sail; dev differs from the Linux server. |
| C. Docker Desktop | Docker requires a paid subscription for government entities. |

## 3. Phases

| Phase | Delivers |
|---|---|
| 0 Setup | Environment, Breeze (registration and email reset removed), Tailwind via Vite, Pest, app shell from the prototype, offices, roles, admin seeder, forced password change |
| 1 Sync | Service-account client, importer interface, Masterlist and Sections importers, sync runs and errors, scheduler, "Sync now", admin sync page, CSV template per tab |
| 2 Core | Overview, Sections, Masterlist, Profiles, References, plus the importers those pages need |
| 3 Analysis | Costing and RFP, Constraints and Ranking, Vision and Goals, Product Forms |
| 4 Calendar | TWG and crop calendars, Google Calendar links |
| 5 Maps | Boundaries, actors, clusters, flows, hazard upload, spatial queries |
| 6 Hardening | Webhook and Apps Script, full audit review, CI, deployment README |

**Proposed change:** January is about five weeks away and the data is personal. Build login throttling and lockout, security headers, export restriction and audit logging together with the features they protect (Phases 0–2), and deploy to the server right after Phase 2. Phases 3–5 follow in January and February.

## 4. Where this differs from the prototype (the brief wins)

1. Every in-app add, edit and delete of sheet data goes away: section update, quick-add record, product node editor, vision and goal editing, add constraint, add reference, calendar forms. An "Edit in Google Sheet" link replaces them.
2. Inline constraint scores become app-side scoring sessions.
3. "Export JSON Snapshot" is dropped. It is not in the brief and exports all personal data.
4. The two Gemini Canvas URL boxes become the real Maps page. The Google Calendar URL box is dropped.
5. The hardcoded "PSA 2025 Baseline" and "Lead Buyer" cards give way to computed KPI cards.
6. "2030" becomes a configurable target year.
7. `Projected (2027)` becomes `Projected`.
8. "Mark KII verified" adds a separate badge (who, when). It no longer overwrites the evidence stage; the prototype would downgrade `Sample Tested` to `Field Verified`.
9. Calendar links use real dates (the prototype hardcodes 15 February 2027 for every harvest).

## 5. Gaps in the data

- The prototype holds 20 of the 78 masterlist records (7 buyers, 9 producers, 4 earlier leads). Computed counts will show 20 until the rest are in the sheet.
- No record has coordinates, so all start in "Missing location". I will not invent coordinates.
- There is no flow data. The flows layer stays empty until offices enter it.
- The Overview needs RSBSA/PSA figures and MC1–MC4 status, and no listed tab holds them (new tabs below).
- "Priority actors" are a hardcoded ID list in the prototype (new `priority` column below).
- Three product forms have several parents (e.g. Bakery comes from puree, frozen, powder or halaya).

## 6. Google Sheet columns

Tab names and headers exactly as below; header in row 1; column order free; extra columns ignored; blank rows skipped. `*` required. `+` new compared with your list.

| Tab | Columns |
|---|---|
| Sections | section_id*, number*, title*, lead_office, status*, percent*, google_doc_url, note |
| Masterlist | record_id*, type*, organization*, contact_person, province*, municipality, barangay, latitude, longitude, variety, volume_text, area_ha, est_volume_mt, evidence_stage*, note, source, +priority |
| Constraints | code*, segment*, constraint*, opportunity, market*, income*, resilience*, feasibility*, tier*, lead_office |
| Goals | goal_id*, pillar*, indicator*, baseline, target, unit, lead_office, target_year |
| Vision | key*, value* (rows: vision_statement, +baseline_year, +target_year) |
| ProductForms | form_id*, tier*, icon, title*, parent_form_id, connector_label, description |
| References | ref_id*, category*, title*, url, description |
| TWGCalendar | event_id*, start_date*, end_date, title*, lead_office, status, +details |
| CropCalendar | entry_id*, cluster*, record_id, variety, planting_window, harvest_start, harvest_end, est_volume, status |
| CostScenarios | scenario_id*, name*, setts*, stakes*, inputs*, labor*, postharvest*, gross_yield_kg*, loss_pct*, farmgate_price*, cons_added*, cons_price*, proc_added*, proc_price* |
| Flows | flow_id*, channel*, origin_record_id, origin_place, destination_record_id, destination_place, volume_mt_per_month, note, +origin_lat, +origin_lng, +destination_lat, +destination_lng |
| +Channels | channel*, name*, route_description, status, note |
| +ProvinceBaseline | province*, rsbsa_ha, rsbsa_farmers, rsbsa_as_of, psa_area_ha, psa_volume_mt, psa_year, field_status |

### Value rules

- `record_id`: `B###`, `P###` or `E###`, matching type Buyer, Producer, Earlier Lead.
- `province`: Albay, Camarines Norte, Camarines Sur, Catanduanes, Masbate, Sorsogon, Outside Bicol (the town and province go in `municipality`).
- `evidence_stage`: Reported Lead, Discussion Held, Field Verified, Sample Tested, Projected.
- Sections `status`: Pending Fieldwork, In Progress, Draft Ready, Validated. `percent`: 0–100.
- Constraint scores: whole numbers 1–5. Constraint `tier`: Immediate, Enabling, Conditional.
- Product `tier`: fresh, semi, processed. `parent_form_id`: blank (root), one ID, or comma-separated IDs.
- `channel`: MC1–MC4. `priority`: yes or blank. `loss_pct`: 0–80.
- Coordinates: both or neither. Region V box lat 11.5–14.8, lng 122.2–124.6; Outside Bicol uses a Luzon box, lat 12.0–21.2, lng 119.5–124.6.
- Flow ends need a record ID or a place. Position: record coordinates, else the lat/lng columns, else a Region V boundary name match, else "Missing location".
- URLs: `http` or `https` only.
- Dates: a date cell, or `Mar 2027`, `Mar–May 2027`, `Dec 2026–Feb 2027`, `Jan 12–16, 2027`. Text is parsed to start and end dates and kept as typed. Anything else is an error.
- Numbers: `1,200` and `15 MT` are read when there is exactly one number and the unit fits the column. Ranges (`4–8 MT`), `sq. m` in a hectare column, or two numbers leave the number blank, keep the text and log a **warning**, so no wrong figure is guessed.

### Sync rules

- A row with an error is not applied; its last good version stays. A warning row is applied.
- Duplicate ID in a tab: every copy is an error; the stored version stays.
- A tab that cannot be read, lacks a required header, or comes back empty while the database has rows is skipped with no deletions, and the run is marked failed.
- Removed rows are soft-deleted and restored if they return. App-saved cost scenarios are never touched.
- One sync at a time. Sync runs and errors older than 30 days are pruned.

## 7. Database migrations

Synced tables (`S`) also get `source_row`, `synced_at`, `deleted_at`, and a unique sheet ID.

| Table | Main columns |
|---|---|
| offices | code, name |
| users | office_id, name, email, password, must_change_password, is_active, failed_logins, locked_until, last_login_at |
| roles, permissions (spatie) | package defaults |
| activity_log (spatie) | package defaults; IP address in properties |
| sections (S) | section_id, number, title, lead_office, status, percent, google_doc_url, note |
| actors (S) | record_id, type, organization, contact_person, province, municipality, barangay, location geography(Point,4326), variety, volume_text, area_ha, area_ha_raw, est_volume_mt, est_volume_mt_raw, evidence_stage, note, source, is_priority |
| +kii_verifications | actor_id, user_id, office_id, remarks, verified_at, revoked_at, revoked_by |
| constraints (S) | code, segment, statement, opportunity, market, income, resilience, feasibility, tier, lead_office |
| +scoring_sessions | name, office_id, created_by, closed_at |
| +constraint_scores | scoring_session_id, constraint_id, four scores; unique per session and constraint |
| goals (S) | goal_id, pillar, indicator, baseline, baseline_value, target, target_value, unit, lead_office, target_year |
| settings (S) | key, value |
| product_forms (S) | form_id, tier, icon, title, parent_form_ids jsonb, connector_label, description |
| source_references (S) | ref_id, category, title, url, description (`references` is a reserved SQL word) |
| twg_events (S) | event_id, start_date, end_date, date_raw, title, lead_office, status, details |
| crop_windows (S) | entry_id, cluster, actor_id, variety, planting_start/end/raw, harvest_start/end/raw, est_volume_mt, est_volume_raw, status |
| cost_scenarios (S) | scenario_id (null for app-saved), origin (sheet/app), name, 12 inputs, stress, office_id, created_by |
| +channels (S) | channel, name, route_description, status, note |
| +province_baselines (S) | province and the figures listed above |
| flows (S) | flow_id, channel, origin_record_id, origin_place, origin_point, destination_record_id, destination_place, destination_point, volume_mt_per_month, volume_raw, note |
| map_layers | name, hazard_type, source, license_note, uploaded_by, timestamps, deleted_at |
| +map_layer_features | map_layer_id, properties jsonb, geom geometry(4326), spatial index |
| admin_boundaries | psgc_code, level, name, province_name, geom geometry(MultiPolygon,4326), spatial index |
| sync_runs | trigger, triggered_by, status, started_at, finished_at, rows_read, rows_upserted, rows_failed, rows_deleted, message |
| sync_errors | sync_run_id, tab, row_number, column_name, value, message, severity |

Plus Laravel's sessions, cache, jobs and failed_jobs.

## 8. Roles (proposed; `?` differs from or fills a gap in the brief)

| Ability | admin | editor | viewer |
|---|---|---|---|
| View modules | yes | yes | yes |
| Sync now | yes | yes | no |
| View sync errors | yes | yes ? | no |
| Mark KII verified | yes ? | yes ? | yes |
| Save cost scenarios, score constraints | yes ? | yes | no |
| CSV export (logged) | yes | yes | no |
| Upload map layers | yes | AMIA users only | no |
| Manage users, view audit log | yes | no | no |

I-PLAN is admin; HVCDP, AMAD, PMED, Research and AMIA are editors; P/MLGU is viewer. Enforced by policies and middleware.

## 9. Security

- Service-account key outside any web root (**not** under `C:\wamp64\www`); secrets only in `.env`.
- Login: 5 attempts per minute; account locked 30 minutes after 10 straight failures; admin can unlock.
- Seeded accounts get random one-time passwords. Do not reuse the prototype's passcodes.
- Map popups show organization, type, municipality and stage only: no contact person or free-text note. Popup text is set as text, never as HTML.
- CSV export neutralizes cells starting with `= + - @`.
- CSP: self, plus `https://tile.openstreetmap.org` for images; inline style attributes allowed for progress bars. `Referrer-Policy: strict-origin-when-cross-origin` (OSM tiles need a referrer).

## 10. Checks the builder must reproduce

**Costing, prototype defaults:** saleable 8,000 kg; break-even ₱27.50; net ₱300,000; return 136.4%. Unit profit 37.50 / 18.00 / 42.00 (total 97.50); profit share 38.5 / 18.5 / 43.1%; margin 35.1 / 16.2 / 48.6%.
**Stress on:** 6,400 kg; ₱34.38; ₱112,800; 51.3%.
Port the fallbacks exactly (blank yield becomes 1, saleable at least 1, JavaScript half-up rounding). Known prototype limit, kept unless you say otherwise: when an actor loses money, the profit-share bar and the "100%" total mislead.

**Ranking ties (1, 1, 1, 4 style):** C1, C3, C5 rank 1 (18); C2, C12 rank 4 (17); C4, C6, C10 rank 6 (16); C7 rank 9; C8, C11 rank 10; C9 rank 12.

## 11. Assumptions

- Login by email. No mail server: an admin resets passwords.
- All viewers see all provinces.
- Overview "recent activity" shows syncs, KII verifications and saved scenarios, not logins.
- Scheduled syncs are recorded in sync_runs; the audit log gets manual and webhook syncs and any run that changes data.
- New git repository here; private remote with GitHub Actions for CI. Seed CSVs contain real contact names, so the remote must stay private. The prototype file is not committed.
- Server: Ubuntu 24.04 LTS (ships PHP 8.3 and PostgreSQL 16), with a domain for HTTPS.
- You create the Google Cloud service account and share the sheet with it as Viewer (steps provided in Phase 1).
- Phase 5 needs a PSGC boundary file (source and license to be checked then) and at least one hazard GeoJSON from AMIA.

## 12. Open questions

**Before Phase 0**
1. Versions: option 2.1 A, and the one extra package?
2. Local dev: option 2.2 A?
3. Accounts: one per person (recommended, so the audit log names who did it) or one shared per office?
4. Roles table above: OK?
5. Deploy after Phase 2 with security moved forward: OK? Who provides the server and domain?

**Before Phase 1**
6. Sheet columns OK? Is there already a sheet the offices edit? If so, share its header rows.
7. Do offices keep phone numbers in the sheet? Recommended: do not import them in v1.
8. Can you supply all 78 records?

**Before Phase 3**
9. Target year for the 3-year goal (2028 or 2029?), and new wording for the vision that says "By 2030".
10. Scoring: sheet scores stay official; each session is a separate ranking view with no averaging across offices. OK for the April validation?
