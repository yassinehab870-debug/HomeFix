# Software Requirements Specification (SRS)
## HomeFix: home maintenance and repair services marketplace

| | |
|---|---|
| **Document version** | 2.0 (Phase 2) |
| **Replaces** | `SRS_Document.md` version 1.0 (Phase 1) |
| **Course** | Software Engineering, MIU, Fall 2026 |
| **Status** | Describes the system as built and tested in Phase 2 |
| **Related documents** | [SDD.md](SDD.md) (design), [TESTING.md](TESTING.md) (tests), [TRACEABILITY.md](TRACEABILITY.md) (requirement → code → test) |

## Contents

- [Preface](#preface)
- [1. Introduction](#1-introduction)
- [2. Similar systems](#2-similar-systems)
- [3. Glossary](#3-glossary)
- [4. Overall description](#4-overall-description)
- [5. Functional user requirements](#5-functional-user-requirements)
- [6. Functional system requirements](#6-functional-system-requirements)
- [7. Non-functional requirements](#7-non-functional-requirements)
- [8. Prototype: every page](#8-prototype-every-page)
- [9. Scenarios](#9-scenarios)
- [10. Use cases](#10-use-cases)
- [11. Form-based specifications](#11-form-based-specifications)
- [12. Tabular specifications](#12-tabular-specifications)
- [13. Traceability (Phase 2)](#13-traceability-phase-2)
- [14. Change log: v1.0 → v2.0](#14-change-log-v10--v20)
- [15. Requirements engineering process](#15-requirements-engineering-process)
- [16. Product backlog: user stories](#16-product-backlog-user-stories)

---

## Preface

### Expected readership

| Reader | Sections to read |
|---|---|
| Course instructors and the evaluation committee | All, especially §5, §8, §13 and §14 |
| Team members who build or change the system | §4, §6, §7, §11, §12 |
| Testers | §6, §7, §12 and the Testing Document |
| A future product owner | §1, §2, §5, §9 |

### Version history

| Version | Phase | Summary |
|---|---|---|
| 1.0 | Phase 1 | Working sign-up and sign-in for 3 roles. Requests, offers, reviews and admin actions were an interactive prototype on mock data. |
| 2.0 | Phase 2 | Every requirement is implemented and stored in the database: requests with photos, offers, jobs, reviews, moderation, notifications, a dynamic menu and an audit log. 6 new functional requirements were added and the existing ones were rewritten as real behaviour. The full list is in §14. |

### Authors

The whole team wrote this document.

| Name | ID | Role | Requirements |
|---|---|---|---|
| Yassin Ehab Mohamed | 2024/05457 | | |
| Ammar Tarek Abdelwaly | 2024/02166 | | |
| Kareem Wael Hassan | 2024/06959 | | |
| David Safwat Nagy | 2024/03552 | | |
| Abdullah Salah Ahmed | 2024/03940 | | |

### How to read this document

- **User requirements (§5)** are short statements in plain language for each role.
- **System requirements (§6)** say exactly what the system shall do, with limits and messages.
- They share the same IDs: FR-2.1 in §5 and FR-2.1 in §6 describe the same feature.
- "**(new)**" marks a requirement added in Phase 2.
- "**shall**" marks a mandatory requirement. Every requirement in this version is mandatory and implemented.

---

## 1. Introduction

### 1.1 Purpose

This document specifies the requirements of **HomeFix**, a web marketplace that connects households in Egypt with verified local repair technicians, such as plumbers, electricians, AC technicians, carpenters and painters. It records what the system does in Phase 2, how each requirement is checked, and what changed since Phase 1.

### 1.2 The problem

Finding a reliable technician in Cairo and Giza usually depends on personal referrals. Prices are agreed by phone without any record, and there is no way to compare offers or check a technician's past work. When something goes wrong, nobody keeps a record of who agreed to what.

### 1.3 Objectives

1. A customer can describe a repair once, with photos, and receive several priced offers.
2. A customer can compare offers by price, rating and time, and accept one.
3. Only technicians checked by an administrator can send offers.
4. Every job ends with a rating that other customers can rely on.
5. Administrators can verify technicians, suspend accounts, moderate content and see what every admin did.

### 1.4 Scope

**In scope (Phase 2):**
- Three portals: customer, technician and administrator.
- Accounts and profiles.
- Service requests with photos, offers and negotiation, the job lifecycle, reviews and ratings.
- Verification, suspension, categories, request and review moderation.
- In-app notifications, a database-driven navigation menu and an audit log.

**Out of scope:**
- Online payment.
- Chat between customer and technician.
- E-mail and SMS messages.
- A native mobile app (the web pages are responsive instead).
- GPS search.

### 1.5 Product perspective

HomeFix is a self-contained web application. It runs on Apache, PHP 8.0 and MySQL/MariaDB (the XAMPP stack) and has no external cloud service. It replaces the Phase 1 files (`customer/dashboard.php`, etc.) with a model-view-controller (MVC) application behind one front controller. The Phase 1 database is migrated in place (SDD §5.6). [Figure 1](diagrams/01-context.png) shows the context.

![Figure 1. System context](diagrams/01-context.png)

### 1.6 References

1. HomeFix SRS version 1.0, `SRS_Document.md` (Phase 1).
2. HomeFix Software Design Document, [SDD.md](SDD.md).
3. HomeFix Testing Document, [TESTING.md](TESTING.md).
4. HomeFix Phase 2 plan, [PHASE2_PLAN.md](PHASE2_PLAN.md).
5. MIU course *Project Regulation* (grading rubric).
6. I. Sommerville, *Software Engineering*, 10th ed., chapter 4 (requirement forms used in §5, §6, §11 and §12).
7. IEEE 830-1998, *Recommended Practice for Software Requirements Specifications* (section structure).

---

## 2. Similar systems

These services solve related problems. The descriptions summarise their public websites at the time of writing. Their features can change.

| System | Market | How a customer gets a technician | Price | Verification | What HomeFix takes or does differently |
|---|---|---|---|---|---|
| **Filkhedma** | Egypt | Books a service from a fixed list in the app | Mostly fixed prices set by the platform | Done by the platform | Same market and trades. HomeFix lets technicians quote their own price, because many repairs cannot be priced before someone looks at the photos. |
| **Fixawy** | Egypt | Requests a technician through an app or call centre | Set after the technician inspects | Done by the platform | HomeFix shows several offers side by side before the customer commits. |
| **Thumbtack** | USA | Describes the job and receives quotes from several professionals | Quotes from the professionals | Background checks for some professionals | Closest model: request first, then quotes. HomeFix keeps that model and adds admin verification as a hard rule (no offers before verification). |
| **TaskRabbit** | USA, UK, Europe | Chooses a tasker from a list with hourly rates | Hourly rate per tasker | Identity checks | HomeFix uses a price for the whole job instead of an hourly rate, which suits fixed repairs. |
| **Urban Company** | India, UAE, Singapore | Books a fixed service; the platform assigns a professional | Fixed prices | Training and checks by the platform | Shows the value of trust signals (ratings, badges). HomeFix shows the verified badge, rating and completed jobs on every offer. |

**What this means for HomeFix:**
1. Competitive offers on a request with photos (FR-2.1, FR-2.3, FR-3.2).
2. A technician can also accept the customer's posted budget in one click (FR-3.2).
3. Verification before the first offer (FR-3.2, FR-4.2).
4. Ratings only from completed jobs (FR-2.4).
5. Administrators can moderate and every admin action is logged (FR-4.5, FR-4.7).

---

## 3. Glossary

| Term | Meaning in HomeFix |
|---|---|
| **Customer** | A person who posts repair requests. Role id 1. |
| **Technician** | A tradesperson with one registered specialty who sends offers and does jobs. Role id 2. |
| **Administrator (admin)** | A platform operator who verifies, moderates and configures. Role id 3. Created only by another admin. |
| **Category / specialty** | A trade, such as Plumbing or Electrical. Each request has one category. Each technician has one specialty. |
| **Service request (request)** | A repair job described by a customer: title, description, urgency, budget, district and up to 3 photos. |
| **Open** | How the status `pending` is shown: the request accepts offers. |
| **Offer** | A technician's price and time for one request. Status: pending, accepted, rejected or withdrawn. |
| **Accept budget** | An offer at exactly the customer's posted budget, sent in one click. |
| **Job** | A request after an offer was accepted. Status: accepted, in progress, then completed. |
| **Assigned technician** | The technician whose offer was accepted. Only they can start or complete the job. |
| **Verification** | An admin's approval of a technician. Without it a technician cannot send offers. |
| **Suspension** | An admin blocks an account. The user cannot sign in and is signed out on their next page load. |
| **Rating (rating_avg)** | The average of the stars in a technician's reviews. New technicians have no rating until their first review. |
| **Notification** | A message for one user about an event, with a link to the page it concerns. |
| **Audit log** | A permanent list of admin actions: who, what, on which record, when and why. |
| **Menu item** | A row in `menu_items` that becomes a link or heading in a portal's navigation. Items can be nested (self-reference). |
| **CSRF token** | A secret value in every form. The server rejects a form without the right token (cross-site request forgery protection). |
| **IDOR** | Insecure direct object reference: opening someone else's record by changing an id in the URL. HomeFix answers 404. |
| **Flash message** | A one-time message shown at the top of the next page, for example "Your offer has been withdrawn." |
| **EGP** | Egyptian pound. All prices are in EGP. |
| **XAMPP** | The local package of Apache, MariaDB and PHP that HomeFix runs on. |

---

## 4. Overall description

### 4.1 User classes

| Role | Who | How they get an account | Main tasks |
|---|---|---|---|
| Customer | Home owner, tenant or property manager | Signs up at `/customer/signup` | Post and manage requests, compare and accept offers, review jobs |
| Technician | Independent tradesperson | Signs up at `/technician/signup` with a specialty. Waits for verification | Browse open requests, send offers, do jobs, follow reviews |
| Administrator | Platform staff | Created by another admin at `/admin/admins/new` (the seed creates the first) | Verify, moderate, manage categories and the menu, read the audit log |
| Guest | Anyone not signed in | — | Read the landing page, choose a portal, sign up, sign in |

### 4.2 Operating environment

| Item | Requirement |
|---|---|
| Server | Apache 2.4 with `mod_rewrite`, PHP 8.0 or newer (`pdo_mysql`, `fileinfo`, `mbstring`), MySQL 8 or MariaDB 10.4 or newer |
| Tested on | Windows 11, XAMPP: Apache 2.4.58, PHP 8.0.30, MariaDB 10.4.32 |
| Client | A current Chrome, Edge or Firefox, on desktop or phone (375 px wide and up). JavaScript is optional: every action works without it, and scripts only add filtering, dropdowns and the bell refresh. |

### 4.3 Design and implementation constraints

1. Plain PHP without a framework (course rule). PHP 8.0 features only: no enums, no `readonly`.
2. The Phase 1 look must stay. CSS changes are additions only (D13).
3. The Phase 1 database must be migrated, never replaced (additive, re-runnable migration).
4. No secrets in the repository. Database settings come from `.env`.

### 4.4 Assumptions and dependencies

1. Customers and technicians are in Cairo or Giza and use Egyptian mobile numbers (`01` + 9 digits).
2. The customer and the technician settle the payment between them, outside the system.
3. Admins verify a technician by checking their details outside the system, for example by a phone call.

### 4.5 Stakeholders

A stakeholder is any person or organisation that the system affects and that has a legitimate interest in it. The table uses the four stakeholder types of the requirements-engineering lecture.

| Type | Stakeholder | Interest in HomeFix |
|---|---|---|
| End users | Customers | Find a trusted technician quickly and compare prices before the job |
| End users | Technicians | Find jobs in their trade and area; build a rating |
| System managers | Administrators | Keep the marketplace safe: verify technicians, moderate requests and reviews, keep the menu and categories up to date |
| System owners | The HomeFix team (the five students) | Deliver a system that meets the course rubric and can grow later |
| External stakeholders | Course staff (examiners) | Check the system against the Phase 2 regulation and rubric |
| External stakeholders | People whose data is stored (customers' phone numbers and addresses) | Their contact details are shown to a technician only after that technician is assigned (FR-3.1, §6.3) |

---

## 5. Functional user requirements

Natural-language statements for each role, written for customers and other non-technical readers. As in the requirements-engineering lecture, each sentence states one requirement, and "shall" marks a mandatory requirement. §6 gives the exact system behaviour for the same IDs, and §16 gives the same needs as user stories.

### 5.1 Accounts (all roles)

| ID | User requirement |
|---|---|
| FR-1.1 | A **customer** shall be able to create an account with a name, e-mail, mobile number, address and password, and then sign in. |
| FR-1.2 | A **technician** shall be able to create an account with a specialty, service area, years of experience and a short bio, and then sign in. A technician shall be able to look around before an admin verifies the account, but shall not be able to send offers until then. |
| FR-1.3 | An **admin** shall be able to sign in to the admin portal and create other admin accounts. Nobody shall be able to sign up as an admin. |
| FR-1.4 | Every user shall see only their own portal and their own data. Other portals and other people's records shall be closed to them. |
| FR-1.5 | Every user shall be able to sign out. After signing out, the browser shall no longer be able to use the old session. |
| FR-1.6 **(new)** | The system shall protect every account against password guessing: after several wrong passwords the account shall be locked for a few minutes, and the error message shall never reveal whether an e-mail address is registered. |
| FR-1.7 **(new)** | Every user shall be able to update their profile details and change their password. |

### 5.2 Customer

| ID | User requirement |
|---|---|
| FR-2.1 | A customer shall be able to post a repair request with a category, title, description, urgency, preferred time, budget, district, address details and up to 3 photos. The customer shall be able to edit the request, and add or remove photos, while it is still open. |
| FR-2.2 | A customer shall be able to see all of their requests with a coloured status, search them, and see totals on their dashboard. |
| FR-2.3 | A customer shall be able to compare the offers on a request, sorted by lowest price, best rating or soonest time, and accept one of them. |
| FR-2.4 | After a job is completed, the customer shall be able to rate the technician from 1 to 5 stars with a comment, and change the review later. |
| FR-2.5 **(new)** | A customer shall be able to cancel a request while it is open or assigned, with an optional reason. |

### 5.3 Technician

| ID | User requirement |
|---|---|
| FR-3.1 | A technician shall be able to see the open requests in their specialty and filter them by area. The technician shall also be able to look at requests in other specialties, but shall not be able to quote on them. |
| FR-3.2 | A verified technician shall be able to send an offer with a price, a time, whether materials are included and a note, or accept the customer's budget in one click. The technician shall be able to edit or withdraw the offer while the request is open. |
| FR-3.3 | When an offer is accepted, the technician shall see the customer's contact details. The technician shall be able to mark the job as started and then as completed. |
| FR-3.4 | A technician shall be able to see their verification badge, average rating, number of completed jobs and the reviews they received. |

### 5.4 Administrator

| ID | User requirement |
|---|---|
| FR-4.1 | An admin shall be able to see platform figures: customers, technicians, requests and admins. |
| FR-4.2 | An admin shall be able to verify a technician, or revoke a verification. |
| FR-4.3 | An admin shall be able to suspend or reactivate a customer or technician. A suspended user shall be signed out at once. |
| FR-4.4 | An admin shall be able to add, rename, enable, disable and delete service categories. A category that is in use shall not be deletable. |
| FR-4.5 | An admin shall be able to cancel any open or running request with a reason, and hide or restore a review. |
| FR-4.6 **(new)** | An admin shall be able to manage the navigation menu of every portal: add, edit, nest, reorder, hide and delete items. |
| FR-4.7 **(new)** | An admin shall be able to read a log of every admin action and filter it by action. |

### 5.5 Everyone signed in

| ID | User requirement |
|---|---|
| FR-5.1 **(new)** | The system shall tell every user about events that concern them (new offer, offer accepted, job completed, review received, account verified…) through a bell with an unread count and a notifications page. Clicking a notification shall open the related page. |

---

## 6. Functional system requirements

Each requirement lists what the system shall do, its limits, and its messages. Messages are quoted exactly as the user sees them. Validation rules are summarised in §12.4.

### 6.1 Accounts

**FR-1.1 Customer sign-up and sign-in**
1. The system shall accept full name, e-mail, mobile phone, address, password and password confirmation at `/customer/signup`.
2. The system shall store the e-mail in lower case and refuse an e-mail that any account already uses: "This email is already registered on the platform."
3. The system shall refuse a phone number that another customer already uses: "This phone number is already registered."
4. The system shall store only a bcrypt hash of the password (NFR-1.1).
5. The system shall create the `users` row and the `customer_profiles` row in one transaction.
6. On success the system shall redirect to `/customer/login` with "Account created successfully! You can now sign in."
7. On a correct sign-in the system shall start a new session id and redirect to `/customer/dashboard`.

**FR-1.2 Technician sign-up and sign-in**
1. In addition to the FR-1.1 fields, the system shall require a specialty from the active categories. It shall accept a service area (up to 150 characters), experience (0–60 years) and a bio (up to 1000 characters).
2. The system shall create the profile with `is_verified = 0` and no rating.
3. The system shall notify every active admin that a new technician is waiting for verification.
4. Until verified, the technician dashboard shall show the banner "Account Pending Administrator Verification", and offers shall be refused (FR-3.2).

**FR-1.3 Administrator sign-in and creation**
1. The system shall offer no public admin sign-up page.
2. A signed-in admin shall be able to create an admin account at `/admin/admins/new` with name, e-mail and password. The system shall write an `admin.create` audit entry and show "Admin account for {e-mail} created."

**FR-1.4 Access control**
1. Every portal route shall require a signed-in user of that portal's role. A guest is redirected to that portal's sign-in page. A user of another role gets HTTP 403.
2. A signed-in user who opens a sign-in or sign-up page shall be redirected to their own dashboard.
3. A record that belongs to someone else (request, offer, job, notification) shall answer HTTP 404, as if it did not exist.
4. Each portal's sign-in shall accept only accounts of that role. Any other account gets the generic error of FR-1.6.

**FR-1.5 Sign-out**
1. Sign-out shall be a POST with a CSRF token.
2. The system shall clear the session data, destroy the session and send the session cookie again with an expiry in the past.

**FR-1.6 (new) Sign-in protection**
1. For an unknown e-mail and for a wrong password, the system shall show the same message: "Invalid email or password." It shall also take the same time, because a dummy hash is checked.
2. After 5 failed attempts for the same e-mail from the same IP address within 15 minutes, the system shall refuse sign-in for 5 minutes, even with the correct password, and say how long to wait.
3. A suspended account with the correct password shall get "Your account has been suspended. Please contact support."
4. A successful sign-in shall clear the failed attempts.

**FR-1.7 (new) Profile and password**
1. At `/profile` every role shall be able to change name, phone and address. A technician can also change service area, experience and bio.
2. The success message shall be "Your profile has been updated."
3. To change the password the user shall enter the current password and the new password twice. The success message shall be "Your password has been changed."

### 6.2 Customer

**FR-2.1 Create and edit a request**
1. **Fields:**
   - Required: category (active), title (up to 150 characters), description (20–5000 characters), governorate/district (up to 100 characters), exact address (up to 255 characters), urgency (one of Emergency, Today, Within 3 days, Flexible) and preferred time (up to 100 characters).
   - Optional: budget (0–100 000 EGP).
2. **Photos:**
   - At most 3 photos.
   - Each must be JPG, PNG or WebP, judged by the file content and not by the file name.
   - Each must be at most 5 MB and at most 8000 × 8000 pixels.
   - The system shall store each photo under a random 32-character name.
3. **On success:**
   - The request is stored with status `pending` (shown as "Open").
   - The page redirects to the request with "Your service request has been submitted successfully!"
4. **Editing:**
   - The owner can edit the request, add photos (up to 3 in total) and remove photos while it is `pending`.
   - Once a technician is assigned, editing shall be refused: "This request can no longer be edited because a technician has already been assigned."

**FR-2.2 Request history**
1. `/customer/requests` shall list only the signed-in customer's requests, newest first, with a status badge: Open, Assigned, In Progress, Completed, Cancelled or Expired.
2. A search box shall hide the rows that do not contain the typed text, without reloading the page.
3. The dashboard shall show the customer's totals by status and the latest requests.

**FR-2.3 Compare and accept offers**
1. The request page shall list the pending offers. Each offer shows:
   - the technician's name, verified badge, rating and completed jobs;
   - the price, the time and whether materials are included;
   - the note.
2. The sort shall be by lowest price (`?sort=price`), highest rating (`?sort=rating`) or soonest arrival (`?sort=eta`).
3. Accepting an offer shall happen in one database transaction that locks the request row. It shall:
   - set the request to `accepted`, with the assigned technician, the accepted offer and the final price;
   - mark the chosen offer `accepted` and every other pending offer `rejected`;
   - notify the chosen technician and every rejected technician.
4. Accepting shall be refused when:
   - the request is no longer open: "This request is no longer open for offers.";
   - the offer is no longer pending: "This offer is no longer available.";
   - the technician is suspended or not verified: "This technician cannot take new jobs at the moment. Please choose another offer."

**FR-2.4 Review**
1. A review shall be possible only for the owner's own request in status `completed`: "You can review a job only after it has been completed."
2. Rating 1–5 is required ("Please select a rating."). The comment is optional, up to 1000 characters.
3. There shall be at most one review per request. Sending again updates it: "Your review has been updated."
4. After every create or update, the system shall recalculate the technician's `rating_avg` and `rating_count` from their reviews. It shall notify the technician.

**FR-2.5 (new) Cancel a request**
1. The owner can cancel a request in status `pending` or `accepted`, with an optional reason. The system records who cancelled.
2. Every pending offer becomes `rejected`. The affected technicians are notified.
3. In any other status the system shall refuse: "This request can no longer be cancelled."

### 6.3 Technician

**FR-3.1 Request feed**
1. `/technician/requests` shall list `pending` requests in the technician's specialty. Each card shows:
   - title, urgency, budget, district, description and photos;
   - the number of offers;
   - whether this technician has already sent an offer.
2. `?area=` shall keep only requests whose district contains the typed text.
3. `/technician/requests/other` shall list open requests in other specialties, without offer buttons.
4. The customer's phone and exact address shall not appear before assignment.

**FR-3.2 Offers**
1. **Sending an offer** requires:
   - a price from 1 to 100 000 EGP;
   - a time or duration (up to 100 characters);
   - optionally, "materials included" and a note (up to 300 characters).
   On success the page redirects to `/technician/offers`, and the customer is notified.
2. **"Accept budget"** shall send an offer at exactly the request's posted budget and ignore any submitted price. Without a posted budget: "This request has no posted budget. Please propose your own price instead."
3. **The offer shall be refused when the technician:**
   - is not verified: "Your account is waiting for administrator verification. You can send offers once it is approved.";
   - is not active (suspended);
   - quotes outside their specialty: "You can only send offers on requests in your registered specialty.";
   - quotes on a request that is no longer pending: "This request is no longer accepting offers.";
   - already has a pending offer on it: "You have already sent an offer on this request. You can change it from My Offers."
4. **Editing and withdrawing:** while the request is pending, the technician can edit their own pending offer ("Your offer has been updated.") or withdraw it ("Your offer has been withdrawn."). After withdrawing, a new offer may be sent. When the request is closed: "This offer can no longer be changed because the request is closed." The customer is notified of every change.

**FR-3.3 Jobs**
1. `/technician/jobs` shall list the technician's accepted and in-progress jobs, with the customer's name, phone, address and the agreed price.
2. Only the assigned technician can move a job from `accepted` to `in_progress` (Start Job), and then from `in_progress` to `completed` (Mark Completed).
3. Completing shall set `completed_at` and add 1 to the technician's `completed_jobs`.
4. The customer is notified of both steps. After completion they are asked to rate the job.
5. Any other step shall be refused with "This job cannot be started from its current status." or "Only a job in progress can be marked as completed."

**FR-3.4 Reputation**
1. The dashboard shall show the "Verified" or pending badge, `rating_avg` (shown as "New" before the first review) and `completed_jobs`.
2. `/technician/reviews` shall list the technician's reviews that are not hidden.

### 6.4 Administrator

**FR-4.1 Dashboard**
1. `/admin/dashboard` shall show, from the database:
   - registered customers;
   - technicians, verified and pending;
   - total requests;
   - open and in-progress requests;
   - platform admins.
2. It shall also show how many technicians are waiting for verification and the latest admin actions from the audit log.

**FR-4.2 Verification**
1. Verify shall set `is_verified = 1` and record `verified_by` and `verified_at`. It shall write a `technician.verify` audit entry and notify the technician.
2. Revoke shall reverse this, write `technician.revoke` and notify the technician.
3. Verifying twice shall be refused: "This technician is already verified."

**FR-4.3 Suspension**
1. Suspend (optional reason) and reactivate shall work on customers and technicians. Admin accounts cannot be suspended: "Administrator accounts cannot be suspended from this page."
2. A suspended user who is signed in shall be signed out on their next request, and their sign-in page shows the suspension message.
3. Reactivation shall notify the user.
4. Both actions are audited (`user.suspend`, `user.reactivate`).

**FR-4.4 Categories**
1. Admins can create, rename and edit a category (name, description, icon from a fixed list) and enable or disable it.
2. A name must be unique ("A category with this name already exists.") and use letters, numbers, spaces and `& / , . ' -` only.
3. A disabled category disappears from sign-up, request forms and the landing page. Existing requests keep it.
4. A category used by any request or technician cannot be deleted.
5. The list shows, for each category, its number of technicians and requests.
6. Every change is audited.

**FR-4.5 Request and review moderation**
1. An admin can cancel a request in status `pending`, `accepted` or `in_progress`.
2. The reason is required, 5–500 characters: "Cancellation reason is required."
3. Cancelling notifies the customer and the assigned technician and writes `request.cancel`.
4. An admin can hide a review (optional reason) and restore it. A hidden review is not shown to anyone except admins. Hiding does not change the rating (design decision D5). Both actions are audited.

**FR-4.6 (new) Menu Manager**
1. Menu items have:
   - a label and a route (an internal path such as `/admin/requests`, or empty for a heading);
   - an icon, a portal (or "all portals"), a parent, a sort order and active or hidden.
2. Admins can create, edit, move up or down, hide and delete items.
3. **The system shall refuse:**
   - a parent that is the item itself or one of its sub-items: "An item cannot be placed under itself or one of its own sub-items.";
   - more than 3 levels: "Menus can be at most 3 levels deep. Choose a higher parent.";
   - deleting an item that still has sub-items: "This item still has sub-items. Move or delete them first.";
   - a route that is not an internal path.
4. Every portal's navigation shall be built from these rows, as a tree, on each page load. Every change is audited.

**FR-4.7 (new) Audit log**
1. Every admin action in FR-1.3 and FR-4.2 to FR-4.6 shall write one `audit_logs` row: admin, action, target type and id, details and time.
2. `/admin/audit-log` shall list the entries newest first and filter them by action.
3. Rows are never edited or deleted by the application.

### 6.5 Notifications

**FR-5.1 (new) Notifications**
1. The events in §12.3 shall create notifications for the users listed there. Each notification has a message and an internal link.
2. Every dashboard page shall show a bell with the unread count and the latest notifications.
3. `/notifications` shall list all of the user's notifications, 20 per page.
4. Opening a notification shall mark it read and redirect to its link. Only internal links are followed.
5. "Mark all as read" shall mark every notification of the user read.
6. While the page is visible, the browser shall refresh the unread count every 60 seconds from `/notifications/unread-count` (JSON).
7. A user shall never read or change another user's notification (HTTP 404).


### 6.6 Rationale for the main rules

The lecture advises giving the reason for a requirement, so that readers understand it and know what a change would affect.

| Requirement | Rule | Rationale |
|---|---|---|
| FR-1.6 | Lock sign-in for 5 minutes after 5 failures in 15 minutes | Slows down password guessing, while a real user who mistypes waits only a short time |
| FR-1.4 | One error message for a wrong e-mail and a wrong password | Does not reveal which e-mail addresses are registered |
| FR-2.1 | A request can be edited only while it is pending | Technicians price the job as it was described; a change after acceptance would break the agreement |
| FR-2.1 | District, exact address and preferred time are required | A technician must know where and when before pricing a visit (DR-3) |
| FR-2.3 | Accepting one offer rejects all others in one transaction | Only one technician can be assigned, and two customers' clicks at the same moment cannot both succeed |
| FR-3.2 | Only verified technicians can send offers | Customers trust that a technician was checked by the platform |
| FR-3.2 | One offer per technician per request | Keeps the comparison fair and simple; the technician edits the offer instead |
| FR-4.4 | A category in use cannot be deleted, only disabled | Requests and technicians keep their history |
| FR-4.5 | Reviews are hidden, not deleted | The decision can be undone and is kept in the audit log |
| FR-4.7 | Every admin change is written to the audit log | Admin actions can be checked later |

---

## 7. Non-functional requirements

### 7.1 Security

| ID | Requirement | How it is checked |
|---|---|---|
| NFR-1.1 | Passwords shall be stored only as salted one-way hashes (bcrypt, `password_hash`). Phase 1 hashes are kept as they are. | `UserServiceTest`, `MigratorTest` |
| NFR-1.2 | Every POST shall carry a CSRF token, compared with `hash_equals`. A missing or wrong token gets HTTP 403. | TC-SEC-01, `KernelTest`, security smoke #1 |
| NFR-1.3 | Every SQL statement shall use PDO prepared statements with bound values. | TC-SEC-05, code review (Checkpoint 8) |
| NFR-1.4 | Every value written into HTML shall be escaped (`htmlspecialchars`, `ENT_QUOTES`, UTF-8). Pages shall send a Content-Security-Policy that allows only the site's own scripts, and pages shall contain no inline JavaScript. | TC-SEC-04, security smoke #4, #13 |
| NFR-1.5 **(new)** | Redirects shall go only to paths on the same site. A foreign `Referer` or notification link is ignored. | TC-SEC-10, `KernelTest` |
| NFR-1.6 **(new)** | Uploaded files shall be checked by content, stored under random names and never executed. The upload folder serves only image files. | TC-VAL-04, TC-SEC-11, security smoke #23 |
| NFR-1.7 **(new)** | The session cookie shall be `HttpOnly` and `SameSite=Lax`, and the session id shall change at sign-in. Code, configuration, logs and `.env` shall not be reachable over HTTP. | Security smoke #15–22 |

### 7.2 Usability

| ID | Requirement | How it is checked |
|---|---|---|
| NFR-2.1 | The interface shall keep the Phase 1 design system. The **brand colours** are:<br>• navy `--primary` #123B65<br>• blue `--secondary` #2563EB<br>• amber `--accent` #F59E0B<br><br>The **status colours** are:<br>• success #16A34A<br>• warning #D97706<br>• danger #DC2626<br>• info #0284C7<br><br>The **typeface** is Plus Jakarta Sans with system fonts as fallback. *(v1.0 listed Coral #FF7E47 and Emerald #10B981. Neither is a token in the CSS. This version states the real values.)* | SDD §6.4; comparison with tag `phase1-final` |
| NFR-2.2 | Buttons, rows and navigation shall have visible hover and focus states and short transitions (Phase 1 CSS, unchanged). Animations shall stop when the user prefers reduced motion. | Checkpoint 8 comparison |
| NFR-2.3 | Every page shall work without sideways scrolling at 1366, 768 and 375 px. | `tools/browser-check.mjs`, TESTING.md §7 |
| NFR-2.4 | Pages shall show real data only, never placeholder text. Every form error shall appear under its field, with the other input kept. No PHP warning may reach a page. | `tools/crawl.php`, TC-VAL-01 |
| NFR-2.5 **(new)** | Form fields shall have labels, and messages shall use `role="alert"` or `role="status"`. The interface shall be in English and accept Arabic names and text. | Code review; `ValidatorTest` (Arabic names) |

### 7.3 Performance, reliability and portability

| ID | Requirement | How it is checked |
|---|---|---|
| NFR-3.1 | In-page filtering shall respond without a server call. Server pages shall answer in under 500 ms on the local XAMPP server with the seed data. | TESTING.md §7.4: 35–59 ms average |
| NFR-3.2 | The system shall run on a standard local XAMPP installation (PHP 8.0+, MySQL 8 or MariaDB 10.4+) with no cloud service. The only outside resource is the Google Fonts stylesheet; without internet the pages fall back to system fonts. `database/install.php` shall install it on an empty database. | Fresh install in TESTING.md §1.4 |
| NFR-3.3 **(new)** | Changes that touch several rows (sign-up, accept offer, cancel, complete) shall run in one transaction. The schema shall enforce foreign keys and CHECK constraints. | `RepositoriesTest`, `MigratorTest` |

### 7.4 Maintainability

| ID | Requirement | How it is checked |
|---|---|---|
| NFR-4.1 **(new)** | The code shall follow PSR-4 and PSR-12, use `declare(strict_types=1)` and keep the layers separate: controller, service, repository, view. | `composer style`: 0 errors |
| NFR-4.2 **(new)** | Business rules shall be testable without a database (repository interfaces with in-memory fakes). | 242 PHPUnit tests |


### 7.5 Types of non-functional requirement

The requirements-engineering lecture sorts non-functional requirements by where they come from. Each NFR above has a measure in its "How it is checked" column, so it is verifiable and not only a goal.

| Type | Meaning | HomeFix requirements |
|---|---|---|
| Product requirements | How the delivered product must behave: speed, reliability, security, usability | NFR-1.1–1.7 (security), NFR-2.2–2.5 (usability), NFR-3.1 (speed: < 500 ms), NFR-3.3 (reliability: one transaction) |
| Organisational requirements | Policies and procedures of the people who build it: process standards, implementation rules | NFR-2.1 (keep the Phase 1 design, course rule), NFR-3.2 (XAMPP stack), NFR-4.1 (PSR-12, strict types), NFR-4.2 (testable without a database); constraints §4.3 (no framework, PHP 8.0) |
| External requirements | Factors outside the system and its development: interoperability, legislation, ethics | Interoperability with current Chrome, Edge and Firefox (§4.2); privacy of customers' phone numbers and addresses until assignment (§6.3 item 4); security controls follow the OWASP Top 10 (TESTING.md §6) |

### 7.6 Domain requirements

Domain requirements come from the field the system works in (home repairs in Egypt), not from one user.

| ID | Requirement | Where it is enforced |
|---|---|---|
| DR-1 | Phone numbers shall be Egyptian mobile numbers: `01` followed by 9 digits. | `Validator` rule `egyptian_phone` |
| DR-2 | Prices and budgets shall be in Egyptian pounds (EGP): a budget from 0 to 100 000, an offer price from 1 to 100 000. | `Validator`, database CHECK constraints |
| DR-3 | A request shall give the governorate/district and the exact address, because a technician must travel to the home. | `RequestService` (FR-2.1) |
| DR-4 | A technician shall work in one trade (specialty) and see only requests of that trade. | `TechnicianService::feed()` (FR-3.1) |

---

## 8. Prototype: every page

These are screenshots of the real Phase 2 system with the seed data. They replace the Phase 1 mock-up screens. They were taken with `node tools/screenshots.mjs` at 1366 × 768, plus phone views at 375 × 812. The route, controller and view of each page are listed in SDD §6.1.

### 8.1 Public pages and sign-in

| Landing | Choose a portal |
|---|---|
| ![Landing page](screenshots/01-landing.png) | ![Choose a portal](screenshots/02-select-role.png) |
| **Customer sign-in** | **Customer sign-up** |
| ![Customer sign-in](screenshots/03-customer-login.png) | ![Customer sign-up](screenshots/04-customer-signup.png) |
| **Technician sign-in** | **Technician sign-up** |
| ![Technician sign-in](screenshots/05-technician-login.png) | ![Technician sign-up](screenshots/06-technician-signup.png) |
| **Admin sign-in** | **Error page (404)** |
| ![Admin sign-in](screenshots/07-admin-login.png) | ![Error page](screenshots/08-error-404.png) |
| **Landing on a phone** | |
| ![Landing on a phone](screenshots/09-landing-mobile.png) | |

### 8.2 Customer portal

| Dashboard | My requests |
|---|---|
| ![Customer dashboard](screenshots/10-customer-dashboard.png) | ![My requests](screenshots/11-customer-requests.png) |
| **New request** | **Request, open, no offers yet** |
| ![New request](screenshots/12-customer-request-new.png) | ![Open request](screenshots/13-customer-request-pending.png) |
| **Compare offers by price** | **Compare offers by rating** |
| ![Offers by price](screenshots/20-customer-compare-offers.png) | ![Offers by rating](screenshots/21-customer-compare-offers-by-rating.png) |
| **Edit request** | **Request accepted** |
| ![Edit request](screenshots/14-customer-request-edit.png) | ![Accepted request](screenshots/15-customer-request-accepted.png) |
| **Completed, with review** | **Notifications** |
| ![Completed request with review](screenshots/16-customer-request-completed-review.png) | ![Notifications](screenshots/17-customer-notifications.png) |
| **Profile and password** | **Dashboard on a phone** |
| ![Customer profile](screenshots/18-customer-profile.png) | ![Customer dashboard on a phone](screenshots/19-customer-dashboard-mobile.png) |

### 8.3 Technician portal

| Dashboard | Dashboard before verification |
|---|---|
| ![Technician dashboard](screenshots/30-technician-dashboard.png) | ![Unverified technician](screenshots/38-technician-unverified-dashboard.png) |
| **Find work (my specialty)** | **Other specialties (read only)** |
| ![Request feed](screenshots/31-technician-feed.png) | ![Other specialties](screenshots/32-technician-other-specialties.png) |
| **My offers** | **Active jobs** |
| ![My offers](screenshots/33-technician-offers.png) | ![Active jobs](screenshots/34-technician-jobs.png) |
| **Reviews** | **Profile** |
| ![Reviews](screenshots/35-technician-reviews.png) | ![Technician profile](screenshots/36-technician-profile.png) |
| **Feed on a phone** | |
| ![Feed on a phone](screenshots/37-technician-feed-mobile.png) | |

### 8.4 Admin portal

| Overview | Technicians |
|---|---|
| ![Admin dashboard](screenshots/40-admin-dashboard.png) | ![Technicians](screenshots/41-admin-technicians.png) |
| **Customers** | **Administrators** |
| ![Customers](screenshots/42-admin-customers.png) | ![Administrators](screenshots/43-admin-admins.png) |
| **New administrator** | **Requests** |
| ![New administrator](screenshots/44-admin-admins-new.png) | ![Requests](screenshots/45-admin-requests.png) |
| **Reviews** | **Categories** |
| ![Reviews moderation](screenshots/46-admin-reviews.png) | ![Categories](screenshots/47-admin-categories.png) |
| **Menu Manager** | **Audit log** |
| ![Menu Manager](screenshots/48-admin-menu-manager.png) | ![Audit log](screenshots/49-admin-audit-log.png) |
| **Notifications** | **Overview on a phone** |
| ![Admin notifications](screenshots/50-admin-notifications.png) | ![Admin dashboard on a phone](screenshots/51-admin-dashboard-mobile.png) |

### 8.5 Navigation between pages

![Figure 2. Navigation map](diagrams/19-navigation.png)

---

## 9. Scenarios

The people below are the seed demo accounts. Each scenario is also run as system test cases (shown in brackets).

### Scenario 1: A customer gets a leaking tap fixed

| | |
|---|---|
| **Starting situation** | Sara has an account. Her kitchen tap drips all night. Two verified plumbers work in her district. |
| **Normal flow** | 1. Sara opens **New Request** and picks Plumbing. She writes "Kitchen tap leaking", chooses *Today* and *Evening*, sets a 600 EGP budget and attaches a photo (TC-CUS-01).<br>2. The request shows as **Open**.<br>3. Youssef accepts her budget and later lowers his offer to 450 EGP. Ahmed offers 550 EGP with materials included. Sara gets a notification for each (TC-TEC-02 … 04).<br>4. Sara sorts by **Lowest price**, then by **Top rated**. Ahmed has the better rating, so she accepts his offer (TC-CUS-04, TC-CUS-05).<br>5. Youssef is told he was not chosen. Ahmed sees Sara's phone number on his jobs page. |
| **What can go wrong** | • Sara attaches a PDF renamed to `.jpg`: refused, nothing saved (TC-VAL-04).<br>• Sara changes her mind before anyone is assigned: she edits the request or cancels it (TC-CUS-02, TC-CUS-07).<br>• Ahmed is suspended before she accepts: the accept is refused and she chooses another offer. |
| **Other activities** | Sara's dashboard counts update. The bell shows the unread count. |
| **End state** | The request is **Assigned** to Ahmed at 550 EGP. The other offer is rejected. |

### Scenario 2: The technician does the job and gets rated

| | |
|---|---|
| **Starting situation** | Ahmed's offer on Sara's request was accepted. |
| **Normal flow** | 1. Ahmed opens **Active Jobs**, calls Sara and presses **Start Job**. Sara sees **In Progress** (TC-TEC-05).<br>2. After the repair he presses **Mark Completed**. His completed-jobs count goes up by one.<br>3. Sara is asked to rate the job. She gives 4 stars, then changes it to 5 (TC-CUS-06).<br>4. Ahmed receives a notification. His rating is recalculated and shown on his dashboard (TC-TEC-06). |
| **What can go wrong** | • Another technician tries to complete Ahmed's job: refused (TC-TEC-09).<br>• Sara tries to review before completion: refused (FR-2.4).<br>• Sara tries a rating of 6: refused (TC-VAL-07). |
| **End state** | The request is **Completed** with one review. Ahmed's `rating_avg` equals the average of his reviews. |

### Scenario 3: A new technician joins

| | |
|---|---|
| **Starting situation** | A plumber wants to work through HomeFix. |
| **Normal flow** | 1. He signs up with specialty Plumbing, area Maadi and 6 years of experience (TC-AUTH-03).<br>2. Every admin gets a notification. His dashboard shows **Account Pending Administrator Verification**.<br>3. He can browse open requests but cannot send offers (TC-TEC-07).<br>4. An admin checks his details and presses **Verify**. The action is logged and he is notified (TC-ADM-02).<br>5. He sends his first offer. |
| **What can go wrong** | • He tries to quote on an Electrical request: refused (TC-TEC-08).<br>• The admin later revokes the verification: offers are blocked again. |
| **End state** | A verified technician with a "Verified" badge. |

### Scenario 4: An admin deals with abuse

| | |
|---|---|
| **Starting situation** | A customer posted a duplicate request and wrote an abusive review. Another customer is reported for misuse. |
| **Normal flow** | 1. The admin cancels the duplicate request with the reason "Duplicate request". The customer and the technician are notified (TC-ADM-05).<br>2. The admin hides the review. It disappears from the technician's page, and the technician's rating is unchanged (TC-ADM-06).<br>3. The admin suspends the reported customer. That customer, who is signed in, is signed out on their next click (TC-ADM-03).<br>4. Every step appears in the **Audit Log** with the admin's name (TC-ADM-08). |
| **What can go wrong** | • The admin forgets the reason: "Cancellation reason is required."<br>• The admin tries to suspend another admin: refused. |
| **End state** | The request is cancelled, the review hidden, the account suspended, and 3 audit entries are written. |

### Scenario 5: An admin adds a help link to the customer menu

| | |
|---|---|
| **Starting situation** | Customers ask where to change their details. |
| **Normal flow** | 1. In **Menu Manager** the admin adds "Help Centre" under the shared **Account** heading, with route `/profile` (TC-ADM-07).<br>2. The next page a customer opens shows the new link. No code change is needed. |
| **What can go wrong** | • The admin tries to put **Account** under its own child: "An item cannot be placed under itself or one of its own sub-items."<br>• The admin tries to delete a heading that has items: refused until the items are moved. |
| **End state** | The menu tree contains the new item. A `menu.create` audit entry is written. |

---

## 10. Use cases

### 10.1 Use-case diagrams

![Figure 3. Customer use cases](diagrams/02-usecase-customer.png)

![Figure 4. Technician use cases](diagrams/03-usecase-technician.png)

![Figure 5. Administrator use cases](diagrams/04-usecase-admin.png)

The diagrams use «include» (mandatory part of the base use case; arrow from the base), «extend» (optional, under a condition; arrow from the extending use case) actor generalization (a *Verified technician* is a *Technician* and inherits its use cases) and use-case generalization (*Cancel any request* and *Hide / restore review* are kinds of *Moderate content*). SDD §2.3 explains each relationship with its HomeFix example.

### 10.2 Use-case descriptions

| UC | Name | Actor | Pre-condition | Main flow | Alternative flows | Post-condition | FR |
|---|---|---|---|---|---|---|---|
| UC-01 | Sign in | Any role | Has an account | 1. Open the portal's sign-in page.<br>2. Enter e-mail and password.<br>3. The system checks the hash, role and status.<br>4. Go to the dashboard. | Wrong details → generic error.<br>5 failures → locked for 5 min.<br>Suspended → suspension message. | Session with a new id | FR-1.1–1.6 |
| UC-02 | Post a request | Customer | Signed in | 1. Open New Request.<br>2. Fill in the form, attach photos.<br>3. The system validates and stores.<br>4. Show the request. | Invalid field → form shown again with messages.<br>Bad photo → refused. | Request `pending` | FR-2.1 |
| UC-03 | Send an offer | Technician | Signed in, verified, active | 1. Open the feed.<br>2. Press Negotiate (or Accept Budget).<br>3. Enter price and time.<br>4. The system checks the rules and stores.<br>5. The customer is notified. | Not verified, wrong specialty, request closed or already offered → message. | Offer `pending` | FR-3.1, FR-3.2 |
| UC-04 | Accept an offer | Customer | Own request `pending` with offers | 1. Open the request.<br>2. Sort the offers.<br>3. Press Accept, then confirm.<br>4. One transaction assigns the technician and rejects the other offers.<br>5. The technicians are notified. | Request closed, offer gone or technician unavailable → message, nothing changes. | Request `accepted` | FR-2.3 |
| UC-05 | Do the job | Technician | Assigned, request `accepted` | 1. Press Start Job.<br>2. Press Mark Completed.<br>3. The customer is notified each time. | Not assigned → 404/refused.<br>Wrong status → message. | Request `completed` | FR-3.3 |
| UC-06 | Review a job | Customer | Own request `completed` | 1. Choose stars, write a comment, submit.<br>2. The rating is recalculated.<br>3. The technician is notified. | Submitting again → review updated.<br>Not completed → refused. | One review | FR-2.4 |
| UC-07 | Verify a technician | Admin | Technician not verified | 1. Open Technicians.<br>2. Press Verify.<br>3. The system records who and when, audits and notifies. | Already verified → message.<br>Revoke reverses it. | Technician can send offers | FR-4.2, FR-4.7 |
| UC-08 | Suspend an account | Admin | Account active, not an admin | 1. Open Customers or Technicians.<br>2. Press Suspend (optional reason).<br>3. The system sets the status and audits. | Admin account → refused.<br>Reactivate reverses it and notifies. | User signed out on next request | FR-4.3 |
| UC-09 | Manage the menu | Admin | Signed in | 1. Open Menu Manager.<br>2. Add or edit an item with a parent.<br>3. The system checks for cycles and depth, then stores and audits. | Cycle, depth over 3 or invalid route → message. | Navigation shows the change | FR-4.6 |
| UC-10 | Read notifications | Any signed-in user | Has notifications | 1. Open the bell.<br>2. Click a notification.<br>3. It is marked read and its page opens. | Mark all as read.<br>Someone else's id → 404. | Unread count lowered | FR-5.1 |

The sequence diagrams for UC-01, 02, 03, 04, 06, 07 and 09 are in SDD §4.1.

---

### 10.3 Tabular descriptions in the lecture format

| UC-04 | Accept an offer |
|---|---|
| **Actors** | Customer; technicians who sent offers (they receive the result) |
| **Description** | The customer compares the offers on one of their pending requests and accepts one. The system assigns that technician, rejects the other offers and notifies every technician involved. |
| **Data** | Request id, offer id; the offer's price and ETA; the technician's rating |
| **Stimulus** | The customer presses **Accept** on an offer and confirms |
| **Response** | The request shows "Assigned" with the technician's name and the agreed price; the other offers show "Rejected" |
| **Comments** | The request must still be pending and the technician active and verified. All changes run in one transaction with the request row locked (FR-2.3, §11.3). |

| UC-02 | Post a request |
|---|---|
| **Actors** | Customer |
| **Description** | The customer describes a repair job so that technicians of that trade can send offers. |
| **Data** | Category, title, description, urgency, district, exact address, preferred time, optional budget, up to 3 photos |
| **Stimulus** | The customer submits the New Request form |
| **Response** | The request is saved as pending and appears in the customer's history and in the feed of technicians of that category |
| **Comments** | Every field is checked on the server (§12.4). If one field is wrong, nothing is saved and the form shows the errors with the typed values kept. |

## 11. Form-based specifications

Each specification uses Sommerville's form layout. "Source" says where the inputs come from, and "Destination" says where the outputs go.

### 11.1 Create service request (FR-2.1)

| Field | Specification |
|---|---|
| **Function** | Create service request |
| **Description** | Stores a new repair request and its photos for the signed-in customer. |
| **Inputs** | `category_id`, `title`, `description`, `urgency`, `preferred_time`, `budget_egp`, `district`, `location_details`, `photos[]` (0–3 files), `_csrf_token` |
| **Source** | The New Request form (`POST /customer/requests`), multipart |
| **Outputs** | A `service_requests` row with status `pending`. 0–3 `request_attachments` rows. Files in `uploads/requests/`. |
| **Destination** | Database; file system; redirect to `/customer/requests/{id}` |
| **Action** | 1. Check the CSRF token.<br>2. Validate the fields and photos (§12.4).<br>3. Check that the category is active.<br>4. Save the photos under random names.<br>5. Insert the request and attachments. |
| **Requires** | A signed-in, active customer; an active category |
| **Pre-condition** | None |
| **Post-condition** | The request is visible in the customer's history and in the feed of technicians of that category |
| **Side effects** | Photo files are written. When a validation error occurs, no file is kept and no row is written. |

### 11.2 Submit offer (FR-3.2)

| Field | Specification |
|---|---|
| **Function** | Submit offer |
| **Description** | Records a technician's priced offer on an open request. |
| **Inputs** | `price_egp` (1–100 000), `eta_or_duration` (≤ 100), `includes_materials` (0/1), `note` (≤ 300), `mode` (`budget` or empty), `_csrf_token`; request id from the URL |
| **Source** | Negotiate or Accept Budget panel in the feed (`POST /technician/requests/{id}/offers`) |
| **Outputs** | An `offers` row with status `pending`; a notification to the customer |
| **Destination** | Database; redirect to `/technician/offers` with "Your offer of {price} has been sent…" |
| **Action** | 1. Validate.<br>2. Check that the technician is verified and active.<br>3. Check that the request is `pending` and in the technician's category.<br>4. Check there is no pending offer from this technician.<br>5. In budget mode, take the price from the request.<br>6. Insert and dispatch `OfferSubmitted`. |
| **Requires** | Verified, active technician |
| **Pre-condition** | Request status `pending` |
| **Post-condition** | The offer is listed on the customer's request page |
| **Side effects** | One notification row |

### 11.3 Accept offer (FR-2.3)

| Field | Specification |
|---|---|
| **Function** | Accept offer |
| **Description** | Assigns the request to the technician of the chosen offer. |
| **Inputs** | Request id and offer id (URL), `_csrf_token` |
| **Source** | "Accept Offer" button on the customer's request page (`POST /customer/requests/{id}/offers/{offer}/accept`) |
| **Outputs** | Request: `accepted`, `assigned_technician_id`, `accepted_offer_id`, `final_price`. Chosen offer: `accepted`. Other pending offers: `rejected`. Notifications to every technician involved. |
| **Destination** | Database; redirect to the request page |
| **Action** | In one transaction:<br>1. `SELECT … FOR UPDATE` the request.<br>2. Check ownership and that the status is `pending`.<br>3. Check the offer is `pending` and the technician is active and verified.<br>4. Update the request and the offers.<br>5. Commit.<br>6. Dispatch `OfferAccepted`. |
| **Requires** | Signed-in owner of the request |
| **Pre-condition** | Request `pending`; offer `pending` |
| **Post-condition** | Exactly one accepted offer per request. The customer's contact details are visible to the assigned technician only. |
| **Side effects** | Notifications. If any check fails, nothing is changed (rollback). |

### 11.4 Submit or update review (FR-2.4)

| Field | Specification |
|---|---|
| **Function** | Review job |
| **Description** | Creates or updates the customer's review of a completed job and refreshes the technician's rating. |
| **Inputs** | `rating` (1–5), `comment` (≤ 1000), `_csrf_token`; request id |
| **Source** | Review form on a completed request (`POST /customer/requests/{id}/review`) |
| **Outputs** | One `reviews` row (insert or update); new `rating_avg` and `rating_count` on the technician profile; a notification to the technician |
| **Destination** | Database; redirect with "Thank you for your review!" or "Your review has been updated." |
| **Action** | 1. Validate.<br>2. Check the request belongs to the customer and is `completed`.<br>3. Insert or update the review.<br>4. Recalculate the average from all reviews of the technician.<br>5. Dispatch `ReviewSubmitted`. |
| **Requires** | Signed-in owner |
| **Pre-condition** | Request `completed` |
| **Post-condition** | `rating_avg` equals the average of the technician's reviews (hidden reviews included, D5) |
| **Side effects** | One notification |

### 11.5 Suspend user (FR-4.3)

| Field | Specification |
|---|---|
| **Function** | Suspend user |
| **Description** | Blocks a customer or technician account. |
| **Inputs** | User id (URL), `reason` (optional, ≤ 500), `_csrf_token` |
| **Source** | Suspend panel on `/admin/customers` or `/admin/technicians` (`POST /admin/users/{id}/suspend`) |
| **Outputs** | `users.status = 'suspended'`; a `user.suspend` audit row |
| **Destination** | Database; redirect back with a confirmation |
| **Action** | 1. Validate.<br>2. Refuse admin accounts and already suspended accounts.<br>3. Update the status.<br>4. Dispatch `UserSuspended`, which writes the audit entry. |
| **Requires** | Signed-in admin |
| **Pre-condition** | Target is an active customer or technician |
| **Post-condition** | The target cannot sign in. Their existing session ends at their next request (`AuthMiddleware`). |
| **Side effects** | Audit row |

### 11.6 Save menu item (FR-4.6)

| Field | Specification |
|---|---|
| **Function** | Save menu item |
| **Description** | Creates or updates one node of the navigation tree. |
| **Inputs** | `label`, `route`, `icon`, `role_id` (or empty for all portals), `parent_id`, `sort_order`, `is_active`, `_csrf_token` |
| **Source** | Menu Manager form (`POST /admin/menu`, `POST /admin/menu/{id}/update`) |
| **Outputs** | A `menu_items` row; a `menu.create` or `menu.update` audit row |
| **Destination** | Database; navigation of the chosen portal(s) |
| **Action** | 1. Validate (route must match `^/[A-Za-z0-9_\-/]*$` or be empty).<br>2. Walk up from the chosen parent: refuse if the item itself is found (cycle) or if the depth would be more than 3.<br>3. Save and audit. |
| **Requires** | Signed-in admin |
| **Pre-condition** | The parent, if any, exists |
| **Post-condition** | The tree has no cycles and is at most 3 levels deep |
| **Side effects** | Every portal page built after this shows the change |

---

## 12. Tabular specifications

### 12.1 Request status transitions

| From \ To | accepted | in_progress | completed | cancelled | Triggered by |
|---|---|---|---|---|---|
| **pending** (Open) | ✔ accept offer | — | — | ✔ customer or admin | FR-2.3, FR-2.5, FR-4.5 |
| **accepted** (Assigned) | — | ✔ assigned technician | — | ✔ customer or admin | FR-3.3, FR-2.5, FR-4.5 |
| **in_progress** | — | — | ✔ assigned technician | ✔ admin only | FR-3.3, FR-4.5 |
| **completed** | — | — | — | — | final |
| **cancelled** | — | — | — | — | final |
| **expired** | — | — | — | — | final (kept from the Phase 1 schema; not set by the application) |

The state diagram is SDD Figure 15.

### 12.2 Offer status transitions

| From | Event | To |
|---|---|---|
| pending | Customer accepts this offer | accepted |
| pending | Customer accepts another offer, or the request is cancelled | rejected |
| pending | Technician withdraws (request still open) | withdrawn |
| pending | Technician edits (request still open) | pending (new price, time, note) |
| accepted, rejected, withdrawn | — | final |

### 12.3 Notification triggers

| Event | Who is notified | Link |
|---|---|---|
| Offer sent, updated or withdrawn | Customer | The request |
| Offer accepted | Chosen technician; every other technician with a pending offer | Jobs; My offers |
| Job started, job completed | Customer (completion asks for a rating) | The request |
| Review submitted or updated | Technician | Reviews |
| Request cancelled by the customer | Assigned technician, or technicians with pending offers | Jobs; My offers |
| Request cancelled by an admin | Customer; assigned technician | The request; Jobs |
| Technician registered | Every active admin | Technicians |
| Technician verified, verification revoked | Technician | Feed; Dashboard |
| Account reactivated | The user | Their dashboard |
| Account suspended | Nobody (the user is signed out) | — |

### 12.4 Input validation

| Form | Field | Rule | Message when wrong (examples) |
|---|---|---|---|
| Sign-up, profile | Full name | Required; letters (Arabic too), spaces, `- . '` | "… is required." |
| Sign-up | E-mail | Required; valid; unique on the platform | "This email is already registered on the platform." |
| Sign-up, profile | Phone | Required; `01` + 9 digits; unique per role | "This phone number is already registered." |
| Sign-up, password change | Password | ≥ 8 characters with upper case, lower case, digit and symbol | "Password must contain at least one uppercase letter (A-Z)." |
| Sign-up, password change | Confirm password | Same as password | "Passwords do not match." |
| Technician sign-up | Specialty | Required; active category | — |
| Technician sign-up | Experience | 0–60 | — |
| Request | Title | Required; ≤ 150 | — |
| Request | Description | Required; 20–5000 | "… at least 20 characters." |
| Request | District | Required; ≤ 100 | "Governorate / District is required." |
| Request | Exact address | Required; ≤ 255 | "Exact address is required." |
| Request | Urgency | One of 4 values | — |
| Request | Preferred time | Required; ≤ 100 | "Preferred time is required." |
| Request | Budget | Optional; 0–100 000 | — |
| Request | Photos | ≤ 3; JPG/PNG/WebP by content; ≤ 5 MB; ≤ 8000 × 8000 px | "Only JPG, PNG or WebP images are allowed." / "Each file must be 5 MB or smaller." / "You can upload up to 3 photos per request." |
| Offer | Price | Required; 1–100 000 | — |
| Offer | Time | Required; ≤ 100 | — |
| Offer | Note | ≤ 300 | — |
| Review | Rating | Required; integer 1–5 | "Please select a rating." |
| Review | Comment | ≤ 1000 | — |
| Admin cancel | Reason | Required; 5–500 | "Cancellation reason is required." |
| Suspend, hide review | Reason | Optional; ≤ 500 | — |
| Category | Name | Required; unique; letters, numbers, `& / , . ' -` | "A category with this name already exists." |
| Menu item | Route | Empty or `^/[A-Za-z0-9_\-/]*$` | "Route must be an app path such as /admin/requests…" |

### 12.5 Access by role

✔ = allowed, 403 = refused, 404 = other people's records look missing.

| Area | Guest | Customer | Technician | Admin |
|---|---|---|---|---|
| Landing, choose portal | ✔ | ✔ | ✔ | ✔ |
| Sign-in and sign-up pages | ✔ | to dashboard | to dashboard | to dashboard |
| `/customer/*` | to sign-in | ✔ own records only (404 otherwise) | 403 | 403 |
| `/technician/*` | to sign-in | 403 | ✔ own offers and jobs only | 403 |
| `/admin/*` | to sign-in | 403 | 403 | ✔ |
| `/profile`, `/notifications` | to sign-in | ✔ own | ✔ own | ✔ own |

---

## 13. Traceability (Phase 2)

All 24 functional requirements are implemented. The full matrix (design → route → controller → service → unit tests → system test cases) is in [TRACEABILITY.md](TRACEABILITY.md).

| FR | Requirement | Main pages | Status | System test cases |
|---|---|---|---|---|
| FR-1.1 | Customer sign-up and sign-in | `/customer/signup`, `/customer/login` | Implemented | TC-AUTH-01, 02; TC-VAL-01, 02, 03, 08 |
| FR-1.2 | Technician sign-up and sign-in | `/technician/signup`, `/technician/login` | Implemented | TC-AUTH-03 |
| FR-1.3 | Admin sign-in, admin creation | `/admin/login`, `/admin/admins/new` | Implemented | TC-AUTH-04, TC-ADM-10 |
| FR-1.4 | Access control | every portal route | Implemented | TC-AUTH-02, 08, 10; TC-SEC-02, 03 |
| FR-1.5 | Sign-out | `POST /logout` | Implemented | TC-AUTH-05 |
| FR-1.6 | Sign-in protection (new) | sign-in pages | Implemented | TC-AUTH-06, 09; TC-SEC-07 |
| FR-1.7 | Profile and password (new) | `/profile` | Implemented | TC-AUTH-07 |
| FR-2.1 | Create and edit a request | `/customer/requests/new`, `…/{id}/edit` | Implemented | TC-CUS-01, 02, 08; TC-VAL-04, 05 |
| FR-2.2 | Request history | `/customer/requests`, `/customer/dashboard` | Implemented | TC-CUS-03 |
| FR-2.3 | Compare and accept offers | `/customer/requests/{id}` | Implemented | TC-CUS-04, 05 |
| FR-2.4 | Review | `/customer/requests/{id}` | Implemented | TC-CUS-06, TC-VAL-07 |
| FR-2.5 | Cancel a request (new) | `/customer/requests/{id}` | Implemented | TC-CUS-07, 08 |
| FR-3.1 | Request feed | `/technician/requests`, `…/other` | Implemented | TC-TEC-01 |
| FR-3.2 | Offers | `/technician/requests`, `/technician/offers` | Implemented | TC-TEC-02, 03, 04, 07, 08; TC-VAL-06; TC-SEC-08 |
| FR-3.3 | Jobs | `/technician/jobs` | Implemented | TC-TEC-05, 09 |
| FR-3.4 | Reputation | `/technician/dashboard`, `/technician/reviews` | Implemented | TC-TEC-06, TC-ADM-06 |
| FR-4.1 | Admin dashboard | `/admin/dashboard` | Implemented | TC-ADM-01 |
| FR-4.2 | Verification | `/admin/technicians` | Implemented | TC-ADM-02 |
| FR-4.3 | Suspension | `/admin/customers`, `/admin/technicians` | Implemented | TC-ADM-03, TC-AUTH-09 |
| FR-4.4 | Categories | `/admin/categories` | Implemented | TC-ADM-04, TC-VAL-09 |
| FR-4.5 | Request and review moderation | `/admin/requests`, `/admin/reviews` | Implemented | TC-ADM-05, 06 |
| FR-4.6 | Menu Manager (new) | `/admin/menu` | Implemented | TC-ADM-07 |
| FR-4.7 | Audit log (new) | `/admin/audit-log` | Implemented | TC-ADM-08 |
| FR-5.1 | Notifications (new) | bell, `/notifications` | Implemented | TC-NOT-01, 02; TC-SEC-09 |

---

## 14. Change log: v1.0 → v2.0

| # | Section | Change | Reason |
|---|---|---|---|
| 1 | Whole document | Added Preface, Similar Systems, Glossary, Scenarios, use-case descriptions, form-based and tabular specifications | Sections required by the course rubric that v1.0 did not have |
| 2 | §5, §6 | Each requirement is now written twice: a user requirement in plain language (§5) and a system requirement with limits and messages (§6) | Rubric asks for user and system requirements separately |
| 3 | FR-2.1–FR-4.5 | "Interactive prototype", "simulated" and "mock data" replaced by stored, tested behaviour | Phase 2 implements the marketplace |
| 4 | FR-1.6, FR-1.7, FR-2.5, FR-4.6, FR-4.7, FR-5.1 | New requirements | Phase 2 scope (PHASE2_PLAN.md §1.1) |
| 5 | FR-1.1, FR-1.4 | Session key `$_SESSION['customer_id']` and `*/dashboard.php` paths replaced by one `users` table and role routes | The 3 identity tables were merged (SDD §5.6) |
| 6 | FR-1.4, FR-1.6 | Login no longer reveals whether an e-mail exists | Phase 1 finding P9 (user enumeration) |
| 7 | FR-1.5 | Sign-out now also expires the cookie | Phase 1 finding P6 |
| 8 | FR-4.3 | A suspended user is signed out at once in every portal | Phase 1 finding P7 (only the technician dashboard checked) |
| 9 | FR-1.2, FR-3.4 | New technicians have no rating instead of 5.00 | Phase 1 finding P15 (unearned rating) |
| 10 | FR-2.1 | Photo limit fixed at 3 (v1.0 screens said 5); categories come from the database, not a fixed list | Phase 1 findings P13, P14 |
| 11 | FR-4.4 | Rename uses a form instead of a browser prompt; delete added for unused categories | No inline JavaScript (CSP, D14) |
| 12 | NFR-2.1 | Palette corrected to the real CSS tokens (blue #2563EB and amber #F59E0B; Coral #FF7E47 and Emerald #10B981 removed) | Phase 1 finding C1 |
| 13 | NFR-3.1 | Adds a server response target (< 500 ms) next to the in-browser target | Phase 2 has real server work |
| 14 | NFR-3.2 | "MySQL 8.0+" widened to "MySQL 8 or MariaDB 10.4+" | XAMPP ships MariaDB |
| 15 | NFR-1.5–1.7, NFR-2.5, NFR-3.3, NFR-4.1, NFR-4.2 | New non-functional requirements | Checkpoint 8 security and quality work |
| 16 | §6 of v1.0 | Phase 1 traceability table replaced (it numbered requirements differently from its own §3, for example "FR-4.1 Offer Acceptance", "FR-6.x" admin) | One numbering everywhere; see §13 and TRACEABILITY.md |
| 17 | §5 of v1.0 | Architecture and database moved to the SDD | They are design, not requirements |
| 18 | §7 of v1.0 | Demo script removed; the Phase 2 demo script is a separate document | Not a requirement |
| 19 | §8 | Mock-up screens replaced by 42 screenshots of the real system | Rubric: prototype of all pages |
| 20 | §4.5, §6.6, §7.5, §7.6, §15 | Stakeholders, rationale, types of non-functional requirement, domain requirements and the requirements-engineering process added | Requirements-engineering lecture |
| 21 | FR-2.1, §12.4 | District, exact address and preferred time are now required | A technician needs them to price a visit |
| 22 | §16 | Product backlog of user stories added | Agile lecture (XP and Scrum) |

---

## 15. Requirements engineering process

The requirements were found, written, checked and changed with the activities of the requirements-engineering lecture: elicitation, specification, validation and management. The process was iterative: Phase 1 produced SRS v1.0 and a prototype; Phase 2 refined both.

### 15.1 Elicitation and analysis

| Activity | What the team did | Result |
|---|---|---|
| Requirements discovery | Studied similar marketplaces (§2) and wrote scenarios of real use (§9). The Phase 1 prototype was reviewed and its problems were listed as findings P1–P20 (`docs/PHASE2_PLAN.md`). | Candidate requirements; Phase 1 findings |
| Classification and organisation | Grouped requirements by role: accounts, customer, technician, administrator, notifications | FR-1.x to FR-5.x |
| Prioritisation and negotiation | Kept the rubric items first; moved deployment, HTTPS and the other bonus items out of scope | Scope in §1.4 |
| Specification | Wrote each requirement twice: user requirement (§5) and system requirement (§6), then form-based (§11) and tabular (§12) specifications for the complex ones | This document |

### 15.2 Requirements validation

Validation checks that the requirements describe the system the customer really wants. An error found here is far cheaper to fix than after delivery.

| Check | Question | How it was done for HomeFix |
|---|---|---|
| Validity | Do the functions support the users' needs? | Each function is traced to a scenario (§9) or a use case (§10) |
| Consistency | Are there conflicts? | The status tables (§12.1, §12.2) define one allowed set of moves; the system requirements use the same limits as the validation table (§12.4) |
| Completeness | Is every needed function there? | Every page of the prototype (§8) maps to a requirement; the traceability matrix (§13) has no empty row |
| Realism | Can it be built with the time and technology? | Bonus items were left out (§1.4); the system was built and runs on XAMPP |
| Verifiability | Can each requirement be checked? | Every FR has at least one test (§13), and every NFR has a "How it is checked" column (§7) |

**Techniques used:** reviews of this document by the team, prototyping (the Phase 1 prototype and the Phase 2 screens), and test-case generation (TESTING.md §4–§6: each test case names the requirement it checks).

### 15.3 Requirements management

Requirements change as the system is used and understood. The changes from v1.0 to v2.0 are listed with their reasons in §14, and every requirement is linked to its design, code and tests in §13 and `docs/TRACEABILITY.md`, so the effect of a change can be found.

---

## 16. Product backlog: user stories

In agile development, user requirements are written as user stories and kept in a prioritised product backlog (agile lecture: XP and Scrum). Each story below points to the functional requirements that specify it. *Priority* is the order of value for the users; *Size* is the team's estimate in ideal days (a relative size: a story of size 6 is about three times a story of size 2); *Sprint* is the checkpoint that delivered it (SDD §7.3).

| ID | User story | FRs | Priority | Size | Sprint |
|---|---|---|---|---|---|
| US-01 | As a **customer**, I want to create an account and sign in, so that my requests are kept under my name. | FR-1.1, FR-1.4–1.6 | Must | 3 | CP3 |
| US-02 | As a **technician**, I want to sign up with my specialty and area, so that I see jobs I can do. | FR-1.2 | Must | 1 | CP3 |
| US-03 | As an **admin**, I want to sign in to my own portal and create other admins, so that only staff can manage the platform. | FR-1.3 | Must | 1 | CP3 |
| US-04 | As a **customer**, I want to post a repair request with photos, so that technicians understand the job and can price it. | FR-2.1 | Must | 2 | CP4 |
| US-05 | As a **customer**, I want to compare offers by price, rating or time and accept one, so that I choose the technician that suits me. | FR-2.3 | Must | 2 | CP4 |
| US-06 | As a **technician**, I want to see open requests in my specialty and send an offer, so that I can win jobs. | FR-3.1, FR-3.2 | Must | 3 | CP5 |
| US-07 | As a **technician**, I want to mark a job as started and completed, so that the customer knows the progress. | FR-3.3 | Must | 1 | CP5 |
| US-08 | As an **admin**, I want to verify technicians, so that customers can trust them. | FR-4.2 | Must | 1 | CP6 |
| US-09 | As a **customer**, I want to rate a technician after the job, so that other customers can choose well. | FR-2.4 | Should | 1 | CP4 |
| US-10 | As a **customer**, I want to see all my requests and cancel one, so that I stay in control of my jobs. | FR-2.2, FR-2.5 | Should | 1 | CP4 |
| US-11 | As a **technician**, I want to see my rating and reviews, so that I know how customers see my work. | FR-3.4 | Should | 1 | CP5 |
| US-12 | As an **admin**, I want to suspend users, moderate requests and reviews, and manage categories, so that the marketplace stays safe and up to date. | FR-4.1, FR-4.3–4.5 | Should | 2 | CP6 |
| US-13 | As an **admin**, I want to edit each portal's menu, so that navigation can change without code. | FR-4.6 | Should | 1 | CP6 |
| US-14 | As an **admin**, I want a log of every admin action, so that changes can be checked later. | FR-4.7 | Should | 1 | CP6 |
| US-15 | As **any user**, I want to be notified about events that concern me, so that I do not miss an offer or a job update. | FR-5.1 | Should | 4 | CP7 |
| US-16 | As **any user**, I want to update my profile and password, so that my details stay correct and safe. | FR-1.7 | Could | 1 | CP3 |

The backlog also holds technical items that are not user stories: the MVC foundation (CP1, size 4), the database and Phase 1 migration (CP2, size 3), and the quality pass (CP8).

### 16.1 Story broken into tasks

The development team breaks each story into tasks, as in the XP lecture. Story US-05 (*accept an offer*):

| Task | Description | Code |
|---|---|---|
| T1 | List the offers on the request with the technician's rating | `OfferRepository::forRequest()` |
| T2 | Sort the offers by price, rating or time | `OfferSorter` and its three strategies |
| T3 | Accept one offer: assign the technician, reject the others, all in one transaction | `OfferService::accept()`, `OfferRepository::accept()` |
| T4 | Notify the accepted and the rejected technicians | `OfferAccepted` event, `NotifyPartiesListener` |
| T5 | Show the result on the request page | `customer/requests/show.php` |
| T6 | Write the tests | `CustomerModuleTest::testAcceptAssignsTechnicianRejectsOthersAndNotifies`, `RepositoriesTest::testAcceptOfferIsOneTransaction` |

