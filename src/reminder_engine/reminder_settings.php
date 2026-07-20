<?php

class ReminderSettings
{
    private $con;

    public function __construct($connection)
    {
        $this->con = $connection;
    }

    /**
     * Retrieve reminder settings
     */
    public function getSettings()
    {
        $sql = "SELECT * FROM reminder_settings LIMIT 1";

        $stmt = $this->con->prepare($sql);

        if (!$stmt) {
            die("SQL Error: " . $this->con->error);
        }

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }

        return null;
    }

    /**
     * Update reminder settings
     */
    public function updateSettings(
        $days,
        $emailEnabled,
        $smsEnabled,
        $inappEnabled
    ) {
        $sql = "UPDATE reminder_settings
                SET reminder_days=?,
                    email_enabled=?,
                    sms_enabled=?,
                    inapp_enabled=?
                WHERE id=1";

        $stmt = $this->con->prepare($sql);

        if (!$stmt) {
            die("SQL Error: " . $this->con->error);
        }

        $stmt->bind_param(
            "siii",
            $days,
            $emailEnabled,
            $smsEnabled,
            $inappEnabled
        );

        return $stmt->execute();
    }

    /**
     * Convert reminder days into an array
     * Example: "5,2,0,-2,-5"
     * becomes [5,2,0,-2,-5]
     */
    public function getReminderDays()
    {
        $settings = $this->getSettings();

        if (!$settings) {
            return [];
        }

        return array_map(
            'intval',
            explode(',', $settings['reminder_days'])
        );
    }

    /**
     * Email enabled?
     */
    public function emailEnabled()
    {
        $settings = $this->getSettings();

        return ($settings && $settings['email_enabled'] == 1);
    }

    /**
     * SMS enabled?
     */
    public function smsEnabled()
    {
        $settings = $this->getSettings();

        return ($settings && $settings['sms_enabled'] == 1);
    }

    /**
     * In-app notifications enabled?
     */
    public function inAppEnabled()
    {
        $settings = $this->getSettings();

        return ($settings && $settings['inapp_enabled'] == 1);
    }
}

?>