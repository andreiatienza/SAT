<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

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
    </form>
</head>

<body>

    <form id="licensureExamForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">4.2.1 Proportion of Graduates with Relevant Qualifications in Each Respective Field</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
                <legend><i class="fa-solid fa-graduation-cap"></i> Graduates Eligible for Licensure Examination</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#gradEligModal"><i
                        class="fas fa-plus"></i> Add Graduates
                    Details</button>

                <div class="modal fade" id="gradEligModal" tabindex="-1" aria-labelledby="gradEligModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="gradEligModalLabel">Add Graduates
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="maleElidge" class="form-label"><i class="fa-solid fa-person"></i> Male Graduates:</label>
                                    <input type="number" class="form-control" id="maleElidge"
                                        placeholder="Enter number of male graduates eligible for licensure exam" >
                                </div>
                                <div class="mb-3">
                                    <label for="femaleElidge" class="form-label"><i class="fa-solid fa-person-dress"></i> Female Graduates:</label>
                                    <input type="number" id="femaleElidge" class="form-control" placeholder="Enter number of female graduates eligible for licensure exam" >
                                </div>
                                <div class="mb-3">
                                    <label for="elidgePrograms" class="form-label"><i class="fa-solid fa-book"></i> Program:</label>
                                    <select id="elidgePrograms" class="form-control" required>
                                            <option selected hidden value="">Select an option</option>
                                            <option value="Bachelor of Public Administration">Bachelor of Public Administration</option>
                                            <option value="Bachelor of Science Business Administration Major in Human Resource Management">Bachelor of Science Business Administration Major in Human Resource Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Marketing Management">Bachelor of Science Business Administration Major in Marketing Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Operations Management">Bachelor of Science Business Administration Major in Operations Management</option>
                                            <option value="Bachelor of Science in Management Accounting">Bachelor of Science in Management Accounting</option>
                                            <option value="Bachelor of Science in Psychology">Bachelor of Science in Psychology</option>
                                            <option value="Bachelor of Arts in Communication">Bachelor of Arts in Communication</option>
                                            <option value="Bachelor of Science in Industrial Engineering">Bachelor of Science in Industrial Engineering</option>
                                            <option value="Bachelor of Science in Industrial Technology">Bachelor of Science in Industrial Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electrical Technology">Bachelor of Industrial Technology - Electrical Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electronics Technology">Bachelor of Industrial Technology - Electronics Technology</option>
                                            <option value="Bachelor of Industrial Technology - Instrumental and Control Technology">Bachelor of Industrial Technology - Instrumental and Control Technology</option>
                                            <option value="Bachelor of Science in Computer Science">Bachelor of Science in Computer Science</option>
                                            <option value="Bachelor of Science in Information Technology">Bachelor of Science in Information Technology</option>
                                            <option value="Bachelor of Secondary Education Major in English">Bachelor of Secondary Education Major in English</option>
                                            <option value="Bachelor of Secondary Education Major in Mathematics">Bachelor of Secondary Education Major in Mathematics</option>
                                            <option value="Bachelor of Secondary Education Major in Sciences">Bachelor of Secondary Education Major in Sciences</option>
                                        </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addElidgeGrads">Add Graduates</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                
                <table class="table table-striped" id="elidgeTable">
                    <thead>
                        <tr>
                            <th scope="col">Male Graduates</th>
                            <th scope="col">Female Graduates</th>
                            <th scope="col">Program</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>
            <br>

            <fieldset>
                <legend><i class="fa-solid fa-graduation-cap"></i> Graduates Taking Licensure Examination</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#gradTakeModal"><i
                        class="fas fa-plus"></i> Add Graduates
                    Details</button>

                <div class="modal fade" id="gradTakeModal" tabindex="-1" aria-labelledby="gradTakeModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="gradTakeModalLabel">Add Graduates
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="maleTaking" class="form-label"><i class="fa-solid fa-person"></i> Male Graduates:</label>
                                    <input type="number" class="form-control" id="maleTaking"
                                        placeholder="Enter number of male graduates taking licensure exam" >
                                </div>
                                <div class="mb-3">
                                    <label for="femaleTaking" class="form-label"><i class="fa-solid fa-person-dress"></i> Female Graduates:</label>
                                    <input type="number" id="femaleTaking" class="form-control" placeholder="Enter number of female graduates taking licensure exam" >
                                </div>
                                <div class="mb-3">
                                    <label for="takedPrograms" class="form-label"><i class="fa-solid fa-book"></i> Program:</label>
                                    <select id="takedPrograms" class="form-control" required>
                                            <option selected hidden value="">Select an option</option>
                                            <option value="Bachelor of Public Administration">Bachelor of Public Administration</option>
                                            <option value="Bachelor of Science Business Administration Major in Human Resource Management">Bachelor of Science Business Administration Major in Human Resource Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Marketing Management">Bachelor of Science Business Administration Major in Marketing Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Operations Management">Bachelor of Science Business Administration Major in Operations Management</option>
                                            <option value="Bachelor of Science in Management Accounting">Bachelor of Science in Management Accounting</option>
                                            <option value="Bachelor of Science in Psychology">Bachelor of Science in Psychology</option>
                                            <option value="Bachelor of Arts in Communication">Bachelor of Arts in Communication</option>
                                            <option value="Bachelor of Science in Industrial Engineering">Bachelor of Science in Industrial Engineering</option>
                                            <option value="Bachelor of Science in Industrial Technology">Bachelor of Science in Industrial Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electrical Technology">Bachelor of Industrial Technology - Electrical Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electronics Technology">Bachelor of Industrial Technology - Electronics Technology</option>
                                            <option value="Bachelor of Industrial Technology - Instrumental and Control Technology">Bachelor of Industrial Technology - Instrumental and Control Technology</option>
                                            <option value="Bachelor of Science in Computer Science">Bachelor of Science in Computer Science</option>
                                            <option value="Bachelor of Science in Information Technology">Bachelor of Science in Information Technology</option>
                                            <option value="Bachelor of Secondary Education Major in English">Bachelor of Secondary Education Major in English</option>
                                            <option value="Bachelor of Secondary Education Major in Mathematics">Bachelor of Secondary Education Major in Mathematics</option>
                                            <option value="Bachelor of Secondary Education Major in Sciences">Bachelor of Secondary Education Major in Sciences</option>
                                        </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addTakingGrads">Add Graduates</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                
                <table class="table table-striped" id="takedTable">
                    <thead>
                        <tr>
                            <th scope="col">Male Graduates</th>
                            <th scope="col">Female Graduates</th>
                            <th scope="col">Program</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>
            <br>

            <fieldset>
                <legend><i class="fa-solid fa-graduation-cap"></i> Graduates Acquiring Licenses</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#gradAcqLicenseModal"><i
                        class="fas fa-plus"></i> Add Graduates
                    Details</button>

                <div class="modal fade" id="gradAcqLicenseModal" tabindex="-1" aria-labelledby="gradAcqLicenseModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="gradAcqLicenseModalLabel">Add Graduates
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="maleAcq" class="form-label"><i class="fa-solid fa-person"></i> Male Graduates:</label>
                                    <input type="number" class="form-control" id="maleAcq"
                                        placeholder="Enter number of male graduates who acquired license" >
                                </div>
                                <div class="mb-3">
                                    <label for="femaleAcq" class="form-label"><i class="fa-solid fa-person-dress"></i> Female Graduates:</label>
                                    <input type="number" id="femaleAcq" class="form-control" placeholder="Enter number of female graduates who acquired license" >
                                </div>
                                <div class="mb-3">
                                    <label for="AcqPrograms" class="form-label"><i class="fa-solid fa-book"></i> Program:</label>
                                    <select id="AcqPrograms" class="form-control" required>
                                            <option selected hidden value="">Select an option</option>
                                            <option value="Bachelor of Public Administration">Bachelor of Public Administration</option>
                                            <option value="Bachelor of Science Business Administration Major in Human Resource Management">Bachelor of Science Business Administration Major in Human Resource Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Marketing Management">Bachelor of Science Business Administration Major in Marketing Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Operations Management">Bachelor of Science Business Administration Major in Operations Management</option>
                                            <option value="Bachelor of Science in Management Accounting">Bachelor of Science in Management Accounting</option>
                                            <option value="Bachelor of Science in Psychology">Bachelor of Science in Psychology</option>
                                            <option value="Bachelor of Arts in Communication">Bachelor of Arts in Communication</option>
                                            <option value="Bachelor of Science in Industrial Engineering">Bachelor of Science in Industrial Engineering</option>
                                            <option value="Bachelor of Science in Industrial Technology">Bachelor of Science in Industrial Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electrical Technology">Bachelor of Industrial Technology - Electrical Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electronics Technology">Bachelor of Industrial Technology - Electronics Technology</option>
                                            <option value="Bachelor of Industrial Technology - Instrumental and Control Technology">Bachelor of Industrial Technology - Instrumental and Control Technology</option>
                                            <option value="Bachelor of Science in Computer Science">Bachelor of Science in Computer Science</option>
                                            <option value="Bachelor of Science in Information Technology">Bachelor of Science in Information Technology</option>
                                            <option value="Bachelor of Secondary Education Major in English">Bachelor of Secondary Education Major in English</option>
                                            <option value="Bachelor of Secondary Education Major in Mathematics">Bachelor of Secondary Education Major in Mathematics</option>
                                            <option value="Bachelor of Secondary Education Major in Sciences">Bachelor of Secondary Education Major in Sciences</option>
                                        </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addAcqLicsenceGrads">Add Graduates</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                
                <table class="table table-striped" id="failTable">
                    <thead>
                        <tr>
                            <th scope="col">Male Graduates</th>
                            <th scope="col">Female Graduates</th>
                            <th scope="col">Program</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>
            <br>

            <fieldset>
                <legend><i class="fa-solid fa-graduation-cap"></i> Graduates Failing Licensure Examination</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#gradsFailLicenseModal"><i
                        class="fas fa-plus"></i> Add Graduates
                    Details</button>

                <div class="modal fade" id="gradsFailLicenseModal" tabindex="-1" aria-labelledby="gradsFailLicenseModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="gradsFailLicenseModalLabel">Add Graduates
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="maleFail" class="form-label"><i class="fa-solid fa-person"></i> Male Graduates:</label>
                                    <input type="number" class="form-control" id="maleFail"
                                        placeholder="Enter number of male graduates who failed to pass licensure exam" >
                                </div>
                                <div class="mb-3">
                                    <label for="femaleFail" class="form-label"><i class="fa-solid fa-person-dress"></i> Female Graduates:</label>
                                    <input type="number" id="femaleFail" class="form-control" placeholder="Enter number of female graduates who failed to pass licensure exam" >
                                </div>
                                <div class="mb-3">
                                    <label for="gradFailPorg" class="form-label"><i class="fa-solid fa-book"></i> Program:</label>
                                    <select id="gradFailPorg" class="form-control" required>
                                            <option selected hidden value="">Select an option</option>
                                            <option value="Bachelor of Public Administration">Bachelor of Public Administration</option>
                                            <option value="Bachelor of Science Business Administration Major in Human Resource Management">Bachelor of Science Business Administration Major in Human Resource Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Marketing Management">Bachelor of Science Business Administration Major in Marketing Management</option>
                                            <option value="Bachelor of Science Business Administration Major in Operations Management">Bachelor of Science Business Administration Major in Operations Management</option>
                                            <option value="Bachelor of Science in Management Accounting">Bachelor of Science in Management Accounting</option>
                                            <option value="Bachelor of Science in Psychology">Bachelor of Science in Psychology</option>
                                            <option value="Bachelor of Arts in Communication">Bachelor of Arts in Communication</option>
                                            <option value="Bachelor of Science in Industrial Engineering">Bachelor of Science in Industrial Engineering</option>
                                            <option value="Bachelor of Science in Industrial Technology">Bachelor of Science in Industrial Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electrical Technology">Bachelor of Industrial Technology - Electrical Technology</option>
                                            <option value="Bachelor of Industrial Technology - Electronics Technology">Bachelor of Industrial Technology - Electronics Technology</option>
                                            <option value="Bachelor of Industrial Technology - Instrumental and Control Technology">Bachelor of Industrial Technology - Instrumental and Control Technology</option>
                                            <option value="Bachelor of Science in Computer Science">Bachelor of Science in Computer Science</option>
                                            <option value="Bachelor of Science in Information Technology">Bachelor of Science in Information Technology</option>
                                            <option value="Bachelor of Secondary Education Major in English">Bachelor of Secondary Education Major in English</option>
                                            <option value="Bachelor of Secondary Education Major in Mathematics">Bachelor of Secondary Education Major in Mathematics</option>
                                            <option value="Bachelor of Secondary Education Major in Sciences">Bachelor of Secondary Education Major in Sciences</option>
                                        </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addFailedGrads">Add Graduates</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                
                <table class="table table-striped" id="AcqTable">
                    <thead>
                        <tr>
                            <th scope="col">Male Graduates</th>
                            <th scope="col">Female Graduates</th>
                            <th scope="col">Program</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>
            <br>
            
            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Licensure examination report</span>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="../../../../../../javascript/sdg4_js/4.2.1.js"></script>
</body>

</html>