<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];

    $token = bin2hex(random_bytes(16));
    $token_hash = hash("sha256", $token);
    $expiry = date("Y-m-d H:i:s", time() + 60 * 30); // 30 minutes from now

    // Connect to database
    $conn = require __DIR__ . "/../../server/conn.php";

    // Prepare and execute the update query
    $sql = "UPDATE tb_office_heads
            SET reset_token_hash = ?,
                reset_token_expires_at = ?
            WHERE email = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("sss", $token_hash, $expiry, $email);

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    if ($stmt->affected_rows) {
        // Load and configure PHPMailer
        $mail = require __DIR__ . "/mailer.php";

        $mail->setFrom('sdo.lipa@g.batstate-u.edu.ph', 'Admin');
        $mail->addAddress($email);
        $mail->Subject = "Password Reset";

        // Replace with your actual domain
        $resetLink = "https://sat-batstateulipa.org/sat/process/forgot-pass/office/change-password.php?token=$token";

        $mail->isHTML(true);
        $mail->Body = <<<END
        <p>Click <a href="$resetLink">here</a> to reset your password.</p>
END;

        try {
            $mail->send();
            ?>
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Password Reset - Success</title>
                <style>
                    body {
                        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                        background-color: #f5f5f5;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        height: 100vh;
                        margin: 0;
                    }
                    .success-card {
                        background: white;
                        padding: 2rem;
                        border-radius: 10px;
                        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                        text-align: center;
                        max-width: 400px;
                        width: 90%;
                    }
                    .success-icon {
                        color: #4CAF50;
                        font-size: 48px;
                        margin-bottom: 1rem;
                    }
                    h1 {
                        color: #333;
                        font-size: 24px;
                        margin-bottom: 1rem;
                    }
                    p {
                        color: #666;
                        line-height: 1.5;
                        margin-bottom: 1.5rem;
                    }
                    .back-button {
                        background-color: #4CAF50;
                        color: white;
                        padding: 10px 20px;
                        border: none;
                        border-radius: 5px;
                        text-decoration: none;
                        font-weight: 500;
                        transition: background-color 0.3s;
                    }
                    .back-button:hover {
                        background-color: #45a049;
                    }
                </style>
            </head>
            <body>
                <div class="success-card">
                    <div class="success-icon">✓</div>
                    <h1>Password Reset Email Sent</h1>
                    <p>A password reset link has been sent to your email address. Please check your inbox and follow the instructions to reset your password.</p>
                    <a href="../../../pages/office/office-login.php" class="back-button">Back to Login</a>
                </div>
            </body>
            </html>
            <?php
            exit;
        } catch (Exception $e) {
            echo "Message could not be sent. Mailer error: {$mail->ErrorInfo}";
        }
    } else {
        // Email not found
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Password Reset - Error</title>
            <style>
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background-color: #f5f5f5;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    margin: 0;
                }
                .error-card {
                    background: white;
                    padding: 2rem;
                    border-radius: 10px;
                    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                    text-align: center;
                    max-width: 400px;
                    width: 90%;
                }
                .error-icon {
                    color: #f44336;
                    font-size: 48px;
                    margin-bottom: 1rem;
                }
                h1 {
                    color: #333;
                    font-size: 24px;
                    margin-bottom: 1rem;
                }
                p {
                    color: #666;
                    line-height: 1.5;
                    margin-bottom: 1.5rem;
                }
                .back-button {
                    background-color: #f44336;
                    color: white;
                    padding: 10px 20px;
                    border: none;
                    border-radius: 5px;
                    text-decoration: none;
                    font-weight: 500;
                    transition: background-color 0.3s;
                }
                .back-button:hover {
                    background-color: #da190b;
                }
            </style>
        </head>
        <body>
            <div class="error-card">
                <div class="error-icon">✕</div>
                <h1>Email Not Found</h1>
                <p>We couldn't find an account with that email address. Please try again with a different email.</p>
                <a href="javascript:history.back()" class="back-button">Try Again</a>
            </div>
        </body>
        </html>
        <?php
    }
}