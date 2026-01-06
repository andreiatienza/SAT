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
    <title>SDG 9 Indicator</title>
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted9.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg9.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="spinOffDataForm" enctype="multipart/form-data" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">9.2.1 Number of campus spin offs</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total Number of Spin-Offs with Some Campus Ownership -->
            <div class="input-group">
                <label for="spinOffsWithOwnership">Total number of spin-offs with some campus ownership:</label>
                <input type="number" id="spinOffsWithOwnership" name="spin_offs_with_ownership"
                    placeholder="Enter total spin-offs with campus ownership" min="0" >
            </div>

            <!-- Total Number of Spin-Offs Not Owned by the Campus -->
            <div class="input-group">
                <label for="spinOffsWithoutOwnership">Total number of spin-offs not owned by the campus:</label>
                <input type="number" id="spinOffsWithoutOwnership" name="spin_offs_without_ownership"
                    placeholder="Enter total spin-offs not owned by campus" min="0" >
            </div>

            <!-- Annual Net Income Generated from Spin-Offs -->
            <fieldset>
                <legend>Annual Net Income Generated From (if available):</legend>
            <div class="input-group">
                <label for="annualNetIncomeWithOwnership">Spin-offs (partially owned by campus):</label>
                <input type="number" id="annualNetIncomeWithOwnership" name="annual_net_income_with_ownership"
                    placeholder="Enter annual net income from campus-owned spin-offs" min="0">
            </div>
            <div class="input-group">
                <label for="annualNetIncomeWithoutOwnership">Spin-offs (not owned by the campus):</label>
                <input type="number" id="annualNetIncomeWithoutOwnership" name="annual_net_income_without_ownership"
                    placeholder="Enter annual net income from non-campus-owned spin-offs" min="0">
            </div>
            </fieldset>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">List and short description report of the spin offs</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <br>
            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
        
    <script src="../../../../../../javascript/sdg9_js/9.2.1.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>