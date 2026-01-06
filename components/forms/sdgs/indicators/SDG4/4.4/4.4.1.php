<?php
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/retrieve/sdg4/retrieve_4.4.1.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('4.4.1', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 4 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg4.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted4.png" type="image/x-icon">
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

    <form id="studentDemographicsForm"
        method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2 class="header">4.4.1 Proportion of first-generation students</h2>
            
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

            <div class="input-group">
                <label for="totalFirstGenStudents">Total number of first-generation students:</label>
                <input type="number" id="totalFirstGenStudents" name="total_first_gen_students"
                    value="<?php echo isset($total_first_gen) ? $total_first_gen : 0 ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="totalFirstYearStudents">Total number of first-year students:</label>
                <input type="number" id="totalFirstYearStudents" name="total_first_year_students"
                    value="<?php echo isset($total_first_stud) ? $total_first_stud : 0 ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="firstGenFirstYearStudents">Total number of first-generation students in first year
                    level:</label>
                <input type="number" id="firstGenFirstYearStudents" name="first_gen_first_year_students"
                    value="<?php echo isset($total_first_gen_first_year) ? $total_first_gen_first_year : 0 ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="percentageFirstGen">Percentage of the student population are first-generation
                    students:</label>
                <input type="text" id="percentageFirstGen" name="percentage_first_gen"
                    value="<?php echo number_format($percent_first_gen, 2); ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="percentageFirstYearFirstGen">Percentage of first-year students are first-generation
                    students:</label>
                <input type="text" id="percentageFirstYearFirstGen" name="percentage_first_year_first_gen"
                    value="<?php echo number_format($percent_first_year_first_gen, 2); ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()" <?php echo $is_locked ? 'disabled' : ''; ?>><i
                        class="<?php echo $is_locked ? 'fa-solid fa-file-pen' : 'fa-solid fa-pen-field'; ?>"></i>
                    <?php echo $is_locked ? 'Locked - Cannot Update' : 'Update Data'; ?></button>
            </div>
        </div>
    </form>
    <script src="../../../../../../javascript/yearFilter.js"></script>
    <script src="../../../../../../javascript/sdg4_js/4.4.1.js"></script>
</body>

</html>