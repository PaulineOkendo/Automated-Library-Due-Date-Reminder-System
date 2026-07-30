<?php

require_once __DIR__ . '/../send_email.php';
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../sms_config.php';
require_once __DIR__ . '/../notifications_helper.php';

use AfricasTalking\SDK\AfricasTalking;

class NotificationGateway
{
    /**
     * Send Email
     */
    public function sendEmail($email, $subject, $message)
    {
        if (empty($email)) {
            return false;
        }

        return sendEmail($email, $subject, $message);
    }

    /**
     * Send SMS using Africa's Talking
     */
    public function sendSMS($phone, $message)
    {
        try {

            if (empty($phone)) {
                echo "SMS FAILED: Phone number is empty.<br>";
                return false;
            }

            // Clean phone number
            $phone = trim($phone);

            // Convert 07XXXXXXXX to +2547XXXXXXXX
            if (substr($phone, 0, 1) === "0") {
                $phone = "+254" . substr($phone, 1);
            }

            // Convert 2547XXXXXXXX to +2547XXXXXXXX
            elseif (substr($phone, 0, 3) === "254") {
                $phone = "+" . $phone;
            }

            echo "Sending SMS to: {$phone}<br>";

            /*
             * IMPORTANT:
             * AT_USERNAME and AT_API_KEY are constants
             * defined in sms_config.php.
             */
            $AT = new AfricasTalking(
                AT_USERNAME,
                AT_API_KEY
            );

            $sms = $AT->sms();

            $result = $sms->send([
                'to' => $phone,
                'message' => $message
            ]);

            echo "<b>SMS Response:</b><pre>";
            print_r($result);
            echo "</pre>";

            /*
             * Check Africa's Talking response
             */
            if (
                isset($result->SMSMessageData) &&
                isset($result->SMSMessageData->Recipients)
            ) {

                foreach ($result->SMSMessageData->Recipients as $recipient) {

                    if (
                        isset($recipient->status) &&
                        strtolower($recipient->status) === "success"
                    ) {
                        echo "<b>SMS STATUS: SUCCESS</b><br>";
                        echo "Message ID: " .
                             ($recipient->messageId ?? 'N/A') .
                             "<br>";

                        return true;
                    }
                }
            }

            echo "<b>SMS STATUS: FAILED</b><br>";

            return false;

        } catch (Exception $e) {

            echo "<b>SMS ERROR:</b> ";
            echo $e->getMessage();
            echo "<br>";

            return false;
        }
    }

    /**
     * Send In-App Notification
     */
    public function sendInAppNotification($member, $message)
    {
        global $con;
        try {
            if (empty($member)) {
                echo "In-App Failed: Member username is empty.<br>";
                return false;
            }
            $success = addNotification(
                $con,
                $member,
                $message,
                "Due Date Reminder"
            );
            if ($success) {
                echo "In-App notification saved successfully.<br>";
                return true;
            } else {
                echo "In-App notification failed.<br>";
                return false;
            }

        } catch (Exception $e) {
            echo "In-App Error: " . $e->getMessage() . "<br>";
            return false;
        }
    }

    /**
     * Send all enabled notifications
     */
    public function notify($book)
    {
        $subject = "Library Book Reminder";

        $message = "Dear {$book['name']},

This is a reminder about the borrowed book.

Title: {$book['title']}
ISBN: {$book['isbn']}
Due Date: {$book['due_date']}

Please return or renew the book before the due date to avoid penalties.

Thank you.

Library Management System";

        $results = [];

        /*
         * EMAIL
         */
        if (!empty($book['email'])) {

            $results['email'] = $this->sendEmail(
                $book['email'],
                $subject,
                $message
            );

        } else {

            $results['email'] = false;
        }


        /*
         * SMS
         */
        if (!empty($book['phone'])) {

            $results['sms'] = $this->sendSMS(
                $book['phone'],
                $message
            );

        } else {

            $results['sms'] = false;
        }


        /*
         * IN-APP
         */
        $results['inapp'] = $this->sendInAppNotification(
            $book['member'],
            $message
        );


        return $results;
    }
}
?>