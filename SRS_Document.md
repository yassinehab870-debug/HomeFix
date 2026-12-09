# Software Requirements Specification (SRS)
## HomeFix — On-Demand Home Maintenance & Repair Services Platform

**Document Version:** 1.0 (Phase 1 Release)  
**Project Track:** Software Engineering Phase 1 Discussion  
**Prototype Scope:** Frontend Prototype & Functional User Account Management  
**Status:** Approved for Phase 1 Evaluation  

---

## 1. Introduction

### 1.1 Purpose
This document provides the formal **Software Requirements Specification (SRS)** for **HomeFix**, an on-demand web-based marketplace connecting Egyptian homeowners and property managers with verified local maintenance technicians (plumbers, electricians, HVAC mechanics, carpenters, painters, appliance repairers). 

For the **Phase 1 Discussion**, the objective is to demonstrate the system's core concept, user experience, and architectural foundation through:
1. **Fully Functional Authentication & Account Management:** Real database persistence for registration, role-specific logins, password security, session handling, and logout.
2. **Interactive Frontend Prototype:** Complete, high-fidelity user interfaces for Customers, Technicians, and Administrators powered by realistic mock datasets and interactive simulated workflows (without complex background transactional business logic).

### 1.2 Document Conventions
- **FR-#**: Functional Requirement identifier.
- **NFR-#**: Non-Functional Requirement identifier.
- **Priority Levels**:
  - **Core (Phase 1)**: Fully operational account backend + complete interactive UI with mock data.
  - **Extended (Phase 2)**: Persistent database transactions for requests, bidding, escrow payments, and chat.

### 1.3 Intended Audience
- Course Instructors, Teaching Assistants, and Evaluation Committee.
- Project Team Members (Frontend and Backend engineers).
- System Architects and Quality Assurance Reviewers.

### 1.4 Project Scope
HomeFix addresses the lack of transparent, reliable, and standardized home repair services in urban Egypt. By providing dedicated portals for Customers, Technicians, and Platform Administrators, HomeFix replaces informal informal referrals with a structured bidding and review marketplace.

```
+-------------------------------------------------------------------+
|                            HomeFix                                |
+------------------+-----------------------+------------------------+
|  Customer Portal |   Technician Portal   |   Admin Control Center |
|  - Post Request  |   - Browse Trades     |   - Verify Technicians |
|  - Compare Offers|   - Submit Quotations |   - Moderate Accounts  |
|  - Track Status  |   - Manage Jobs       |   - Manage Categories  |
|  - Rate Techs    |   - View Performance  |   - Audit & Reviews    |
+------------------+-----------------------+------------------------+
|  Functional Account Subsystem (MySQL: Signup / Login / Sessions)   |
+-------------------------------------------------------------------+
```

---

## 2. Overall Description

### 2.1 Product Perspective
HomeFix is an autonomous 3-tier web application built upon Apache, PHP, and MySQL (XAMPP stack). 

- **Tier 1 (Presentation Layer):** HTML5, Vanilla CSS3 (`style.css`, `dashboard.css`), dynamic JavaScript for in-browser client interaction, responsive grids, and SVG iconography.
- **Tier 2 (Application Layer):** Modular PHP backend providing route guarding, CSRF protection, session management, and simulated prototyping endpoints.
- **Tier 3 (Data Layer):** MySQL relational database schema supporting user authentication (`admins`, `customers`, `technicians`) and reference categories.

### 2.2 User Roles & Personas

| Role | Description | Primary Phase 1 Capabilities |
| :--- | :--- | :--- |
| **Customer** | Homeowner, tenant, or property manager needing repair services. | Register/Login, view dashboard stats, browse request history, submit simulated service requests, review incoming offers, submit simulated ratings. |
| **Technician** | Skilled independent tradesperson (Plumber, Electrician, HVAC, etc.). | Register with trade details/Login, view verification badge, inspect trade-filtered available requests, submit simulated quotes, manage assigned jobs. |
| **Administrator** | Platform supervisor overseeing safety, trade supply, and quality. | Login, view live platform statistics, verify technicians, suspend/reactivate users, manage trade categories, audit requests & reviews. |

### 2.3 Phase 1 Implementation Strategy

To satisfy Phase 1 evaluation guidelines without unnecessary backend complexity:
1. **Design & Styling Preservation:** The production-grade CSS design system (colors, typography, cards, badges, navigation, hover transitions) is preserved 100% intact.
2. **Account Subsystem (Active Backend):** Database-driven authentication with password hashing (`password_verify`), CSRF tokens (`_csrf_token`), and session segregation.
3. **Marketplace & Dashboards (Interactive Frontend):** Requests, offers, reviews, and admin actions are pre-loaded with comprehensive mock data, allowing interactive demonstration of sorting, filtering, and simulated form submissions.

---

## 3. Functional Requirements (FR)

### Module 1: User Account & Authentication Subsystem (Fully Functional Backend)

* **FR-1.1 Customer Registration & Login:**
  - The system shall allow prospective customers to create an account with full name, email, Egyptian phone number (`01XXXXXXXXX`), address, and a secure password.
  - Passwords shall be hashed using `PASSWORD_DEFAULT` (bcrypt).
  - The system shall enforce unique email addresses.
  - Upon successful credentials verification, a persistent secure session (`$_SESSION['customer_id']`) shall be initialized.

* **FR-1.2 Technician Registration & Login:**
  - Technicians shall register by providing full name, email, phone number, trade specialty (e.g., Plumbing, Electrical, HVAC), primary service area, years of experience, and a professional bio.
  - New technician accounts default to `is_verified = 0` (Pending Admin Review).
  - The system shall authenticate technicians and redirect them to `technician/dashboard.php`.
  - If a technician is suspended by an administrator, login shall be refused with an informative message.

* **FR-1.3 Administrator Registration & Login:**
  - Authorized administrators shall authenticate via `admin/login.php` using encrypted credentials.
  - Existing administrators can provision new administrators through `admin/signup.php`.

* **FR-1.4 Session Management & Access Control:**
  - Access to `customer/dashboard.php`, `technician/dashboard.php`, and `admin/dashboard.php` shall be restricted to authenticated sessions of the matching role. Unauthorized requests shall redirect to the respective login screen.
  - Login forms shall regenerate session IDs upon authentication to prevent session fixation attacks.

* **FR-1.5 Logout & Session Invalidation:**
  - Every dashboard topbar shall provide a CSRF-protected logout button that destroys session variables and invalidates the session cookie.

---

### Module 2: Customer Request Management (Phase 1 Frontend Prototype)

* **FR-2.1 Categorized Request Submission Form:**
  - Customers shall have access to an intuitive request posting form with:
    - Service Category selector (Plumbing, Electrical, HVAC, Carpentry, Painting, Appliance Repair).
    - Quick-select urgency buttons (*Emergency*, *Today*, *Within 3 days*, *Flexible*).
    - Preferred time window (*Morning*, *Afternoon*, *Evening*).
    - Budget in Egyptian Pounds (EGP).
    - Cairo/Giza District selector.
    - Title and detailed description textarea.
  - In Phase 1, form submission displays an interactive success confirmation banner and clears the form without requiring database schema overhead.

* **FR-2.2 Request History & Status Tracking:**
  - The customer dashboard shall display a comprehensive list of service requests with live status badges:
    - `Open` (yellow)
    - `Assigned` (blue)
    - `In Progress` (purple)
    - `Completed` (green)
    - `Cancelled` (red)
  - Users shall be able to filter their request history by typing in an instant search bar.

* **FR-2.3 Offer Inspection & Assignment:**
  - For open requests, customers shall see incoming technician offers displaying technician name, star rating, quoted price (EGP), and estimated turnaround time.
  - Customers can sort offers by *Price*, *Rating*, or *ETA*.
  - Clicking "Accept Offer" triggers an interactive confirmation simulation assigning the technician.

* **FR-2.4 Customer Ratings & Reviews:**
  - Completed jobs shall allow customers to select a 1-5 star rating and type feedback.
  - Rating stars highlight interactively on hover and click.
  - Submitting a review triggers simulated confirmation.

---

### Module 3: Technician Workspace & Quotations (Phase 1 Frontend Prototype)

* **FR-3.1 Feed of Available Customer Requests:**
  - Technicians shall view open service requests matching their specialty and territory.
  - Each request card shows customer location, urgency badge, budget, and description.

* **FR-3.2 Quotation Submission:**
  - Technicians can open an inline offer form specifying their proposed price (EGP), ETA, and a note.
  - Submission triggers interactive UI feedback.

* **FR-3.3 Active Job Tracking:**
  - Shows assigned and in-progress jobs with customer address, phone contact, and agreed price.
  - Includes quick buttons to simulate job status advancement ("Start Job", "Mark as Completed").

* **FR-3.4 Technician Reputation & Verification Display:**
  - Displays the technician's official verification badge (`Verified` / `Pending Verification`).
  - Displays average customer rating (e.g., `4.8 / 5.0`) and total completed jobs counter.

---

### Module 4: Platform Administration & Moderation (Phase 1 Frontend Prototype)

* **FR-4.1 Control Center Statistics:**
  - Displays high-level platform health indicators:
    - Total & Active Registered Customers.
    - Total, Verified, and Pending Technicians.
    - Total Requests (Open, Assigned, Completed, Cancelled).
    - Platform Administrators count.

* **FR-4.2 Technician Verification & Credential Approval:**
  - Lists all registered technicians with trade, years of experience, bio, and verification status.
  - Admin can click "Verify" or "Revoke" with instant simulated feedback.

* **FR-4.3 User Account Moderation:**
  - Admin can inspect Customer and Technician accounts and toggle status between `Active` and `Suspended`.

* **FR-4.4 Category & Trade Management:**
  - Admin can view technician supply coverage across trades (e.g., Plumbing: 4 pros; Electrical: 3 pros).
  - Admin can add new categories, rename categories via prompt, or toggle category visibility.

* **FR-4.5 Job Cancellation & Review Moderation:**
  - Admin can audit all recent marketplace requests and cancel policy-violating jobs with an audited reason.
  - Admin can hide offensive or fraudulent customer reviews without breaking rating aggregates.

---

## 4. Non-Functional Requirements (NFR)

### 4.1 Security Requirements
- **NFR-1.1 Password Cryptography:** All passwords stored in database tables must use one-way hashing with salt (`bcrypt` via `password_hash`).
- **NFR-1.2 CSRF Protection:** All mutating POST requests must include a synchronized hidden `_csrf_token` checked using constant-time string comparison (`hash_equals`).
- **NFR-1.3 SQL Injection Prevention:** All live authentication queries must employ prepared statements (`$stmt = $conn->prepare(...)`) with typed parameter binding.
- **NFR-1.4 Cross-Site Scripting (XSS) Mitigation:** All user-supplied output rendered into HTML attributes or text nodes must be sanitized with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.

### 4.2 Usability & Aesthetic Quality
- **NFR-2.1 Professional Styling:** The application must maintain a polished visual aesthetic using a curated color palette (Navy Blue `#123B65`, Coral Accent `#FF7E47`, Emerald `#10B981`, Amber `#F59E0B`, Ruby `#EF4444`).
- **NFR-2.2 Micro-Interactions:** Buttons, table rows, and navigation pills must feature smooth CSS transitions (0.2s cubic ease) and clear hover states.
- **NFR-2.3 Responsiveness:** All layouts must adapt seamlessly to desktop, tablet, and mobile viewport widths.
- **NFR-2.4 Zero Broken States:** All prototype features must display realistic, context-appropriate data rather than placeholder blanks (`Lorem Ipsum`).

### 4.3 Performance & Reliability
- **NFR-3.1 Response Time:** In-browser prototyping interactions (table filtering, status updates, simulated alerts) must execute in under 50 milliseconds.
- **NFR-3.2 Portability:** The platform must execute without external cloud dependencies on standard local XAMPP environments (PHP 8.0+ and MySQL 8.0+).

---

## 5. System Architecture & Database Design

### 5.1 System Architecture Diagram
```
+--------------------------------------------------------------+
|                        Client Browser                        |
|   - Landing Page (index.php)                                 |
|   - Role Selection (user_select.php)                         |
|   - Customer Portal (customer/dashboard.php)                 |
|   - Technician Portal (technician/dashboard.php)             |
|   - Admin Control Center (admin/dashboard.php)               |
+------------------------------+-------------------------------+
                               | HTTP(S) Request + CSRF Token
                               v
+--------------------------------------------------------------+
|                     Web Server (Apache/PHP)                  |
|   - config/security.php (CSRF, XSS, Session Guards)          |
|   - config/database.php (MySQLi Connection Handler)          |
|   - Role-Based Authentication Controllers                    |
|   - Phase 1 Simulated Action Handlers                        |
+------------------------------+-------------------------------+
                               | Prepared SQL Queries
                               v
+--------------------------------------------------------------+
|                     MySQL Database Engine                    |
|   - customers    (id, full_name, email, password, phone...)  |
|   - technicians  (id, full_name, email, password, specialty)|
|   - admins       (id, full_name, email, password...)         |
|   - categories   (id, name, is_active)                       |
+--------------------------------------------------------------+
```

### 5.2 Phase 1 Database Schema (sql/setup.sql)

```sql
-- Customers Table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) DEFAULT '',
    status ENUM('active','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Technicians Table
CREATE TABLE IF NOT EXISTS technicians (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    specialty VARCHAR(100) NOT NULL,
    service_area VARCHAR(150) DEFAULT '',
    experience_years INT DEFAULT 1,
    bio TEXT,
    is_verified TINYINT(1) DEFAULT 0,
    rating_avg DECIMAL(3,2) DEFAULT 5.00,
    status ENUM('active','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Administrators Table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Service Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    is_active TINYINT(1) DEFAULT 1
);
```

---

## 6. Traceability Matrix (Phase 1 vs. Phase 2)

| Requirement Code | Requirement Name | Phase 1 Scope (Current) | Phase 2 Scope (Future) |
| :--- | :--- | :--- | :--- |
| **FR-1.1** | Customer Sign-up & Login | **Functional Database Backend** | Add OAuth2 (Google/Facebook) |
| **FR-1.2** | Technician Sign-up & Login | **Functional Database Backend** | Add National ID Document Upload |
| **FR-1.3** | Admin Login & Management | **Functional Database Backend** | Add Role-Based Granular Permissions |
| **FR-2.1** | Service Request Submission | **Interactive UI Prototype** | Full DB persistence & File Attachments |
| **FR-2.2** | Request Status Tracking | **Mock Data with Search Filters** | Live WebSocket Notifications |
| **FR-3.1** | Technician Job Feed | **Trade-filtered Mock Dataset** | GPS-based Proximity Geo-querying |
| **FR-3.2** | Quotation / Bid Submission | **Interactive UI Prototype** | Live Escrow & Counter-offer System |
| **FR-4.1** | Offer Acceptance | **Interactive UI Simulation** | Payment Gateway (Fawry / Card) |
| **FR-5.1** | Customer Ratings & Reviews | **Interactive 5-Star UI** | Photo Reviews & Public Profile Badges |
| **FR-6.1** | Admin Metrics Dashboard | **Interactive Visual Cards** | Chart.js Historical Revenue Analytics |
| **FR-6.2** | Technician Verification | **Simulated Action Banner** | Government Registry Verification API |
| **FR-6.3** | Account Suspension | **Simulated Action Banner** | Automated Fraud Detection & Suspension |

---

## 7. Phase 1 Discussion & Demonstration Script

For a high-impact presentation during your Phase 1 project discussion:

1. **Architecture & Project Vision (2 min):**
   - Present `index.php`: explain HomeFix's mission to solve unstructured home repairs in Egypt. Show categories, hero call-to-actions, and trade highlights.
   - Present `user_select.php`: show the clean 3-role entry portal.

2. **Functional Account Backend (3 min):**
   - Demonstrate `customer/signup.php` and `customer/login.php`: create a new customer account or log in with existing credentials.
   - Highlight the security measures: bcrypt password hashing, CSRF token verification, and session authentication.

3. **Customer Experience & Interaction (3 min):**
   - Tour `customer/dashboard.php`:
     - Show pre-loaded requests across different lifecycle stages (Open, Assigned, Completed).
     - Submit a simulated repair request using the categorized form and urgency pills.
     - Review incoming technician bids and demonstrate the sorting pills (Price, Rating, ETA).
     - Demonstrate interactive 5-star rating submission.

4. **Technician Experience (3 min):**
   - Log in via `technician/login.php`:
     - Tour `technician/dashboard.php`:
     - Show available repair jobs matching the technician's trade.
     - Demonstrate opening a quote form and submitting a price offer.
     - Show active job tracking with client contact information.

5. **Super Admin Control Center (3 min):**
   - Tour `admin/dashboard.php`:
     - Show high-level system KPIs (customers, technicians, requests, active trades).
     - Filter technicians, click "Verify" or "Suspend".
     - Inspect service requests and cancel an inappropriate job with reason logging.
     - Moderate abusive reviews.

6. **SRS & Code Quality Review (1 min):**
   - Present this `SRS_Document.md` as the blueprint proving alignment between system specifications and prototype delivery.
