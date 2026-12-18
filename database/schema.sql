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
    id_front_path    VARCHAR(255) NULL,
    id_back_path     VARCHAR(255) NULL,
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
