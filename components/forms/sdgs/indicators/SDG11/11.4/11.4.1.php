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
    <title>SDG 11 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg11.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted11.png" type="image/x-icon">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="artsHeritageExpenditureForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">11.4.1 Arts and heritage expenditure</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total campus expenditure on arts and heritage -->
            <div class="input-group">
                <label for="totalExpenditure">Total campus expenditure on arts and heritage (per annum):</label>
                <input type="number" id="totalExpenditure" name="total_expenditure" placeholder="Enter total expenditure"
                    min="0" required>
            </div>

            <!-- Percentage of budget utilized -->
            <div class="input-group">
                <label for="budgetUtilizedPercentage">Percentage of total allocated budget utilized:</label>
                <input type="number" id="budgetUtilizedPercentage" name="budget_utilized_percentage"
                    placeholder="Enter percentage utilized" min="0" max="100" required>
            </div>

            <!-- Percentage of total campus expenditure allotted -->
            <div class="input-group">
                <label for="expenditureAllottedPercentage">Percentage of total campus expenditure allotted to arts and
                    heritage:</label>
                <input type="number" id="expenditureAllottedPercentage" name="expenditure_allotted_percentage"
                    placeholder="Enter percentage allotted" min="0" max="100" required>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    
     <script src="../../../../../../javascript/sdg11_js/11.4.1.js"></script>

</body>

</html>