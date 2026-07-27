<?php

// Database connection
require "../db_connect.php";

// Reminder Engine Classes
require_once __DIR__ . "/reminder_service.php";
require_once __DIR__ . "/reminder_rules.php";
require_once __DIR__ . "/notification_gateway.php";
require_once __DIR__ . "/reminder_logger.php";
require_once __DIR__ . "/reminder_settings.php";

// Create Objects
$service = new ReminderService($con);
$rules = new ReminderRules();
$gateway = new NotificationGateway();
$logger = new ReminderLogger($con);
$settings = new ReminderSettings($con);

// Statistics
$totalBooks = 0;
$sent = 0;
$skipped = 0;
$failed = 0;

// Load borrowed books
$books = $service->getBorrowedBooks();

echo "<h2>Reminder Engine Started</h2>";

foreach ($books as $book)
{
    $totalBooks++;

    $daysLeft = (int)$book['days_left'];
    echo "Member: {$book['member']} | Days Left: {$daysLeft}<br>";
    // Debug: Display tne phone number
    echo "Phone: {$book['phone']}<br><br>";

    // Should reminder be sent today?
    if (!$rules->shouldSendReminder($daysLeft))
    {
        echo "Skipped because reminder rule does not match.<br>";
        $skipped++;
        continue;
    }

    // Reminder type
    $type = $rules->getReminderType($daysLeft);
    echo "Reminder Type: {$type}<br>";

    // Already sent today?
    if ($logger->reminderAlreadySent($book['issue_id'], $type))
    {
        echo "Skipped because reminder was already sent today.<br>";
        $skipped++;
        continue;
    }
    echo "Proceeding to send reminder...<br>";

    // Subject
    $subject = "Library Book Reminder";

    // Message
    $message = $rules->generateMessage($book);

    // Send Email
    $result = $gateway->sendEmail(
        $book['email'],
        $subject,
        $message
    );
    $smsResult = false;

if (!empty($book['phone'])) {

    $smsResult = $gateway->sendSMS(
        $book['phone'],
        $message
    );
}

    if ($result || $smsResult)
    {
        $sent++;

        $logger->logReminder(
            $book['issue_id'],
            $book['member'],
            $type,
            "Email",
            "Success",
            $message
        );

        echo "✔ Reminder sent to {$book['name']}<br>";

    }
    else
    {
        $failed++;

        $logger->logReminder(
            $book['issue_id'],
            $book['member'],
            $type,
            "Email",
            "Failed",
            $message
        );

        echo "❌ Failed sending reminder to {$book['name']}<br>";
    }
}

echo "<hr>";

echo "<h3>Reminder Engine Summary</h3>";

echo "Books Checked : {$totalBooks}<br>";

echo "Reminders Sent : {$sent}<br>";

echo "Skipped : {$skipped}<br>";

echo "Failed : {$failed}<br>";

echo "<br>";

echo "<strong>Reminder Engine Completed Successfully.</strong>";

?>