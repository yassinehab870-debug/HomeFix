# HomeFix — Final Report (Phase 2)

| | |
|---|---|
| **Project** | HomeFix: home maintenance and repair services marketplace |
| **Course** | Software Engineering / Web Application Development (PHP), MIU, Fall 2026 |
| **Instructors** | Dr. Mohamed Shalaby, Dr. Mohamed El Hossiny |
| **Team** | Yassin Ehab Mohamed (2024/05457); Ammar Tarek Abdelwaly (2024/02166); Kareem Wael Hassan (2024/06959); David Safwat Nagy (2024/03552); Abdullah Salah Ahmed (2024/03940) |
| **Discussion date** | 19 December 2026 |
| **Documents** | [SRS v2.0](SRS_v2.md) · [SDD](SDD.md) · [Testing Document](TESTING.md) · [Traceability](TRACEABILITY.md) · [Demo script](DEMO_SCRIPT.md) |

## Contents

1. [Executive summary](#1-executive-summary)
2. [Problem and objectives](#2-problem-and-objectives)
3. [Phase 1 compared with Phase 2](#3-phase-1-compared-with-phase-2)
4. [Architecture overview](#4-architecture-overview)
5. [Feature walkthrough](#5-feature-walkthrough)
6. [Testing summary](#6-testing-summary)
7. [Rubric self-assessment](#7-rubric-self-assessment)
8. [Installation and user guide](#8-installation-and-user-guide)
9. [Team contributions](#9-team-contributions)
10. [Challenges and lessons learned](#10-challenges-and-lessons-learned)
11. [Future work](#11-future-work)
12. [Appendices](#12-appendices)

---

## 1. Executive summary

HomeFix connects households in Cairo and Giza with verified repair technicians. A customer describes a repair with photos. Verified technicians in that trade send priced offers, and the customer compares them and accepts one. The technician does the job, and the customer rates it. Administrators verify technicians, moderate accounts and content, manage categories and the navigation menu, and see every admin action in an audit log.

In Phase 1, only sign-up and sign-in were real. Everything else was a prototype on mock data. In Phase 2 the whole system was rebuilt as a model-view-controller (MVC) application in plain PHP 8.0 with no framework. Every feature is now stored in the database and tested:

| Figure | Value |
|---|---|
| Functional requirements implemented | **24 of 24** (6 new in Phase 2) |
| Application code | 171 PHP files in `app/` (45 views), about 14 300 lines with `config/`, `database/` and `tools/` |
| Database | 14 tables, 21 foreign keys, CHECK constraints; Phase 1 data migrated in place |
| Routes | 48 portal routes (customer 10, technician 11, admin 27), plus public and shared routes |
| Automated tests | **240 PHPUnit tests, 859 assertions, all passing** |
| System test cases | **60 of 60 passed** on a fresh install |
| Security checks | 23 of 23 live checks; 99 pages crawled with no error |
| Design patterns | Singleton, Repository, Strategy, Observer, Factory |

## 2. Problem and objectives

**Problem.** People in Egypt usually find repair technicians through personal referrals. Prices are agreed by phone with no record, offers cannot be compared, and there is no reliable signal of a technician's quality. (SRS §1.2)

**Objectives**, with where each is met:

| # | Objective | Met by |
|---|---|---|
| 1 | Describe a repair once, with photos, and receive several offers | FR-2.1, FR-3.2 |
| 2 | Compare offers by price, rating and time, and accept one | FR-2.3 |
| 3 | Only checked technicians can quote | FR-3.2, FR-4.2 |
| 4 | Ratings come only from completed jobs | FR-2.4, FR-3.4 |
| 5 | Admins can moderate, and admin actions are recorded | FR-4.2 to FR-4.7 |

## 3. Phase 1 compared with Phase 2

| Area | Phase 1 (tag `phase1-final`) | Phase 2 |
|---|---|---|
| Code structure | 3 large dashboard files mixing SQL, logic and HTML (464, 623 and 1014 lines) | MVC: front controller, router, middleware, controllers, services, repositories, views |
| Accounts | 3 separate identity tables, 3 session keys, copy-pasted checks | One `users` table with `roles` and profile tables; Phase 1 accounts migrated with their passwords |
| Requests, offers, jobs, reviews | Mock arrays and "simulated" alerts | Stored in the database, with transactions and status rules |
| Admin actions | Simulated banners | Real verification, suspension, cancellation, moderation, categories, menu; audit log |
| Notifications | Inline-styled dropdown, no table | `notifications` table, live unread count, notification page |
| Navigation | Hard-coded | Self-referencing `menu_items` table edited in the Menu Manager |
| Security | bcrypt, CSRF, session guard | Plus: login throttling, generic login errors, cookie expiry at logout, immediate sign-out on suspension, IDOR checks, Content-Security-Policy, upload hardening |
| Tests | None | 240 PHPUnit tests, 60 system test cases, security smoke test, crawler, browser check |
| Documents | SRS v1.0 | SRS v2.0, SDD, Testing Document, Traceability, this report |

The Phase 1 look is kept: CSS changes were additions only (D13). The landing and sign-in pages look the same as in Phase 1 (TESTING.md §7.2).

## 4. Architecture overview

![Architecture](diagrams/05-architecture.png)

- **Request flow.** `index.php` → `Kernel` → `Router` → middleware (CSRF, guest/auth/role) → controller → service → repository → database. The controller returns a view rendered inside a layout. Errors are mapped centrally: a validation error returns to the form with messages, a business-rule error shows a flash message, and other errors show the 403, 404 or 500 page.
- **Layers.**
  - Controllers handle HTTP only.
  - Services hold the business rules.
  - Repositories, behind interfaces, hold all SQL.
  - Views only display data.
- **Patterns:**
  - Singleton: `Database`.
  - Factory: `UserFactory`.
  - Repository: 9 interfaces, plus in-memory fakes for tests.
  - Strategy: offer sorting by price, rating or arrival time.
  - Observer: 15 events dispatched to notification and audit listeners.
- **Data.** 14 tables in third normal form. `menu_items.parent_id` references the same table, and that tree builds every portal's navigation.

The full design, with all 20 diagrams, is in the [SDD](SDD.md).

## 5. Feature walkthrough

### 5.1 Customer

| Step | Screen |
|---|---|
| The dashboard shows the customer's own totals, latest requests and notifications. | ![Customer dashboard](screenshots/10-customer-dashboard.png) |
| **New request:** category, urgency, district, exact address, preferred time, optional budget and up to 3 photos. Every field is checked on the server. | ![New request](screenshots/12-customer-request-new.png) |
| **Compare offers:** sort by lowest price, highest rating or soonest arrival. Each offer shows the technician's badge, rating and completed jobs. | ![Compare offers](screenshots/20-customer-compare-offers.png) |
| **After completion** the customer rates the job. The technician's rating is recalculated. | ![Completed with review](screenshots/16-customer-request-completed-review.png) |

### 5.2 Technician

| Step | Screen |
|---|---|
| **Find work:** open requests in the technician's specialty, filtered by area. Negotiate opens the offer form; Accept Budget quotes the posted budget. | ![Technician feed](screenshots/31-technician-feed.png) |
| **Active jobs:** the customer's contact details appear only after assignment. Buttons: Start Job, then Mark Completed. | ![Active jobs](screenshots/34-technician-jobs.png) |
| **Before verification** the technician can browse requests but cannot send offers. | ![Unverified technician](screenshots/38-technician-unverified-dashboard.png) |

### 5.3 Administrator

| Step | Screen |
|---|---|
| **Overview:** figures from the database and the latest admin actions. | ![Admin dashboard](screenshots/40-admin-dashboard.png) |
| **Menu Manager:** add, nest, reorder and hide navigation items. Cycles and more than 3 levels are refused. | ![Menu Manager](screenshots/48-admin-menu-manager.png) |
| **Audit log:** every admin action with who, what and when, filtered by action. | ![Audit log](screenshots/49-admin-audit-log.png) |

All 42 screens are in SRS v2.0 §8.

## 6. Testing summary

| Level | Result |
|---|---|
| PHPUnit unit and integration tests (`composer test`) | 240 tests, 859 assertions, all pass |
| System test cases over HTTP (`tools/system-tests.php`) | 60 of 60 pass on a fresh install: 40 functional, 10 validation, 10 security |
| Live security smoke test | 23 of 23 |
| Crawl of every page for 5 roles with all PHP warnings treated as errors | 99 requests, 0 problems |
| Layout and behaviour in Chrome at 1366, 768 and 375 px | All pass |
| Response time on the local server | 35–59 ms average per page |
| Fresh install: clean `git clone`, empty database, no Composer, README steps only | Installs, re-installs safely, crawl and security smoke test pass, every step of the [demo script](DEMO_SCRIPT.md) gives the expected result |
| Defects found and fixed in Phase 2 | 9 (D-01 to D-09); none open |

**Not yet covered:**
- Microsoft Edge headless execution could not be automated on the test machine (Chromium/Edge 158 share the same engine; see TESTING.md §7.3).
- No line-coverage percentage was measured, because no coverage driver is installed.

Every functional requirement has at least one automated test and one system test case ([TRACEABILITY.md](TRACEABILITY.md) §8).

## 7. Rubric self-assessment

Evidence for each row of the course rubric. The grade column is left for the examiners.

### 7.1 SDD document (25)

| Item | Weight | Evidence |
|---|---|---|
| Design viewpoints: sequence, use case, context, class, architecture diagrams | 10 | SDD §2.1 (context), §2.3 (3 use-case diagrams), §3.1 (architecture), §3.3 (2 class diagrams), §4.1 (7 sequence diagrams), §4.2 (2 state diagrams) |
| Data design | 5 | SDD §5: ERD, data dictionary of all 14 tables and 104 columns, cardinality, CHECK constraints, 3NF, the self-referencing menu, migration |
| User interface design | 5 | SDD §6: screen inventory, navigation map, real CSS tokens, validation UX, responsive rules; 42 screenshots |
| Project plan and task distribution | 5 | SDD §7: Gantt chart, work packages, milestones, and team role/task table (§7.2 and §9 below) |

### 7.2 Project implementation (50)

| Item | Weight | Evidence |
|---|---|---|
| Automated unit tests | 5 | 240 PHPUnit tests (`tests/`), in-memory fakes; results in `docs/test-results/` |
| MVC architecture | 5 | `app/Controllers`, `app/Models`, `app/Views`, plus `app/Services` and `app/Repositories`; front controller `index.php` |
| Data validation | 5 | `App\Core\Validator` (SRS §12.4): server rules with old input and per-field errors; HTML5 attributes that match; uploads checked by content; TC-VAL-01 to TC-VAL-09 |
| Implementation conforms with the design | 5 | Diagrams use real class, method and table names; `TRACEABILITY.md` maps each FR to its route, controller method, service, tests and system test cases |
| Clean code | 5 | PSR-12 (`composer style`: 0 errors), `strict_types` in every file, type hints, partials, no inline JavaScript |
| CRUD operations | 5 | Requests C/R/U, offers C/R/U plus withdraw, reviews C/R/U, categories C/R/U/D, menu items C/R/U/D, users C/R/U (PHASE2_PLAN §6) |
| OOP | 5 | Abstract `Controller` and `Model`; 9 repository interfaces, each with a PDO implementation and an in-memory test fake; encapsulated models; polymorphic sort strategies and events |
| Design patterns (minimum 2) | 5 | Singleton, Repository, Strategy, Observer, Factory (SDD §3.4) |
| Dynamic menu (self reference) | 5 | `menu_items.parent_id` → `menu_items.id`; `MenuService::buildTree`; recursive partial; Menu Manager with cycle and depth checks (FR-4.6, TC-ADM-07) |
| Authentication (user roles) | 5 | `users` and `roles`; one `AuthService`; 3 portals; role middleware; bcrypt; new session id at sign-in; throttling; generic errors; suspension check on every request |

### 7.3 Bonus

| Item | Status |
|---|---|
| Project deployment, HTTPS support, machine learning, product owner feedback | Not attempted (team decision). Bonus items are optional and carry no weight in the 75 marks. |

### 7.4 SRS v2.0 (Phase 1 rubric, re-presented)

Every Phase 1 rubric section is present: Preface, Introduction, Similar Systems, Glossary, user requirements, system requirements, non-functional requirements, prototype of all pages, scenarios, use cases, and form-based and tabular specifications. The section map is in SRS v2.0 §14, item 1.

## 8. Installation and user guide

### 8.1 Install

1. Copy the project to `C:\xampp\htdocs\HomeFix`.
2. In the XAMPP Control Panel, start **Apache** and **MySQL**.
3. Create the database with demo data:

   ```powershell
   C:\xampp\php\php.exe database\install.php --seed
   ```

4. Open <http://localhost/HomeFix/>.

The installer creates `homefix_db` if it does not exist. It never drops or empties a table and can be run again safely. For a database other than the XAMPP default, copy `.env.example` to `.env` first. To run the tests, also run `C:\xampp\php\php.exe composer.phar install`.

### 8.2 Demo accounts

| Role | E-mail | Password |
|---|---|---|
| Admin | `admin@homefix.com` | `Admin@1234` |
| Customer | `sara.ahmed@example.com` | `Demo@1234` |
| Technician (Plumbing, verified) | `ahmed.hassan@example.com` | `Demo@1234` |
| Technician (awaiting verification) | `karim.adel@example.com` | `Demo@1234` |

The full list is in the README.

### 8.3 Using HomeFix

| Role | Start here | Main tasks |
|---|---|---|
| Customer | **Choose portal → Customer** | New Request → wait for offers → sort and accept → follow the job → rate it |
| Technician | **Choose portal → Technician** | Find Work → Negotiate or Accept Budget → My Offers → Active Jobs → Start, then Complete |
| Admin | `/admin/login` | Technicians → Verify; Customers → Suspend; Requests → Cancel; Reviews → Hide; Categories; Menu Manager; Audit Log |

Every portal has a bell for notifications, and a Profile page for changing details and the password.

## 9. Team contributions

Each student built one part of the system and wrote its unit tests (WP8). The whole team wrote the documents (WP9).

| Member | Role | Main contributions | Work packages (SDD §7.2) |
|---|---|---|---|
| Yassin Ehab Mohamed (2024/05457) | Team lead; MVC core and database | MVC core (front controller, router, middleware, DI container, Database singleton); schema, Phase 1 migration, seed and installer | WP1, WP2, WP8, WP9 |
| Ammar Tarek Abdelwaly (2024/02166) | Authentication and navigation | AuthService, sign-in and sign-up for 3 roles, login throttling, CSRF, profile and password; dynamic self-referencing menu | WP3, WP8, WP9 |
| Kareem Wael Hassan (2024/06959) | Customer module | Requests with photos, edit and cancel, offer comparison (Strategy), accept-offer transaction, reviews | WP4, WP8, WP9 |
| David Safwat Nagy (2024/03552) | Technician module and notifications | Specialty feed, send/edit/withdraw offers, start and complete jobs; Observer events and live notifications | WP5, WP7, WP8, WP9 |
| Abdullah Salah Ahmed (2024/03940) | Admin module | Verify and suspend users, categories CRUD, request and review moderation, Menu Manager, audit log | WP6, WP8, WP9 |

## 10. Challenges and lessons learned

| Challenge | What we did | Lesson |
|---|---|---|
| **Three identity tables in Phase 1**, with live accounts that had to keep working | Additive, re-runnable migration into `users` and profile tables; Phase 1 password hashes copied unchanged; old tables left in place (SDD §5.6) | Plan the data migration before writing new code; never make it destructive |
| **Two customers could accept offers on the same request at once** | Accepting runs in one transaction with `SELECT … FOR UPDATE` on the request (SDD Fig. 11) | Rules like "only one accepted offer" belong in a transaction, not only in the user interface |
| **A Content-Security-Policy broke inline JavaScript**, including the Phase 1 `onclick` handlers and a `javascript:` link | All behaviour moved to `js/app.js` with `data-*` attributes (D14, defect D-04) | Decide on a CSP early; retrofitting it touches every page |
| **A too-large upload showed "page expired"** because PHP drops the whole POST body, CSRF token included | The CSRF middleware detects the dropped body and shows "upload too large" (D-05) | Test the limits of the platform, not only the application's own rules |
| **Documents drifting away from the code** | The data dictionary is generated from `information_schema`; screenshots are taken by a script; system-test results are written by the test runner | Generate documentation from the system wherever possible |
| **PHP 8.0 on XAMPP** | No enums or `readonly`, so class constants and private properties with getters are used; PHPUnit 9.6 | Check the real runtime first (PHASE2_PLAN §2.1) |
| **Microsoft Edge would not start headless** on the test machine (GPU process crash) | Recorded it and asked for a manual check instead of claiming a pass | Report what could not be tested |

## 11. Future work

Items that Phase 1 placed in a later phase, plus gaps found in Phase 2:

| Priority | Item | Why |
|---|---|---|
| High | **Online payment** (Fawry or card) with escrow until the job is completed | Removes cash disputes; was in Phase 1's future list |
| High | **Customer–technician chat** about a request | Today questions happen by phone after assignment |
| High | **E-mail or SMS notifications** | In-app notifications reach users only while they use the site |
| Medium | **Geo-search** by distance instead of district text | Better matching than the current `?area=` filter |
| Medium | **Request expiry**: the `expired` status exists but is never set; a scheduled job could close old requests | Keeps the feed clean |
| Medium | **Technician identity documents** upload, and public profile pages with photo reviews | Stronger trust signals |
| Low | Finer admin permissions; analytics charts; automated suspicious-activity detection | Useful when the platform grows |
| Low | Line-coverage measurement (PCOV) and automated Edge testing | Close the two testing gaps (§6) |

## 12. Appendices

| Document | File |
|---|---|
| Software Requirements Specification v2.0 | [SRS_v2.md](SRS_v2.md) (also `.docx`, `.pdf`) |
| Software Design Document | [SDD.md](SDD.md) (also `.docx`, `.pdf`) |
| Testing Document | [TESTING.md](TESTING.md) (also `.docx`, `.pdf`) |
| Requirements traceability | [TRACEABILITY.md](TRACEABILITY.md) |
| Demo script | [DEMO_SCRIPT.md](DEMO_SCRIPT.md) |
| Phase 2 plan and design decisions D1–D26 | [PHASE2_PLAN.md](PHASE2_PLAN.md) |
| Test results | `docs/test-results/` |
| Diagrams (Mermaid sources and PNG) | `docs/diagrams/` |
| Screenshots | `docs/screenshots/` |
| Phase 1 SRS v1.0 | `SRS_Document.md` |
| Source code | This repository: Phase 1 at tag `phase1-final`, Phase 2 at tag `phase2-final` |
