# HomeFix — Phase 2 Implementation Plan

**Version:** 2.0 (revised after review against all source files)
**Status:** Draft for team approval (Checkpoint 0)
**Baseline:** git tag `phase1-final` (commit `dc22344`), the untouched Phase 1 prototype

**Source documents this plan follows:**

| Source | What it governs |
|---|---|
| `Project_Regulation.pdf` (MIU, Fall 2025, Dr. Mohamed Shalaby & Dr. Mohamed El Hossiny) | Phase 2 grading rubric: SDD 25 marks + Implementation 50 marks + 4 bonus items. It also holds the Phase 1 SRS rubric, which the revised SRS must still satisfy. |
| `Project Plan (1).docx` | Deliverables list (Proposal, SRS, SDD, Prototype, **Testing Document**, Final Software, **Final Report**), team of **5**, Phase 2 discussion = **Week 15, 25 Dec 2025: "SRS, SDD, Testing Documents & Complete System"** |
| Phase 2 brief (team notes) | Architecture, schema, FR → CRUD list, rubric tactics, checkpoints, hard rules |
| `SRS_Document.md` | Phase 1 requirements: FR-1.x to FR-4.x, NFR-1.x to NFR-3.x |
| Phase 1 code (every file read in full) | Current UI, form field names, JS behaviour, CSS classes |

---

## 1. Deliverables for the Phase 2 discussion

The Project Plan docx says Phase 2 is judged on **SRS, SDD, Testing Documents and the Complete System**. The docx also lists a **Final Report**. Every item below is in scope and has its own checkpoint (§10).

| # | Deliverable | File(s) | Graded by |
|---|---|---|---|
| 1 | **Complete System** | The whole codebase plus `database/` and `README.md` | Implementation rubric (50 marks) |
| 2 | **SDD** (Software Design Document) | `docs/SDD.md` → `docs/SDD.docx` + `.pdf`, `docs/diagrams/*`, `docs/screenshots/*` | SDD rubric (25 marks) |
| 3 | **SRS v2.0** (Phase 2 revision) | `docs/SRS_v2.md` → `.docx` + `.pdf`. The Phase 1 `SRS_Document.md` stays untouched as history. | Re-presented at the discussion; must keep the Phase 1 rubric sections (§1.1) |
| 4 | **Testing Document** | `docs/TESTING.md` → `.docx` + `.pdf`, plus raw `docs/test-results/phpunit.txt` and `junit.xml` | Discussion item; also the evidence for the "automated unit test" row |
| 5 | **Final Report** | `docs/FINAL_REPORT.md` → `.docx` + `.pdf` | Docx deliverable list |
| 6 | Requirements traceability | `docs/TRACEABILITY.md` | "Implementation conforms with design" row |
| 7 | Demo script | `docs/DEMO_SCRIPT.md` | Discussion run-through for all 3 roles |
| 8 | Bonus evidence | Only for the items the team selects (§9) | Bonus rows |

### 1.1 SRS v2.0: what changes

The Phase 1 rubric (regulation PDF, page 3) graded the SRS on these sections: Preface, Introduction, Similar Systems, Glossary, Functional User Requirements, Functional System Requirements, Non-functional Requirements, Prototype of all pages, Scenarios, Use cases, and Form-based & tabular specification.

The current `SRS_Document.md` is **missing** a Preface, Similar Systems, a Glossary, separate user- vs system-level requirements, Scenarios, and form-based specifications. It also still describes mock data and "simulated" actions.

SRS v2.0 will:
1. Add every missing rubric section.
2. Rewrite FR-2.x to FR-4.x as real, persistent behaviour. It will split each FR into a user requirement (natural language) and a system requirement (structured: inputs, processing, outputs, pre- and post-conditions).
3. Add the new requirements Phase 2 introduces: request editing, offer withdraw, profile and password management, notifications, the dynamic menu, login throttling, audit log, and categories CRUD.
4. Fix the palette text in NFR-2.1 to match the real CSS tokens (§2.3, finding C1).
5. Replace the Phase 1 traceability table with a Phase 2 version (FR → page → status = Implemented).
6. Replace the prototype screenshots with real Phase 2 screenshots.
7. Include a change log versus v1.0.

### 1.2 Testing Document: contents (`docs/TESTING.md`)

1. **Test plan:** scope, objectives, approach (unit + manual system + security + UI), environment (XAMPP versions), roles, entry and exit criteria.
2. **Automated unit tests:** an inventory table (test class → method → FR covered), how to run them (`composer test`), and the PHPUnit output with pass/fail counts.
3. **Manual system test cases**, one or more per FR. Columns: TC-ID, FR, pre-condition, steps, test data, expected result, actual result, status. All 3 roles and every CRUD flow are covered.
4. **Validation test cases:** boundary and invalid inputs for every form (empty, too long, bad phone, weak password, wrong file type, >5 MB).
5. **Security test cases:** CSRF token missing, IDOR (opening another user's request ID), role escalation (customer opening `/admin/*`), XSS payload in a request title, SQL-injection payload in login, suspended-user kick-out, login throttling.
6. **UI and responsive checks:** desktop, tablet and mobile widths, plus Chrome and Edge.
7. **Defect log:** defects found → fix commit → retest result.
8. **Requirements coverage summary:** link to `TRACEABILITY.md`.

### 1.3 Final Report: contents (`docs/FINAL_REPORT.md`)

1. Executive summary
2. Problem and objectives
3. Summary of what Phase 1 delivered versus Phase 2
4. Architecture overview, linking to the SDD
5. Feature walkthrough with screenshots
6. Testing summary, linking to the Testing Document
7. Rubric self-assessment table (row → evidence)
8. Installation and user guide (condensed from the README)
9. Team contributions, taken from the task-distribution table
10. Challenges and lessons learned
11. Future work (the SRS "Phase 3" items: payments, chat, geo-search)
12. Appendices: links to SRS v2, SDD, Testing Document, and the repository

---

## 2. Discovery summary

### 2.1 Environment (checked 2026-12-09)

| Item | Finding | Consequence |
|---|---|---|
| PHP CLI | **8.0.30** (`C:\xampp\php\php.exe`), with PDO, pdo_mysql, pdo_sqlite, mbstring, fileinfo, openssl, zip | **PHPUnit 9.6** (PHPUnit 10+ needs PHP 8.1). No native `enum` or `readonly` (both 8.1), so we use class constants and private properties with getters. |
| Database | **MariaDB 10.4.32**. `homefix_db` already exists. | Use `ADD COLUMN IF NOT EXISTS` and `CHECK` constraints (both supported). The migration must be additive. |
| MySQL / Apache | **Both stopped.** | **Team action:** start both in the XAMPP Control Panel before Checkpoint 1. |
| mod_rewrite | Enabled; `AllowOverride All` on htdocs | Clean URLs work. A `?route=` fallback is kept anyway. |
| mod_ssl | Loaded | The HTTPS bonus is feasible locally. |
| Composer | **Not installed** | Download `composer.phar` locally (git-ignored). It is used only for autoload and PHPUnit. The app has a fallback autoloader (D10). |
| git | 2.54. Repo initialised and tagged `phase1-final`. | Done. |
| Node / npx | Node 24, npm 11 | Mermaid export with `npx @mermaid-js/mermaid-cli`. The first run downloads Chromium (~150 MB). |
| pandoc | **Not installed** | Needed to export the SRS, SDD, Testing Document and Final Report. Install with `winget install --id JohnMacFarlane.Pandoc -e` |

### 2.2 Code findings (PHP)

| ID | Finding | Location |
|---|---|---|
| P1 | Stray `s` renders on the role-select page | `user_select.php:27` |
| P2 | `notifications` table referenced but never created; old helpers use a `user_role` column | `config/security.php:96-130` |
| P3 | Schema and SRS disagree on column sizes (email `VARCHAR(100)` vs `VARCHAR(191)`) and on seed categories | `sql/setup.sql`, SRS §5.2 |
| P4 | Monolithic pages mixing SQL, logic and HTML | `customer/dashboard.php` (464 lines), `technician/dashboard.php` (623), `admin/dashboard.php` (1014) |
| P5 | 3 identity tables and 3 session keys; the cross-table email-uniqueness check is copy-pasted into 3 signup files | `*/signup.php` |
| P6 | Logout calls `session_destroy()` but never expires the session cookie (FR-1.5 only half met) | All 3 dashboards |
| P7 | Suspension is re-checked per request only on the technician dashboard; a suspended customer stays logged in | `customer/dashboard.php` |
| P8 | Admins have no `status` column, so an admin cannot be suspended | `sql/setup.sql` |
| P9 | **Login reveals whether an account exists** ("No account found…" vs "Incorrect password."), which allows user enumeration | All 3 `login.php` |
| P10 | Login does not lowercase the email, but signup does, so mixed-case logins fail | All 3 `login.php` |
| P11 | Phone must be unique **within a role** (customers vs technicians checked separately); admins have no phone | `customer/signup.php`, `technician/signup.php` |
| P12 | `technicians.specialty` is free text, not a foreign key; renaming a category orphans technicians | `sql/setup.sql` |
| P13 | Category names disagree in 4 places: `setup.sql`; SRS FR-2.1; admin mocks ("HVAC & AC Repair", "Carpentry & Furniture", "Painting & Finishing", "Locksmith & Security"); landing page | Several files |
| P14 | Photo limit disagrees: UI says "up to 5", master prompt says 3 | `customer/dashboard.php:277` |
| P15 | `rating_avg` defaults to **5.00** for new technicians, which shows an unearned rating | `sql/setup.sql` |
| P16 | `addslashes()` is used to inject titles into inline `onclick` JS strings, which breaks on `"` or `<` and is an XSS risk. Fix: `htmlspecialchars(json_encode(...))` or `data-*` attributes. | `customer/dashboard.php:366`, `admin/dashboard.php:780,876` |
| P17 | Landing page has hard-coded marketing stats ("4.9 / 5.0", "100% Verified") and 6 hard-coded service cards | `index.php:98,110,128-206` |
| P18 | The technician signup form says `max="50"` for experience but the server allows 0–60 | `technician/signup.php:247` vs `:60` |
| P19 | The admin "Register New Admin" button links to `signup.php` directly | `admin/dashboard.php:425` |
| P20 | The admin request table truncates the cancel reason with `substr` (byte-based, breaks UTF-8 Arabic text) | `admin/dashboard.php:858` |

### 2.3 Code findings (CSS / UI), from reading `style.css` and `dashboard.css` in full

| ID | Finding | Fix (additive CSS only) |
|---|---|---|
| C1 | **The palette in the SRS and master prompt does not match the CSS.** Docs say Navy #123B65, Coral #FF7E47, Emerald #10B981, Amber #F59E0B, Ruby #EF4444. The CSS tokens are `--primary #123B65`, `--secondary #2563EB` (blue), `--accent #F59E0B` (amber), `--success #16A34A`, `--danger #DC2626`, `--info #0284C7`, `--warning #D97706`. Coral is not used anywhere. Emerald #10B981 appears only as inline styles in the dashboards. | **Keep the CSS as it is.** The SDD and SRS v2 document the real tokens, so documentation matches the implementation. |
| C2 | **`.badge-in_progress` and `.badge-cancelled` do not exist.** `status_badge_class()` returns them, so "In Progress" and "Cancelled" badges render unstyled. The SRS requires purple and red. | Add both badge classes, in purple and danger red. |
| C3 | **`.dashboard-table` does not exist.** The technician history and other-specialties tables use it, so they render as unstyled HTML tables. | Use the existing `.data-table` and `.data-table-wrapper` classes in those views. |
| C4 | No styles exist for per-field validation errors. | Add `.form-control.is-invalid` and `.field-error`. |
| C5 | No styles exist for a navigation menu in dashboards, and the notification dropdown is entirely inline-styled. | Add `.dash-nav*` (menu) and `.notif-*` classes, built from existing tokens. |
| C6 | `.mobile-nav-toggle` is defined, but no element in `index.php` uses it. Below 768px the landing nav disappears with no way to open it (NFR-2.3 responsiveness). | Add the toggle button and a small script. |
| C7 | Fonts load from Google Fonts via `@import`. NFR-3.2 says no external cloud dependencies, though there is a system-font fallback. | Keep it, and document it as an accepted deviation (graceful offline fallback). |
| C8 | Unused legacy classes (`.container`, `.role-card`, `.form-link`…) | Leave them; removing them adds no value. |

---

## 3. Key design decisions (please confirm or override)

| # | Decision | Rationale |
|---|---|---|
| D1 | **Keep the project root as the web root.** `index.php` becomes the front controller. `app/`, `config/`, `database/`, `tests/`, `vendor/`, `storage/` and `docs/` each get `Require all denied`. | Phase 1 URLs and `http://localhost/HomeFix/` keep working with no vhost changes. |
| D2 | **Old Phase 1 URLs become thin 301 redirect files.** For example, `customer/login.php` → `/HomeFix/customer/login`, `admin/signup.php` → `/HomeFix/admin/admins/new`, `user_select.php` → `/HomeFix/select-role`. | Nothing returns 404, and no logic is duplicated. |
| D3 | **Canonical categories:** Plumbing, Electrical, HVAC, Carpentry, Painting, Appliance Repair, General Maintenance, Locksmith. The migration maps the old long names to these. The landing-page service cards render from the DB. | A superset of the SRS and setup.sql lists that matches the landing links. One source of truth. Fixes P13 and P17. |
| D4 | **Photos:** max **3** per request, JPG/PNG/WebP, ≤ 5 MB each, checked with `finfo` MIME detection, random 32-hex filenames. The UI label becomes "up to 3". | Follows the master prompt (P14). |
| D5 | **`rating_avg` is NULL until the first review**, and the UI shows "New". **Hidden reviews stay in the aggregate** (SRS FR-4.5); they are only removed from the public list. | Fixes P15 and follows the SRS rule. |
| D6 | **Dashboards are split into pages.** The **dynamic menu** is a horizontal nav bar under the existing topbar, with 2-level dropdowns. Each page reuses the Phase 1 section markup and CSS classes. | A self-referencing menu needs real targets to be graded as one. The look of each section stays the same. |
| D7 | **Constant classes instead of enums** (`RequestStatus::PENDING`, `canTransition()`). | PHP 8.0. |
| D8 | **Login throttling table `login_attempts`.** 5 failures in 15 min lock that email+IP pair for 5 min. | Testable through a repository fake; survives a session reset. |
| D9 | **Phase 1 tables are kept.** The migration copies their rows into `users` and the profile tables, keyed by email, so it is idempotent. A mysqldump backup is taken first. | Hard rule: never drop data without asking. |
| D10 | **Runtime does not need Composer.** `app/bootstrap.php` registers a PSR-4 autoloader if `vendor/` is missing. | Simple fresh install and easier deployment. |
| D11 | **One generic login error:** "Invalid email or password." The suspended message is shown only after the password verifies. Emails are lowercased everywhere. | Fixes P9 and P10 without leaking which accounts exist. |
| D12 | **Phone uniqueness stays per role** (enforced in `UserService`, not as a DB UNIQUE). `users.phone` is NULL for admins. | Keeps the Phase 1 behaviour (P11). |
| D13 | **CSS changes are additive only**, in `dashboard.css` (C2, C4, C5) and `style.css` (C6). No existing rule changes. The palette is documented as built (C1). | Hard rule: preserve the visual design. |
| D14 | **No inline-JS string injection.** Views pass values through `data-*` attributes or `e(json_encode(...))`. Simulated `alert()` flows become real POST forms; `confirm()` and `prompt()` stay for UX only. | Fixes P16 and keeps the same interactions. |
| D15 | **Every document (SRS v2, SDD, Testing Document, Final Report) is written in Markdown in `docs/`** and exported with pandoc to `.docx` and `.pdf`, with diagram PNGs embedded. | One source per document, version-controlled, consistent formatting. |
| D16 *(added in checkpoint 2)* | **Email is unique per role in the database**: `UNIQUE(role_id, email)` on `users`, not a global UNIQUE. Each login page looks up by email + role. New registrations still require an email unused by any role, as in Phase 1 (`UserService`). | The real Phase 1 data has one email used by both a customer and a technician account. A global UNIQUE would drop one of them during migration. Same reasoning as D12. |
| D17 *(added in checkpoint 2)* | **Reference data is a migration, demo data is optional.** `002_reference_data.sql` adds the menu tree and a default admin (only if none exists); `seed.sql` adds the demo accounts and requests. Run everything with `php database/install.php [--seed]`. | A fresh install without demo data still has a working menu and an admin who can log in. |
| D18 *(added in checkpoint 4)* | **Request photos are served as static files** from `uploads/requests/` under random 128-bit names (unguessable links); `.htaccess` there blocks script execution. Business-rule refusals (editing an assigned request, accepting a closed one) throw `BusinessRuleException`, which the Kernel shows as a flash error on the previous page. Notifications are written directly by the services until checkpoint 7 moves them behind events. | Simple and safe enough for a course project; the event refactor is planned. |
| D19 *(added in checkpoint 6)* | **An admin may cancel a request that is already `in_progress`** (FR-4.5, policy violations such as unsafe work). The customer still can only cancel `pending` or `accepted` (FR-2.5). `RequestStatus::isAdminCancellable()` holds the rule; `ServiceRequestRepository::cancel()` takes the allowed source statuses. A reason of 5–500 characters is required and is sent to the customer and technicians. | Phase 1's admin table offered "Cancel Job" on every unfinished request; keeping the customer rule strict avoids cancelling work a technician has started. |
| D20 *(added in checkpoint 6)* | **Deletes are guarded, not cascaded.** A category is deleted only when no technician or request uses it (otherwise: disable). A menu item is deleted only when it has no sub-items. Admin accounts cannot be suspended from the admin pages. Revoke, suspend and hide take an optional reason; every admin action writes one `audit_logs` row (`AuditService`). | No admin click can silently remove history or lock every admin out. |
| D21 *(added in checkpoint 6)* | **Menu Manager tree rules:** a parent must not be the item or one of its descendants (`MenuService::wouldCreateCycle`), must belong to the same role or be shared (`role_id` NULL), and the tree is at most 3 levels deep (`MenuManagerService::MAX_LEVELS`). Admin controllers live in `App\Controllers\Admin` and extend an abstract `AdminController`. Reason forms open as inline table rows instead of `prompt()` (D14). | Keeps the self-referencing table a valid tree that every role's menu can render. |
| D22 *(added in checkpoint 7)* | **Observer wiring:** services no longer write notifications or audit rows. They dispatch a domain event (`App\Events\*`) through `EventDispatcher`; `NotifyPartiesListener` stores the event's `notices()` (events implementing `NotifiesUsers`) and `WriteAuditLogListener` stores `auditEntry()` (every `AdminEvent`). Events are dispatched after the change is saved. In production a failing listener is logged to `storage/logs/app.log` and never turns a saved action into an error page; in tests the dispatcher rethrows. A technician signup (`TechnicianRegistered`) notifies every active admin. This replaces the temporary direct calls of D18. | One place decides who is told and what is audited; services stay testable and new reactions (e.g. e-mail) are a new listener, not a change to every service. |
| D23 *(added in checkpoint 7)* | **Notifications (FR-5.1):** clicking a notification is a POST to `/notifications/{id}/open`, which marks it read and redirects only to an internal path (`NotificationService::safeLink`, so a stored link can never become an open redirect). `/notifications` lists the full history (20 per page). The bell badge refreshes every 60 s from `/notifications/unread-count` while the tab is visible. The landing page cards, quick tags, footer links and hero figures are read from `categories`, `technician_profiles` and `reviews`; the inline landing script moved to `js/home.js` (D14). | State changes stay off GET; no fake figures remain on the public page. |
| D24 *(added in checkpoint 8)* | **Code style is checked by `tools/style-check.php` (`composer style`)** instead of downloading PHP_CodeSniffer. It fails on PSR-12 errors (strict_types header, PSR-4 namespace/file, one class per file, LF, indentation, trailing spaces, lowercase constants, `elseif`, control-keyword spacing, brace placement, member visibility). Lines over 120 characters are reported as warnings, as in PSR-12's soft limit: code lines were split, but long user-facing messages, SQL strings and SVG paths stay on one line so they can be searched. | Repeatable check with no extra dependency; matches PSR-12's MUST rules. |
| D25 *(added in checkpoint 8)* | **Security hardening:** every PHP page sends a Content-Security-Policy (`script-src 'self'`, no inline JS; inline styles and Google Fonts allowed for the Phase 1 markup); `.htaccess` also blocks `tools/`. Photo uploads must pass finfo **and** `getimagesize` with the same type and at most 8000 × 8000 px; `uploads/requests/.htaccess` serves only `<32 hex>.jpg/png/webp` files with `nosniff` and a sandbox CSP, and never runs PHP. A POST larger than `post_max_size` shows "upload too large" instead of a CSRF error. `tools/security-smoke.php` (live checks) and `tools/crawl.php` (every reachable page per role under `E_ALL`) are the evidence. GD is not enabled in XAMPP, so photos are not re-encoded (EXIF stays). | Defence in depth without changing the Phase 1 look. |
| D26 *(added in checkpoint 10)* | **System test cases run over real HTTP against a throw-away copy.** `tools/system-tests.php` behaves like a browser (reads the CSRF token and the form's hidden fields, posts, follows the redirect) and checks both the page and the database. Because it creates and changes data, it runs only against a separate install (a git worktree served at `/HomeFix_systest` with its own `.env` and a database such as `homefix_systest_clean`) and refuses `homefix_db`. Unique e-mails per run mean the database never has to be emptied. | Repeatable, honest "actual result" columns for the Testing Document without touching the real data, and no new test framework (Composer dev tools stay PHPUnit only). |
| D27 *(added after checkpoint 12)* | **Refactoring to match the course lectures.** `UserFactory` becomes a real Factory Method (abstract creator + `CustomerFactory`, `TechnicianFactory`, `AdminFactory`, product interface `UserProfile`); a `ServiceRequestBuilder` (Builder) replaces the 18-argument constructor call; the duplicated `nullable()` helper moves to `App\Support\Text`; `MenuManagerService::validate()` is split into three methods; the long methods `SqlScript::split()`, `RequestService::update()`, `TechnicianService::submitOffer()`, `ReviewService::submit()`, `ModerationService::cancelRequest()` and `UserService::updateProfile()` are shortened with Extract Function; status strings use `RequestStatus` constants. Behaviour is unchanged; the full PHPUnit suite is the regression test. |

---

## 4. Architecture

```
Browser ──► .htaccess (rewrite) ──► index.php (Front Controller)
                                       │
                         app/bootstrap.php: config, autoload, session, error handler
                                       │
                                    Router ── matches Route ──► Middleware pipeline
                                       │                       (Auth → Role → ActiveUser → Csrf)
                                       ▼
                                  Controller (thin: read Request, validate, call Service, return View/Redirect)
                                       │
                                    Service (business rules, transactions, dispatches domain events)
                                       │                    │
                                Repository interfaces    EventDispatcher ──► Listeners
                                       │                    (Notification, AuditLog)
                                PDO repositories
                                       │
                                Database (Singleton PDO) ──► MariaDB homefix_db
```

### 4.1 Folder layout (target)

```
HomeFix/
├── index.php                  Front controller
├── .htaccess                  Rewrite to index.php; deny dotfiles; security headers
├── composer.json              PSR-4 "App\\" => "app/"; phpunit/phpunit ^9.6 (dev); "test" script
├── app/
│   ├── bootstrap.php          Autoload fallback, config, error handling, session start
│   ├── helpers.php            e(), url(), asset(), old(), csrf_field(), status_label(), status_badge()
│   ├── Core/                  Router, Route, Request, Response, RedirectResponse, Controller (abstract),
│   │                          Model (abstract), View, Session, Csrf, Validator, ValidationException,
│   │                          Database (Singleton), Config, Flash, HttpException
│   ├── Domain/                RequestStatus, OfferStatus, Urgency, RoleName (constant classes)
│   ├── Models/                User, Role, CustomerProfile, TechnicianProfile, Category, ServiceRequest,
│   │                          RequestAttachment, Offer, Review, Notification, MenuItem, AuditLog
│   ├── Repositories/
│   │   ├── Contracts/         One interface per aggregate
│   │   └── Pdo/               PDO implementations
│   ├── Services/              AuthService, UserService, RequestService, OfferService, ReviewService,
│   │                          CategoryService, StatsService, MenuService, NotificationService,
│   │                          AuditService, UploadService, LoginThrottle
│   ├── Sorting/               OfferSortStrategy (interface), PriceSortStrategy, RatingSortStrategy,
│   │                          EtaSortStrategy, OfferSorter (context)
│   ├── Events/                EventDispatcher, DomainEvent, OfferSubmitted, OfferAccepted, RequestCancelled,
│   │                          JobStarted, JobCompleted, TechnicianVerified, UserStatusChanged, ReviewModerated
│   ├── Listeners/             NotifyPartiesListener, WriteAuditLogListener
│   ├── Factories/             UserFactory (abstract), CustomerFactory, TechnicianFactory, AdminFactory
│   ├── Middleware/            MiddlewareInterface, AuthMiddleware, RoleMiddleware, GuestMiddleware,
│   │                          CsrfMiddleware, ActiveUserMiddleware
│   ├── Controllers/           HomeController, AuthController, CustomerController, TechnicianController,
│   │                          AdminController, ServiceRequestController, OfferController, ReviewController,
│   │                          CategoryController, MenuController, NotificationController, ProfileController,
│   │                          UserAdminController
│   └── Views/
│       ├── layouts/           public.php, auth.php, dashboard.php (topbar + dynamic menu + flash)
│       ├── partials/          flash, status-badge, request-card, offer-card, stars, notifications,
│       │                      menu (recursive), field-error, pagination, empty-state
│       └── home/ auth/ customer/ technician/ admin/ profile/ errors/
├── config/                    app.php, database.php (reads .env / config/local.php), routes.php, events.php
├── database/                  schema.sql, seed.sql, migrations/001_phase1_to_phase2.sql, install.php (CLI)
├── customer/ technician/ admin/   301 redirect shims for Phase 1 URLs (D2)
├── user_select.php            301 redirect shim
├── css/ images/ uploads/      Existing assets at the same paths (additive CSS only, D13)
├── storage/logs/              Error log (git-ignored)
├── tests/                     bootstrap.php, Unit/, Fakes/ (in-memory repositories)
├── docs/                      PHASE2_PLAN.md, SRS_v2.md, SDD.md, TESTING.md, FINAL_REPORT.md,
│                              TRACEABILITY.md, DEMO_SCRIPT.md, diagrams/, screenshots/, test-results/
└── README.md
```

### 4.2 Layer rules

- **Controllers** contain no SQL. They validate with `Validator`, call one service method, and follow Post/Redirect/Get with flash messages.
- **Views** receive plain data, escape everything with `e()`, and contain no SQL or business rules.
- **Services** own the rules and run multi-step writes inside `Database::transaction()`.
- **Every user-facing query is scoped to the owner** (e.g. `findForCustomer($id, $customerId)`), which prevents IDOR.

---

## 5. Data design (target schema)

All tables are InnoDB and `utf8mb4_unicode_ci`. There is an index on every FK and every `status` column.

| Table | Key columns / constraints |
|---|---|
| `roles` | id, name UNIQUE (`customer`, `technician`, `admin`) |
| `users` | id, role_id FK, full_name VARCHAR(100), email VARCHAR(191) UNIQUE, phone VARCHAR(20) NULL, password VARCHAR(255), status ENUM(active,suspended), created_at, updated_at |
| `customer_profiles` | user_id PK/FK CASCADE, address VARCHAR(255), district VARCHAR(100) |
| `technician_profiles` | user_id PK/FK, category_id FK RESTRICT, service_area, experience_years TINYINT CHECK 0–60, bio TEXT (≤ 1000 chars), is_verified, verified_by FK NULL SET NULL, verified_at, rating_avg DECIMAL(3,2) NULL, rating_count, completed_jobs |
| `categories` | id, name VARCHAR(100) UNIQUE, description VARCHAR(255), is_active, created_at |
| `service_requests` | id, customer_id FK, category_id FK, assigned_technician_id FK NULL, accepted_offer_id FK NULL, title VARCHAR(150), description TEXT (≥ 20 chars), urgency ENUM(Emergency, Today, Within 3 days, Flexible), preferred_time, budget_egp DECIMAL(10,2) NULL (0–100000), district, location_details, status ENUM(pending, accepted, in_progress, completed, cancelled, expired), final_price, cancel_reason, cancelled_by FK NULL, created_at, updated_at, completed_at |
| `request_attachments` | id, request_id FK CASCADE, file_path, mime, size_bytes, created_at |
| `offers` | id, request_id FK CASCADE, technician_id FK, price_egp (1–100000), eta_or_duration VARCHAR(100), includes_materials, note VARCHAR(300), status ENUM(pending, accepted, rejected, withdrawn), created_at, updated_at, **UNIQUE(request_id, technician_id)** |
| `reviews` | id, request_id FK **UNIQUE**, customer_id FK, technician_id FK, rating TINYINT CHECK 1–5, comment, is_hidden, hidden_by FK NULL, created_at, updated_at |
| `notifications` | id, user_id FK CASCADE, message, link, is_read, created_at; INDEX(user_id, is_read) |
| `menu_items` | id, **parent_id FK → menu_items.id NULL CASCADE (self reference)**, role_id FK NULL (NULL = all roles), label, route, icon, sort_order, is_active |
| `audit_logs` | id, admin_id FK, action, target_type, target_id, reason, created_at |
| `login_attempts` | id, email, ip_address, attempted_at; INDEX(email, ip_address, attempted_at) |

The field limits above match the existing form rules: title max 150, description min 20, note max 300, ETA max 100, budget 0–100000, experience 0–60, bio max 1000, name 2–100.

**Seed (`seed.sql`), reusing the Phase 1 mock names and texts:**
- 1 admin (`admin@homefix.com` / `Admin@1234`)
- 4 verified technicians (Plumbing, Electrical, HVAC, Carpentry), 1 pending (Appliance Repair), 1 suspended (Painting)
- 4 customers, 1 of them suspended
- About 12 requests covering every status, with offers, reviews (1 hidden), notifications and audit entries
- The full menu tree for all 3 roles

All demo passwords pass the strength rule and are listed in the README.

**Migration `001_phase1_to_phase2.sql`:**
1. Creates the new tables if they don't exist.
2. Adds columns to `categories`.
3. Inserts canonical categories and maps old specialty strings to them.
4. Copies `admins`, `customers` and `technicians` rows into `users` plus profiles, with `INSERT … SELECT … WHERE NOT EXISTS (same email)`. Bcrypt hashes are copied unchanged, so Phase 1 accounts keep logging in.

It is safe to re-run, and the Phase 1 tables stay untouched.

---

## 6. Functional scope (FR → CRUD)

The FR numbers follow the Phase 1 SRS. New IDs are marked **(new)** and will be added to SRS v2.0.

| FR | Behaviour | CRUD |
|---|---|---|
| FR-1.1–1.3 | Signup and login for 3 roles through one `AuthService`. Admin creation is admin-only. | C, R |
| FR-1.4 | Auth, Role and ActiveUser middleware on every protected route. A customer opening `/admin/*` gets 403. | — |
| FR-1.5 | Logout destroys the session **and expires the cookie** (P6) | — |
| FR-1.6 **(new)** | Login throttling (D8), generic error message (D11) | C, R |
| FR-1.7 **(new)** | View and edit own profile; change password (all roles) | R, U |
| FR-2.1 | Create a request with all existing fields + up to 3 photos. **Edit while `pending`** (new). | C, U |
| FR-2.2 | Request history, status badges, instant search, real stats | R |
| FR-2.3 | List offers; sort by price/rating/ETA (Strategy, `?sort=`). Accept in one transaction: request → accepted, technician assigned, final_price set, other offers → rejected, notifications sent. | R, U |
| FR-2.5 **(new)** | Customer cancels own request while `pending` or `accepted` | U |
| FR-2.4 | Review own completed request, once; edit own review; recalculate `rating_avg` | C, R, U |
| FR-3.1 | Feed of `pending` requests in own specialty with an optional `?area=` filter; other specialties shown read-only | R |
| FR-3.2 | Create, edit or withdraw own offer while `pending`. "Accept customer budget" = an offer at `budget_egp`. **Unverified or suspended technicians are blocked server-side.** | C, U, D (soft) |
| FR-3.3 | Start Job (accepted → in_progress) and Mark Completed (in_progress → completed), by the assigned technician only. Customer contact is shown only after assignment. | U |
| FR-3.4 | Real verification badge, rating, completed jobs, received reviews (hidden ones excluded) | R |
| FR-4.1 | KPIs from the DB | R |
| FR-4.2 | Verify / revoke a technician (`verified_by`, `verified_at`, notification, audit) | U |
| FR-4.3 | Suspend / reactivate customers and technicians. Already-logged-in users are kicked out on their next request. | U |
| FR-4.4 | Categories: create, list with supply counts, rename, enable/disable, delete only when unused | C, R, U, D |
| FR-4.5 | Cancel any request with a required reason (audit + notify both parties). Hide / restore reviews (audit). | U |
| FR-4.6 **(new)** | Menu manager: CRUD on `menu_items`, including choosing a parent and reordering, with cycle prevention | C, R, U, D |
| FR-4.7 **(new)** | Audit log viewer | R |
| FR-5.1 **(new)** | Notifications dropdown reads real data; mark one or all as read | R, U |

---

## 7. Routes and dynamic menu

### 7.1 Route map

**Public**
- `GET /` (landing; categories from the DB)
- `GET /select-role`
- `GET|POST /{customer|technician|admin}/login`
- `GET|POST /customer/signup`, `GET|POST /technician/signup`
- `POST /logout`

**Customer**
- `GET /customer/dashboard`
- `GET /customer/requests`
- `GET /customer/requests/new`, `POST /customer/requests`
- `GET /customer/requests/{id}` (`?sort=price|rating|eta`)
- `GET /customer/requests/{id}/edit`, `POST /customer/requests/{id}/update`
- `POST /customer/requests/{id}/cancel`
- `POST /customer/offers/{id}/accept`
- `POST /customer/requests/{id}/review`, `POST /customer/reviews/{id}/update`

**Technician**
- `GET /technician/dashboard`
- `GET /technician/requests` (`?area=`), `GET /technician/requests/other`
- `POST /technician/requests/{id}/offers`
- `POST /technician/offers/{id}/update`, `POST /technician/offers/{id}/withdraw`
- `GET /technician/offers`, `GET /technician/jobs`
- `POST /technician/jobs/{id}/start`, `POST /technician/jobs/{id}/complete`
- `GET /technician/reviews`

**Admin**
- `GET /admin/dashboard`
- `GET /admin/technicians`, `POST /admin/technicians/{id}/verify|revoke`
- `GET /admin/customers`, `POST /admin/users/{id}/suspend|reactivate`
- `GET|POST /admin/categories`, `POST /admin/categories/{id}/update|toggle|delete`
- `GET /admin/requests`, `POST /admin/requests/{id}/cancel`
- `GET /admin/reviews`, `POST /admin/reviews/{id}/hide|restore`
- `GET|POST /admin/menu`, `POST /admin/menu/{id}/update|delete|move`
- `GET /admin/audit-log`
- `GET /admin/admins`, `GET|POST /admin/admins/new`

**All authenticated users**
- `GET|POST /profile`, `POST /profile/password`
- `POST /notifications/{id}/read`, `POST /notifications/read-all`

### 7.2 Menu tree (seeded in `menu_items`, editable by admin)

```
Customer                     Technician                    Admin
├─ Dashboard                 ├─ Dashboard                  ├─ Overview
├─ Requests                  ├─ Find Work                  ├─ People
│  ├─ New Request            │  ├─ My Specialty            │  ├─ Technicians
│  └─ My Requests            │  └─ Other Specialties       │  ├─ Customers
└─ Account                   ├─ My Work                    │  └─ Administrators
   └─ Profile                │  ├─ My Offers               ├─ Marketplace
                             │  ├─ Active Jobs             │  ├─ Requests
                             │  └─ Reviews                 │  └─ Reviews
                             └─ Account → Profile          ├─ Settings
                                                           │  ├─ Categories
                                                           │  ├─ Menu Manager
                                                           │  └─ Audit Log
                                                           └─ Account → Profile
```

**How the menu is built:**
- `MenuService::buildTree(array $flatRows): array` is a pure recursive function, so it is unit-tested.
- `MenuService::forRole()` filters by role and `is_active`.
- The active item and its ancestors are highlighted from the current route.
- An item cannot be moved under its own descendant.

---

## 8. Rubric → evidence map

### 8.1 SDD document (25 marks): `docs/SDD.md` (IEEE 1016 structure)

| Row | Weight | Evidence |
|---|---|---|
| Design viewpoints | 10 | **Context diagram**; **use case diagrams** (one per role); **architecture diagram** (layers + middleware + core); **class diagram** (real classes, patterns highlighted); **sequence diagrams**: login with role check, create request with attachments, submit offer, accept offer (transaction + observer), complete job + review, admin verifies technician, dynamic menu render; **state diagram** for the request lifecycle. Mermaid sources in `docs/diagrams/*.mmd` + PNG exports. |
| Data design | 5 | ERD (`erDiagram`); data dictionary for every table and column (type, null, default, constraint, description); relationship and cardinality explanation; normalisation notes (3NF); the self-referencing `menu_items` explained; migration strategy from Phase 1 |
| User interface design | 5 | Screen inventory (every route → view file); navigation map per role; a screenshot of every real page; design system as built (real CSS tokens, C1); validation and error UX; responsive behaviour |
| Project plan & task distribution | 5 | Mermaid Gantt (Week 1, 18 Sep 2025 → Week 15, 25 Dec 2025 per the course plan); task-to-member table for **5 members** (Project Plan docx); milestone table |

### 8.2 Implementation (50 marks)

| Row | Evidence |
|---|---|
| Automated unit tests | PHPUnit 9.6, `composer test`, ≥ 60 tests, in-memory fakes; results in `docs/test-results/` and in the Testing Document |
| MVC | `app/Controllers`, `app/Models`, `app/Views` + Services/Repositories |
| Data validation | `App\Core\Validator` rules: required, email, egyptian_phone, min, max, between, numeric, integer, in, unique, password_strength, same, file_image, file_max. Old input + per-field errors (C4), HTML5 attributes aligned with the server rules (P18). |
| Conforms with design | Diagrams use real class, method and table names; `TRACEABILITY.md` maps FR → route → controller@method → service → test → manual TC-ID |
| Clean code | PSR-12, `declare(strict_types=1)`, type hints everywhere, partials, no mock arrays, no inline-JS injection (D14) |
| CRUD | §6 table |
| OOP | Abstract `Controller` and `Model`; interfaces; encapsulation; polymorphic strategies and repositories |
| Design patterns (≥ 2) | **Singleton** (`Database`), **Repository**, **Strategy** (offer sorting), **Observer** (events → listeners), **Factory Method** (`UserFactory` + 3 creators), **Builder** (`ServiceRequestBuilder`). MVC and Front Controller are listed as architectural patterns, not counted. |
| Dynamic menu (self reference) | `menu_items.parent_id`, `MenuService::buildTree`, recursive `partials/menu.php`, admin Menu Manager |
| Authentication (roles) | `users` + `roles`, one `AuthService`, 3 portals, middleware stack, bcrypt, `session_regenerate_id`, httponly + SameSite cookies, throttling, generic errors |

---

## 9. Bonus items (only the ones the team selects)

| Bonus | Plan |
|---|---|
| HTTPS support | Self-signed certificate for `localhost`, configure `httpd-ssl.conf`, HTTPS redirect + HSTS in `.htaccess`, `secure` cookie flag on HTTPS. Steps documented in the README. |
| Project deployment | Free PHP+MySQL host, or `Dockerfile` + `docker-compose.yml` (Apache/PHP 8.0/MariaDB). Live URL or run command documented. |
| Machine learning for AI | Naive Bayes "suggested category" from title + description, and/or a linear-regression "typical price range", in pure PHP. Training script, held-out accuracy, unit tests. |
| Product Owner Feedback | `docs/PRODUCT_OWNER_FEEDBACK.md` (item, decision, change, commit) + an admin feedback log page |

---

## 10. Checkpoints

Each checkpoint follows the same routine:
1. `composer test` is green.
2. Click-through at `http://localhost/HomeFix/`.
3. `git commit`.
4. Short status report.

| # | Checkpoint | Exit criteria |
|---|---|---|
| 0 | Discovery & plan | ✅ This document; `phase1-final` tag |
| 1 | Foundation | composer.json, autoload, Core, front controller, router, `.htaccess`, Database singleton, layouts; landing + role select through MVC; P1–P3 fixed; legacy shims (D2); C2, C3, C6 CSS fixes |
| 2 | Schema & migration | mysqldump backup of the current `homefix_db`; `schema.sql`, `seed.sql`, migration, `install.php`; Phase 1 accounts still log in |
| 3 | Auth & roles | AuthService, middleware, 3 logins, 2 signups, admin creation, logout + cookie, throttling, generic errors, profile/password, dynamic menu in the layout; tests |
| 4 | Customer module | FR-2.1–2.5, uploads, accept-offer transaction; tests |
| 5 | Technician module | FR-3.1–3.4; tests |
| 6 | Admin module | FR-4.1–4.7; tests |
| 7 | Events & integration | Observer wiring, live notifications (FR-5.1); `grep` proves no `$mock_`, "Simulated" or "Phase 1 Demo" strings remain |
| 8 | Quality pass | PSR-12, XSS/CSRF/IDOR review, upload hardening, `E_ALL` clean, responsive check against `phase1-final` screenshots |
| 9 | **SDD** | `docs/SDD.md`, diagrams (`.mmd` + `.png`), screenshots of every page, `TRACEABILITY.md`, README |
| 10 | **SRS v2.0 + Testing Document** | `docs/SRS_v2.md` with all Phase 1 rubric sections (§1.1); `docs/TESTING.md` with the test plan, unit inventory, manual/validation/security test cases executed with actual results, defect log (§1.2) |
| 11 | Bonus | Selected items only. **Skipped:** the team chose no bonus items (deployment, HTTPS, ML and product-owner feedback are optional). |
| 12 | **Final Report + final verification** | `docs/FINAL_REPORT.md` (§1.3), `DEMO_SCRIPT.md`; fresh install on an empty DB; full test run; 3-role demo; all docs exported to `.docx` + `.pdf`; tag `phase2-final` |

---

## 11. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Existing `homefix_db` data | mysqldump backup before Checkpoint 2; additive, idempotent migration; old tables never auto-dropped |
| PHP 8.0 lacks enums/readonly | Constant classes + private properties (D7) |
| Composer download blocked | The runtime does not need Composer (D10) |
| Mermaid CLI needs headless Chromium | Fallback: open the diagram in Google Chrome and save a screenshot as PNG |
| Clean-URL rewrite unavailable on a grader's machine | `url()` falls back to `index.php?route=…` automatically |
| Visual regressions from splitting dashboards | Same markup blocks and classes; screenshot comparison against `phase1-final` in Checkpoint 8 |
| Documents drift from the code | Docs are written after the code (Checkpoints 9–12) from real class and table names; TRACEABILITY links each FR to code and tests |
| Unverified team information in the docs | Team names, roles and dates are taken only from team input (§12), never invented |

---

## 12. Inputs needed from the team

1. **The 5 team members and their roles** (the Project Plan docx says 5; the regulation allows 4–5). These feed the SDD task distribution, the Final Report contributions, and the Gantt chart.
2. **The real Phase 2 discussion date.** The course plan says Week 15, 25 Dec 2025.
3. **Bonus items to attempt:** HTTPS, Deployment, ML, Product Owner Feedback.
4. **Permission to download:**
   - `composer.phar` (~3 MB) + PHPUnit 9.6
   - mermaid-cli via npx (~150 MB including Chromium)
   - pandoc via winget
5. **Start Apache and MySQL** in XAMPP.
6. **Approve or override decisions D1–D15.**
