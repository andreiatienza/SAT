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
    <title>SDG 1 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg1.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted1.png" type="image/x-icon">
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
    <form method="POST">
        <div class="research-form fade-in">
            <h2 class="header">1.4.2 Local Start-up Financial Assistance</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
                
            <div class="input-group">
                <label for="total-startups-financial-assistance">Total number of start-ups provided with financial
                    assistance:</label>
                <input type="number" name="total_startups_financial_assistance" id="total-startups-financial-assistance"
                    min="0" required placeholder="Enter total start-ups">
            </div>
            <div class="input-group">
                <label for="total-amount-provided">Total amount provided:</label>
                <input type="number" name="total_amount_provided" id="total-amount-provided" min="0"
                    placeholder="Enter total amount">
            </div>
            <div class="input-group">
                <label for="fund-source">Fund source:</label>
                <select id="fund-source" name="fund_source">
                    <option value="" hidden selected>Select an option</option>
                    <option value="N/A">N/A</option>
                    <option value="Internally">Internally</option>
                    <option value="Externally funded">Externally funded</option>
                </select>
            </div>
            <div class="input-group">
                <label for="list-startups-financial-assistance">List of start-ups assisted financially (separated by
                    comma):</label>
                <textarea name="list_startups_financial_assistance" id="list-startups-financial-assistance" cols="30"
                    rows="5" placeholder="Enter list of start-ups"></textarea>
            </div>
            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular my-spin fa-paper-plane fa-1x"></i>
                Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg1_js/1.4.2.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>