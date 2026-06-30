<?php

function addNotification($con, $username, $message, $type)
{
    $stmt = $con->prepare("
        INSERT INTO notifications
        (username, message, notification_type)
        VALUES (?, ?, ?)
    ");

    if (!$stmt) {
        die("Prepare failed: " . $con->error);
    }

    $stmt->bind_param("sss", $username, $message, $type);

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    return true;
}

?>