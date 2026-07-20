<?php

class ReminderLogger
{
    private $con;

    public function __construct($connection)
    {
        $this->con = $connection;
    }

    /**
     * Save reminder log
     */
    public function logReminder($issueId, $member, $type, $channel, $status, $message)
    {
        $sql = "INSERT INTO reminder_log
                (issue_id, member, reminder_type, channel, status, message)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->con->prepare($sql);

        if (!$stmt) {
            die("SQL Error: " . $this->con->error);
        }

        $stmt->bind_param(
            "isssss",
            $issueId,
            $member,
            $type,
            $channel,
            $status,
            $message
        );

        return $stmt->execute();
    }

    /**
     * Check whether this reminder has already been sent today
     */
    public function reminderAlreadySent($issueId, $type)
    {
        $sql = "SELECT reminder_id
                FROM reminder_log
                WHERE issue_id = ?
                AND reminder_type = ?
                AND DATE(sent_at) = CURDATE()";

        $stmt = $this->con->prepare($sql);

        if (!$stmt) {
            die("SQL Error: " . $this->con->error);
        }

        $stmt->bind_param("is", $issueId, $type);

        $stmt->execute();

        $result = $stmt->get_result();

        return ($result->num_rows > 0);
    }
}
?>