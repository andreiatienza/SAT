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
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/g17.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
            integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
        
        
</head>

<body>

    <form id="sdgDialogueForm" action="" method="POST">

        <div class="research-form">
            <h2>17.2.2 Cross sectoral dialogue about SDGs</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            <br>

            <!-- Total number of cross-sectoral SDG dialogue initiated and/or participated -->
            <div class="input-group">
                <label for="totalDialogue">Total number of cross-sectoral SDG dialogue initiated and/or
                    participated:</label>
                <input type="number" id="totalDialogue" name="total_dialogue"
                    value="0" readonly required>
            </div>

            <fieldset>
                    <legend>PPA Details</legend>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                        data-bs-target="#crossSectorModal"><i class="fas fa-plus"></i> 
                        Add PPA Details
                    </button>
                    <div class="modal fade" id="crossSectorModal" tabindex="-1" aria-labelledby="crossSectorModalLabel"
                        aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="crossSectorModalLabel">Add PPA Details</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="ppaTitle" class="form-label">Title of the PPA</label>
                                        <input type="text" class="form-control" id="ppaTitle"
                                            placeholder="Enter Title of the PPA" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="ppaDescription" class="form-label">Short description of the PPA</label>
                                        <textarea id="ppaDescription" class="form-control"  required
                                            placeholder="Enter Description's name"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="totalCost" class="form-label">Total cost</label>
                                        <input type="text" id="totalCost" class="form-control"
                                        placeholder="Enter total cost" min="0" required>
                                    </div>
                                   <div class="mb-3">
                                    <label for="fundSource" class="form-label">Fund Source:</label>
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
                                <th scope="col">Title of PPA</th>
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

    

            
</body>

</html>