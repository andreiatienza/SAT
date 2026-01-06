<?php
session_start();

if (!isset($_SESSION['emp_card'])) {
    header('Location: /unauthorized');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/eis_css/eis_navbar.css">
    <link rel="shortcut icon" href="../../../assets/images/sdo/sdo-logo-lipa.ico" type="image/x-icon">
    <style>
        body{
            display:flex;
            flex-wrap: wrap;
        }
    </style>

</head>
<?php include '../../../components/navbar/eis_navbar.php';?>

<body>
    <?php include './emp_personal_info.php'; ?>
    <?php include './emp_educ_info.php'; ?>
    <?php include './emp_financial_info.php'; ?>
    <?php include './emp_medical_info.php'; ?>
    <?php include './emp_accessibility_info.php'; ?>
</body>
</html>