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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="energyUsageForm"  method="POST">

        <div class="research-form fade-in">
            
            <h2 class="header">7.3.1 Total energy used</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
                <legend>Monthly usage of energy in the campus (kWh)</legend>
                <!-- Total energy used in the campus (monthly) -->
                <div class="input-group">
                    <label for="januaryEnergyUsed">Total energy used in January:</label>
                <input type="number" id="januaryEnergyUsed" name="january_energy_used" placeholder="Enter energy used in January" min="0" required>
            </div>
            <div class="input-group">
                    <label for="februaryEnergyUsed">Total energy used in February:</label>
                    <input type="number" id="februaryEnergyUsed" name="february_energy_used" placeholder="Enter energy used in February" min="0" required>
                </div>
                <div class="input-group">
                    <label for="marchEnergyUsed">Total energy used in March:</label>
                <input type="number" id="marchEnergyUsed" name="march_energy_used" placeholder="Enter energy used in March" min="0" required>
            </div>
            <div class="input-group">
                    <label for="aprilEnergyUsed">Total energy used in April:</label>
                    <input type="number" id="aprilEnergyUsed" name="april_energy_used" placeholder="Enter energy used in April" min="0" required>
                </div>
                <div class="input-group">
                    <label for="mayEnergyUsed">Total energy used in May:</label>
                <input type="number" id="mayEnergyUsed" name="may_energy_used" placeholder="Enter energy used in May" min="0" required>
            </div>
            <div class="input-group">
                    <label for="juneEnergyUsed">Total energy used in June:</label>
                <input type="number" id="juneEnergyUsed" name="june_energy_used" placeholder="Enter energy used in June" min="0" required>
            </div>
            <div class="input-group">
                    <label for="julyEnergyUsed">Total energy used in July:</label>
                <input type="number" id="julyEnergyUsed" name="july_energy_used" placeholder="Enter energy used in July" min="0" required>
            </div>
            <div class="input-group">
                <label for="augustEnergyUsed">Total energy used in August:</label>
                <input type="number" id="augustEnergyUsed" name="august_energy_used" placeholder="Enter energy used in August" min="0" required>
            </div>
            <div class="input-group">
                <label for="septemberEnergyUsed">Total energy used in September:</label>
                <input type="number" id="septemberEnergyUsed" name="september_energy_used" placeholder="Enter energy used in September" min="0" required>
            </div>
            <div class="input-group">
                <label for="octoberEnergyUsed">Total energy used in October:</label>
                <input type="number" id="octoberEnergyUsed" name="october_energy_used" placeholder="Enter energy used in October" min="0" required>
            </div>
            <div class="input-group">
                <label for="novemberEnergyUsed">Total energy used in November:</label>
                <input type="number" id="novemberEnergyUsed" name="november_energy_used" placeholder="Enter energy used in November" min="0" required>
            </div>
            <div class="input-group">
                    <label for="decemberEnergyUsed">Total energy used in December:</label>
                    <input type="number" id="decemberEnergyUsed" name="december_energy_used" placeholder="Enter energy used in December" min="0" required>
                </div>
            </fieldset>

            <br>
             <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
            <script src="../../../../../../javascript/sdg7_js/7.3.1.js"></script>
</body>

</html>