<?php

class ReminderRules
{
    public function shouldSendReminder($daysLeft)
    {
        // Send reminders:
        // - 5 days before due
        // - 2 days before due
        // - Due today
        // - Any overdue book
        return in_array($daysLeft, [5, 2, 0]) || $daysLeft < 0;
    }

    public function getReminderType($daysLeft)
    {
        switch ($daysLeft) {

            case 5:
                return "5 Days Before Due";

            case 2:
                return "2 Days Before Due";

            case 0:
                return "Due Today";

            default:
                if ($daysLeft < 0) {
                    return "Overdue";
                }

                return "No Reminder";
        }
    }

    public function generateMessage($book)
    {
        $days = $book['days_left'];

        if ($days > 0) {

            return "Dear {$book['name']},

Your borrowed book '{$book['title']}' is due in {$days} day(s).

Due Date: {$book['due_date']}

Please return or renew it before the due date.

Library Management System";
        }

        if ($days == 0) {

            return "Dear {$book['name']},

Your borrowed book '{$book['title']}' is due today.

Please return or renew it to avoid overdue penalties.

Library Management System";
        }

        return "Dear {$book['name']},

Your borrowed book '{$book['title']}' is overdue.

Please return it immediately to avoid additional fines.

Library Management System";
    }
}