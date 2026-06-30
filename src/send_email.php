<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Adjust these paths if your PHPMailer installation is different
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

function sendEmail($to, $subject, $message) {
    $mail = new PHPMailer(true); // Passing true enables exceptions
    try {
        $mail->SMTPDebug = 0;
        $mail->Debugoutput = 'html';
        // Server settings - You should ideally move these to a separate configuration file
        $mail->isSMTP();                                            // Set mailer to use SMTP
        $mail->Host       = 'smtp.gmail.com';                       // Specify main and backup SMTP servers (e.g., 'smtp.gmail.com')
        $mail->SMTPAuth   = true;                                   // Enable SMTP authentication
        $mail->Username   = 'okendopauline54@gmail.com';               // SMTP username (e.g., 'your_email@gmail.com')
        $mail->Password   = 'herw vekc iyqx nokt';                    // SMTP password (use an App Password for Gmail)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         // Enable TLS encryption; `PHPMailer::ENCRYPTION_SMTPS` also accepted
        $mail->Port       = 587;                                    // TCP port to connect to (587 for STARTTLS, 465 for SMTPS)

        // Recipients
        $mail->setFrom('okendopauline54@gmail.com', 'Library Management System'); // Sender email and name
        $mail->addAddress($to);                                     // Add a recipient

        // Content
        $mail->isHTML(false);                                       // Set email format to plain text
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    }catch (Exception $e) {
        echo "Mailer Error: " . $mail->ErrorInfo;
        return false;
    }
}
?>