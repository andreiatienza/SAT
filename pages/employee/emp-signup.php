<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Sign Up</title>
    <link rel="shortcut icon" href="../../assets/images/sdo/sdo-logo-lipa.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../styles/faculty/emp_signup.css">
</head>
<body>
    <div class="signup-container">
        <?php
        session_start();
        if (isset($_SESSION['errors'])):
            foreach ($_SESSION['errors'] as $error):
                ?>
                <div class="error-message">
                    <span class="error-asterisk">*</span> <?php echo $error; ?>
                </div>
                <?php
            endforeach;
            unset($_SESSION['errors']);
        endif;
        ?>

        <form action="../../process/signup/employee_signup_process.php" method="POST">
            <h2>Create Your Account</h2>

            <!-- Employee Card Input -->
            <div class="input-group">
                <i class="fas fa-id-card"></i>
                <input type="text" name="employee_card" placeholder="Employee Card" required
                    value="<?php echo isset($_SESSION['form_data']['employee_card']) ? htmlspecialchars($_SESSION['form_data']['employee_card']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['employee_card'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['employee_card']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Full Name Input -->
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="employee_lastname" placeholder="Full Name" required
                    value="<?php echo isset($_SESSION['form_data']['employee_lastname']) ? htmlspecialchars($_SESSION['form_data']['employee_lastname']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['employee_lastname'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['employee_lastname']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Email Address Input -->
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email_add" placeholder="Email Address" required
                    value="<?php echo isset($_SESSION['form_data']['email_add']) ? htmlspecialchars($_SESSION['form_data']['email_add']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['email_add'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['email_add']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Password Input -->
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
                <?php if (isset($_SESSION['errors']['password'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['password']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Confirm Password Input -->
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                <?php if (isset($_SESSION['errors']['confirm_password'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['confirm_password']; ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn">Sign Up</button>

            <p>Already have an account? <a href="/employee/login" class="login-link">Login here</a></p>
        </form>
    </div>
</body>
</html>
