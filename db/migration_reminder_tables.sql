-- ==========================================================
-- Migration: Multichannel reminder framework tables + settings
--
-- Creates:
--   1. `reminder_log`      — audit log for every channel (email/SMS/in-app)
--   2. `reminder_settings` — per-channel toggles + reminder day offsets
--
-- Run:
--   mysql -u root library_db < db/migration_reminder_tables.sql
-- ==========================================================

USE library_db;

-- ----------------------------------------------------------
-- 1. reminder_log
--     Stores every channel send attempt for dedup + auditing.
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `reminder_log`;

CREATE TABLE `reminder_log` (
    `reminder_id`   INT(11)      NOT NULL AUTO_INCREMENT,
    `issue_id`      INT(11)      NOT NULL,
    `member`        VARCHAR(20)  NOT NULL,
    `reminder_type` VARCHAR(40)  NOT NULL,   -- e.g. "5 Days Before Due", "2 Days Before Due", "Due Today"
    `channel`       VARCHAR(10)  NOT NULL,   -- Email / SMS / In-App
    `status`        VARCHAR(10)  NOT NULL,   -- Success / Failed
    `message`       TEXT         NULL,
    `sent_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`reminder_id`),
    KEY `idx_issue_type_date` (`issue_id`, `reminder_type`, `sent_at`),
    KEY `idx_member` (`member`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- ----------------------------------------------------------
-- 2. reminder_settings
--     Default row: channels enabled, reminder days: 5, 2, 0
--     (negative values in reminder_days would mean overdue days;
--      the default focuses on the 5-day / 2-day / 0-day schedule.)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `reminder_settings`;

CREATE TABLE `reminder_settings` (
    `id`               INT(11)     NOT NULL AUTO_INCREMENT,
    `reminder_days`    VARCHAR(50) NOT NULL DEFAULT '5,2,0',
    `email_enabled`    TINYINT(1)  NOT NULL DEFAULT 1,
    `sms_enabled`      TINYINT(1)  NOT NULL DEFAULT 1,
    `inapp_enabled`    TINYINT(1)  NOT NULL DEFAULT 1,
    `updated_at`       TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- Seed the default settings row (make sure exactly one exists)
INSERT INTO `reminder_settings` (`id`, `reminder_days`, `email_enabled`, `sms_enabled`, `inapp_enabled`)
VALUES (1, '5,2,0', 1, 1, 1)
ON DUPLICATE KEY UPDATE `reminder_days` = VALUES(`reminder_days`);

-- ----------------------------------------------------------
-- 3. Ensure book_issue_log has issue_date & return_date columns
--    (needed by the reminder engine's JOIN and the return flow)
-- ----------------------------------------------------------
SET @col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'library_db'
      AND TABLE_NAME = 'book_issue_log'
      AND COLUMN_NAME = 'issue_date'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `book_issue_log` ADD COLUMN `issue_date` DATE NULL DEFAULT NULL AFTER `book_isbn`',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'library_db'
      AND TABLE_NAME = 'book_issue_log'
      AND COLUMN_NAME = 'return_date'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `book_issue_log` ADD COLUMN `return_date` DATE NULL DEFAULT NULL AFTER `issue_date`',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------
-- 4. Ensure member table has phone column (used for SMS)
-- ----------------------------------------------------------
SET @col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'library_db'
      AND TABLE_NAME = 'member'
      AND COLUMN_NAME = 'phone'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `member` ADD COLUMN `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `email`',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

