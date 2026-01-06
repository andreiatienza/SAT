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

    <form id="electricityConsumptionForm" method="POST">

        <div class="research-form fade-in">
            
            <h2 class="header">7.3.2.1 (Electricity Consumption)</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
                <legend>Monthly electricity consumption (kWh)</legend>
                <!-- Electricity consumption in kWh (monthly) -->
                <div class="input-group">
                    <label for="januaryElectricity">Electricity Consumption in January:</label>
                <input type="number" id="januaryElectricity" name="january_electricity"
                    placeholder="Enter electricity consumption in January" min="0">
            </div>
            <div class="input-group">
                <label for="februaryElectricity">Electricity Consumption in February:</label>
                <input type="number" id="februaryElectricity" name="february_electricity"
                    placeholder="Enter electricity consumption in February" min="0">
            </div>
            <div class="input-group">
                <label for="marchElectricity">Electricity Consumption in March:</label>
                <input type="number" id="marchElectricity" name="march_electricity"
                    placeholder="Enter electricity consumption in March" min="0">
            </div>
            <div class="input-group">
                <label for="aprilElectricity">Electricity Consumption in April:</label>
                <input type="number" id="aprilElectricity" name="april_electricity"
                    placeholder="Enter electricity consumption in April" min="0">
            </div>
            <div class="input-group">
                <label for="mayElectricity">Electricity Consumption in May:</label>
                <input type="number" id="mayElectricity" name="may_electricity"
                    placeholder="Enter electricity consumption in May" min="0">
            </div>
            <div class="input-group">
                <label for="juneElectricity">Electricity Consumption in June:</label>
                <input type="number" id="juneElectricity" name="june_electricity"
                    placeholder="Enter electricity consumption in June" min="0">
            </div>
            <div class="input-group">
                <label for="julyElectricity">Electricity Consumption in July:</label>
                <input type="number" id="julyElectricity" name="july_electricity"
                    placeholder="Enter electricity consumption in July" min="0">
            </div>
            <div class="input-group">
                <label for="augustElectricity">Electricity Consumption in August:</label>
                <input type="number" id="augustElectricity" name="august_electricity"
                    placeholder="Enter electricity consumption in August" min="0">
            </div>
            <div class="input-group">
                <label for="septemberElectricity">Electricity Consumption in September:</label>
                <input type="number" id="septemberElectricity" name="september_electricity"
                    placeholder="Enter electricity consumption in September" min="0">
            </div>
            <div class="input-group">
                <label for="octoberElectricity">Electricity Consumption in October:</label>
                <input type="number" id="octoberElectricity" name="october_electricity"
                    placeholder="Enter electricity consumption in October" min="0">
            </div>
            <div class="input-group">
                <label for="novemberElectricity">Electricity Consumption in November:</label>
                <input type="number" id="novemberElectricity" name="november_electricity"
                    placeholder="Enter electricity consumption in November" min="0">
            </div>
            <div class="input-group">
                <label for="decemberElectricity">Electricity Consumption in December:</label>
                <input type="number" id="decemberElectricity" name="december_electricity"
                    placeholder="Enter electricity consumption in December" min="0">
            </div>
            
            <div class="input-group">
                <label for="energyConsumption">Percentage of total energy consumption:</label>
                <input type="number" id="energyConsumption" name="energy_consumption"
                    placeholder="Enter percentage of electricity consumption" min="0">
            </div>
            </fieldset>

            <fieldset>
                <legend>Electricity consumption per capita (kWh)</legend>
                <!-- Electricity consumption per capita -->
                <div class="input-group">
                <label for="electricityConsumptionPerCapitaMonth">Electricity consumption per capita (month):</label>
                <input type="number" id="electricityConsumptionPerCapitaMonth"
                    name="electricity_consumption_per_capita_month" placeholder="Enter monthly consumption per capita"
                    min="0">
            </div>

            <div class="input-group">
                <label for="electricityConsumptionPerCapitaAnnum">Electricity consumption per capita (annum):</label>
                <input type="number" id="electricityConsumptionPerCapitaAnnum"
                    name="electricity_consumption_per_capita_annum" placeholder="Enter annual consumption per capita"
                    min="0">
                </div>
            </fieldset>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
    
    <script src="../../../../../../javascript/sdg7_js/7.3.2.1.js"></script>

</body>

</html>