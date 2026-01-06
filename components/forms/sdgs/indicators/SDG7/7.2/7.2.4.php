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
    <title>SDG 7 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg7.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted7.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="energyConsumptionForm" method="POST">

        <div class="research-form fade-in">
            
            <h2 class="header">7.2.4 Plan to Reduce Energy Consumption</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total energy consumption last year -->
            <div class="input-group">
                <label for="lastYearConsumption">Total energy consumption last year (kWh):</label>
                <input type="number" id="lastYearConsumption" name="last_year_consumption" placeholder="Enter last year's consumption" min="0" required>
            </div>

            <!-- Total energy consumption of the current year -->
            <div class="input-group">
                <label for="currentYearConsumption">Total energy consumption of the current year (kWh):</label>
                <input type="number" id="currentYearConsumption" name="current_year_consumption" placeholder="Enter current year's consumption" min="0" required>
            </div>
            
            <div class="input-group">
                <label for="energyConsumption">Percent of energy consumption higher/ lower than the previous year:</label>
                <input type="number" id="energyConsumption" name="percent_consumption" placeholder="Enter percent of energy consumption" min="0" required>
            </div>
            
            <div class="input-group">
                <label for="targetConsumption">Target energy consumption reduction in the following year:</label>
                <input type="number" id="targetConsumption" name="target_consumption" placeholder="Enter percent target of energy consumption" min="0" required>
            </div>
            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg7_js/7.2.4.js"></script>
</body>

</html>