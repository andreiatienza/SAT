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
    <title>SDG 4 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg4.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted4.png" type="image/x-icon">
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

    <form id="letPassersForm" method="POST">

        <div class="research-form fade-in">

            <h2 class="header">4.2.2 Proportion of Graduates with Teaching Qualifications to Teach at Primary Level</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
            <legend>Total LET Passers:</legend>
            <div class="input-group">
                <label for="letPassersMale" id="labelLetPassersMale">Total number of male LET passers:</label>
                <input type="number" id="letPassersMale" name="let_passers_male"
                    placeholder="Enter number of male LET passers" min="0" required>
            </div>

            <div class="input-group">
                <label for="letPassersFemale" id="labelLetPassersFemale">Total number of female LET passers:</label>
                <input type="number" id="letPassersFemale" name="let_passers_female"
                    placeholder="Enter number of female LET passers" min="0" required>
            </div>
            </fieldset>

            <fieldset>
            <legend>Program-Specific LET Passers:</legend>
            <div class="input-group">
                <label for="bsedPassersMale" id="labelBsedPassersMale">Total number of male BSED LET passers:</label>
                <input type="number" id="bsedPassersMale" name="bsed_passers_male"
                    placeholder="Enter number of male BSED LET passers" min="0" required>
            </div>

            <div class="input-group">
                <label for="bsedPassersFemale" id="labelBsedPassersFemale">Total number of female BSED LET passers:</label>
                <input type="number" id="bsedPassersFemale" name="bsed_passers_female"
                    placeholder="Enter number of female BSED LET passers" min="0" required>
            </div>
            <br>

            <div class="input-group">
                <label for="beedPassersMale" id="labelBeedPassersMale">Total number of male BEED LET passers:</label>
                <input type="number" id="beedPassersMale" name="beed_passers_male"
                    placeholder="Enter number of male BEED LET passers" min="0" required>
            </div>

            <div class="input-group">
                <label for="beedPassersFemale" id="labelBeedPassersFemale">Total number of female BEED LET passers:</label>
                <input type="number" id="beedPassersFemale" name="beed_passers_female"
                    placeholder="Enter number of female BEED LET passers" min="0" required>
            </div>
            <br>

            <div class="input-group">
                <label for="bpedPassersMale" id="labelBpedPassersMale">Total number of male BPED LET passers:</label>
                <input type="number" id="bpedPassersMale" name="bped_passers_male"
                    placeholder="Enter number of male BPED LET passers" min="0" required>
            </div>

            <div class="input-group">
                <label for="bpedPassersFemale" id="labelBpedPassersFemale">Total number of female BPED LET passers:</label>
                <input type="number" id="bpedPassersFemale" name="bped_passers_female"
                    placeholder="Enter number of female BPED LET passers" min="0" required>
            </div>
            <br>

            <div class="input-group">
                <label for="btledPassersMale" id="labelBtledPassersMale">Total number of male BTLED LET passers:</label>
                <input type="number" id="btledPassersMale" name="btled_passers_male"
                    placeholder="Enter number of male BTLED LET passers" min="0" required>
            </div>

            <div class="input-group">
                <label for="btledPassersFemale" id="labelBtledPassersFemale">Total number of female BTLED LET passers:</label>
                <input type="number" id="btledPassersFemale" name="btled_passers_female"
                    placeholder="Enter number of female BTLED LET passers" min="0" required>
            </div>
            </fieldset>
            <br>

            <div class="input-group">
                <label for="percentageTeachingQualifications" id="labelPercentageTeachingQualifications">Percentage of
                    graduates who acquired a license have
                    teaching qualifications to teach at primary level:</label>
                <input type="number" id="percentageTeachingQualifications" name="percentage_teaching_qualifications"
                    placeholder="Enter percentage of graduates with teaching qualifications" min="0" max="100" required>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg4_js/4.2.2.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>