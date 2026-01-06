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

    <form id="programForm" enctype="multipart/form-data" method="POST">

        <div class="research-form">
            <h2 class="header">5.3.1 Tracking Access Measures for Students</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            <br>
                
            <div class="input-group">
                <label for="applicantMale" id="labelApplicantMale">Total number of male college applicants:</label>
                <input type="number" id="applicantMale" name="applicant_male" placeholder="Enter male count" min="0"
                    >
            </div>
            <div class="input-group">
                <label for="applicantFemale" id="labelApplicantFemale">Total number of female college applicants:</label>
                <input type="number" id="applicantFemale" name="applicant_female" placeholder="Enter female count"
                    min="0" >
            </div>
            <div class="input-group">
                <label for="admittedMale" id="labelAdmittedMale">Total number of admitted male college
                    applicants:</label>
                <input type="number" id="admittedMale" name="admitted_male_applicants"
                    placeholder="Enter admitted male count" min="0" >
            </div>
            <div class="input-group">
                <label for="admittedFemale" id="labelAdmittedFemale">Total number of admitted female college
                    applicants:</label>
                <input type="number" id="admittedFemale" name="admitted_female_applicants"
                    placeholder="Enter admitted female count" min="0" >
            </div>

            <br> 
            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                    <span class="selection-reminder">Signed Report from TAO of application and admission rate
                    Signed enrolment report from Registrar's Office (male/female)</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <fieldset>
                <legend>Enrollee Details</legend>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#programModal">
                    <i class="fas fa-plus"></i> Add Enrollee Details
                </button>
                <div class="modal fade" id="programModal" tabindex="-1" aria-labelledby="programModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="programModalLabel">Enrollee Details</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="maleEnrolles" class="form-label">Male Enrollees:</label>
                                    <input type="number" class="form-control" id="maleEnrolles" placeholder="Enter total male enrollees" required>
                                </div>
                                <div class="mb-3">
                                    <label for="femaleEnrolles" class="form-label">Female Enrollees:</label>
                                    <input type="number" id="femaleEnrolles" class="form-control" min="0" required placeholder="Enter total female enrollees">
                                </div>
                                <div class="mb-3">
                                    <label for="program" class="form-label">Program:</label>
                                    <select id="program" class="form-control" required>
                                            <option selected hidden value="">Select an option</option>
                                            <option value="Bachelor of Public Administration">Bachelor of Public Administration</option>
                                            <option value="Bachelor of Science Business Administration Major in Human Resource Management">BSBA major in Human Resource Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Marketing Management">BSBA major in Marketing Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Operations Management">BSBA major in Operations Management</option>
                                            <option value="Bachelor of Science in Management Accounting">BS in Management Accounting</option>
                                            <option value="Bachelor of Science in Psychology">BS in Psychology</option>
                                            <option value="Bachelor of Arts in Communication">BA in Communication</option>
                                            <option value="Bachelor of Science in Industrial Technology">BS in Industrial Technology</option>
                                            <option value="Bachelor of Science in Industrial Engineering">BS in Industrial Engineering</option>
                                            <option value="Bachelor of Industrial Technology - Electrical Technology">BIT - Electrical Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electronics Technology">BIT - Electronics Technology</option>
                                            <option value="Bachelor of Industrial Technology - Instrumental and Control Technology">BIT - Instrumental & Control Technology</option>
                                            <option value="Bachelor of Science in Computer Science">BS in Computer Science</option>
                                            <option value="Bachelor of Science in Information Technology">BS in Information Technology</option>
                                            <option value="Bachelor of Secondary Education Major in English">BSE Major in English</option>
                                            <option value="Bachelor of Secondary Education Major in Mathematics">BSE Major in Mathematics</option>
                                            <option value="Bachelor of Secondary Education Major in Sciences">BSE Major in Sciences</option>
                                        </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addProgramButton">Add Program</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                <table class="table" id="programTable">
                    <thead>
                        <tr>
                            <th>Male Enrollees</th>
                            <th>Female Enrollees</th>
                            <th>Program</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>

            <br><br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg5_js/5.3.1.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>