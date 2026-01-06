<?php

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];

    $token = bin2hex(random_bytes(16));

    $token_hash = hash("sha256", $token);

    $expiry = date("Y-m-d H:i:s", time() + 60 * 30);

    $conn = require __DIR__ . "/../../server/conn.php"; // Use $conn instead of $mysqli

    $sql = "UPDATE tb_office_heads
            SET reset_token_hash = ?,
                reset_token_expires_at = ?
            WHERE email = ?";

    $stmt = $conn->prepare($sql); // Use $conn instead of $mysqli
    $stmt->bind_param("sss", $token_hash, $expiry, $email);
    $stmt->execute();

    if ($conn->affected_rows) {
        $mail = require __DIR__ . "./mailer.php";

        $mail->setFrom('sdo.lipa@g.batstate-u.edu.ph', 'Admin');

        $mail->addAddress($email);         // Add a recipient (use $email directly here)

        $mail->Subject = "Password Reset";

        $mail->Body = <<<END
        Click <a href="localhost/sat/process/forgot-pass/office/change-password.php?token=$token">here</a>
        to reset your password.
        END;

        try {
            $mail->send();
        } catch (Exception $e) {
            echo "Message could not be sent. Mailer error: {$mail->ErrorInfo}";
        }
    }
    echo "Message sent, please check your inbox.";
}