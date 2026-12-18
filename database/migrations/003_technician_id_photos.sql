-- =====================================================================
-- Migration 003: store National ID photo paths on technician_profiles
--
-- Re-runnable: uses ADD COLUMN IF NOT EXISTS and INSERT IGNORE.
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE technician_profiles
    ADD COLUMN IF NOT EXISTS id_front_path VARCHAR(255) NULL AFTER bio;
ALTER TABLE technician_profiles
    ADD COLUMN IF NOT EXISTS id_back_path VARCHAR(255) NULL AFTER id_front_path;

INSERT IGNORE INTO schema_migrations (version) VALUES ('003_technician_id_photos');

