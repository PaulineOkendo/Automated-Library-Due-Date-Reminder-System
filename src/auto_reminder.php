<?php
/**
 * Automated Reminder Script
 * This script is intended to be run daily via a Cron Job or Task Scheduler.
 * Example Cron: 0 0 * * * /usr/bin/php /path/to/src/auto_reminder.php
 */

require "db_connect.php";
require "send_email.php";

$query = "CALL generate_due_list();";
$reminders = [];
$result = mysqli_query($con, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $reminders[] = $row;
    }
    mysqli_free_result($result);
}

// Clear the connection state for the procedure to prevent "Commands out of sync" errors.
while (mysqli_more_results($con) && mysqli_next_result($con));

if (!empty($reminders)) {
    $updateQuery = $con->prepare("UPDATE book_issue_log SET last_reminded = CURRENT_DATE WHERE issue_id = ?;");
    $count = 0;
    foreach ($reminders as $row) {
        // Defensive check: Ensure the database returned the expected alias
        if (!isset($row['days_left'])) {
            $availableKeys = implode(', ', array_keys($row));
            echo "Error: Column 'days_left' not found in result. Available columns: [$availableKeys]. Please re-run the SQL stored procedure update.\n";
            break; 
        }

        $issue_id = $row['issue_id'];
        $to = isset($row['email']) ? $row['email'] : '';
        $isbn = $row['isbn'];
        $title = $row['title'];
        $daysLeft = $row['days_left'];
        
        if ($daysLeft == 0) {
            $subject = "URGENT: Library Book Due TODAY";
            $message = "The book '$title' (ISBN: $isbn) is due TODAY.";
        } elseif ($daysLeft < 0) {
            $subject = "OVERDUE: Library Book Return Required";
            $message = "The book '$title' (ISBN: $isbn) is " . abs($daysLeft) . " day(s) OVERDUE.";
        } else {
            $subject = "Library Book Reminder";
            $message = "The book '$title' (ISBN: $isbn) is due in $daysLeft days.";
        }

        if (sendEmail($to, $subject, $message)) {
            $updateQuery->bind_param("i", $issue_id);
            $updateQuery->execute();
            $count++;
        }
    }
    echo "Automated reminders sent: $count\n";
}