<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Remove JSON header since we'll be redirecting for non-AJAX requests
// header('Content-Type: application/json');
require __DIR__ .'/../server/conn.php';
require_once __DIR__ .'/../helpers/activity_logger.php';
require_once __DIR__ .'/../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../not_authorized.php');
	exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    
    $low_cut_pov_male = $_POST['low_inc_cut_pov_male'];
    $low_cut_pov_female = $_POST['low_inc_cut_pov_female'];
    $low_inc_cut_pov = $low_cut_pov_male + $low_cut_pov_female;
    

    $low_inc_eat_less_male  = $_POST['low_inc_less_pov_male'];
    $low_inc_eat_less_female  = $_POST['low_inc_less_pov_female'];
    $low_inc_eat_less_pov  = $low_inc_eat_less_male + $low_inc_eat_less_female;
    
    
    $low_inc_board_male = $_POST['low_inc_board_dorm_male'];
    $low_inc_board_female = $_POST['low_inc_board_dorm_female'];
    $low_inc_board_dorm = $low_inc_board_male + $low_inc_board_female;
    
    
    $low_inc_abv_comm_male = $_POST['low_inc_above_comm_male'];
    $low_inc_abv_comm_female = $_POST['low_inc_above_comm_female'];
    $low_inc_abv_comm  = $low_inc_abv_comm_male + $low_inc_abv_comm_female;
    
    
    $low_inc_legal_ass_male = $_POST['low_inc_legal_assiss_male'];
    $low_inc_legal_ass_female = $_POST['low_inc_legal_assiss_female'];
    $low_inc_legal_ass  = $low_inc_legal_ass_male + $low_inc_legal_ass_female;
    
    $year = $_POST['year'];
    $sdg_id = 1;
    $indicator_id = 15;
    
    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT support_ID FROM tb_low_income_student_support WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_low_income_student_support SET 
                            low_income_students_cut_meals = ?, 
                            low_income_students_cut_meals_male = ?,
                            low_income_students_cut_meals_female = ?,
                            low_income_students_eat_less = ?,
                            low_income_students_eat_less_male = ?,
                            low_income_students_eat_less_female = ?,
                            low_income_students_boarding_house = ?,
                            low_income_students_boarding_house_male = ?,
                            low_income_students_boarding_house_female = ?,
                            low_income_students_commuting = ?,
                            low_income_students_commuting_male = ?,
                            low_income_students_commuting_female = ?,
                            low_income_students_legal_ass = ?,
                            low_income_students_legal_male = ?,
                            low_income_students_legal_female = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiiiiiiiss",  $low_inc_cut_pov, $low_cut_pov_male, $low_cut_pov_female, $low_inc_eat_less_pov, $low_inc_eat_less_male, $low_inc_eat_less_female, $low_inc_board_dorm, $low_inc_board_male, $low_inc_board_female, $low_inc_abv_comm, $low_inc_abv_comm_male, $low_inc_abv_comm_female,
                $low_inc_legal_ass, $low_inc_legal_ass_male, $low_inc_legal_ass_female, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_low_income_student_support (low_income_students_cut_meals, low_income_students_cut_meals_male, low_income_students_cut_meals_female, low_income_students_eat_less, low_income_students_eat_less_male, low_income_students_eat_less_female, low_income_students_boarding_house, low_income_students_boarding_house_male, low_income_students_boarding_house_female, low_income_students_commuting, low_income_students_commuting_male, 
                low_income_students_commuting_female, low_income_students_legal_ass, low_income_students_legal_male, low_income_students_legal_female, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiiiiiiiss", $low_inc_cut_pov,  $low_cut_pov_male, $low_cut_pov_female, $low_inc_eat_less_pov, $low_inc_eat_less_male, $low_inc_eat_less_female, $low_inc_board_dorm, $low_inc_board_male, $low_inc_board_female, $low_inc_abv_comm, $low_inc_abv_comm_male, $low_inc_abv_comm_female, 
                $low_inc_legal_ass, $low_inc_legal_ass_male, $low_inc_legal_ass_female, $year, $campus);
            if (! $stmtInsert->execute()) {
                throw new Exception("Error inserting data: " . $stmtInsert->error);
            }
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
            $description = ucfirst($action_type) . " data for SDG 1.3.3 - Financial Aid Programs for year {$year}";
            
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
                '1.3.3',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            // For AJAX requests, return JSON
            header('Content-Type: application/json');
            echo json_encode(["success" => true, "message" => "Data saved successfully."]);
        } else {
            // For regular form submissions, redirect back to the form
            header('Location: /components/forms/sdgs/indicators/SDG1/1.3/admin_1.3.3.php?year=' . $year);
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();
        
        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            // For AJAX requests, return JSON
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            // For regular form submissions, redirect with error parameter
            header('Location: /components/forms/sdgs/indicators/SDG1/1.3/admin_1.3.3.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}