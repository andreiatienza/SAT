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
    <title>6.2.1 Water consumption tracking</title>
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

    <form method="POST">

        <div class="research-form fade-in">

            <h2 class="header">6.2.1 Water consumption tracking</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>
            
            <div class="input-group">
                <label for="campusPop">Total campus population:</label>
                <input type="number" id="campusPop" name="campus_population"
                    placeholder="Enter total campus population" min="0" step="any" >
            </div>

            <!-- Monthly Water Consumption -->
             <fieldset>
            <legend>Monthly water consumption (in cubic meters, m<sup>3</sup>):</legend>
            <div class="input-group">
                <label for="januaryWater">Water consumption in January:</label>
                <input type="number" id="januaryWater" name="january_water" placeholder="Enter January consumption"
                    min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="februaryWater">Water consumption in February:</label>
                <input type="number" id="februaryWater" name="february_water" placeholder="Enter February consumption"
                    min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="marchWater">Water consumption in March:</label>
                <input type="number" id="marchWater" name="march_water" placeholder="Enter March consumption" min="0"
                    step="any" >
            </div>
            <div class="input-group">
                <label for="aprilWater">Water consumption in April:</label>
                <input type="number" id="aprilWater" name="april_water" placeholder="Enter April consumption" min="0"
                    step="any" >
            </div>
            <div class="input-group">
                <label for="mayWater">Water consumption in May:</label>
                <input type="number" id="mayWater" name="may_water" placeholder="Enter May consumption" min="0"
                    step="any" >
            </div>
            <div class="input-group">
                <label for="juneWater">Water consumption in June:</label>
                <input type="number" id="juneWater" name="june_water" placeholder="Enter June consumption" min="0"
                    step="any" >
            </div>
            <div class="input-group">
                <label for="julyWater">Water consumption in July:</label>
                <input type="number" id="julyWater" name="july_water" placeholder="Enter July consumption" min="0"
                    step="any" >
            </div>
            <div class="input-group">
                <label for="augustWater">Water consumption in August:</label>
                <input type="number" id="augustWater" name="august_water" placeholder="Enter August consumption" min="0"
                    step="any" >
            </div>
            <div class="input-group">
                <label for="septemberWater">Water consumption in September:</label>
                <input type="number" id="septemberWater" name="september_water"
                    placeholder="Enter September consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="octoberWater">Water consumption in October:</label>
                <input type="number" id="octoberWater" name="october_water" placeholder="Enter October consumption"
                    min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="novemberWater">Water consumption in November:</label>
                <input type="number" id="novemberWater" name="november_water" placeholder="Enter November consumption"
                    min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="decemberWater">Water consumption in December:</label>
                <input type="number" id="decemberWater" name="december_water" placeholder="Enter December consumption"
                        min="0" step="any" >
                </div>
            </fieldset>
            <br>

            <!-- Monthly Average Drinking Water Consumption -->
            <fieldset>
            <legend>Monthly drinking water consumption (in liters, L):</legend>
            <!-- Monthly Drinking Water Consumption -->
            <div class="input-group">
                <label for="januaryDrinking">Drinking water consumption in January:</label>
                <input type="number" id="januaryDrinking" name="january_drinking"
                    placeholder="Enter January drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="februaryDrinking">Drinking water consumption in February:</label>
                <input type="number" id="februaryDrinking" name="february_drinking"
                    placeholder="Enter February drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="marchDrinking">Drinking water consumption in March:</label>
                <input type="number" id="marchDrinking" name="march_drinking"
                    placeholder="Enter March drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="aprilDrinking">Drinking water consumption in April:</label>
                <input type="number" id="aprilDrinking" name="april_drinking"
                    placeholder="Enter April drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="mayDrinking">Drinking water consumption in May:</label>
                <input type="number" id="mayDrinking" name="may_drinking"
                    placeholder="Enter May drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="juneDrinking">Drinking water consumption in June:</label>
                <input type="number" id="juneDrinking" name="june_drinking"
                    placeholder="Enter June drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="julyDrinking">Drinking water consumption in July:</label>
                <input type="number" id="julyDrinking" name="july_drinking"
                    placeholder="Enter July drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="augustDrinking">Drinking water consumption in August:</label>
                <input type="number" id="augustDrinking" name="august_drinking"
                    placeholder="Enter August drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="septemberDrinking">Drinking water consumption in September:</label>
                <input type="number" id="septemberDrinking" name="september_drinking"
                    placeholder="Enter September drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="octoberDrinking">Drinking water consumption in October:</label>
                <input type="number" id="octoberDrinking" name="october_drinking"
                    placeholder="Enter October drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="novemberDrinking">Drinking water consumption in November:</label>
                <input type="number" id="novemberDrinking" name="november_drinking"
                    placeholder="Enter November drinking water consumption" min="0" step="any" >
            </div>
            <div class="input-group">
                <label for="decemberDrinking">Drinking water consumption in December:</label>
                <input type="number" id="decemberDrinking" name="december_drinking"
                    placeholder="Enter December drinking water consumption" min="0" step="any" >
            </div>
            </fieldset>
            <br>

           

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg6_js/6.2.1.js"></script>
</body>

</html>