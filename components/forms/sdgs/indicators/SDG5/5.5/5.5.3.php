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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>

    <form id="graduateFieldInformationForm" method="POST">

        <div class="research-form">
            
            <h2 class="header">5.5.3 Number of graduates by broad subject areas</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            
            <!-- Total Graduates in STEM Section -->
            <div class="input-group">
                <label for="maleSTEMGraduates">Male graduates in STEM:</label>
                <input type="number" id="maleSTEMGraduates" name="male_stem_graduates"
                    placeholder="Enter number of male STEM graduates" min="0" required>
            </div>
            
            <div class="input-group">
                <label for="femaleSTEMGraduates">Female graduates in STEM:</label>
                <input type="number" id="femaleSTEMGraduates" name="female_stem_graduates"
                    placeholder="Enter number of female STEM graduates" min="0" required>
            </div>
            <!-- Total Graduates in Medicine Section -->
            <div class="input-group">
                <label for="maleMedicineGraduates">Male graduates in Medicine:</label>
                <input type="number" id="maleMedicineGraduates" name="male_medicine_graduates"
                    placeholder="Enter number of male Medicine graduates" min="0" required>
            </div>
            
            <div class="input-group">
                <label for="femaleMedicineGraduates">Female graduates in Medicine:</label>
                <input type="number" id="femaleMedicineGraduates" name="female_medicine_graduates"
                    placeholder="Enter number of female Medicine graduates" min="0" required>
            </div>
            <!-- Total Graduates in Arts and Humanities/Social Sciences Section -->
            <div class="input-group">
                <label for="maleArtsGraduates">Male graduates in Arts and Humanities/Social Sciences:</label>
                <input type="number" id="maleArtsGraduates" name="male_arts_graduates"
                    placeholder="Enter number of male Arts graduates" min="0" required>
            </div>
            
            <div class="input-group">
                <label for="femaleArtsGraduates">Female graduates in Arts and Humanities/Social Sciences:</label>
                <input type="number" id="femaleArtsGraduates" name="female_arts_graduates"
                    placeholder="Enter number of female Arts graduates" min="0" required>
            </div>
            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    
    <script src="../../../../../../javascript/sdg5_js/5.5.3.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>