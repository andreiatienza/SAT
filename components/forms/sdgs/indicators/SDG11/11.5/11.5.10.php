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
    <title>SDG 11 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg11.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted11.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="brownfieldInfrastructureForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">11.5.10 Planning development-new build standards</h2>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of policies and plans -->
            <div class="input-group">
                <label for="totalPolicies">Total number of policies and/or plans in building infrastructure on
                    brownfield sites:</label>
                <input type="number" id="totalPolicies" name="total_policies" placeholder="Enter total number" min="0">
            </div>

            <!-- Total number of infrastructure built -->
            <div class="input-group">
                <label for="totalInfrastructure">Total number of campus infrastructure built on brownfield
                    sites:</label>
                <input type="number" id="totalInfrastructure" name="total_infrastructure"
                    placeholder="Enter total number" min="0">
            </div>

            <!-- Total Cost -->
            <div class="input-group">
                <label for="totalCost">Total Cost:</label>
                <input type="text" id="totalCost" name="total_cost" placeholder="Enter total cost" min="0">
            </div>

            <!-- Fund Source -->
            <div class="mb-3">
                <label for="fundSource" class="form-label">Fund source</label>
                <select id="fundSource" name="fund_source" class="form-control">
                    <option value="" selected hidden>Select an option</option>
                    <option value="N/A">N/A</option>
                    <option value="MDS">MDS</option>
                    <option value="STF">STF</option>
                    <option value="RTF">RTF</option>
                    <option value="Externally funded">Externally funded</option>
                    <option value="Others">Others</option>
                </select>
            </div>


            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i
                        class="fa-regular fa-paper-plane fa-1x"></i> Submit</button>
            </div>
        </div>
    </form>
    
    <script src="../../../../../../javascript/sdg11_js/11.5.10.js"></script>
</body>

</html>