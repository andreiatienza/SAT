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
    <title>SDG 13 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg13.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted13.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

</head>

<body>

    <form id="lowCarbonEnergyForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">13.2.1 Low carbon energy tracking and usage</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Monthly Energy Generation -->
            <fieldset>
            <legend>Monthly Energy Generation (kWh)</legend>
            <div class="input-group">
                <label for="januaryEnergy">Energy generated from low-carbon sources (January):</label>
                <input type="number" id="januaryEnergy" name="jan_energy" placeholder="Enter energy for January" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="februaryEnergy">Energy generated from low-carbon sources (February):</label>
                <input type="number" id="februaryEnergy" name="feb_energy" placeholder="Enter energy for February"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="marEnergy">Energy generated from low-carbon sources (March):</label>
                <input type="number" id="marEnergy" name="mar_energy" placeholder="Enter energy for March" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="aprEnergy">Energy generated from low-carbon sources (April):</label>
                <input type="number" id="aprEnergy" name="apr_energy" placeholder="Enter energy for April" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="mayEnergy">Energy generated from low-carbon sources (May):</label>
                <input type="number" id="mayEnergy" name="may_energy" placeholder="Enter energy for May" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="junEnergy">Energy generated from low-carbon sources (June):</label>
                <input type="number" id="junEnergy" name="jun_energy" placeholder="Enter energy for June" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="julEnergy">Energy generated from low-carbon sources (July):</label>
                <input type="number" id="julEnergy" name="jul_energy" placeholder="Enter energy for July" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="augEnergy">Energy generated from low-carbon sources (August):</label>
                <input type="number" id="augEnergy" name="aug_energy" placeholder="Enter energy for August" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="sepEnergy">Energy generated from low-carbon sources (September):</label>
                <input type="number" id="sepEnergy" name="sep_energy" placeholder="Enter energy for September" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="octEnergy">Energy generated from low-carbon sources (October):</label>
                <input type="number" id="octEnergy" name="oct_energy" placeholder="Enter energy for October" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="novEnergy">Energy generated from low-carbon sources (November):</label>
                <input type="number" id="novEnergy" name="nov_energy" placeholder="Enter energy for November" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="decEnergy">Energy generated from low-carbon sources (December):</label>
                <input type="number" id="decEnergy" name="dec_energy" placeholder="Enter energy for December" min="0"
                    required>
            </div>
            </fieldset>

            <!-- Monthly Energy Utilization --> 
            <fieldset>
            <legend>Monthly Energy Utilization (kWh)</legend>
            <div class="input-group">
                <label for="janUtilization">Low carbon energy utilization (January):</label>
                <input type="number" id="janUtilization" name="jan_util" placeholder="Enter utilization for January"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="febUtilization">Low carbon energy utilization (February):</label>
                <input type="number" id="febUtilization" name="feb_util" placeholder="Enter utilization for February"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="marUtilization">Low carbon energy utilization (March):</label>
                <input type="number" id="marchUtilization" name="mar_util" placeholder="Enter utilization for March"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="aprUtilization">Low carbon energy utilization (April):</label>
                <input type="number" id="aprUtilization" name="apr_util" placeholder="Enter utilization for April"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="mayUtilization">Low carbon energy utilization (May):</label>
                <input type="number" id="mayUtilization" name="may_util" placeholder="Enter utilization for May" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="junUtilization">Low carbon energy utilization (June):</label>
                <input type="number" id="junUtilization" name="jun_util" placeholder="Enter utilization for June"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="julUtilization">Low carbon energy utilization (July):</label>
                <input type="number" id="julUtilization" name="jul_util" placeholder="Enter utilization for July"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="augUtilization">Low carbon energy utilization (August):</label>
                <input type="number" id="augUtilization" name="aug_util" placeholder="Enter utilization for August"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="sepUtilization">Low carbon energy utilization (September):</label>
                <input type="number" id="sepUtilization" name="sep_util" placeholder="Enter utilization for September"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="octUtilization">Low carbon energy utilization (October):</label>
                <input type="number" id="octUtilization" name="oct_util" placeholder="Enter utilization for October"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="novUtilization">Low carbon energy utilization (November):</label>
                <input type="number" id="novUtilization" name="nov_util" placeholder="Enter utilization for November"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="decUtilization">Low carbon energy utilization (December):</label>
                <input type="number" id="decUtilization" name="dec_util" placeholder="Enter utilization for December"
                    min="0" required>
            </div>
            </fieldset>

            <div class="input-group">
                <label for="totalConsumption">Total equivalent amount of consumption (in Php):</label>
                <input type="number" id="totalConsumption" name="total_consumption"
                    placeholder="Enter total consumption" min="0" required>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    <script src="../../../../../../javascript/sdg13_js/13.2.1.js"></script>
</body>

</html>