<?php include("./token-set.php");?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <link rel="stylesheet" href="../../../styles/change-pass.css">
</head>

<body>

    <div class="change-password-container">
        <h2>Change Password</h2>
        <p class="description">Enter your new password below.</p>

        <form action="./process-reset-password.php" method="POST">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <input type="email" name="email" placeholder="Your e-mail address" required>
            <input type="password" id="new_password" name="new_password" placeholder="New Password" required>
            <button type="submit" name="change">Change Password</button>
        </form>
    </div>

    
</body>

</html>