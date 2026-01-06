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
    <title>SDG 8 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg8.css">
        <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted8.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="campusBudgetForm" method="POST" enctype="multipart/form-data">

        <div class="research-form fade-in">
            <h2 class="header">8.3.2 Campus expenditure</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Approved Campus Total Budget -->
            <div class="input-group">
                <label for="approvedBudget">Approved campus total budget:</label>
                <input type="number" id="approvedBudget" name="approved_budget" placeholder="Enter approved budget"
                    min="0" required>
            </div>

            <!-- Total Campus Expenditure -->
            <div class="input-group">
                <label for="totalExpenditure">Total campus expenditure:</label>
                <input type="number" id="totalExpenditure" name="total_expenditure"
                    placeholder="Enter total expenditure" min="0" required>
            </div>

            <fieldset>
                <legend>Breakdown</legend>
            <!-- Personnel Services -->
            <div class="input-group">
                <label for="personnelServices">Personnel services:</label>
                <input type="number" id="personnelServices" name="personnel_services"
                    placeholder="Enter personnel services expenditure" min="0" required>
            </div>

            <!-- MOOE -->
            <div class="input-group">
                <label for="mooe">MOOE:</label>
                <input type="number" id="mooe" name="mooe" placeholder="Enter MOOE expenditure" min="0" required>
            </div>

            <!-- Capital Expenditure -->
            <div class="input-group">
                <label for="capitalExpenditure">Capital expenditure:</label>
                <input type="number" id="capitalExpenditure" name="capital_expenditure"
                    placeholder="Enter capital expenditure" min="0" required>
            </div>
            </fieldset>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Budget Expenditure Report</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <br><br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
        
    <script src="../../../../../../javascript/sdg8_js/8.3.2.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>