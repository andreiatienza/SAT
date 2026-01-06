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
    <title>SDG 6 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg6.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted6.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>

    <form id="campusGreeneryForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">6.3.5 Water-Conscious Planting</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
                <legend>Native Tree Details</legend>

            <!-- Total number of trees in the campus -->
            <div class="input-group">
                <label for="totalTrees">Total number of trees in the campus:</label>
                <input type="number" id="totalTrees" name="total_trees" placeholder="Enter total number of trees"
                    min="0" >
            </div>

            <!-- Total number of native trees in the campus -->
            <div class="input-group">
                <label for="totalNativeTrees">Total number of native trees in the campus:</label>
                <input type="number" id="totalNativeTrees" name="total_native_trees"
                    placeholder="Enter total native trees" min="0" >
            </div>

            <!-- Proportion of native trees in the campus -->
            <div class="input-group">
                <label for="proportionNativeTrees">Proportion of native trees in the campus:</label>
                <input type="number" id="proportionNativeTrees" name="proportion_native_trees"
                    placeholder="Enter proportion of native trees" step="0.01" >
            </div>

            <!-- First Upload -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                    <span class="selection-reminder">Inventory report of trees in the campus
                    (Tree Name/Quantity/Drought Resi)</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence1[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- List to display uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            </fieldset>

            <fieldset>
                <legend>Plant Details</legend>

            <!-- Total number of plants in the campus -->
            <div class="input-group">
                <label for="totalPlants">Total number of plants in the campus:</label>
                <input type="number" id="totalPlants" name="total_plants" placeholder="Enter total number of plants"
                    min="0" >
            </div>

            <!-- Total number of native plants in the campus -->
            <div class="input-group">
                <label for="totalNativePlants">Total number of native plants in the campus:</label>
                <input type="number" id="totalNativePlants" name="total_native_plants"
                    placeholder="Enter total native plants" min="0" >
            </div>

            <!-- Proportion of native plants in the campus -->
            <div class="input-group">
                <label for="proportionNativePlants">Proportion of native plants in the campus:</label>
                <input type="number" id="proportionNativePlants" name="proportion_native_plants"
                    placeholder="Enter proportion of native plants" step="0.01" >
            </div>

            <!-- Second Upload -->
            <div class="input-group">
                <label for="evidence2">Evidence:</label>
                    <span class="selection-reminder">Inventory report of plants in the campus
                    (Plant Name/Quantity/Drought Resistant)</span>
                <div class="file-input-container">
                    <input type="file" id="evidence2" name="evidence2[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence2', 'fileList2')" />
                </div>
                <ul id="fileList2"></ul> <!-- List to display uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            </fieldset>

            <fieldset>
                <legend>Drip Irrigation/Smart Irrigation Details</legend>

            <!-- Total number of drip irrigation/smart irrigation in the campus -->
            <div class="input-group">
                <label for="totalIrrigation">Total number of drip irrigation/smart irrigation in the campus:</label>
                <input type="number" id="totalIrrigation" name="total_irrigation"
                    placeholder="Enter total irrigation systems" min="0" >
            </div>

            <!-- Third Upload -->
            <div class="input-group">
                <label for="evidence3">Evidence:</label>
                <span class="selection-reminder">Upload pdf with photos of drip irrigation</span>
                <div class="file-input-container">
                    <input type="file" id="evidence3" name="evidence3[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence3', 'fileList3')" />
                </div>
                <ul id="fileList3"></ul> <!-- List to display uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            </fieldset>

            <!-- Total number of campus soil conservation practices -->
            <div class="input-group">
                <label for="totalSoilConservation">Total number of campus soil conservation practices:</label>
                <input type="number" id="totalSoilConservation" name="total_soil_conservation" value="0" readonly>
            </div>

            <fieldset>
                <legend>PPA Details</legend>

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
                                <form>
                                    <div class="mb-3">
                                        <label for="titlePPA" class="form-label"><i class="fas fa-heading"></i> Title of the PPA:</label>
                                        <input type="text" class="form-control" id="titlePPA"
                                            placeholder="Enter title of PPA" >
                                    </div>
                                    <div class="mb-3">
                                        <label for="shortDescription" class="form-label"><i class="fa-solid fa-list"></i> Short Description:</label>
                                        <textarea id="shortDescription" class="form-control"
                                            placeholder="Enter description" ></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="totalCost" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> Total Cost:</label>
                                        <input type="text" id="totalCost" class="form-control"
                                            placeholder="Enter cost" >
                                    </div>
                                    <div class="mb-3">
                                        <label for="fundSource" class="form-label"><i class="fa-solid fa-folder-plus"></i> Fund Source:</label>
                                        <input type="text" id="fundSource" class="form-control"
                                            placeholder="Enter fund source" >
                                    </div>
                                </form>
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
                            <th scope="col">Title</th>
                            <th scope="col">Short description</th>
                            <th scope="col">Total Cost</th>
                            <th scope="col">Fund Source</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg6_js/6.3.5.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>