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
    <title>SDG 12 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg12.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted12.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="procurementCostsForm" action="" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">12.5.1 Campus Procurement</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Common-Use Supplies and Equipment (CSE) -->
            <div class="input-group">
                <label for="cseAmount">Total amount incurred in the procurement of Common-Use Supplies and Equipment
                    (CSE):</label>
                <input type="number" id="cseAmount" name="cseAmount" placeholder="Enter amount for CSE" min="0">
            </div>

            <!-- Non-CSE Goods -->
            <div class="input-group">
                <label for="nonCseAmount">Total amount incurred in the procurement of Non-CSE Goods:</label>
                <input type="number" id="nonCseAmount" name="nonCseAmount" placeholder="Enter amount for Non-CSE Goods"
                    min="0">
            </div>

            <!-- Infrastructure Projects -->
            <div class="input-group">
                <label for="infrastructureAmount">Total amount incurred in the procurement of Infrastructure
                    Projects:</label>
                <input type="number" id="infrastructureAmount" name="infrastructureAmount"
                    placeholder="Enter amount for Infrastructure Projects" min="0">
            </div>

            <!-- Services -->
            <div class="input-group">
                <label for="servicesAmount">Total amount incurred in the procurement of Services:</label>
                <input type="number" id="servicesAmount" name="servicesAmount" placeholder="Enter amount for Services"
                    min="0">
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

  <script src="../../../../../../javascript/sdg12_js/12.5.1.js"></script>
</body>

</html>