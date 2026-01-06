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

    <form id="activitiesEventsForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">11.3.4 Public access to green spaces</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total number of school activities held -->
            <fieldset>
            <legend>School Activities</legend>
            <div class="input-group">
                <label for="totalActivities">Total number of school activities held at campus open/green spaces:</label>
                <input type="number" id="totalActivities" name="total_activities"
                    placeholder="Enter number of activities" min="0">
            </div>
            <div class="input-group">
                <label for="activitiesList">List of activities:</label>
                <textarea id="activitiesList" name="activities_list" placeholder="List activities" rows="4"
                   ></textarea>
            </div>
            <div class="input-group">
                <label for="activitiesParticipants">Total number of participants in school activities:</label>
                <input type="number" id="activitiesParticipants" name="activities_participants"
                    placeholder="Enter number of participants" min="0">
            </div>
            </fieldset>

            <!-- Total number of events open to the general public -->
            <fieldset>
            <legend>Public Events</legend>
            <div class="input-group">
                <label for="totalPublicEvents">Total number of events open to the general public held at campus
                    open/green spaces:</label>
                <input type="number" id="totalPublicEvents" name="total_public_events"
                    placeholder="Enter number of public events" min="0">
            </div>
            <div class="input-group">
                <label for="publicEventsList">List of events:</label>
                <textarea id="publicEventsList" name="public_events_list" placeholder="List events" rows="4"
                   ></textarea>
            </div>
            <div class="input-group">
                <label for="publicEventsParticipants">Total number of participants in public events:</label>
                <input type="number" id="publicEventsParticipants" name="public_events_participants"
                    placeholder="Enter number of participants" min="0">
            </div>
            </fieldset>
            
            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>
    
        <script src="../../../../../../javascript/sdg11_js/11.3.4.js"></script>

</body>

</html>