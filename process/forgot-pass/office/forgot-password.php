<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="../../../styles/forgot-pass.css">
    <link rel="shortcut icon" href="../../../assets/images/forgot.ico" type="image/x-icon">
</head>

<body>
    <div class="forgot-password-container">
        <h2>Forgot Password</h2>
        <p class="description">Enter your email address below and we'll send you a link to reset your password.</p>
        <form action="./send-password-reset.php" method="POST">
            <input type="email" name="email" placeholder="Your e-mail address" required>
            <button type="submit" name="reset">Reset my Password</button>
        </form>
    </div>
</body>

</html>