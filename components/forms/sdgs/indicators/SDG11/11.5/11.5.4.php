<?php
session_start();

if (!isset($_SESSION['office_role'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require '../../../../../../process/function/year_dropdown.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 11 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg11.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted11.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="flexibleWorkArrangementsForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">11.5.4 Proportion of employees that practice remote working</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of employees practicing flexible work arrangements -->
            <div class="input-group">
                <label for="maleFlexibleEmployees">Number of male employees that practice flexible work
                    arrangements:</label>
                <input type="number" id="maleFlexibleEmployees" name="male_flexible_employees"
                    placeholder="Enter number of males" min="0">
            </div>
            <div class="input-group">
                <label for="femaleFlexibleEmployees">Number of female employees that practice flexible work
                    arrangements:</label>
                <input type="number" id="femaleFlexibleEmployees" name="female_flexible_employees"
                    placeholder="Enter number of females" min="0">
            </div>

            <!-- Total number of employees working remotely -->
            
            <div class="input-group">
                <label for="maleRemoteEmployees">Number of male remote employees:</label>
                <input type="number" id="maleRemoteEmployees" name="male_remote_employees"
                    placeholder="Enter number of males" min="0">
            </div>
            <div class="input-group">
                <label for="femaleRemoteEmployees">Number of female remote employees:</label>
                <input type="number" id="femaleRemoteEmployees" name="female_remote_employees"
                    placeholder="Enter number of females" min="0">
            </div>

            <!-- Total number of employees practicing condensed working week -->
            <div class="input-group">
                <label for="maleCondensedWeekEmployees">Number of male employees that practice condensed working
                    week:</label>
                <input type="number" id="maleCondensedWeekEmployees" name="male_condensed_week_employees"
                    placeholder="Enter number of males" min="0">
            </div>
            <div class="input-group">
                <label for="femaleCondensedWeekEmployees">Number of female employees that practice condensed working
                    week:</label>
                <input type="number" id="femaleCondensedWeekEmployees" name="female_condensed_week_employees"
                    placeholder="Enter number of females" min="0">
            </div>

            <!-- Percentage of employee population practicing sustainable working arrangements -->
            <div class="input-group">
                <label for="sustainableWorkPercentage">Percentage of the employee population practicing sustainable
                    working arrangements:</label>
                <input type="number" id="sustainableWorkPercentage" name="sustainable_work_percentage"
                    placeholder="Enter percentage" min="0" max="100">
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg11_js/11.5.4.js"></script>
</body>

</html>