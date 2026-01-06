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
</head>

<body>

    <form id="ppaForm" method="POST">
        <div class="research-form fade-in">
            <h2 class="header">1.3.3 Low-Income Student Support</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of PPAs supporting low-income students -->
            <div class="input-group">
                <label for="totalPpasSupportingLowIncomeStudents">Total number of PPAs that support low-income
                    students:</label>
                <input type="number" id="totalPpasSupportingLowIncomeStudents"
                    name="total_ppas_supporting_low_income_students" value="0" readonly>
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> PPA Details</legend>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ppaModal"><i class="fas fa-plus"></i>
                    Add PPA Details
                </button>

                <div class="modal fade" id="ppaModal" tabindex="-1" aria-labelledby="ppaModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="ppaModalLabel">Add PPA Details</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form>
                                    <div class="mb-3">
                                        <label for="ppaTitle" class="form-label"><i class="fas fa-heading"></i> Title of the PPA:</label>
                                        <input type="text" id="ppaTitle" class="form-control"
                                            placeholder="Enter title of the PPA">
                                    </div>
                                    <div class="mb-3">
                                        <label for="ppaDescription" class="form-label"><i class="fa-solid fa-list"></i> Short description:</label>
                                        <textarea id="ppaDescription" class="form-control"
                                            placeholder="Enter short description of the PPA"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="totalCost" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> Total cost:</label>
                                        <input type="text" id="totalCost" class="form-control" step="any" min="0"
                                             placeholder="Enter total cost">
                                    </div>
                                    <div class="mb-3">
                                        <label for="fundSource" class="form-label"><i class="fas fa-hand-holding-dollar"></i> Fund Source:</label>
                                        <select id="fundSource" class="form-control" required>
                                            <option value="">Select an option</option>
                                            <option value="MDS">MDS</option>
                                            <option value="STF">STF</option>
                                            <option value="RTF">RTF</option>
                                            <option value="Externally funded">Externally funded</option>
                                            <option value="Others">Others</option>
                                        </select>
                                    </div>
                            </div>
                            </form>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addPPAButton">Add
                                    PPA</button>
                            </div>
                        </div>
                    </div>
                </div>

                <br><br>
                <table class="table table-striped" id="ppaTable">
                    <thead>
                        <tr>
                            <th>Title of PPA</th>
                            <th>Short description</th>
                            <th>Total cost</th>
                            <th>Fund Source</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </fieldset>
            <br>

            <div class="submit-btn-container">
                <button class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i>
                Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg1_js/1.3.3.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>