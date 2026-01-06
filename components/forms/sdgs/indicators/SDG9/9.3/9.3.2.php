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
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg11.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted9.png" type="image/x-icon">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="academicStaffForm"  method="POST">

        <div class="research-form fade-in">
            <h2 class="header">9.3.2 Number of academic staff by subject area</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Academic Staff by Subject Area -->
            <div class="input-group">
                <label for="stemStaff">STEM:</label>
                <input type="number" id="stemStaff" name="stem_staff" placeholder="Enter number of STEM staff" min="0"
                    required>
            </div>
            <div class="input-group">
                <label for="medicineStaff">Medicine:</label>
                <input type="number" id="medicineStaff" name="medicine_staff"
                    placeholder="Enter number of Medicine staff" min="0" required>
            </div>
            <div class="input-group">
                <label for="artsHumanitiesStaff">Arts and Humanities/Social Sciences:</label>
                <input type="number" id="artsHumanitiesStaff" name="arts_humanities_staff"
                    placeholder="Enter number of Arts and Humanities/Social Sciences staff" min="0" required>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    
    <script src="../../../../../../javascript/sdg9_js/9.3.2.js"></script>

</body>

</html>