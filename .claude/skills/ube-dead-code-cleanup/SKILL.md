---
name: ube-dead-code-cleanup
description: Use when asked to clean up, remove unused or dead code, delete files that are not needed, reduce duplication or tidy the Bicol Ube I-VCA codebase, including after a module has been removed.
---

# Removing unused code safely

Much code here is reached by name, so "nothing imports it" proves nothing.

## Rules

- Start from a clean `git status`, on a new branch `cleanup/<date>`.
- List candidates with evidence, then wait for the user to choose. Delete nothing unconfirmed.
- One group at a time, checks after each, one commit per group.
- No refactoring while deleting. Merging duplicates is a separate, agreed step (`ube-architecture-guard`).
- Never touch `vendor/`, `node_modules/`, `public/build/`, or migrations once real data exists.

## Search every way of reaching it

| Item | Also search for |
|---|---|
| Route or controller method | `route('name')`, `routes/*.php`, `php artisan route:list` |
| View | `view('a.b')`, `<x-name>`, `@include` |
| Livewire class and view | `Route::livewire`, `Livewire::test`, `view('livewire.…')` |
| Importer | `SheetSync::IMPORTERS` |
| Command, job, schedule | `routes/console.php`, `dispatch` |
| Script | entries in `vite.config.js`, `@vite(...)`, and the `data-*` attributes it reads |
| CSS class | Blade, JavaScript, and class names built in `@php` blocks |
| Permission | `can:`, `@can`, `authorize(`, `OfficeSeeder` |
| Config or env key | `config('…')`, `env('…')`, README |
| Model or column | importers, views, export columns, tests, sheet templates |
| Package | `use` statements, config files, build config |

A class used only by tests is still used, unless the test covers dead code too.

## Show the list

| # | Item | Why it looks unused | Risk | Delete? |
|---|---|---|---|---|

Risk: **low** no reference at all; **medium** used only by other dead code; **high** reached dynamically, or a table or column holding data (keep unless the user insists; check the row count first).

## Delete and verify

Columns and tables go through a new migration with a working `down()` once data is real. Packages go through `composer remove` or `npm uninstall`.

After each group:

```bash
php vendor/bin/pint --test
php artisan test
npm run build
php artisan route:list
```

Then open the affected pages (`ube-run`). If anything fails, restore that group and find out why.

## Report

What was removed, what was kept and why, check results, branch name.
