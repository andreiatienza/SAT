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
    <title>SDG 16 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg16.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted16.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="academicFreedomPolicyForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">16.2.6 Academic freedom policy</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            <br>

            <!-- Question about academic freedom policy -->
            <div class="input-group">
                <label>Does your campus as a body have a policy on supporting academic freedom (freedom to choose areas
                    of research and to speak and teach publicly about the area of their research)? <br> <span class="selection-reminder">Please select an option below</span></label>
                <div class="radio-group">
                    <input type="radio" id="freedomYes" name="academic_freedom_policy" value="Yes">
                    <label class="radio-label" for="freedomYes">Yes</label>
                    <input type="radio" id="freedomNo" name="academic_freedom_policy" value="No">
                    <label class="radio-label" for="freedomNo">No</label>
                </div>
            </div>

            <!-- Total number of PPAs implemented -->
            <div class="input-group">
                <label for="totalPPAsImplemented">Total number of PPAs implemented in accordance to the policy:</label>
                <input type="number" id="totalPPAsImplemented" name="total_ppas_implemented"
                    value="0" readonly>
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> PPA Details</legend>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ppamodal">
                    <i class="fas fa-plus"></i> Add PPA Details
                </button>
                <div class="modal fade" id="ppamodal" tabindex="-1" aria-labelledby="ppamodalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="ppamodalLabel">Add Research Details</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="ppaTitle" class="form-label"><i class="fas fa-heading"></i> Title of the PPA</label>
                                    <input type="text" class="form-control" id="ppaTitle"
                                        placeholder="Enter Title of the PPA">
                                </div>
                                <div class="mb-3">
                                    <label for="ppaDescription" class="form-label"><i class="fa-solid fa-list"></i> Short description of the PPA</label>
                                    <textarea id="ppaDescription" class="form-control"
                                        placeholder="Enter Description's name"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="totalCost" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> Total cost</label>
                                    <input type="text" id="totalCost" class="form-control"
                                        placeholder="Enter total cost" min="0">
                                </div>
                                <div class="mb-3">
                                    <label for="fundSource" class="form-label"><i class="fa-solid fa-folder-plus"></i> Fund source</label>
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
                                <button type="button" class="btn btn-primary" id="addBtn">Add
                                    PPA</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                <table class="table table-striped" id="ppaTable">
                    <thead>
                        <tr>
                            <th scope="col">Title of the PPA</th>
                            <th scope="col">Short description of the PPA</th>
                            <th scope="col">Total cost</th>
                            <th scope="col">Fund source</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Dynamic rows will be added here -->
                    </tbody>
                </table>
            </fieldset>

          <!-- Upload Evidence -->
          <div class="input-group">
                <label for="evidence1">Evidence</label>
                <span class="selection-reminder"><i>Proposal/Narrative Report with photos</i></span>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="../../../../../../javascript/sdg16_js/16.2.6.js"></script>


</body>

</html>