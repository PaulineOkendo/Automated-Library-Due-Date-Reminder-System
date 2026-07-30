<?php

// Database connection
require "../db_connect.php";

// Reminder Engine Classes
require_once __DIR__ . "/reminder_service.php";
require_once __DIR__ . "/reminder_rules.php";
require_once __DIR__ . "/notification_gateway.php";
require_once __DIR__ . "/reminder_logger.php";
require_once __DIR__ . "/reminder_settings.php";


// Create objects
$service = new ReminderService($con);
$rules = new ReminderRules();
$gateway = new NotificationGateway();
$logger = new ReminderLogger($con);
$settings = new ReminderSettings($con);


// Statistics
$totalBooks = 0;

$emailSuccess = 0;
$emailFailed = 0;

$smsSuccess = 0;
$smsFailed = 0;

$inappSuccess = 0;
$inappFailed = 0;

$skipped = 0;


// Load borrowed books
$books = $service->getBorrowedBooks();


echo "<h2>Reminder Engine Started</h2>";


foreach ($books as $book)
{
    $totalBooks++;

    $daysLeft = (int)$book['days_left'];

    echo "<hr>";

    echo "Member: {$book['member']}<br>";
    echo "Days Left: {$daysLeft}<br>";
    echo "Phone: " .
         (!empty($book['phone']) ? $book['phone'] : 'No phone number') .
         "<br>";


    /*
     * CHECK REMINDER RULE
     */
    if (!$rules->shouldSendReminder($daysLeft))
    {
        echo "Skipped because reminder rule does not match.<br>";

        $skipped++;

        continue;
    }


    /*
     * GET REMINDER TYPE
     */
    $type = $rules->getReminderType($daysLeft);

    echo "Reminder Type: {$type}<br>";


    /*
     * CHECK WHETHER ALREADY SENT TODAY
     *
     * Keep this enabled during normal operation.
     */
    if ($logger->reminderAlreadySent($book['issue_id'], $type))
    {
        echo "Skipped because reminder was already sent today.<br>";

        $skipped++;

        continue;
    }


    echo "Proceeding to send reminder...<br>";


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

    $emailResult = false;

    if (!empty($book['email']))
    {
        $emailResult = $gateway->sendEmail(
            $book['email'],
            $subject,
            $message
        );
    }


    if ($emailResult)
    {
        $emailSuccess++;

        $logger->logReminder(
            $book['issue_id'],
            $book['member'],
            $type,
            "Email",
            "Success",
            $message
        );

        echo "Email: SUCCESS<br>";

    }
    else
    {
        $emailFailed++;

        $logger->logReminder(
            $book['issue_id'],
            $book['member'],
            $type,
            "Email",
            "Failed",
            $message
        );

        echo "Email: FAILED<br>";
    }


    /*
     * ==========================
     * SMS
     * ==========================
     */

    $smsResult = false;

    if (!empty($book['phone']))
    {
        $smsResult = $gateway->sendSMS(
            $book['phone'],
            $message
        );
    }


    if ($smsResult)
    {
        $smsSuccess++;

        $logger->logReminder(
            $book['issue_id'],
            $book['member'],
            $type,
            "SMS",
            "Success",
            $message
        );

        echo "SMS: SUCCESS<br>";

    }
    else
    {
        $smsFailed++;

        $logger->logReminder(
            $book['issue_id'],
            $book['member'],
            $type,
            "SMS",
            "Failed",
            $message
        );

        echo "SMS: FAILED<br>";
    }


    /*
     * ==========================
     * IN-APP
     * ==========================
     */

    $inappResult = $gateway->sendInAppNotification(
        $book['member'],
        $message
    );


    if ($inappResult)
    {
        $inappSuccess++;

        $logger->logReminder(
            $book['issue_id'],
            $book['member'],
            $type,
            "In-App",
            "Success",
            $message
        );

        echo "In-App: SUCCESS<br>";

    }
    else
    {
        $inappFailed++;

        $logger->logReminder(
            $book['issue_id'],
            $book['member'],
            $type,
            "In-App",
            "Failed",
            $message
        );

        echo "In-App: FAILED<br>";
    }
}


echo "<hr>";

echo "<h2>Reminder Engine Summary</h2>";

echo "Books Checked: {$totalBooks}<br>";

echo "<br>";

echo "<b>Email</b><br>";
echo "Success: {$emailSuccess}<br>";
echo "Failed: {$emailFailed}<br>";

echo "<br>";

echo "<b>SMS</b><br>";
echo "Success: {$smsSuccess}<br>";
echo "Failed: {$smsFailed}<br>";

echo "<br>";

echo "<b>In-App</b><br>";
echo "Success: {$inappSuccess}<br>";
echo "Failed: {$inappFailed}<br>";

echo "<br>";

echo "Skipped: {$skipped}<br>";

echo "<br>";

echo "<strong>Reminder Engine Completed Successfully.</strong>";

?>