<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/retrieve/sdg5/retrieve_5.7.6.2.php';
require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('5.7.6.2', $current_campus, $current_year, $conn);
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
</head>

<body>
    
    <a href="../../../../../../pages/admin/edit_data/admin_edit.php" class="back-button">
    <i class="fas fa-arrow-left"></i> Back </a>

    <form id="studentAbuseForm" method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">

            <h2 class="header">5.7.6.2 Employees</h2>
            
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
            <!-- Abuse from Family Members -->
            <fieldset>
                <legend>Abuse from Family Members:</legend>
            
            <div class="input-group">
                <label for="familyAbuseMale">Total number of male employees who experience abuse from family members:</label>
                <input type="number" id="familyAbuseMale" name="family_abuse_male" value="<?php echo $abuse_fam_emp_male;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            <div class="input-group">
                <label for="familyAbuseFemale">Total number of female employees who experience abuse from family members:</label>
                <input type="number" id="familyAbuseFemale" name="family_abuse_female" value="<?php echo $abuse_fam_emp_female;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            </fieldset>

            <!-- Abuse from Former/Current Partners -->
            <fieldset>
                <legend>Abuse from Former/Current Partners:</legend>
            
            <div class="input-group">
                <label for="partnerAbuseMale">Total number of male employees who experience abuse from former/current partners:</label>
                <input type="number" id="partnerAbuseMale" name="partner_abuse_male" value="<?php echo $abuse_former_emp_male;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            <div class="input-group">
                <label for="partnerAbuseFemale">Total number of female employees who experience abuse from former/current partners:</label>
                <input type="number" id="partnerAbuseFemale" name="partner_abuse_female" value="<?php echo $abuse_former_emp_female;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Abuse from Other People -->
            <fieldset>
                <legend>Abuse from Other People:</legend>
            
            <div class="input-group">
                <label for="otherAbuseMale">Total number of male employees who experience abuse from other people:</label>
                <input type="number" id="otherAbuseMale" name="other_abuse_male" value="<?php echo $abuse_other_emp_male;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            <div class="input-group">
                <label for="otherAbuseFemale">Total number of female employees who experience abuse from other people:</label>
                <input type="number" id="otherAbuseFemale" name="other_abuse_female" value="<?php echo $abuse_other_emp_female;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Reporting to Authorities -->
            <fieldset>
                <legend>Reporting to Authorities:</legend>
            
            <div class="input-group">
                <label for="reportedAbuseMale">Total number of male employees who reported the abuse to authorities:</label>
                <input type="number" id="reportedAbuseMale" name="reported_abuse_male" value="<?php echo $report_emp_male;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            <div class="input-group">
                <label for="reportedAbuseFemale">Total number of female employees who reported the abuse to authorities:</label>
                <input type="number" id="reportedAbuseFemale" name="reported_abuse_female" value="<?php echo $report_emp_female;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <!-- Confiding to Trusted Persons -->
            <fieldset>
                <legend>Confiding to Trusted Persons:</legend>
            
            <div class="input-group">
                <label for="confidedAbuseMale">Total number of male employees who confided the abuse to a trusted person:</label>
                <input type="number" id="confidedAbuseMale" name="confided_abuse_male" value="<?php echo $confide_emp_male;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            <div class="input-group">
                <label for="confidedAbuseFemale">Total number of female employees who confided the abuse to a trusted person:</label>
                <input type="number" id="confidedAbuseFemale" name="confided_abuse_female" value="<?php echo $confide_emp_female;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>
            <br>

            <!-- Percentage Calculation -->
            <div class="input-group">
                <label for="percentageFamilyAbuse">Percentage of employee population who experienced abuse from family
                    members:</label>
                <input type="number" id="percentageFamilyAbuse" name="percentage_family_abuse" value="<?php echo $percent_fam_emp;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="percentagePartnerAbuse">Percentage of employee population who experienced abuse from
                    former/current partners:</label>
                <input type="number" id="percentagePartnerAbuse" name="percentage_partner_abuse" value="<?php echo $percent_former_emp;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="percentageOtherAbuse">Percentage of employee population who experienced abuse from other
                    people:</label>
                <input type="number" id="percentageOtherAbuse" name="percentage_other_abuse" value="<?php echo $percent_other_emp;?>" <?php echo getLockedInputAttributes($is_locked); ?>>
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
            url: "../../../../../../process/update/update_5.7.6.2.php", // Update URL as needed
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