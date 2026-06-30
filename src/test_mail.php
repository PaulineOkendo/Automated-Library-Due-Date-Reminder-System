<?php
require "send_email.php";

$testEmail = "okendopauline54@gmail.com"; // Replace with an email you can check
$subject = "SMTP Test Execution";
$message = "If you are reading this, your PHPMailer configuration is correct!";

if (sendEmail($testEmail, $subject, $message)) {
    echo "<h1>Success!</h1><p>The test email was sent to $testEmail.</p>";
} else {
    echo "<h1>Failed!</h1><p>The email could not be sent.</p>";
}
?>
