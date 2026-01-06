<?php
error_reporting(E_ALL);
ini_set('display_errors', 1); // Disable display of errors on the page
ini_set('log_errors', 1); // Enable error logging

// Set the path to your log file
ini_set('error_log', __DIR__ . '/error_log.txt'); // Adjust the path as needed
session_start();
if (!isset($_SESSION['sr_code'])) {
    header('Location: /unauthorized');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/navbar.css">
    <link rel="shortcut icon" href="../../../assets/images/sdo/sdo-logo-lipa.ico" type="image/x-icon">
    <style>
        body {
            display: flex;
            flex-wrap: wrap;
        }
        @media (max-width: 1055px) {
            body {
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <?php
    include '../../../components/navbar/sis_navbar.php';
    include './personal_info.php';
    include './educ_info.php';
    include './financial_info.php';
    include './medical_info.php';
    include './accessibility_info.php';
    ?>
    
</body>
</html>