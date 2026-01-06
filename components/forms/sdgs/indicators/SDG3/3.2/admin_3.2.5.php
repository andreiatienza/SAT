<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/retrieve/sdg3/retrieve_3.2.5.php';
require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('3.2.5', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 3 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg3.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted3.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://site-assets.fontawesome.com/releases/v6.7.2/css/all.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        input[disabled], select[disabled], textarea[disabled] {
            background-color: #f8f9fa !important;
            cursor: not-allowed !important;
            opacity: 0.6;
        }
        
        .locked-indicator {
            position: relative;
        }
        
        .locked-indicator::before {
            content: "🔒 LOCKED";
            position: absolute;
            top: -10px;
            right: 10px;
            background: #dc3545;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .locked-message {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        
        .locked-message i {
            color: #856404;
            margin-right: 8px;
        }
        
        .submit-btn[disabled] {
            background-color: #ff6b6b !important;
            color: white !important;
            cursor: not-allowed !important;
            border: none !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1) !important;
        }
        
        .submit-btn[disabled] i {
            color: white !important;
        }
    </style>
</head>

<body>

    <a href="../../../../../../pages/admin/edit_data/admin_edit.php" class="back-button fade-in">
        <i class="fas fa-arrow-left"></i> Back
    </a>

    <form id="ppaForm" method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">

            <h2 class="header">3.2.5 Sexual and Reproductive Health Care Services for Employees</h2>
            
            <?php if ($is_locked): ?>
                <div class="locked-message">
                    <i class="fas fa-lock"></i> This indicator is currently LOCKED for <?php echo $current_campus; ?> - <?php echo $current_year; ?>. You can view the data and filter by different years, but cannot make changes.<br>
                    Contact CSD administrator to unlock this indicator.
                </div>
            <?php endif; ?>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year" id="year" onchange="filterYear(this.value)" <?php echo getYearSelectorAttributes($is_locked); ?>>
                    <option selected hidden disabled value="">Select Year</option>
                    <?php generateYearFilter() ?>
                </select>
            </div>

            <fieldset>
                <legend>Sexually Active Employees:</legend>
                <div class="input-group">
                    <label for="sexuallyActiveEmployees" id="labelSexuallyActiveEmployees">Total number of employees
                        that
                        are sexually active:</label>
                    <input type="number" id="sexuallyActiveEmployees" name="sexually_active_employees"
                        value="<?php echo $total_emp_sexually_active; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Pregnant Employees:</legend>
                <div class="input-group">
                    <label for="pregnantEmployees" id="labelPregnantEmployees">Total number of pregnant
                        employees:</label>
                    <input type="number" id="pregnantEmployees" name="pregnant_employees"
                        value="<?php echo $total_emp_pregnant; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Employees who have already given birth:</legend>
                <div class="input-group">
                    <label for="employeesGivenBirth" id="labelEmployeesGivenBirth">Total number of employees who have
                        already given birth:</label>
                    <input type="number" id="employeesGivenBirth" name="employees_given_birth"
                        value="<?php echo $total_emp_given_birth; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Employees with pregnancy loss:</legend>
                <div class="input-group">
                    <label for="employeesPregnancyLoss" id="labelEmployeesPregnancyLoss">Total number of employees with
                        pregnancy loss:</label>
                    <input type="number" id="employeesPregnancyLoss" name="employees_pregnancy_loss"
                        value="<?php echo $total_emp_pregnancy_loss; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Employees who have impregnated someone:</legend>
                <div class="input-group">
                    <div class="input-group">
                        <label for="employeesImpregnatedSomeone" id="labelEmployeesImpregnatedSomeone">Total number of
                            employees
                            who have impregnated someone:</label>
                        <input type="number" id="employeesImpregnatedSomeone" name="employees_impregnated_someone"
                            value="<?php echo $total_emp_impregnated; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <fieldset>
                <legend>HIV/AIDS Tested Employees:</legend>
                <div class="input-group">
                    <label for="employeesTestedHIV" id="labelEmployeesTestedHIV">Total number of employees that have
                        been
                        tested for HIV/AIDS:</label>
                    <input type="number" id="employeesTestedHIV" name="employees_tested_hiv"
                        value="<?php echo $total_emp_tested_hiv_aids; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Statistics:</legend>
                <div class="input-group">
                    <label for="percentageSexuallyActive" id="labelPercentageSexuallyActive">Percentage of the
                        employee’s
                        population is sexually active:</label>
                    <input type="text" id="percentageSexuallyActive" name="percentage_sexually_active"
                        value="<?php echo $percent_emp_sexually_active; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="percentagePregnant" id="labelPercentagePregnant">Percentage of the female employee’s
                        population is currently pregnant:</label>
                    <input type="text" id="percentagePregnant" name="percentage_pregnant"
                        value="<?php echo $percent_emp_pregnant; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="percentageGivenBirth" id="labelPercentageGivenBirth">Percentage of the female employee’s
                        population have already given birth:</label>
                    <input type="text" id="percentageGivenBirth" name="percentage_given_birth"
                        value="<?php echo $percent_emp_given_birth; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="percentagePregnancyLoss" id="labelPercentagePregnancyLoss">Percentage of the female
                        employee’s population have experienced pregnancy loss:</label>
                    <input type="text" id="percentagePregnancyLoss" name="percentage_pregnancy_loss"
                        value="<?php echo $percent_emp_pregnancy_loss; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="percentageImpregnated" id="labelPercentageImpregnated">Percentage of the male employee’s
                        population have impregnated someone:</label>
                    <input type="text" id="percentageImpregnated" name="percentage_impregnated"
                        value="<?php echo $percent_emp_impregnant; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="percentageTestedHIV" id="labelPercentageTestedHIV">Percentage of the male/female
                        employee’s
                        population have been tested for HIV/AIDS:</label>
                    <input type="text" id="percentageTestedHIV" name="percentage_tested_hiv"
                        value="<?php echo $percent_emp_hiv_test; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()" <?php echo $is_locked ? 'disabled' : ''; ?>><i
                        class="<?php echo $is_locked ? 'fa-solid fa-file-pen' : 'fa-solid fa-pen-field'; ?>"></i>
                    <?php echo $is_locked ? 'Locked - Cannot Update' : 'Update Data'; ?></button>
            </div>
        </div>
    </form>

    <script>

        function confirmSubmission() {
            Swal.fire({
                title: "Are you sure?",
                text: "Once submitted, you will not be able to change the data!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3e8e41",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, submit it!",
                cancelButtonText: "No, cancel!",
            }).then((result) => {
                if (result.isConfirmed) {
                    submitForm();
                }
            });
        }

        function submitForm() {
            var formData = new FormData($("form")[0]);

            $.ajax({
                type: "POST",
                url: "../../../../../../process/update/update_3.2.5.php", // Update URL as needed
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function (response) {
                    console.log("Response from server:", response);

                    if (response.success) {
                        Swal.fire("Success!", response.message, "success");
                    } else {
                        Swal.fire(
                            "Error!",
                            response.message || "An unknown error occurred",
                            "error"
                        );
                    }
                },
                error: function (xhr, status, error) {
                    console.error("AJAX error:", status, error);
                    console.log("Response text:", xhr.responseText);

                    Swal.fire(
                        "Error!",
                        "There was an error submitting your data. Please try again later.",
                        "error"
                    );
                },
            });
        }
    </script>

    <script src="../../../../../../javascript/yearFilter.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>