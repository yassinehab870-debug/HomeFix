-- ==============================================
-- DEPRECATED — kept only as the Phase 1 record.
-- Phase 2 schema (single source of truth): database/schema.sql
-- Install or upgrade:  php database/install.php --seed
-- ==============================================
-- HomeFix Database Setup (Phase 1 Prototype)
-- Essential User Accounts & Reference Categories
-- Run this script in phpMyAdmin (SQL tab)
-- ==============================================
-- DEFAULT ADMIN CREDENTIALS:
--   Email   : admin@homefix.com
--   Password: Admin@1234
-- ==============================================

-- Step 1: Create the database
CREATE DATABASE IF NOT EXISTS homefix_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE homefix_db;

-- ------------------------------------------------------------------
-- Step 2: Admins (Platform Administration)
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default admin account (Password: Admin@1234)
INSERT INTO admins (full_name, email, password)
SELECT 'HomeFix Admin', 'admin@homefix.com',
       '$2y$10$kK.RNmlP63pLKjOq34edjONpHqNYM6JO8wZrfyhrGF/GnIm2BdXu.'
WHERE NOT EXISTS (SELECT 1 FROM admins WHERE email = 'admin@homefix.com');

-- ------------------------------------------------------------------
-- Step 3: Customers (Homeowners & Clients)
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    status ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_customers_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------
-- Step 4: Technicians (Tradespeople & Handymen)
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS technicians (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    specialty VARCHAR(100) NOT NULL,
    service_area VARCHAR(150) DEFAULT NULL,
    experience_years INT DEFAULT 0,
    bio TEXT DEFAULT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    rating_avg DECIMAL(3,2) NOT NULL DEFAULT 5.00,
    status ENUM('active','suspended') NOT NULL DEFAULT 'active',
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_technicians_specialty (specialty),
    INDEX idx_technicians_verified (is_verified),
    INDEX idx_technicians_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------
-- Step 5: Service Categories (Reference Data)
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default trade categories
INSERT IGNORE INTO categories (name) VALUES
('Plumbing'),
('Electrical'),
('HVAC'),
('Carpentry'),
('Painting'),
('General Maintenance');
