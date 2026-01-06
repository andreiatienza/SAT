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
    <title>SDG 6 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg6.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted6.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="waterConsumptionPerCapitaForm" method="POST">

        <div class="research-form fade-in">

            <h2 class="header">6.2.2 Water Consumption Per Capita</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Water Consumption per Capita (Month) -->
            <div class="input-group">
                <label for="monthlyWaterConsumptionPerCapita">Water consumption per capita (month):</label>
                <input type="number" id="monthlyWaterConsumptionPerCapita" name="monthly_water_consumption_per_capita"
                    placeholder="Enter monthly water consumption per capita" step="any" min="0">
            </div>

            <!-- Water Consumption per Capita (Annum) -->
            <div class="input-group">
                <label for="annualWaterConsumptionPerCapita">Water consumption per capita (annum/year):</label>
                <input type="number" id="annualWaterConsumptionPerCapita" name="annual_water_consumption_per_capita"
                    placeholder="Enter annual water consumption per capita" step="any" min="0">
            </div>

            <!-- Water Consumption per Capita (Day) -->
            <div class="input-group">
                <label for="dailyWaterConsumptionPerCapita">Water consumption per capita (day):</label>
                <input type="number" id="dailyWaterConsumptionPerCapita" name="daily_water_consumption_per_capita"
                    placeholder="Enter daily water consumption per capita" step="any" min="0">
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg6_js/6.2.2.js"></script>
</body>

</html>
