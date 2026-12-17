# HomeFix — Phase 2 demo script

A run-through for the discussion: about **20 minutes**, all 3 roles, every rubric item. It starts from the seed data, so every step below shows exactly what the examiners will see.

## 0. Before the discussion (10 minutes, the day before)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Install a clean copy of the data. Use an empty database so the seed numbers below are right. For example, create a `.env` with `DB_NAME=homefix_demo`, then run:

   ```powershell
   C:\xampp\php\php.exe database\install.php --database=homefix_demo --seed
   ```

3. Run the tests once, so you know they are green:

   ```powershell
   C:\xampp\php\php.exe composer.phar test
   ```

4. Open **three separate browser windows**, so the three sessions do not share cookies. For example: a normal window, an InPrivate/Incognito window, and a second browser.

   | Window | Signed in as | Password |
   |---|---|---|
   | A: customer | `omar.youssef@example.com` | `Demo@1234` |
   | B: technician | `youssef.nabil@example.com`, later `ahmed.hassan@example.com`, later `karim.adel@example.com` | `Demo@1234` |
   | C: admin | `admin@homefix.com` | `Admin@1234` |

5. Keep a photo (any `.jpg`) on the desktop for the upload step.
6. Have the editor open on the project, and `docs/SDD.md` and `docs/TRACEABILITY.md` ready.

**Seed facts used below:**
- Omar's request **#1** "Leaking kitchen sink pipe under cabinet" (budget 500 EGP) has two offers:
  - Ahmed: 400 EGP, rating 5.0
  - Youssef: 450 EGP, rating 4.0
- Omar's request **#11** "Kitchen sink drain slow" is in progress with Ahmed.
- Karim is a technician waiting for verification.

---

## 1. Introduction and landing page (2 min)

1. Open <http://localhost/HomeFix/>. Say: *"Phase 1 had working sign-in only; everything else was mock data. In Phase 2 every feature is real, stored and tested."*
2. Point out the figures and service cards. They come from the database (FR landing, defect P17 fixed).
3. Type `plumb` in the search box: only Plumbing stays. Clear it.
4. Press **Sign In** (top right): the portal choice page.

## 2. Technician changes an offer (2 min) — window B as Youssef

1. Sign in on the **Technician** portal as Youssef.
2. Open **My Offers**. Edit the offer on "Leaking kitchen sink pipe…" to **350 EGP** and save: "Your offer has been updated."
3. Say: *"A technician can edit or withdraw an offer while the request is open; the customer is notified each time."* (FR-3.2)

## 3. Customer compares and accepts (4 min) — window A as Omar

1. Sign in on the **Customer** portal. On the dashboard, show the request counts and the **bell**: Youssef's update is there.
2. **Validation:** open **New Request** and press Submit with the form empty. Red messages appear under each field, and the other input is kept. (Data validation)
3. **Create:** fill in the form:
   - Plumbing, title "Bathroom tap dripping"
   - a description of at least 20 characters
   - urgency *Today*, district "Nasr City, Cairo", exact address "Building 10, Floor 3", preferred time "Morning", budget 300
   - attach the photo

   Submit. The request page shows **Open** and the photo. (FR-2.1, Create)
4. Open request **#1**. Sort by **Lowest price**: Youssef (350) comes first. Sort by **Highest rating**: Ahmed (5.0) comes first. Say: *"Strategy pattern: one interface, three sort strategies."*
5. Press **Accept Offer** on **Ahmed**'s offer and confirm the dialog. The request is now **Assigned**. Say: *"One transaction locks the request, accepts this offer, rejects the others and notifies both technicians — the Observer pattern."* (FR-2.3)

## 4. Technician works the job (3 min) — window B, sign out, sign in as Ahmed

1. The bell shows "Your offer on … was accepted for 400 EGP…".
2. **Find Work:** Omar's new "Bathroom tap dripping" request is listed. Type `Nasr` in the area filter to show filtering. Press **Negotiate**, enter 280 EGP and "Tomorrow 10 am", then send. (FR-3.1, FR-3.2)
3. **Active Jobs:**
   - Request #1 now shows Omar's phone and address. They were hidden before assignment.
   - Press **Start Job** on #1.
   - On #11, press **Mark Completed**. (FR-3.3)
4. Show the dashboard: **Verified** badge, rating, completed jobs. (FR-3.4)

## 5. Customer reviews (1 min) — window A as Omar

1. The bell: "Ahmed Hassan marked "Kitchen sink drain slow" as completed. Please rate the service." Click it: the request page opens.
2. Choose 5 stars, write a comment and submit: "Thank you for your review!" (FR-2.4)
3. Open "Bathroom tap dripping": Ahmed's 280 EGP offer is there.

## 6. Unverified technician (1 min) — window B, sign out, sign in as Karim

1. The dashboard shows **Account Pending Administrator Verification**: "…submitting price offers is locked until an administrator approves your account."
2. Karim's specialty is Appliance Repair, and the seed has no open Appliance Repair request, so **Find Work** is empty. Say: *"The server refuses an offer from an unverified technician even if the form is posted by hand: 'Your account is waiting for administrator verification…' — system test TC-TEC-07."* (FR-3.2)

## 7. Administrator (5 min) — window C

1. **Overview:** the figures come from the database. (FR-4.1)
2. **Technicians:** press **Verify** on Karim: "Karim Adel is now verified and can send offers." (FR-4.2)
3. **Customers:** press **Suspend** on Omar.
   - Switch to window A and click any link: Omar is signed out with the suspension message.
   - Back in window C, press **Reactivate**. (FR-4.3)
4. **Requests:** press **Cancel** on "AC compressor making loud noise".
   - Submit with no reason: "Cancellation reason is required."
   - Enter "Duplicate request" and submit. The request is cancelled and the customer is notified. (FR-4.5)
5. **Reviews:** **Hide** a review, then **Restore** it. Say: *"Hidden reviews still count in the rating, so moderation cannot be used to inflate a score (D5)."*
6. **Categories:** add "Pool Care", rename it, disable it, then delete it. Try deleting **Plumbing**: refused, because it is in use. (FR-4.4, full CRUD)
7. **Menu Manager:** (FR-4.6, dynamic menu with self-reference)
   - Add "Help Centre", route `/profile`, under the **Account** heading.
   - Switch to window A: the customer menu shows it.
   - Back in window C, try to move **Account** under "Help Centre": refused, "An item cannot be placed under itself…".
   - Delete "Help Centre".
8. **Audit Log:** every action above is listed with the admin's name and time. Filter by action. (FR-4.7)

## 8. Security in 60 seconds (1 min) — window A

1. In Omar's window, open `/HomeFix/admin/dashboard`: **403**. (Role-based authentication)
2. Open `/HomeFix/customer/requests/6`, which is Sara's request: **404**, as if it does not exist (IDOR).
3. Mention:
   - CSRF tokens on every form;
   - prepared statements;
   - escaped output with a Content-Security-Policy;
   - 5 failed sign-ins lock the account for 5 minutes;
   - the same error for a wrong e-mail and a wrong password.

## 9. Code, tests and documents (2 min)

1. Run `C:\xampp\php\php.exe composer.phar test`: **242 tests, OK**.
2. Show the folders: `app/Controllers`, `app/Services`, `app/Repositories`, `app/Views` (MVC plus layers).
3. Open `docs/TRACEABILITY.md`: each FR → route → controller method → service → tests → system test case.
4. Name the documents: SRS v2.0, SDD with 21 diagrams, Testing Document (60 of 60 system cases), Final Report.

---

## Questions the examiners may ask — where to point

| Question | Answer and file |
|---|---|
| Where is the Singleton? | `app/Core/Database.php`: `Database::getInstance()`, private constructor |
| Where is the Factory Method? | `app/Factories/UserFactory.php` is the abstract creator: `make()` does the shared steps and calls the factory method `createProfile()`. `CustomerFactory`, `TechnicianFactory` and `AdminFactory` override it. |
| Where is the Builder? | `app/Models/ServiceRequestBuilder.php`, used by `RequestService::create()` instead of the 18-argument constructor |
| What did you refactor? | SDD §3.7: Factory Method instead of a `match` on the role, `Text::nullable()` instead of 6 copies, `MenuManagerService::validate()` split, Builder for the long parameter list |
| Where is the Strategy? | `app/Sorting/OfferSorter.php` with `PriceSortStrategy`, `RatingSortStrategy`, `EtaSortStrategy` |
| Where is the Observer? | `app/Events/EventDispatcher.php`; listeners in `app/Listeners/` (`NotifyPartiesListener`, `WriteAuditLogListener`) |
| Where is the Repository pattern? | `app/Repositories/*Interface.php` (9), PDO classes next to them, in-memory fakes in `tests/Fakes/` |
| How does the self-referencing menu work? | `menu_items.parent_id` → `menu_items.id`; `app/Services/MenuService.php` builds the tree; `app/Views/partials/menu.php` renders it recursively; cycle check in `MenuManagerService` |
| How are roles enforced? | `config/routes.php` groups with `role:customer` etc.; `app/Middleware/AuthMiddleware.php` and `RoleMiddleware.php` |
| Where is validation? | `app/Core/Validator.php` (rules), called by each service; errors go back to the form through `app/Core/Kernel.php` |
| How is double-accepting prevented? | `SELECT … FOR UPDATE` in `app/Repositories/OfferRepository.php`, inside a transaction in `app/Services/OfferService.php` |
| How do you test without a database? | Services take repository interfaces; tests pass the in-memory fakes (`tests/Unit/Services/*`) |
| What happened to the Phase 1 data? | `database/migrations/001_phase1_to_phase2.sql` copies the 3 old account tables into `users`; old passwords still work (SDD §5.6) |

## If something goes wrong

| Problem | Fix |
|---|---|
| Every page shows a 500 error with `SQLSTATE[HY000] [2002]` | MySQL is stopped. Start it in the XAMPP Control Panel. |
| The figures differ from this script | The database is not fresh. Repeat §0 step 2 with a new database name. |
| A window shows another role's portal | Two windows share cookies. Use a private window or another browser. |
| Sign-in says "Too many failed login attempts" | Wait 5 minutes, or sign in with another demo account. |
