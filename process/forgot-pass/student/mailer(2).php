<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . "/../../../vendor/autoload.php";

$mail = new PHPMailer(true);
$mail->SMTPDebug = 2;

try {
    $mail->isSMTP();                                            
    $mail->SMTPAuth = true;

    // Use Hostinger SMTP
    $mail->Host = 'smtp.hostinger.com';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Use SSL encryption
    $mail->Port = 465; // Port for SSL
    $mail->Username = 'support@sat-batstateulipa.org'; // Your Hostinger email
    $mail->Password = 'satLipa2024-2025'; // Your Hostinger email password

    $mail->send();
    echo 'Email sent successfully!';
} catch (Exception $e) {
    echo "Error: {$mail->ErrorInfo}";
}
