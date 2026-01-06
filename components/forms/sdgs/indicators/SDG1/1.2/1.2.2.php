<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
    <title>SDG 1 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg1.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted1.png" type="image/x-icon">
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

            <h2 class="header">1.2.2 Vouchers for Study Related Expenses</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Vouchers for Books -->
            <fieldset>
            <legend>Vouchers for Books</legend>
            <div class="input-group">
                <label for="student-book-vouchers">Total number of students who received vouchers for books:</label>
                <input type="number" id="student-book-vouchers" name="student_book_vouchers" min="0"
                    placeholder="Enter number of students">
            </div>
            <div class="input-group">
                <label for="total-amount-provided-books">Total amount provided:</label>
                <input type="number" id="total-amount-provided-books" name="total_amount_provided_books" min="0"
                    required placeholder="Enter total amount">
            </div>
            </fieldset>

            <!-- Vouchers for Computers -->
            <fieldset>
            <legend>Vouchers for Computers</legend>
            <div class="input-group">
                <label for="student-computer-vouchers">Total number of students who received vouchers for
                    computers:</label>
                <input type="number" id="student-computer-vouchers" name="student_computer_vouchers" min="0"
                    placeholder="Enter number of students">
            </div>
            <div class="input-group">
                <label for="total-amount-provided-computers">Total amount provided:</label>
                    <input type="number" id="total-amount-provided-computers" name="total_amount_provided_computers" min="0"
                        placeholder="Enter total amount">
                </div>
            </fieldset>

            <!-- Vouchers for School Supplies -->
            <fieldset>
            <legend>Vouchers for School Supplies</legend>
            <div class="input-group">
                <label for="student-school-supplies-vouchers">Total number of students who received vouchers for school
                    supplies:</label>
                <input type="number" id="student-school-supplies-vouchers" name="student_school_supplies_vouchers"
                    min="0"  placeholder="Enter number of students">
            </div>
            <div class="input-group">
                <label for="total-amount-provided-supplies">Total amount provided:</label>
                    <input type="number" id="total-amount-provided-supplies" name="total_amount_provided_supplies" min="0"
                        placeholder="Enter total amount">
                </div>
            </fieldset>

            <br>
            <!-- Submit button -->
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> 
                Submit Data</button>
            </div>
        </div>
    </form>

    <script src="../../../../../../javascript/sdg1_js/1.2.2.js"></script>
</body>

</html>