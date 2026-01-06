<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login</title>
    <link rel="shortcut icon" href="../../assets/images/sdo/sdo-logo-lipa.png" type="image/x-icon">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="../../styles/login.css">
</head>
<body>
    <div class="login-container">
        <div>
            <img src="../../assets/images/sdo/SDO-LOGO.png" alt="Login Illustration">
        </div>
        <div class="login-form">
            <h2>Student Login</h2>
            
            <!-- Error message moved to the top of the form -->
            <?php if (isset($_GET['message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_GET['message']); ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" action="../../process/login/stud-login-process.php" method="post">
                <div class="form-group">
                    <label for="sr-code">SR Code</label>
                    <input type="text" class="form-control" id="sr-code" name="sr_code" placeholder="SR Code" required>
                </div>

                <div class="form-group password-container">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Login</button>
                <div class="links">
                    <a href="/student/forgot-password">Forgot Username / Password?</a>
                    <a href="/student/signup">Create your Account &rarr;</a>
                </div>
            </form>
        </div>
    </div>

    
    
    

    
</body>
</html>
