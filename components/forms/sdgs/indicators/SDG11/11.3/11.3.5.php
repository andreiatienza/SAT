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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>

    <form id="performancesDonationsForm" enctype="multipart/form-data" method="POST">
        <!-- Update action as needed -->

        <div class="research-form fade-in">
            <h2 class="header">11.3.5 Arts and Heritage Contribution</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year" required>
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of performances -->
            <div class="input-group">
                <label for="malePerformers">Male:</label>
                <input type="number" id="malePerformers" name="male_performers"
                    placeholder="Enter number of male performers" min="0" required>
            </div>
            <div class="input-group">
                <label for="femalePerformers">Female:</label>
                <input type="number" id="femalePerformers" name="female_performers"
                    placeholder="Enter number of female performers" min="0" required>
            </div>

            <fieldset>
            <legend>Campus Choir Performances</legend>
            <div class="input-group">
                <label for="choirInternal">Total number of internal choir performances:</label>
                <input type="number" id="choirInternal" name="choir_internal"
                    placeholder="Enter number of internal choir performances" min="0" required>
            </div>
            <div class="input-group">
                <label for="choirExternal">Total number of external choir performances:</label>
                <input type="number" id="choirExternal" name="choir_external"
                    placeholder="Enter number of external choir performances" min="0" required>
            </div>
            <div class="input-group">
                <label for="choirEventsList">List of choir events:</label>
                <textarea id="choirEventsList" name="choir_events_list" placeholder="List choir events" rows="4"
                    required></textarea>
            </div>
            </fieldset>

            <fieldset>
            <legend>Campus Theater Performances</legend>
            <div class="input-group">
                <label for="theaterInternal">Total number of internal theater performances:</label>
                <input type="number" id="theaterInternal" name="theater_internal"
                    placeholder="Enter number of internal theater performances" min="0" required>
            </div>
            <div class="input-group">
                <label for="theaterExternal">Total number of external theater performances:</label>
                <input type="number" id="theaterExternal" name="theater_external"
                    placeholder="Enter number of external theater performances" min="0" required>
            </div>
            <div class="input-group">
                <label for="theaterEventsList">List of theater events:</label>
                <textarea id="theaterEventsList" name="theater_events_list" placeholder="List theater events" rows="4"
                    required></textarea>
            </div>
            </fieldset>

            <fieldset>
            <legend>Campus Dance Performances</legend>
            <div class="input-group">
                <label for="danceInternal">Total number of internal dance performances:</label>
                <input type="number" id="danceInternal" name="dance_internal"
                    placeholder="Enter number of internal dance performances" min="0" required>
            </div>
            <div class="input-group">
                <label for="danceExternal">Total number of external dance performances:</label>
                <input type="number" id="danceExternal" name="dance_external"
                    placeholder="Enter number of external dance performances" min="0" required>
            </div>
            <div class="input-group">
                <label for="danceEventsList">List of dance events:</label>
                <textarea id="danceEventsList" name="dance_events_list" placeholder="List dance events" rows="4"
                    required></textarea>
            </div>
            </fieldset>

            <fieldset>
            <legend>Campus Band Performances</legend>
            <div class="input-group">
                <label for="bandInternal">Total number of internal band performances:</label>
                <input type="number" id="bandInternal" name="band_internal"
                    placeholder="Enter number of internal band performances" min="0" required>
            </div>
            <div class="input-group">
                <label for="bandExternal">Total number of external band performances:</label>
                <input type="number" id="bandExternal" name="band_external"
                    placeholder="Enter number of external band performances" min="0" required>
            </div>
            <div class="input-group">
                <label for="bandEventsList">List of band events:</label>
                <textarea id="bandEventsList" name="band_events_list" placeholder="List band events" rows="4"
                    required></textarea>
            </div>
            </fieldset>

            <div class="input-group">
                <label for="evidence1">Evidence</label>
                <span class="selection-reminder">Donations to Community Museums</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul>
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>
            <br>

            <fieldset>
            <legend>Donations to Community Museums</legend>
            <div class="input-group">
                <label for="donatedPaintings">Total number of donated paintings and sculptures to community museums:</label>
                <input type="number" id="donatedPaintings" name="donated_paintings"
                    placeholder="Enter number of donated paintings and sculptures" min="0" required>
            </div>
            <div class="input-group">
                <label for="donationValue">Total amount value of donated paintings and sculptures:</label>
                <input type="number" id="donationValue" name="donation_value"
                    placeholder="Enter total value of donations" min="0" required>
            </div>
            </fieldset>

            <div class="input-group">
                <label for="evidence2">Evidence</label>
                <span class="selection-reminder">Other Donations</span>
                <div class="file-input-container">
                    <input type="file" id="evidence2" name="evidence2[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence2', 'fileList2')" />
                </div>
                <ul id="fileList2"></ul>
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <br><br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg11_js/11.3.5.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>