<?php

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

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

    <form id="solarEnergyForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">7.3.3 Energy from renewable sources</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total solar electricity generated (monthly) -->
             <fieldset>
            <legend>Monthly generation of solar energy in the campus</legend>
            <div class="input-group">
                <label for="januarySolarGeneration">Solar Electricity Generated in January:</label>
                <input type="number" id="januarySolarGeneration" name="january_solar_generation"
                    placeholder="Enter solar generation for January in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="februarySolarGeneration">Solar Electricity Generated in February:</label>
                <input type="number" id="februarySolarGeneration" name="february_solar_generation"
                    placeholder="Enter solar generation for February in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="marchSolarGeneration">Solar Electricity Generated in March:</label>
                <input type="number" id="marchSolarGeneration" name="march_solar_generation"
                    placeholder="Enter solar generation for March in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="aprilSolarGeneration">Solar Electricity Generated in April:</label>
                <input type="number" id="aprilSolarGeneration" name="april_solar_generation"
                    placeholder="Enter solar generation for April in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="maySolarGeneration">Solar Electricity Generated in May:</label>
                <input type="number" id="maySolarGeneration" name="may_solar_generation"
                    placeholder="Enter solar generation for May in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="juneSolarGeneration">Solar Electricity Generated in June:</label>
                <input type="number" id="juneSolarGeneration" name="june_solar_generation"
                    placeholder="Enter solar generation for June in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="julySolarGeneration">Solar Electricity Generated in July:</label>
                <input type="number" id="julySolarGeneration" name="july_solar_generation"
                    placeholder="Enter solar generation for July in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="augustSolarGeneration">Solar Electricity Generated in August:</label>
                <input type="number" id="augustSolarGeneration" name="august_solar_generation"
                    placeholder="Enter solar generation for August in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="septemberSolarGeneration">Solar Electricity Generated in September:</label>
                <input type="number" id="septemberSolarGeneration" name="september_solar_generation"
                    placeholder="Enter solar generation for September in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="octoberSolarGeneration">Solar Electricity Generated in October:</label>
                <input type="number" id="octoberSolarGeneration" name="october_solar_generation"
                    placeholder="Enter solar generation for October in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="novemberSolarGeneration">Solar Electricity Generated in November:</label>
                <input type="number" id="novemberSolarGeneration" name="november_solar_generation"
                    placeholder="Enter solar generation for November in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="decemberSolarGeneration">Solar Electricity Generated in December:</label>
                <input type="number" id="decemberSolarGeneration" name="december_solar_generation"
                        placeholder="Enter solar generation for December in (kWh)" required>
                </div>
            </fieldset>

            <!-- Total solar electricity used (monthly) -->
            <fieldset>
            <legend>Monthly usage of solar energy in the campus</legend>
            <div class="input-group">
                <label for="januarySolarUsage">Solar Electricity Used in January:</label>
                <input type="number" id="januarySolarUsage" name="january_solar_usage"
                    placeholder="Enter solar usage for January in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="februarySolarUsage">Solar Electricity Used in February:</label>
                <input type="number" id="februarySolarUsage" name="february_solar_usage"
                    placeholder="Enter solar usage for February in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="marchSolarUsage">Solar Electricity Used in March:</label>
                <input type="number" id="marchSolarUsage" name="march_solar_usage"
                    placeholder="Enter solar usage for March in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="aprilSolarUsage">Solar Electricity Used in April:</label>
                <input type="number" id="aprilSolarUsage" name="april_solar_usage"
                    placeholder="Enter solar usage for April in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="maySolarUsage">Solar Electricity Used in May:</label>
                <input type="number" id="maySolarUsage" name="may_solar_usage" placeholder="Enter solar usage for May in (kWh)"
                    required>
            </div>
            <div class="input-group">
                <label for="juneSolarUsage">Solar Electricity Used in June:</label>
                <input type="number" id="juneSolarUsage" name="june_solar_usage"
                    placeholder="Enter solar usage for June in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="julySolarUsage">Solar Electricity Used in July:</label>
                <input type="number" id="julySolarUsage" name="july_solar_usage"
                    placeholder="Enter solar usage for July in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="augustSolarUsage">Solar Electricity Used in August:</label>
                <input type="number" id="augustSolarUsage" name="august_solar_usage"
                    placeholder="Enter solar usage for August in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="septemberSolarUsage">Solar Electricity Used in September:</label>
                <input type="number" id="septemberSolarUsage" name="september_solar_usage"
                    placeholder="Enter solar usage for September in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="octoberSolarUsage">Solar Electricity Used in October:</label>
                <input type="number" id="octoberSolarUsage" name="october_solar_usage"
                    placeholder="Enter solar usage for October in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="novemberSolarUsage">Solar Electricity Used in November:</label>
                <input type="number" id="novemberSolarUsage" name="november_solar_usage"
                    placeholder="Enter solar usage for November in (kWh)" required>
            </div>
            <div class="input-group">
                <label for="decemberSolarUsage">Solar Electricity Used in December:</label>
                <input type="number" id="decemberSolarUsage" name="december_solar_usage"
                        placeholder="Enter solar usage for December in (kWh)" required>
                </div>
            </fieldset>

            <!-- Energy source percentages -->
            <div class="input-group">
                <label for="nonRenewableEnergyPercentage">Percentage of total energy used by the campus was generated
                    from
                    nonrenewable sources:</label>
                <input type="number" id="nonRenewableEnergyPercentage" name="non_renewable_energy_percentage"
                    placeholder="Enter percentage" required>
            </div>
            <div class="input-group">
                <label for="renewableEnergyPercentage">Percentage of total energy used by the campus was generated from
                    renewable sources:</label>
                <input type="number" id="renewableEnergyPercentage" name="renewable_energy_percentage"
                    placeholder="Enter percentage" required>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

        <script src="../../../../../../javascript/sdg7_js/7.3.3.js"></script>
</body>

</html>