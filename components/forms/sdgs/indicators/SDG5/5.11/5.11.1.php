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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="extensionPpaForm" enctype="multipart/form-data" method="POST">

        <div class="research-form fade-in">

            <h2 class="header">5.11.1 Extension PPAs Integrated with Gender Perspective</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            
            <!-- Total Number of Extension PPAs Integrated with Gender Perspective -->
            <div class="input-group">
                <label for="totalPPAsIntegrated">Total number of extension PPAs integrated with gender
                    perspective:</label>
                <input type="number" id="totalPPAsIntegrated" name="total_ppas_integrated"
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
                                    <label for="titlePPA" class="form-label"><i class="fas fa-heading"></i> Title of the PPA:</label>
                                    <input type="text" class="form-control" id="titlePPA"
                                        placeholder="Enter title of PPA">
                                </div>
                                <div class="mb-3">
                                    <label for="shortDescription" class="form-label"><i class="fa-solid fa-list"></i> Short
                                        Description:</label>
                                    <textarea id="shortDescription" class="form-control" placeholder="Enter description"
                                       ></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="maleBeneficiary" class="form-label"><i class="fa-solid fa-person"></i> Male Beneficiary:</label>
                                    <input type="number" id="maleBeneficiary" class="form-control" placeholder="Enter male beneficiary"
                                       >
                                </div>
                                <div class="mb-3">
                                    <label for="femaleBeneficiary" class="form-label"><i class="fa-solid fa-person-dress"></i> Female Beneficiary:</label>
                                    <input type="number" id="femaleBeneficiary" class="form-control" placeholder="Enter female beneficiary"
                                       >
                                </div>
                                <div class="mb-3">
                                    <label for="totalCost" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> Total Cost:</label>
                                    <input type="text" id="totalCost" class="form-control" placeholder="Enter cost">
                                </div>
                                <div class="mb-3">
                                    <label for="fundSource" class="form-label"><i class="fas fa-hand-holding-dollar"></i> Fund Source:</label>
                                        <select id="fundSource" class="form-control">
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
                            <th scope="col">Male Beneficiary</th>
                            <th scope="col">Female Beneficiary</th>
                            <th scope="col">Total Cost</th>
                            <th scope="col">Fund Source</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Proposal and narrative report</span>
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

    <script src="../../../../../../javascript/sdg5_js/5.11.1.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>