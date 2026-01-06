<?php
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/retrieve/sdg10/retrieve_10.3.2.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('10.3.2', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 10 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg10.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted10.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://site-assets.fontawesome.com/releases/v6.7.2/css/all.css">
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

    <form id="employeesWithDisabilitiesForm" method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2>10.3.2 Proportion of employees with disabilities</h2>
            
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

            <!-- Total Number of Employees with Disabilities -->
            <fieldset>
                <legend>Employees with Disabilities</legend>

            <!-- Gender Distribution -->
            <div class="input-group">
                <label for="maleEmployeesWithDisabilities">Total number of male employees with disabilities:</label>
                <input type="number" id="maleEmployeesWithDisabilities" name="male_employees_with_disabilities"
                value="<?php echo $total_male_disability_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="femaleEmployeesWithDisabilities">Total number of female employees with disabilities:</label>
                <input type="number" id="femaleEmployeesWithDisabilities" name="female_employees_with_disabilities"
                value="<?php echo $total_female_disability_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            </fieldset>

            <!-- Categories of Disabilities -->
            <fieldset>
                <legend>Categories of Disabilities</legend>
                <div class="input-group">
                    <label for="psychiatricDisorder">Psychiatric disorder:</label>
                <input type="number" id="psychiatricDisorder" name="psychiatric_disorder"
                value="<?php echo $total_employees_with_psychiatric_disorder; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="chronicIllnessDisability">Disability caused by chronic illness:</label>
                <input type="number" id="chronicIllnessDisability" name="chronic_illness_disability"
                value="<?php echo $total_employees_with_chronic_illness; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="learningDisability">Learning disability:</label>
                <input type="number" id="learningDisability" name="learning_disability"
                value="<?php echo $total_employees_with_learning_disability; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="visualDisability">Visual disability:</label>
                <input type="number" id="visualDisability" name="visual_disability"
                value="<?php echo $total_employees_with_visual_disability; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="orthopedicDisability">Orthopedic/Locomotor disability:</label>
                <input type="number" id="orthopedicDisability" name="orthopedic_disability"
                value="<?php echo $total_employees_with_orthopedic_disability; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="communicationDisability">Communication disability:</label>
                <input type="number" id="communicationDisability" name="communication_disability"
                value="<?php echo $total_employees_with_communication_disability; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="congenitalDisability">Congenital:</label>
                <input type="number" id="congenitalDisability" name="congenital_disability"
                value="<?php echo $total_employees_with_congenital_disability; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            </fieldset>
            <!-- Percentage of PWDs -->
            <div class="input-group">
                <label for="percentagePWDs">Percentage of the employee population that belongs to PWDs:</label>
                <input type="number" id="percentagePWDs" name="percentage_pwds"
                value="<?php echo $percent_emp_pwd; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <!-- Total Number of PWD Employees with ID -->
            <div class="input-group">
                <label for="totalPWDEmployeesWithID">Total number of PWD employees that have PWD ID:</label>
                <input type="number" id="totalPWDEmployeesWithID" name="total_pwd_employees_with_id"
                value="<?php echo $total_employee_pwd_id; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <!-- Percentage of PWD Employees with ID -->
            <div class="input-group">
                <label for="percentagePWDEmployeesWithID">Percentage of the PWD employee population that have a PWD ID:</label>
                <input type="number" id="percentagePWDEmployeesWithID" name="percentage_pwd_employees_with_id"
                value="<?php echo $percent_emp_pwd_id; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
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
            url: "../../../../../../process/update/update_10.3.2.php", // Update URL as needed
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
</body>

</html>