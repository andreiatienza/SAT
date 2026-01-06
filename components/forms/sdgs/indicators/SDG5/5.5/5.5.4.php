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

    <form id="graduateGenderPercentageForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">5.5.4 Proportion of female graduates by broad subject areas</h2>
            
              <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Percentage of Female Graduates in STEM -->
            <div class="input-group">
                <label for="percentageFemaleSTEM">Percentage of graduates in STEM are female:</label>
                <input type="number" id="percentageFemaleSTEM" name="percentageFemaleSTEM"
                    placeholder="Enter percentage">
            </div>

            <!-- Percentage of Female Graduates in Medicine -->
            <div class="input-group">
                <label for="percentageFemaleMedicine">Percentage of graduates in Medicine are female:</label>
                <input type="number" id="percentageFemaleMedicine" name="percentageFemaleMedicine"
                    placeholder="Enter percentage">
            </div>

            <!-- Percentage of Female Graduates in Arts and Humanities/Social Sciences -->
            <div class="input-group">
                <label for="percentageFemaleArts">Percentage of graduates in Arts and Humanities/Social Sciences are
                    female:</label>
                <input type="number" id="percentageFemaleArts" name="percentageFemaleArts"
                    placeholder="Enter percentage">
            </div>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Signed Graduation Report from Registrar’s Office</span>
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
    
      <script src="../../../../../../javascript/sdg5_js/5.5.4.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>