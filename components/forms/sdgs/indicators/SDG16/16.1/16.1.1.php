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
    <link rel="stylesheet" href="https://site-assets.fontawesome.com/releases/v6.7.2/css/all.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="peaceJusticeResearchForm"  method="POST">

        <div class="research-form fade-in">
            <h2 class="header">16.1.1 Research on peace and justice</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of research studies -->
            <div class="input-group">
                <label for="totalResearchStudies">Total number of research on peace and justice:</label>
                <input type="number" id="totalResearchStudies" name="total_research_studies"
                    value="0" readonly>
            </div>

            <fieldset>
                    <legend>Research Details</legend>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                        data-bs-target="#researchModal"><i class="fas fa-plus"></i> 
                        Add Research Details
                    </button>
                    <div class="modal fade" id="researchModal" tabindex="-1" aria-labelledby="researchModalLabel"
                        aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="researchModalLabel">Add Research Details</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="researchTitle" class="form-label"><i class="fa-solid fa-heading"></i> Title of Research</label>
                                        <input type="text" class="form-control" id="researchTitle"
                                            name="research_title[]" placeholder="Enter title of research">
                                    </div>
                                    <div class="mb-3">
                                        <label for="author" class="form-label"><i class="fa-solid fa-user-pen"></i> Author</label>
                                        <input type="text" id="author" class="form-control" name="author[]"
                                            placeholder="Enter author's name">
                                    </div>
                                    <div class="mb-3">
                                        <label for="yearPublication" class="form-label"><i class="fa-solid fa-calendar-days"></i> Year of Publication</label>
                                        <input type="number" id="yearPublication" name="year_publication[]"
                                            class="form-control" placeholder="Enter year of publication"
                                            oninput="limitInput(this)" min="1900" max="2023">
                                    </div>
                                    <div class="mb-3">
                                        <label for="TotalCitations" class="form-label"><i class="fa-solid fa-quotes"></i> Total number of citations</label>
                                        <input type="number" id="TotalCitations" name="total_citations[]"
                                            class="form-control" min="0" placeholder="Enter total citations">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-primary" id="addResearchButton">Add
                                        Research</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <br><br>
                    <table class="table" id="researchTable">
                        <thead>
                            <tr>
                                <th scope="col">Title of research</th>
                                <th scope="col">Author</th>
                                <th scope="col">Year of Publication</th>
                                <th scope="col">Total number of citations</th>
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
                    <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
                </div>
            </div>
        </form>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
            crossorigin="anonymous"></script>
        <script src="../../../../../../javascript/sdg16_js/16.1.1.js"></script>
    </body>

    </html>