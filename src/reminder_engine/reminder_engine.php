<?php

/**
 * Multichannel Reminder Engine
 * ----------------------------
 * Sends due-date reminders across Email, SMS, and In-App channels
 * at the configured day offsets (default: 5, 2, 0 before due date).
 *
 * Safe to run via CLI/cron (plain-text output). When accessed in a
 * browser, output is rendered as simple HTML diagnostics.
 */

// Detect CLI so we can print plain text instead of HTML.
$isCli = (php_sapi_name() === 'cli');

function engineOut($msg, $isCli) {
    if ($isCli) {
        echo strip_tags($msg) . PHP_EOL;
    } else {
        echo $msg . "<br>";
    }
}

// Database connection
require __DIR__ . "/../db_connect.php";

// Reminder Engine Classes
require_once __DIR__ . "/reminder_service.php";
require_once __DIR__ . "/reminder_rules.php";
require_once __DIR__ . "/notification_gateway.php";
require_once __DIR__ . "/reminder_logger.php";
require_once __DIR__ . "/reminder_settings.php";


// Create objects
$service = new ReminderService($con);
$settings = new ReminderSettings($con);
$rules   = new ReminderRules($settings->getReminderDays());
$gateway = new NotificationGateway();
$logger  = new ReminderLogger($con);


// Per-channel toggles from DB
$emailEnabled = $settings->emailEnabled();
$smsEnabled   = $settings->smsEnabled();
$inappEnabled = $settings->inAppEnabled();

// Statistics
$totalBooks   = 0;
$emailSuccess = 0;
$emailFailed  = 0;
$smsSuccess   = 0;
$smsFailed    = 0;
$inappSuccess = 0;
$inappFailed  = 0;
$skipped      = 0;


// Load borrowed books
$books = $service->getBorrowedBooks();

engineOut("<h2>Reminder Engine Started</h2>", $isCli);
engineOut("Channels: Email=" . ($emailEnabled ? 'ON' : 'OFF')
        . ", SMS=" . ($smsEnabled ? 'ON' : 'OFF')
        . ", In-App=" . ($inappEnabled ? 'ON' : 'OFF'), $isCli);


foreach ($books as $book)
{
    $totalBooks++;

    $daysLeft = (int)$book['days_left'];

    engineOut("<hr>", $isCli);
    engineOut("Member: {$book['member']}", $isCli);
    engineOut("Days Left: {$daysLeft}", $isCli);
    engineOut("Phone: " . (!empty($book['phone']) ? $book['phone'] : 'No phone number'), $isCli);


    /*
     * CHECK REMINDER RULE
     */
    if (!$rules->shouldSendReminder($daysLeft))
    {
        engineOut("Skipped because reminder rule does not match.", $isCli);
        $skipped++;
        continue;
    }


    /*
     * GET REMINDER TYPE
     */
    $type = $rules->getReminderType($daysLeft);
    engineOut("Reminder Type: {$type}", $isCli);


    /*
     * CHECK WHETHER ALREADY SENT TODAY
     */
    if ($logger->reminderAlreadySent($book['issue_id'], $type))
    {
        engineOut("Skipped because reminder was already sent today.", $isCli);
        $skipped++;
        continue;
    }


    engineOut("Proceeding to send reminder...", $isCli);


    /*
     * MESSAGE
     */
    $subject = "Library Book Reminder";
    $message = $rules->generateMessage($book);


    /*
     * ==========================
     * EMAIL
     * ==========================
     */
    if ($emailEnabled)
    {
        $emailResult = false;

        if (!empty($book['email']))
        {
            $emailResult = $gateway->sendEmail($book['email'], $subject, $message);
        }

        if ($emailResult)
        {
            $emailSuccess++;
            $logger->logReminder($book['issue_id'], $book['member'], $type, "Email", "Success", $message);
            engineOut("Email: SUCCESS", $isCli);
        }
        else
        {
            $emailFailed++;
            $logger->logReminder($book['issue_id'], $book['member'], $type, "Email", "Failed", $message);
            engineOut("Email: FAILED", $isCli);
        }
    }
    else
    {
        engineOut("Email: DISABLED", $isCli);
    }


    /*
     * ==========================
     * SMS
     * ==========================
     */
    if ($smsEnabled)
    {
        $smsResult = false;

        if (!empty($book['phone']))
        {
            $smsResult = $gateway->sendSMS($book['phone'], $message);
        }

        if ($smsResult)
        {
            $smsSuccess++;
            $logger->logReminder($book['issue_id'], $book['member'], $type, "SMS", "Success", $message);
            engineOut("SMS: SUCCESS", $isCli);
        }
        else
        {
            $smsFailed++;
            $logger->logReminder($book['issue_id'], $book['member'], $type, "SMS", "Failed", $message);
            engineOut("SMS: FAILED", $isCli);
        }
    }
    else
    {
        engineOut("SMS: DISABLED", $isCli);
    }


    /*
     * ==========================
     * IN-APP
     * ==========================
     */
    if ($inappEnabled)
    {
        $inappResult = $gateway->sendInAppNotification($book['member'], $message);

        if ($inappResult)
        {
            $inappSuccess++;
            $logger->logReminder($book['issue_id'], $book['member'], $type, "In-App", "Success", $message);
            engineOut("In-App: SUCCESS", $isCli);
        }
        else
        {
            $inappFailed++;
            $logger->logReminder($book['issue_id'], $book['member'], $type, "In-App", "Failed", $message);
            engineOut("In-App: FAILED", $isCli);
        }
    }
    else
    {
        engineOut("In-App: DISABLED", $isCli);
    }
}


engineOut("<hr>", $isCli);
engineOut("<h2>Reminder Engine Summary</h2>", $isCli);
engineOut("Books Checked: {$totalBooks}", $isCli);
engineOut("", $isCli);
engineOut("<b>Email</b> — Success: {$emailSuccess}, Failed: {$emailFailed}", $isCli);
engineOut("<b>SMS</b> — Success: {$smsSuccess}, Failed: {$smsFailed}", $isCli);
engineOut("<b>In-App</b> — Success: {$inappSuccess}, Failed: {$inappFailed}", $isCli);
engineOut("Skipped: {$skipped}", $isCli);
engineOut("", $isCli);
engineOut("<strong>Reminder Engine Completed Successfully.</strong>", $isCli);

