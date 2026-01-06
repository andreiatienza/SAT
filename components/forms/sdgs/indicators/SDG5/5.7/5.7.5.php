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
    <title>SDG 5 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg5.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted5.png" type="image/x-icon">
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

    <form id="vawcCasesForm" method="POST">

        <div class="research-form fade-in">

            <h2 class="header">5.7.5 Reports on VAWC cases</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total Number of Filed Cases -->
            <div class="input-group">
                <label for="totalFiledVAWCCases">Total number of filed VAWC cases:</label>
                <input type="number" id="totalFiledVAWCCases" name="total_filed_vawc_cases"
                    placeholder="Enter total cases" min="0">
            </div>

            <!-- Total Number of Resolved Cases -->
            <div class="input-group">
                <label for="totalResolvedVAWCCases">Total number of resolved VAWC cases:</label>
                <input type="number" id="totalResolvedVAWCCases" name="total_resolved_vawc_cases"
                    placeholder="Enter total resolved cases" min="0">
            </div>

            <!-- Percentage Calculation -->
            <div class="input-group">
                <label for="percentageResolvedVAWCCases">Percentage of VAWC cases resolved:</label>
                <input type="number" id="percentageResolvedVAWCCases" name="percentage_resolved_vawc_cases"
                    placeholder="Enter percentage" min="0" max="100">
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg5_js/5.7.5.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>