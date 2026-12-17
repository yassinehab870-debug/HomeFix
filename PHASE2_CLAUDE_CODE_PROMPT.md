# HomeFix — Phase 2 Master Prompt for Claude Code

> Paste everything below the line into Claude Code, opened in `C:\xampp\htdocs\HomeFix`.
> Before pasting, fill in the 3 placeholders marked `<<FILL ME>>` in section 0.

---

## 0. Team inputs (fill before running)

- Team members (4–5) and their roles: `<<FILL ME: e.g. Ahmed – Backend lead; Sara – Frontend; ...>>`
- Phase 2 submission / discussion date: `<<FILL ME>>`
- Bonus items we want attempted (any of: HTTPS, Deployment, ML, Product Owner Feedback): `<<FILL ME>>`

---

## 1. Your role and mission

You are a senior PHP software engineer and software architect. You are taking over **HomeFix**, a university Software Engineering course project (Misr International University, Fall 2025). Phase 1 is finished and graded. Your mission is to deliver **all of Phase 2**: turn the Phase 1 prototype into a fully working, database-backed MVC application, and produce the **Software Design Document (SDD)** that describes it.

Work autonomously, but follow the workflow in section 9 exactly: plan first, then build in checkpoints, run tests at every checkpoint, and never break what already works.

## 2. What HomeFix is (read this before touching code)

HomeFix is an on-demand home-repair marketplace for Cairo/Giza, Egypt. Three roles:

| Role | Does |
|---|---|
| **Customer** | Posts a repair request (category, urgency, preferred time, budget in EGP, district, title, description, optional photos) → receives offers from technicians → compares/sorts offers by price, rating, ETA → accepts one → tracks status → rates & reviews the technician after completion. |
| **Technician** | Registers with specialty, service area, experience, bio → stays **pending** until an admin verifies them → browses open requests **in their own specialty only** → submits a quotation (price, ETA, note, materials included yes/no) or accepts the customer's budget directly → manages assigned jobs: Start Job → Mark Completed → sees their rating and completed-jobs count. |
| **Admin** | Sees platform KPIs → verifies/revokes technicians → suspends/reactivates customers and technicians → full CRUD on service categories → audits all requests and cancels policy-violating ones with a logged reason → hides/restores abusive reviews → creates other admins. |

Request lifecycle (internal value → display label, already mapped in `config/security.php`):
`pending` (Open) → `accepted` (Assigned) → `in_progress` (In Progress) → `completed` (Completed); side exits: `cancelled`, `expired`.

## 3. Current state of the codebase (Phase 1)

Stack: XAMPP on Windows — Apache, PHP 8, MySQL, mysqli. Vanilla HTML/CSS/JS, no framework, no Composer.

```
HomeFix/
├── index.php                 Landing page
├── user_select.php           Role picker (Customer / Technician / Admin link)
├── SRS_Document.md           Phase 1 SRS — the requirements source of truth
├── config/database.php       mysqli connection ($conn), db = homefix_db
├── config/security.php       CSRF helpers, validators (phone, password, name), notification helpers, status label helpers
├── sql/setup.sql             Tables: admins, customers, technicians, categories (+ seed admin admin@homefix.com / Admin@1234)
├── css/style.css, css/dashboard.css   Production design system — MUST be preserved
├── customer/  login.php, signup.php, dashboard.php
├── technician/ login.php, signup.php, dashboard.php
├── admin/     login.php, signup.php, dashboard.php
└── uploads/requests/.htaccess  Blocks PHP execution (for request photos)
```

What is **real** today: signup/login/logout for all 3 roles (prepared statements, bcrypt, CSRF, session regeneration, suspended-account block, admin-only admin signup).

What is **fake** today: everything inside the three dashboards. They use hard-coded PHP arrays (`$mock_requests`, `$mock_offers`, `$mock_notifications`, `$all_technicians`, hard-coded stats) and POST handlers that only print “(Phase 1 Simulated Action)”.

Known defects you must fix:
1. `user_select.php` has a stray `s` character after the auth header (around line 26) that renders on the page.
2. `config/security.php` calls a `notifications` table that does not exist in `sql/setup.sql`.
3. `sql/setup.sql` and SRS §5.2 disagree on column sizes and seed categories (SRS lists Appliance Repair, setup.sql lists General Maintenance; dashboards use more categories). Make one consistent source of truth.
4. Each page is a monolithic file mixing SQL, business logic and HTML (admin dashboard is ~1000 lines). This is what Phase 2 must fix.

**First action:** read every file listed above in full (especially the three dashboards and `SRS_Document.md`) before writing any plan. The existing UI, its forms, field names, tabs and JS interactions define the expected behaviour.

## 4. Phase 2 grading rubric (from the course regulation PDF) — every row is mandatory

### 4.1 SDD Document — 25 marks
| Item | Weight | What you must produce |
|---|---|---|
| Design Viewpoints | 10 | Sequence diagrams, use case diagram, context diagram, class diagram, architecture diagram |
| Data Design | 5 | ERD, data dictionary (every table/column/type/constraint), relationship explanation |
| User Interface Design | 5 | Screen inventory, navigation map per role, screenshots of every real page, UI design principles used |
| Project Plan & Task Distribution | 5 | Gantt-style plan (Mermaid `gantt`), task-to-member table using the team in section 0 |

### 4.2 Project Implementation — 50 marks (5 each)
1. Applying automated unit tests
2. Using MVC architecture
3. Data validation
4. The implementation conforms with the design
5. Clean code (correct, clear, integrated, consistent)
6. CRUD operations (as per the functional requirements)
7. Using OOP
8. Design patterns (minimum 2)
9. Dynamic menu (self reference)
10. Authentication (user roles)

### 4.3 Bonus (only those chosen in section 0)
Machine Learning for AI · Product Owner Feedback · Project deployment · HTTPS support

## 5. Architecture you must implement

### 5.1 Target folder structure (custom lightweight MVC, no framework)
```
HomeFix/
├── public/                  (optional) or keep root as web root — see 5.2
├── index.php                Front controller (single entry point)
├── .htaccess                Rewrite all non-asset requests to index.php
├── composer.json            PSR-4 autoload "App\\" => "app/", phpunit as dev dependency
├── app/
│   ├── Core/                Router, Request, Response, Controller (base), View, Session, Csrf, Validator, Database
│   ├── Controllers/         HomeController, AuthController, CustomerController, TechnicianController,
│   │                        AdminController, ServiceRequestController, OfferController, ReviewController,
│   │                        CategoryController, MenuController, NotificationController
│   ├── Models/              User, Role, CustomerProfile, TechnicianProfile, Category, ServiceRequest,
│   │                        Offer, Review, Notification, MenuItem, AuditLog (entities, no SQL inside views)
│   ├── Repositories/        Interfaces + PDO implementations (one per aggregate)
│   ├── Services/            AuthService, RequestService, OfferService, ReviewService, StatsService, MenuService
│   ├── Middleware/          AuthMiddleware, RoleMiddleware, CsrfMiddleware, GuestMiddleware
│   └── Views/
│       ├── layouts/         auth.php, dashboard.php (topbar + dynamic menu)
│       ├── partials/        flash, status-badge, request-card, offer-card, stars, pagination
│       ├── home/, auth/, customer/, technician/, admin/
├── config/                  app.php, database.php (PDO settings), routes.php
├── database/
│   ├── schema.sql           Full Phase 2 schema
│   ├── seed.sql             Realistic Egyptian demo data (reuse the names/requests from the Phase 1 mock arrays)
│   └── migrations/          001_phase1_to_phase2.sql (moves existing Phase 1 user rows into new tables, no data loss)
├── css/, images/, uploads/  Keep existing assets and paths
├── tests/
│   ├── Unit/                Validator, services (with fake/in-memory repositories), models, router, menu tree builder
│   └── bootstrap.php
├── docs/
│   ├── SDD.md               The Software Design Document
│   ├── diagrams/            *.mmd sources + exported *.png
│   ├── screenshots/
│   └── TRACEABILITY.md
└── README.md                Setup, run, test, demo accounts
```

### 5.2 Routing
- Clean URLs via `.htaccess` + `mod_rewrite` (e.g. `/HomeFix/customer/requests`). Detect the base path automatically so the app works under `http://localhost/HomeFix/`.
- If rewriting is unavailable, fall back to `index.php?route=...`.
- Keep old Phase 1 URLs working: `customer/login.php`, `technician/dashboard.php`, etc. must either redirect (301) to the new routes or be thin wrappers. Nothing the instructors saw in Phase 1 should 404.

### 5.3 Database access
- Replace mysqli with **PDO** (exceptions mode, prepared statements only, `utf8mb4`).
- Database connection via **Singleton**.
- Controllers never contain SQL. Views never contain SQL or business logic.

## 6. Data design (target schema)

Design and justify the final schema in the SDD. Minimum required:

- `roles` (id, name: customer | technician | admin)
- `users` (id, role_id FK, full_name, email UNIQUE, phone, password hash, status active|suspended, created_at, updated_at)
- `customer_profiles` (user_id PK/FK, address, district)
- `technician_profiles` (user_id PK/FK, category_id FK = specialty, service_area, experience_years, bio, is_verified, verified_by FK users, verified_at, rating_avg, completed_jobs)
- `categories` (id, name UNIQUE, description, is_active)
- `service_requests` (id, customer_id FK, category_id FK, assigned_technician_id FK NULL, accepted_offer_id NULL, title, description, urgency ENUM, preferred_time, budget_egp, district, location_details, status ENUM, final_price, cancel_reason, cancelled_by, created_at, updated_at, completed_at)
- `request_attachments` (id, request_id FK, file_path, mime, size, created_at) — files stored in `uploads/requests/`, image types only, max 5 MB, random filenames
- `offers` (id, request_id FK, technician_id FK, price_egp, eta_or_duration, includes_materials, note, status pending|accepted|rejected|withdrawn, created_at) — UNIQUE(request_id, technician_id)
- `reviews` (id, request_id FK UNIQUE, customer_id, technician_id, rating 1–5, comment, is_hidden, hidden_by, created_at)
- `notifications` (id, user_id FK, message, link, is_read, created_at)
- `menu_items` (id, **parent_id FK → menu_items.id NULL** (self reference), role_id FK NULL = all roles, label, route, icon, sort_order, is_active)
- `audit_logs` (id, admin_id, action, target_type, target_id, reason, created_at)

Foreign keys with sensible `ON DELETE` rules, indexes on every FK and on `status` columns. Seed one admin (`admin@homefix.com` / `Admin@1234`), at least 3 verified technicians in different specialties, 1 pending technician, 3 customers, ~10 requests across every status, offers, reviews, notifications, and the full menu tree for all 3 roles. Document all demo accounts in README.

## 7. Functional requirements → CRUD to implement (replace every mock)

Use the Phase 1 SRS FR numbers and keep the existing UI look. Each item must work end-to-end against the database.

**Customer**
- FR-2.1 Create request (all existing form fields + up to 3 photos). Read own requests. Update a request while it is still `pending` with no accepted offer. Cancel own request (`pending`/`accepted` only).
- FR-2.2 Request history with status badges and the instant search filter, real stats cards.
- FR-2.3 List offers per request; sort by price / rating / ETA (server-side query param, keep the pill UI). Accept offer → request becomes `accepted`, technician assigned, final_price set, other offers become `rejected`, notifications sent — all inside one DB transaction.
- FR-2.4 Create review only for own `completed` requests, one per request; edit own review; technician `rating_avg` recalculated.
- Profile: view/edit own profile, change password.

**Technician**
- FR-3.1 Feed of `pending` requests in own specialty (and optional service-area filter). Requests outside specialty are visible read-only, as in the current UI.
- FR-3.2 Create / edit / withdraw own offer while request is `pending`. **Unverified or suspended technicians cannot submit offers** (enforced server-side, not just hidden in UI). “Accept customer budget” creates an offer at `budget_egp`.
- FR-3.3 Active jobs: Start Job (`accepted` → `in_progress`), Mark Completed (`in_progress` → `completed`). Only the assigned technician can transition. Customer contact visible only after assignment.
- FR-3.4 Real verification badge, rating, completed-jobs count, received reviews (hidden reviews excluded from the list).
- Profile: view/edit own profile, change password.

**Admin**
- FR-4.1 Real KPIs from the database (customers total/active, technicians total/verified/pending, admins, requests by status).
- FR-4.2 Verify / revoke technicians (writes `verified_by`, `verified_at`, notifies technician).
- FR-4.3 Suspend / reactivate customers and technicians. A suspended user who is already logged in is logged out on their next request.
- FR-4.4 Categories full CRUD (create, list with technician supply counts, rename, enable/disable, delete only when unused).
- FR-4.5 Cancel any request with a required reason (stored + audit log + notify both parties). Hide / restore reviews (audit log). Per SRS: hidden reviews stay in the rating aggregate — state this rule in the SDD.
- Menu management: CRUD on `menu_items` including choosing a parent (see section 8.9).
- Admin signup stays admin-only.

**All roles:** notifications dropdown reads real `notifications` and can mark as read.

## 8. How to satisfy each implementation rubric row

1. **Automated unit tests** — PHPUnit via Composer. Minimum ~40 meaningful tests covering: every Validator rule, AuthService (login success, wrong password, suspended, role mismatch), RequestService state transitions (valid and invalid), OfferService rules (unverified tech blocked, wrong specialty blocked, duplicate offer blocked, accept-offer side effects), ReviewService (only completed, only once, rating recalculation), MenuService tree building from flat rows, Router matching. Services are tested with in-memory fake repositories (no MySQL needed). Add `composer test` script. All tests green at every checkpoint.
2. **MVC** — strict separation as in 5.1. Controllers thin; logic in Services; persistence in Repositories; HTML only in Views.
3. **Data validation** — one reusable `Validator` class (required, email, egyptian_phone, min/max length, numeric range, in-list, unique, password strength, file type/size). Server-side always; HTML5 attributes client-side as UX only. Re-display forms with old input and per-field error messages. Keep existing rules from `config/security.php`.
4. **Implementation conforms with design** — the class diagram, ERD and sequence diagrams in the SDD must match the real code (same class, method and table names). Generate `docs/TRACEABILITY.md`: FR id → route → controller@method → service method → test name.
5. **Clean code** — PSR-12, `declare(strict_types=1);`, type hints and return types everywhere, no duplicated code, no dead mock arrays left, meaningful names, small methods, short docblocks on public methods. Escape all output with an `e()` helper.
6. **CRUD** — section 7.
7. **OOP** — classes, interfaces, abstract base `Controller` and `Model`, inheritance (`User` → role behaviour or profile composition), encapsulation (private properties + getters), polymorphism (repository interfaces, sorting strategies).
8. **Design patterns (implement at least 4, document each in the SDD with a class diagram snippet and file paths):**
   - **Singleton** — `Database` connection
   - **Repository** — data access behind interfaces
   - **Strategy** — offer sorting (`PriceSortStrategy`, `RatingSortStrategy`, `EtaSortStrategy`)
   - **Observer** — domain events (`OfferAccepted`, `RequestCancelled`, `JobCompleted`, `TechnicianVerified`) dispatched to listeners that create notifications and audit logs
   - **Factory** — `UserFactory` builds the correct user/profile/dashboard redirect per role
   - (MVC and Front Controller are architectural patterns — mention them, but do not count them toward the minimum 2.)
9. **Dynamic menu (self reference)** — the sidebar/topbar menu of every dashboard is rendered from `menu_items` filtered by the logged-in role, built into a tree recursively from `parent_id`, supporting at least 2 levels (e.g. “Requests” → “New Request”, “My Requests”). Active item highlighted from the current route. Admin can add/edit/reorder/disable items and pick a parent; changes appear immediately. No hard-coded menu HTML left in dashboards.
10. **Authentication (user roles)** — single `users` table + `roles`. Login per role (keep the 3 login pages/portals but one `AuthService`). `AuthMiddleware` + `RoleMiddleware` on every protected route; a customer opening an admin URL gets 403 or redirect. Keep: bcrypt, CSRF on every POST, `session_regenerate_id` on login, httponly + samesite cookies, suspended check, logout destroys session and cookie. Add basic login throttling (e.g. 5 failed attempts → 5-minute lock per email+IP).

## 9. Workflow you must follow

Work in these checkpoints. After each one: run the tests, verify the pages in the browser at `http://localhost/HomeFix/`, commit to git with a clear message, and give me a short status (what works now, what is next). Stop and ask me only if a decision is irreversible or genuinely ambiguous.

0. **Discovery & plan (no code yet).** Read the whole codebase and the SRS. Check environment: `C:\xampp\php\php.exe -v` (PHP version decides PHPUnit version), Composer availability (install locally as `composer.phar` if missing), MySQL running, `mod_rewrite` / `AllowOverride` working. `git init` if needed and commit the untouched Phase 1 as tag `phase1-final`. Write `docs/PHASE2_PLAN.md` and show it to me for approval.
1. **Foundation:** Composer, autoload, Core classes, front controller, router, config, Database singleton, base Controller/View, layouts. Landing page + role select served through MVC. Fix the 3 known defects.
2. **Schema & migration:** `database/schema.sql`, `seed.sql`, migration from Phase 1 tables. Verify existing Phase 1 accounts still log in.
3. **Auth & roles:** users/roles, AuthService, middleware, all 3 login/signup flows, logout, throttling, dynamic menu rendering. Tests.
4. **Customer module** end-to-end (section 7). Tests.
5. **Technician module** end-to-end. Tests.
6. **Admin module** end-to-end including categories CRUD, menu CRUD, audit log. Tests.
7. **Notifications & events (Observer)**, cross-module integration, remove every remaining mock array and every “(Phase 1 Simulated Action)” string. Grep to prove none remain.
8. **Quality pass:** PSR-12 cleanup, security review (XSS, CSRF, IDOR — every query scoped to the owner), file upload hardening, responsive check, no PHP warnings/notices with `error_reporting(E_ALL)`.
9. **SDD document** (section 10) + screenshots + diagrams + traceability + README.
10. **Bonus items** chosen in section 0 (section 11).
11. **Final verification:** fresh install from README on an empty database, full test run, click through the demo script for all 3 roles, final commit + tag `phase2-final`.

Hard rules:
- Preserve the visual design: reuse `css/style.css` and `css/dashboard.css` classes and the current page layouts. Refactor structure, not look.
- Never drop or empty the user's existing database without asking. Migrations must be additive and re-runnable.
- Do not add a PHP framework (Laravel, etc.) — the course grades our own MVC. Composer is only for autoload and PHPUnit.
- No secrets in git; put DB credentials in `config/database.php` read from an optional `.env` / local config, with XAMPP defaults.
- If a fix fails 3 times, stop and tell me which assumption is doubtful.

## 10. SDD document requirements (`docs/SDD.md`, then export)

Follow an IEEE 1016-style structure:
1. Introduction (purpose, scope, definitions, references to the Phase 1 SRS)
2. System overview
3. **Design viewpoints** — all diagrams in Mermaid (`docs/diagrams/*.mmd`) and exported to PNG with `npx @mermaid-js/mermaid-cli`:
   - Context diagram (HomeFix ↔ Customer, Technician, Admin, MySQL, file storage, browser)
   - Use case diagram per role (all FRs from section 7)
   - Architecture diagram (layers: Views → Controllers → Services → Repositories → MySQL, plus Middleware and Core)
   - Class diagram (real classes, key attributes/methods, relationships, patterns highlighted)
   - Sequence diagrams for at least: Login with role check, Create service request with attachments, Submit offer, Accept offer (transaction + Observer notifications), Complete job & submit review, Admin verifies technician, Dynamic menu rendering
   - State diagram for the request lifecycle
4. **Data design** — ERD (Mermaid `erDiagram`), data dictionary table for every table, normalization notes, the self-referencing `menu_items` explained
5. **User interface design** — screen inventory, navigation map per role, screenshot of every real page (`docs/screenshots/`), design system (palette Navy #123B65, Coral #FF7E47, Emerald #10B981, Amber #F59E0B, Ruby #EF4444), validation/error UX
6. Design patterns section (each pattern: problem, solution, classes, file paths)
7. Security design
8. Testing approach + test results summary (paste PHPUnit output)
9. **Project plan & task distribution** — Mermaid Gantt + table of tasks per team member (from section 0) + timeline
10. Requirements traceability (link to `TRACEABILITY.md`)

Export `docs/SDD.md` to `docs/SDD.docx` (and PDF if possible) using pandoc with the diagram PNGs embedded. If pandoc is not installed, tell me and give me the exact install command.

## 11. Bonus items (only if selected in section 0)

- **HTTPS support:** configure XAMPP Apache SSL (`httpd-ssl.conf`, self-signed cert for `localhost`), force HTTPS redirect in `.htaccess`, `secure` cookie flag when on HTTPS, HSTS header. Document the steps in README.
- **Project deployment:** deploy to a free PHP+MySQL host (or provide a Dockerfile + docker-compose with Apache/PHP/MySQL). Document the live URL or the run command.
- **Machine learning for AI:** implement a small, explainable model in PHP (no external API): a Naive Bayes text classifier that suggests the category from the request title + description (trained on seed data, shown as “Suggested category” in the request form), and/or a price estimator (linear regression on category + urgency) shown as “Typical price range”. Include training script, accuracy on a held-out set, and unit tests.
- **Product Owner Feedback:** add a `docs/PRODUCT_OWNER_FEEDBACK.md` template (feedback items, decision, change made, commit) and a simple in-app feedback form for admins to log feedback.

## 12. Definition of done

- [ ] Zero mock arrays and zero “Simulated Action” messages remain (prove with grep).
- [ ] Every rubric row in section 4 has concrete evidence listed in `docs/SDD.md` (file path or screenshot).
- [ ] `composer test` passes; test count and output in SDD.
- [ ] Fresh install from README works on an empty MySQL in under 10 minutes.
- [ ] All 3 roles can complete the full flow: customer posts → technician offers → customer accepts → technician starts & completes → customer reviews → admin sees updated KPIs and can moderate.
- [ ] Old Phase 1 URLs still work.
- [ ] `docs/SDD.docx` generated with all diagrams.
- [ ] Git history has one commit per checkpoint, tagged `phase1-final` and `phase2-final`.

Start now with checkpoint 0: read the code and the SRS, check the environment, and show me `docs/PHASE2_PLAN.md`.
