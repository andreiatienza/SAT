<?php
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require '../../../../../../process/function/year_dropdown.php';
require_once '../../../../../../process/server/conn.php';
require_once '../../../../../../process/retrieve/sdg1/retrieve_1.3.4.php';
require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year for lock check
$current_campus = $_SESSION['campus'] ?? 'CSD';
$current_year = $_GET['year'] ?? date('Y');

// Check if this indicator is locked
$is_locked = isIndicatorLocked('1.3.4', $current_campus, $current_year, $conn);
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
    
    <form id="sdgForm" method="POST" enctype="multipart/form-data">
        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2 class="header">1.3.4 Student Employment</h2>
            
            <?php if ($is_locked): ?>
                <div class="locked-message">
                    <i class="fas fa-lock me-2"></i>
                    This indicator is currently LOCKED for <?php echo htmlspecialchars($current_campus); ?> - <?php echo $current_year; ?>. 
                    You can view the data and filter by different years, but cannot make changes. Contact CSD administrator to unlock this indicator.
                </div>
            <?php endif; ?>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year" id="year" onchange="filterYear(this.value)" required <?php echo getYearSelectorAttributes($is_locked); ?>>
                    <option selected hidden disabled value="">Select Year</option>
                    <?php generateYearFilter() ?>
                </select>
            </div>

            <fieldset>
                <legend>Working Student Details</legend>
                
            <div class="input-group">
                <label for="WorkingStudents">Total number of working students:</label>
                <input type="number" id="workingStudents" name="working_students" value="<?php echo $total_working_stud; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
                
           <div class="input-group">
                <label for="lowIncomeWorkingStudents">Total number of working students from low-income families:</label>
                <input type="number" id="lowIncomeWorkingStudents" name="low_income_working_students" value="<?php echo $low_income_working; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="lowIncomeWorkingStudentsPercent">Percentage of working students are from low income
                    families:</label>
                <input type="number" id="lowIncomeWorkingStudentsPercent" name="low_income_working_students_percent"
                    value="<?php echo $percent_low_income_working; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            </fieldset>
            
            <fieldset>
                <legend>Student Assistance Details</legend>
                
            <div class="input-group">
                <label for="studentAssist">Total number of student assistants in the campus:</label>
                <input type="number" id="studentAssist" name="students_assist" value="<?php echo $total_stud_assist; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
                
           <div class="input-group">
                <label for="amoutPaid">Total amount of student paid to SAs:</label>
                <input type="number" id="amoutPaid" name="amout_paid" value="<?php echo $total_amount_stiped; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <div class="input-group">
                <label for="lowStudAssist">Total number of student assistants from low-income families:</label>
                <input type="number" id="lowStudAssist" name="low_stud_assist" value="<?php echo $low_stud_assist; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            <div class="input-group">
                <label for="percentLowStudAssist">Percentage of student assistants are from low-income families:</label>
                <input type="number" id="percentLowStudAssist" name="percent_low_stud_assist" value="<?php echo $percent_low_stud_assist; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>
            
            </fieldset>

            <br>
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
            // Validate year selection
            var year = $("#year").val();
            if (!year) {
                Swal.fire("Error!", "Please select a year before submitting.", "error");
                return;
            }
            
            var formData = new FormData($("form")[0]);
            
            // Debug: Log form data
            console.log("Form data being sent:");
            for (var pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }

            $.ajax({
                type: "POST",
                url: "../../../../../../process/update/update_1.3.4.php", // Update URL as needed
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function (response) {
                    console.log("Response from server:", response);

                    if (response.success || response.status === 'success') {
                        Swal.fire("Success!", response.message || "Data submitted successfully.", "success");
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
                    console.log("Status code:", xhr.status);

                    // Try to parse the response to get more details
                    let errorMessage = "There was an error submitting your data. Please try again later.";
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMessage = response.message;
                        }
                    } catch (e) {
                        console.log("Could not parse response as JSON");
                    }

                    Swal.fire(
                        "Error!",
                        errorMessage,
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