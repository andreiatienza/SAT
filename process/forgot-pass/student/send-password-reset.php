<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set the content type to JSON for AJAX responses
header('Content-Type: application/json');

// Function to send JSON response
function sendResponse($status, $message) {
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

// Process only POST requests
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Validate and sanitize email
        $email = filter_var($_POST["email"], FILTER_VALIDATE_EMAIL);
        
        if (!$email) {
            sendResponse('error', 'Please enter a valid email address.');
        }
        
        // Generate secure token
        $token = bin2hex(random_bytes(16));
        $token_hash = hash("sha256", $token);
        $expiry = date("Y-m-d H:i:s", time() + 60 * 30); // 30 minutes
        
        // Connect to database
        $conn = require __DIR__ . "/../../server/conn.php";
        
        // Check if email exists
        $checkSql = "SELECT email FROM tb_student WHERE email = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows === 0) {
            // Don't reveal that email doesn't exist (security best practice)
            sendResponse('success', 'If that email exists in our system, a password reset link has been sent.');
        }
        
        // Update user with reset token
        $sql = "UPDATE tb_student
                SET reset_token_hash = ?,
                    reset_token_expires_at = ?
                WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $token_hash, $expiry, $email);
        $stmt->execute();
        
        if ($conn->affected_rows) {
            // Prepare and send the email
            $mail = require __DIR__ . "/mailer.php";
            $mail->setFrom('sdo.lipa@g.batstate-u.edu.ph', 'BatState-U Admin');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = "Password Reset";
            
            // Full URL for the reset link
            $resetUrl = "https://sat-batstateulipa.org/process/forgot-pass/student/change-password.php?token=$token";
            
            // Create a professional HTML email
            $mail->Body = <<<END
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #0056b3; padding: 15px; text-align: center; color: white; }
                    .content { padding: 20px; border: 1px solid #ddd; }
                    .button { display: inline-block; padding: 10px 20px; background-color: #0056b3; color: white; 
                              text-decoration: none; border-radius: 4px; margin: 15px 0; }
                    .footer { margin-top: 20px; font-size: 12px; color: #777; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h2>Password Reset Request</h2>
                    </div>
                    <div class="content">
                        <p>Hello,</p>
                        <p>We received a request to reset your password. If you did not make this request, please ignore this email.</p>
                        <p>To reset your password, please click the button below:</p>
                        <p style="text-align: center;">
                            <a href="$resetUrl" class="button">Reset Password</a>
                        </p>
                        <p>Or copy and paste this link into your browser:</p>
                        <p>$resetUrl</p>
                        <p>This link will expire in 30 minutes for security reasons.</p>
                        <p>Thank you,<br>BatState-U Admin</p>
                    </div>
                    <div class="footer">
                        <p>This is an automated email. Please do not reply to this message.</p>
                    </div>
                </div>
            </body>
            </html>
END;
            
            // Plain text alternative
            $mail->AltBody = "Hello,\n\nWe received a request to reset your password. To reset your password, please visit this link:\n\n$resetUrl\n\nThis link will expire in 30 minutes.\n\nIf you did not make this request, please ignore this email.\n\nThank you,\nBatState-U Admin";
            
            try {
                $mail->send();
                sendResponse('success', 'Password reset link sent to your email. Please check your inbox.');
            } catch (Exception $e) {
                // Log the error for administrators
                error_log("Mailer Error: " . $mail->ErrorInfo);
                sendResponse('error', 'Could not send email. Please try again later.');
            }
        } else {
            // Don't reveal that email doesn't exist (security best practice)
            sendResponse('success', 'If that email exists in our system, a password reset link has been sent.');
        }
    } catch (Exception $e) {
        // Log the error for administrators
        error_log("Password Reset Error: " . $e->getMessage());
        sendResponse('error', 'System error. Please try again later.');
    }
} else {
    // Redirect to the form page if accessed directly
    header("Location: forgot-password.html");
    exit;
}