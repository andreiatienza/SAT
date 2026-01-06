<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Retrieve errors and old input from the session
$errors = $_SESSION['errors'] ?? [];
$old_input = $_SESSION['old_input'] ?? [];

// Clear session errors and old input after retrieving them
unset($_SESSION['errors'], $_SESSION['old_input']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign up</title>
    <link rel="shortcut icon" href="../../assets/images/sat/sat-logo.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
            --error-color: #ef4444;
            --success-color: #10b981;
            --background-color: #f9fafb;
            --form-bg: #ffffff;
            --text-color: #1f2937;
            --text-muted: #6b7280;
            --border-color: #e5e7eb;
            --input-focus: #e0e7ff;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --rounded-sm: 0.375rem;
            --rounded-md: 0.5rem;
            --rounded-lg: 1rem;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 1.5rem;
            background-image: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        .signup-container {
            width: 100%;
            max-width: 450px;
            padding: 0;
            position: relative;
        }

        .alerts-container {
            margin-bottom: 1rem;
        }

        .error-alert {
            background-color: #fee2e2;
            border-left: 4px solid var(--error-color);
            color: #991b1b;
            padding: 0.75rem 1rem;
            border-radius: var(--rounded-sm);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            font-size: 0.875rem;
        }

        .error-alert i {
            margin-right: 0.5rem;
        }

        form {
            background-color: var(--form-bg);
            padding: 2.5rem;
            border-radius: var(--rounded-lg);
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        form::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(to right, var(--primary-color), #8b5cf6);
        }

        h2 {
            color: var(--text-color);
            margin-bottom: 1.5rem;
            font-weight: 600;
            text-align: center;
            font-size: 1.5rem;
        }

        .logo-container {
            display: flex;
            justify-content: center;
            margin-bottom: 1.25rem;
        }

        .logo-container img {
            height: 60px;
            width: auto;
        }

        .input-group {
            margin-bottom: 1.25rem;
            position: relative;
        }

        .input-group i {
            position: absolute;
            top: 19px; /* Fixed position instead of percentage */
            left: 1rem;
            color: var(--text-muted);
            z-index: 1;
        }

        .input-group input.error-input,
        .input-group select.error-input {
            padding-left: 2.5rem;
            border-color: var(--error-color);
            background-color: #fef2f2;
        }

        .input-group input.error-input:focus,
        .input-group select.error-input:focus {
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2);
        }

        input,
        select {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 2.5rem;
            border: 1px solid var(--border-color);
            border-radius: var(--rounded-md);
            font-size: 0.95rem;
            color: var(--text-color);
            background-color: #f9fafb;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--input-focus);
            background-color: white;
        }

        input::placeholder {
            color: var(--text-muted);
        }

        .error-message {
            color: var(--error-color);
            font-size: 0.8rem;
            margin-top: 0.25rem;
            padding-left: 2.5rem;
            display: flex;
            align-items: center;
        }

        .error-message i {
            margin-right: 0.25rem;
            font-size: 0.75rem;
            position: static; /* Override the absolute positioning */
        }

        .form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
        }

        .form-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .form-footer a:hover {
            color: var(--primary-hover);
            text-decoration: underline;
        }

        button {
            width: 100%;
            padding: 0.875rem;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: var(--rounded-md);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        button:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        button:active {
            transform: translateY(0);
        }

        button i {
            margin-right: 0.5rem;
        }

        @media (max-width: 576px) {
            form {
                padding: 2rem 1.5rem;
            }

            .form-footer {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start;
            }
        }

        .back-to-login {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.875rem;
            color: var(--text-muted);
        }

        .back-to-login a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .back-to-login a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="signup-container">
        <form action="../../process/signup/admin-signup-process.php" method="POST">
            <div class="logo-container">
                <img src="../../assets/images/campuses/batstateu-logo.png" alt="Batsu Logo">
                <img src="../../assets/images/sat/sat-logo1.png" alt="SAT Logo">
            </div>

            <h2>Admin Registration</h2>

            <!-- Campus Selection -->
            <div class="input-group">
                <i class="fas fa-school"></i>
                <select name="campus" required class="<?php echo isset($errors['campus']) ? 'error-input' : ''; ?>">
                    <option value="" disabled selected hidden>Select your campus</option>
                    <option value="ALANGILAN" <?= (isset($old_input['campus']) && $old_input['campus'] === 'ALANGILAN') ? 'selected' : ''; ?>>ALANGILAN</option>
                    <option value="ARASOF-NASUGBU" <?= (isset($old_input['campus']) && $old_input['campus'] === 'ARASOF-NASUGBU') ? 'selected' : ''; ?>>ARASOF-NASUGBU</option>
                    <option value="BALAYAN" <?= (isset($old_input['campus']) && $old_input['campus'] === 'BALAYAN') ? 'selected' : ''; ?>>BALAYAN</option>
                    <option value="CSD" <?= (isset($old_input['campus']) && $old_input['campus'] === 'CSD') ? 'selected' : ''; ?>>CSD</option>
                    <option value="JPLPC-MALVAR" <?= (isset($old_input['campus']) && $old_input['campus'] === 'JPLPC-MALVAR') ? 'selected' : ''; ?>>JPLPC-MALVAR</option>
                    <option value="LEMERY" <?= (isset($old_input['campus']) && $old_input['campus'] === 'LEMERY') ? 'selected' : ''; ?>>LEMERY</option>
                    <option value="LIPA" <?= (isset($old_input['campus']) && $old_input['campus'] === 'LIPA') ? 'selected' : ''; ?>>LIPA</option>
                    <option value="LOBO" <?= (isset($old_input['campus']) && $old_input['campus'] === 'LOBO') ? 'selected' : ''; ?>>LOBO</option>
                    <option value="MABINI" <?= (isset($old_input['campus']) && $old_input['campus'] === 'MABINI') ? 'selected' : ''; ?>>MABINI</option>
                    <option value="PABLO BORBON" <?= (isset($old_input['campus']) && $old_input['campus'] === 'PABLO BORBON') ? 'selected' : ''; ?>>PABLO BORBON</option>
                    <option value="ROSARIO" <?= (isset($old_input['campus']) && $old_input['campus'] === 'ROSARIO') ? 'selected' : ''; ?>>ROSARIO</option>
                    <option value="SAN JUAN" <?= (isset($old_input['campus']) && $old_input['campus'] === 'SAN JUAN') ? 'selected' : ''; ?>>SAN JUAN</option>
                </select>
                <?php if (isset($errors['campus'])): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['campus']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SR-Code Input -->
            <div class="input-group">
                <i class="fas fa-id-card"></i>
                <input type="text" name="sr_code" placeholder="Username"
                    class="<?php echo isset($errors['sr_code']) ? 'error-input' : ''; ?>"
                    value="<?php echo htmlspecialchars($old_input['sr_code'] ?? ''); ?>">
                <?php if (isset($errors['sr_code'])): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['sr_code']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Name Input -->
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="name" placeholder="Full Name"
                    class="<?php echo isset($errors['name']) ? 'error-input' : ''; ?>"
                    value="<?php echo htmlspecialchars($old_input['name'] ?? ''); ?>">
                <?php if (isset($errors['name'])): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['name']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Email Input -->
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="Email Address"
                    class="<?php echo isset($errors['email']) ? 'error-input' : ''; ?>"
                    value="<?php echo htmlspecialchars($old_input['email'] ?? ''); ?>">
                <?php if (isset($errors['email'])): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['email']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Password Input -->
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password"
                    class="<?php echo isset($errors['password']) ? 'error-input' : ''; ?>">
                <?php if (isset($errors['password'])): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['password']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Confirm Password Input -->
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="confirm_password" placeholder="Confirm Password"
                    class="<?php echo isset($errors['confirm_password']) ? 'error-input' : ''; ?>">
                <?php if (isset($errors['confirm_password'])): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $errors['confirm_password']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-footer">
                <p>Already have an account? <a href="/admin/login">Log in</a></p>
            </div>

            <button type="submit">
                <i class="fas fa-user-plus"></i>
                Create Account
            </button>
        </form>
    </div>
</body>

</html>