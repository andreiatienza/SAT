<?php
session_start();

// Check if there's an error message in the session
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']); // Clear the message after displaying it
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Login - Batangas State University</title>
    <link rel="shortcut icon" href="../../assets/images/sdo/sdo-logo-lipa.ico" type="image/x-icon">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../styles/emp_login.css">
</head>
<body>
    <div class="login-container">
        <div class="content">
            <div class="logo-section">
                <img src="../../assets/images/sdo/SDO-LOGO.png" alt="Login Illustration">
                <h2>Employee's Portal</h2>
            </div>
            <form class="login-form" action="../../process/login/emp-login-process.php" method="POST">
                <div class="form-group">
                    <input type="text" name="username" placeholder="Employee ID" required>
                    <i class="fas fa-user"></i>
                    <!-- Display the error message for username -->
                    <?php if (isset($error_message)): ?>
                        <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                    <i class="fas fa-lock"></i>
                    <!-- Display the error message for password -->
                    <?php if (isset($error_message)): ?>
                        <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
                    <?php endif; ?>
                </div>
                <p class="password-note">* Password is case sensitive</p>
                <button type="submit" class="login-btn">
                    <i class="fas fa-right-to-bracket"></i> Login
                </button>
                <div class="signup-link">
                    <p>Don't have an account ? <a href="/employee/signup" data-bs-toggle="modal" data-bs-target="#activateAccount">Create an account</a></p>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
