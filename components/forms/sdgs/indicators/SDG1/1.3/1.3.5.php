<?php
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require '../../../../../../process/function/year_dropdown.php';
require_once '../../../../../../process/server/conn.php';
require_once '../../../../../../process/retrieve/sdg1/retrieve_1.3.5.php';
require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year for lock check
$current_campus = $_SESSION['campus'] ?? 'CSD';
$current_year = $_GET['year'] ?? date('Y');

// Check if this indicator is locked
$is_locked = isIndicatorLocked('1.3.5', $current_campus, $current_year, $conn);
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 1 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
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

    <form method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">

            <h2 class="header">1.3.5 Student support from low-income countries</h2>
            
            <?php if ($is_locked): ?>
                <div class="locked-message">
                    <i class="fas fa-lock me-2"></i>
                    This indicator is currently LOCKED for <?php echo htmlspecialchars($current_campus); ?> - <?php echo $current_year; ?>. 
                    You can view the data and filter by different years, but cannot make changes. Contact CSD administrator to unlock this indicator.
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
                <legend>Foreign Students</legend>

            <div class="input-group">
                <label for="total-foreign-students-male">Total number of male foreign students:</label>
                <input type="number" name="total_foreign_students_male" id="total-foreign-students-male" value="<?php echo $foreign_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="total-foreign-students-female">Total number of female foreign students:</label>
                <input type="number" name="total_foreign_students_female" id="total-foreign-students-female" value="<?php echo $foreign_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            </fieldset>

            <fieldset>
                <legend>Low-Income Foreign Students</legend>


            <div class="input-group">
                <label for="maleLowForeign">Total number of male foreign students from low-income countries:</label>
                <input type="number" name="male_low_foreign" id="maleLowForeign" value="<?php echo $total_foreign_low_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="femaleLowForeign">Total number of female foreign students from low-income countries:</label>
                <input type="number" name="female_low_foreign" id="femaleLowForeign" value="<?php echo $total_foreign_low_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            </fieldset>

            <fieldset>
                <legend>Low-Income Foreign Students with Financial Support</legend>

            <div class="input-group">
                <label for="maleForeignFinan">Total number of male foreign students from low-income countries that received financial support 
                from the campus:</label>
                <input type="number" name="male_foreign_finan" id="maleForeignFinan" value="<?php echo $total_foreign_finance_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="femaleForeignFinan">Total number of female foreign students from
                        low-income countries that received financial support from the campus:</label>
                <input type="number" name="female_foreign_finan" id="femaleForeignFinan" value="<?php echo $total_foreign_finance_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            </fieldset>

            <div class="input-group">
                <label for="foreign-low-income-percent">Percentage of foreign students studying at the campus are from low-income countries:</label>
                <input type="number" name="foreign_low_income_percent" id="foreign-low-income-percent" value="<?php echo $percent_study; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="foreign-low-upport-percentage">Percentage foreign students from low-income countries received financial support from the campus:</label>
                <input type="number" name="foreign_low_support_percent" id="foreign-low-upport-percentage" value="<?php echo $percent_finance; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="total-grants-foreign-students-low-income">Total amount of grants provided to foreign students from low-income countries:</label>
                <input type="number" name="total_grants_foreign_students_low_income" id="total-grants-foreign-students-low-income" 
                value="<?php echo $total_grants; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            <div class="input-group">
                <label for="list-scholarships-provided">List of scholarships provided:</label>
                <textarea name="list_scholarships_provided" id="list-scholars provided" cols="30" rows="5" <?php echo getLockedInputAttributes($is_locked); ?>><?php echo htmlspecialchars($list_scholarship ?? ''); ?></textarea>
            </div>

            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()" <?php echo $is_locked ? 'disabled style="opacity: 0.6; cursor: not-allowed;"' : ''; ?>>
                    <i class="fa-solid fa-pen-field"></i>
                    <?php echo $is_locked ? 'Locked - Cannot Update' : 'Update Data'; ?>
                </button>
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
                url: "../../../../../../process/update/update_1.3.5.php", // Update URL as needed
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