<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
require __DIR__ . '/../server/conn.php';
require_once __DIR__ . '/../helpers/activity_logger.php';
require_once __DIR__ . '/../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['sr_code']) && !isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    $tot_foreign_male = $_POST['total_foreign_students_male'];
    $tot_foreign_female = $_POST['total_foreign_students_female'];
    $tot_foreign = $tot_foreign_male + $tot_foreign_male; 
    $tot_foreign_low_male = $_POST['male_low_foreign'];
    $tot_foreign_low_female = $_POST['female_low_foreign'];
    $tot_foreign_low = $tot_foreign_low_male + $tot_foreign_low_female;  
    $tot_foreign_finan_male = $_POST['male_foreign_finan'];
    $tot_foreign_finan_female = $_POST['female_foreign_finan'];
    $tot_foreign_finan = $tot_foreign_finan_male + $tot_foreign_finan_female;
    $percent_foeign_study = $_POST['foreign_low_income_percent'];
    $percent_foeign_finan = $_POST['foreign_low_support_percent'];
    $foreign_grant = $_POST['total_grants_foreign_students_low_income'];
    $schol_list = $_POST['list_scholarships_provided'];
    $year = $_POST['year'];

    $sdg_id = 1;
    $indicator_id = 15;
    $form_version = '1.3.5';  // Set the form version
    
    $points_low_income = 0;
    $points_financial = 0;
    
    // Calculate points for low-income foreign students
    if ($tot_foreign_low >= 2) {
        $points_low_income = 2;
    } elseif ($tot_foreign_low >= 1) {
        $points_low_income = 1;
    }
    
    // Calculate points for those who received financial support
    if ($tot_foreign_finan >= 1) {
        $points_financial = 3;
    }
    
    // Total points (before cap)
    $newTotalPoints = $points_low_income + $points_financial;
    
    // Apply maximum cap of 5 points
    $max_points = 5;
    if ($newTotalPoints > $max_points) {
        $newTotalPoints = $max_points;
    }


    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT support_ID  FROM tb_stud_support WHERE created_year = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_stud_support SET 
                            foreign_male = ?,
                            foreign_female = ?,
                            total_foreign = ?,
                            total_foreign_low_male = ?,
                            total_foreign_low_female = ?,
                            total_foreign_low = ?,
                            total_foreign_finance_male = ?,
                            total_foreign_finance_female = ?,
                            total_foreign_finance = ?,
                            percent_study = ?,
                            percent_finance = ?,
                            total_grants = ?,
                            list_scholarship = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiddisss", 
                $tot_foreign_male, 
                $tot_foreign_female, 
                $tot_foreign, 
                $tot_foreign_low_male, 
                $tot_foreign_low_female, 
                $tot_foreign_low, 
                $tot_foreign_finan_male, 
                $tot_foreign_finan_female, 
                $tot_foreign_finan,
                $percent_foeign_study,
                $percent_foeign_finan,
                $foreign_grant,
                $schol_list,
                $year,
                $campus
            );

            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_stud_support (foreign_male, foreign_female, total_foreign, total_foreign_low_male, total_foreign_low_female, total_foreign_low, total_foreign_finance_male, total_foreign_finance_female, total_foreign_finance, percent_study, percent_finance, total_grants, list_scholarship, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiddisss", 
                 $tot_foreign_male, 
                $tot_foreign_female, 
                $tot_foreign, 
                $tot_foreign_low_male, 
                $tot_foreign_low_female, 
                $tot_foreign_low, 
                $tot_foreign_finan_male, 
                $tot_foreign_finan_female, 
                $tot_foreign_finan,
                $percent_foeign_study,
                $percent_foeign_finan,
                $foreign_grant,
                $schol_list,
                $year,
                $campus
            );

            if (!$stmtInsert->execute()) {
                throw new Exception("Error inserting data: " . $stmtInsert->error);
            }
        }

        // Now, check for the admin points with form version in tb_indicator_points
        $checkIndicator = "SELECT admin_pts, form_version FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ? AND form_version = ?";
        $stmtCheckIndicator = $conn->prepare($checkIndicator);
        $stmtCheckIndicator->bind_param("isiss", $indicator_id, $year, $sdg_id, $campus, $form_version);
        $stmtCheckIndicator->execute();
        $stmtCheckIndicator->store_result();

        $recordExists = $stmtCheckIndicator->num_rows > 0;
        $previousPoints = 0;
        $currentFormVersion = null;
        if ($recordExists) {
            $stmtCheckIndicator->bind_result($previousPoints, $currentFormVersion);
            $stmtCheckIndicator->fetch();
        }
        $stmtCheckIndicator->free_result();

        // Update points dynamically based on form version checking
        if ($recordExists) {
            // If record exists, update the points for this specific form version
            $updatePoints = "UPDATE tb_indicator_points SET admin_pts = ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ? AND form_version = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("iisiss", $newTotalPoints, $indicator_id, $sdg_id, $year, $campus, $form_version);
        } else {
            // If no record exists, insert a new one with the form version
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, admin_pts, sdg_ID, created_year, campus, form_version) VALUES (?, ?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("iisiss", $indicator_id, $newTotalPoints, $sdg_id, $year, $campus, $form_version);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
        }

        $conn->commit();
        
        // Log the activity
        try {
            // Get user information from session
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            
            // Determine user type using helper function
            $user_type_info = determineUserType($campus);
            $user_type = $user_type_info['user_type'];
            $office_name = $user_type_info['office_name'];
            
            // Create the description
            $action_type = ($stmtCheck->num_rows > 0) ? 'updated' : 'submitted';
            $description = ucfirst($action_type) . " data for SDG 1.3.5 - Emergency Financial Assistance for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '1',
                '1.3.5',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }

        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
                "success" => true, 
                "message" => "Data saved successfully."
            ]);
        } else {
            header('Location: /components/forms/sdgs/indicators/SDG1/1.3/1.3.5.php?year=' . $year . '&success=1');
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            header('Location: /components/forms/sdgs/indicators/SDG1/1.3/1.3.5.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        if (isset($stmtCheck)) $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        $conn->close();
    }
} else {
    // Not a POST request
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "Invalid request method. POST required."]);
}