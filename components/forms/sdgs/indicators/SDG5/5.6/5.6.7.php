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
    <title>SDG 5 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg5.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted5.png" type="image/x-icon">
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

    <form id="childcareFacilityUsageStaffFacultyForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">5.6.7 Childcare facilities for staff and faculty</h2>
            
             <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total Number of Staff and Faculty who Use the Childcare Facility -->
            <div class="input-group">
                <label for="totalStaffFacultyUsingChildcare">Total number of staff and faculty who use the childcare
                    facility (monthly):</label>
                <input type="number" id="totalStaffFacultyUsingChildcare" name="total_staff_faculty_using_childcare"
                    placeholder="Enter total staff and faculty" min="0" required>
            </div>

            <div class="input-group">
                <label for="paidFreeStaffFaculty">How do you access childcare facility:<br> <span class="selection-reminder">Please select an option below</span></label>
                <select id="paidFreeStaffFaculty" name="paid_free_staff_faculty">
                    <option value="">Select an option</option>
                    <option value="Paid">Paid</option>
                    <option value="Free">Free</option>
                </select>
            </div>

            <!-- Total Amount of Income from Paid Users -->
            <div class="input-group">
                <label for="totalIncomeFromPaidStaffFaculty">If paid, provide total amount of income:</label>
                <input type="number" id="totalIncomeFromPaidStaffFaculty" name="total_income_from_paid_staff_faculty"
                    placeholder="Enter total income" min="0" required>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg5_js/5.6.7.js"></script>
    <script src="../../../../../../javascript/fundSourceHandler.js"></script>
</body>

</html>