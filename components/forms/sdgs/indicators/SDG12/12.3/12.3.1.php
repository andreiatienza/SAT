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
    <title>SDG 12 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg12.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted12.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="campusWasteManagementForm" method="POST">

        <div class="research-form">
            <h2>12.3.1 Waste tracking</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
                <legend>Amount of campus waste generated</legend>
                <div class="input-group">
                    <label for="TotalWasteJan">Total amount of campus waste generated in January (kg):</label>
                    <input type="number" id="TotalWasteJan" name="waste_jan_total" placeholder="Enter total amount of waste in January"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteFeb">Total amount of campus waste generated in February (kg):</label>
                    <input type="number" id="TotalWasteFeb" name="waste_feb_total" placeholder="Enter total amount of waste in February"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteMar">Total amount of campus waste generated in March (kg):</label>
                    <input type="number" id="TotalWasteMar" name="waste_mar_total" placeholder="Enter total amount of waste in March"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteApr">Total amount of campus waste generated in April (kg):</label>
                    <input type="number" id="TotalWasteApr" name="waste_apr_total" placeholder="Enter total amount of waste in April"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteMay">Total amount of campus waste generated in May (kg):</label>
                    <input type="number" id="TotalWasteMay" name="waste_may_total" placeholder="Enter total amount of waste in May"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteJun">Total amount of campus waste generated in June (kg):</label>
                    <input type="number" id="TotalWasteJun" name="waste_jun_total" placeholder="Enter total amount of waste in June"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteJul">Total amount of campus waste generated in July (kg):</label>
                    <input type="number" id="TotalWasteJul" name="waste_jul_total" placeholder="Enter total amount of waste in July"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteAug">Total amount of campus waste generated in August (kg):</label>
                    <input type="number" id="TotalWasteAug" name="waste_aug_total" placeholder="Enter total amount of waste in August"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteSep">Total amount of campus waste generated in September (kg):</label>
                    <input type="number" id="TotalWasteSep" name="waste_sep_total" placeholder="Enter total amount of waste in September"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteOct">Total amount of campus waste generated in October (kg):</label>
                    <input type="number" id="TotalWasteOct" name="waste_oct_total" placeholder="Enter total amount of waste in October"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteNov">Total amount of campus waste generated in November (kg):</label>
                    <input type="number" id="TotalWasteNov" name="waste_nov_total" placeholder="Enter total amount of waste in November"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="TotalWasteDec">Total amount of campus waste generated in December (kg):</label>
                    <input type="number" id="TotalWasteDec" name="waste_dec_total" placeholder="Enter total amount of waste in December"
                        min="0" step="0.01">
                </div>
            </fieldset>

            <fieldset>
                <legend>Municipal Solid Waste (MSW)</legend>
                <div class="input-group">
                    <label for="biodegradable">Biodegradable Waste (kg):</label>
                    <input type="number" id="biodegradable" name="biodegradable" placeholder="Enter biodegradable waste"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="recyclableWaste">Recyclable Waste (kg):</label>
                    <input type="number" id="recyclableWaste" name="recyclableWaste" placeholder="Enter recyclable waste"
                        min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="agriculturalWaste">Agricultural Waste (kg):</label>
                    <input type="number" id="agriculturalWaste" name="agriculturalWaste"
                        placeholder="Enter agricultural waste" min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="specialWaste">Special Waste (kg):</label>
                    <input type="number" id="specialWaste" name="specialWaste" placeholder="Enter special waste" min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="industrialWaste">Industrial Waste (kg):</label>
                    <input type="number" id="industrialWaste" name="industrialWaste" placeholder="Enter industrial waste" min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="residualWaste">Residual Waste (kg):</label>
                    <input type="number" id="residualWaste" name="residualWaste" placeholder="Enter residual waste" min="0" step="0.01">
                </div>
            </fieldset>

            <fieldset>
                <legend>Amount of waste recycled</legend>
                <div class="input-group">
                    <label for="janRecycled">Total amount of waste recycled in January (kg):</label>
                <input type="number" id="janRecycled" name="january_rec" placeholder="Enter amount waste recycled in January" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="febRecycled">Total amount of waste recycled in February (kg):</label>
                <input type="number" id="febRecycled" name="february_rec" placeholder="Enter amount waste recycled in February" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="marRecycled">Total amount of waste recycled in March (kg):</label>
                <input type="number" id="marRecycled" name="mar_rec" placeholder="Enter amount waste recycled in March" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="aprRecycled">Total amount of waste recycled in April (kg):</label>
                <input type="number" id="aprRecycled" name="apr_rec" placeholder="Enter amount waste recycled in April" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="mayRecycled">Total amount of waste recycled in May (kg):</label>
                <input type="number" id="mayRecycled" name="may_rec" placeholder="Enter amount waste recycled in May" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="junRecycled">Total amount of waste recycled in June (kg):</label>
                <input type="number" id="junRecycled" name="jun_rec" placeholder="Enter amount waste recycled in June" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="julRecycled">Total amount of waste recycled in July (kg):</label>
                <input type="number" id="julRecycled" name="jul_rec" placeholder="Enter amount waste recycled in July" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="augRecycled">Total amount of waste recycled in August (kg):</label>
                <input type="number" id="augRecycled" name="aug_rec" placeholder="Enter amount waste recycled in August" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="sepRecycled">Total amount of waste recycled in September (kg):</label>
                <input type="number" id="sepRecycled" name="sep_rec" placeholder="Enter amount waste recycled in September" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="octRecycled">Total amount of waste recycled in October (kg):</label>
                <input type="number" id="octRecycled" name="oct_rec" placeholder="Enter amount waste recycled in October" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="novRecycled">Total amount of waste recycled in November (kg):</label>
                <input type="number" id="novRecycled" name="nov_rec" placeholder="Enter amount waste recycled in November" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="decRecycled">Total amount of waste recycled in December (kg):</label>
                <input type="number" id="decRecycled" name="dec_rec" placeholder="Enter amount waste recycled in December" min="0" step="0.01">
            </div>
            </fieldset>


            <fieldset>
                <legend>Amount of waste sent to landfill</legend>
                <div class="input-group">
                    <label for="januaryLandfill">Total amount of waste sent to landfill in January (kg):</label>
                <input type="number" id="januaryLandfill" name="janLandfill" placeholder="Enter amount waste sent to landfill in January" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="februaryLandfill">Total amount of waste sent to landfill in February (kg):</label>
                <input type="number" id="februaryLandfill" name="febLandfill" placeholder="Enter amount waste sent to landfill in February" min="0" step="0.01">    
            </div>
            <div class="input-group">
                <label for="marLandfill">Total amount of waste sent to landfill in March (kg):</label>
                <input type="number" id="marLandfill" name="marLandfill" placeholder="Enter amount waste sent to landfill in March" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="aprLandfill">Total amount of waste sent to landfill in April (kg):</label>
                <input type="number" id="aprLandfill" name="aprLandfill" placeholder="Enter amount waste sent to landfill in April" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="mayLandfill">Total amount of waste sent to landfill in May (kg):</label>
                <input type="number" id="mayLandfill" name="mayLandfill" placeholder="Enter amount waste sent to landfill in May" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="junLandfill">Total amount of waste sent to landfill in June (kg):</label>
                <input type="number" id="junLandfill" name="junLandfill" placeholder="Enter amount waste sent to landfill in June" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="julLandfill">Total amount of waste sent to landfill in July (kg):</label>
                <input type="number" id="julLandfill" name="julLandfill" placeholder="Enter amount waste sent to landfill in July" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="augLandfill">Total amount of waste sent to landfill in August (kg):</label>
                <input type="number" id="augLandfill" name="augLandfill" placeholder="Enter amount waste sent to landfill in August" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="sepLandfill">Total amount of waste sent to landfill in September (kg):</label>
                <input type="number" id="sepLandfill" name="sepLandfill" placeholder="Enter amount waste sent to landfill in September" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="octLandfill">Total amount of waste sent to landfill in October (kg):</label>
                <input type="number" id="octLandfill" name="octLandfill" placeholder="Enter amount waste sent to landfill in October" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="novLandfill">Total amount of waste sent to landfill in November (kg):</label>
                <input type="number" id="novLandfill" name="novLandfill" placeholder="Enter amount waste sent to landfill in November" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="decLandfill">Total amount of waste sent to landfill in December (kg):</label>
                <input type="number" id="decLandfill" name="decLandfill" placeholder="Enter amount waste sent to landfill in December" min="0" step="0.01">
            </div>
            </fieldset>

            <fieldset>
                <legend>Campus income from recyclables</legend>
                <div class="input-group">
                    <label for="januaryRecyclableIncome">Total amount of income from recyclables in January (₱):</label>
                <input type="number" id="januaryRecyclableIncome" name="jan_rec_income" placeholder="Enter income from recyclables in January" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="februaryRecyclableIncome">Total amount of income from recyclables in February (₱):</label>
                <input type="number" id="februaryRecyclableIncome" name="feb_rec_income" placeholder="Enter income from recyclables in February" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="marRecyclableIncome">Total amount of income from recyclables in March (₱):</label>
                <input type="number" id="marRecyclableIncome" name="mar_rec_income" placeholder="Enter income from recyclables in March" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="aprRecyclableIncome">Total amount of income from recyclables in April (₱):</label>
                <input type="number" id="aprRecyclableIncome" name="apr_rec_income" placeholder="Enter income from recyclables in April" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="mayRecyclableIncome">Total amount of income from recyclables in May (₱):</label>
                <input type="number" id="mayRecyclableIncome" name="may_rec_income" placeholder="Enter income from recyclables in May" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="junRecyclableIncome">Total amount of income from recyclables in June (₱):</label>
                <input type="number" id="junRecyclableIncome" name="jun_rec_income" placeholder="Enter income from recyclables in June" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="julRecyclableIncome">Total amount of income from recyclables in July (₱):</label>
                <input type="number" id="julRecyclableIncome" name="jul_rec_income" placeholder="Enter income from recyclables in July" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="augRecyclableIncome">Total amount of income from recyclables in August (₱):</label>
                <input type="number" id="augRecyclableIncome" name="aug_rec_income" placeholder="Enter income from recyclables in August" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="sepRecyclableIncome">Total amount of income from recyclables in September (₱):</label>
                <input type="number" id="sepRecyclableIncome" name="sep_rec_income" placeholder="Enter income from recyclables in September" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="octRecyclableIncome">Total amount of income from recyclables in October (₱):</label>
                <input type="number" id="octRecyclableIncome" name="oct_rec_income" placeholder="Enter income from recyclables in October" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="novRecyclableIncome">Total amount of income from recyclables in November (₱):</label>
                <input type="number" id="novRecyclableIncome" name="nov_rec_income" placeholder="Enter income from recyclables in November" min="0" step="0.01">
            </div>
            <div class="input-group">
                <label for="decRecyclableIncome">Total amount of income from recyclables in December (₱):</label>
                <input type="number" id="decRecyclableIncome" name="dec_rec_income" placeholder="Enter income from recyclables in December" min="0" step="0.01">
            </div>
            </fieldset>


            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg12_js/12.3.1.js"></script>
</body>

</html>