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

1. Put the project in `C:\xampp\htdocs\HomeFix` and start Apache and MySQL.
2. Install the autoloader and test tools:

   ```powershell
   C:\xampp\php\php.exe composer.phar install
   ```

3. Optional: copy `.env.example` to `.env` if your database is not the XAMPP default
   (`root`, no password, `homefix_db`).
4. Create or upgrade the database. On a database with real data, back it up first:

   ```powershell
   C:\xampp\mysql\bin\mysqldump.exe -u root homefix_db > storage\backups\homefix_db.sql
   ```

   ```powershell
   C:\xampp\php\php.exe database\install.php --seed
   ```

   Leave out `--seed` to skip the demo data. The installer never drops or empties a table,
   and it is safe to run again.
5. Open <http://localhost/HomeFix/>.

## Database files

| File | What it does |
|---|---|
| `database/schema.sql` | All Phase 2 tables. The single source of truth for the schema. |
| `database/migrations/001_phase1_to_phase2.sql` | Copies Phase 1 `admins`, `customers` and `technicians` into `users` and the profile tables. Passwords are kept, so Phase 1 accounts still log in. The old tables are not changed. |
| `database/migrations/002_reference_data.sql` | The dynamic menu tree, and a default admin if none exists. |
| `database/seed.sql` | Demo accounts, requests in every status, offers, reviews, notifications and audit entries. |
| `sql/setup.sql` | Phase 1 script, kept for the record. Do not use it. |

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
| `C:\xampp\php\php.exe tools\system-tests.php --base=… --database=…` | 60 system test cases over HTTP. **They change data**, so they run only against a throw-away install (see [docs/TESTING.md](docs/TESTING.md) §1.4); `homefix_db` is refused |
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

The full design is in [docs/SDD.md](docs/SDD.md).

## Documents

| File | Contents |
|---|---|
| [docs/SRS_v2.md](docs/SRS_v2.md) | Software Requirements Specification v2.0: user and system requirements, NFRs, every page, scenarios, use cases, form-based and tabular specifications, change log |
| [docs/TESTING.md](docs/TESTING.md) | Testing Document: test plan, unit test inventory, system, validation and security test cases with results, browser checks, defect log |
| [docs/FINAL_REPORT.md](docs/FINAL_REPORT.md) | Final Report: summary, Phase 1 vs Phase 2, rubric evidence, install guide, lessons, future work |
| [docs/DEMO_SCRIPT.md](docs/DEMO_SCRIPT.md) | 20-minute discussion demo for all 3 roles, with likely questions |
| [docs/HomeFix_Phase_II_SDD.docx](docs/HomeFix_Phase_II_SDD.docx) | The SDD written into the course's Phase II template, for the discussion |
| `docs/*.docx`, `docs/*.pdf` | Word and PDF copies of the SRS, SDD, Testing Document and Final Report |
| `docs/test-results/` | Saved results: PHPUnit (text and JUnit XML), system tests, browser check |
| [docs/SDD.md](docs/SDD.md) | Software Design Document: architecture, class, sequence and state diagrams, ERD, data dictionary, UI, project plan |
| [docs/TRACEABILITY.md](docs/TRACEABILITY.md) | Requirement → route → code → test |
| [docs/PHASE2_PLAN.md](docs/PHASE2_PLAN.md) | Phase 2 plan and design decisions D1–D26 |
| `docs/diagrams/` | Diagram sources (`.svg` from `tools/draw-uml-diagrams.py`, `.mmd` for Mermaid) and PNG renders |
| `docs/screenshots/` | A screenshot of every page |
| `SRS_Document.md` | Phase 1 SRS (v1.0), kept for the record; replaced by `docs/SRS_v2.md` |

### Re-rendering diagrams and screenshots (optional)

Needs Node.js and Google Chrome. This installs mermaid-cli and Puppeteer into `node_modules/` (git-ignored) without downloading another browser:

```powershell
$env:PUPPETEER_SKIP_DOWNLOAD = "true"; npm install --no-save @mermaid-js/mermaid-cli@12.2.0
```

```powershell
Get-ChildItem docs/diagrams/*.mmd | ForEach-Object { node_modules/.bin/mmdc -p docs/diagrams/puppeteer.json -c docs/diagrams/mermaid-config.json -i $_.FullName -o ($_.FullName -replace '\.mmd$', '.png') -s 2 -b white }
```

```powershell
python tools/draw-uml-diagrams.py
```

```powershell
node tools/screenshots.mjs
```

The screenshot script signs in with the demo accounts and only opens pages; it changes no data.

To rebuild the Word and PDF copies of the documents, install [pandoc](https://pandoc.org) and point `PANDOC` at it (no LaTeX needed: Chrome prints the PDFs):

```powershell
$env:PANDOC = "C:\path\to\pandoc.exe"; node tools/export-docs.mjs
```

## Troubleshooting

| Problem | Fix |
|---|---|
| Every page except `/` gives 404 | `mod_rewrite` is off or `AllowOverride` is not `All`. Turn it on, or set `APP_CLEAN_URLS=false` in `.env` to use `index.php?route=…` links. |
| Error page 500; with `APP_DEBUG=true` it shows `PDOException: SQLSTATE[HY000] [2002]` | Start MySQL in the XAMPP Control Panel, or set the `DB_*` values in `.env`. |
| A photo upload says it is too large | Each photo must be 5 MB or smaller. PHP's own limits are `upload_max_filesize` and `post_max_size` in `php.ini`. |
| Errors are logged where? | `storage/logs/app.log`. Set `APP_DEBUG=false` in `.env` on a shared machine so error details are not shown. |
