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
    <title>SDG 10 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg10.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted10.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="accessUniversityForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">10.8.2 Access to university track underrepresented groups applications</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
            <legend>Student applicants tracking</legend>
            
            <div class="input-group">
                <label for="male_low_income_student_applicants">Low income male student applicants</label>
                <input type="number" name="male_low_income_student_applicants" placeholder="Enter number of low income male student applicants">
            </div>

            <div class="input-group">
                <label for="female_low_income_student_applicants">Low income female student applicants</label>
                <input type="number" name="female_low_income_student_applicants" placeholder="Enter number of low income female student applicants">
            </div>

            <div class="input-group">
                <label for="male_lgbtqia_income_student_applicants">Lgbtqia male student applicants</label>
                <input type="number" name="male_lgbtqia_income_student_applicants" placeholder="Enter number of lgbtqia male student applicants">
            </div>

            <div class="input-group">
                <label for="femaleLgbtqia">Lgbtqia female student applicants</label>
                <input type="number" name="female_lgbtqia_income_student_applicants" placeholder="Enter number of lgbtqia female student applicants">
            </div>

            <div class="input-group">
                <label for="maleRefugee">Refugee male student applicants</label>
                <input type="number" name="male_refugee" placeholder="Enter number of refugee male student applicants">
            </div>

            <div class="input-group">
                <label for="femaleRefugee">Refugee female student applicants</label>
                <input type="number" name="female_refugee" placeholder="Enter number of refugee female student applicants">
            </div>

            <div class="input-group">
                <label for="maleDisabled">Disabled male student applicants</label>
                <input type="number" name="male_disabled" placeholder="Enter number of disabled male student applicants">
            </div>

            <div class="input-group">
                <label for="femaleDisabled">Disabled female student applicants</label>
                <input type="number" name="female_disabled" placeholder="Enter number of disabled female student applicants">
            </div>

            <div class="input-group">
                <label for="maleSoloParent">Child of solo parent male student applicants</label>
                <input type="number" name="male_solo_parent" placeholder="Enter number of child of solo parent male student applicants">
            </div>

            <div class="input-group">
                <label for="femaleSoloParent">Child of solo parent female student applicants</label>
                <input type="number" name="female_solo_parent" placeholder="Enter number of child of solo parent female student applicants">
            </div>

            <div class="input-group">
                <label for="femaleIndigenous">Indigenous female student applicants</label>
                <input type="number" name="female_indigenous" placeholder="Enter number of indigenous female student applicants">
            </div>

            <div class="input-group">
                <label for="maleIndigenous">Indigenous male student applicants</label>
                <input type="number" name="male_indigenous" placeholder="Enter number of indigenous male student applicants">
            </div>
            <br>
            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Application report from TAO</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            </fieldset>
            
            <fieldset>
            <legend>Job applicants tracking</legend>

            <div class="input-group">
                <label for="lowIncomeMaleJobApplicants">Low income male job applicants</label>
                <input type="number" name="low_income_male_job_applicants" placeholder="Enter total number of low income male job applicants">
            </div>  

            <div class="input-group">
                <label for="lowIncomeFemaleJobApplicants">Low income female job applicants</label>
                <input type="number" name="low_income_female_job_applicants" placeholder="Enter total number of low income female job applicants">
            </div>  

            <div class="input-group">
                <label for="lgbtqiaMaleJobApplicants">Lgbtqia male job applicants</label>
                <input type="number" name="lgbtqia_male_job_applicants" placeholder="Enter total number of lgbtqia male job applicants">
            </div>    

            <div class="input-group">
                <label for="lgbtqiaFemaleJobApplicants">Lgbtqia female job applicants</label>
                <input type="number" name="lgbtqia_female_job_applicants" placeholder="Enter total number of lgbtqia female job applicants">
            </div>    

            <div class="input-group">
                <label for="refugeeMaleJobApplicants">Refugee male job applicants</label>
                <input type="number" name="refugee_male_job_applicants" placeholder="Enter total number of refugee male job applicants">
            </div>

            <div class="input-group">
                <label for="disabledMaleJobApplicants">Disabled male job applicants</label>
                <input type="number" name="disabled_male_job_applicants" placeholder="Enter total number of disabled male job applicants">
            </div>

            <div class="input-group">
                <label for="disabledFemaleJobApplicants">Disabled female job applicants</label>
                <input type="number" name="disabled_female_job_applicants" placeholder="Enter total number of disabled female job applicants">
            </div>

            <div class="input-group">
                <label for="refugeeFemaleJobApplicants">Refugee female job applicants</label>
                <input type="number" name="refugee_female_job_applicants" placeholder="Enter total number of refugee female job applicants">
            </div>

            <div class="input-group">
                <label for="soloParentMaleJobApplicants">Solo parent male job applicants</label>
                <input type="number" name="solo_parent_male_job_applicants" placeholder="Enter total number of solo parent male job applicants">
            </div>

            <div class="input-group">
                <label for="soloParentFemaleJobApplicants">Solo parent female job applicants</label>
                <input type="number" name="solo_parent_female_job_applicants" placeholder="Enter total number of solo parent female job applicants">
            </div>

            <div class="input-group">
                <label for="indigenousMaleJobApplicants">Indigenous male job applicants</label>
                <input type="number" name="indigenous_male_job_applicants" placeholder="Enter total number of indigenous male job applicants">
            </div>

            <div class="input-group">
                <label for="indigenousFemaleJobApplicants">Indigenous female job applicants</label>
                <input type="number" name="indigenous_female_job_applicants" placeholder="Enter total number of indigenous female job applicants">
            </div>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence2">Evidence:</label>
                <span class="selection-reminder">Application report from HRMO</span>
                <div class="file-input-container">
                    <input type="file" id="evidence2" name="evidence2[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence2', 'fileList2')" />
                </div>
                <ul id="fileList2"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            </fieldset>

            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i
                        class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

    <script src="../../../../../../javascript/sdg10_js/10.8.2.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>