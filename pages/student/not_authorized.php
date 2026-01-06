<?php
session_start();
session_unset();
session_destroy();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unathorized Access</title>
    <link rel="stylesheet" href="../../styles/unathorized.css">
</head>

<body>
    <div class="container">
        <h1>Not Authorized.</h1>
        <p>
            You are not authorized to view the requested page. You can go back to login
            <a href="../../pages/student/student-login.php">here</a>
        </p>
    </div>
</body>

</html>