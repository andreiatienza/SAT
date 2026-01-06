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
    <title>SDG 3 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg3.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted3.png" type="image/x-icon">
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

    <form id="healthForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">3.2.1 Current collaborations with health institutions</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <div class="input-group">
                <label for="totalCollaborations">Total number of collaborations with health institutions:</label>
                <input type="number" id="totalCollaborations" name="total_collaborations" readonly value="0">
            </div>

            <div class="input-group">
                <label for="localCollaborations">Total number of local collaborations:</label>
                <input type="number" id="localCollaborations" name="local_collaborations" readonly value="0">
            </div>

            <div class="input-group">
                <label for="nationalCollaborations">Total number of national collaborations:</label>
                <input type="number" id="nationalCollaborations" name="national_collaborations" readonly value="0">
            </div>

            <div class="input-group">
                <label for="globalCollaborations">Total number of global collaborations:</label>
                <input type="number" id="globalCollaborations" name="global_collaborations" readonly value="0">
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> Health Institutions Details</legend>
                <!-- Button trigger modal -->
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#healthModal">
                    <i class="fas fa-plus"></i> Add Health Institutions Details
                </button>
                <div class="modal fade" id="healthModal" tabindex="-1" aria-labelledby="healthModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="healthModalLabel">Add Health Institutions</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="institutionName" class="form-label"><i class="fa-solid fa-hospital"></i> Name of health institution:</label>
                                    <input type="text" class="form-control" id="institutionName"
                                        placeholder="Enter institution name">
                                </div>
                                <div class="mb-3">
                                    <label for="collaborationType" class="form-label"><i class="fa-solid fa-tags"></i> Categorized as:</label>
                                    <select id="collaborationType" class="form-control">
                                        <option value="" readonly hidden>Select Category</option>
                                        <option value="Local">Local</option>
                                        <option value="National">National</option>
                                        <option value="Global">Global</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="yearsInCollaboration" class="form-label"><i class="fa-solid fa-hourglass-half"></i> Number of years in
                                        collaboration:</label>
                                    <input type="number" class="form-control" id="yearsInCollaboration"
                                        placeholder="Enter number of years" min="0">
                                </div>
                                <div class="mb-3">
                                    <label for="projectTitle" class="form-label"><i class="fas fa-heading"></i> Title of collaboration project:</label>
                                    <input type="text" class="form-control" id="projectTitle"
                                        placeholder="Enter project title">
                                </div>
                                <div class="mb-3">
                                    <label for="totalCost" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> Total cost:</label>
                                    <input type="text" class="form-control" id="totalCost"
                                        placeholder="Enter total cost" min="0">
                                </div>
                                <div class="mb-3">
                                    <label for="fundSource" class="form-label"><i class="fas fa-hand-holding-dollar"></i> Fund source:</label>
				                    <select id="fundSource" class="form-control" required>
                                            <option value="" selected hidden>Select an option</option>
                                            <option value="MDS">MDS</option>
                                            <option value="STF">STF</option>
                                            <option value="RTF">RTF</option>
                                            <option value="Externally funded">Externally funded</option>
                                            <option value="Others">Others</option>
                                    </select>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-primary" id="addHealthInsitutions">Add
                                        Health Institution</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <br>
                <br>
                <table class="table table-striped" id="healthTable">
                    <thead>
                        <tr>
                            <th scope="col">Health institution</th>
                            <th scope="col">Category</th>
                            <th scope="col">Years Collaboration</th>
                            <th scope="col">Collaboration Project</th>
                            <th scope="col">Total Cost</th>
                            <th scope="col">Fund Source</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </fieldset>


            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i
                        class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg3_js/3.2.1.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>