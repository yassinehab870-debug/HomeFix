-- =====================================================================
-- HomeFix — full database in ONE file (for phpMyAdmin / XAMPP)
--
-- How to use:
--   1. Start Apache and MySQL in the XAMPP Control Panel.
--   2. Open http://localhost/phpmyadmin → Import → choose this file → Import.
--   It creates the database `homefix_db`, all tables, the menu, the default
--   admin and the demo accounts (see README.md for the logins).
--
-- Safe to import again: nothing is dropped or emptied.
-- Built from schema.sql + migrations/002_reference_data.sql + seed.sql.
-- =====================================================================

-- ============================== schema.sql ==============================
-- =====================================================================
-- HomeFix — Phase 2 database schema (single source of truth)
-- MariaDB 10.4+ / MySQL 8.0+, InnoDB, utf8mb4_unicode_ci
--
-- Safe to run more than once, and safe on a Phase 1 database:
--   * every table uses CREATE TABLE IF NOT EXISTS
--   * the Phase 1 `categories` table is upgraded in place (columns added)
--   * Phase 1 tables (admins, customers, technicians) are never touched;
--     database/migrations/001_phase1_to_phase2.sql copies their rows.
--
-- Run order: schema.sql → migrations/001_phase1_to_phase2.sql (only if Phase 1
-- tables exist) → seed.sql (optional demo data). `php database/install.php` does all three.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS homefix_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE homefix_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Migration bookkeeping
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS schema_migrations (
    version    VARCHAR(100) NOT NULL PRIMARY KEY,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- roles: the three user roles (reference data, fixed ids)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id   TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    name VARCHAR(20) NOT NULL,
    UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (id, name) VALUES (1, 'customer'), (2, 'technician'), (3, 'admin');

-- ---------------------------------------------------------------------
-- users: one row per account, all roles (replaces admins/customers/technicians)
-- Email is unique per role (D16): Phase 1 let one person hold a customer and a
-- technician account with the same email, and each role has its own login page.
-- Phone is unique per role, enforced in UserService (D12); NULL for admins.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    role_id    TINYINT UNSIGNED NOT NULL,
    full_name  VARCHAR(100) NOT NULL,
    email      VARCHAR(191) NOT NULL,
    phone      VARCHAR(20) NULL,
    password   VARCHAR(255) NOT NULL,
    status     ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_role_email (role_id, email),
    KEY idx_users_email (email),
    KEY idx_users_role_status (role_id, status),
    KEY idx_users_phone (phone),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories: service trades. Upgrades the Phase 1 table in place.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE categories MODIFY id INT UNSIGNED NOT NULL AUTO_INCREMENT;
ALTER TABLE categories ADD COLUMN IF NOT EXISTS description VARCHAR(255) NULL AFTER name;
ALTER TABLE categories ADD COLUMN IF NOT EXISTS icon VARCHAR(30) NOT NULL DEFAULT 'maintenance' AFTER description;
ALTER TABLE categories ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Canonical categories (decision D3). Existing rows keep their ids.
INSERT IGNORE INTO categories (name, description, icon) VALUES
    ('Plumbing',            'Leak repairs, pipe installations, drain cleaning, water heaters, faucets, and bathroom fittings.', 'plumbing'),
    ('Electrical',          'Wiring, circuit breaker panels, lighting, ceiling fans, switches, and electrical troubleshooting.', 'electrical'),
    ('HVAC',                'AC servicing, refrigerant recharge, compressor repair, thermostat setup, and duct inspection.', 'hvac'),
    ('Carpentry',           'Custom cabinetry, furniture repair, door locks, door/window frame adjustments, and woodwork.', 'carpentry'),
    ('Painting',            'Interior & exterior wall painting, drywall plastering, wallpaper installation, and surface finishes.', 'painting'),
    ('Appliance Repair',    'Washing machines, refrigerators, ovens and water heaters: inspection and genuine parts replacement.', 'appliance'),
    ('General Maintenance', 'Fixture replacements, general handyman tasks, and routine home upkeep.', 'maintenance'),
    ('Locksmith',           'Lock repair and replacement, door security upgrades, and emergency lockouts.', 'locksmith');

-- Fill description/icon for Phase 1 rows that existed before these columns.
UPDATE categories SET icon = 'plumbing',   description = COALESCE(description, 'Leak repairs, pipe installations, drain cleaning, water heaters, faucets, and bathroom fittings.') WHERE name = 'Plumbing';
UPDATE categories SET icon = 'electrical', description = COALESCE(description, 'Wiring, circuit breaker panels, lighting, ceiling fans, switches, and electrical troubleshooting.') WHERE name = 'Electrical';
UPDATE categories SET icon = 'hvac',       description = COALESCE(description, 'AC servicing, refrigerant recharge, compressor repair, thermostat setup, and duct inspection.') WHERE name = 'HVAC';
UPDATE categories SET icon = 'carpentry',  description = COALESCE(description, 'Custom cabinetry, furniture repair, door locks, door/window frame adjustments, and woodwork.') WHERE name = 'Carpentry';
UPDATE categories SET icon = 'painting',   description = COALESCE(description, 'Interior & exterior wall painting, drywall plastering, wallpaper installation, and surface finishes.') WHERE name = 'Painting';
UPDATE categories SET icon = 'maintenance', description = COALESCE(description, 'Fixture replacements, general handyman tasks, and routine home upkeep.') WHERE name = 'General Maintenance';

-- ---------------------------------------------------------------------
-- customer_profiles: 1:1 extension of users for role = customer
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customer_profiles (
    user_id  INT UNSIGNED NOT NULL PRIMARY KEY,
    address  VARCHAR(255) NOT NULL DEFAULT '',
    district VARCHAR(100) NULL,
    CONSTRAINT fk_customer_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- technician_profiles: 1:1 extension of users for role = technician
-- rating_avg is NULL until the first review (D5); hidden reviews still count.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS technician_profiles (
    user_id          INT UNSIGNED NOT NULL PRIMARY KEY,
    category_id      INT UNSIGNED NOT NULL,
    service_area     VARCHAR(150) NULL,
    experience_years TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bio              TEXT NULL,
    is_verified      TINYINT(1) NOT NULL DEFAULT 0,
    verified_by      INT UNSIGNED NULL,
    verified_at      DATETIME NULL,
    rating_avg       DECIMAL(3,2) NULL,
    rating_count     INT UNSIGNED NOT NULL DEFAULT 0,
    completed_jobs   INT UNSIGNED NOT NULL DEFAULT 0,
    KEY idx_technician_profiles_category (category_id),
    KEY idx_technician_profiles_verified (is_verified),
    KEY idx_technician_profiles_verified_by (verified_by),
    CONSTRAINT chk_technician_experience CHECK (experience_years <= 60),
    CONSTRAINT chk_technician_rating CHECK (rating_avg IS NULL OR rating_avg BETWEEN 1 AND 5),
    CONSTRAINT fk_technician_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_technician_profiles_category FOREIGN KEY (category_id) REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_technician_profiles_verified_by FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- service_requests: a customer's repair job and its lifecycle
-- pending (Open) → accepted (Assigned) → in_progress → completed; side exits cancelled, expired
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS service_requests (
    id                     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    customer_id            INT UNSIGNED NOT NULL,
    category_id            INT UNSIGNED NOT NULL,
    assigned_technician_id INT UNSIGNED NULL,
    accepted_offer_id      INT UNSIGNED NULL,
    title                  VARCHAR(150) NOT NULL,
    description            TEXT NOT NULL,
    urgency                ENUM('Emergency', 'Today', 'Within 3 days', 'Flexible') NOT NULL DEFAULT 'Flexible',
    preferred_time         VARCHAR(100) NULL,
    budget_egp             DECIMAL(10,2) NULL,
    district               VARCHAR(100) NULL,
    location_details       VARCHAR(255) NULL,
    status                 ENUM('pending', 'accepted', 'in_progress', 'completed', 'cancelled', 'expired') NOT NULL DEFAULT 'pending',
    final_price            DECIMAL(10,2) NULL,
    cancel_reason          VARCHAR(500) NULL,
    cancelled_by           INT UNSIGNED NULL,
    created_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    completed_at           DATETIME NULL,
    KEY idx_requests_status (status),
    KEY idx_requests_customer_status (customer_id, status),
    KEY idx_requests_category_status (category_id, status),
    KEY idx_requests_technician_status (assigned_technician_id, status),
    KEY idx_requests_accepted_offer (accepted_offer_id),
    KEY idx_requests_cancelled_by (cancelled_by),
    CONSTRAINT chk_requests_budget CHECK (budget_egp IS NULL OR budget_egp BETWEEN 0 AND 100000),
    CONSTRAINT chk_requests_final_price CHECK (final_price IS NULL OR final_price BETWEEN 1 AND 100000),
    CONSTRAINT fk_requests_customer FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_requests_category FOREIGN KEY (category_id) REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_requests_technician FOREIGN KEY (assigned_technician_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_requests_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- request_attachments: up to 3 photos per request, stored in uploads/requests/
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS request_attachments (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_id    INT UNSIGNED NOT NULL,
    file_path     VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime          VARCHAR(50) NOT NULL,
    size_bytes    INT UNSIGNED NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attachments_request (request_id),
    CONSTRAINT fk_attachments_request FOREIGN KEY (request_id) REFERENCES service_requests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- offers: a technician's quotation on a request (one per technician per request)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS offers (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_id         INT UNSIGNED NOT NULL,
    technician_id      INT UNSIGNED NOT NULL,
    price_egp          DECIMAL(10,2) NOT NULL,
    eta_or_duration    VARCHAR(100) NOT NULL,
    includes_materials TINYINT(1) NOT NULL DEFAULT 0,
    note               VARCHAR(300) NULL,
    status             ENUM('pending', 'accepted', 'rejected', 'withdrawn') NOT NULL DEFAULT 'pending',
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_offers_request_technician (request_id, technician_id),
    KEY idx_offers_technician_status (technician_id, status),
    KEY idx_offers_status (status),
    CONSTRAINT chk_offers_price CHECK (price_egp BETWEEN 1 AND 100000),
    CONSTRAINT fk_offers_request FOREIGN KEY (request_id) REFERENCES service_requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_offers_technician FOREIGN KEY (technician_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Circular reference service_requests.accepted_offer_id → offers.id, added once both tables exist.
SET @fk_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
                  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'service_requests'
                    AND CONSTRAINT_NAME = 'fk_requests_accepted_offer');
SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE service_requests ADD CONSTRAINT fk_requests_accepted_offer FOREIGN KEY (accepted_offer_id) REFERENCES offers (id) ON DELETE SET NULL',
    'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- reviews: one review per completed request
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_id    INT UNSIGNED NOT NULL,
    customer_id   INT UNSIGNED NOT NULL,
    technician_id INT UNSIGNED NOT NULL,
    rating        TINYINT UNSIGNED NOT NULL,
    comment       VARCHAR(1000) NULL,
    is_hidden     TINYINT(1) NOT NULL DEFAULT 0,
    hidden_by     INT UNSIGNED NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reviews_request (request_id),
    KEY idx_reviews_technician_hidden (technician_id, is_hidden),
    KEY idx_reviews_customer (customer_id),
    KEY idx_reviews_hidden_by (hidden_by),
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_reviews_request FOREIGN KEY (request_id) REFERENCES service_requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_reviews_technician FOREIGN KEY (technician_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_reviews_hidden_by FOREIGN KEY (hidden_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- notifications: in-app messages per user
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    message    VARCHAR(500) NOT NULL,
    link       VARCHAR(255) NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notifications_user_read (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- menu_items: dynamic dashboard menu. parent_id → menu_items.id (SELF REFERENCE).
-- role_id NULL = shown to every role. Items without a route are group headings.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS menu_items (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    parent_id  INT UNSIGNED NULL,
    role_id    TINYINT UNSIGNED NULL,
    label      VARCHAR(60) NOT NULL,
    route      VARCHAR(150) NULL,
    icon       VARCHAR(30) NULL,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    KEY idx_menu_items_parent (parent_id),
    KEY idx_menu_items_role_active (role_id, is_active, sort_order),
    CONSTRAINT fk_menu_items_parent FOREIGN KEY (parent_id) REFERENCES menu_items (id) ON DELETE CASCADE,
    CONSTRAINT fk_menu_items_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- audit_logs: every admin moderation action
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NULL,
    action      VARCHAR(50) NOT NULL,
    target_type VARCHAR(30) NOT NULL,
    target_id   INT UNSIGNED NULL,
    reason      VARCHAR(500) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_admin (admin_id),
    KEY idx_audit_target (target_type, target_id),
    KEY idx_audit_created (created_at),
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_attempts: failed logins for throttling (5 per 15 min → 5 min lock, D8)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(191) NOT NULL,
    ip_address   VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_login_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT IGNORE INTO schema_migrations (version) VALUES ('000_schema');

-- ===================== migrations/002_reference_data.sql ================
-- =====================================================================
-- Migration 002: reference data the application needs to run
--
--   1. A default administrator, only if no admin account exists yet
--      (admin@homefix.com / Admin@1234, the Phase 1 default — change it after install).
--   2. The dynamic dashboard menu (menu_items, self-referencing parent_id),
--      only if the table is still empty, so admin edits are never overwritten.
--
-- Re-runnable: both parts are guarded.
-- =====================================================================

SET NAMES utf8mb4;

-- 1. Default administrator ------------------------------------------------
INSERT INTO users (role_id, full_name, email, phone, password, status)
SELECT 3, 'HomeFix Admin', 'admin@homefix.com', NULL,
       '$2y$10$kK.RNmlP63pLKjOq34edjONpHqNYM6JO8wZrfyhrGF/GnIm2BdXu.', 'active'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE role_id = 3);

-- 2. Menu tree ------------------------------------------------------------
-- Level 1 rows have parent_id NULL. Level 2 rows find their parent by
-- (role, label). role_id NULL = shared by every role (the Account group).
-- A row without a route is a group heading that opens a dropdown.
SET @menu_empty = (SELECT COUNT(*) = 0 FROM menu_items);

INSERT INTO menu_items (parent_id, role_id, label, route, icon, sort_order)
SELECT NULL, x.role_id, x.label, x.route, x.icon, x.sort_order
FROM (
              SELECT 1 AS role_id, 'Dashboard' AS label, '/customer/dashboard' AS route, 'dashboard' AS icon, 10 AS sort_order
    UNION ALL SELECT 1,    'Requests',    NULL,                    'requests',  20
    UNION ALL SELECT 2,    'Dashboard',   '/technician/dashboard', 'dashboard', 10
    UNION ALL SELECT 2,    'Find Work',   NULL,                    'search',    20
    UNION ALL SELECT 2,    'My Work',     NULL,                    'briefcase', 30
    UNION ALL SELECT 3,    'Overview',    '/admin/dashboard',      'dashboard', 10
    UNION ALL SELECT 3,    'People',      NULL,                    'users',     20
    UNION ALL SELECT 3,    'Marketplace', NULL,                    'requests',  30
    UNION ALL SELECT 3,    'Settings',    NULL,                    'settings',  40
    UNION ALL SELECT NULL, 'Account',     NULL,                    'user',      90
) AS x
WHERE @menu_empty = 1;

INSERT INTO menu_items (parent_id, role_id, label, route, icon, sort_order)
SELECT p.id, x.role_id, x.label, x.route, x.icon, x.sort_order
FROM (
              SELECT 1 AS role_id, 'Requests' AS parent, 'New Request' AS label, '/customer/requests/new' AS route, 'plus' AS icon, 10 AS sort_order
    UNION ALL SELECT 1,    'Requests',    'My Requests',       '/customer/requests',        'list',      20
    UNION ALL SELECT 2,    'Find Work',   'My Specialty',      '/technician/requests',      'tool',      10
    UNION ALL SELECT 2,    'Find Work',   'Other Specialties', '/technician/requests/other','grid',      20
    UNION ALL SELECT 2,    'My Work',     'My Offers',         '/technician/offers',        'tag',       10
    UNION ALL SELECT 2,    'My Work',     'Active Jobs',       '/technician/jobs',          'briefcase', 20
    UNION ALL SELECT 2,    'My Work',     'Reviews',           '/technician/reviews',       'star',      30
    UNION ALL SELECT 3,    'People',      'Technicians',       '/admin/technicians',        'tool',      10
    UNION ALL SELECT 3,    'People',      'Customers',         '/admin/customers',          'users',     20
    UNION ALL SELECT 3,    'People',      'Administrators',    '/admin/admins',             'shield',    30
    UNION ALL SELECT 3,    'Marketplace', 'Requests',          '/admin/requests',           'list',      10
    UNION ALL SELECT 3,    'Marketplace', 'Reviews',           '/admin/reviews',            'star',      20
    UNION ALL SELECT 3,    'Settings',    'Categories',        '/admin/categories',         'grid',      10
    UNION ALL SELECT 3,    'Settings',    'Menu Manager',      '/admin/menu',               'menu',      20
    UNION ALL SELECT 3,    'Settings',    'Audit Log',         '/admin/audit-log',          'log',       30
    UNION ALL SELECT NULL, 'Account',     'Profile',           '/profile',                  'user',      10
) AS x
JOIN menu_items p ON p.parent_id IS NULL AND p.label = x.parent AND p.role_id <=> x.role_id
WHERE @menu_empty = 1;

INSERT IGNORE INTO schema_migrations (version) VALUES ('002_reference_data');

-- ============================== seed.sql ================================
-- =====================================================================
-- HomeFix — demo data (optional)
--
-- Every demo account uses the password  Demo@1234  (admin: Admin@1234).
-- Names and texts are the Phase 1 prototype's mock data, now stored for real.
--
-- Safe to run more than once: accounts use INSERT IGNORE on (role, email);
-- requests, offers, reviews, notifications and audit entries are inserted only
-- on the first run (tracked as 'seed_demo' in schema_migrations).
-- Requires schema.sql and migrations/002_reference_data.sql first.
-- =====================================================================

SET NAMES utf8mb4;

SET @seed_run = (SELECT COUNT(*) = 0 FROM schema_migrations WHERE version = 'seed_demo');
SET @pw = '$2y$10$gPk43ku.ywX57p0leUnbwu6xkICq/VoyPutcXh4TgjQqtfGKg/QVG'; -- Demo@1234
SET @admin = (SELECT id FROM users WHERE role_id = 3 ORDER BY id LIMIT 1);

-- ---------------------------------------------------------------------
-- Customers (role 1): 3 active, 1 suspended
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (role_id, full_name, email, phone, password, status, created_at) VALUES
    (1, 'Sara Ahmed',   'sara.ahmed@example.com',   '01001234567', @pw, 'active',    NOW() - INTERVAL 60 DAY),
    (1, 'Omar Youssef', 'omar.youssef@example.com', '01112345678', @pw, 'active',    NOW() - INTERVAL 45 DAY),
    (1, 'Mona Khalil',  'mona.khalil@example.com',  '01223456789', @pw, 'active',    NOW() - INTERVAL 40 DAY),
    (1, 'Khaled Nabil', 'khaled.nabil@example.com', '01534567890', @pw, 'suspended', NOW() - INTERVAL 30 DAY);

INSERT IGNORE INTO customer_profiles (user_id, address, district)
SELECT u.id, x.address, x.district
FROM (
              SELECT 'sara.ahmed@example.com' AS email, '15 Road 9, Maadi' AS address, 'Maadi, Cairo' AS district
    UNION ALL SELECT 'omar.youssef@example.com', '22 Makram Ebeid St, Nasr City', 'Nasr City, Cairo'
    UNION ALL SELECT 'mona.khalil@example.com',  '7 Baghdad St, Heliopolis',      'Heliopolis, Cairo'
    UNION ALL SELECT 'khaled.nabil@example.com', '8 Tahrir St, Dokki',            'Dokki, Giza'
) AS x
JOIN users u ON u.role_id = 1 AND u.email = x.email;

-- ---------------------------------------------------------------------
-- Technicians (role 2): 6 verified, 1 awaiting verification, 1 suspended
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (role_id, full_name, email, phone, password, status, created_at) VALUES
    (2, 'Ahmed Hassan',    'ahmed.hassan@example.com',    '01011223344', @pw, 'active',    NOW() - INTERVAL 90 DAY),
    (2, 'Youssef Nabil',   'youssef.nabil@example.com',   '01211223344', @pw, 'active',    NOW() - INTERVAL 85 DAY),
    (2, 'Mahmoud ElSayed', 'mahmoud.elsayed@example.com', '01098765432', @pw, 'active',    NOW() - INTERVAL 80 DAY),
    (2, 'Tarek Mansour',   'tarek.mansour@example.com',   '01155667788', @pw, 'active',    NOW() - INTERVAL 70 DAY),
    (2, 'Hossam Ibrahim',  'hossam.ibrahim@example.com',  '01277889900', @pw, 'active',    NOW() - INTERVAL 65 DAY),
    (2, 'Ali Hassan',      'ali.hassan@example.com',      '01234567890', @pw, 'active',    NOW() - INTERVAL 50 DAY),
    (2, 'Karim Adel',      'karim.adel@example.com',      '01566778899', @pw, 'active',    NOW() - INTERVAL 2 DAY),
    (2, 'Sameh Fouad',     'sameh.fouad@example.com',     '01522334455', @pw, 'suspended', NOW() - INTERVAL 55 DAY);

INSERT IGNORE INTO technician_profiles (user_id, category_id, service_area, experience_years, bio, is_verified, verified_by, verified_at)
SELECT u.id, c.id, x.area, x.years, x.bio, x.verified, IF(x.verified = 1, @admin, NULL), IF(x.verified = 1, u.created_at + INTERVAL 1 DAY, NULL)
FROM (
              SELECT 'ahmed.hassan@example.com' AS email, 'Plumbing' AS category, 'Nasr City, Heliopolis' AS area, 8 AS years, 1 AS verified,
                     'Licensed plumber specialising in leak detection, pipe replacement and water heaters.' AS bio
    UNION ALL SELECT 'youssef.nabil@example.com',   'Plumbing',         'Zamalek, Dokki',        11, 1, 'Full-service plumbing with warranty on all parts and labour.'
    UNION ALL SELECT 'mahmoud.elsayed@example.com', 'Electrical',       'Heliopolis, Nasr City', 10, 1, 'Certified electrician: wiring, breaker panels, lighting and safety inspections.'
    UNION ALL SELECT 'tarek.mansour@example.com',   'HVAC',             'Zamalek, Maadi',         6, 1, 'Split and central AC servicing, refrigerant recharge and compressor repair.'
    UNION ALL SELECT 'hossam.ibrahim@example.com',  'Carpentry',        'Dokki, Giza',           12, 1, 'Cabinet and furniture repair, door and lock fitting, custom woodwork.'
    UNION ALL SELECT 'ali.hassan@example.com',      'Painting',         'Maadi, New Cairo',       9, 1, 'Interior and exterior painting, plastering and decorative finishes.'
    UNION ALL SELECT 'karim.adel@example.com',      'Appliance Repair', 'Nasr City',              3, 0, 'Washing machines, refrigerators and ovens.'
    UNION ALL SELECT 'sameh.fouad@example.com',     'Painting',         'Giza',                   7, 1, 'Wall painting and wallpaper installation.'
) AS x
JOIN users u ON u.role_id = 2 AND u.email = x.email
JOIN categories c ON c.name = x.category;

-- ---------------------------------------------------------------------
-- Service requests: every status of the lifecycle (first run only)
-- age_h = hours since created; done_h = hours since completed
-- ---------------------------------------------------------------------
SET @first_request = (SELECT COALESCE(MAX(id), 0) + 1 FROM service_requests);

INSERT INTO service_requests (customer_id, category_id, assigned_technician_id, title, description, urgency, preferred_time,
                              budget_egp, district, location_details, status, final_price, cancel_reason, cancelled_by,
                              created_at, completed_at)
SELECT cu.id, c.id, tu.id, x.title, x.description, x.urgency, x.preferred_time,
       x.budget, x.district, x.location, x.status, x.final_price, x.cancel_reason, IF(x.admin_cancel = 1, @admin, NULL),
       NOW() - INTERVAL x.age_h HOUR, IF(x.status = 'completed', NOW() - INTERVAL x.done_h HOUR, NULL)
FROM (
    SELECT 'omar.youssef@example.com' AS customer, 'Plumbing' AS category, '' AS technician,
           'Leaking kitchen sink pipe under cabinet' AS title,
           'Water is dripping from the pipe under my kitchen sink. The leak started yesterday and is getting worse. Need someone to fix it urgently.' AS description,
           'Today' AS urgency, 'Morning' AS preferred_time, 500.00 AS budget, 'Nasr City, Cairo' AS district, 'Building 22, Floor 5' AS location,
           'pending' AS status, NULL AS final_price, NULL AS cancel_reason, 0 AS admin_cancel, 48 AS age_h, 0 AS done_h
    UNION ALL SELECT 'mona.khalil@example.com', 'HVAC', '', 'AC unit not cooling properly',
           'The main AC unit in the living room is running but barely producing any cold air. It was serviced 6 months ago. Might need a refrigerant recharge.',
           'Within 3 days', 'Evening after 6pm', 800.00, 'Zamalek, Cairo', NULL, 'pending', NULL, NULL, 0, 24, 0
    UNION ALL SELECT 'mona.khalil@example.com', 'Plumbing', '', 'Bathroom faucet replacement needed',
           'The hot water faucet in the main bathroom is completely seized and needs replacement. Standard single-handle type.',
           'Within 3 days', 'Afternoon 2-5pm', 350.00, 'Heliopolis, Cairo', NULL, 'pending', NULL, NULL, 0, 30, 0
    UNION ALL SELECT 'omar.youssef@example.com', 'Plumbing', '', 'Water heater not producing hot water',
           'Electric water heater turns on but water stays lukewarm at best. Unit is about 3 years old. May need element replacement.',
           'Flexible', 'Any time', 600.00, 'Zamalek, Cairo', NULL, 'pending', NULL, NULL, 0, 72, 0
    UNION ALL SELECT 'omar.youssef@example.com', 'Electrical', '', 'Install new ceiling fan in bedroom',
           'I bought a new ceiling fan and need it installed in the master bedroom, replacing the existing light fixture.',
           'Flexible', NULL, 400.00, 'Nasr City, Cairo', NULL, 'pending', NULL, NULL, 0, 24, 0
    UNION ALL SELECT 'sara.ahmed@example.com', 'Painting', '', 'Repaint exterior gate and fence',
           'The metal gate and about 15 metres of fence are rusting. Need rust treatment and two coats of paint.',
           'Within 3 days', NULL, 1200.00, 'Maadi, Cairo', NULL, 'pending', NULL, NULL, 0, 6, 0
    UNION ALL SELECT 'mona.khalil@example.com', 'HVAC', '', 'AC compressor making loud noise',
           'The outdoor AC unit makes a loud rattling noise when the compressor starts. Cooling still works but the noise is getting worse.',
           'Today', NULL, 700.00, 'Heliopolis, Cairo', NULL, 'pending', NULL, NULL, 0, 2, 0
    UNION ALL SELECT 'mona.khalil@example.com', 'Electrical', 'mahmoud.elsayed@example.com', 'Electrical outlet sparking in bedroom',
           'One of the wall outlets in my bedroom sparks when I plug in devices. This seems like a safety hazard and I need it inspected and fixed.',
           'Emergency', NULL, 300.00, 'Heliopolis, Cairo', '7 Baghdad St, Apt 4', 'accepted', 350.00, NULL, 0, 72, 0
    UNION ALL SELECT 'sara.ahmed@example.com', 'Plumbing', 'ahmed.hassan@example.com', 'Clogged drain in guest bathroom',
           'The drain in our guest bathroom is completely clogged. Water backs up when using the shower. Tried chemical drain cleaner without success.',
           'Today', NULL, 350.00, 'Maadi, Cairo', 'Building 15, Floor 3, Apt 301', 'accepted', 300.00, NULL, 0, 20, 0
    UNION ALL SELECT 'sara.ahmed@example.com', 'Painting', 'ali.hassan@example.com', 'Repaint living room walls',
           'Need to repaint the living room walls. The current paint is peeling off in several areas. Two walls approximately 4m x 3m each.',
           'Flexible', NULL, 1500.00, 'Maadi, Cairo', '15 Road 9, ground floor', 'in_progress', 1200.00, NULL, 0, 120, 0
    UNION ALL SELECT 'omar.youssef@example.com', 'Plumbing', 'ahmed.hassan@example.com', 'Kitchen sink drain slow',
           'Kitchen sink is draining very slowly. Suspect grease buildup in the pipes. Need professional snaking and cleaning.',
           'Flexible', NULL, 300.00, 'Dokki, Giza', 'Villa entrance, ground floor kitchen', 'in_progress', 250.00, NULL, 0, 96, 0
    UNION ALL SELECT 'sara.ahmed@example.com', 'Carpentry', 'hossam.ibrahim@example.com', 'Fix broken kitchen cabinet door hinge',
           'The top hinge on my kitchen cabinet door snapped. The door is hanging loose. Need a carpenter to replace the hinge and realign the door.',
           'Flexible', NULL, 200.00, 'Maadi, Cairo', NULL, 'completed', 250.00, NULL, 0, 240, 200
    UNION ALL SELECT 'mona.khalil@example.com', 'Plumbing', 'ahmed.hassan@example.com', 'Fix broken pipe joint in ceiling',
           'Water is dripping through the bathroom ceiling from a pipe joint in the flat above. Needs urgent repair before the plaster is damaged.',
           'Emergency', NULL, 500.00, 'Heliopolis, Cairo', NULL, 'completed', 450.00, NULL, 0, 150, 120
    UNION ALL SELECT 'omar.youssef@example.com', 'Plumbing', 'youssef.nabil@example.com', 'Toilet flush mechanism repair',
           'The toilet keeps running after flushing and the handle is loose. Probably the flapper or fill valve needs replacing.',
           'Within 3 days', NULL, 250.00, 'Zamalek, Cairo', NULL, 'completed', 200.00, NULL, 0, 320, 290
    UNION ALL SELECT 'sara.ahmed@example.com', 'Electrical', 'mahmoud.elsayed@example.com', 'Replace faulty light switches',
           'Three light switches in the hallway and kitchen are loose and one has stopped working. Need them replaced with new ones.',
           'Within 3 days', NULL, 300.00, 'Maadi, Cairo', NULL, 'completed', 300.00, NULL, 0, 400, 380
    UNION ALL SELECT 'mona.khalil@example.com', 'HVAC', 'tarek.mansour@example.com', 'AC heating mode not working',
           'The AC cools normally but does nothing in heating mode. Winter is coming and we rely on it for heating.',
           'Flexible', NULL, 450.00, 'Heliopolis, Cairo', NULL, 'completed', 400.00, NULL, 0, 500, 470
    UNION ALL SELECT 'khaled.nabil@example.com', 'Electrical', 'mahmoud.elsayed@example.com', 'Kitchen light flickering',
           'The kitchen ceiling light flickers constantly even after changing the bulb. Might be the fixture or the wiring.',
           'Flexible', NULL, 200.00, 'Dokki, Giza', NULL, 'completed', 150.00, NULL, 0, 600, 570
    UNION ALL SELECT 'khaled.nabil@example.com', 'General Maintenance', '', 'Spam test submission violation',
           'Test test test test. This request was posted only to test the system and does not describe a real job.',
           'Flexible', NULL, NULL, 'Dokki, Giza', NULL, 'cancelled', NULL, 'Spam / test content removed by a moderator.', 1, 700, 0
    UNION ALL SELECT 'omar.youssef@example.com', 'Locksmith', '', 'Fix jammed front door lock',
           'The key turns only halfway in the front door lock and the door is hard to open. Need the lock repaired or replaced.',
           'Flexible', NULL, 300.00, 'Maadi, Cairo', NULL, 'expired', NULL, NULL, 0, 900, 0
) AS x
JOIN users cu ON cu.role_id = 1 AND cu.email = x.customer
JOIN categories c ON c.name = x.category
LEFT JOIN users tu ON tu.role_id = 2 AND tu.email = x.technician
WHERE @seed_run = 1;

-- ---------------------------------------------------------------------
-- Offers: pending, accepted, rejected and withdrawn
-- ---------------------------------------------------------------------
INSERT INTO offers (request_id, technician_id, price_egp, eta_or_duration, includes_materials, note, status, created_at)
SELECT r.id, tu.id, x.price, x.eta, x.materials, x.note, x.status, r.created_at + INTERVAL x.after_h HOUR
FROM (
    SELECT 'Leaking kitchen sink pipe under cabinet' AS title, 'ahmed.hassan@example.com' AS technician, 400.00 AS price,
           'Today within 2 hours' AS eta, 1 AS materials, 'I can inspect and fix the leak. Replacement parts included if needed.' AS note,
           'pending' AS status, 2 AS after_h
    UNION ALL SELECT 'Leaking kitchen sink pipe under cabinet', 'youssef.nabil@example.com', 450.00, 'Within 3 hours', 1, 'Full service with warranty. All materials included.', 'pending', 5
    UNION ALL SELECT 'AC unit not cooling properly', 'tarek.mansour@example.com', 750.00, 'Tomorrow morning', 1, 'Includes refrigerant recharge and a full service check.', 'pending', 3
    UNION ALL SELECT 'Water heater not producing hot water', 'youssef.nabil@example.com', 550.00, '1-2 hours on site', 0, 'Labor only. Parts purchased separately based on assessment.', 'withdrawn', 4
    UNION ALL SELECT 'Electrical outlet sparking in bedroom', 'mahmoud.elsayed@example.com', 350.00, 'Within 1 hour', 1, 'Will replace the outlet and check the circuit.', 'accepted', 1
    UNION ALL SELECT 'Clogged drain in guest bathroom', 'ahmed.hassan@example.com', 300.00, 'Today afternoon', 1, NULL, 'accepted', 1
    UNION ALL SELECT 'Clogged drain in guest bathroom', 'youssef.nabil@example.com', 380.00, 'Tomorrow morning', 1, NULL, 'rejected', 2
    UNION ALL SELECT 'Repaint living room walls', 'ali.hassan@example.com', 1200.00, '2 days', 1, 'Price includes paint, primer and plaster repair.', 'accepted', 6
    UNION ALL SELECT 'Kitchen sink drain slow', 'ahmed.hassan@example.com', 250.00, 'Same day', 0, NULL, 'accepted', 3
    UNION ALL SELECT 'Fix broken kitchen cabinet door hinge', 'hossam.ibrahim@example.com', 250.00, '1 hour', 1, 'Includes a new soft-close hinge.', 'accepted', 4
    UNION ALL SELECT 'Fix broken pipe joint in ceiling', 'ahmed.hassan@example.com', 450.00, 'Within 2 hours', 1, NULL, 'accepted', 1
    UNION ALL SELECT 'Toilet flush mechanism repair', 'youssef.nabil@example.com', 200.00, '1 hour', 1, NULL, 'accepted', 5
    UNION ALL SELECT 'Replace faulty light switches', 'mahmoud.elsayed@example.com', 300.00, '2 hours', 1, NULL, 'accepted', 3
    UNION ALL SELECT 'AC heating mode not working', 'tarek.mansour@example.com', 400.00, 'Tomorrow', 0, NULL, 'accepted', 6
    UNION ALL SELECT 'Kitchen light flickering', 'mahmoud.elsayed@example.com', 150.00, '1 hour', 0, NULL, 'accepted', 2
) AS x
JOIN service_requests r ON r.title = x.title AND r.id >= @first_request
JOIN users tu ON tu.role_id = 2 AND tu.email = x.technician
WHERE @seed_run = 1;

UPDATE service_requests r
JOIN offers o ON o.request_id = r.id AND o.status = 'accepted'
SET r.accepted_offer_id = o.id
WHERE r.id >= @first_request AND @seed_run = 1;

-- ---------------------------------------------------------------------
-- Reviews: one per completed request, one hidden by the admin
-- ---------------------------------------------------------------------
INSERT INTO reviews (request_id, customer_id, technician_id, rating, comment, is_hidden, hidden_by, created_at)
SELECT r.id, r.customer_id, r.assigned_technician_id, x.rating, x.comment, x.hidden, IF(x.hidden = 1, @admin, NULL), r.completed_at + INTERVAL 3 HOUR
FROM (
    SELECT 'Fix broken kitchen cabinet door hinge' AS title, 5 AS rating,
           'Hossam arrived right on time, had all necessary tools, and fixed the hinge in less than 30 minutes. Highly recommended!' AS comment, 0 AS hidden
    UNION ALL SELECT 'Fix broken pipe joint in ceiling', 5, 'Fixed the leak quickly and left the bathroom spotless.', 0
    UNION ALL SELECT 'Toilet flush mechanism repair', 4, 'Good service. Slightly late arriving due to traffic, but communicated in advance.', 0
    UNION ALL SELECT 'Replace faulty light switches', 5, 'Very professional electrician. Explained the issue clearly and fixed the wiring safely. Great job!', 0
    UNION ALL SELECT 'AC heating mode not working', 4, 'Good service and fixed the heating element quickly.', 0
    UNION ALL SELECT 'Kitchen light flickering', 1, 'Inappropriate offensive text flagged by automated language filter.', 1
) AS x
JOIN service_requests r ON r.title = x.title AND r.id >= @first_request
WHERE @seed_run = 1;

-- ---------------------------------------------------------------------
-- Notifications
-- ---------------------------------------------------------------------
INSERT INTO notifications (user_id, message, link, is_read, created_at)
SELECT u.id, x.message, x.link, x.is_read, NOW() - INTERVAL x.age_h HOUR
FROM (
    SELECT 1 AS role_id, 'omar.youssef@example.com' AS email,
           'Technician Ahmed Hassan submitted an offer of 400 EGP on your request "Leaking kitchen sink pipe under cabinet".' AS message,
           '/customer/requests' AS link, 0 AS is_read, 46 AS age_h
    UNION ALL SELECT 1, 'omar.youssef@example.com', 'Technician Youssef Nabil submitted an offer of 450 EGP on your request "Leaking kitchen sink pipe under cabinet".', '/customer/requests', 0, 43
    UNION ALL SELECT 1, 'sara.ahmed@example.com',   'Technician Ali Hassan has started work on your job "Repaint living room walls".', '/customer/requests', 0, 3
    UNION ALL SELECT 1, 'sara.ahmed@example.com',   'Your repair job "Fix broken kitchen cabinet door hinge" has been marked completed by Hossam Ibrahim.', '/customer/requests', 1, 200
    UNION ALL SELECT 1, 'mona.khalil@example.com',  'Technician Tarek Mansour submitted an offer of 750 EGP on your request "AC unit not cooling properly".', '/customer/requests', 0, 21
    UNION ALL SELECT 2, 'ahmed.hassan@example.com', 'Your offer of 300 EGP on "Clogged drain in guest bathroom" was accepted.', '/technician/jobs', 0, 18
    UNION ALL SELECT 2, 'youssef.nabil@example.com','Your offer on "Clogged drain in guest bathroom" was not selected.', '/technician/offers', 1, 18
    UNION ALL SELECT 2, 'mahmoud.elsayed@example.com', 'Mona Khalil accepted your offer on "Electrical outlet sparking in bedroom".', '/technician/jobs', 0, 70
    UNION ALL SELECT 2, 'karim.adel@example.com',   'Welcome to HomeFix! Your account is waiting for admin verification.', '/technician/dashboard', 0, 48
    UNION ALL SELECT 3, 'admin@homefix.com',        'New technician Karim Adel (Appliance Repair) is waiting for verification.', '/admin/technicians', 0, 48
) AS x
JOIN users u ON u.role_id = x.role_id AND u.email = x.email
WHERE @seed_run = 1;

-- ---------------------------------------------------------------------
-- Audit log of admin moderation actions
-- ---------------------------------------------------------------------
INSERT INTO audit_logs (admin_id, action, target_type, target_id, reason, created_at)
SELECT @admin, 'technician.verify', 'user', tp.user_id, NULL, tp.verified_at
FROM technician_profiles tp
JOIN users u ON u.id = tp.user_id AND u.email LIKE '%@example.com'
WHERE tp.is_verified = 1 AND @seed_run = 1;

INSERT INTO audit_logs (admin_id, action, target_type, target_id, reason, created_at)
SELECT @admin, 'user.suspend', 'user', u.id, x.reason, NOW() - INTERVAL x.age_h HOUR
FROM (
              SELECT 2 AS role_id, 'sameh.fouad@example.com' AS email, 'Repeated no-shows reported by customers.' AS reason, 300 AS age_h
    UNION ALL SELECT 1, 'khaled.nabil@example.com', 'Posted spam requests and abusive review text.', 650
) AS x
JOIN users u ON u.role_id = x.role_id AND u.email = x.email
WHERE @seed_run = 1;

INSERT INTO audit_logs (admin_id, action, target_type, target_id, reason, created_at)
SELECT @admin, 'request.cancel', 'service_request', r.id, r.cancel_reason, r.created_at + INTERVAL 2 HOUR
FROM service_requests r
WHERE r.id >= @first_request AND r.status = 'cancelled' AND @seed_run = 1;

INSERT INTO audit_logs (admin_id, action, target_type, target_id, reason, created_at)
SELECT @admin, 'review.hide', 'review', rv.id, 'Offensive language.', rv.created_at + INTERVAL 1 HOUR
FROM reviews rv
JOIN service_requests r ON r.id = rv.request_id AND r.id >= @first_request
WHERE rv.is_hidden = 1 AND @seed_run = 1;

-- ---------------------------------------------------------------------
-- Technician aggregates, recomputed from the data (hidden reviews still count, D5)
-- ---------------------------------------------------------------------
UPDATE technician_profiles tp
SET tp.rating_avg     = (SELECT ROUND(AVG(rv.rating), 2) FROM reviews rv WHERE rv.technician_id = tp.user_id),
    tp.rating_count   = (SELECT COUNT(*) FROM reviews rv WHERE rv.technician_id = tp.user_id),
    tp.completed_jobs = (SELECT COUNT(*) FROM service_requests r WHERE r.assigned_technician_id = tp.user_id AND r.status = 'completed');

INSERT IGNORE INTO schema_migrations (version) VALUES ('seed_demo');
