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

    <form id="libraryVisitorForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">11.3.2 Public access to libraries</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <div class="input-group">
                <label for="maleInternal">Total number of Male internal stakeholders:</label>
                <input type="number" id="maleInternal" name="male_internal"
                    placeholder="Enter number of male internal stakeholders" min="0">
            </div>
            <div class="input-group">
                <label for="femaleInternal">Total number of Female internal stakeholders:</label>
                <input type="number" id="femaleInternal" name="female_internal"
                    placeholder="Enter number of female internal stakeholders" min="0">
            </div>

            <div class="input-group">
                <label for="maleGuests">Total number of Male visitors/guests:</label>
                <input type="number" id="maleGuests" name="male_guests" placeholder="Enter number of male guests"
                    min="0">
            </div>
            <div class="input-group">
                <label for="femaleGuests">Total number of Female visitors/guests:</label>
                <input type="number" id="femaleGuests" name="female_guests" placeholder="Enter number of female guests"
                    min="0">
            </div>
            <!-- Total number of books/publications borrowed by internal stakeholders -->
            <div class="input-group">
                <label for="borrowedByInternal">Total number of books/publications borrowed by internal stakeholders
                    (per month):</label>
                <input type="number" id="borrowedByInternal" name="borrowed_by_internal"
                    placeholder="Enter number of books borrowed by internal stakeholders" min="0">
            </div>

            <!-- Total number of books/publications borrowed by guests -->
            <div class="input-group">
                <label for="borrowedByGuests">Total number of books/publications borrowed by guests (per month):</label>
                <input type="number" id="borrowedByGuests" name="borrowed_by_guests"
                    placeholder="Enter number of books borrowed by guests" min="0">
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg11_js/11.3.2.js"></script>

</body>

</html>