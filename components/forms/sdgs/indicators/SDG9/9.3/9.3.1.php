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
    <link rel="stylesheet" href="../../../../../../styles/sdg9.css">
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

    <form id="researchIncomeForm" method="POST" enctype="multipart/form-data">
        <div class="research-form fade-in">
            <h2 class="header">9.3.1 Research income from industry and commerce per academic staff</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            
            <div class="input-group">
                <label for="totalResearchIncome">Total research income from industry and commerce:</label>
                <input type="number" id="totalResearchIncome" name="total_research_income"
                    placeholder="Enter total research income" min="0" >
            </div>

            <fieldset>
                <legend>Research income and commerce by subject area:</legend>
                <div class="input-group">
                    <label for="stemIncome">STEM:</label>
                <input type="number" id="stemIncome" name="stem_income" placeholder="Enter STEM income (Php)" min="0"
                    >
            </div>
            <div class="input-group">
                <label for="medicineIncome">Medicine:</label>
                <input type="number" id="medicineIncome" name="medicine_income"
                    placeholder="Enter Medicine income (Php)" min="0" >
            </div>
            <div class="input-group">
                <label for="artsHumanitiesIncome">Arts and Humanities/Social Sciences:</label>
                <input type="number" id="artsHumanitiesIncome" name="arts_humanities_income"
                    placeholder="Enter Arts and Humanities/Social Sciences income (Php)" min="0" >
                </div>
            </fieldset>

            <!-- Upload Evidence -->
          <div class="input-group">
                <label for="evidence1">Evidence</label>
                <span class="selection-reminder">Research report</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            
            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg9_js/9.3.1.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>
