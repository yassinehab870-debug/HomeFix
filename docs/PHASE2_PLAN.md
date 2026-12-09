# HomeFix — Phase 2 Implementation Plan

**Status:** Draft for team approval (Checkpoint 0)
**Baseline:** git tag `phase1-final` (commit `f8ad496`), the untouched Phase 1 prototype
**Sources:** `SRS_Document.md` (Phase 1 SRS), `Project_Regulation.pdf` (Phase 2 rubric), `Project Plan (1).docx` (course timeline), the Phase 2 master prompt

---

## 1. Discovery summary

### 1.1 Environment (checked 2026-12-09)

| Item | Finding | Consequence |
|---|---|---|
| PHP CLI | **8.0.30** (`C:\xampp\php\php.exe`), with PDO, pdo_mysql, pdo_sqlite, mbstring, fileinfo, openssl, zip | **PHPUnit 9.6** (PHPUnit 10+ needs PHP 8.1). No native `enum` or `readonly` (both 8.1), so we use class constants and private properties with getters. |
| Database | **MariaDB 10.4.32**. `homefix_db` already exists in the data dir. | Use `ADD COLUMN IF NOT EXISTS` and `CHECK` constraints (both supported). Migration must be additive, because Phase 1 rows exist. |
| MySQL / Apache | **Both stopped.** `http://localhost/HomeFix/` gives no response; MySQL refuses connection on 3306. | **Team action:** start Apache and MySQL in the XAMPP Control Panel before Checkpoint 1. |
| mod_rewrite | `LoadModule rewrite_module` enabled; `AllowOverride All` on htdocs | Clean URLs via `.htaccess` will work. A `?route=` fallback is kept anyway. |
| mod_ssl | Loaded (`httpd-ssl.conf` include present) | HTTPS bonus is feasible locally. |
| Composer | **Not installed** | Download `composer.phar` into the project (git-ignored). It is used only for PSR-4 autoload and PHPUnit. The app also has its own fallback autoloader, so it runs without `vendor/`. |
| git | 2.54 present. Repo initialised, Phase 1 committed and tagged `phase1-final`. | Done. |
| Node / npx | Node 24, npm 11 | Mermaid diagrams export with `npx @mermaid-js/mermaid-cli`. The first run downloads Chromium (~150 MB). |
| pandoc | **Not installed** | Needed only for SDD export (Checkpoint 9). Install command: `winget install --id JohnMacFarlane.Pandoc -e` |

### 1.2 Codebase findings (beyond the 4 known defects)

1. **Phase 1 identity model:** 3 separate tables (`customers`, `technicians`, `admins`) and 3 session keys (`customer_id`, `technician_id`, `admin_id`). Signup code repeats the cross-table email-uniqueness check in 3 files.
2. **Logout bug:** the dashboards call `session_destroy()` but never expire the session cookie, so FR-1.5 is only half met.
3. **Suspended accounts:** only the technician dashboard re-checks suspension per request. A suspended customer stays logged in.
4. **Admin login** has no suspension concept. Admins are not in a status-bearing table.
5. **Category names disagree in 4 places:**
   - `setup.sql`: Plumbing, Electrical, HVAC, Carpentry, Painting, General Maintenance
   - SRS FR-2.1: Plumbing, Electrical, HVAC, Carpentry, Painting, Appliance Repair
   - Admin mock data: "HVAC & AC Repair", "Carpentry & Furniture", "Painting & Finishing", Appliance Repair, Locksmith & Security
   - Landing page links: Plumbing, Electrical, HVAC, Painting, Carpentry
6. **`technicians.specialty` is free text**, not a foreign key, so renaming a category would orphan technicians.
7. **Photo limit disagrees:** the UI says "up to 5" and the master prompt says "up to 3".
8. **`rating_avg` defaults to 5.00** for brand-new technicians. This shows an unearned perfect rating.
9. **Inline `onclick` handlers and inline styles** are used widely. We keep them visually, and move repeated blocks into partials.
10. **Defects 1–4 from the prompt are confirmed:** the stray `s` is at `user_select.php:27`; the missing `notifications` table is referenced from `config/security.php:96-130`; schema/SRS drift as above; the monolithic pages are 464, 623 and 1014 lines.

---

## 2. Key design decisions (please confirm or override)

| # | Decision | Rationale |
|---|---|---|
| D1 | **Keep the project root as the web root** (no `public/`). `index.php` becomes the front controller. Every non-public folder (`app/`, `config/`, `database/`, `tests/`, `vendor/`, `storage/`, `docs/`) gets an `.htaccess` with `Require all denied`. | Phase 1 URLs (`customer/login.php`…) and the existing XAMPP URL `http://localhost/HomeFix/` must keep working without any vhost changes. |
| D2 | **Old Phase 1 URLs become thin 301-redirect files.** For example, `customer/login.php` redirects to `/HomeFix/customer/login`, and `admin/signup.php` redirects to `/HomeFix/admin/admins/new`. | Nothing the instructors saw in Phase 1 returns 404. There is also no duplicated logic. |
| D3 | **Canonical categories:** Plumbing, Electrical, HVAC, Carpentry, Painting, Appliance Repair, General Maintenance, Locksmith. The migration maps the long mock names (e.g. "HVAC & AC Repair") to these. | This is a superset of the SRS and `setup.sql` lists, and it matches the landing-page links. It is now one source of truth: `database/schema.sql` plus `seed.sql`. |
| D4 | **Photos:** max **3** per request, JPG/PNG/WebP, ≤ 5 MB each, MIME checked with `finfo`, random 32-hex filenames in `uploads/requests/`. The UI label changes to "up to 3". | Follows the master prompt. Fewer files are easier to demo and moderate. |
| D5 | **`rating_avg` is NULL until the first review.** The UI shows "New" instead of stars. Hidden reviews **stay in the aggregate** (SRS FR-4.5); they are only excluded from the public review list. | Avoids fake 5.0 ratings and follows the SRS rule exactly. |
| D6 | **Dashboards are split into pages** (e.g. Customer → Requests → New Request / My Requests). Each page reuses the same Phase 1 sections, cards and CSS. The **dynamic menu** is a horizontal nav bar under the existing topbar, with 2-level dropdowns, styled with existing CSS variables. All new CSS is additive in `dashboard.css`. | The rubric needs a self-referencing menu with real targets. Single-page anchors would make the menu cosmetic. The look of each section stays as in Phase 1. |
| D7 | **Domain constants instead of enums:** `RequestStatus::PENDING` and similar, plus `RequestStatus::canTransition($from, $to)`. | PHP 8.0 has no native enums. A single class still gives one source of truth for the state machine. |
| D8 | **Login throttling table `login_attempts`** (email, ip, attempted_at). 5 failures in 15 min lock that email+IP pair for 5 min. | Persisted throttling survives a session reset. The repository interface makes it testable with a fake. |
| D9 | **Phase 1 tables are kept, not dropped.** The migration copies their rows into `users` and the profile tables, keyed by email, so it is idempotent. The old tables can be dropped manually after sign-off; the README will say so. | Follows the hard rule: never drop or empty existing data without asking. |
| D10 | **Runtime needs no Composer.** `app/bootstrap.php` registers a PSR-4 autoloader if `vendor/autoload.php` is missing. | Fresh install from README stays simple, and deployment to free hosts that lack Composer works. |

---

## 3. Architecture

```
Browser ──► .htaccess (rewrite) ──► index.php (Front Controller)
                                       │
                         app/bootstrap.php: config, autoload, session, error handler
                                       │
                                    Router ── matches Route ──► Middleware pipeline
                                       │                       (Auth → Role → ActiveUser → Csrf)
                                       ▼
                                  Controller (thin: read Request, call Service, return View/Redirect)
                                       │
                                    Service (business rules, transactions, dispatches domain events)
                                       │                    │
                                Repository interfaces    EventDispatcher ──► Listeners
                                       │                    (Notification, AuditLog)
                                PDO repositories
                                       │
                                Database (Singleton PDO) ──► MariaDB homefix_db
```

### 3.1 Folder layout (target)

```
HomeFix/
├── index.php                  Front controller
├── .htaccess                  Rewrite to index.php; deny dotfiles; security headers
├── composer.json              PSR-4 "App\\" => "app/"; phpunit/phpunit ^9.6 (dev); "test" script
├── app/
│   ├── bootstrap.php          Autoload fallback, config, error handling, session start
│   ├── helpers.php            e(), url(), asset(), old(), csrf_field(), status_label()...
│   ├── Core/                  Router, Route, Request, Response, RedirectResponse, Controller (abstract),
│   │                          Model (abstract), View, Session, Csrf, Validator, ValidationException,
│   │                          Database (Singleton), Config, Flash, HttpException
│   ├── Domain/                RequestStatus, OfferStatus, Urgency, RoleName (constant classes)
│   ├── Models/                User, Role, CustomerProfile, TechnicianProfile, Category, ServiceRequest,
│   │                          RequestAttachment, Offer, Review, Notification, MenuItem, AuditLog
│   ├── Repositories/
│   │   ├── Contracts/         UserRepositoryInterface, ServiceRequestRepositoryInterface, ... (one per aggregate)
│   │   └── Pdo/               PdoUserRepository, PdoServiceRequestRepository, ...
│   ├── Services/              AuthService, UserService, RequestService, OfferService, ReviewService,
│   │                          CategoryService, StatsService, MenuService, NotificationService,
│   │                          AuditService, UploadService, LoginThrottle
│   ├── Sorting/               OfferSortStrategy (interface), PriceSortStrategy, RatingSortStrategy,
│   │                          EtaSortStrategy, OfferSorter (context)
│   ├── Events/                EventDispatcher, DomainEvent, OfferAccepted, OfferSubmitted, RequestCancelled,
│   │                          JobStarted, JobCompleted, TechnicianVerified, UserStatusChanged, ReviewModerated
│   ├── Listeners/             NotifyPartiesListener, WriteAuditLogListener
│   ├── Factories/             UserFactory, RepositoryFactory/Container
│   ├── Middleware/            MiddlewareInterface, AuthMiddleware, RoleMiddleware, GuestMiddleware,
│   │                          CsrfMiddleware, ActiveUserMiddleware (suspension kick-out)
│   ├── Controllers/           HomeController, AuthController, CustomerController, TechnicianController,
│   │                          AdminController, ServiceRequestController, OfferController, ReviewController,
│   │                          CategoryController, MenuController, NotificationController, ProfileController,
│   │                          UserAdminController, LegacyController
│   └── Views/
│       ├── layouts/           auth.php, dashboard.php (topbar + dynamic menu + flash), public.php
│       ├── partials/          flash, status-badge, request-card, offer-card, stars, notifications,
│       │                      menu (recursive), form-errors, pagination, empty-state
│       └── home/ auth/ customer/ technician/ admin/ profile/ errors/
├── config/                    app.php, database.php (reads .env / config/local.php), routes.php, events.php
├── database/                  schema.sql, seed.sql, migrations/001_phase1_to_phase2.sql, install.php (CLI)
├── customer/ technician/ admin/   Thin 301 redirect shims for Phase 1 URLs (D2)
├── user_select.php            301 redirect shim to /select-role
├── css/ images/ uploads/      Existing assets kept at the same paths
├── storage/logs/              Error log (git-ignored)
├── tests/                     bootstrap.php, Unit/, Fakes/ (in-memory repositories)
├── docs/                      SDD.md, diagrams/, screenshots/, TRACEABILITY.md, PHASE2_PLAN.md
└── README.md
```

### 3.2 Request handling rules

- **Controllers** never contain SQL; they validate input with `Validator`, call one Service method, and return a View or Redirect (Post/Redirect/Get with flash messages).
- **Views** receive plain data, escape everything with `e()`, and contain no SQL or business rules.
- **Services** own the rules and all multi-step DB work inside `Database::transaction(callable)`.
- **Every repository query that serves a user is scoped to the owner** (e.g. `findForCustomer($id, $customerId)`), which closes IDOR holes.

---

## 4. Data design (target schema)

All tables are InnoDB and `utf8mb4_unicode_ci`. There is an index on every FK and every `status` column.

| Table | Key columns / constraints |
|---|---|
| `roles` | id, name UNIQUE (`customer`, `technician`, `admin`) |
| `users` | id, role_id FK→roles, full_name VARCHAR(100), email VARCHAR(191) UNIQUE, phone VARCHAR(20) NULL, password VARCHAR(255), status ENUM(active,suspended), created_at, updated_at |
| `customer_profiles` | user_id PK/FK→users ON DELETE CASCADE, address VARCHAR(255), district VARCHAR(100) |
| `technician_profiles` | user_id PK/FK, category_id FK→categories (specialty, ON DELETE RESTRICT), service_area, experience_years TINYINT CHECK 0–60, bio TEXT, is_verified, verified_by FK→users NULL ON DELETE SET NULL, verified_at, rating_avg DECIMAL(3,2) NULL, rating_count, completed_jobs |
| `categories` | id, name VARCHAR(100) UNIQUE, description VARCHAR(255), is_active, created_at |
| `service_requests` | id, customer_id FK, category_id FK, assigned_technician_id FK NULL, accepted_offer_id FK NULL, title VARCHAR(150), description TEXT, urgency ENUM(Emergency, Today, Within 3 days, Flexible), preferred_time, budget_egp DECIMAL(10,2) NULL, district, location_details, status ENUM(pending, accepted, in_progress, completed, cancelled, expired), final_price, cancel_reason, cancelled_by FK NULL, created_at, updated_at, completed_at |
| `request_attachments` | id, request_id FK CASCADE, file_path, mime, size_bytes, created_at |
| `offers` | id, request_id FK CASCADE, technician_id FK, price_egp, eta_or_duration, includes_materials, note VARCHAR(300), status ENUM(pending, accepted, rejected, withdrawn), created_at, updated_at, **UNIQUE(request_id, technician_id)** |
| `reviews` | id, request_id FK **UNIQUE**, customer_id FK, technician_id FK, rating TINYINT CHECK 1–5, comment, is_hidden, hidden_by FK NULL, created_at, updated_at |
| `notifications` | id, user_id FK CASCADE, message, link, is_read, created_at; INDEX(user_id, is_read) |
| `menu_items` | id, **parent_id FK→menu_items.id NULL ON DELETE CASCADE (self reference)**, role_id FK NULL (NULL = all roles), label, route, icon, sort_order, is_active |
| `audit_logs` | id, admin_id FK, action, target_type, target_id, reason, created_at |
| `login_attempts` | id, email, ip_address, attempted_at; INDEX(email, ip_address, attempted_at) |

**Seed data (`seed.sql`):**
- 1 admin (`admin@homefix.com` / `Admin@1234`)
- 4 verified technicians (Plumbing, Electrical, HVAC, Carpentry), 1 pending technician (Appliance Repair), 1 suspended technician (Painting)
- 4 customers (1 suspended)
- About 12 requests covering every status, with offers, reviews (1 hidden), notifications and audit entries
- The full menu tree for all 3 roles

Names and texts reuse the Phase 1 mock arrays (Sara Ahmed, Mahmoud ElSayed, "Leaking kitchen sink pipe under cabinet"…). All demo passwords follow the strength rule and are listed in the README.

**Migration `001_phase1_to_phase2.sql`:**
1. Creates the new tables (`IF NOT EXISTS`).
2. Adds missing columns to `categories`.
3. Inserts canonical categories and maps old specialty strings to them.
4. Copies `admins`, `customers` and `technicians` rows into `users` plus profiles, using `INSERT … SELECT … WHERE NOT EXISTS (same email)`. Bcrypt hashes are copied as they are, so Phase 1 accounts keep logging in.

It is safe to run twice and leaves the Phase 1 tables untouched.

---

## 5. Routes and dynamic menu

### 5.1 Route map

**Public**
- `GET /` → HomeController@index
- `GET /select-role` → HomeController@selectRole
- `GET|POST /{customer|technician|admin}/login` → AuthController@showLogin / login
- `GET|POST /customer/signup`, `GET|POST /technician/signup` → AuthController
- `POST /logout`

**Customer** (Auth + Role:customer)
- `GET /customer/dashboard`
- `GET /customer/requests` (search, status filter)
- `GET /customer/requests/new`, `POST /customer/requests`
- `GET /customer/requests/{id}` (`?sort=price|rating|eta`)
- `GET /customer/requests/{id}/edit`, `POST /customer/requests/{id}/update`
- `POST /customer/requests/{id}/cancel`
- `POST /customer/offers/{id}/accept`
- `POST /customer/requests/{id}/review`, `POST /customer/reviews/{id}/update`

**Technician** (Auth + Role:technician)
- `GET /technician/dashboard`
- `GET /technician/requests` (own specialty, `?area=`)
- `GET /technician/requests/other` (read-only)
- `POST /technician/requests/{id}/offers` (negotiate or accept-budget)
- `POST /technician/offers/{id}/update`, `POST /technician/offers/{id}/withdraw`
- `GET /technician/offers`, `GET /technician/jobs`
- `POST /technician/jobs/{id}/start`, `POST /technician/jobs/{id}/complete`
- `GET /technician/reviews`

**Admin** (Auth + Role:admin)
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

### 5.2 Menu tree (seeded in `menu_items`, editable by admin)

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
- `MenuService::buildTree(array $flatRows): array` builds the tree recursively from `parent_id`. It is a pure function, so it is unit-tested.
- `MenuService::forRole()` filters by role and `is_active`.
- The active item (and its ancestors) is highlighted from the current route.
- The admin Menu Manager prevents cycles: an item cannot become its own ancestor.

---

## 6. Rubric → evidence map

| Rubric row | Where it is satisfied |
|---|---|
| Automated unit tests | PHPUnit 9.6, `composer test`, ≥ 40 tests, in-memory fakes in `tests/Fakes/` |
| MVC | `app/Controllers`, `app/Models`, `app/Views`, plus Services/Repositories layers |
| Data validation | `App\Core\Validator` (rules: required, email, egyptian_phone, min, max, between, numeric, integer, in, unique, password_strength, same, file_image, file_max), old input + per-field errors, HTML5 attributes |
| Conforms with design | SDD diagrams use real class, method and table names; `docs/TRACEABILITY.md` maps FR → route → controller@method → service → test |
| Clean code | PSR-12, `declare(strict_types=1)`, type hints everywhere, no mock arrays, partials remove duplication |
| CRUD | Requests, offers, reviews, categories, menu items, users (status), notifications, profiles |
| OOP | Abstract `Controller` and `Model`; interfaces for repositories, strategies, middleware and listeners; encapsulated models; polymorphic strategies |
| Design patterns (≥ 2) | **Singleton** (`Database`), **Repository** (`Repositories/Contracts` + `Pdo`), **Strategy** (`Sorting/*`), **Observer** (`Events` + `Listeners`), **Factory** (`UserFactory`). MVC and Front Controller are mentioned as architectural patterns but not counted. |
| Dynamic menu (self reference) | `menu_items.parent_id`, `MenuService::buildTree`, `Views/partials/menu.php` (recursive), Admin Menu Manager |
| Authentication (roles) | `users` + `roles`, one `AuthService`, 3 login portals, Auth/Role/Guest/Csrf/ActiveUser middleware, bcrypt, `session_regenerate_id`, httponly + SameSite=Lax cookies, throttling |

---

## 7. Test plan (unit, no MySQL needed)

| Suite | Examples |
|---|---|
| `ValidatorTest` | One test per rule (pass + fail), multi-error collection, old-input handling |
| `AuthServiceTest` | Login success; wrong password; unknown email; suspended user; role mismatch (customer on admin portal); throttle locks after 5 failures; signup duplicate email; password hashed |
| `RequestServiceTest` | Create (valid / invalid category); update only while pending; cancel pending/accepted ok, cancel completed blocked; start only by assigned tech; complete only from in_progress; IDOR (other customer) blocked |
| `RequestStatusTest` | Full transition matrix |
| `OfferServiceTest` | Unverified tech blocked; suspended blocked; wrong specialty blocked; duplicate blocked; non-pending request blocked; accept-budget uses `budget_egp`; withdraw; **accept offer → request accepted, tech assigned, final_price set, other offers rejected, OfferAccepted dispatched** |
| `ReviewServiceTest` | Only own completed request; only once; rating 1–5; edit own; `rating_avg` recalculated with hidden reviews included |
| `OfferSortStrategyTest` | Price asc, rating desc, ETA parsing ("within 2 hours" < "tomorrow") |
| `MenuServiceTest` | Flat → tree, ordering by sort_order, orphan handling, 3-level depth, role filter, active-trail detection, cycle prevention |
| `RouterTest` | Static/param matching, method mismatch → 405, unknown → 404, base-path stripping, `?route=` fallback |
| `EventDispatcherTest`, `UserFactoryTest`, `CsrfTest`, `CategoryServiceTest`, `UploadServiceTest` | Listener fan-out; role → redirect/profile; token verify; delete-when-unused rule; MIME/size rules |

Target is **≥ 60 tests**. They run in seconds with `composer test`.

---

## 8. Checkpoints

Each checkpoint follows the same routine:
1. `composer test` is green.
2. Click-through at `http://localhost/HomeFix/`.
3. `git commit`, followed by a short status report.

| # | Checkpoint | Exit criteria |
|---|---|---|
| 0 | Discovery & plan | ✅ This document; Phase 1 tagged |
| 1 | Foundation | composer.json, autoload, Core classes, front controller, router, `.htaccess`, Database singleton, layouts; landing + role select through MVC; the 3 defects fixed; legacy shims |
| 2 | Schema & migration | `schema.sql`, `seed.sql`, `001_phase1_to_phase2.sql`, `database/install.php`; **backup of current `homefix_db` via mysqldump first**; Phase 1 accounts still log in |
| 3 | Auth & roles | AuthService, middleware, 3 logins + 2 signups + admin creation, logout (cookie cleared), throttling, dynamic menu in layout, tests |
| 4 | Customer module | FR-2.1–2.4 + profile, transactions, uploads, tests |
| 5 | Technician module | FR-3.1–3.4 + profile, tests |
| 6 | Admin module | FR-4.1–4.5, categories CRUD, menu CRUD, audit log, admins, tests |
| 7 | Events & integration | Observer wiring, notifications dropdown live; `grep` proves no `$mock_` and no "Simulated" / "Phase 1 Demo" strings remain |
| 8 | Quality pass | PSR-12, XSS/CSRF/IDOR review, upload hardening, `E_ALL` clean, responsive check |
| 9 | SDD | `docs/SDD.md`, Mermaid sources + PNGs, screenshots of every page, TRACEABILITY.md, README; pandoc export to `SDD.docx` (+ PDF) |
| 10 | Bonus | Only the items the team selects |
| 11 | Final verification | Fresh install on an empty DB, full test run, 3-role demo script, tag `phase2-final` |

---

## 9. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Existing `homefix_db` holds data the team cares about | Back up with `mysqldump` before any schema change; the migration is additive and idempotent; old tables are never dropped automatically |
| PHP 8.0 lacks enums/readonly | Constant classes + private props (D7) |
| Composer/PHPUnit download blocked offline | The runtime does not need Composer (D10); `vendor/` is installed once and git-ignored |
| Mermaid CLI needs headless Chromium | If export fails, render via the in-app browser + Mermaid JS and screenshot to PNG |
| Clean-URL rewrite unavailable on a grader's machine | `index.php?route=/customer/login` fallback is generated automatically by the `url()` helper when rewrite is undetected |
| Visual regressions from splitting dashboards | Each page reuses the exact Phase 1 markup blocks; screenshot comparison against `phase1-final` in Checkpoint 8 |

---

## 10. Inputs needed from the team

1. **Team members (4–5) and roles**: for the Gantt chart and task-distribution table (SDD §9).
2. **Phase 2 discussion date**: the course Project Plan lists *Week 15, 25 Dec 2025*. Please confirm the actual date.
3. **Bonus items to attempt**: any of HTTPS, Deployment, ML, Product Owner Feedback.
4. **Permission to download tools**:
   - `composer.phar` from getcomposer.org (~3 MB), then PHPUnit 9.6 into `vendor/`
   - Later, `@mermaid-js/mermaid-cli` via npx (~150 MB including Chromium)
   - pandoc via winget
5. **Start Apache + MySQL** in the XAMPP Control Panel.
6. Approve or override decisions **D1–D10**.
