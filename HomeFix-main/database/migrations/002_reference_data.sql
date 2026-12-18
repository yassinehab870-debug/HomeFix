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
