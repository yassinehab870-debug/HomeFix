# HomeFix

Home-repair marketplace (MIU Software Engineering, Fall 2026). Customers post repair
requests, verified technicians send offers, customers accept one, and admins moderate.
Custom MVC in plain PHP 8 (no framework) on XAMPP.

## Features

| Portal | What works |
|---|---|
| Customer | Sign up, post a request with up to 3 photos, edit or cancel it, compare offers (sort by price, rating or ETA), accept one, follow the job, review the technician |
| Technician | Sign up with a specialty, browse open requests in that trade (filter by area), send / edit / withdraw offers or accept the posted budget, start and complete jobs, see rating and reviews |
| Admin | KPIs, verify or revoke technicians, suspend or reactivate accounts, cancel requests, hide or restore reviews, manage categories and the navigation menu, read the audit log, add admins |
| Everyone | Profile and password change, in-app notifications (bell with live unread count) |

## Requirements

- XAMPP with PHP 8.0+ and MariaDB 10.4+ (or MySQL 8.0+)
- Apache `mod_rewrite` enabled and `AllowOverride All` (XAMPP default)

## Setup

This folder is the website only. The documents (SRS, SDD, Testing, Final Report,
discussion guides) are in a separate `documentation` folder.

1. Put this folder in `C:\xampp\htdocs\`, then start Apache and MySQL in the XAMPP Control Panel.
2. Create the database: open <http://localhost/phpmyadmin>, choose **Import**, pick
   **`database/homefix_db.sql`** and click **Import**. That one file creates `homefix_db`
   with all tables, the menu, the admin and the demo accounts. It is safe to import again.
3. Open the site: <http://localhost/HomeFix-phase2-final-updated/> (use your folder's name).

Optional: copy `.env.example` to `.env` if your database is not the XAMPP default
(`root`, no password, `homefix_db`).

Alternative to step 2, from the command line (also upgrades a Phase 1 database):

```powershell
C:\xampp\php\php.exe database\install.php --seed
```

## Database files

| File | What it does |
|---|---|
| `database/homefix_db.sql` | **The one file to import in phpMyAdmin.** Schema + menu + admin + demo data in one file. |
| `database/schema.sql` | All Phase 2 tables. The single source of truth for the schema. |
| `database/migrations/001_phase1_to_phase2.sql` | Copies Phase 1 `admins`, `customers` and `technicians` into `users` and the profile tables. Passwords are kept, so Phase 1 accounts still log in. The old tables are not changed. |
| `database/migrations/002_reference_data.sql` | The dynamic menu tree, and a default admin if none exists. |
| `database/seed.sql` | Demo accounts, requests in every status, offers, reviews, notifications and audit entries. |

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@homefix.com` | `Admin@1234` |
| Customer | `sara.ahmed@example.com` | `Demo@1234` |
| Customer | `omar.youssef@example.com` | `Demo@1234` |
| Customer | `mona.khalil@example.com` | `Demo@1234` |
| Customer (suspended) | `khaled.nabil@example.com` | `Demo@1234` |
| Technician, Plumbing | `ahmed.hassan@example.com` | `Demo@1234` |
| Technician, Plumbing | `youssef.nabil@example.com` | `Demo@1234` |
| Technician, Electrical | `mahmoud.elsayed@example.com` | `Demo@1234` |
| Technician, HVAC | `tarek.mansour@example.com` | `Demo@1234` |
| Technician, Carpentry | `hossam.ibrahim@example.com` | `Demo@1234` |
| Technician, Painting | `ali.hassan@example.com` | `Demo@1234` |
| Technician, awaiting verification | `karim.adel@example.com` | `Demo@1234` |
| Technician (suspended) | `sameh.fouad@example.com` | `Demo@1234` |

Change the admin password after installing anywhere other than your own machine.

## Tests

```powershell
C:\xampp\php\php.exe composer.phar test
```

The integration tests create and then drop a temporary `homefix_phpunit_*` database.
They are skipped when MySQL is not running.

Other checks (Apache and MySQL must be running for all but the first):

| Command | What it checks |
|---|---|
| `C:\xampp\php\php.exe composer.phar style` | PSR-12 style on `app/`, `config/`, `tests/`, `tools/`, `database/` |
| `C:\xampp\php\php.exe tools\security-smoke.php` | 23 live checks: CSRF, SQL injection, XSS, role access, IDOR, headers, blocked folders, uploads |
| `C:\xampp\php\php.exe tools\crawl.php` | Opens every reachable page for 5 roles; fails on an error status or a PHP warning |
| `C:\xampp\php\php.exe tools\system-tests.php --base=… --database=…` | 60 system test cases over HTTP. **They change data**, so they run only against a throw-away install (see `documentation/3-Testing/TESTING.docx` §1.4); `homefix_db` is refused |
| `node tools\browser-check.mjs` | Layout at 1366/768/375 px, console and CSP errors, and the JavaScript behaviours, in headless Chrome (needs `npm install` first) |

## How the code is organised

```
index.php → app/Core (Router, Kernel, middleware) → app/Controllers → app/Services
          → app/Repositories (PDO) → MariaDB          app/Events → app/Listeners
app/Views (layouts, partials)   app/Models   config/routes.php   config/services.php
```

- **Patterns:** Singleton (`Database`), Factory Method (`UserFactory` + 3 creators), Builder (`ServiceRequestBuilder`), Strategy (offer sorting), Observer (events → notifications and audit log), Repository.
- **Dynamic menu:** the portal navigation is the self-referencing `menu_items` table, edited in Admin → Settings → Menu Manager.
- **Security:** CSRF tokens on every form, prepared statements, escaped output, Content-Security-Policy, bcrypt, login throttling, owner checks on every `{id}`.

The full design is in `documentation/2-SDD/SDD.docx`.

## Documents

The documents are kept outside the code, in a separate `documentation` folder, one folder per document.

```
documentation/
├── 1-SRS/            SRS_v2.docx                      Software Requirements Specification v2.0
├── 2-SDD/            SDD.docx                         Software Design Document
│                     HomeFix_Phase_II_SDD.docx        The SDD in the course's Phase II template
├── 3-Testing/        TESTING.docx                     Test plan, test cases and results, defect log
│                     TRACEABILITY.md                  Requirement → route → code → test
│                     test-results/                    PHPUnit (text, JUnit XML), system tests, browser check
├── 4-Final-Report/   FINAL_REPORT.docx                Summary, Phase 1 vs Phase 2, rubric evidence, lessons
├── 5-Discussion/     HomeFix_Discussion_Guide.pdf     All discussion guides in one PDF
│                     DEMO_SCRIPT.md                   20-minute demo for all 3 roles, likely questions
│                     TEAM_SPLIT.md, COMMON_KNOWLEDGE.md, one guide per student
├── 6-Planning/       PHASE2_PLAN.md                   Phase 2 plan and design decisions D1–D26
├── diagrams/         .svg / .mmd sources and PNG renders of the 21 diagrams
├── screenshots/      A screenshot of every page
└── archive-phase1/   Phase 1 SRS (v1.0) and Phase 1 SQL script, kept for the record only
```

### Re-rendering diagrams and screenshots (optional)

These tools write into `../documentation/`, so put the `documentation` folder next to this folder first.

Needs Node.js and Google Chrome. This installs mermaid-cli and Puppeteer into `node_modules/` (git-ignored) without downloading another browser:

```powershell
$env:PUPPETEER_SKIP_DOWNLOAD = "true"; npm install --no-save @mermaid-js/mermaid-cli@12.2.0
```

```powershell
Get-ChildItem ../documentation/diagrams/*.mmd | ForEach-Object { node_modules/.bin/mmdc -p ../documentation/diagrams/puppeteer.json -c ../documentation/diagrams/mermaid-config.json -i $_.FullName -o ($_.FullName -replace '\.mmd$', '.png') -s 2 -b white }
```

```powershell
python tools/draw-uml-diagrams.py
```

```powershell
node tools/screenshots.mjs
```

The screenshot script signs in with the demo accounts and only opens pages; it changes no data.

## Troubleshooting

| Problem | Fix |
|---|---|
| Every page except `/` gives 404 | `mod_rewrite` is off or `AllowOverride` is not `All`. Turn it on, or set `APP_CLEAN_URLS=false` in `.env` to use `index.php?route=…` links. |
| Error page 500; with `APP_DEBUG=true` it shows `PDOException: SQLSTATE[HY000] [2002]` | Start MySQL in the XAMPP Control Panel, or set the `DB_*` values in `.env`. |
| A photo upload says it is too large | Each photo must be 5 MB or smaller. PHP's own limits are `upload_max_filesize` and `post_max_size` in `php.ini`. |
| Errors are logged where? | `storage/logs/app.log`. Set `APP_DEBUG=false` in `.env` on a shared machine so error details are not shown. |
