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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.all.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
</head>

<body>

    <form id="ppaForm" method="POST">
        <div class="research-form fade-in">
            <h2 class="header">5.6.8 Women’s mentoring schemes</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <div class="input-group">
                <label for="totalMentoringSchemes">Total number of mentoring schemes for female students:</label>
                <input type="number" id="totalMentoringSchemes" name="total_mentoring_schemes"
                    placeholder="Enter total schemes" value="0" readonly>
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> PPA Details for students</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ppaModalStud"><i
                        class="fas fa-plus"></i> Add Student PPA Details</button>
                <div class="modal fade" id="ppaModalStud" tabindex="-1" aria-labelledby="ppaModalStudLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="ppaModalStudLabel">Add PPA
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form>
                                    <div class="mb-3">
                                        <label for="titlePPAStudent" class="form-label"><i class="fas fa-heading"></i> Title of the PPA:</label>
                                        <input type="text" class="form-control" id="titlePPAStudent"
                                            placeholder="Enter title of PPA">
                                    </div>
                                    <div class="mb-3">
                                        <label for="shortDescriptionStudent" class="form-label"><i class="fa-solid fa-list"></i> Short Description:</label>
                                        <textarea id="shortDescriptionStudent" class="form-control"
                                            placeholder="Enter description"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="totalCostStudent" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> Total Cost:</label>
                                        <input type="text" id="totalCostStudent" class="form-control"
                                            placeholder="Enter cost">
                                    </div>
                                    <div class="mb-3">
                                        <label for="fundSourceStudent" class="form-label"><i class="fas fa-hand-holding-dollar"></i> Fund Source:</label>
                                        <select id="fundSourceStudent" class="form-control">
                                            <option value="" selected hidden>Select an option</option>
                                            <option value="MDS">MDS</option>
                                            <option value="STF">STF</option>
                                            <option value="RTF">RTF</option>
                                            <option value="Externally funded">Externally funded</option>
                                            <option value="Others">Others</option>
                                    </select>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addPPAStudButton">Add PPA</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                <table class="table table-striped" id="ppaTableStud">
                    <thead>
                        <tr>
                            <th scope="col">Title of the PPA</th>
                            <th scope="col">Short description</th>
                            <th scope="col">Total Cost</th>
                            <th scope="col">Fund Source</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>

            <div class="input-group">
                <label for="totalFemaleParticipants">Total number of female students who participate in the mentoring
                    schemes:</label>
                <input type="number" id="totalFemaleParticipants" name="total_female_participants"
                    placeholder="Enter total participants" min="0">
            </div>

            <div class="input-group">
                <label for="percentageParticipation">Percentage of total female students participating in mentoring
                    schemes:</label>
                <input type="number" id="percentageParticipation" name="percentage_participation"
                    placeholder="Enter percentage" min="0" max="100">
            </div>
            <br>   
            <br>

            <div class="input-group">
                <label for="totalMentoringSchemesFemaleEmployees">Total number of mentoring schemes for female
                    employees:</label>
                <input type="number" id="totalMentoringSchemesFemaleEmployees"
                    name="total_mentoring_schemes_female_employees" placeholder="Enter total schemes" value="0" readonly="">
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> PPA Details for employees</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal"><i
                        class="fas fa-plus"></i> Add Employee PPA Details</button>
                <div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="employeeModalLabel">Add PPA
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form>
                                    <div class="mb-3">
                                        <label for="titlePPAEmp" class="form-label"><i class="fas fa-heading"></i> Title of the PPA:</label>
                                        <input type="text" class="form-control" id="titlePPAEmp"
                                            placeholder="Enter title of PPA">
                                    </div>
                                    <div class="mb-3">
                                        <label for="shortDescriptionEmp" class="form-label"><i class="fa-solid fa-list"></i> Short Description:</label>
                                        <textarea id="shortDescriptionEmp" class="form-control"
                                            placeholder="Enter description"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="totalCostEmp" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> otal Cost:</label>
                                        <input type="text" id="totalCostEmp" class="form-control"
                                            placeholder="Enter cost">
                                    </div>
                                    <div class="mb-3">
                                        <label for="fundSourceEmp" class="form-label"><i class="fas fa-hand-holding-dollar"></i> Fund Source:</label>
                                        <select id="fundSourceEmp" class="form-control">
                                            <option value="" selected hidden>Select an option</option>
                                            <option value="MDS">MDS</option>
                                            <option value="STF">STF</option>
                                            <option value="RTF">RTF</option>
                                            <option value="Externally funded">Externally funded</option>
                                            <option value="Others">Others</option>
                                    </select>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addPPAEmpButton">Add PPA</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                <table class="table table-striped" id="employeeTable">
                    <thead>
                        <tr>
                            <th scope="col">Title of the PPA</th>
                            <th scope="col">Short description</th>
                            <th scope="col">Total Cost</th>
                            <th scope="col">Fund Source</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>

            <div class="input-group">
                <label for="totalFemaleEmployeesParticipating">Total number of female employees who participate in the
                    mentoring schemes:</label>
                <input type="number" id="totalFemaleEmployeesParticipating" name="total_female_employees_participating"
                    placeholder="Enter total participants" min="0">
            </div>

            <div class="input-group">
                <label for="percentageParticipationFemaleEmployees">Percentage of total female employees participating
                    in mentoring schemes:</label>
                <input type="number" id="percentageParticipationFemaleEmployees"
                    name="percentage_participation_female_employees" placeholder="Enter percentage" min="0" max="100"
                   >
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg5_js/5.6.8.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>