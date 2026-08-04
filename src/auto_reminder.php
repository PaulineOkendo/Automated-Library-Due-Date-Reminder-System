<?php
/**
 * Automated Multichannel Reminder Script
 * ---------------------------------------
 * Entry point for the daily due-date reminder job. Sends reminders
 * across Email, SMS, and In-App notifications to borrowers at the
 * configured day offsets (default: 5, 2, 0 before due date, plus
 * overdue offsets).
 *
 * Safe to run from CLI / Task Scheduler / cron:
 *   Windows (XAMPP):  C:\xampp\php\php.exe C:\xampp\htdocs\SmartLibrary\src\auto_reminder.php
 *   Linux cron:       0 0 * * * /usr/bin/php /path/to/src/auto_reminder.php
 *
 * Output is plain text when invoked from the command line.
 */

// Run the full Reminder Engine (Email + SMS + In-App with dedup + logging).
require __DIR__ . "/reminder_engine/reminder_engine.php";

