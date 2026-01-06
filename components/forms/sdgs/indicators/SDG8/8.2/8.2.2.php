<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/retrieve/sdg8/retrieve_8.2.2.php';
require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('8.2.2', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 8 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg8.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted8.png" type="image/x-icon">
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

    <form id="employeeBenefitsForm" method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2 class="header">8.2.2 Employee benefits</h2>
            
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

            <!-- Total Number of Employees in GSIS -->
            <fieldset>
                <legend>GSIS</legend>
                    <div class="input-group">
                        <label for="gsisMale">Total number of male employees who are members of GSIS:</label>
                        <input type="number" id="gsisMale" name="gsis_male" value="<?php echo $male_emp_gsis; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                    <div class="input-group">
                        <label for="gsisFemale">Total number of female employees who are members of GSIS:</label>
                        <input type="number" id="gsisFemale" name="gsis_female" value="<?php echo $female_emp_gsis; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <!-- Total Number of Employees in SSS -->
            <fieldset>
                <legend>SSS</legend>
            <div class="input-group">
                <label for="sssMale">Total number of male employees who are members of SSS:</label>
                <input type="number" id="sssMale" name="sss_male" value="<?php echo $male_emp_sss; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="sssFemale">Total number of female employees who are members of SSS:</label>
                    <input type="number" id="sssFemale" name="sss_female" value="<?php echo $female_emp_sss; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Total Number of Employees in PhilHealth -->
            <fieldset>
                <legend>PhilHealth</legend>
                    <div class="input-group">
                        <label for="philHealthMale">Total number of male employees who are members of PhilHealth:</label>
                        <input type="number" id="philHealthMale" name="philhealth_male" value="<?php echo $male_emp_philhealth; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                    <div class="input-group">
                        <label for="philHealthFemale">Total number of female employees who are members of PhilHealth:</label>
                        <input type="number" id="philHealthFemale" name="philhealth_female" value="<?php echo $female_emp_philhealth; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <!-- Total Number of Employees in Pag-Ibig -->
            <fieldset>
                <legend>Pag-Ibig</legend>
                    <div class="input-group">
                        <label for="pagIbigMale">Total number of male employees who are members of Pag-Ibig:</label>
                        <input type="number" id="pagIbigMale" name="pagibig_male" value="<?php echo $male_emp_pagibig; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                    <div class="input-group">
                        <label for="pagIbigFemale">Total number of female employees who are members of Pag-Ibig:</label>
                        <input type="number" id="pagIbigFemale" name="pagibig_female" value="<?php echo $female_emp_pagibig; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>
            <br>

            <!-- Percentage of Employee Population -->
            <div class="input-group">
                <label for="gsisPercentage">Percentage of employee population who are members of GSIS:</label>
                <input type="number" id="gsisPercentage" name="gsis_percentage" value="<?php echo $percentage_gsis; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="sssPercentage">Percentage of employee population who are members of SSS:</label>
                <input type="number" id="sssPercentage" name="sss_percentage" value="<?php echo $percentage_sss; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="philHealthPercentage">Percentage of employee population who are members of PhilHealth:</label>
                <input type="number" id="philHealthPercentage" name="philhealth_percentage" value="<?php echo $percentage_philhealth; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="pagIbigPercentage">Percentage of employee population who are members of Pag-Ibig:</label>
                <input type="number" id="pagIbigPercentage" name="pagibig_percentage" value="<?php echo $percentage_pagibig; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()" <?php echo $is_locked ? 'disabled' : ''; ?>><i class="<?php echo $is_locked ? 'fa-solid fa-file-pen' : 'fa-solid fa-pen-field'; ?>"></i> 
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
            url: "../../../../../../process/update/update_8.2.2.php", // Update URL as needed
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