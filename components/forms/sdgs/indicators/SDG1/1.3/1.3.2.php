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
    <title>SDG 1 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg1.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted1.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </body>
</head>

<body>
    <form id="programForm" method="POST" enctype="multipart/form-data">

        <div class="research-form fade-in">

            <h2 class="header">1.3.2 Graduation/Completion Targets of Low-Income Students</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Campus target for graduation of low-income students -->
            <div class="input-group">
                <label for="campusTargetLowIncomeGraduation">Campus target for graduation of low-income
                    students:</label>
                <input type="number" id="campusTargetLowIncomeGraduation" name="campus_target_low_income_graduation"
                    min="0"  placeholder="Enter target number">
            </div>

            <fieldset>
                <legend><i class="fa-solid fa-graduation-cap"></i> Number of graduates per program</legend>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#programModal"> <i
                        class="fas fa-plus"></i> Add Graduate Student</button>
                <div class="modal fade" id="programModal" tabindex="-1" aria-labelledby="programModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="programModalLabel">Add Graduates</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="totalGraduatesProgram" class="form-label">Program:</label>
                                    <select id="totalGraduatesProgram" class="form-control" >
                                        <option value="" disabled selected>Select a program</option>
                                        <option value="Bachelor of Public Administration">Bachelor of Public
                                            Administration</option>
                                        <option
                                            value="Bachelor of Science Business Administration Major in Human Resource Management">
                                            Bachelor of Science Business Administration Major in Human Resource
                                            Management</option>
                                        <option
                                            value="Bachelor of Science Business Administration Major in Marketing Resource Management">
                                            Bachelor of Science Business Administration Major in Marketing Resource
                                            Management</option>
                                        <option
                                            value="Bachelor of Science Business Administration Major in Operations Management">
                                            Bachelor of Science Business Administration Major in Operations Management
                                        </option>
                                        <option value="Bachelor of Science in Management Accounting">Bachelor of Science
                                            in Management Accounting</option>
                                        <option value="Bachelor of Science in Psychology">Bachelor of Science in
                                            Psychology</option>
                                        <option value="Bachelor of Arts in Communication">Bachelor of Arts in
                                            Communication</option>
                                        <option value="Bachelor of Science in Industrial Engineering">Bachelor of
                                            Science in Industrial Engineering</option>
                                        <option value="Bachelor of Industrial Technology - Electrical Technology">
                                            Bachelor of Industrial Technology - Electrical Technology</option>
                                        <option value="Bachelor of Industrial Technology - Electronics Technology">
                                            Bachelor of Industrial Technology - Electronics Technology</option>
                                        <option
                                            value="Bachelor of Industrial Technology - Instrumental and Control Technology">
                                            Bachelor of Industrial Technology - Instrumental and Control Technology
                                        </option>
                                        <option value="Bachelor of Industrial Technology - Computer Technology">Bachelor
                                            of Industrial Technology - Computer Technology</option>
                                        <option value="Bachelor of Science in Computer Science">Bachelor of Science in
                                            Computer Science</option>
                                        <option value="Bachelor of Science in Information Technology">Bachelor of
                                            Science in Information Technology</option>
                                        <option value="Bachelor of Secondary Education Major in English">Bachelor of
                                            Secondary Education Major in English</option>
                                        <option value="Bachelor of Secondary Education Major in Mathematics">Bachelor of
                                            Secondary Education Major in Mathematics</option>
                                        <option value="Bachelor of Secondary Education Major in Sciences">Bachelor of
                                            Secondary Education Major in Sciences</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="totalGraduatesMale" class="form-label"><i class="fa-solid fa-person"></i> Total Male Graduates:</label>
                                    <input type="number" id="totalGraduatesMale" class="form-control" min="0" 
                                        placeholder="Enter number of male graduates">
                                </div>
                                <div class="mb-3">
                                    <label for="totalGraduatesFemale" class="form-label"><i class="fa-solid fa-person-dress"></i> Total Female Graduates:</label>
                                    <input type="number" id="totalGraduatesFemale" class="form-control" min="0" 
                                        placeholder="Enter number of female graduates">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addPPAButton">Add Graduates</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                <table class="table table-striped" id="programTable">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Total Male Graduates</th>
                            <th>Total Female Graduates</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>

            <div class="input-group">
                <label for="maleLowIncome">Total male graduated students from low-income
                    families:</label>
                <input type="number" id="maleLowIncome" name="male_low_income" min="0" 
                    placeholder="Enter male graduate">
            </div>

            <div class="input-group">
                <label for="femaleLowIncome">Total female graduated students from low-income
                    families:</label>
                <input type="number" id="femaleLowIncome" name="female_low_income" min="0" 
                    placeholder="Enter female graduate">
            </div>


            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Graduation summary report from Registrar Office</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <br><br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i
                        class="fa-regular fa-paper-plane fa-1x"></i>
                    Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="../../../../../../javascript/sdg1_js/1.3.2.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>