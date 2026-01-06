<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/retrieve/sdg10/retrieve_10.6.2.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('10.6.2', $current_campus, $current_year, $conn);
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

    <form id="religiousGroupsEmployeesForm" method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2 class="header">10.6.2 Proportion of employees based on religion</h2>
            
            <?php if ($is_locked): ?>
                <div class="locked-message">
                    <i class="fas fa-lock"></i> This indicator is currently LOCKED for <?php echo $current_campus; ?> - <?php echo $current_year; ?>. You can view the data and filter by different years, but cannot make changes.<br>
                    Contact CSD administrator to unlock this indicator.
                </div>
            <?php endif; ?>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year" id="year" onchange="filterYear(this.value)" <?php echo getYearSelectorAttributes($is_locked); ?>>
                    <option selected hidden disabled value="<?php echo $emp_majority_percentage; ?>">Select Year</option>
                    <?php generateYearFilter() ?>
                </select>
            </div>

            <!-- Total Number of Employees -->
            <div class="input-group">
                <label for="totalEmployees">Total number of employees who belong to religious groups:</label>
                <input type="number" id="totalEmployees" name="total_employees" value="<?php echo $total_emp_religion; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <!-- Gender Distribution for Each Religious Group -->
            <fieldset>
                <legend>Religious Groups</legend>
            <fieldset>
                <legend>Aglipayan</legend>

                <div class="input-group">
                    <label for="aglipayanMale">Total male member</label>
                    <input type="number" id="aglipayanMale" name="aglipayan_male" value="<?php echo $total_male_aglipayan_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="aglipayanFemale">Total female member</label>
                    <input type="number" id="aglipayanFemale" name="aglipayan_female" value="<?php echo $total_female_aglipayan_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Born Again</legend>

            <div class="input-group">
                <label for="bornAgainMale">Total male member</label>
                <input type="number" id="bornAgainMale" name="born_again_male" value="<?php echo $total_male_born_again_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="bornAgainFemale">Total female member</label>
                <input type="number" id="bornAgainFemale" name="born_again_female" value="<?php echo $total_female_born_again_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                </fieldset>

            <fieldset>
                <legend>Buddhism</legend>
                    <div class="input-group">
                        <label for="buddhistMale">Total male member</label>
                        <input type="number" id="buddhistMale" name="buddhism_male" value="<?php echo $total_male_buddhist_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                    <div class="input-group">
                        <label for="buddhistFemale">Total female member</label>
                        <input type="number" id="buddhistFemale" name="buddhism_female" value="<?php echo $total_female_buddhist_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <fieldset>
                <legend>Hinduism</legend>
                    <div class="input-group">
                        <label for="hinduismMale">Total male member</label>
                        <input type="number" id="hinduismMale" name="hinduism_male" value="<?php echo $total_male_hindu_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                    <div class="input-group">
                        <label for="hinduismFemale">Total female member</label>
                        <input type="number" id="hinduismFemale" name="hinduism_female" value="<?php echo $total_female_hindu_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <fieldset>
                <legend>Iglesia ni Cristo</legend>
                    <div class="input-group">
                        <label for="iglesiaNiCristoMale">Total male member</label>
                        <input type="number" id="iglesiaNiCristoMale" name="iglesia_ni_cristo_male" value="<?php echo $total_male_inc_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                    <div class="input-group">
                        <label for="iglesiaNiCristoFemale">Total female member</label>
                        <input type="number" id="iglesiaNiCristoFemale" name="iglesia_ni_cristo_female" value="<?php echo $total_female_inc_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>


            <fieldset>
                <legend>Islam</legend>
                    <div class="input-group">
                        <label for="islamMale">Total male member</label>
                        <input type="number" id="islamMale" name="islam_male" value="<?php echo $total_male_islam_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                    <div class="input-group">
                        <label for="islamFemale">Total female member</label>
                        <input type="number" id="islamFemale" name="islam_female" value="<?php echo $total_female_islam_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>


            <fieldset>
                <legend>Jehovah’s Witnesses</legend>
                    <div class="input-group">
                        <label for="jehovahsWitnessMale">Total male member</label>
                        <input type="number" id="jehovahsWitnessMale" name="jehovahs_witnesses_male" value="<?php echo $total_male_jehovah_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                    <div class="input-group">
                        <label for="jehovahsWitnessFemale">Total female member</label>
                        <input type="number" id="jehovahsWitnessFemale" name="jehovahs_witnesses_female" value="<?php echo $total_female_jehovah_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
                </fieldset>


            <fieldset>
                <legend>Latter-Day Saints</legend>

            <div class="input-group">
                <label for="latterDayMale">Total male member</label>
                <input type="number" id="latterDayMale" name="latter_day_saints_male" value="<?php echo $total_male_lds_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="latterDayFemale">Total female member</label>
                <input type="number" id="latterDayFemale" name="latter_day_saints_female" value="<?php echo $total_female_lds_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <fieldset>
                <legend>Protestant</legend>

            <div class="input-group">
                <label for="protestantMale">Total male member</label>
                <input type="number" id="protestantMale" name="protestant_male" value="<?php echo $total_male_protestant_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="protestantFemale">Total female member</label>
                <input type="number" id="protestantFemale" name="protestant_female" value="<?php echo $total_female_protestant_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <fieldset>
                <legend>Roman Catholic</legend>

            <div class="input-group">
                <label for="romanCatholicMale">Total male member</label>
                <input type="number" id="romanCatholicMale" name="roman_catholic_male" value="<?php echo $total_male_catholic_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="romanCatholicFemale">Total female member</label>
                <input type="number" id="romanCatholicFemale" name="roman_catholic_female" value="<?php echo $total_female_catholic_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <fieldset>

            <div class="input-group">
                <label for="seventhDayAdvenistsMale">Total male member</label>
                <input type="number" id="seventhDayAdvenistsMale" name="seventh_day_adventists_male" value="<?php echo $total_male_adventist_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="seventhDayAdvenistsFemale">Total female member</label>
                <input type="number" id="seventhDayAdvenistsFemale" name="seventh_day_adventists_female" value="<?php echo $total_female_adventist_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>

            <fieldset>
                <legend>Others</legend>

            <div class="input-group">
                <label for="othersMale">Total male member:</label>
                <input type="number" id="othersMale" name="others_male" value="<?php echo $total_male_other_religion_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="othersFemale">Total female member:</label>
                <input type="number" id="othersFemale" name="others_female" value="<?php echo $total_female_other_religion_employees; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                    </div>
            </fieldset>
            
            <fieldset>
                <legend>Top 3 Religions </legend>

            <div class="input-group">
                <label for="firstReligion">First Religion:</label>
                <input type="text" id="firstReligion" name="first_religion" value="<?php echo $emp_majority_religion; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="percentFirst">Percentage of first religion:</label>
                <input type="number" id="percentFirst" name="percent_first" value="<?php echo $emp_majority_percentage; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="secondReligion">Second Religion:</label>
                <input type="text" id="secondReligion" name="second_religion" value="<?php echo $emp_second_religion; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="percentSecond">Percentage of first religion:</label>
                <input type="number" id="percentSecond" name="percent_second" value="<?php echo $emp_second_percentage; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="thirdReligion">Third Religion:</label>
                <input type="text" id="thirdReligion" name="third_religion" value="<?php echo $emp_third_religion; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="percentthird">Percentage of third religion:</label>
                <input type="number" id="percentthird" name="percent_third" value="<?php echo $emp_third_percentage; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            </fieldset>
            
            <fieldset>
                <legend>Employee without religion</legend>

            <div class="input-group">
                <label for="noReligion">Total employee who are not affiliated with any religious denomination:</label>
                <input type="number" id="noReligion" name="no_religion" value="<?php echo $emp_no_religion_count; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            <div class="input-group">
                <label for="percentNoReligion">Percentage of employee who are not affiliated with any religious denomination:</label>
                <input type="number" id="percentNoReligion" name="percent_no_religion" value="<?php echo number_format($emp_no_religion_percentage, 2); ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            </fieldset>
            
            </fieldset>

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
            url: "../../../../../../process/update/update_10.6.2.php", // Update URL as needed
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