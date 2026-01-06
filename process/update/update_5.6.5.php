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
    $emp_male_solo  = $_POST['male_solo_parent_employees'];
    $emp_female_solo  = $_POST['female_solo_parent_employees'];
    $tot_emp_solo = $emp_male_solo + $emp_female_solo;
    $emp_male_solo_id  = $_POST['male_solo_parent_id_employees'];
    $emp_female_solo_id  = $_POST['female_solo_parent_id_employees'];
    $tot_emp_solo_id = $emp_male_solo_id + $emp_female_solo_id;
    $stud_male_solo  = $_POST['male_solo_parent_students'];
    $stud_female_solo  = $_POST['female_solo_parent_students'];
    $tot_stud_solo = $stud_male_solo + $stud_male_solo;
    $stud_male_solo_id  = $_POST['male_solo_parent_id_students'];
    $stud_female_solo_id  = $_POST['female_solo_parent_id_students'];
    $tot_stud_solo_id = $stud_male_solo_id + $stud_female_solo_id;
    $child_solo_emp  = $_POST['children_of_solo_parents_employees'];
    $child_solo_stud  = $_POST['children_of_solo_parents_students'];

    $year = $_POST['year'];
    
    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT solo_parent_ID FROM tb_solo_parent WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus
        );
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_solo_parent SET 
                            solo_parent_emp_male = ?,
                            solo_parent_emp_female = ?,
                            solo_parent_emp = ?,
                            solo_emp_id_male = ?,
                            solo_emp_id_female = ?,
                            solo_emp_id = ?,
                            solo_parent_stud_male = ?,
                            solo_parent_stud_female = ?,
                            solo_parent_stud = ?,
                            solo_stud_id_male = ?,
                            solo_stud_id_female = ?,
                            solo_stud_id = ?,
                            child_solo_emp = ?,
                            child_solo_stud = ?
                            WHERE created_year = ?
                            AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiiiiiiss", $emp_male_solo, $emp_female_solo, $tot_emp_solo, $emp_male_solo_id, $emp_female_solo_id, $tot_emp_solo_id, $stud_male_solo, $stud_female_solo, $tot_stud_solo, $stud_male_solo_id, $stud_female_solo_id, $tot_stud_solo_id, $child_solo_emp, $child_solo_stud, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_solo_parent (solo_parent_emp_male, solo_parent_emp_female, solo_parent_emp, solo_emp_id_male, solo_emp_id_female, solo_emp_id, 
            solo_parent_stud_male, solo_parent_stud_female, solo_parent_stud, solo_stud_id_male, solo_stud_id_female, solo_stud_id, child_solo_emp, child_solo_stud, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiiiiiiss", $emp_male_solo, $emp_female_solo, $tot_emp_solo, $emp_male_solo_id, $emp_female_solo_id, $tot_emp_solo_id, $stud_male_solo, 
            $stud_female_solo, $tot_stud_solo, $stud_male_solo_id, $stud_female_solo_id, $tot_stud_solo_id, $child_solo_emp, $child_solo_stud, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 5.6.5 - Solo parent for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '5',
                '5.6.5',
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
            header('Location: /components/forms/sdgs/indicators/SDG5/5.6/admin_5.6.5.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG5/5.6/admin_5.6.5.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}