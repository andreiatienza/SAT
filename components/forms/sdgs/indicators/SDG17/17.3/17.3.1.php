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
    <title>SDG 17 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg17.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted17.png" type="image/x-icon">
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="sdgPublicationsForm" action="" method="POST">

        <div class="research-form">
            <h2 class="header">17.3.1 Publication of SDG reports - per SDG</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Separate publications per SDGs -->
            <div class="input-group">
                <label>Does your campus have separate publications per SDGs? <br><span class="selection-reminder">Please select an option below</span></label>
                <div class="radio-group">
                    <input type="radio" id="yes" name="separate_publications" value="yes" required>
                    <label for="yes" class="radio-label">Yes</label><br>
                    <input type="radio" id="no" name="separate_publications" value="no" required>
                    <label for="no" class="radio-label">No</label>
                </div>
            </div>

            <!-- SDGs with separate publications -->
            <div id="sdgChecklist">
                <h3>If yes, kindly check all the SDGs with separate publications:</h3>
                <div class="input-group">
                    <input type="checkbox" id="sdg1" name="sdgs[]" value="SDG 1">
                    <label for="sdg1" class="checkbox-label">SDG 1</label><br>
                    <input type="checkbox" id="sdg2" name="sdgs[]" value="SDG 2">
                    <label for="sdg2" class="checkbox-label">SDG 2</label><br>
                    <input type="checkbox" id="sdg3" name="sdgs[]" value="SDG 3">
                    <label for="sdg3" class="checkbox-label">SDG 3</label><br>
                    <input type="checkbox" id="sdg4" name="sdgs[]" value="SDG 4">
                    <label for="sdg4" class="checkbox-label">SDG 4</label><br>
                    <input type="checkbox" id="sdg5" name="sdgs[]" value="SDG 5">
                    <label for="sdg5" class="checkbox-label">SDG 5</label><br>
                    <input type="checkbox" id="sdg6" name="sdgs[]" value="SDG 6">
                    <label for="sdg6" class="checkbox-label">SDG 6</label><br>
                    <input type="checkbox" id="sdg7" name="sdgs[]" value="SDG 7">
                    <label for="sdg7" class="checkbox-label">SDG 7</label><br>
                    <input type="checkbox" id="sdg8" name="sdgs[]" value="SDG 8">
                    <label for="sdg8" class="checkbox-label">SDG 8</label><br>
                    <input type="checkbox" id="sdg9" name="sdgs[]" value="SDG 9">
                    <label for="sdg9" class="checkbox-label">SDG 9</label><br>
                    <input type="checkbox" id="sdg10" name="sdgs[]" value="SDG 10">
                    <label for="sdg10" class="checkbox-label">SDG 10</label><br>
                    <input type="checkbox" id="sdg11" name="sdgs[]" value="SDG 11">
                    <label for="sdg11" class="checkbox-label">SDG 11</label><br>
                    <input type="checkbox" id="sdg12" name="sdgs[]" value="SDG 12">
                    <label for="sdg12" class="checkbox-label">SDG 12</label><br>
                    <input type="checkbox" id="sdg13" name="sdgs[]" value="SDG 13">
                    <label for="sdg13" class="checkbox-label">SDG 13</label><br>
                    <input type="checkbox" id="sdg14" name="sdgs[]" value="SDG 14">
                    <label for="sdg14" class="checkbox-label">SDG 14</label><br>
                    <input type="checkbox" id="sdg15" name="sdgs[]" value="SDG 15">
                    <label for="sdg15" class="checkbox-label"> SDG 15</label><br>
                    <input type="checkbox" id="sdg16" name="sdgs[]" value="SDG 16">
                    <label for="sdg16" class="checkbox-label">SDG 16</label><br>
                    <input type="checkbox" id="sdg17" name="sdgs[]" value="SDG 17">
                    <label for="sdg17" class="checkbox-label">SDG 17</label>
                </div>
            </div>
            
            <br>
             <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence</label>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
            </div>
            <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx)</i></span>


            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit</button>
            </div>
        </div>

    </form>

      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
             integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
             crossorigin="anonymous"></script>
        <script src="../../../../../../javascript/sdg17_js/17.3.1.js"></script>
        <script src="../../../../../../javascript/addRemoveFiles.js"></script>

</body>

</html>