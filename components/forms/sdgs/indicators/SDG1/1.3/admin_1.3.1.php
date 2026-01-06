<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/server/conn.php';
require_once '../../../../../../process/retrieve/sdg1/retrieve_1.3.1.php';
require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year for lock check
$current_campus = $_SESSION['campus'] ?? 'CSD';
$current_year = $_GET['year'] ?? date('Y');

// Check if this indicator is locked
$is_locked = isIndicatorLocked('1.3.1', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 1 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/form.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg1.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted1.png" type="image/x-icon">
    <link rel="stylesheet" href="https://site-assets.fontawesome.com/releases/v6.7.2/css/all.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php echo getLockedInputCSS(); ?>
</head>

<body>

    <a href="../../../../../../pages/admin/edit_data/admin_edit.php" class="back-button fade-in">
        <i class="fas fa-arrow-left"></i> Back
    </a>

    <form id="programForm" enctype="multipart/form-data" method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2 class="header">1.3.1 Admission Target of Low-Income Students</h2>

            <?php if ($is_locked): ?>
                <div class="locked-message">
                    <i class="fas fa-lock me-2"></i>
                    This indicator is currently LOCKED for <?php echo htmlspecialchars($current_campus); ?> - <?php echo $current_year; ?>. 
                    You can view the data and filter by different years, but cannot make changes. Contact CSD administrator to unlock this indicator.
                </div>
            <?php endif; ?>

            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year" id="year" oninvalid="setCustomMessage(this)" onchange="filterYear(this.value)" <?php echo getYearSelectorAttributes($is_locked); ?>>
                    <option selected hidden disabled value="">Select Year</option>
                    <?php generateYearFilter() ?>
                </select>
            </div>

            <!-- Campus target for admission of low-income students -->
            <div class="input-group">
                <label for="campusTarget">Percentage of campus target for admission of low-income
                    students:</label>
                <input type="number" id="campusTarget" name="campus_target_low_income_admission" min="0"
                    value="<?php echo $total_low_income_admitted; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bpa">Total number of admitted students in the Bachelor of Public Administration:</label>
                <input type="number" id="bpa" name="total_bpa" min="0" value="<?php echo $total_bpa; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="hrm">Total number of admitted students in the Bachelor of Science in Business Administration
                    majoring in Human Resource Managemen:</label>
                <input type="number" id="hrm" name="total_hrm" min="0" value="<?php echo $total_admitted_bsba_hrm; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="mrm">Total number of admitted students in the Bachelor of Science Business Administration
                    Major in Marketing Resource Management:</label>
                <input type="number" id="mrm" name="total_mrm" min="0" value="<?php echo $total_admitted_bsba_mrm; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="baop">Total number of admitted students in the Bachelor of Science Business Administration
                    Major in Operations Management:</label>
                <input type="number" id="baop" name="total_baop" min="0" value="<?php echo $total_admitted_bsba_om; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bsma">Total number of admitted students in the Bachelor of Science in Management
                    Accounting:</label>
                <input type="number" id="bsma" name="total_bsma" min="0" value="<?php echo $total_admitted_bsma; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bsp">Total number of admitted students in the Bachelor of Science in Psychology:</label>
                <input type="number" id="bsp" name="total_bsp" min="0" value="<?php echo $total_admitted_bsp; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bac">Total number of admitted students in the Bachelor of Arts in Communication:</label>
                <input type="number" id="bac" name="total_bac" min="0" value="<?php echo $total_admitted_bac; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bsei">Total number of admitted students in the Bachelor of Science in Industrial
                    Engineering:</label>
                <input type="number" id="bsei" name="total_bsei" min="0" value="<?php echo $total_admitted_bsie; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bit-et">Total number of admitted students in the Bachelor of Industrial Technology -
                    Electrical Technology:</label>
                <input type="number" id="bit-et" name="total_bit_et" min="0"
                    value="<?php echo $total_admitted_bitet; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bit-est">Total number of admitted students in the Bachelor of Industrial Technology -
                    Electronics Technology:</label>
                <input type="number" id="bit-est" name="total_bit_est" min="0"
                    value="<?php echo $total_admitted_bitet_elec; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bit-ict">Total number of admitted students in the Bachelor of Industrial Technology -
                    Instrumental and Control Technology:</label>
                <input type="number" id="bit-ict" name="total_bit_ict" min="0"
                    value="<?php echo $total_admitted_bitet_ict; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bit-ct">Total number of admitted students in the Bachelor of Industrial Technology -
                    Computer Technology:</label>
                <input type="number" id="bit-ct" name="total_bit_ct" min="0"
                    value="<?php echo $total_admitted_bitet_comp_tech; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bscs">Total number of admitted students in the Bachelor of Science in Computer
                    Science:</label>
                <input type="number" id="bscs" name="total_bscs" min="0" value="<?php echo $total_admitted_bscs; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bsit">Total number of admitted students in the Bachelor of Science in Information
                    Technology:</label>
                <input type="number" id="bsit" name="total_bsit" min="0" value="<?php echo $total_admitted_bsit; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bsee">Total number of admitted students in the Bachelor of Secondary Education Major in
                    English:</label>
                <input type="number" id="bsee" name="total_bsee" min="0"
                    value="<?php echo $total_admitted_bsed_eng; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bsem">Total number of admitted students in the Bachelor of Secondary Education Major in
                    Mathematics:</label>
                <input type="number" id="bsem" name="total_bsem" min="0"
                    value="<?php echo $total_admitted_bsed_math; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="bses">Total number of admitted students in the Bachelor of Secondary Education Major in
                    Sciences:</label>
                <input type="number" id="bses" name="total_bses" min="0"
                    value="<?php echo $total_admitted_bsed_scie; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="percent_low">Percentage of admitted students are from low-income families:</label>
                <input type="number" id="percent_low" name="campus_percent_low" min="0"
                    value="<?php echo $percentage_admitted_low; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>


            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()" <?php echo $is_locked ? 'disabled style="opacity: 0.6; cursor: not-allowed;"' : ''; ?>>
                    <i class="fa-solid fa-pen-field"></i>
                    <?php echo $is_locked ? 'Locked - Cannot Update' : 'Update Data'; ?>
                </button>
            </div>
        </div>
    </form>
    
    <script src="../../../../../../javascript/sdg1_js/admin_1.3.1.js"></script>
    <script src="../../../../../../javascript/yearFilter.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>