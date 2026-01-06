<?php
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require '../../../../../../process/function/year_dropdown.php';
require_once '../../../../../../process/server/conn.php';
require_once '../../../../../../process/retrieve/sdg1/retrieve_1.3.3.php';
require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year for lock check
$current_campus = $_SESSION['campus'] ?? 'CSD';
$current_year = $_GET['year'] ?? date('Y');

// Check if this indicator is locked
$is_locked = isIndicatorLocked('1.3.3', $current_campus, $current_year, $conn);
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

    <a href="../../../../../../pages/admin/edit_data/admin_edit.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back
    </a>

    <form id="ppaForm" method="POST">
        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2 class="header">1.3.3 Low-Income Student Support</h2>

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
                <legend>Statistics for low-income students that cut size of meals due to poverty:</legend>

                <div class="input-group">
                    <label for="low-inc-cut-pov-male">Total number of male low-income students that cut size of meals
                        due to poverty:</label>
                    <!-- Input for number of low-inc-cut-pov-male students -->
                    <input type="number" id="low-inc-cut-pov-male" name="low_inc_cut_pov_male" min="0"
                        value="<?php echo $low_income_students_cut_meals_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="low-inc-cut-pov-female">Total number of female low-income students that cut size of
                        meals due to poverty:</label>
                    <!-- Input for number of low-inc-cut-pov_female students -->
                    <input type="number" id="low-inc-cut-pov-female" name="low_inc_cut_pov_female" min="0"
                        value="<?php echo $low_income_students_cut_meals_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Statistics for low-income students that eat less due to poverty:</legend>

                <div class="input-group">
                    <label for="low-inc-less-pov-male">Total number of male low-income students that eat less due to
                        poverty:</label>
                    <!-- Input for number of low-inc-less-pov-male students -->
                    <input type="number" id="low-inc-less-pov-male" name="low_inc_less_pov_male" min="0"
                        value="<?php echo $low_income_students_eat_less_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="low-inc-less-pov-female">Total number of female low-income students that eat less due to
                        poverty:</label>
                    <!-- Input for number of low-inc-less-pov_female students -->
                    <input type="number" id="low-inc-less-pov-female" name="low_inc_less_pov_female" min="0"
                        value="<?php echo $low_income_students_eat_less_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Statistics for low-income students that stays in boarding house/dormitory:</legend>

                <div class="input-group">
                    <label for="low-inc-board-dorm-male">Total number of male low-income students that stays in boarding
                        house/dormitory: </label>
                    <!-- Input for number of low-inc-board-dorm-male students -->
                    <input type="number" id="low-inc-board-dorm-male" name="low_inc_board_dorm_male" min="0"
                        value="<?php echo $low_income_students_boarding_house_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="low-inc-board-dorm-female">Total number of female low-income students that stays in
                        boarding house/dormitory: </label>
                    <!-- Input for number of low-inc-board-dorm_female students -->
                    <input type="number" id="low-inc-board-dorm-female" name="low_inc_board_dorm_female" min="0"
                        value="<?php echo $low_income_students_boarding_house_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Statistics for low-income students who spends Php 101 and above in commuting</legend>

                <div class="input-group">
                    <label for="low-inc-above-comm-male">Total number of male low-income students who spends Php 101 and
                        above in commuting:</label>
                    <!-- Input for number of low-inc-above_comm-male students -->
                    <input type="number" id="low-inc-above-comm-male" name="low_inc_above_comm_male" min="0"
                        value="<?php echo $low_income_students_commuting_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="low-inc-above-comm-female">Total number of female low-income students who spends Php 101
                        and above in commuting:</label>
                    <!-- Input for number of low-inc-above_comm_female students -->
                    <input type="number" id="low-inc-above-comm-female" name="low_inc_above_comm_female" min="0"
                        value="<?php echo $low_income_students_commuting_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>

            <fieldset>
                <legend>Statistics for low-income students that are in need of legal assistance:</legend>


                <div class="input-group">
                    <label for="low-inc-legal-assiss-male">Total number of male low-income students that are in need of
                        legal assistance:</label>
                    <!-- Input for number of low-inc-legal-assiss-male students -->
                    <input type="number" id="low-inc-legal-assiss-male" name="low_inc_legal_assiss_male" min="0"
                        value="<?php echo $low_income_students_legal_male; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>

                <div class="input-group">
                    <label for="low-inc-legal-assiss-female">Total number of female low-income students that are in need
                        of legal assistance:</label>
                    <!-- Input for number of low-inc-legal-assiss-female students -->
                    <input type="number" id="low-inc-legal-assiss-female" name="low_inc_legal_assiss_female" min="0"
                        value="<?php echo $low_income_students_legal_female; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
                </div>
            </fieldset>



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
                url: "../../../../../../process/update/update_1.3.3.php", // Update URL as needed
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