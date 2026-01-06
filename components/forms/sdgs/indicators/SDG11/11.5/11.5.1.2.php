<?php
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/retrieve/sdg11/retrieve_11.5.1.2.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('11.5.1.2', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 11 Indicator</title>
    <link rel="stylesheet" href="../../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg11.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted11.png" type="image/x-icon">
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

    <form id="employeeCommutingForm" method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2 class="header">11.5.1.2 Employee commuting practices</h2>
            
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

             <!-- Total number of employees who walk to school -->
            <fieldset>
                <legend>employees who walk to school</legend>
            <div class="input-group">
                <label for="walkMale">Total number of male employees who walk to school:</label>
                <input type="number" id="walkMale" name="walk_male" value="<?php echo $male_emp_walk; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="walkFemale">Total number of female employees who walk to school:</label>
                    <input type="number" id="walkFemale" name="walk_female" value="<?php echo $female_emp_walk; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Total number of employees who use bicycle -->
            <fieldset>
                <legend>employees who use bicycle</legend>

            <div class="input-group">
                <label for="bicycleMale">Total number of male employees who use bicycle:</label>
                <input type="number" id="bicycleMale" name="bicycle_male" value="<?php echo $male_emp_bike; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="bicycleFemale">Total number of female employees who use bicycle:</label>
                    <input type="number" id="bicycleFemale" name="bicycle_female" value="<?php echo $female_emp_bike; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Total number of employees who commute -->
            <fieldset>
                <legend>employees who commute</legend>
            <div class="input-group">
                <label for="commuteMale">Total number of male employees who commute:</label>
                <input type="number" id="commuteMale" name="commute_male" value="<?php echo $male_emp_commute; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="commuteFemale">Total number of female employees who commute:</label>
                <input type="number" id="commuteFemale" name="commute_female" value="<?php echo $female_emp_commute; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Total number of employees who use their own vehicle -->
            <fieldset>
                <legend>employees who use their own vehicle</legend>

            <div class="input-group">
                <label for="vehicleMale">Total number of male employees who use their own vehicle:</label>
                <input type="number" id="vehicleMale" name="vehicle_male" value="<?php echo $male_emp_vehicle; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="vehicleFemale">Total number of female employees who use their own vehicle:</label>
                <input type="number" id="vehicleFemale" name="vehicle_female" value="<?php echo $female_emp_vehicle; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Total number of employees who carpool -->
            <fieldset>
                <legend>employees who carpool</legend>
            <div class="input-group">
                <label for="carpoolMale">Total number of male employees who carpool:</label>
                <input type="number" id="carpoolMale" name="carpool_male" value="<?php echo $male_emp_carpool; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="carpoolFemale">Total number of female employees who carpool:</label>
                <input type="number" id="carpoolFemale" name="carpool_female" value="<?php echo $female_emp_carpool; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Percentages -->
            <div class="input-group">
                <label for="walkPercentage">Percentage of total empent population that walks to school:</label>
                <input type="number" id="walkPercentage" name="walk_percentage" value="<?php echo $percent_emp_walk; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bicyclePercentage">Percentage of total empent population that uses bicycle to go to school:</label>
                <input type="number" id="bicyclePercentage" name="bicycle_percentage" value="<?php echo $percent_emp_bike; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="commutePercentage">Percentage of total empent population that commutes to school:</label>
                <input type="number" id="commutePercentage" name="commute_percentage" value="<?php echo $percent_emp_commute; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="ownVehiclePercentage">Percentage of total empent population that uses their own vehicle to go to school:</label>
                <input type="number" id="ownVehiclePercentage" name="own_vehicle_percentage" value="<?php echo $percent_emp_own; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="carpoolPercentage">Percentage of total empent population that carpools with relatives/friends to go to school:</label>
                <input type="number" id="carpoolPercentage" name="carpool_percentage" value="<?php echo $percent_emp_carpool; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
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
            url: "../../../../../../process/update/update_11.5.1.2.php", // Update URL as needed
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