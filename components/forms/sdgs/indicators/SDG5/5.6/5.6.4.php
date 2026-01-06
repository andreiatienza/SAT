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

    <form id="leaveAvailmentForm" method="POST">

        <div class="research-form fade-in">

            <h2 class="header">5.6.4 Leave privileges of employees</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Total Number of Paternity Leave Availed -->
            <div class="input-group">
                <label for="totalPaternityLeave">Total number of paternity leave availed in the campus:</label>
                <input type="number" id="totalPaternityLeave" name="total_paternity_leave"
                    placeholder="Enter total paternity leave" min="0">
            </div>

            <!-- Total Equivalent Amount of Paternity Leave Availed -->
            <div class="input-group">
                <label for="totalPaternityLeaveAmount">Total equivalent amount of paternity leave availed:</label>
                <input type="number" id="totalPaternityLeaveAmount" name="total_paternity_leave_amount"
                    placeholder="Enter total amount" min="0">
            </div>

            <!-- Total Number of Maternity Leave Availed -->
            <div class="input-group">
                <label for="totalMaternityLeave">Total number of maternity leave availed in the campus:</label>
                <input type="number" id="totalMaternityLeave" name="total_maternity_leave"
                    placeholder="Enter total maternity leave" min="0">
            </div>

            <!-- Total Equivalent Amount of Maternity Leave Availed -->
            <div class="input-group">
                <label for="totalMaternityLeaveAmount">Total equivalent amount of maternity leave availed:</label>
                <input type="number" id="totalMaternityLeaveAmount" name="total_maternity_leave_amount"
                    placeholder="Enter total amount" min="0">
            </div>

            <!-- Total Number of Solo Parent Leave Availed -->
            <div class="input-group">
                <label for="totalSoloParentLeave">Total number of solo parent leave availed in the campus:</label>
                <input type="number" id="totalSoloParentLeave" name="total_solo_parent_leave"
                    placeholder="Enter total solo parent leave" min="0">
            </div>

            <!-- Total Equivalent Amount of Solo Parent Leave Availed -->
            <div class="input-group">
                <label for="totalSoloParentLeaveAmount">Total equivalent amount of solo parent leave availed:</label>
                <input type="number" id="totalSoloParentLeaveAmount" name="total_solo_parent_leave_amount"
                    placeholder="Enter total amount" min="0">
            </div>

            <!-- Total Number of 10-day VAWC Leave Availed -->
            <div class="input-group">
                <label for="totalVAWCLeave">Total number of 10-day VAWC leave availed in the campus:</label>
                <input type="number" id="totalVAWCLeave" name="total_vawc_leave" placeholder="Enter total VAWC leave"
                    min="0">
            </div>

            <!-- Total Equivalent Amount of 10-day VAWC Leave Availed -->
            <div class="input-group">
                <label for="totalVAWCLeaveAmount">Total equivalent amount of 10-day VAWC leave availed:</label>
                <input type="number" id="totalVAWCLeaveAmount" name="total_vawc_leave_amount"
                    placeholder="Enter total amount" min="0">
            </div>

            <!-- Total Number of Special Leave Benefits for Women Availed -->
            <div class="input-group">
                <label for="totalSpecialLeave">Total number of special leave benefits for women availed in the
                    campus:</label>
                <input type="number" id="totalSpecialLeave" name="total_special_leave"
                    placeholder="Enter total special leave" min="0">
            </div>

            <!-- Total Equivalent Amount of Special Leave Benefits for Women Availed -->
            <div class="input-group">
                <label for="totalSpecialLeaveAmount">Total equivalent amount of special leave benefits for women
                    availed:</label>
                <input type="number" id="totalSpecialLeaveAmount" name="total_special_leave_amount"
                    placeholder="Enter total amount" min="0">
            </div>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">Leave privileges report of faculty and employee</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
    <script src="../../../../../../javascript/sdg5_js/5.6.4.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
