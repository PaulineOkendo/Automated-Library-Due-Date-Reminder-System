<?php

class ReminderRules
{
    /**
     * Configured reminder day offsets.
     * Example: [5, 2, 0, -2, -5]  (before due date; negative = overdue)
     */
    private $reminderDays = [5, 2, 0];

    public function __construct($reminderDays = null)
    {
        $configured = ($reminderDays ?? []);

        if (!empty($configured)) {
            $this->reminderDays = array_values(array_unique(
                array_map('intval', $configured)
            ));
        }
    }

    public function shouldSendReminder($daysLeft)
    {
        // Send reminders at the configured day offsets
        // (default: 5 and 2 days before due, and due today).
        return in_array((int)$daysLeft, $this->reminderDays)
            || (int)$daysLeft < min(0, min($this->reminderDays));
    }

    public function getReminderType($daysLeft)
    {
        if ($daysLeft === 5 || (in_array(5, $this->reminderDays) && (int)$daysLeft === 5)) {
            return "5 Days Before Due";
        }

        if ($daysLeft === 2 || (in_array(2, $this->reminderDays) && (int)$daysLeft === 2)) {
            return "2 Days Before Due";
        }

        if ($daysLeft === 0) {
            return "Due Today";
        }

        if ($daysLeft < 0) {
            return "Overdue";
        }

        // Handle any other configured positive offsets generically
        foreach ($this->reminderDays as $offset) {
            if ((int)$daysLeft === (int)$offset && (int)$offset > 0) {
                return "{$offset} Days Before Due";
            }
        }

        return "No Reminder";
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