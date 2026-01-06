<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/retrieve/sdg9/retrieve_9.4.1.php';
require_once '../../../../../../process/helpers/lock_helper.php';

// Get current campus and year
$current_campus = $_SESSION['campus'] ?? '';
$current_year = $_GET['year'] ?? date('Y');

// Check if indicator is locked
$is_locked = isIndicatorLocked('9.4.1', $current_campus, $current_year, $conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 9 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg9.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted9.png" type="image/x-icon">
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
</head>

<body>
    
    <style>
    .back-button {
        position: fixed;
        top: 20px;
        left: 20px;
        background-color: #4CAF50;
        color: white;
        border: none;
        padding: 10px 15px;
        border-radius: 5px;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background-color 0.3s ease;
        z-index: 1000;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    .back-button:hover {
        background-color: #45a049;
    }
    .research-form {
        position: relative;
        padding-top: 30px;
    }
    
    @media (max-width: 600px) {
        .back-button {
            top: 10px;
            left: 10px;
            padding: 8px 12px;
            font-size: 14px;
        }
        
        .research-form {
            padding-top: 50px;
        }
    }
</style>

<a href="../../../../../../pages/admin/edit_data/admin_edit.php" class="back-button fade-in">
    <i class="fas fa-arrow-left"></i> Back
</a>

    <form id="internetAccessForm" method="POST">

        <div class="research-form fade-in <?php echo $is_locked ? 'locked-indicator' : ''; ?>">
            <h2 class="header">9.4.1 Proportion of students with access to the Internet</h2>
            
            <?php if ($is_locked): ?>
                <div class="locked-message">
                    <i class="fas fa-lock"></i> This indicator is currently LOCKED for <?php echo $current_campus; ?> - <?php echo $current_year; ?>. You can view the data and filter by different years, but cannot make changes.<br>
                    Contact CSD administrator to unlock this indicator.
                </div>
            <?php endif; ?>
            
            <div class="input-group">
                    <label for="year">Select Year:</label>
                    <select name="year" id="year" onchange="filterYear(this.value)" <?php echo getYearSelectorAttributes($is_locked); ?>>
                        <option value="">Select Year</option>
                        <?php
                        $currentYear = date("Y");
                        for ($y = $currentYear; $y >= 2022; $y--) {
                            $selected = (isset($_GET['year']) && $_GET['year'] == $y) ? 'selected' : '';
                            echo "<option value=\"$y\" $selected>$y</option>";
                        }
                        ?>
                    </select>
                </div>

            <!-- Total Number of Students with Access to Internet -->
            <div class="input-group">
                <label for="totalStudentsWithInternet">Total number of students with access to Internet:</label>
                <input type="number" id="totalStudentsWithInternet" name="total_students_with_internet"
                value="<?php echo $total_net_access; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
            </div>

            <!-- Percentage of Student Population with Internet Access -->
            <div class="input-group">
                <label for="percentageWithInternet">Percentage of the student population with access to the
                    Internet:</label>
                <input type="number" id="percentageWithInternet" name="percentage_with_internet"
                value="<?php echo $percent_stud_net; ?>" <?php echo getLockedInputAttributes($is_locked); ?>>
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
            url: "../../../../../../process/update/update_9.4.1.php", // Update URL as needed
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
    
    <script>
            function filterYear(year) {
            if (year) {
                // Get current URL and update or add the year parameter
                let url = new URL(window.location.href);
                url.searchParams.set('year', year);
                
                // Add loading state to select
                const select = document.getElementById('year');
                select.style.opacity = '0.7';
                select.style.cursor = 'wait';
                
                // Redirect with loading animation
                window.location.href = url.toString();
            }
        }

        // Optional: Add animation when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            const filterContainer = document.querySelector('.filter-container');
            filterContainer.style.opacity = '0';
            filterContainer.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
                filterContainer.style.transition = 'all 0.3s ease';
                filterContainer.style.opacity = '1';
                filterContainer.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>

</html>