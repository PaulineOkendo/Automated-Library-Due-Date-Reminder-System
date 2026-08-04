-- ==========================================================
-- Migration: Pre-assigned ID pool + users
--
-- Creates the `id_pool` table (pre-generated IDs for Students
-- and Lecturers) and seeds it with 100 IDs (STU2024001-050,
-- LEC2024001-050). Also alters the `member` table to support
-- password_hash() (VARCHAR(255)) and optional email.
--
-- Run:  mysql -u root library_db < db/migration_id_pool.sql
-- ==========================================================

USE library_db;

-- ----------------------------------------------------------
-- 1. Create the id_pool table
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `id_pool`;

CREATE TABLE `id_pool` (
    `id` VARCHAR(20) PRIMARY KEY,        -- e.g. STU2024001
    `role` ENUM('student','lecturer') NOT NULL,
    `status` ENUM('unused','used') DEFAULT 'unused',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- ----------------------------------------------------------
-- 2. Seed the id_pool (50 students + 50 lecturers)
--    Uses two recursive CTEs to generate STU2024001..050
--    and LEC2024001..050.
-- ----------------------------------------------------------
INSERT INTO `id_pool` (`id`, `role`, `status`)
WITH RECURSIVE
    students AS (
        SELECT 1 AS n
        UNION ALL
        SELECT n + 1 FROM students WHERE n < 50
    ),
    lecturers AS (
        SELECT 1 AS n
        UNION ALL
        SELECT n + 1 FROM lecturers WHERE n < 50
    )
SELECT
    CONCAT('STU2024', LPAD(n, 3, '0')) AS id,
    'student' AS role,
    'unused'  AS status
FROM students
UNION ALL
SELECT
    CONCAT('LEC2024', LPAD(n, 3, '0')) AS id,
    'lecturer' AS role,
    'unused'   AS status
FROM lecturers;

-- ----------------------------------------------------------
-- 3. Alter the member table to support password_hash()
--    - password: char(40) -> varchar(255) to hold bcrypt hash
--    - email: make nullable (optional in signup)
-- ----------------------------------------------------------
ALTER TABLE `member`
    MODIFY `password` VARCHAR(255) NOT NULL,
    MODIFY `email` VARCHAR(80) NULL;

-- ----------------------------------------------------------
-- 4. Drop balance-related triggers.
--    The old `issue_book` and `return_book` triggers reference
--    the member `balance` column, which no longer exists.
--    Book issuance is now handled directly by the librarian
--    (pending_book_requests.php) and returns by the member
--    (my_books.php). The triggers are no longer needed.
-- ----------------------------------------------------------
DROP TRIGGER IF EXISTS `issue_book`;
DROP TRIGGER IF EXISTS `return_book`;

-- ----------------------------------------------------------
-- 5. Alter pending_registrations to support password_hash()
--    and store the role for the new member.
-- ----------------------------------------------------------
ALTER TABLE `pending_registrations`
    MODIFY `password` VARCHAR(255) NOT NULL;

-- Add `role` column to pending_registrations if not present
SET @col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'library_db'
      AND TABLE_NAME = 'pending_registrations'
      AND COLUMN_NAME = 'role'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `pending_registrations` ADD COLUMN `role` VARCHAR(20) NOT NULL DEFAULT ''Student'' AFTER `username`',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
