<?php
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/retrieve/sdg11/retrieve_11.5.5.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('11.5.5', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Employee Housing Data Collection</title>
  <link rel="stylesheet" href="../../../../../../styles/indicator.css">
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

  <form id="employeeHousingForm" method="POST">


    <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
        
        <h2 class="header">11.5.5 Affordable housing for employees</h2>
        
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
            
      <!-- Total number of employees provided with housing -->
       <fieldset>
            <legend>Employees provided with housing</legend>

      <div class="input-group">
        <label for="maleHousing">Total number of male employees provided with housing:</label>
        <input type="number" id="maleHousing" name="male_housing" value="<?php echo $male_emp_own_house; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
      </div>

      <div class="input-group">
        <label for="femaleHousing">Total number of female employees provided with housing:</label>
        <input type="number" id="femaleHousing" name="female_housing" value="<?php echo $female_emp_own_house; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
        </div>
          </fieldset>

        <fieldset>
            <legend>Employees living with their relatives</legend>

            <div class="input-group">
                <label for="maleLivingWithRelatives">Total number of male employees living with their relatives:</label>
                <input type="number" id="maleLivingWithRelatives" name="male_living_with_relatives" value="<?php echo $male_emp_living_relatives; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="femaleLivingWithRelatives">Total number of female employees living with their relatives:</label>
                <input type="number" id="femaleLivingWithRelatives" name="female_living_with_relatives" value="<?php echo $female_emp_living_relatives; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
        </fieldset>

        <fieldset>
            <legend>Employees stays at their boarding house</legend>
            <div class="input-group">
                <label for="maleBoardingHouse">Total number of male employees who stay at their boarding house:</label>
                <input type="number" id="maleBoardingHouse" name="male_boarding_house" value="<?php echo $male_emp_board_house; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="femaleBoardingHouse">Total number of female employees who stay at their boarding house:</label>
                <input type="number" id="femaleBoardingHouse" name="female_boarding_house" value="<?php echo $female_emp_board_house; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
        </fieldset>

        <fieldset>
            <legend>Employees who rents apartment</legend>
            <div class="input-group">
                <label for="maleRentsApartment">Total number of male employees who rents apartment:</label>
                <input type="number" id="maleRentsApartment" name="male_rents_apartment" value="<?php echo $male_emp_apartment; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="femaleRentsApartment">Total number of female employees who rents apartment:</label>
                <input type="number" id="femaleRentsApartment" name="female_rents_apartment" value="<?php echo $female_emp_apartment; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
        </fieldset>

        <fieldset>
            <legend>Employees who stays at dormitory</legend>
            <div class="input-group">
                <label for="maleDormitory">Total number of male employees who stays at dormitory:</label>
                <input type="number" id="maleDormitory" name="male_dormitory" value="<?php echo $male_emp_dormitory; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="femaleDormitory">Total number of female employees who stays at dormitory:</label>
                <input type="number" id="femaleDormitory" name="female_dormitory" value="<?php echo $female_emp_dormitory; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
        </fieldset>

        <div class="input-group">
            <label for="percentageOwnHouse">Percentage of employee population live in their own house:</label>
            <input type="number" id="percentageOwnHouse" name="percentage_own_house" value="<?php echo $percent_emp_own_house; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
        </div>

        <div class="input-group">
            <label for="percentageRelatives">Percentage of employee population are living with their relatives:</label>
            <input type="number" id="percentageRelatives" name="percentage_relatives" value="<?php echo $percent_emp_living_relatives; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
        </div>

        <div class="input-group">
            <label for="percentageBoard">Percentage of employee population are staying at their boarding house:</label>
            <input type="number" id="percentageBoard" name="percentage_board" value="<?php echo $percent_emp_boarding; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
        </div>

        <div class="input-group">
            <label for="percentageApartment">Percentage of employee population rent apartment:</label>
            <input type="number" id="percentageApartment" name="percentage_apartment" value="<?php echo $percent_emp_apartment; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
        </div>

        <div class="input-group">
            <label for="percentageDorm">Percentage of employee population stays at dormitory:</label>
            <input type="number" id="percentageDorm" name="percentage_dorm" value="<?php echo $percent_emp_dormitory; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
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
            url: "../../../../../../process/update/update_11.5.5.php", // Update URL as needed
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