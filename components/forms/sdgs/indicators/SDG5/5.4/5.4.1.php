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

    <form id="employeeAcademicStaffForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">5.4.1 Proportion of senior female academics</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total Employees Section -->
            <div class="input-group">
                <label for="maleEmployees">Total Number of Male Employees:</label>
                <input type="number" id="maleEmployees" name="male_employees"
                    placeholder="Enter number of male employees" min="0">
            </div>
            <div class="input-group">
                <label for="femaleEmployees">Total Number of Female Employees:</label>
                <input type="number" id="femaleEmployees" name="female_employees"
                    placeholder="Enter number of female employees" min="0">
            </div>
            <div class="input-group">
                <label for="maleAcademicStaff">Total Number of Male Academic/Teaching Staff:</label>
                <input type="number" id="maleAcademicStaff" name="male_academic_staff"
                    placeholder="Enter number of male academic staff" min="0">
            </div>
            <div class="input-group">
                <label for="femaleAcademicStaff">Total Number of Female Academic/Teaching Staff:</label>
                <input type="number" id="femaleAcademicStaff" name="female_academic_staff"
                    placeholder="Enter number of female academic staff" min="0">
            </div>
            <div class="input-group">
                <label for="maleSeniorAcademicStaff">Total Number of Male Senior Academic Staff:</label>
                <input type="number" id="maleSeniorAcademicStaff" name="male_senior_academic_staff"
                    placeholder="Enter number of male senior academic staff" min="0">
            </div>
            <div class="input-group">
                <label for="femaleSeniorAcademicStaff">Total Number of Female Senior Academic Staff:</label>
                <input type="number" id="femaleSeniorAcademicStaff" name="female_senior_academic_staff"
                    placeholder="Enter number of female senior academic staff" min="0">
            </div>
            <br>
            <!-- Evidence Section -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Signed employment report from HRMO</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    
    <script src="../../../../../../javascript/sdg5_js/5.4.1.js"></script>

    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>