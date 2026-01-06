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
    <title>SDG 8 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg8.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted8.png" type="image/x-icon">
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

    <form id="employeeDataForm" enctype="multipart/form-data" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">8.5.1 Proportion of employees with secure contracts</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            <!-- Total Number of Permanent Employees -->
          
            <div class="input-group">
                <label for="malePermanentEmployees">Total permanent male employees:</label>
                <input type="number" id="malePermanentEmployees" name="male_permanent_employees"
                    placeholder="Enter male permanent employees" min="0" >
            </div>
            <div class="input-group">
                <label for="femalePermanentEmployees">Total permanent female employees:</label>
                <input type="number" id="femalePermanentEmployees" name="female_permanent_employees"
                    placeholder="Enter female permanent employees" min="0" >
            </div>
            <br>

            <!-- Total Number of Temporary Employees -->
         
            <div class="input-group">
                <label for="maleTemporaryEmployees">Total temporary male employees:</label>
                <input type="number" id="maleTemporaryEmployees" name="male_temporary_employees"
                    placeholder="Enter male temporary employees" min="0" >
            </div>
            <div class="input-group">
                <label for="femaleTemporaryEmployees">Total temporary female employees:</label>
                <input type="number" id="femaleTemporaryEmployees" name="female_temporary_employees"
                    placeholder="Enter female temporary employees" min="0" >
            </div>
            <br>

            <!-- Total Number of Casual Employees -->
        
            <div class="input-group">
                <label for="maleCasualEmployees">Total casual male employees:</label>
                <input type="number" id="maleCasualEmployees" name="male_casual_employees"
                    placeholder="Enter male casual employees" min="0" >
            </div>
            <div class="input-group">
                <label for="femaleCasualEmployees">Total casual female employees:</label>
                <input type="number" id="femaleCasualEmployees" name="female_casual_employees"
                    placeholder="Enter female casual employees" min="0" >
            </div>
            <br>

            <!-- Total Number of Job Order Employees -->
           
            <div class="input-group">
                <label for="maleJobOrderEmployees">Total job order male employees:</label>
                <input type="number" id="maleJobOrderEmployees" name="male_job_order_employees"
                    placeholder="Enter male job order employees" min="0" >
            </div>
            <div class="input-group">
                <label for="femaleJobOrderEmployees">Total job order female employees:</label>
                <input type="number" id="femaleJobOrderEmployees" name="female_job_order_employees"
                    placeholder="Enter female job order employees" min="0" >
            </div>
            <br>

            <!-- Total Number of Contract of Service Employees -->
           
            <div class="input-group">
                <label for="maleContractOfServiceEmployees">Total contract of service male employees:</label>
                <input type="number" id="maleContractOfServiceEmployees" name="male_contract_of_service_employees"
                    placeholder="Enter male contract of service employees" min="0" >
            </div>
            <div class="input-group">
                <label for="femaleContractOfServiceEmployees">Total contract of service female employees:</label>
                <input type="number" id="femaleContractOfServiceEmployees" name="female_contract_of_service_employees"
                    placeholder="Enter female contract of service employees" min="0" >
            </div>
            <br>

            <!-- File Upload -->
            <div class="input-group">
                <label for="evidence2">Evidence</label>
                <span class="selection-reminder">HR status of employment report </span>
                <div class="file-input-container">
                    <input type="file" id="evidence2" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames()" />
                </div>
                <ul id="fileList2"></ul> <!-- Container to display uploaded files and delete buttons -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            <br>
            <br>

            <!-- Total Number of Non-Permanent Employees with Over 2 Years of Service -->
           
            <div class="input-group">
                <label for="maleNonPermanentEmployeesOver2Years">Total non-permanent male employees:</label>
                <input type="number" id="maleNonPermanentEmployeesOver2Years"
                    name="male_non_permanent_employees_over_2_years"
                    placeholder="Enter male non-permanent employees over 2 years" min="0" >
            </div>
            <div class="input-group">
                <label for="femaleNonPermanentEmployeesOver2Years">Total non-permanent female employees:</label>
                <input type="number" id="femaleNonPermanentEmployeesOver2Years"
                    name="female_non_permanent_employees_over_2_years"
                    placeholder="Enter female non-permanent employees over 2 years" min="0" >
            </div>
            <br>

            <!-- Total Number of Teaching Staff with Over 2 Years of Service -->
            
            <div class="input-group">
                <label for="maleTeachingStaffOver2Years">Total teaching staff male employees:</label>
                <input type="number" id="maleTeachingStaffOver2Years" name="male_teaching_staff_over_2_years"
                    placeholder="Enter male teaching staff over 2 years" min="0" >
            </div>
            <div class="input-group">
                <label for="femaleTeachingStaffOver2Years">Total teaching staff female employees:</label>
                <input type="number" id="femaleTeachingStaffOver2Years" name="female_teaching_staff_over_2_years"
                    placeholder="Enter female teaching staff over 2 years" min="0" >
            </div>
            <br>

            <br>

            <!-- Total Number of Non-Teaching Staff with Over 2 Years of Service -->
           
            <div class="input-group">
                <label for="maleNonTeachingStaffOver2Years">Total non-teaching staff male employees:</label>
                    <input type="number" id="maleNonTeachingStaffOver2Years" name="male_non_teaching_staff_over_2_years"
                        placeholder="Enter male non-teaching staff over 2 years" min="0" >
            </div>
            <div class="input-group">
                <label for="femaleNonTeachingStaffOver2Years">Total non-teaching staff female employees:</label>
                <input type="number" id="femaleNonTeachingStaffOver2Years" name="female_non_teaching_staff_over_2_years"
                    placeholder="Enter female non-teaching staff over 2 years" min="0" >
            </div>
            <br>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    
     <script src="../../../../../../javascript/sdg8_js/8.5.1.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>