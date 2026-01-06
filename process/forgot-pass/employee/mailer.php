<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . "/../../../vendor/autoload.php";

$mail = new PHPMailer(true);

$mail->isSMTP();                                            // Send using SMTP
$mail->SMTPAuth = true;

$mail->Host = 'smtp.gmail.com';
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;            // Enable SSL encryption
$mail->Port = 587;                  // Set the Gmail SMTP server to send through
$mail->Username = 'bedfordbeta@gmail.com';                 // Yahoo email address
$mail->Password = 'cdap tthc lpea jkmr'; // Gmail App Password or account password

$mail->isHTML(true);                                        // Set email format to HTML

return $mail;