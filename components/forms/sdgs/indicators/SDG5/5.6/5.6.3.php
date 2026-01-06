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

    <form id="ppaForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">5.6.3 Maternity and paternity policies</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total Number of Maternity and Paternity Policies -->
            <div class="input-group">
                <label for="totalMaternityPaternityPolicies">Total number of maternity and paternity policy:</label>
                <input type="number" id="totalMaternityPaternityPolicies" name="total_maternity_paternity_policies"
                    placeholder="Enter total policies" min="0">
            </div>

            <!-- Total Number of PPAs Implemented for Maternity and Paternity -->
            <div class="input-group">
                <label for="totalMaternityPaternityPPAs">Total number of PPAs implemented in accordance with the
                    policy:</label>
                <input type="number" id="totalMaternityPaternityPPAs" name="total_maternity_paternity_ppas"
                    value="0" readonly>
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> PPA Details</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ppaModal"><i
                        class="fas fa-plus"></i> Add PPA
                    Details</button>

                <div class="modal fade" id="ppaModal" tabindex="-1" aria-labelledby="ppaModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="ppaModalLabel">Add PPA
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="ppaTitle" class="form-label"><i class="fas fa-heading"></i> Title of the PPA:</label>
                                    <input type="text" class="form-control" id="ppaTitle"
                                        placeholder="Enter title of PPA">
                                </div>
                                <div class="mb-3">
                                    <label for="ppaDescription" class="form-label"><i class="fa-solid fa-list"></i> Short
                                        Description:</label>
                                    <textarea id="ppaDescription" class="form-control" placeholder="Enter description"
                                       ></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="totalCost" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> Total Cost:</label>
                                    <input type="text" id="totalCost" class="form-control" placeholder="Enter cost"
                                       >
                                </div>
                                <div class="mb-3">
                                    <label for="fundSource" class="form-label"><i class="fas fa-hand-holding-dollar"></i> Fund Source:</label>
                                    <select id="fundSource" class="form-control" required>
                                            <option value="" selected hidden>Select an option</option>
                                            <option value="MDS">MDS</option>
                                            <option value="STF">STF</option>
                                            <option value="RTF">RTF</option>
                                            <option value="Externally funded">Externally funded</option>
                                            <option value="Others">Others</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="addPPAButton">Add PPA</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>

                <table class="table table-striped" id="ppaTable">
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
            </fieldset><br>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Policy
                    <br>Proposal/Narrative Report with photos</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg5_js/5.6.3.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>