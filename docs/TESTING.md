# HomeFix — Testing Document

| | |
|---|---|
| **Project** | HomeFix: home-repair services marketplace |
| **Course** | Software Engineering, MIU, Fall 2026 |
| **Document** | Testing Document, version 1.0 (Phase 2) |
| **Team** | Yassin Ehab Mohamed (2024/05457); Ammar Tarek Abdelwaly (2024/02166); Kareem Wael Hassan (2024/06959); David Safwat Nagy (2024/03552); Abdullah Salah Ahmed (2024/03940) |
| **Build tested** | Git `main` after Checkpoint 9 (`3a783b0`) plus the Checkpoint 10 test tools |
| **Related** | `docs/SRS_v2.md` (requirements), `docs/SDD.md` (design), `docs/TRACEABILITY.md` (requirement → test) |

## Summary of results

| Test level | Tool | Cases | Passed | Failed | Evidence |
|---|---|---|---|---|---|
| Automated unit and integration tests | PHPUnit 9.6 (`composer test`) | 242 tests, 880 assertions | 240 | 0 | [phpunit.txt](test-results/phpunit.txt), [junit.xml](test-results/junit.xml) |
| System test cases (functional) | `tools/system-tests.php` | 40 | 40 | 0 | §4, [system-tests.md](test-results/system-tests.md) |
| Validation test cases | `tools/system-tests.php` | 10 | 10 | 0 | §5 |
| Security test cases | `tools/system-tests.php` + `tools/security-smoke.php` | 10 + 23 | 10 + 23 | 0 | §6 |
| All pages under `E_ALL` | `tools/crawl.php` | 99 requests, 5 roles | 99 | 0 | §6.3 |
| UI, responsive, browser | `tools/browser-check.mjs` | 12 layout runs (25 pages × 3 widths) + 8 behaviours | all | 0 | §7, [browser-check.md](test-results/browser-check.md) |
| Code style (PSR-12) | `composer style` | 220 files | 0 errors | — | §2.4 |

**Exit criteria met:** every automated test and every system test case passes on a fresh installation. No defect is open (§8).

**Not yet covered:** Microsoft Edge could not be automated on the test machine (§7.3), and no code-coverage percentage was measured (§3.4).

---

## 1. Test plan

### 1.1 Scope

**In scope:**
- Every functional requirement FR-1.1 to FR-5.1 for all three roles: customer, technician and administrator.
- Every create, read, update and delete flow.
- Server-side validation of every form.
- The security requirements: CSRF, SQL injection, XSS, IDOR, role escalation, suspension, throttling, uploads and open redirects.
- Layout on desktop, tablet and phone.
- The Phase 1 to Phase 2 database migration and a fresh installation.

**Out of scope:** load testing, penetration testing by a third party, e-mail and SMS delivery (not part of the system), and payment (not part of the system).

### 1.2 Objectives

1. Show that each requirement in the SRS is implemented and behaves as specified.
2. Show that invalid input is refused with a clear message and never stored.
3. Show that one user cannot see or change another user's data, and cannot use another role's portal.
4. Show that the pages work on the screen sizes and browsers the users have.
5. Record every defect found and its fix.

### 1.3 Approach

| Level | What is tested | How |
|---|---|---|
| Unit | Services, validator, router, kernel, middleware, models, sorting strategies, events | PHPUnit with in-memory fake repositories (`tests/Fakes`), no database |
| Component (integration) | PDO repositories, transactions, schema constraints, migrations | PHPUnit against a temporary MySQL database `homefix_phpunit_*`, created and dropped by the test |
| System | Complete user flows through the real web server | `tools/system-tests.php` acts as a browser: it opens the form, reads the CSRF token and hidden fields, posts, follows the redirect, then checks the page and the database |
| Security | Attacks from the OWASP Top 10 that apply to this application | System test cases TC-SEC-*, plus `tools/security-smoke.php` against the live site |
| Robustness | Every reachable page for every role, with all PHP warnings turned into errors | `tools/crawl.php` |
| UI | Layout, console errors, JavaScript behaviour | `tools/browser-check.mjs` in headless Chrome; manual checks in desktop Google Chrome (DevTools device mode) |

The system test cases are written like manual test cases: pre-condition, steps, test data, expected result. They are executed by a script so that they can be repeated exactly before every release. The same flows were also clicked through by hand in the browser at the end of each checkpoint.

### 1.4 Test environment

| Item | Version |
|---|---|
| Operating system | Windows 11 Pro |
| Web server | Apache 2.4.58 (XAMPP), `mod_rewrite` on |
| PHP | 8.0.30, `error_reporting = E_ALL` |
| Database | MariaDB 10.4.32 |
| Test framework | PHPUnit 9.6.39 |
| Browser | Google Chrome 158 (headless through Puppeteer, and desktop Chrome for manual checks) |
| Node.js (for browser tools) | 24 |

**System test site.** The system tests change data: they create accounts, requests, offers, reviews, categories and menu items, and they suspend users. They therefore never run against the real database `homefix_db`; the script refuses that name. A separate copy of the code is served at `http://localhost/HomeFix_systest/` (a git worktree with its own `.env`). It uses a database created fresh for the run:

```powershell
C:\xampp\php\php.exe database\install.php --database=homefix_systest_cp13 --seed
```

```powershell
C:\xampp\php\php.exe tools\system-tests.php --base=http://localhost/HomeFix_systest --database=homefix_systest_cp13
```

### 1.5 Test data

The seed file `database/seed.sql` provides:
- the demo accounts listed in the README: 4 customers, 8 technicians (one awaiting verification, one suspended) and 1 admin;
- requests in every status;
- offers, reviews, notifications and audit entries.

The system tests add their own accounts with a time stamp in the e-mail (for example `tc.customer.231045@example.com`), so a run never depends on an earlier run.

### 1.6 Roles

| Role | Responsibility | Member |
|---|---|---|
| Unit test author | PHPUnit tests | |
| Test plan, system tests, defect log | Plan, execution, defect reports, retest, exit decision | |

### 1.7 Entry and exit criteria

| | Criteria |
|---|---|
| **Entry** | The code builds (no PHP syntax errors); `database/install.php` installs on an empty database; Apache and MySQL are running |
| **Exit** | 100 % of PHPUnit tests pass; 100 % of system test cases pass on a fresh install; no open defect of severity High or Medium; every FR has at least one automated test and one system test case (TRACEABILITY.md §8) |
| **Suspension** | Stop and fix when the install fails or more than 10 % of system cases fail |

---

## 2. Automated tests (PHPUnit)

### 2.1 How to run

```powershell
C:\xampp\php\php.exe composer.phar test
```

The integration tests need MySQL. Without it they are skipped, not failed.

### 2.2 Result

```
PHPUnit 9.6.39 by Sebastian Bergmann and contributors.
Time: 00:29.189, Memory: 18.00 MB
OK (242 tests, 880 assertions)
```

The full list of test names (`--testdox`) is in [test-results/phpunit.txt](test-results/phpunit.txt). The machine-readable result is in [test-results/junit.xml](test-results/junit.xml).

### 2.3 Inventory

Counts include data-provider cases.

| Test class | Tests | What it covers | Requirements |
|---|---|---|---|
| `AuditServiceTest` | 3 | Audit entries, filters, labels | FR-4.7 |
| `AuthMiddlewareTest` | 6 | Guest/auth/role middleware, suspended user signed out | FR-1.4, FR-4.3 |
| `AuthServiceTest` | 10 | Login, generic errors, throttling, suspended message, logout | FR-1.1–1.6 |
| `CategoryServiceTest` | 7 | Category create, rename, toggle, guarded delete | FR-4.4 |
| `ContainerViewHelpersTest` | 9 | DI container, view rendering and escaping, url()/asset() helpers, status badges | NFR-1.4, FR-2.2 |
| `CsrfMiddlewareTest` | 2 | Missing token 403, oversized upload message | NFR-1.2, FR-2.1 |
| `CustomerModuleTest` | 14 | Create/edit request with photos, required location/time validation, history, sort, accept, cancel, review | FR-2.1–2.5 |
| `EventDispatcherTest` | 7 | Observer: listener order, failures, notification and audit listeners | FR-5.1, FR-4.7 |
| `KernelTest` | 9 | Dispatch, middleware order, 404/500 pages, CSRF, validation redirect, open-redirect guard | FR-1.4, NFR-1.2 |
| `MenuManagerServiceTest` | 12 | Menu CRUD, cycle and depth rules, move, toggle | FR-4.6 |
| `MenuServiceTest` | 7 | Recursive tree build, active item, role filter | FR-4.6 |
| `MigratorTest` | 5 | Schema, Phase 1 migration re-run, seed consistency, menu tree, foreign keys and CHECK constraints | FR-4.6, NFR-3.2, data integrity |
| `ModerationServiceTest` | 13 | Verify/revoke, suspend/reactivate, admin cancel, hide/restore reviews | FR-4.2, FR-4.3, FR-4.5 |
| `NotificationServiceTest` | 15 | Paging, open, mark read, owner checks, safe links | FR-5.1 |
| `OfferSorterTest` | 12 | Strategy pattern: price, rating, ETA ordering | FR-2.3 |
| `RepositoriesTest` | 22 | Every PDO repository against MySQL: transactions, joins, counters, ownership | All FRs |
| `RequestStatusTest` | 3 | Request lifecycle transitions and who may cancel | FR-2.5, FR-3.3, FR-4.5 |
| `RequestTest` | 8 | Base path, input trimming, HTTPS detection, oversized POST detection | FR-2.1 |
| `RouterTest` | 10 | Route matching, parameters, 404/405, HEAD, middleware groups | FR-1.4 |
| `SessionCsrfTest` | 6 | Flash messages, CSRF token verify and rotate | NFR-1.2 |
| `SqlScriptTest` | 8 | SQL file splitter used by the installer | NFR-3.2 |
| `TechnicianServiceTest` | 10 | Feed, offers (send/edit/withdraw/budget), guards, start/complete | FR-3.1–3.3 |
| `ServiceRequestBuilderTest` | 2 | Builder: only the steps called, defaults, refuses an incomplete request | FR-2.1 |
| `UserFactoryTest` | 4 | Factory Method: each creator builds its own product; shared steps in the creator; admin overrides the phone; rating label | FR-1.1, FR-1.2, FR-3.4 |
| `UserServiceTest` | 9 | Registration, uniqueness, admin creation, profile, password change | FR-1.1–1.3, FR-1.7 |
| `ValidatorTest` | 29 | Every validation rule incl. Egyptian phone, password strength, Arabic names, images | FR-1.1, FR-2.1, FR-3.2 |
| **Total** | **242** | | |

### 2.4 Static checks

| Check | Command | Result |
|---|---|---|
| PHP syntax | `php -l` on every changed file | No errors |
| PSR-12 style | `composer style` | 220 files, 0 errors (warnings are long message strings and SQL, allowed by PSR-12's soft line limit, D24) |

### 2.5 Coverage

No code-coverage driver (Xdebug or PCOV) is installed in XAMPP, so no line-coverage percentage was measured. Coverage by requirement is complete: every FR has at least one automated test (TRACEABILITY.md §8). To measure line coverage, install PCOV and run `vendor/bin/phpunit --coverage-text`.

---

## 3. Test-case conventions

| Prefix | Area | Section |
|---|---|---|
| TC-PUB | Public pages | §4.1 |
| TC-AUTH | Sign-up, sign-in, sessions, profile | §4.2 |
| TC-CUS | Customer portal | §4.3 |
| TC-TEC | Technician portal | §4.4 |
| TC-ADM | Admin portal | §4.5 |
| TC-NOT | Notifications | §4.6 |
| TC-VAL | Validation | §5 |
| TC-SEC | Security | §6 |

"Actual result" is what the run recorded: the HTTP status, the redirect, the message on the page and the values read back from the database. The cases depend on each other in the order listed (for example, TC-CUS-05 accepts the offer sent in TC-TEC-02), so a run always executes all of them in order.

---

## 4. System test cases

Run on a fresh install (`homefix_systest_cp13`): **60 of 60 passed** (run on 2026-12-17 21:31, PHP 8.0.30).

### 4.1 Public pages

| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|---|
| TC-PUB-01 | Landing | Landing page shows live categories and figures | Seed data installed | 1. Open / | — | HTTP 200; every active category is listed; the verified-technician count equals the database | HTTP 200; 8 of 8 categories shown; "6 Verified" shown | Pass |
| TC-PUB-02 | Landing | Portal choice page links to all three portals | — | 1. Open /select-role | — | HTTP 200; links to /customer/login, /technician/login and /admin/login | HTTP 200; 3 of 3 portal links | Pass |

### 4.2 Authentication and accounts

| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|---|
| TC-AUTH-01 | FR-1.1 | Customer signs up | Email not registered | 1. Open /customer/signup<br>2. Fill every field<br>3. Press Create Account | Name: Test Customer; email tc.customer.230358@example.com; phone 010…; password Test@1234 | Redirect to /customer/login with "Account created successfully"; users row with role 1, lowercased email, bcrypt hash; customer_profiles row | Redirect /customer/login; user #14 role 1, email "tc.customer.230358@example.com", hash \$2y\$…; profile rows 1 | Pass |
| TC-AUTH-02 | FR-1.1, FR-1.4 | Customer signs in and reaches the dashboard | TC-AUTH-01 passed | 1. Open /customer/login<br>2. Enter email and password<br>3. Press Sign In | tc.customer.230358@example.com / Test@1234 | Redirect to /customer/dashboard; dashboard greets the customer by name | Redirect /customer/dashboard; dashboard HTTP 200, name shown | Pass |
| TC-AUTH-03 | FR-1.2 | Technician signs up and waits for verification | Email not registered | 1. Open /technician/signup<br>2. Fill every field, specialty Plumbing<br>3. Press Create Account<br>4. Sign in | tc.tech.230358@example.com / Test@1234, 6 years | Redirect to /technician/login with the review notice; profile is_verified = 0; every active admin gets a notification; dashboard shows the verification banner | Redirect /technician/login; is_verified='0'; admin notifications +1 (admins 1); banner shown | Pass |
| TC-AUTH-04 | FR-1.3 | Administrator signs in | Seed admin exists | 1. Open /admin/login<br>2. Sign in | admin@homefix.com / seed password | Redirect to /admin/dashboard; HTTP 200 | Redirect /admin/dashboard; dashboard HTTP 200 | Pass |
| TC-AUTH-05 | FR-1.5 | Sign out ends the session | Signed in as a customer | 1. Press Logout<br>2. Open /customer/dashboard | — | Logout redirects; the session cookie is expired; the dashboard then redirects to /customer/login | Logout HTTP 302; cookie expired yes; dashboard afterwards → /customer/login | Pass |
| TC-AUTH-06 | FR-1.6 | Wrong password and unknown email give the same message | — | 1. Sign in with a wrong password<br>2. Sign in with an unknown email | sara.ahmed@example.com / Wrong@123; nobody@example.com | Both show "Invalid email or password." and stay on the login page | wrong password: generic message; unknown email: generic message | Pass |
| TC-AUTH-07 | FR-1.7 | Customer edits the profile and changes the password | Signed in (TC-AUTH-02) | 1. Open /profile<br>2. Change the name, press Save<br>3. Change the password<br>4. Sign in again with the new password | Name "Test Customer Edited"; new password New@12345 | Both forms show a success message; the name is stored; the old password stops working and the new one works | profile saved: yes; password changed: yes; name "Test Customer Edited"; old password refused; new password works | Pass |
| TC-AUTH-08 | FR-1.4 | A customer cannot sign in through the technician portal | — | 1. Sign in on /technician/login with a customer account | sara.ahmed@example.com / seed password | Login refused with the generic message | Redirect /technician/login with generic message | Pass |
| TC-AUTH-09 | FR-1.6, FR-4.3 | A suspended account cannot sign in | khaled.nabil@example.com is suspended in the seed | 1. Sign in with the correct password | khaled.nabil@example.com / seed password | Login refused with the suspended-account message | Redirect /customer/login, suspended message shown | Pass |
| TC-AUTH-10 | FR-1.4 | A signed-in user opening a login page goes to their dashboard | Signed in as the test customer | 1. Open /customer/login | — | Redirect to /customer/dashboard | HTTP 302 → /customer/dashboard | Pass |

### 4.3 Customer

| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|---|
| TC-CUS-01 | FR-2.1 | Create a request with a photo | Signed in as the test customer | 1. Open /customer/requests/new<br>2. Fill the form, attach 1 PNG photo<br>3. Press Submit | Plumbing, "TC kitchen tap leaking", Today, Evening, 600 EGP, Maadi, leak.png | Redirect to the new request page with a success message; status pending ("Open"); 1 attachment with a 32-hex file name that is served as image/png | Request #32, status pending; attachment 51561428d3ca36c0196b77658feaac5f.png; photo HTTP 200 | Pass |
| TC-CUS-02 | FR-2.1 | Edit a pending request and remove its photo | TC-CUS-01 passed | 1. Open the request, press Edit<br>2. Change the title, tick Remove on the photo<br>3. Press Save | Title "… (edited)" | Redirect with "Your request has been updated."; title changed; 0 attachments | title "TC kitchen tap leaking 230358 (edited)"; attachments 0 | Pass |
| TC-CUS-03 | FR-2.2 | Request history shows only the customer's own requests | Sara and the test customer both have requests | 1. Sign in as Sara<br>2. Open /customer/requests | sara.ahmed@example.com | Every request of Sara is listed; the test customer's request is not; the search box is present | 5 of 5 own requests listed; other customer's request not shown; search box present | Pass |
| TC-CUS-04 | FR-2.3 | Customer compares offers sorted by price and by rating | Ahmed 550 EGP (rating 5.0), Youssef 450 EGP (rating 4.0) | 1. Open the request<br>2. Sort by Lowest price<br>3. Sort by Top rated | ?sort=price, ?sort=rating | Price order: Youssef before Ahmed; rating order: Ahmed before Youssef | price: Youssef, Ahmed; rating: Ahmed, Youssef | Pass |
| TC-CUS-05 | FR-2.3 | Customer accepts one offer | Two pending offers on the request | 1. Press Accept Offer on Ahmed's offer | — | Request accepted, Ahmed assigned, final price 550; Youssef's offer rejected; both technicians notified; the customer can no longer edit the request | status accepted, assigned #6, price 550.00; other offer rejected; notifications Ahmed +1, Youssef +1; edit page HTTP 302 | Pass |
| TC-CUS-06 | FR-2.4 | Customer reviews the completed job, then edits the review | TC-TEC-05 passed | 1. Open the request<br>2. Choose 4 stars, write a comment, submit<br>3. Change to 5 stars, submit | rating 4 then 5 | "Thank you for your review!", then "Your review has been updated."; one review row with rating 5; Ahmed's rating_avg equals the average of his reviews | first: created; second: updated; review rows 1, rating 5; rating_avg 5.00 (computed 5.00) | Pass |
| TC-CUS-07 | FR-2.5 | Customer cancels a pending request | A new pending request with one offer | 1. Create a request<br>2. Ahmed sends an offer<br>3. Customer enters a reason and presses Cancel Request | reason "Fixed it myself" | Status cancelled with the reason and cancelled_by; the pending offer becomes rejected; Ahmed is notified | #33 cancelled, reason "Fixed it myself"; offer rejected; Ahmed notifications +1 | Pass |
| TC-CUS-08 | FR-2.1, FR-2.5 | A closed request cannot be edited or cancelled again | TC-CUS-07 passed | 1. Open /customer/requests/{id}/edit<br>2. Post Cancel again | the cancelled request | Edit redirects to the request with "can no longer be edited"; second cancel shows "can no longer be cancelled." | edit → /customer/requests/33; messages: edit shown, cancel shown | Pass |

### 4.4 Technician

| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|---|
| TC-TEC-01 | FR-3.1 | Feed shows open requests in the technician's specialty and filters by area | TC-CUS-01 passed (Plumbing request in Maadi) | 1. Sign in as Ahmed (Plumbing)<br>2. Open /technician/requests<br>3. Filter by area "Maadi", then "Zamalek" | ahmed.hassan@example.com | The new request is listed; it stays with area=Maadi and disappears with area=Zamalek; no Electrical request is listed | all: listed; Maadi: listed; Zamalek: hidden; Electrical request in feed: no | Pass |
| TC-TEC-02 | FR-3.2 | Technician sends an offer | Ahmed verified, request pending | 1. On the request card press Negotiate<br>2. Enter price, time, note<br>3. Press Send Offer | 550 EGP, "Tomorrow 10 am", materials included | Redirect to /technician/offers with "Your offer of 550 EGP has been sent"; offer row pending; the customer gets a notification | offer #16 pending at 550.00 EGP; customer notifications +1 | Pass |
| TC-TEC-03 | FR-3.2 | Technician accepts the customer's posted budget | Youssef verified, request pending with budget 600 EGP | 1. Press Accept Budget<br>2. Enter the time<br>3. Press Confirm | mode=budget, price field sent as 1 EGP to prove it is ignored | Offer stored at the posted budget (600 EGP), not the submitted price | offer #17 price 600.00 EGP | Pass |
| TC-TEC-04 | FR-3.2 | Technician edits, withdraws and re-sends an offer | TC-TEC-03 passed | 1. Open /technician/offers<br>2. Edit the price to 450<br>3. Withdraw<br>4. Send a new offer at 450 | Youssef, 450 EGP | Edit shows "Your offer has been updated."; withdraw sets status withdrawn; a new pending offer at 450 EGP can be sent | edit saved; after withdraw status withdrawn; re-sent offer pending at 450.00 EGP | Pass |
| TC-TEC-05 | FR-3.3 | Assigned technician starts and completes the job | TC-CUS-05 passed | 1. Open /technician/jobs<br>2. Press Start Job<br>3. Press Mark Completed | Ahmed | The jobs page shows the customer's phone; status in_progress, then completed with completed_at set; completed_jobs + 1 | phone on jobs page: shown; after start: in_progress; after complete: completed at 2026-12-12 00:04:04; completed_jobs 1 → 2 | Pass |
| TC-TEC-09 | FR-3.3 | A technician who is not assigned cannot change the job | Request assigned to Ahmed | 1. As Youssef, post Mark Completed for Ahmed's job | Youssef | Refused (no change to the request) | HTTP 404; request unchanged: yes | Pass |
| TC-TEC-06 | FR-3.4 | Technician sees badge, rating and the new review | TC-CUS-06 passed | 1. As Ahmed, open /technician/dashboard<br>2. Open /technician/reviews | Ahmed | Dashboard shows "Verified" and the rating from the database; reviews page shows the comment | badge shown; rating 5.00 shown; review listed | Pass |
| TC-TEC-07 | FR-3.2 | An unverified technician cannot send an offer | karim.adel@example.com is not verified | 1. Sign in as Karim<br>2. Post an offer on an open request | Karim, 300 EGP | Refused with the verification message; no offer row | request #1; message shown; offer rows 0 | Pass |
| TC-TEC-08 | FR-3.2 | A technician cannot send an offer outside their specialty | An open Electrical request exists | 1. As Ahmed (Plumbing), post an offer on an Electrical request | Ahmed | Refused with "only send offers on requests in your registered specialty"; no offer row | request #34; message shown; offer rows 0 | Pass |

### 4.5 Administrator

| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|---|
| TC-ADM-01 | FR-4.1 | Dashboard KPIs match the database | Signed in as admin | 1. Open /admin/dashboard | — | Total requests, customers and verified technicians shown equal the database counts | HTTP 200; requests 22 shown, customers 5 shown, technicians 9 shown | Pass |
| TC-ADM-02 | FR-4.2 | Admin verifies the new technician | TC-AUTH-03 passed | 1. Open /admin/technicians<br>2. Press Verify on Test Technician | tc.tech.230358@example.com | is_verified = 1 with verified_by = this admin and verified_at set; audit row technician.verify; the technician is notified and can now send offers | is_verified 1, verified_by #1 at 2026-12-12 00:04:06; audit rows 1; technician notifications 1 | Pass |
| TC-ADM-03 | FR-4.3 | Admin suspends a customer who is signed in, then reactivates | Second test customer signed in | 1. Customer 2 signs up and signs in<br>2. Admin presses Suspend on /admin/customers<br>3. Customer 2 opens any page<br>4. Admin presses Reactivate | tc.customer2.230358@example.com | Status suspended; customer 2 is signed out on the next request with the suspended message; after reactivation customer 2 can sign in | status after suspend: suspended; next request → /customer/login (suspended message); after reactivate sign-in → /customer/dashboard | Pass |
| TC-ADM-04 | FR-4.4 | Admin creates, renames, disables and deletes a category; a used one cannot be deleted | Signed in as admin | 1. Add a category<br>2. Rename it<br>3. Disable it<br>4. Delete it<br>5. Try to delete Plumbing | "Pool Care 230358" | Create, rename and delete succeed with messages; a disabled category is missing from the technician sign-up list; deleting Plumbing is refused and it stays | created #9; renamed yes; is_active after toggle 0; on sign-up list no; deleted yes; Plumbing still present yes | Pass |
| TC-ADM-05 | FR-4.5 | Admin cancels a request; a reason is required | Open Electrical request from TC-TEC-08 | 1. Open /admin/requests<br>2. Press Cancel with an empty reason<br>3. Enter a reason and press Cancel | reason "Duplicate request" | Empty reason shows "Cancellation reason is required."; with a reason the request is cancelled, an audit row request.cancel is written and the customer is notified | empty reason: refused "Please correct the highlighted fields and try again." / "Cancellation reason is required.", status stayed pending; with reason: cancelled "Duplicate request"; audit rows 1; customer notifications +1 | Pass |
| TC-ADM-06 | FR-4.5, FR-3.4 | Admin hides a review, then restores it | Review from TC-CUS-06 | 1. Open /admin/reviews<br>2. Press Hide<br>3. Check Ahmed's reviews page<br>4. Press Restore | — | is_hidden = 1, hidden_by = admin; the comment disappears from the technician's reviews page; rating_avg unchanged (D5); restore sets is_hidden = 0 | hidden 1 by #1; on technician page not shown; rating_avg 5.00 → 5.00; after restore is_hidden 0 | Pass |
| TC-ADM-07 | FR-4.6 | Admin adds a menu item under a heading; it appears in that portal's menu; a cycle is refused | Signed in as admin | 1. Open /admin/menu<br>2. Add "Help Centre" under the customer "Account" heading, route /profile<br>3. Open the customer dashboard<br>4. Try to make "Account" a child of "Help Centre"<br>5. Delete "Help Centre" | label "Help Centre" | Item saved with parent_id = Account (shared by all portals); the customer menu shows it; the cycle is refused with an error; delete removes it | item #47 parent #10; in customer menu yes; cycle refused; deleted yes | Pass |
| TC-ADM-10 | FR-1.3 | Admin creates another administrator who can then sign in | Signed in as admin | 1. Open /admin/admins/new<br>2. Fill name, email, password<br>3. Sign in as the new admin | tc.admin.230358@example.com | Message "Admin account for … created."; audit row admin.create; the new admin reaches /admin/dashboard | user #17; audit rows 1; sign-in → /admin/dashboard | Pass |
| TC-ADM-08 | FR-4.7 | Audit log lists the actions above | TC-ADM-02 … TC-ADM-10 ran | 1. Open /admin/audit-log | — | Entries for technician.verify, user.suspend, user.reactivate, category.create, category.delete, request.cancel, review.hide, review.restore, menu.create, menu.delete and admin.create, newest first, with the admin name | HTTP 200; 11 of 11 action types recorded | Pass |

### 4.6 Notifications

| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|---|
| TC-NOT-01 | FR-5.1 | Unread count, and opening a notification | The test customer has unread notifications (offers, job, review request) | 1. Read /notifications/unread-count<br>2. Open /notifications<br>3. Click the newest notification | — | JSON count equals unread rows; clicking marks it read, lowers the count by 1 and redirects to its internal link | count 9 (DB 9); opened #31 → /customer/requests/34; is_read 1; count now 8 | Pass |
| TC-NOT-02 | FR-5.1 | Mark all notifications as read | Unread notifications remain | 1. Press Mark all as read | — | Unread count becomes 0; other users' notifications are untouched | own unread 0; others unread 15 → 15 | Pass |

---

## 5. Validation test cases

Boundary and invalid input for each form. In every case the form is shown again with the message under the field, the other input is kept, and nothing is stored.

| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|---|
| TC-VAL-01 | FR-1.1 | Sign-up with empty fields shows an error under each field and keeps the input | — | 1. Leave name, email and password empty, type an address<br>2. Press Create Account | address "Kept address" | Back on the form; "is required" messages; the address is filled in again; no account created | 4 "is required" messages; address kept yes | Pass |
| TC-VAL-02 | FR-1.1 | Invalid Egyptian phone number is refused | — | 1. Enter phone 0123 and submit | phone "0123" | Phone error shown; no account | phone error shown | Pass |
| TC-VAL-03 | FR-1.1 | Weak password and mismatched confirmation are refused | — | 1. Password "password"<br>2. Password Test@1234 with confirmation Test@9999 | — | Strength message (upper case letter required); "must match" message | strength message shown; mismatch message shown | Pass |
| TC-VAL-08 | FR-1.1 | An email that is already registered is refused | sara.ahmed@example.com exists | 1. Sign up with Sara's email | SARA.AHMED@example.com | Email error "already" shown; no second account | message shown; accounts with that email 1 | Pass |
| TC-VAL-04 | FR-2.1 | Photo checks: not an image, over 5 MB, more than 3 files | Signed in as a customer | 1. Attach a .txt renamed to .jpg<br>2. Attach a 5.2 MB PNG<br>3. Attach 4 photos | notes.jpg, huge.png, 4 × leak.png | "Only JPG, PNG or WebP images are allowed."; "Each file must be 5 MB or smaller."; "You can upload up to 3 photos per request."; no request created in any case | fake image: refused "Please correct the highlighted fields and try again." / "Only JPG, PNG or WebP images are allowed."; 5.2 MB: refused "Please correct the highlighted fields and try again." / "Each file must be 5 MB or smaller."; 4 files: refused "Please correct the highlighted fields and try again." / "You can upload up to 3 photos per request."; requests created 0 | Pass |
| TC-VAL-05 | FR-2.1 | Request title over 150 characters and short description are refused | Signed in as a customer | 1. Title of 151 characters, description "Too short" | 151 × "a" | Title length error; description "at least 20 characters" error; old input kept | title error shown; description error shown | Pass |
| TC-VAL-06 | FR-3.2 | Offer price must be a number from 1 to 100000 | Ahmed signed in, an open Plumbing request | 1. Price 0<br>2. Price 100001<br>3. Price "abc" | 0, 100001, abc | Each refused with a price error; no offer row | 0: refused "Please correct the highlighted fields and try again." / "Price must be between 1 and 100000."; 100001: refused "Please correct the highlighted fields and try again." / "Price must be between 1 and 100000."; abc: refused "Please correct the highlighted fields and try again." / "Price must be a number."; offer rows 0 | Pass |
| TC-VAL-07 | FR-2.4 | Review rating outside 1–5 is refused | A completed request of the test customer | 1. Post rating 6 | rating 6 | "Please select a rating."; stored rating unchanged | message shown; stored rating 5 | Pass |
| TC-VAL-09 | FR-4.4 | Category name must be unique and use allowed characters | Signed in as admin | 1. Add "Plumbing"<br>2. Add "&lt;b&gt;Bad&lt;/b&gt;" | — | Both refused with a name error; no new category | duplicate refused "Please correct the highlighted fields and try again." / "A category with this name already exists."; bad characters refused "Please correct the highlighted fields and try again." / "Category name may contain letters, numbers, spaces and & / , . &#039; - only."; categories 8 → 8 | Pass |
| TC-VAL-10 | FR-2.1 | Empty district, address and preferred time are refused | Signed in as a customer | 1. Leave district, location_details and preferred_time empty, type a title and submit | title kept; empty district, address, preferred time | Errors shown for all 3 fields; old title input kept; no request created | district=ok address=ok time=ok old_title=ok created=0 | Pass |

**Other validation rules covered by unit tests** (`ValidatorTest`, `UserServiceTest`, `CustomerModuleTest`, `TechnicianServiceTest`, `MenuManagerServiceTest`, `CategoryServiceTest`):
- Arabic letters accepted in names and length counted in characters, not bytes.
- Phone numbers that are unique per role.
- Technician experience 0–60 years.
- Menu route format and depth limit.
- Category icon from the list only.
- A 0 × 0 image and a 9000 × 9000 image refused.
- Upload error codes from PHP turned into clear messages.
- Required request location and scheduling fields (`district`, `location_details`, and `preferred_time`) refused when empty.

---

## 6. Security test cases

### 6.1 System test cases

| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|---|
| TC-SEC-01 | NFR-1.2 | A form posted without the CSRF token is rejected | Signed in as the test customer | 1. Post the cancel form without _csrf_token | — | HTTP 403; nothing changes | HTTP 403; rating still 5 | Pass |
| TC-SEC-02 | FR-1.4 (IDOR) | A customer cannot open or act on another customer's request | Request owned by the test customer | 1. As Sara, open /customer/requests/{id}<br>2. Open …/edit<br>3. Post …/cancel | Sara | HTTP 404 each time; the request is unchanged | view 404, edit 404, cancel 404; status pending | Pass |
| TC-SEC-03 | FR-1.4 | Role escalation is blocked | Signed in as customer and as technician | 1. Customer opens /admin/dashboard<br>2. Technician opens /customer/requests<br>3. Customer posts /admin/users/1/suspend | — | HTTP 403 for each | customer → admin 403; technician → customer 403; customer POST admin action 403 | Pass |
| TC-SEC-04 | NFR-1.4 | A script in a request title is shown as text everywhere | Signed in as the test customer | 1. Create a request titled &lt;script&gt;alert('xss')&lt;/script&gt;<br>2. View it as the customer, in Ahmed's feed and in the admin list | &lt;script&gt;alert('xss')&lt;/script&gt; leak | The raw &lt;script&gt; tag never appears; the escaped text does | raw tag on: none; escaped on: customer, technician feed, admin | Pass |
| TC-SEC-05 | NFR-1.3 | SQL injection in the login form does not sign in | — | 1. Email ' OR '1'='1' --<br>2. Sara's email with password ' OR '1'='1 | — | Both refused; no session | email payload → /customer/login; password payload → /customer/login | Pass |
| TC-SEC-07 | FR-1.6 | Five failed sign-ins lock the account for this address | Second test customer exists | 1. Enter a wrong password 5 times<br>2. Enter the right password | tc.customer2.230358@example.com | The 6th attempt (correct password) is refused with "Too many"; login_attempts holds 5 rows | correct password → /customer/login; lock message shown; attempt rows 5 | Pass |
| TC-SEC-08 | FR-3.2 (IDOR) | A technician cannot edit or withdraw another technician's offer | Youssef has a rejected/pending offer | 1. As Ahmed, post edit and withdraw on Youssef's offer | — | HTTP 404; the offer is unchanged | edit 404, withdraw 404; offer unchanged yes | Pass |
| TC-SEC-09 | FR-5.1 (IDOR) | A user cannot open someone else's notification | Sara has notifications | 1. As the test customer, post /notifications/{Sara's id}/open | — | HTTP 404; Sara's notification stays unread | HTTP 404; is_read 0 → 0 | Pass |
| TC-SEC-10 | NFR-1.5 | A foreign Referer cannot turn an error redirect into an open redirect | Signed in as the test customer | 1. Post an invalid review with Referer https://evil.example/ | — | The redirect stays on HomeFix | HTTP 302 → http://localhost/HomeFix_systest/customer/requests/32/review | Pass |
| TC-SEC-11 | NFR-1.6 | A PHP file placed in the uploads folder is never run | File system access | 1. Put probe.php in uploads/requests/<br>2. Request it over HTTP | &lt;?php echo "EXECUTED"; | HTTP 403; the output never contains EXECUTED | HTTP 403, not run | Pass |

### 6.2 Live smoke test against the real site

`C:\xampp\php\php.exe tools\security-smoke.php` runs against `http://localhost/HomeFix` and changes no business data. Result: **23 of 23 passed.**

| # | Check | Result |
|---|---|---|
| 1 | POST without a CSRF token → 403 | Pass |
| 2–3 | SQL injection in the login e-mail and password → not signed in | Pass |
| 4 | XSS payload in a form shown again escaped | Pass |
| 5 | Guest sent to the login page | Pass |
| 6 | Demo customer can sign in | Pass |
| 7–9 | Customer gets 403 on `/admin/dashboard`, `/admin/audit-log`, `/technician/jobs` | Pass |
| 10–11 | Another customer's request and its edit page → 404 | Pass |
| 12 | Someone else's notification → 404 | Pass |
| 13 | `Content-Security-Policy` header sent | Pass |
| 14 | `X-Content-Type-Options: nosniff` sent | Pass |
| 15 | Session cookie `HttpOnly` and `SameSite=Lax` | Pass |
| 16–22 | `app/`, `config/`, `database/`, `tools/`, `composer.json`, `.env`, `storage/logs/` not served | Pass |
| 23 | A PHP file in `uploads/requests/` is not run | Pass |

### 6.3 Robustness crawl

`C:\xampp\php\php.exe tools\crawl.php` signs in as a guest, a customer, a verified technician, an unverified technician and an admin. It follows every internal link (99 requests). It fails on any status other than 200/302, on PHP error text in a page, or if `php-error.log` or `storage/logs/app.log` grows. Result: **99 requests, 0 problems.**

---

## 7. UI, responsive and browser checks

### 7.1 Automated layout and behaviour check

`node tools/browser-check.mjs` opens 25 pages in headless Google Chrome 158:
- 6 public pages, 6 customer, 5 technician and 7 admin pages;
- at 1366 px (desktop), 768 px (tablet) and 375 px (phone).

**Result: all passed.** No page scrolls sideways at any width. There are no console errors and no Content-Security-Policy violations.

#### Layout: no sideways scrolling, no console or CSP errors

| Browser | Version | Role | Width | Pages | Pages with overflow | Console errors | Status |
|---|---|---|---|---|---|---|---|
| Google Chrome | Chrome/158.0.8127.108 | guest | Desktop 1366 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | guest | Tablet 768 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | guest | Phone 375 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | customer | Desktop 1366 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | customer | Tablet 768 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | customer | Phone 375 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | technician | Desktop 1366 px | 5 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | technician | Tablet 768 px | 5 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | technician | Phone 375 px | 5 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | admin | Desktop 1366 px | 7 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | admin | Tablet 768 px | 7 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | admin | Phone 375 px | 7 | 0 | 0 | Pass |

#### Front-end behaviour

| Behaviour | Google Chrome |
|---|---|
| Landing search hides cards that do not match | Pass |
| Phone menu button opens the landing navigation | Pass |
| Password show/hide button switches the field type | Pass |
| Request history search filters the list | Pass |
| Notification bell opens its dropdown | Pass |
| Menu dropdown opens from the dynamic navigation | Pass |
| Negotiate button opens the offer panel | Pass |
| Admin reason panel opens from the row button | Pass |

### 7.2 Manual checks (Checkpoint 8)

| Check | Result |
|---|---|
| Public, customer and technician pages measured at 375 px and 768 px in Chrome DevTools device mode (admin pages: §7.1) | No horizontal overflow |
| Notification dropdown on a phone | Fixed in Checkpoint 8 (D-06); fits inside the screen |
| Landing and login pages next to Phase 1 (tag `phase1-final`) at 1366 px | Same layout, colours and type; only the figures now come from the database |
| `prefers-reduced-motion` | Animations off (CSS rule present from Phase 1) |

### 7.3 Microsoft Edge

Edge 158 is installed on the test machine, but it could not be started headless. Its GPU and network processes crash on launch with exit code `-1073741819` (an access violation), with and without `--disable-gpu --no-sandbox`. Edge and Chrome use the same Chromium engine at the same version (158), so the Chrome results are expected to hold. Automated Edge execution remains a known limitation on this machine; manual walkthrough steps are:
1. Open http://localhost/HomeFix/ in Edge.
2. Sign in as each demo role.
3. Open the pages in §7.1 at full width and with the window narrowed to phone size.

### 7.4 Performance (NFR-3.1)

Server response time measured with `curl` on the test machine, 10 requests per page, signed in as a customer:

| Page | Average | Slowest |
|---|---|---|
| `/` (landing, live figures) | 40 ms | 59 ms |
| `/customer/dashboard` | 47 ms | 66 ms |
| `/customer/requests` | 59 ms | 73 ms |
| `/customer/requests/9` (offers, sorting) | 53 ms | 75 ms |
| `/notifications/unread-count` (bell poll) | 35 ms | 44 ms |

The in-page filters (request search, landing search) run in the browser without a server call.

---

## 8. Defect log

Defects found by testing during Phase 2. "Retest" names the test that now covers it.

| ID | Found in | Severity | Defect | Fix | Commit | Retest |
|---|---|---|---|---|---|---|
| D-01 | CP7 click-through | Medium | The browser used a cached `style.css`, so landing cards hidden by the search stayed visible | `asset()` adds `?v=<file time>` to CSS and JS URLs | `ca2fb4f` | `ContainerViewHelpersTest`, browser check "Landing search" — Pass |
| D-02 | CP7 click-through | Low | `/customer/requests/new?category=99` (unknown id) preselected Plumbing | Preselect only an active category | `ca2fb4f` | Manual — Pass |
| D-03 | CP8 security review | High | `tools/style-check.php` could be run over HTTP (returned 200) | `.htaccess` blocks `tools/` | `9809785` | `security-smoke.php` #19 — Pass |
| D-04 | CP8 security review | Low | Error page "Go back" link used `javascript:`, blocked by the new CSP | `data-history-back` handled in `js/app.js` | `9809785` | Crawl, browser check (no CSP errors) — Pass |
| D-05 | CP8 upload testing | Medium | An upload larger than `post_max_size` showed "403 page expired" (PHP drops the body and the CSRF token with it) | `CsrfMiddleware` detects the dropped body and shows "upload too large" | `9809785` | `CsrfMiddlewareTest`, `RequestTest` — Pass |
| D-06 | CP8 responsive check | Medium | On phones the notification dropdown opened partly off the left edge of the screen | Additive CSS in `dashboard.css` | `9809785` | Manual 375 px, browser check "bell" — Pass |
| D-07 | CP8 crawl | Medium | A signed-in technician or admin clicking "Request Service" on the landing page got 403 | Staff see "Go to your dashboard" instead | `9809785` | `crawl.php` — Pass |
| D-08 | CP8 upload testing | Medium | Image size in pixels was not limited (a small file can decode to a huge image) | Max 8000 × 8000 px; `getimagesize` type must match finfo | `9809785` | `ValidatorTest::testImageHeaderDimensionsAndUploadErrors` — Pass |
| D-09 | CP9 screenshots | Low | "1 jobs" on offer cards and the technician dashboard | Singular/plural | `3a783b0` | Screenshot 30 — Pass |

The Phase 1 findings fixed while the system was rebuilt (P1–P20 and C1–C8 in `docs/PHASE2_PLAN.md` §2) are not repeated here. They include:
- user enumeration at login (P9);
- the session cookie not expiring at logout (P6);
- suspended customers staying signed in (P7);
- the unearned 5.00 default rating (P15);
- inline-JS injection (P16).

Each has a test in §2 or §6.

**Open defects: none.**

---

## 9. Requirements coverage

Every functional requirement has at least one automated test and at least one system test case. The full mapping is in [TRACEABILITY.md](TRACEABILITY.md).

| Area | Requirements | Automated tests | System test cases |
|---|---|---|---|
| Authentication (FR-1.1–1.7) | 7 | 7 | 7 |
| Customer (FR-2.1–2.5) | 5 | 5 | 5 |
| Technician (FR-3.1–3.4) | 4 | 4 | 4 |
| Administrator (FR-4.1–4.7) | 7 | 7 | 7 |
| Notifications (FR-5.1) | 1 | 1 | 1 |
| **Total** | **24** | **24** | **24** |

---

## 10. How this plan follows the testing lecture

### 10.1 Verification, validation and inspection

| Lecture idea | Meaning | In HomeFix |
|---|---|---|
| Verification | "Are we building the product right?" The software conforms to its specification. | Every system test case names the FR it checks (§4–§6) and compares the result with the SRS |
| Validation | "Are we building the right product?" The software does what the user needs. | The SRS scenarios (§9 of the SRS) were walked through on the running system; the Phase 2 demo is done with the course staff |
| Validation testing | Tests that reflect normal use | The functional system test cases (§4) |
| Defect testing | Tests designed to expose defects, not normal use | Validation cases with bad input (§5), security attacks (§6), the crawler with all warnings as errors (§6.3) |
| Inspection (static verification) | People or tools examine the code without running it | `composer style` (PSR-12), the Checkpoint 8 security review, and code review of each checkpoint; defects found this way are D-03 and D-04 (§8) |
| Testing (dynamic verification) | The program is run with test data | PHPUnit, system tests, browser check |

### 10.2 Stages of testing

| Stage | Lecture definition | HomeFix test | Where |
|---|---|---|---|
| **Development testing: unit** | One class or method in isolation | 215 PHPUnit tests (all except `RepositoriesTest` and `MigratorTest`), with in-memory fakes and no database | §2 |
| **Development testing: component** | Several units through their interface | `RepositoriesTest`, `MigratorTest` against a real MySQL database; `KernelTest` (router + middleware + controller) | §2.3 |
| **Development testing: system** | All components together, testing their interactions | 60 system test cases over HTTP | §4–§6 |
| **Use-case testing** | System tests built from the use cases | Each use case UC-01–UC-10 of the SRS has system test cases (for example UC-04 → TC-CUS-*) | §4, §9 |
| **Release testing: requirements-based** | One or more tests for each requirement | Every FR and NFR has at least one test; see the coverage table | §9 |
| **Release testing: scenario** | Play a realistic story and check the combination of features | The five SRS scenarios; Scenario 1 (customer gets a tap fixed) is the demo flow in `docs/DEMO_SCRIPT.md` | DEMO_SCRIPT |
| **Release testing: performance** | Increase the load until performance is unacceptable | Response times of the main pages against NFR-3.1 | §7.4 |
| **User testing: acceptance** | The customer decides whether to accept the system | The Phase 2 discussion on 19 December 2026, where the course staff check the system against the regulation | — |
| **User testing: alpha and beta** | Users test at the developer's site (alpha) or with a release (beta) | Not done: the system was not released to outside users | — |

### 10.3 Automated tests, regression testing and TDD

Each PHPUnit test has the three parts of an automated test:

```php
public function testRefusesToBuildWithoutTheRequiredParts(): void
{
    $builder = (new ServiceRequestBuilder())->forCustomer(7);   // 1. setup: inputs
    $this->expectException(LogicException::class);              //    and the expected result
    $builder->withBudget(300.0)->build();                       // 2. call the method under test
}                                                               // 3. assertion: PHPUnit checks the exception
```

- **Regression testing:** the whole PHPUnit suite is run after every change, and a change is kept only when all tests pass. The refactoring of SDD §3.7 was checked this way.
- **Test-driven development:** not used strictly. Tests were written together with each checkpoint, not always before the code.
- **Object class testing:** request and offer objects are put into every state of the state diagrams (`RequestStatusTest`, `CustomerModuleTest`, `TechnicianServiceTest`).

### 10.4 Testing in XP: a test case from a user story

The agile lecture describes XP testing as test-first, developed from the user stories and automated. Story US-05 (SRS §16) gives this test case, written in the lecture's format:

| Test 5: accept an offer | |
|---|---|
| **Input** | 1. A pending request with two offers from two verified technicians<br>2. The customer who owns the request accepts the first offer<br>3. Another customer tries to accept an offer on the same request<br>4. The owner tries to accept an offer from an unverified or suspended technician<br>5. The owner tries to accept again after an offer was accepted |
| **Tests** | 1. The request becomes *accepted*, with the first technician assigned and the offer price as the final price<br>2. The other offer becomes *rejected*<br>3. Both technicians get a notification<br>4. Input 3 gets 404 (not the owner); input 4 is refused (technician unavailable); input 5 is refused (the request is no longer pending). Nothing changes in the database. |
| **Output** | The request page shows "Assigned" and the technician's name; an error message for inputs 3 to 5 |
| **Automated by** | `CustomerModuleTest::testAcceptAssignsTechnicianRejectsOthersAndNotifies`, `…testAcceptGuards`, `RepositoriesTest::testAcceptOfferIsOneTransaction`; system test TC-CUS-05 |

