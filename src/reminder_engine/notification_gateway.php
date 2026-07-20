<?php

require_once __DIR__ . '/../send_email.php';
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../sms_config.php';

use AfricasTalking\SDK\AfricasTalking;

class NotificationGateway
{
    /**
     * Send an email notification
     */
    public function sendEmail($email, $subject, $message)
    {
        return sendEmail($email, $subject, $message);
    }

    /**
     * SMS notification (to be implemented later)
     */
    public function sendSMS($phone, $message)
    {
        // Future SMS integration

        return true;
    }

    /**
     * In-app notification (to be implemented later)
     */
    public function sendInAppNotification($member, $message)
    {
        // Future implementation

        return true;
    }

    /**
     * Send all enabled notifications
     */
    public function notify($book)
    {
        $subject = "Library Book Reminder";

        $message = "Dear {$book['name']},

This is a reminder about the borrowed book:

Title: {$book['title']}
ISBN: {$book['isbn']}
Due Date: {$book['due_date']}

Please return or renew the book before the due date to avoid penalties.

Thank you.

Library Management System";

        $results = [];

        // Email
        if (!empty($book['email'])) {
            $results['email'] = $this->sendEmail(
                $book['email'],
                $subject,
                $message
            );
        }

        // SMS (Future)
        if (!empty($book['phone'])) {
            $results['sms'] = $this->sendSMS(
                $book['phone'],
                $message
            );
        }

        // In-App Notification (Future)
        $results['inapp'] = $this->sendInAppNotification(
            $book['member'],
            $message
        );

        return $results;
    }
}
?>