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

    <form id="sdgPolicyForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">17.2.1 Relationships with regional NGOs and government for SDG
                policy</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of campus direct involvement with regional NGOs and government for SDG policy -->
            <div class="input-group">
                <label for="totalInvolvement">Total number of campus direct involvement with regional NGOs and
                    government for SDG policy:</label>
                <input type="number" id="totalInvolvement" name="total_involvement" value="0" readonly>
            </div>


            <fieldset>
                <legend><i class="fas fa-file-alt"></i> Policy Details</legend>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                    data-bs-target="#involvementModal"><i class="fas fa-plus"></i>
                    Add Policy Details
                </button>
                <div class="modal fade" id="involvementModal" tabindex="-1" aria-labelledby="involvementModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="involvementModalLabel"><i class="fas fa-plus"></i> Add
                                    Policy Details</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="policyTitle" class="form-label"><i class="fas fa-heading"></i> Title of
                                        the Policy</label>
                                    <input type="text" class="form-control" id="policyTitle"
                                        placeholder="Enter Title of the Policy">
                                </div>
                                <div class="mb-3">
                                    <label for="policyDescrip" class="form-label"><i class="fa-solid fa-list"></i> Short
                                        description of the
                                        Policy</label>
                                    <textarea id="policyDescrip" class="form-control"
                                        placeholder="Enter Description's name"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="totalCost" class="form-label"><i
                                            class="fa-solid fa-money-bill-wave"></i> Total cost</label>
                                    <input type="text" id="totalCost" class="form-control"
                                        placeholder="Enter total cost" min="0">
                                </div>
                                <div class="mb-3">
                                    <label for="fundSource" class="form-label"><i class="fa-solid fa-folder-plus"></i>
                                        Fund source</label>
                                    <!--<input type="text" id="fundSource"-->
                                    <!--    class="form-control" min="0"  placeholder="Enter fund source">-->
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
                                <button type="button" class="btn btn-primary" id="addBtn"><i class="fas fa-plus"></i>
                                    Add
                                    policy</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                <table class="table table-striped" id="policyTable">
                    <thead>
                        <tr>
                            <th scope="col">Title of the policy</th>
                            <th scope="col">Short description</th>
                            <th scope="col">Total cost</th>
                            <th scope="col">Fund source</th>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

    <script src="../../../../../../javascript/sdg17_js/17.2.1.js"></script>
</body>

</html>