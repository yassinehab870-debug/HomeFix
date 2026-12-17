# HomeFix — Software Design Document (SDD)

| | |
|---|---|
| **Project** | HomeFix: home-repair services marketplace |
| **Course** | Web Application Development (PHP), MIU, Fall 2026 |
| **Document** | Software Design Document, version 2.0 (Phase 2) |
| **Structure** | Follows IEEE Std 1016-2009 (design viewpoints) |
| **Team** | Yassin Ehab Mohamed, Ammar Tarek Abdelwaly, Kareem Wael Hassan, David Safwat Nagy, Abdullah Salah Ahmed (roles in §7.2) |
| **Phase 2 discussion** | 19 December 2026 |
| **Code baseline** | Git `main`, after Checkpoint 8 (`9815f2b`); Phase 1 baseline is tag `phase1-final` |

---

## Contents

1. [Introduction](#1-introduction)
2. [System overview](#2-system-overview)
3. [Design viewpoints: structure](#3-design-viewpoints-structure)
4. [Design viewpoints: behaviour](#4-design-viewpoints-behaviour)
5. [Data design](#5-data-design)
6. [User interface design](#6-user-interface-design)
7. [Project plan and task distribution](#7-project-plan-and-task-distribution)
8. [Design decisions and rationale](#8-design-decisions-and-rationale)
9. [Traceability](#9-traceability)

Appendix A lists every diagram source file.

---

## 1. Introduction

### 1.1 Purpose

This document describes how HomeFix Phase 2 is built. It is written for three readers:
- the course examiners, who grade the design;
- the team, who keep the code and the design in step;
- a future developer, who has to extend the system.

Every class, method, route and table named here exists in the code. The diagrams were drawn from the code after it was written.

### 1.2 Scope

HomeFix connects homeowners with verified repair technicians. The system has three portals:

| Portal | What the user can do |
|---|---|
| **Customer** | Post a repair request with photos, compare offers, accept one, follow the job, review the technician |
| **Technician** | See open requests in their own trade, send or withdraw offers, start and complete jobs, see their rating |
| **Administrator** | Verify technicians, suspend accounts, moderate requests and reviews, manage categories and the navigation menu, read the audit log |

Phase 1 was a static prototype with mock data. Phase 2 replaces it with a working MVC application on a real database. The look of Phase 1 is kept.

**Out of scope for Phase 2:** online payment, chat between users, map-based search, e-mail or SMS delivery.

### 1.3 Definitions

| Term | Meaning |
|---|---|
| Request | A customer's repair job (`service_requests` row) |
| Offer | A technician's price quote on a request (`offers` row) |
| Verified technician | A technician an admin has approved; only they may send offers |
| Front controller | `index.php`, the single entry point for every page |
| Middleware | A class that runs before the controller and may stop the request (`App\Middleware\*`) |
| Domain event | An object that says something happened, for example `OfferAccepted` (`App\Events\*`) |
| FR / NFR | Functional / non-functional requirement, numbered as in the SRS |
| CSRF, XSS, IDOR | Cross-site request forgery, cross-site scripting, insecure direct object reference |

### 1.4 References

| Ref | Document |
|---|---|
| R1 | `Project_Regulation.pdf`: grading rubric (SDD 25 marks, implementation 50 marks) |
| R2 | `Project Plan.docx`: deliverables and course dates |
| R3 | `docs/SRS_v2.md`: requirements (FR-x.y, NFR-x.y) |
| R4 | `docs/PHASE2_PLAN.md`: implementation plan and design decisions D1–D26 |
| R5 | `docs/TRACEABILITY.md`: requirement → route → code → test |
| R6 | `docs/TESTING.md`: test plan and results |
| R7 | IEEE Std 1016-2009, *Software Design Descriptions* |
| R8 | PHP-FIG PSR-4 (autoloading) and PSR-12 (coding style) |

---

## 2. System overview

### 2.1 Context

![System context](diagrams/01-context.png)

*Figure 1. System context (`diagrams/01-context.mmd`).*

HomeFix is one PHP application on one Apache server. It talks to two things:
- a MariaDB database, `homefix_db`;
- a folder of uploaded request photos, `uploads/requests/`.

The browser also loads the Google Fonts stylesheet. No other outside service is used.

### 2.2 Technology

| Layer | Technology | Version |
|---|---|---|
| Web server | Apache with `mod_rewrite` (XAMPP) | 2.4 |
| Language | PHP, `declare(strict_types=1)` in every file | 8.0.30 |
| Database | MariaDB, InnoDB, `utf8mb4_unicode_ci` | 10.4 |
| Front end | HTML5, CSS3 (Phase 1 stylesheets), vanilla JavaScript | — |
| Tests | PHPUnit | 9.6 |
| Framework | None. The MVC core in `app/Core` is written for this project | — |

### 2.3 Use cases

One use case diagram per role. The FR numbers point to the SRS.

![Customer use cases](diagrams/02-usecase-customer.png)

*Figure 2. Customer use cases.*

![Technician use cases](diagrams/03-usecase-technician.png)

*Figure 3. Technician use cases.*

![Administrator use cases](diagrams/04-usecase-admin.png)

*Figure 4. Administrator use cases.*

---

## 3. Design viewpoints: structure

### 3.1 Composition viewpoint: layered architecture

![Architecture](diagrams/05-architecture.png)

*Figure 5. Layers as built (`diagrams/05-architecture.mmd`).*

A request flows down through the layers. Each layer may call only the layer below it.

| Layer | Folder | Job | Must not |
|---|---|---|---|
| Web server | `.htaccess` | Send every path to `index.php`; return 403 for `app/`, `config/`, `database/`, `tests/`, `tools/`, `storage/`, `vendor/` | — |
| Front controller | `index.php`, `app/Core` | Boot, route, run middleware, turn exceptions into pages | Hold business rules |
| Controllers | `app/Controllers` | Read the `Request`, call one service, return a view or redirect | Run SQL |
| Services | `app/Services` | Business rules, validation, transactions, dispatch events | Echo HTML, read `$_POST` |
| Events | `app/Events`, `app/Listeners` | Side effects after a change: notifications, audit log | Change the main record |
| Repositories | `app/Repositories` | All SQL, through PDO prepared statements | Decide business rules |
| Models | `app/Models`, `app/Domain` | Data objects and status rules | Talk to the database |
| Views | `app/Views` | HTML templates; every value escaped with `e()` | Query data |

**How one page request is handled:**
1. Apache rewrites the URL to `index.php`.
2. `app/bootstrap.php` loads `.env` and config, registers the PSR-4 autoloader, starts the session, and sets `error_reporting(E_ALL)` with an error handler that turns warnings into exceptions.
3. `App::run()` builds the `Container` from `config/services.php` and the `Router` from `config/routes.php`.
4. `Kernel::handle()` matches the route, then runs the middleware: `CsrfMiddleware` for every request, then the route's own list (`guest`, or `auth` plus `role:x`).
5. The controller method runs. The `Container` creates it and everything it needs (constructor autowiring).
6. The `Kernel` turns exceptions into responses:

| Exception | Response |
|---|---|
| `ValidationException` | Redirect back with per-field errors and the old input |
| `BusinessRuleException` | Redirect back with a flash message |
| `HttpException` | Error page with that status (400, 403, 404) |
| Anything else | Logged to `storage/logs/app.log`; 500 page |

7. `Response::send()` sends the security headers (Content-Security-Policy) and the body.

### 3.2 Folder layout

```
HomeFix/
├── index.php              front controller
├── .htaccess              rewrite + blocked folders + security headers
├── app/
│   ├── bootstrap.php      config, autoload, session, error handler
│   ├── helpers.php        e(), url(), asset(), icon(), egp(), status_badge() …
│   ├── Core/              App, Kernel, Router, Route, Container, Request, Response,
│   │                      RedirectResponse, View, Controller, Model, Database,
│   │                      Session, Csrf, Validator, Config, Env, exceptions
│   ├── Controllers/       8 controllers + Admin/ (abstract AdminController + 6)
│   ├── Middleware/        Csrf, Guest, Auth, Role (MiddlewareInterface)
│   ├── Services/          14 services
│   ├── Repositories/      9 interfaces + PDO classes, StatsRepository, abstract Repository
│   ├── Models/            11 models extending abstract Model
│   ├── Domain/            RequestStatus, OfferStatus, Urgency (constant classes, D7)
│   ├── Events/            15 domain events, base classes, EventDispatcher
│   ├── Listeners/         NotifyPartiesListener, WriteAuditLogListener
│   ├── Sorting/           OfferSorter + 3 strategies
│   ├── Factories/         UserFactory
│   ├── Database/          Migrator, SqlScript
│   ├── Support/           ClockInterface, SystemClock
│   └── Views/             layouts/, partials/, one folder per area
├── config/                app.php, middleware.php, routes.php, services.php
├── database/              schema.sql, migrations/, seed.sql, install.php
├── css/ js/ images/       Phase 1 assets (CSS changes additive only)
├── uploads/requests/      photos; .htaccess serves images only, never PHP
├── tests/                 Unit/, Integration/, Fakes/ (in-memory repositories)
├── tools/                 style-check.php, security-smoke.php, crawl.php, screenshots.mjs
└── docs/                  this document, diagrams/, screenshots/
```

### 3.3 Logical viewpoint: classes

The class diagrams show the real classes and their main public methods. Private helpers are left out.

![Core classes](diagrams/06-class-core.png)

*Figure 6. Core framework, MVC base classes, Singleton and Factory (`diagrams/06-class-core.mmd`).*

![Domain classes](diagrams/07-class-domain.png)

*Figure 7. Services with the Repository, Strategy and Observer patterns (`diagrams/07-class-domain.mmd`).*

**Object-oriented design:**

| OOP idea | Where |
|---|---|
| Abstract classes | `Controller`, `AdminController`, `Model`, `Repository`, `DomainEvent`, `AdminEvent` |
| Interfaces | `MiddlewareInterface`, 9 `*RepositoryInterface`, `OfferSortStrategy`, `ListenerInterface`, `NotifiesUsers`, `AuditableEvent`, `ClockInterface` |
| Encapsulation | Models keep private properties with getters. PHP 8.0 has no `readonly` (D7). |
| Polymorphism | Services depend on repository interfaces. Tests swap in `tests/Fakes/InMemory*Repository`. `OfferSorter` calls any `OfferSortStrategy`. |
| Inheritance | 11 models extend `Model`. 6 admin controllers extend `AdminController`. Admin events extend `AdminEvent`, which adds the audit entry. |

### 3.4 Design patterns

| Pattern | Kind | Classes | Why it is used |
|---|---|---|---|
| **Singleton** | Creational | `App\Core\Database::getInstance()` | One PDO connection per request; `transaction()` wraps work in BEGIN/COMMIT/ROLLBACK |
| **Factory** | Creational | `App\Factories\UserFactory::make($role, $data)` | Builds a `User` plus the right profile (customer or technician) at sign-up |
| **Repository** | Structural | `*RepositoryInterface` + PDO classes; in-memory fakes in tests | All SQL in one place; services can be unit-tested without a database |
| **Strategy** | Behavioural | `OfferSorter` with `PriceSortStrategy`, `RatingSortStrategy`, `EtaSortStrategy` | Customer sorts offers with `?sort=price\|rating\|eta`; a new order is one new class |
| **Observer** | Behavioural | `EventDispatcher`, 15 events, `NotifyPartiesListener`, `WriteAuditLogListener` | Services only say what happened; notifications and audit rows are written by listeners (D22) |
| Dependency injection | Architectural | `App\Core\Container` | Constructors list what a class needs; the container builds it |
| MVC, Front Controller | Architectural | `index.php`, `Router`, controllers, views | Listed for completeness; not counted as the two required design patterns |

### 3.5 Interface viewpoint: routes

Each route has a fixed middleware list. `CsrfMiddleware` also runs on every POST.

| Group | Middleware | Routes |
|---|---|---|
| Public | — | `GET /`, `GET /select-role`, `POST /logout` |
| Guest | `guest` | `GET/POST /{customer\|technician\|admin}/login`, `GET/POST /{customer\|technician}/signup` |
| Any signed-in user | `auth` | `/profile`, `/profile/password`, `/notifications`, `/notifications/unread-count`, `/notifications/read-all`, `/notifications/{id}/open`, `/notifications/{id}/read` |
| Customer | `auth`, `role:customer` | 10 routes under `/customer/…` |
| Technician | `auth`, `role:technician` | 11 routes under `/technician/…` |
| Admin | `auth`, `role:admin` | 27 routes under `/admin/…` |

The full list with controller methods is in §6.1 and in `config/routes.php`.

**Middleware rules:**
- `GuestMiddleware` sends a signed-in user to their own dashboard.
- `AuthMiddleware` sends a guest to the matching login page. A user suspended while signed in is signed out on their next request.
- `RoleMiddleware` returns 403 when a user opens another role's portal.
- `CsrfMiddleware` returns 403 when the token is missing or wrong. A POST larger than `post_max_size` gets a clear "upload too large" message instead.

### 3.6 Security design

| Threat | Control | Code |
|---|---|---|
| SQL injection | PDO prepared statements only; column names come from whitelists | `Repository::execute()` and the other query helpers |
| XSS | Every value in a view goes through `e()` (`htmlspecialchars`, UTF-8). CSP `script-src 'self'`. No inline JS (D14). | `app/helpers.php`, `Response::SECURITY_HEADERS` |
| CSRF | Per-session token in every form; checked on every POST | `Csrf`, `CsrfMiddleware` |
| IDOR | Every `{id}` is looked up together with its owner: `findOwned`, `ownOffer`, `assignedJob`; otherwise 404 | `RequestService`, `TechnicianService` |
| Role escalation | `role:x` middleware on every portal route | `RoleMiddleware` |
| Password theft | bcrypt (`password_hash`); one generic login error (D11); dummy hash check for unknown emails | `AuthService::attempt()` |
| Brute force | 5 failures per email + IP in 15 minutes lock that pair for 5 minutes | `login_attempts`, `AuthService` |
| Session fixation | `session_regenerate_id(true)` on login; cookie HttpOnly, SameSite=Lax; logout expires the cookie | `Session`, `AuthService::login()` |
| Malicious upload | finfo type **and** `getimagesize` must agree; ≤ 5 MB, ≤ 8000 × 8000 px; random 32-hex names; the folder runs no PHP and sends a sandbox CSP | `Validator`, `UploadService`, `uploads/requests/.htaccess` |
| Open redirect | A notification link must be an internal path | `NotificationService::safeLink()` |
| Clickjacking, MIME sniffing | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, CSP `frame-ancestors 'self'` | `.htaccess`, `Response` |

`tools/security-smoke.php` runs 23 of these checks against the live site.

---

## 4. Design viewpoints: behaviour

### 4.1 Interaction viewpoint: sequence diagrams

Seven sequence diagrams cover the main flows. The participant names are real class names.

#### 4.1.1 Sign in with role check and throttling (FR-1.1–1.4, FR-1.6)

![Login sequence](diagrams/08-seq-login.png)

*Figure 8. `AuthController::login` → `AuthService::attempt`.*

The error message is the same whether the email is unknown or the password is wrong. The "account suspended" message appears only after the password has been verified, so it does not reveal which emails exist.

#### 4.1.2 Create a request with photos (FR-2.1)

![Create request sequence](diagrams/09-seq-create-request.png)

*Figure 9. `CustomerRequestController::store` → `RequestService::create`.*

If the database insert fails after the photos were saved, `RequestService` deletes the photos again, so no orphan files are left.

#### 4.1.3 Technician submits an offer (FR-3.2)

![Submit offer sequence](diagrams/10-seq-submit-offer.png)

*Figure 10. `TechnicianController::submitOffer` → `TechnicianService::submitOffer`.*

#### 4.1.4 Customer accepts an offer: one transaction, then Observer (FR-2.3)

![Accept offer sequence](diagrams/11-seq-accept-offer.png)

*Figure 11. `OfferService::accept` → `OfferRepository::accept` inside `Database::transaction`.*

The request row and the offer row are locked with `SELECT … FOR UPDATE`. If two customers' tabs accept at the same moment, only one succeeds. The other gets "This request is no longer open". Notifications are sent only after the commit.

#### 4.1.5 Start job, complete job, review (FR-3.3, FR-2.4)

![Complete and review sequence](diagrams/12-seq-complete-review.png)

*Figure 12. `TechnicianService::startJob` / `completeJob`, then `ReviewService::submit`.*

The `UPDATE` statements include `assigned_technician_id = ?` and the expected status. A technician who is not assigned, or a job in the wrong state, changes 0 rows and gets an error.

#### 4.1.6 Administrator verifies a technician (FR-4.2, FR-4.7)

![Verify technician sequence](diagrams/13-seq-verify-technician.png)

*Figure 13. `ModerationService::verifyTechnician` with both listeners.*

#### 4.1.7 Dynamic menu render (FR-4.6)

![Dynamic menu sequence](diagrams/14-seq-dynamic-menu.png)

*Figure 14. `DashboardComposer` → `MenuService::forRole` → recursive `partials/menu.php`.*

### 4.2 State dynamics viewpoint

![Request lifecycle](diagrams/15-state-request.png)

*Figure 15. Request lifecycle. The allowed moves are `RequestStatus::TRANSITIONS`; `canTransition()` checks them.*

| Rule | Method |
|---|---|
| Only `pending` requests can be edited | `RequestStatus::isEditable()` |
| A customer can cancel while `pending` or `accepted` | `RequestStatus::isCancellable()` |
| An admin can also cancel `in_progress` (D19) | `RequestStatus::isAdminCancellable()` |
| Customer contact is shown to the technician only after assignment | `RequestStatus::isAssigned()` |
| `expired` exists in the schema and the code, but nothing sets it yet. It is kept for a future automatic expiry job. | — |

![Offer lifecycle](diagrams/16-state-offer.png)

*Figure 16. Offer lifecycle (`OfferStatus`).*

### 4.3 Activity viewpoint

![Activity diagram](diagrams/20-activity-request.png)

*Figure 16b. One repair job from request to review, with a swimlane for the customer, the system and the technician (`diagrams/20-activity-request.mmd`).*

The decisions in the diagram are the server-side checks: form validation in `RequestService`, the offer rules in `TechnicianService::submitOffer` and the accept-or-cancel choice of the customer. A refused offer stores nothing and the technician goes back to the feed.

### 4.4 Error handling and logging

| Situation | What the user sees | What is logged |
|---|---|---|
| Form input invalid | Same form, the old input, a red message under each field | Nothing |
| Business rule broken (for example "already offered") | Previous page with a red flash message | Nothing |
| Wrong owner or missing record | 404 page | Nothing |
| Wrong role | 403 page | Nothing |
| PHP warning or notice | 500 page (the error handler turns it into an exception) | `storage/logs/app.log` |
| A listener fails after the main change committed | The action succeeds | `storage/logs/app.log` |

`tools/crawl.php` opens every page reachable for each role and fails if either log grows.

---

## 5. Data design

### 5.1 Entity-relationship diagram

![ERD](diagrams/17-erd.png)

*Figure 17. ERD of `database/schema.sql` (`diagrams/17-erd.mmd`).*

### 5.2 Data dictionary

Generated from `information_schema` of `homefix_db`. "Key" shows the primary key (PK), unique key (UK), index, and the table and column a foreign key (FK) points to. All tables use InnoDB and `utf8mb4_unicode_ci`.

#### 5.2.1 `roles`

Lookup of the three portals. Seeded: 1 customer, 2 technician, 3 admin.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | tinyint(3) unsigned | no |  | PK | Role number used by users.role_id and menu_items.role_id |
| `name` | varchar(20) | no |  | UK | customer, technician or admin |

#### 5.2.2 `users`

One row per account of any role (Phase 2 single user table).

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Account id |
| `role_id` | tinyint(3) unsigned | no |  | FK → roles.id | Portal the account belongs to |
| `full_name` | varchar(100) | no |  |  | Display name, validated by person_name rule |
| `email` | varchar(191) | no |  | index | Lowercased login email; unique per role (D16) |
| `phone` | varchar(20) | yes |  | index | Egyptian mobile (01x…), unique per role in UserService (D12); NULL for admins |
| `password` | varchar(255) | no |  |  | bcrypt hash from password_hash() |
| `status` | enum('active','suspended') | no | 'active' |  | active or suspended (FR-4.3); suspended users are signed out on their next request |
| `created_at` | timestamp | no | current_timestamp() |  | Sign-up time |
| `updated_at` | timestamp | no | current_timestamp() on update current_timestamp() |  | Last change |

#### 5.2.3 `customer_profiles`

Customer-only fields, 1:1 with users.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `user_id` | int(10) unsigned | no |  | PK, FK → users.id | Owner account (PK and FK) |
| `address` | varchar(255) | no | '' |  | Street address |
| `district` | varchar(100) | yes |  |  | Area, e.g. Nasr City |

#### 5.2.4 `technician_profiles`

Technician-only fields, 1:1 with users.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `user_id` | int(10) unsigned | no |  | PK, FK → users.id | Owner account (PK and FK) |
| `category_id` | int(10) unsigned | no |  | FK → categories.id | Specialty; decides which requests appear in the feed |
| `service_area` | varchar(150) | yes |  |  | Areas the technician covers |
| `experience_years` | tinyint(3) unsigned | no | 0 |  | Years of experience, CHECK ≤ 60 |
| `bio` | text | yes |  |  | Free-text profile |
| `is_verified` | tinyint(1) | no | 0 | index | 1 after an admin verifies the account (FR-4.2); only verified technicians may send offers |
| `verified_by` | int(10) unsigned | yes |  | FK → users.id | Admin who verified |
| `verified_at` | datetime | yes |  |  | When verified |
| `rating_avg` | decimal(3,2) | yes |  |  | Average review rating, NULL until the first review (D5) |
| `rating_count` | int(10) unsigned | no | 0 |  | Number of reviews |
| `completed_jobs` | int(10) unsigned | no | 0 |  | Incremented in the completeJob transaction |

#### 5.2.5 `categories`

Service specialties (FR-4.4).

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Category id |
| `name` | varchar(100) | no |  | UK | Unique display name |
| `description` | varchar(255) | yes |  |  | Landing-page text |
| `icon` | varchar(30) | no | 'maintenance' |  | Key into the icon set (category_icon()) |
| `is_active` | tinyint(1) | no | 1 |  | 0 hides it from new requests and sign-up |
| `created_at` | timestamp | no | current_timestamp() |  | Creation time |

#### 5.2.6 `service_requests`

A customer's repair job (FR-2.x). Lifecycle in RequestStatus.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Request number shown as #id |
| `customer_id` | int(10) unsigned | no |  | FK → users.id | Owner; every customer query is scoped by it (IDOR guard) |
| `category_id` | int(10) unsigned | no |  | FK → categories.id | Trade needed |
| `assigned_technician_id` | int(10) unsigned | yes |  | FK → users.id | Set when an offer is accepted |
| `accepted_offer_id` | int(10) unsigned | yes |  | FK → offers.id | The winning offer |
| `title` | varchar(150) | no |  |  | Short summary (≤ 150) |
| `description` | text | no |  |  | Problem details |
| `urgency` | enum('Emergency','Today','Within 3 days','Flexible') | no | 'Flexible' |  | Emergency, Today, Within 3 days, Flexible |
| `preferred_time` | varchar(100) | yes |  |  | Required on submission; free text, e.g. Morning |
| `budget_egp` | decimal(10,2) | yes |  |  | Optional budget, CHECK 0–100000; used by "Accept customer budget" |
| `district` | varchar(100) | yes |  |  | Required on submission; area used by the technician ?area= filter |
| `location_details` | varchar(255) | yes |  |  | Required on submission; building / floor, shown to the technician only after assignment |
| `status` | enum('pending','accepted','in_progress','completed','cancelled','expired') | no | 'pending' | index | pending, accepted, in_progress, completed, cancelled, expired |
| `final_price` | decimal(10,2) | yes |  |  | Price of the accepted offer |
| `cancel_reason` | varchar(500) | yes |  |  | Reason given by customer or admin |
| `cancelled_by` | int(10) unsigned | yes |  | FK → users.id | Who cancelled |
| `created_at` | timestamp | no | current_timestamp() |  | Submitted at |
| `updated_at` | timestamp | no | current_timestamp() on update current_timestamp() |  | Last change |
| `completed_at` | datetime | yes |  |  | Set by completeJob |

#### 5.2.7 `request_attachments`

Up to 3 photos per request (D4, D18).

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Attachment id |
| `request_id` | int(10) unsigned | no |  | FK → service_requests.id | Parent request |
| `file_path` | varchar(255) | no |  |  | Random 32-hex file name in uploads/requests/ |
| `original_name` | varchar(255) | no |  |  | Name the customer uploaded (display only) |
| `mime` | varchar(50) | no |  |  | image/jpeg, image/png or image/webp (finfo) |
| `size_bytes` | int(10) unsigned | no |  |  | File size, ≤ 5 MB |
| `created_at` | timestamp | no | current_timestamp() |  | Upload time |

#### 5.2.8 `offers`

A technician's quote on a request (FR-3.2). One per technician per request.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Offer id |
| `request_id` | int(10) unsigned | no |  | FK → service_requests.id | Request quoted |
| `technician_id` | int(10) unsigned | no |  | FK → users.id | Author |
| `price_egp` | decimal(10,2) | no |  |  | Quoted price, CHECK 1–100000 |
| `eta_or_duration` | varchar(100) | no |  |  | When / how long, free text |
| `includes_materials` | tinyint(1) | no | 0 |  | 1 if parts are included |
| `note` | varchar(300) | yes |  |  | Message to the customer (≤ 300) |
| `status` | enum('pending','accepted','rejected','withdrawn') | no | 'pending' | index | pending, accepted, rejected, withdrawn |
| `created_at` | timestamp | no | current_timestamp() |  | Sent at |
| `updated_at` | timestamp | no | current_timestamp() on update current_timestamp() |  | Last edit |

#### 5.2.9 `reviews`

Customer rating of a completed job (FR-2.4). One per request.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Review id |
| `request_id` | int(10) unsigned | no |  | FK → service_requests.id | Reviewed request (unique) |
| `customer_id` | int(10) unsigned | no |  | FK → users.id | Author |
| `technician_id` | int(10) unsigned | no |  | FK → users.id | Reviewed technician |
| `rating` | tinyint(3) unsigned | no |  |  | 1–5 stars, CHECK |
| `comment` | varchar(1000) | yes |  |  | Optional text (≤ 1000) |
| `is_hidden` | tinyint(1) | no | 0 |  | 1 when an admin hides it (FR-4.5); still counted in rating_avg (D5) |
| `hidden_by` | int(10) unsigned | yes |  | FK → users.id | Admin who hid it |
| `created_at` | timestamp | no | current_timestamp() |  | Written at |
| `updated_at` | timestamp | no | current_timestamp() on update current_timestamp() |  | Last edit |

#### 5.2.10 `notifications`

In-app messages (FR-5.1), written by NotifyPartiesListener.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Notification id |
| `user_id` | int(10) unsigned | no |  | FK → users.id | Recipient |
| `message` | varchar(500) | no |  |  | Text shown in the bell dropdown |
| `link` | varchar(255) | yes |  |  | Internal path opened on click (open-redirect guarded) |
| `is_read` | tinyint(1) | no | 0 |  | 1 once opened or marked read |
| `created_at` | timestamp | no | current_timestamp() |  | Sent at |

#### 5.2.11 `menu_items`

Dynamic navigation tree, self-referencing (FR-4.6).

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Item id |
| `parent_id` | int(10) unsigned | yes |  | FK → menu_items.id | Parent item; NULL for a top-level item |
| `role_id` | tinyint(3) unsigned | yes |  | FK → roles.id | Portal that sees it; NULL = every role |
| `label` | varchar(60) | no |  |  | Text shown |
| `route` | varchar(150) | yes |  |  | Internal path; NULL for a heading with children |
| `icon` | varchar(30) | yes |  |  | Icon key |
| `sort_order` | smallint(6) | no | 0 |  | Order among siblings |
| `is_active` | tinyint(1) | no | 1 |  | 0 hides the item and its subtree |

#### 5.2.12 `audit_logs`

Who did what in the admin portal (FR-4.7), written by WriteAuditLogListener.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Entry id |
| `admin_id` | int(10) unsigned | yes |  | FK → users.id | Acting admin |
| `action` | varchar(50) | no |  |  | One of AuditLog::ACTIONS, e.g. technician.verify, request.cancel, menu.move, admin.create |
| `target_type` | varchar(30) | no |  | index | user, service_request, review, category or menu_item |
| `target_id` | int(10) unsigned | yes |  |  | Id of the target row |
| `reason` | varchar(500) | yes |  |  | Reason entered by the admin |
| `created_at` | timestamp | no | current_timestamp() | index | When |

#### 5.2.13 `login_attempts`

Failed sign-ins for throttling (FR-1.6, D8).

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `id` | int(10) unsigned | no | auto_increment | PK | Row id |
| `email` | varchar(191) | no |  | index | Email tried (lowercased) |
| `ip_address` | varchar(45) | no |  |  | Client IP (IPv4 or IPv6) |
| `attempted_at` | timestamp | no | current_timestamp() |  | When |

#### 5.2.14 `schema_migrations`

Applied migration scripts (database/install.php, Migrator).

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| `version` | varchar(100) | no |  | PK | Script name, e.g. 001_phase1_to_phase2 |
| `applied_at` | timestamp | no | current_timestamp() |  | When applied |

The Phase 1 tables `admins`, `customers` and `technicians` are still in the database. They are no longer read by the application. They are kept so that no data is lost (D9); §5.6 explains this.

### 5.3 Relationships and cardinality

| Relationship | Cardinality | Enforced by | On delete |
|---|---|---|---|
| role → users | 1 : N | `fk_users_role` | RESTRICT |
| user → customer profile | 1 : 0..1 | PK = FK `user_id` | CASCADE |
| user → technician profile | 1 : 0..1 | PK = FK `user_id` | CASCADE |
| category → technician profiles (specialty) | 1 : N | `fk_technician_profiles_category` | RESTRICT (D20: disable instead) |
| customer → requests | 1 : N | `fk_requests_customer` | RESTRICT |
| category → requests | 1 : N | `fk_requests_category` | RESTRICT |
| technician → assigned requests | 0..1 : N | `fk_requests_technician` | SET NULL |
| request → photos | 1 : 0..3 | `fk_attachments_request`; at most 3 checked in `RequestService` | CASCADE |
| request → offers | 1 : N, one per technician | `fk_offers_request`, `uq_offers_request_technician` | CASCADE |
| technician → offers | 1 : N | `fk_offers_technician` | RESTRICT |
| request → accepted offer | 0..1 : 0..1 | `fk_requests_accepted_offer` | SET NULL |
| request → review | 1 : 0..1 | `fk_reviews_request`, `uq_reviews_request` | CASCADE |
| user → notifications | 1 : N | `fk_notifications_user` | CASCADE |
| menu item → child items | 0..1 : N (self reference) | `fk_menu_items_parent` | CASCADE |
| admin → audit entries | 0..1 : N | `fk_audit_admin` | SET NULL (the history stays) |

Accounts are never hard-deleted. They are suspended (FR-4.3). That is why the user foreign keys on requests, offers and reviews are RESTRICT.

**CHECK constraints:**
- `chk_requests_budget`: budget 0–100000.
- `chk_requests_final_price` and `chk_offers_price`: price 1–100000.
- `chk_reviews_rating`: rating 1–5.
- `chk_technician_experience`: experience at most 60 years.
- `chk_technician_rating`: average rating NULL or 1–5.

### 5.4 Normalisation (3NF)

- **1NF:** every column holds one value. Photos are rows in `request_attachments`, not a list in one column. Menu children are rows that point to their parent.
- **2NF:** every table has a single-column primary key, so no column can depend on only part of a key.
- **3NF:** no column depends on another non-key column.
  - Role-specific fields live in `customer_profiles` and `technician_profiles`, not as nullable columns in `users`.
  - The category name lives only in `categories`. Requests and profiles store `category_id`.

**Deliberate denormalisation**, kept small and recalculated by the code that changes the source rows:

| Column | Derived from | Updated by |
|---|---|---|
| `technician_profiles.rating_avg`, `rating_count` | `reviews` | `ReviewRepository::refreshRating()` after every create or update |
| `technician_profiles.completed_jobs` | `service_requests` with status `completed` | `ServiceRequestRepository::completeJob()`, in the same transaction |
| `service_requests.final_price` | the accepted offer's `price_egp` | `OfferRepository::accept()`, in the same transaction |

These save a join or an aggregate on every listing page.

### 5.5 The self-referencing `menu_items` table

The navigation bar of every portal comes from `menu_items`. It is not hard-coded.

- `parent_id` points to another row of the same table. NULL means a top-level item.
- `role_id` picks the portal. NULL means every portal.
- A row with `route = NULL` is a heading that opens a dropdown.

**How the menu is built:**
1. `MenuRepository::activeForRole()` loads the active rows as a flat list.
2. `MenuService::buildTree()` attaches children to parents recursively, sorted by `sort_order` then `id`. It drops items whose parent is missing or disabled, and headings left with no children. A depth limit (`MAX_DEPTH`) stops runaway recursion.
3. `MenuService::markActive()` flags the current page and all of its ancestors.
4. `partials/menu.php` renders itself again for each item's children.

**Rules in the admin Menu Manager (D21):**
- An item cannot be moved under itself or one of its own descendants (`MenuService::wouldCreateCycle()`).
- The tree depth limit is kept.
- Deleting a parent deletes its subtree (`ON DELETE CASCADE`). The page asks for confirmation first.

The seeded tree is shown in the navigation map, §6.2.

### 5.6 Migration from Phase 1

| Step | Script | What it does |
|---|---|---|
| 0 | backup | A `mysqldump` of the Phase 1 database was taken before the first migration (Checkpoint 2). |
| 1 | `database/schema.sql` | Creates the Phase 2 tables with `CREATE TABLE IF NOT EXISTS` and `ADD COLUMN IF NOT EXISTS`. It can run again safely. |
| 2 | `migrations/001_phase1_to_phase2.sql` | Copies `admins`, `customers`, `technicians` into `users` and the profile tables. It skips rows that already exist (same role and email). Bcrypt hashes are copied unchanged, so Phase 1 passwords still work. Old specialty text is mapped to the 8 categories (D3). |
| 3 | `migrations/002_reference_data.sql` | Adds the menu tree and a default admin, only where missing (D17). |
| 4 | `database/seed.sql` | Optional demo data: customers, technicians, requests, offers, reviews. |

`database/install.php` runs the steps in order. `App\Database\Migrator` records each applied script in `schema_migrations`, so a script never runs twice. The Phase 1 tables are never dropped (D9).

---

## 6. User interface design

### 6.1 Screen inventory

Every page, with its route, controller method, view file and screenshot. All screenshots are in `docs/screenshots/`. They were taken with `node tools/screenshots.mjs` at 1366 × 768 (full page), plus three at 375 × 812 (phone).

**Public and sign-in pages** (`layouts/public.php`, `layouts/auth.php`)

| Page | Route | Controller@method | View | Screenshot |
|---|---|---|---|---|
| Landing | `GET /` | `HomeController@index` | `home/index.php` | [01](screenshots/01-landing.png), [09 phone](screenshots/09-landing-mobile.png) |
| Choose portal | `GET /select-role` | `HomeController@selectRole` | `home/select-role.php` | [02](screenshots/02-select-role.png) |
| Customer sign-in | `GET /customer/login` | `AuthController@showLogin` | `auth/login.php` | [03](screenshots/03-customer-login.png) |
| Customer sign-up | `GET /customer/signup` | `RegisterController@show` | `auth/signup-customer.php` | [04](screenshots/04-customer-signup.png) |
| Technician sign-in | `GET /technician/login` | `AuthController@showLogin` | `auth/login.php` | [05](screenshots/05-technician-login.png) |
| Technician sign-up | `GET /technician/signup` | `RegisterController@show` | `auth/signup-technician.php` | [06](screenshots/06-technician-signup.png) |
| Admin sign-in | `GET /admin/login` | `AuthController@showLogin` | `auth/login.php` | [07](screenshots/07-admin-login.png) |
| Error page (400/403/404/500) | any | `Kernel::errorPage` | `errors/error.php` | [08](screenshots/08-error-404.png) |

**Customer portal** (`layouts/dashboard.php`)

| Page | Route | Controller@method | View | Screenshot |
|---|---|---|---|---|
| Dashboard | `GET /customer/dashboard` | `DashboardController@customer` | `dashboard/customer.php` | [10](screenshots/10-customer-dashboard.png), [19 phone](screenshots/19-customer-dashboard-mobile.png) |
| My requests | `GET /customer/requests` | `CustomerRequestController@index` | `customer/requests/index.php` | [11](screenshots/11-customer-requests.png) |
| New request | `GET /customer/requests/new` | `CustomerRequestController@create` | `customer/requests/form.php` | [12](screenshots/12-customer-request-new.png) |
| Request detail (pending, no offers yet) | `GET /customer/requests/{id}` | `CustomerRequestController@show` | `customer/requests/show.php` | [13](screenshots/13-customer-request-pending.png) |
| Compare offers, sort | `GET /customer/requests/{id}?sort=` | `CustomerRequestController@show` | `customer/requests/show.php` | [20](screenshots/20-customer-compare-offers.png), [21](screenshots/21-customer-compare-offers-by-rating.png) |
| Request accepted | `GET /customer/requests/{id}` | `CustomerRequestController@show` | `customer/requests/show.php` | [15](screenshots/15-customer-request-accepted.png) |
| Completed + review | `GET /customer/requests/{id}` | `CustomerRequestController@show` | `customer/requests/show.php` | [16](screenshots/16-customer-request-completed-review.png) |
| Edit request | `GET /customer/requests/{id}/edit` | `CustomerRequestController@edit` | `customer/requests/form.php` | [14](screenshots/14-customer-request-edit.png) |
| Form actions (no page) | `POST /customer/requests`, `…/{id}/edit`, `…/{id}/cancel`, `…/{id}/offers/{offer}/accept`, `…/{id}/review` | `store`, `update`, `cancel`, `acceptOffer`, `review` | redirect | — |

**Technician portal**

| Page | Route | Controller@method | View | Screenshot |
|---|---|---|---|---|
| Dashboard | `GET /technician/dashboard` | `DashboardController@technician` | `dashboard/technician.php` | [30](screenshots/30-technician-dashboard.png) |
| Dashboard, not yet verified | same | same | + `partials/verification-banner.php` | [38](screenshots/38-technician-unverified-dashboard.png) |
| Find work: my specialty | `GET /technician/requests?area=` | `TechnicianController@feed` | `technician/feed.php` | [31](screenshots/31-technician-feed.png), [37 phone](screenshots/37-technician-feed-mobile.png) |
| Other specialties (read only) | `GET /technician/requests/other` | `TechnicianController@other` | `technician/other.php` | [32](screenshots/32-technician-other-specialties.png) |
| My offers | `GET /technician/offers` | `TechnicianController@offers` | `technician/offers.php` | [33](screenshots/33-technician-offers.png) |
| Active jobs | `GET /technician/jobs` | `TechnicianController@jobs` | `technician/jobs.php` | [34](screenshots/34-technician-jobs.png) |
| Reviews | `GET /technician/reviews` | `TechnicianController@reviews` | `technician/reviews.php` | [35](screenshots/35-technician-reviews.png) |
| Form actions (no page) | `POST /technician/requests/{id}/offers`, `/technician/offers/{id}`, `…/withdraw`, `/technician/jobs/{id}/start`, `…/complete` | `submitOffer`, `updateOffer`, `withdrawOffer`, `startJob`, `completeJob` | redirect | — |

**Admin portal**

| Page | Route | Controller@method | View | Screenshot |
|---|---|---|---|---|
| Overview (KPIs) | `GET /admin/dashboard` | `DashboardController@admin` | `dashboard/admin.php` | [40](screenshots/40-admin-dashboard.png), [51 phone](screenshots/51-admin-dashboard-mobile.png) |
| Technicians | `GET /admin/technicians` | `UserModerationController@technicians` | `admin/technicians.php` | [41](screenshots/41-admin-technicians.png) |
| Customers | `GET /admin/customers` | `UserModerationController@customers` | `admin/customers.php` | [42](screenshots/42-admin-customers.png) |
| Administrators | `GET /admin/admins` | `AdminAccountController@index` | `admin/admins.php` | [43](screenshots/43-admin-admins.png) |
| New administrator | `GET /admin/admins/new` | `AdminAccountController@create` | `admin/admins-create.php` | [44](screenshots/44-admin-admins-new.png) |
| Requests | `GET /admin/requests` | `MarketplaceController@requests` | `admin/requests.php` | [45](screenshots/45-admin-requests.png) |
| Reviews | `GET /admin/reviews` | `MarketplaceController@reviews` | `admin/reviews.php` | [46](screenshots/46-admin-reviews.png) |
| Categories | `GET /admin/categories` | `CategoryController@index` | `admin/categories.php` | [47](screenshots/47-admin-categories.png) |
| Menu Manager | `GET /admin/menu` | `MenuController@index` | `admin/menu.php` | [48](screenshots/48-admin-menu-manager.png) |
| Audit log | `GET /admin/audit-log` | `AuditLogController@index` | `admin/audit-log.php` | [49](screenshots/49-admin-audit-log.png) |
| Form actions (no page) | verify, revoke, suspend, reactivate, cancel request, hide/restore review, category and menu create/update/toggle/move/delete, admin create | `UserModerationController`, `MarketplaceController`, `CategoryController`, `MenuController`, `AdminAccountController` | redirect | — |

**Every signed-in role**

| Page | Route | Controller@method | View | Screenshot |
|---|---|---|---|---|
| Profile and password | `GET /profile` | `ProfileController@edit` | `profile/edit.php` | [18](screenshots/18-customer-profile.png), [36](screenshots/36-technician-profile.png) |
| Notifications | `GET /notifications` | `NotificationController@index` | `notifications/index.php` | [17](screenshots/17-customer-notifications.png), [50](screenshots/50-admin-notifications.png) |
| Bell dropdown | every dashboard page | `DashboardComposer` | `layouts/dashboard.php` | visible on every portal screenshot |

### 6.2 Navigation map

![Navigation map](diagrams/19-navigation.png)

*Figure 18. Pages per role. The portal menus come from `menu_items` (§5.5).*

### 6.3 Selected screens

![Landing page](screenshots/01-landing.png)

*Figure 19. Landing page. Categories, counts and the rating come from the database.*

![Compare offers](screenshots/20-customer-compare-offers.png)

*Figure 20. Customer compares offers. The Sort by list uses the Strategy pattern.*

![Technician feed](screenshots/31-technician-feed.png)

*Figure 21. Technician feed of open requests in their specialty.*

![Admin Menu Manager](screenshots/48-admin-menu-manager.png)

*Figure 22. Admin Menu Manager, editing the self-referencing menu tree.*

### 6.4 Design system as built

The look is the Phase 1 look. Phase 2 added CSS only at the end of the files (D13). These are the real tokens from `css/style.css` `:root`:

| Group | Tokens |
|---|---|
| Brand | `--primary` #123B65 (navy), `--secondary` #2563EB (blue), `--accent` #F59E0B (amber) |
| Surfaces | `--bg-page` #F4F8FC, `--bg-surface` #FFFFFF, `--bg-surface-alt` #F8FAFD, `--bg-muted` #EFF4F9 |
| Text | `--text-primary` #172B45, `--text-secondary` #5A6D85, `--text-muted` #8E9FAD |
| Borders | `--border-color` #E2EAF2, `--border-focus` #2563EB |
| Status | success #16A34A, warning #D97706, danger #DC2626, info #0284C7, each with a `-bg` and `-border` tint |
| Type | `--font-sans`: Plus Jakarta Sans, then system fonts |
| Radius | `--radius-sm` 6px, `--radius-md` 10px, `--radius-card` 16px, `--radius-lg` 20px, `--radius-full` |

**Shared components** (partials in `app/Views/partials/`):
- Status badge: `status_badge()` maps each status to a colour. `pending` is shown as "Open".
- Stat card (`stat-card.php`).
- Flash message (`flash.php`).
- Photo strip (`photo-strip.php`).
- Password field with a show/hide toggle (`password-field.php`).
- Role badge (`role-badge.php`).
- Verification banner (`verification-banner.php`).

### 6.5 Validation and error UX

Rules are checked on the server by `App\Core\Validator`. HTML5 attributes (`required`, `maxlength`, `type=email`, `pattern`, `min`/`max`, `accept`) repeat the same limits so most mistakes are caught before sending.

| Rule | Used for |
|---|---|
| `required`, `string`, `min_length`, `max_length` | All text fields (title ≤ 150, district ≤ 100, address details ≤ 255, preferred time ≤ 100, offer note ≤ 300, review ≤ 1000) |
| `email` | Sign-in, sign-up, profile; stored lowercased |
| `egyptian_phone` | Mobile numbers: `01` + 9 digits |
| `person_name` | Letters, spaces, hyphens, periods and apostrophes only |
| `password` | At least 8 characters with upper case, lower case, a digit and a symbol |
| `same` | Password confirmation |
| `integer`, `numeric`, `min`, `max`, `between`, `in` | Prices, budget, rating 1–5, experience, urgency, category |
| `image`, `max_file_size`, `max_files` | Up to 3 photos, JPG/PNG/WebP, ≤ 5 MB, ≤ 8000 × 8000 px |

**When a form fails:**
1. The page redirects back to the same form.
2. The old input is filled in again (passwords are not).
3. Each wrong field gets a red border and a message under it.
4. A business-rule error (for example "This request is no longer open") appears as a red flash at the top.
5. A success appears as a green flash.

### 6.6 Responsive behaviour

| Width | Behaviour |
|---|---|
| > 1024 px | Full layout: landing hero in two columns, 4 category cards per row |
| ≤ 1024 px | Landing card grids drop to 2 columns |
| ≤ 900 px | Two-column forms become one column; the welcome banner stacks |
| ≤ 768 px | Landing nav collapses into a ☰ menu and the hero becomes one column with the photo first. The portal top bar stacks. Tables scroll inside their own box. The bell dropdown spans the screen. |
| ≤ 600 px (landing), ≤ 480 px (portals) | Single column for cards and stat grids |
| `prefers-reduced-motion` | Animations off |

In Checkpoint 8, every page was measured at 375 px and 768 px with no horizontal page scroll. See the Testing Document.

---

## 7. Project plan and task distribution

### 7.1 Schedule

![Gantt chart](diagrams/18-gantt.png)

*Figure 23. Planned schedule for Fall 2026 (`diagrams/18-gantt.mmd`). The Phase 1 bars follow the course weeks; the Phase 2 bars show the checkpoints in order with their planned length. The Phase 2 discussion is on 19 December 2026.*

### 7.2 Team and task distribution

| # | Member | Role | Main work packages |
|---|---|---|---|
| 1 | Yassin Ehab Mohamed (2024/05457) | Team lead; MVC core and database | WP1, WP2; WP8 (tests for own module), WP9 (documents) |
| 2 | Ammar Tarek Abdelwaly (2024/02166) | Authentication and navigation | WP3; WP8 (tests for own module), WP9 (documents) |
| 3 | Kareem Wael Hassan (2024/06959) | Customer module | WP4; WP8 (tests for own module), WP9 (documents) |
| 4 | David Safwat Nagy (2024/03552) | Technician module and notifications | WP5, WP7; WP8 (tests for own module), WP9 (documents) |
| 5 | Abdullah Salah Ahmed (2024/03940) | Admin module | WP6; WP8 (tests for own module), WP9 (documents) |

Each student wrote the unit tests for their own module (WP8). The documents (WP9) were written by the whole team.

**Work packages:**

| WP | Work package | Checkpoint | Main files |
|---|---|---|---|
| WP1 | MVC core, routing, middleware, DI container | 1 | `app/Core`, `config/` |
| WP2 | Database schema, Phase 1 migration, seed, installer | 2 | `database/`, `app/Database` |
| WP3 | Authentication, roles, dynamic menu, profile | 3 | `AuthService`, `MenuService`, `Middleware/` |
| WP4 | Customer module: requests, photos, offers, reviews | 4 | `RequestService`, `OfferService`, `ReviewService`, `customer/` views |
| WP5 | Technician module: feed, offers, jobs | 5 | `TechnicianService`, `technician/` views |
| WP6 | Admin module: moderation, categories, menu manager, audit | 6 | `ModerationService`, `CategoryService`, `MenuManagerService`, `admin/` views |
| WP7 | Observer events and live notifications | 7 | `app/Events`, `app/Listeners`, `NotificationService` |
| WP8 | Quality: tests, security review, style, responsive | 8 | `tests/`, `tools/` |
| WP9 | Documents: SRS v2.0, SDD, Testing Document, Final Report | 9–12 | `docs/` |

### 7.3 Milestones

| Milestone | Date | Evidence | Status |
|---|---|---|---|
| Teams and ideas confirmed | Week 2 (Sep 2026) | Project proposal | Done |
| Phase 1 discussion: SRS + prototype | Week 6 (Oct 2026) | Tag `phase1-final` | Done |
| M1 Foundation + schema (CP1–2) | 09 Dec 2026 | `5c64d1c`, `a0fd3cc` | Done |
| M2 Three portals working (CP3–6) | 09–11 Dec 2026 | `6500692`, `9eca9cb`, `9168b8f`, `03ef380` | Done |
| M3 Integration + quality (CP7–8) | 11 Dec 2026 | `32491fb`, `9815f2b` | Done |
| M4 SDD (CP9) | 11 Dec 2026 | `05198c3`: this document | Done |
| M5 SRS v2.0 + Testing Document (CP10) | 12 Dec 2026 | `a0adb18`: `docs/SRS_v2.md`, `docs/TESTING.md` | Done |
| M6 Final report, fresh-install check, exports, tag `phase2-final` (CP12; deployment bonus skipped) | 12 Dec 2026 | `a437e9e`, `23163e5`: `docs/FINAL_REPORT.md`, `docs/*.docx`, `docs/*.pdf` | Done |
| Phase 2 discussion | 19 Dec 2026 | Complete system + documents | Planned |

---

## 8. Design decisions and rationale

The 26 decisions D1–D26 are recorded with their reasons in §3 of `docs/PHASE2_PLAN.md`. These are the ones that shape the design most:

| # | Decision | Effect on the design |
|---|---|---|
| D1, D2 | The project root stays the web root; old Phase 1 URLs redirect (301) | `index.php` is the front controller; `.htaccess` blocks the code folders |
| D7 | Constant classes instead of enums (PHP 8.0) | `RequestStatus`, `OfferStatus`, `Urgency` with `canTransition()` |
| D8, D11 | Login throttling table; one generic login error | `login_attempts`, `AuthService::attempt()` |
| D9, D16, D17 | Additive, re-runnable migration; email unique per role; reference data as a migration | §5.6 |
| D14 | No inline JavaScript; values passed in `data-*` attributes | Makes CSP `script-src 'self'` possible (D25) |
| D19, D20, D21 | Admin may cancel in-progress jobs; guarded deletes; menu cycle prevention | `isAdminCancellable()`, `CategoryService`, `wouldCreateCycle()` |
| D22, D23 | Observer for notifications and audit; notifications opened by POST | `EventDispatcher`, `/notifications/{id}/open` |
| D24, D25 | In-house PSR-12 checker; security headers and upload hardening | `tools/style-check.php`, §3.6 |

---

## 9. Traceability

`docs/TRACEABILITY.md` maps each functional requirement to its route, controller method, service method, automated test and manual test case. It is the evidence that the implementation matches this design.

---

## Appendix A. Diagram sources

All diagrams are Mermaid text files in `docs/diagrams/`. They were rendered to PNG with mermaid-cli 12.2 (`@mermaid-js/mermaid-cli`), using the local Chrome (`docs/diagrams/puppeteer.json`).

| File | Figure |
|---|---|
| `01-context.mmd` | 1. System context |
| `02-usecase-customer.mmd`, `03-usecase-technician.mmd`, `04-usecase-admin.mmd` | 2–4. Use cases |
| `05-architecture.mmd` | 5. Layered architecture |
| `06-class-core.mmd`, `07-class-domain.mmd` | 6–7. Class diagrams |
| `08-seq-login.mmd` … `14-seq-dynamic-menu.mmd` | 8–14. Sequence diagrams |
| `15-state-request.mmd`, `16-state-offer.mmd` | 15–16. State diagrams |
| `17-erd.mmd` | 17. ERD |
| `19-navigation.mmd` | 18. Navigation map |
| `18-gantt.mmd` | 23. Gantt chart |
| `20-activity-request.mmd` | 16b. Activity diagram |

To render them again (after `npm install` of mermaid-cli):

```powershell
Get-ChildItem docs/diagrams/*.mmd | ForEach-Object { node_modules/.bin/mmdc -p docs/diagrams/puppeteer.json -c docs/diagrams/mermaid-config.json -i $_.FullName -o ($_.FullName -replace '\.mmd$', '.png') -s 2 -b white }
```
