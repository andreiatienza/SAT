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
    <link rel="stylesheet" href="https://site-assets.fontawesome.com/releases/v6.7.2/css/all.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="researchForm" method="POST">

        <div class="research-form fade-in">

            <h2 class="header">3.1.1 Research on Health and Wellbeing</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year" required>
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <div class="input-group">
                <label for="totalResearch">Total number of published research on health and
                    wellbeing:</label>
                <input type="number" id="totalResearch" name="total_research"
                    placeholder="Enter total number of research" value="0" readonly>
            </div>

            <fieldset>
                <legend><i class="fas fa-file-alt"></i> Research Details</legend>

                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#researchModal"><i
                        class="fas fa-plus"></i> Add Research
                    Details</button>
                <div class="modal fade" id="researchModal" tabindex="-1" aria-labelledby="researchModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="researchModalLabel">Add Researcg
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="researchTitle" class="form-label"><i class="fas fa-heading"></i> Title of research:</label>
                                    <input type="text" class="form-control" id="researchTitle"
                                        placeholder="Enter title of research">
                                </div>
                                <div class="mb-3">
                                    <label for="researchAuthor" class="form-label"><i class="fa-solid fa-user-pen"></i> Author:</label>
                                    <input type="text" class="form-control" id="researchAuthor"
                                        placeholder="Enter author's name">
                                </div>
                                <div class="mb-3">
                                    <label for="yearOfPublication" class="form-label"><i class="fa-solid fa-calendar-days"></i> Year of publication:</label>
                                    <input type="number" class="form-control" id="yearOfPublication"
                                        oninput="limitInput(this)" placeholder="Enter year of publication" min="1900"
                                        max="2100">
                                </div>
                                <div class="mb-3">
                                    <label for="clinicalCitations" class="form-label"><i class="fa-solid fa-book-medical"></i> Total number of clinical
                                        citations:</label>
                                    <input type="number" class="form-control" id="clinicalCitations"
                                        placeholder="Enter total number of clinical citations" min="0">
                                </div>
                                <div class="mb-3">
                                    <label for="totalCitations" class="form-label"><i class="fa-solid fa-quotes"></i> Total number of citations:</label>
                                    <input type="number" class="form-control" id="totalCitations"
                                        placeholder="Enter total number of citations" min="0">
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-primary" id="addResearchButton">Add
                                        Research</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <br><br>
                <table class="table table-striped" id="researchTable">
                    <thead>
                        <tr>
                            <th scope="col">Title of Research</th>
                            <th scope="col">Author</th>
                            <th scope="col">Year of Publication</th>
                            <th scope="col">Total number of clinical citations</th>
                            <th scope="col">Total number of citations</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </fieldset>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i
                        class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/onlyAllowFourYears.js"></script>
    <script src="../../../../../../javascript/sdg3_js/3.1.1.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>