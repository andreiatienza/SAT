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

    <form id="campusAreaForm"  method="POST">

        <div class="research-form fade-in">
            <h2 class="header">11.2.1 Campus land use</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total campus land area -->
            <div class="input-group">
                <label for="totalLandArea">Total campus land area: (in sqm)</label>
                <input type="number" id="totalLandArea" name="total_land_area" placeholder="Enter total land area"
                    min="0">
            </div>

            <!-- Total campus building area -->
            <div class="input-group">
                <label for="totalBuildingArea">Total campus building area: (in sqm)</label>
                <input type="number" id="totalBuildingArea" name="total_building_area"
                    placeholder="Enter total building area" min="0">
            </div>

            <!-- Total area in campus covered in forest vegetation -->
            <div class="input-group">
                <label for="forestVegetationArea">Total area in campus covered in forest vegetation: (in sqm)</label>
                <input type="number" id="forestVegetationArea" name="forest_vegetation_area"
                    placeholder="Enter forest vegetation area" min="0">
            </div>

            <!-- Total area in campus covered in planted vegetation -->
            <div class="input-group">
                <label for="plantedVegetationArea">Total area in campus covered in planted vegetation (green
                    spaces): (in sqm)</label>
                <input type="number" id="plantedVegetationArea" name="planted_vegetation_area"
                    placeholder="Enter planted vegetation area" min="0">
            </div>

            <!-- Total ground parking area -->
            <div class="input-group">
                <label for="groundParkingArea">Total ground parking area: (in sqm)</label>
                <input type="number" id="groundParkingArea" name="ground_parking_area"
                    placeholder="Enter ground parking area" min="0">
            </div>

            <!-- Total number of pedestrian paths on campus -->
            <div class="input-group">
                <label for="pedestrianPaths">Total number of pedestrian paths on campus:</label>
                <input type="number" id="pedestrianPaths" name="pedestrian_paths"
                    placeholder="Enter number of pedestrian paths" min="0">
            </div>

            <!-- Campus setting -->
            <div class="input-group">
                <label for="campusSetting">Campus setting:</label>
                <select id="campusSetting" name="campus_setting">
                    <option value="" disabled selected hidden>Select campus setting</option>
                    <option value="Rural">Rural</option>
                    <option value="Suburban">Suburban</option>
                    <option value="City Center">City Center</option>
                    <option value="High-Rise Building Area">High-Rise Building Area</option>
                </select>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg11_js/11.2.1.js"></script>
</body>

</html>