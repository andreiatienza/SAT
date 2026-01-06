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

    <form method="POST">

        <div class="research-form fade-in">

            <h2 class="header">5.3.2 Tracking Access Measures for Employees</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Job Applicants Section -->
            <div class="input-group">
                <label for="applicantMale" id="labelApplicantMale">Total number of male job applicants:</label>
                <input type="number" id="applicantMale" name="applicant_male" placeholder="Enter male count" min="0"
                    required>
            </div>

            <div class="input-group">
                <label for="applicantFemale" id="labelApplicantFemale">Total number of female job applicants:</label>
                <input type="number" id="applicantFemale" name="applicant_female" placeholder="Enter female count"
                    min="0" required>
            </div>
            <br>

            <!-- Newly-Hired Employees Section -->
            <div class="input-group">
                <label for="hiredMale" id="labelHiredMale">Total number of newly-hired male employees by the
                    campus:</label>
                <input type="number" id="hiredMale" name="hired_male" placeholder="Enter hired male count" min="0"
                    required>
            </div>

            <div class="input-group">
                <label for="hiredFemale" id="labelHiredFemale">Total number of newly-hired female employees by the
                    campus:</label>
                <input type="number" id="hiredFemale" name="hired_female" placeholder="Enter hired female count" min="0"
                    required>
            </div>
            <br>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Signed employment report from HRMO Central and constituent
                    Campuses</span>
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

    <script src="../../../../../../javascript/sdg5_js/5.3.2.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>