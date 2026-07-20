<?php

function addNotification($con, $username, $message, $type)
{
    // Prevent duplicate unread notification
    $check = $con->prepare("
        SELECT notification_id
        FROM notifications
        WHERE username = ?
        AND notification_type = ?
        AND message = ?
        AND is_read = 0
        LIMIT 1
    ");

    $check->bind_param("sss", $username, $type, $message);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        return true;
    }

    $stmt = $con->prepare("
        INSERT INTO notifications
        (username, message, notification_type)
        VALUES (?, ?, ?)
    ");

    $stmt->bind_param("sss", $username, $message, $type);

    return $stmt->execute();
}

?>