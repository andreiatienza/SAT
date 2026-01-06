<?php

$token = $_GET["token"];

$token_hash = hash("sha256", $token);

$mysqli = require __DIR__ . "/../../server/conn.php";

$sql = "SELECT * FROM tb_student
           WHERE reset_token_hash = ?";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $token_hash);

$stmt->execute();

$result = $stmt->get_result();

$user = $result->fetch_assoc();

// if ($user === null) {
//     die("token not found");
// }

// if (strtotime($user["reset_token_expires_at"]) <= time()) {
//     die("token has expired");
// }

// echo "token is valid and hasn't expired";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <link rel="stylesheet" href="../../styles/change-pass.css">
</head>

<body>

    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .change-password-container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 400px;
            width: 100%;
        }

        h2 {
            color: #007bff;
            margin-bottom: 20px;
        }

        .description {
            font-size: 14px;
            color: #6c757d;
            margin-bottom: 20px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            box-sizing: border-box;
        }

        button {
            background-color: #007bff;
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }

        button:hover {
            background-color: #0056b3;
        }

        .error-message {
            color: #dc3545;
            font-size: 14px;
            margin-bottom: 10px;
            /* Adjust this value to move the error message closer */
            display: block;
            text-align: left;
            /* Align the text if you prefer it left-aligned */
        }

        input[type="password"].invalid {
            border: 1px solid #dc3545;
            box-shadow: 0 0 10px rgba(220, 53, 69, 0.5);
            outline: none;
            margin-bottom: 10px;
            /* Ensure this matches the .error-message margin for balance */
        }
    </style>

    <div class="change-password-container">
        <h2>Change Password</h2>
        <p class="description">Enter your new password below.</p>

        <form action="./process-reset-password.php" method="POST">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <input type="email" name="email" placeholder="Your e-mail address" required>
            <input type="password" id="new_password" name="new_password" placeholder="New Password" required>
            <span id="password-error" class="error-message"></span>
            <button type="submit" name="change">Change Password</button>
        </form>
    </div>

    
</body>

</html>