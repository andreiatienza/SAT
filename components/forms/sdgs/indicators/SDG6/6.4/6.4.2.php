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
    <title>6.4.2 Water reuse measurement</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg6.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted6.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</head>

<body>

    <form id="treatedWastewaterForm" method="POST">

        <div class="research-form fade-in">

            <h2 class="header">6.4.2 Water reuse measurement</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Monthly volumes -->
            <fieldset>
                <legend>Monthly volume of treated wastewater being reused (in cubic meters (m<sup>3</sup>))</legend>
                <div class="input-group">
                    <label for="januaryVolume">Volume of treated wastewater being reused in January:</label>
                <input type="number" id="januaryVolume" name="january_volume" placeholder="Enter volume for January"
                    min="0" required>
                </div>
                <div class="input-group">
                    <label for="februaryVolume">Volume of treated wastewater being reused in February:</label>
                    <input type="number" id="februaryVolume" name="february_volume" placeholder="Enter volume for February"
                        min="0" required>
            </div>
            <div class="input-group">
                <label for="marchVolume">Volume of treated wastewater being reused in March:</label>
                <input type="number" id="marchVolume" name="march_volume" placeholder="Enter volume for March" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="aprilVolume">Volume of treated wastewater being reused in April:</label>
                <input type="number" id="aprilVolume" name="april_volume" placeholder="Enter volume for April" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="mayVolume">Volume of treated wastewater being reused in May:</label>
                <input type="number" id="mayVolume" name="may_volume" placeholder="Enter volume for May" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="juneVolume">Volume of treated wastewater being reused in June:</label>
                <input type="number" id="juneVolume" name="june_volume" placeholder="Enter volume for June" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="julyVolume">Volume of treated wastewater being reused in July:</label>
                <input type="number" id="julyVolume" name="july_volume" placeholder="Enter volume for July" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="augustVolume">Volume of treated wastewater being reused in August:</label>
                <input type="number" id="augustVolume" name="august_volume" placeholder="Enter volume for August"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="septemberVolume">Volume of treated wastewater being reused in September:</label>
                <input type="number" id="septemberVolume" name="september_volume"
                    placeholder="Enter volume for September" min="0" required>
            </div>
            <div class="input-group">
                <label for="octoberVolume">Volume of treated wastewater being reused in October:</label>
                <input type="number" id="octoberVolume" name="october_volume" placeholder="Enter volume for October"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="novemberVolume">Volume of treated wastewater being reused in November:</label>
                <input type="number" id="novemberVolume" name="november_volume" placeholder="Enter volume for November"
                    min="0" required>
            </div>
            <div class="input-group">
                <label for="decemberVolume">Volume of treated wastewater being reused in December:</label>
                <input type="number" id="decemberVolume" name="december_volume" placeholder="Enter volume for December"
                    min="0" required>
                </div>
            </fieldset>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg6_js/6.4.2.js"></script>
</body>

</html>