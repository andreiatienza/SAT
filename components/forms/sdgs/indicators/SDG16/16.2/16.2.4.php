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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <form id="stakeholdersEngagementForm"  method="POST">

        <div class="research-form fade-in">
            <h2 class="header">16.2.4 Participatory bodies for stakeholder engagement</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Local Stakeholder Participation -->
            <div class="input-group">
                <label>Does your campus ensure that local stakeholders can participate or has a meaningful mechanism in
                    campus decision making? <br> <span class="selection-reminder">Please select an option below</span></label>
                <div class="radio-group">
                    <input type="radio" id="participationYes" name="stakeholderParticipation" value="Yes" required>
                    <label for="participationYes" class="radio-label">Yes</label>
                    <input type="radio" id="participationNo" name="stakeholderParticipation" value="No" required>
                    <label for="participationNo" class="radio-label">No</label>
                </div>

                <!-- Total number of strategies -->
                <div class="input-group">
                    <label for="totalStrategies">Total number of strategies to ensure that local stakeholders
                        participate in
                        the campus decision making:</label>
                    <input type="number" id="totalStrategies" name="totalStrategies"
                        placeholder="Enter total number of strategies" min="0">
                </div>

                <br>
                <div class="submit-btn-container">
                    <!-- <button type="submit" class="submit-btn" >Submit</button> -->
                    <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
                </div>
            </div>
    </form>
    
    <script src="../../../../../../javascript/sdg16_js/16.2.4.js"></script>
</body>

</html>