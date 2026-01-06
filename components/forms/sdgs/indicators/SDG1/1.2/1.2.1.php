<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/server/conn.php';
require_once '../../../../../../process/helpers/lock_helper.php';
include '../../../../../../process/retrieve/sdg1/retrieve_1.2.1.php';

// Get current campus and year for lock check
$current_campus = $_SESSION['campus'] ?? 'CSD';
$current_year = $_GET['year'] ?? date('Y');

// Check if this indicator is locked
$is_locked = isIndicatorLocked('1.2.1', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG1 Indicators</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg1.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted1.png" type="image/x-icon">
    <link rel="stylesheet" href="https://site-assets.fontawesome.com/releases/v6.7.2/css/all.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php echo getLockedInputCSS(); ?>
</head>

<body>

    <a href="../../../../../../pages/admin/edit_data/admin_edit.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back
    </a>

    <form method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">

            <h2 class="header">1.2.1 Tuition assistance</h2>
            
            <?php if ($is_locked): ?>
                <div class="locked-message">
                    <i class="fas fa-lock me-2"></i>
                    This indicator is currently LOCKED for <?php echo htmlspecialchars($current_campus); ?> - <?php echo $current_year; ?>. 
                    You can view the data and filter by different years, but cannot make changes. Contact CSD administrator to unlock this indicator.
                </div>
            <?php endif; ?>
            
        <div class="input-group">
            <label for="year">Select Year:</label>
            <select name="year" id="year" required onchange="filterYear(this.value)" oninvalid="setCustomMessage(this)" <?php echo getYearSelectorAttributes($is_locked); ?>>
                <option selected hidden disabled value="">Select Year</option>
                <?php generateYearFilter(); ?>
            </select>
        </div>

            <fieldset>
                <legend>Student overall population (male/female)</legend>

                <div class="input-group">
                    <label for="first-year">First Year:</label>
                    <!-- Input for number of first-year students -->
                    <input type="number" id="first-year" name="first_year" min="0"
                        value="<?php echo $overall_first_year; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="second-year">Second Year:</label>
                    <!-- Input for number of second-year students -->
                    <input type="number" id="second-year" name="second_year" min="0"
                        value="<?php echo $overall_second_year; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="third-year">Third Year:</label>
                    <!-- Input for number of third-year students -->
                    <input type="number" id="third-year" name="third_year" min="0"
                        value="<?php echo $overall_third_year; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="fourth-year">Fourth Year:</label>
                    <!-- Input for number of fourth-year students -->
                    <input type="number" id="fourth-year" name="fourth_year" min="0"
                        value="<?php echo $overall_fourth_year; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="fifth-year">Fifth Year:</label>
                    <!-- Input for number of fifth-year students -->
                    <input type="number" id="fifth-year" name="fifth_year" min="0"
                        value="<?php echo $overall_fifth_year; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>
            <br>

            <fieldset>
                <legend>Proportion of students who received tuition assistance</legend>

                <div class="input-group">
                    <label for="stud-received-tuition-ass-male">Total number of male students who received tuition
                        assistance:</label>
                    <!-- Input for number of male students who received assistance -->
                    <input type="number" id="stud-received-tuition-ass-male" name="stud_received_tuition_ass_male"
                        min="0" value="<?php echo $stud_received_tuition_ass_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="stud-received-tuition-ass-female">Total number of female students who received tuition
                        assistance:</label>
                    <!-- Input for number of female students who received assistance -->
                    <input type="number" id="stud-received-tuition-ass-female" name="stud_received_tuition_ass_female"
                        min="0" value="<?php echo $stud_received_tuition_ass_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <div class="input-group">
                    <label for="private-funded-scholarship">Percentage of campus students' population received
                        private-funded scholarship:</label>
                    <!-- Input for percentage of students receiving private-funded scholarships -->
                    <input type="number" id="private-funded-scholarship" name="private_funded_scholarship"
                        class="private-funded-scholarship" min="0" step="any"
                        value="<?php echo $private_funded_scholarship; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="government-funded-scholarship">Percentage of campus students' population received
                        government-funded scholarship:</label>
                    <!-- Input for percentage of students receiving government-funded scholarships -->
                    <input type="number" id="government-funded-scholarship" name="government_funded_scholarship"
                        class="government-funded-scholarship" min="0" step="any"
                        value="<?php echo $government_funded_scholarship; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="both-scholarships">Percentage of campus students' population received both private and
                        government-funded scholarships:</label>
                    <!-- Input for percentage of students receiving both types of scholarships -->
                    <input type="number" id="both-scholarships" name="both_scholarships" class="both-scholarships"
                        min="0" step="any" value="<?php echo $both_scholarships; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="other-scholarships">Percentage of campus students' population received other available
                        scholarships:</label>
                    <!-- Input for percentage of students receiving other scholarships -->
                    <input type="number" id="other-scholarships" name="other_scholarships" class="other-scholarships"
                        min="0" step="any" value="<?php echo $other_scholarships; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>
            <br>

            <fieldset>
                <legend>Students from low-income families:</legend>

                <!-- First Year Inputs -->
                <div class="input-group">
                    <label for="first-low-income-students-male">Total number of first year male student:</label>
                    <input type="number" id="first-low-income-students-male" name="first_low_income_students_male"
                        min="0" value="<?php echo $first_low_income_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="first-low-income-students-female">Total number of first year female student:</label>
                    <input type="number" id="first-low-income-students-female" name="first_low_income_students_female"
                        min="0" value="<?php echo $first_low_income_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <!-- Second Year Inputs -->

                <div class="input-group">
                    <label for="second-low-income-students-male">Total number of second year male student:</label>
                    <input type="number" id="second-low-income-students-male" name="second_low_income_students_male"
                        min="0" value="<?php echo $second_low_income_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="second-low-income-students-female">Total number of second year female student:</label>
                    <input type="number" id="second-low-income-students-female" name="second_low_income_students_female"
                        min="0" value="<?php echo $second_low_income_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <!-- Third Year Inputs -->
                <div class="input-group">
                    <label for="third-low-income-students-male">Total number of third year male student:</label>
                    <input type="number" id="third-low-income-students-male" name="third_low_income_students_male"
                        min="0" value="<?php echo $third_low_income_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="third-low-income-students-female">Total number of third year female student:</label>
                    <input type="number" id="third-low-income-students-female" name="third_low_income_students_female"
                        min="0" value="<?php echo $third_low_income_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <!-- Fourth Year Inputs -->
                <div class="input-group">
                    <label for="fourth-low-income-students-male">Total number of fourth year male student:</label>
                    <input type="number" id="fourth-low-income-students-male" name="fourth_low_income_students_male"
                        min="0" value="<?php echo $fourth_low_income_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="fourth-low-income-students-female">Total number of fourth year female student:</label>
                    <input type="number" id="fourth-low-income-students-female" name="fourth_low_income_students_female"
                        min="0" value="<?php echo $fourth_low_income_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <!-- Fifth Year Inputs -->
                <div class="input-group">
                    <label for="fifth-low-income-students-male">Total number of fifth year male student:</label>
                    <input type="number" id="fifth-low-income-students-male" name="fifth_low_income_students_male"
                        min="0" value="<?php echo $fifth_low_income_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="fifth-low-income-students-female">Total number of fifth year female student:</label>
                    <input type="number" id="fifth-low-income-students-female" name="fifth_low_income_students_female"
                        min="0" value="<?php echo $fifth_low_income_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>
            <br>

            <fieldset>
                <legend>Students whose family is a member of 4Ps:</legend>

                <!-- First Year Inputs -->
                <div class="input-group">
                    <label for="first-mem-4ps-students-male">Total number of first year male student:</label>
                    <input type="number" id="first-mem-4ps-students-male" name="first_mem_4ps_students_male" min="0"
                        value="<?php echo $first_mem_4ps_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="first-mem-4ps-students-female">Total number of first year female student:</label>
                    <input type="number" id="first-mem-4ps-students-female" name="first_mem_4ps_students_female" min="0"
                        value="<?php echo $first_mem_4ps_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <!-- Second Year Inputs -->
                <div class="input-group">
                    <label for="second-mem-4ps-students-male">Total number of second year male student:</label>
                    <input type="number" id="second-mem-4ps-students-male" name="second_mem_4ps_students_male" min="0"
                        value="<?php echo $second_mem_4ps_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="second-mem-4ps-students-female">Total second of first feyear male student:</label>
                    <input type="number" id="second-mem-4ps-students-female" name="second_mem_4ps_students_female"
                        min="0" value="<?php echo $second_mem_4ps_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <!-- Third Year Inputs -->
                <div class="input-group">
                    <label for="third-mem-4ps-students-male">Total number of third year male student:</label>
                    <input type="number" id="third-mem-4ps-students-male" name="third_mem_4ps_students_male" min="0"
                        value="<?php echo $third_mem_4ps_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="third-mem-4ps-students-female">Total number of thied year female student:</label>
                    <input type="number" id="third-mem-4ps-students-female" name="third_mem_4ps_students_female" min="0"
                        value="<?php echo $third_mem_4ps_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <!-- Fourth Year Inputs -->
                <div class="input-group">
                    <label for="fourth-mem-4ps-students-male">Total number of fourth year male student:</label>
                    <input type="number" id="fourth-mem-4ps-students-male" name="fourth_mem_4ps_students_male" min="0"
                        value="<?php echo $fourth_mem_4ps_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="fourth-mem-4ps-students-female">Total number of fourth year female student:</label>
                    <input type="number" id="fourth-mem-4ps-students-female" name="fourth_mem_4ps_students_female"
                        min="0" value="<?php echo $fourth_mem_4ps_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <br>

                <!-- Fifth Year Inputs -->
                <div class="input-group">
                    <label for="fifth-mem-4ps-students-male">Total number of fifth year male student:</label>
                    <input type="number" id="fifth-mem-4ps-students-male" name="fifth_mem_4ps_students_male" min="0"
                        value="<?php echo $fifth_mem_4ps_students_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
                <div class="input-group">
                    <label for="fifth-mem-4ps-students-female">Total number of fifth year female student:</label>
                    <input type="number" id="fifth-mem-4ps-students-female" name="fifth_mem_4ps_students_female" min="0"
                        value="<?php echo $fifth_mem_4ps_students_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>
            <br>

            <fieldset>
                <legend>Proportion of students from low-income families that received tuition assistance (male/female):
                </legend>

                <!-- Percentage of low-income students receiving private-funded scholarships -->
                <div class="input-group">
                    <label for="low-income-private-scholarship">Percentage of campus low-income students' population
                        received private-funded scholarship:</label>
                    <input type="number" id="low-income-private-scholarship" name="low_income_private_scholarship"
                        class="low-income-private-scholarship" min="0" value="<?php echo $low_income_private_scholarship; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <!-- Percentage of low-income students receiving government-funded scholarships -->
                <div class="input-group">
                    <label for="low-income-government-scholarship">Percentage of campus low-income students' population
                        received government-funded scholarship:</label>
                    <input type="number" id="low-income-government-scholarship" name="low_income_government_scholarship"
                        class="low-income-government-scholarship" min="0"
                        value="<?php echo $low_income_government_scholarship; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <!-- Percentage of low-income students receiving both types of scholarships -->
                <div class="input-group">
                    <label for="low-income-both-scholarships">Percentage of campus low-income students' population
                        received
                        both private and government-funded scholarships:</label>
                    <input type="number" id="low-income-both-scholarships" name="low_income_both_scholarships"
                        class="low-income-both-scholarships" min="0"
                        value="<?php echo $low_income_both_scholarships; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <!-- Percentage of low-income students receiving other scholarships -->
                <div class="input-group">
                    <label for="low-income-other-scholarships">Percentage of campus low-income students' population
                        received
                        other available scholarships:</label>
                    <input type="number" id="low-income-other-scholarships" name="low_income_other_scholarships"
                        class="low-income-other-scholarships" min="0" value="<?php echo $low_income_other_scholarships; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()" <?php echo $is_locked ? 'disabled style="opacity: 0.6; cursor: not-allowed;"' : ''; ?>>
                    <i class="fa-solid fa-pen-field"></i> 
                    <?php echo $is_locked ? 'Locked - Cannot Update' : 'Update'; ?>
                </button>
            </div>
        </div>
    </form>
    
    <script src="../../../../../../javascript/yearFilter.js"></script>
    <script src="../../../../../../javascript/sdg1_js/1.2.1.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>