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
    <title>SDG 17 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg17.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted17.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
            integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
            crossorigin="anonymous" referrerpolicy="no-referrer" />
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
            integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="educationalOutreachForm"  method="POST">

        <div class="research-form">
            <h2>17.4.3 Education for SDGs in the wider community</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of outreach activities for the wider community -->
            <div class="input-group">
                <label for="totalOutreachCommunity">Total number of educational outreach activities for the wider
                    community:</label>
                <input type="number" id="totalOutreachCommunity" name="total_outreach_community"
                    placeholder="Enter total number of activities" min="0" >
            </div>

            <!-- Total number of outreach activities for campus alumni -->
            <div class="input-group">
                <label for="totalOutreachAlumni">Total number of educational outreach activities for campus
                    alumni:</label>
                <input type="number" id="totalOutreachAlumni" name="total_outreach_alumni"
                    placeholder="Enter total number of activities" min="0" >
            </div>

            <!-- Total number of outreach activities for local residents -->
            <div class="input-group">
                <label for="totalOutreachResidents">Total number of educational outreach activities for local
                    residents:</label>
                <input type="number" id="totalOutreachResidents" name="total_outreach_residents"
                    placeholder="Enter total number of activities" min="0" >
            </div>

            <!-- Total number of outreach activities for displaced people -->
            <div class="input-group">
                <label for="totalOutreachDisplaced">Total number of educational outreach activities for displaced
                    people:</label>
                <input type="number" id="totalOutreachDisplaced" name="total_outreach_displaced"
                    placeholder="Enter total number of activities" min="0" >
            </div>

            <fieldset>
                    <legend><i class="fas fa-file-alt"></i> PPA Details</legend>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                        data-bs-target="#ppaModal"><i class="fas fa-plus"></i> 
                        Add PPA Details
                    </button>
                    <div class="modal fade" id="ppaModal" tabindex="-1" aria-labelledby="ppaModalLabel"
                        aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="ppaModalLabel">Add PPA Details</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="ppaTitle" class="form-label"><i class="fas fa-heading"></i> Title of the PPA</label>
                                        <input type="text" class="form-control" id="ppaTitle"
                                            placeholder="Enter title of ppa" >
                                    </div>
                                    <div class="mb-3">
                                        <label for="description" class="form-label"><i class="fa-solid fa-list"></i> Short description</label>
                                        <textarea id="description" class="form-control"  
                                            placeholder="Enter description's name"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="totalCost" class="form-label"><i class="fa-solid fa-money-bill-wave"></i> Total cost</label>
                                        <input type="text" id="totalCost" class="form-control"
                                        placeholder="Enter total cost" min="0" >
                                    </div>
                                  <div class="mb-3">
                                    <label for="fundSource" class="form-label"><i class="fa-solid fa-folder-plus"></i> Fund Source:</label>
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
                                    <button type="button" class="btn btn-primary" id="ppaBtn">Add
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
                                <th scope="col">Short description</th>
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

                <br>
                <div class="submit-btn-container">
                    <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit</button>
                </div>
            </div>

            
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
            crossorigin="anonymous"></script>

    <script src="../../../../../../javascript/sdg17_js/17.4.3.js"></script>
</body>

</html>