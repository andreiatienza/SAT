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
    <title>SDG 2 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg2.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted2.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <form method="POST">

        <div class="research-form">

            <h2 class="header">2.2.1 Total campus food waste</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
                <legend>Food Waste on Campus</legend>
            <div class="input-group">
                <label for="total-food-waste-campus-jan">January:</label>
                <input type="number" name="total_food_waste_campus_jan" id="total-food-waste-campus-jan"
                    placeholder="Enter total food waste for January (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-feb">February:</label>
                <input type="number" name="total_food_waste_campus_feb" id="total-food-waste-campus-feb"
                    placeholder="Enter total food waste for February (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-mar">March:</label>
                <input type="number" name="total_food_waste_campus_mar" id="total-food-waste-campus-mar"
                    placeholder="Enter total food waste for March (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-apr">April:</label>
                <input type="number" name="total_food_waste_campus_apr" id="total-food-waste-campus-apr"
                    placeholder="Enter total food waste for April (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-may">May:</label>
                <input type="number" name="total_food_waste_campus_may" id="total-food-waste-campus-may"
                    placeholder="Enter total food waste for May (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-jun">June:</label>
                <input type="number" name="total_food_waste_campus_jun" id="total-food-waste-campus-jun"
                    placeholder="Enter total food waste for June (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-jul">July:</label>
                <input type="number" name="total_food_waste_campus_jul" id="total-food-waste-campus-jul"
                    placeholder="Enter total food waste for July (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-aug">August:</label>
                <input type="number" name="total_food_waste_campus_aug" id="total-food-waste-campus-aug"
                    placeholder="Enter total food waste for August (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-sep">September:</label>
                <input type="number" name="total_food_waste_campus_sep" id="total-food-waste-campus-sep"
                    placeholder="Enter total food waste for September (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-oct">October:</label>
                <input type="number" name="total_food_waste_campus_oct" id="total-food-waste-campus-oct"
                    placeholder="Enter total food waste for October (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for="total-food-waste-campus-nov">November:</label>
                <input type="number" name="total_food_waste_campus_nov" id="total-food-waste-campus-nov"
                    placeholder="Enter total food waste for November (kg)" step="any" min="0" required>
            </div>

            <div class="input-group">
                <label for=" total-food-waste-campus-dec">December:</label>
                <input type="number" name="total_food_waste_campus_dec" id="total-food-wasx`te-campus-dec"
                    placeholder="Enter total food waste for December (kg)" step="any" min="0" required>
            </div>
            </fieldset>


            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg2_js/2.2.1.js"></script>
</body>

</html>