---
name: ube-vca-rules
description: Use before writing or changing costing, ranking, evidence-stage, KII verification, sheet validation or personal-data logic in the Bicol Ube I-VCA app, and when asked what a business rule is or whether the client has decided it.
---

# I-VCA rules

Full record: `docs/superpowers/specs/2026-11-26-ube-ivca-design.md` (decisions at the top override the rest). If a rule here and the code disagree, say so; do not pick one silently.

## Built and tested

**Costing** (`CostingService`, a port of the prototype's `calculateCosting()`):
defaults give 8,000 kg saleable, ₱27.50/kg break-even, ₱300,000 net, 136.4% return; profit share 38.5 / 18.5 / 43.1%. The −20% stress applies to yield and farmgate price (6,400 kg, ₱34.38, ₱112,800, 51.3%). Blank yield counts as 1, saleable is at least 1, rounding is JavaScript's. Loss is 0–80%.

**Ranking** (`RankingService`): total of market, income, resilience and feasibility (each 1–5); tied totals share a rank (1, 1, 1, 4). Sheet scores are official. Scoring sessions live in the app and never change the sheet. Scores entered on the main screen go to a session named "Main screen" that belongs to the office; the main screen shows that office's scores over the sheet's, and other offices still see the sheet's.

**Evidence:** Reported Lead, Discussion Held, Field Verified, Sample Tested, Projected. "KII verified" is a separate badge and never changes the stage.

**Records:** `B###` Buyer, `P###` Producer, `E###` Earlier Lead. Provinces: Albay, Camarines Norte, Camarines Sur, Catanduanes, Masbate, Sorsogon, Outside Bicol.

**Sheet values:** never guess. An unreadable optional number or date is left blank with a warning and the typed text kept. An error row keeps its last good version; removed rows are soft-deleted.

**Privacy (RA 10173):** phone numbers are not imported; map popups show no contact person or note; exports are for admin and editor and are logged.

## Waiting on the client — ask, do not decide

| Question | Working assumption |
|---|---|
| Role permissions | `OfficeSeeder::ROLES` |
| Final sheet columns, and whether offices already have a sheet | templates in `database/sheet-templates` |
| Phone numbers | not imported |
| 3-year target year and vision wording | 2028; "By 2030" was changed to "By 2028" |
| Combining scores from several offices | no averaging |
| Full 78-record masterlist | 20 sample records |
| Misleading profit-share bar when an actor loses money | kept as in the prototype |

When the client answers, update this file, the design record and the tests.
