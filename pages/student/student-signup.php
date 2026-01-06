<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Sign Up</title>
    <link rel="shortcut icon" href="../../assets/images/sdo/sdo-logo-lipa.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../styles/student-signup.css">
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

        <form action="../../process/signup/signup_process.php" method="POST">
            <h2>Student Registration</h2>

            <!-- SR-Code Input -->
            <div class="input-group">
                <i class="fas fa-id-card"></i>
                <input type="text" name="sr_code" placeholder="SR-Code" required
                    value="<?php echo isset($_SESSION['form_data']['sr_code']) ? htmlspecialchars($_SESSION['form_data']['sr_code']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['sr_code'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['sr_code']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Name Input -->
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="name" placeholder="Full Name" required
                    value="<?php echo isset($_SESSION['form_data']['name']) ? htmlspecialchars($_SESSION['form_data']['name']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['name'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['name']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Email Input -->
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="Student Email" required
                    value="<?php echo isset($_SESSION['form_data']['email']) ? htmlspecialchars($_SESSION['form_data']['email']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['email'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['email']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Password Input -->
            <div class="input-group">
            <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Create Password" required>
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

            <button type="submit" class="btn">Create Account</button>
            <div class="login-link">
                Already have an account? <a href="/student/login">Login here</a>
            </div>
        </form>
    </div>
</body>
</html>
