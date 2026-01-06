<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office Sign Up</title>
    <link rel="shortcut icon" href="../../assets/images/sat/sat-logo.png" type="image/x-icon">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../styles/office-signup.css">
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

        <form action="/office/signup-process" method="post">
            <h2>Sign Up</h2>

            <!-- Campus Selection -->
            <div class="form-group">
                <i class="fas fa-school"></i>
                <select name="campus" required>
                    <option value="" disabled selected hidden>Select your campus</option>
                    <option value="ALANGILAN" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'ALANGILAN') ? 'selected' : ''; ?>>ALANGILAN</option>
                    <option value="ARASOF-NASUGBU" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'ARASOF-NASUGBU') ? 'selected' : ''; ?>>ARASOF-NASUGBU
                    </option>
                    <option value="BALAYAN" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'BALAYAN') ? 'selected' : ''; ?>>BALAYAN</option>
                    <option value="CSD" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'CSD') ? 'selected' : ''; ?>>CSD</option>
                    <option value="JPLPC-MALVAR" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'JPLPC-MALVAR') ? 'selected' : ''; ?>>JPLPC-MALVAR</option>
                    <option value="LEMERY" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'LEMERY') ? 'selected' : ''; ?>>LEMERY</option>
                    <option value="LIPA" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'LIPA') ? 'selected' : ''; ?>>LIPA</option>
                    <option value="LOBO" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'LOBO') ? 'selected' : ''; ?>>LOBO</option>
                    <option value="MABINI" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'MABINI') ? 'selected' : ''; ?>>MABINI</option>
                    <option value="PABLO BORBON" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'PABLO BORBON') ? 'selected' : ''; ?>>PABLO BORBON</option>
                    <option value="ROSARIO" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'ROSARIO') ? 'selected' : ''; ?>>ROSARIO</option>
                    <option value="SAN JUAN" <?= (isset($_SESSION['form_data']['campus']) && $_SESSION['form_data']['campus'] === 'SAN JUAN') ? 'selected' : ''; ?>>SAN JUAN</option>
                </select>
                <?php if (isset($_SESSION['errors']['campus'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['campus']; ?></div>
                <?php endif; ?>
            </div>

            <!-- SR-Code Input -->
            <div class="form-group">
                <i class="fas fa-id-card"></i>
                <input type="text" name="sr_code" placeholder="Username" required
                    value="<?php echo isset($_SESSION['form_data']['sr_code']) ? htmlspecialchars($_SESSION['form_data']['sr_code']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['sr_code'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['sr_code']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Name Input -->
            <div class="form-group">
                <i class="fas fa-user"></i>
                <input type="text" name="name" placeholder="Name" required
                    value="<?php echo isset($_SESSION['form_data']['name']) ? htmlspecialchars($_SESSION['form_data']['name']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['name'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['name']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Email Input -->
            <div class="form-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="Email" required
                    value="<?php echo isset($_SESSION['form_data']['email']) ? htmlspecialchars($_SESSION['form_data']['email']) : ''; ?>">
                <?php if (isset($_SESSION['errors']['email'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['email']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Password Input -->
            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
                <?php if (isset($_SESSION['errors']['password'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['password']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Confirm Password Input -->
            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                <?php if (isset($_SESSION['errors']['confirm_password'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['confirm_password']; ?></div>
                <?php endif; ?>
            </div>

            <!-- Office Selection -->
            <div class="form-group">
                <i class="fas fa-building"></i>
                <select name="office" required>
                    <option value="" disabled selected hidden>Select Office</option>
                    <?php
                    require_once '../../process/server/conn.php';
                    $sql = "SHOW COLUMNS FROM tb_office_heads LIKE 'office_role'";
                    $result = mysqli_query($conn, $sql);
                    $row = mysqli_fetch_assoc($result);

                    // Extract enum values
                    preg_match_all("/'([^']+)'/", $row['Type'], $matches);
                    $enum_values = $matches[1];

                    // Sort the enum values alphabetically
                    sort($enum_values);

                    foreach ($enum_values as $office) {
                        $selected = (isset($_SESSION['form_data']['office']) && $_SESSION['form_data']['office'] === $office) ? 'selected' : '';
                        echo '<option value="' . htmlspecialchars($office) . '" ' . $selected . '>' . htmlspecialchars($office) . '</option>';
                    }
                    ?>
                </select>
                <?php if (isset($_SESSION['errors']['office'])): ?>
                    <div class="alert alert-danger mt-2"><?= $_SESSION['errors']['office']; ?></div>
                <?php endif; ?>
            </div>

            <button type="submit">Sign Up</button>
            <div class="login-link">
                Already have an account? <a href="../../pages/office/office-login.php">Login here</a>
            </div>
        </form>
    </div>
</body>

</html>