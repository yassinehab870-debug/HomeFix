-- =====================================================================
-- Migration 001: copy Phase 1 accounts into the Phase 2 schema
--
-- Requires: database/schema.sql has run (new tables exist).
-- Reads:    admins, customers, technicians (Phase 1). They are NOT changed or dropped.
-- Writes:   users, customer_profiles, technician_profiles.
-- Re-runnable: every insert skips rows whose (role, email) already exists in users.
-- Bcrypt hashes are copied unchanged, so Phase 1 passwords keep working.
-- Emails are lowercased (D11). Phase 1 technician ratings were a placeholder
-- default of 5.00 with no reviews behind them, so rating_avg starts NULL (D5).
-- =====================================================================

SET NAMES utf8mb4;

-- 1. Admins → users (role 3)
INSERT INTO users (role_id, full_name, email, phone, password, status, created_at)
SELECT 3, a.full_name, LOWER(TRIM(a.email)), NULL, a.password, 'active', a.created_at
FROM admins a
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.role_id = 3 AND u.email = LOWER(TRIM(a.email)));

-- 2. Customers → users (role 1) + customer_profiles
INSERT INTO users (role_id, full_name, email, phone, password, status, created_at)
SELECT 1, c.full_name, LOWER(TRIM(c.email)), c.phone, c.password, c.status, c.created_at
FROM customers c
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.role_id = 1 AND u.email = LOWER(TRIM(c.email)));

INSERT INTO customer_profiles (user_id, address, district)
SELECT u.id, c.address, NULL
FROM customers c
JOIN users u ON u.role_id = 1 AND u.email = LOWER(TRIM(c.email))
WHERE NOT EXISTS (SELECT 1 FROM customer_profiles p WHERE p.user_id = u.id);

-- 3. Technicians → users (role 2) + technician_profiles
INSERT INTO users (role_id, full_name, email, phone, password, status, created_at)
SELECT 2, t.full_name, LOWER(TRIM(t.email)), t.phone, t.password, t.status, t.created_at
FROM technicians t
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.role_id = 2 AND u.email = LOWER(TRIM(t.email)));

-- Specialty text → canonical category (D3). Long landing-page titles are mapped too;
-- anything unknown falls back to General Maintenance.
INSERT INTO technician_profiles (user_id, category_id, service_area, experience_years, bio, is_verified, rating_avg, rating_count, completed_jobs)
SELECT u.id,
       COALESCE(
           (SELECT c.id FROM categories c WHERE c.name = CASE TRIM(t.specialty)
                WHEN 'Electrical Repairs'       THEN 'Electrical'
                WHEN 'Air Conditioning & HVAC'  THEN 'HVAC'
                WHEN 'AC & HVAC'                THEN 'HVAC'
                WHEN 'Appliances'               THEN 'Appliance Repair'
                WHEN 'Locks'                    THEN 'Locksmith'
                WHEN 'HVAC & AC Repair'         THEN 'HVAC'
                WHEN 'Carpentry & Furniture'    THEN 'Carpentry'
                WHEN 'Painting & Finishing'     THEN 'Painting'
                WHEN 'Locksmith & Security'     THEN 'Locksmith'
                ELSE TRIM(t.specialty) END),
           (SELECT c.id FROM categories c WHERE c.name = 'General Maintenance')
       ),
       t.service_area,
       LEAST(GREATEST(COALESCE(t.experience_years, 0), 0), 60),
       t.bio,
       t.is_verified,
       NULL, 0, 0
FROM technicians t
JOIN users u ON u.role_id = 2 AND u.email = LOWER(TRIM(t.email))
WHERE NOT EXISTS (SELECT 1 FROM technician_profiles p WHERE p.user_id = u.id);

INSERT IGNORE INTO schema_migrations (version) VALUES ('001_phase1_to_phase2');
