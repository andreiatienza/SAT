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

    <form id="culturalVisitorForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">11.3.1 Public access to buildings</h2>
            
              <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of buildings/monuments or landscapes of cultural significance -->
            <div class="input-group">
                <label for="culturalSignificance">Total number of buildings/monuments or landscapes of cultural
                    significance:</label>
                <input type="number" id="culturalSignificance" name="cultural_significance"
                    placeholder="Enter total number" min="0">
            </div>

            <!-- Gender breakdown of visitors -->
            <div class="input-group">
                <label for="maleVisitors">Total number of male visitors/guests:</label>
                <input type="number" id="maleVisitors" name="male_visitors" placeholder="Enter number of male visitors"
                    min="0">
            </div>
            <div class="input-group">
                <label for="femaleVisitors">Total number of female visitors/guests:</label>
                <input type="number" id="femaleVisitors" name="female_visitors"
                    placeholder="Enter number of female visitors" min="0">
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg11_js/11.3.1.js"></script>
</body>

</html>