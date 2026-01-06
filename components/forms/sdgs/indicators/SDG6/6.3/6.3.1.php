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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="wastewaterTreatmentForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">6.3.1 Wastewater Treatment</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Presence of Wastewater/Sewage Treatment Plant -->
            <div class="input-group">
                <label for="wastewaterTreatmentPlant">Does your campus have a wastewater/sewage treatment plant?<br> 
                <span class="selection-reminder">Please select an option below</span></label>
                <div class="radio-group">
                    <input type="radio" id="yesWastewaterTreatmentPlant" name="wastewater_treatment_plant" value="Yes"
                        required>
                    <label for="yesWastewaterTreatmentPlant" class="radio-label">Yes</label>
                    <input type="radio" id="noWastewaterTreatmentPlant" name="wastewater_treatment_plant" value="No"
                        required>
                    <label for="noWastewaterTreatmentPlant" class="radio-label">No</label>
                </div>
            </div>

            <fieldset>
            <!-- Volume of Treated Wastewater (Monthly) -->
            <legend>Monthly volume of treated wastewater (in cubic meters, m<sup>3</sup>):</legend>
            <div class="input-group">
                <label for="januaryTreatedWastewater">Volume of treated wastewater in January:</label>
                <input type="number" id="januaryTreatedWastewater" name="january_treated_wastewater"
                    placeholder="Enter January treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="februaryTreatedWastewater">Volume of treated wastewater in February:</label>
                <input type="number" id="februaryTreatedWastewater" name="february_treated_wastewater"
                    placeholder="Enter February treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="marchTreatedWastewater">Volume of treated wastewater in March:</label>
                <input type="number" id="marchTreatedWastewater" name="march_treated_wastewater"
                    placeholder="Enter March treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="aprilTreatedWastewater">Volume of treated wastewater in April:</label>
                <input type="number" id="aprilTreatedWastewater" name="april_treated_wastewater"
                    placeholder="Enter April treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="mayTreatedWastewater">Volume of treated wastewater in May:</label>
                <input type="number" id="mayTreatedWastewater" name="may_treated_wastewater"
                    placeholder="Enter May treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="juneTreatedWastewater">Volume of treated wastewater in June:</label>
                <input type="number" id="juneTreatedWastewater" name="june_treated_wastewater"
                    placeholder="Enter June treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="julyTreatedWastewater">Volume of treated wastewater in July:</label>
                <input type="number" id="julyTreatedWastewater" name="july_treated_wastewater"
                    placeholder="Enter July treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="augustTreatedWastewater">Volume of treated wastewater in August:</label>
                <input type="number" id="augustTreatedWastewater" name="august_treated_wastewater"
                    placeholder="Enter August treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="septemberTreated Wastewater">Volume of treated wastewater in September:</label>
                <input type="number" id="septemberTreatedWastewater" name="september_treated_wastewater"
                    placeholder="Enter September treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="octoberTreatedWastewater">Volume of treated wastewater in October:</label>
                <input type="number" id="octoberTreatedWastewater" name="october_treated_wastewater"
                    placeholder="Enter October treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="novemberTreatedWastewater">Volume of treated wastewater in November:</label>
                <input type="number" id="novemberTreatedWastewater" name="november_treated_wastewater"
                    placeholder="Enter November treated wastewater" min="0" required>
            </div>
            <div class="input-group">
                <label for="decemberTreatedWastewater">Volume of treated wastewater in December:</label>
                <input type="number" id="decemberTreatedWastewater" name="december_treated_wastewater"
                    placeholder="Enter December treated wastewater" min="0" required>
            </div>
            </fieldset>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg6_js/6.3.1.js"></script>
</body>

</html>