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
    $sex_act_stud  = $_POST['sexually_active_students'];
    $pregnant_stud  = $_POST['pregnant_students'];
    $give_birth_stud  = $_POST['students_given_birth'];
    $preg_loss_stud  = $_POST['students_pregnancy_loss'];
    $impreg_some_stud  = $_POST['students_impregnated_someone'];
    $test_hiv_stud  = $_POST['students_tested_hiv'];
    $percent_sex_act_stud  = $_POST['percentage_sexually_active'];
    $percent_pregnant_stud  = $_POST['percentage_pregnant'];
    $percent_give_birth_stud  = $_POST['percentage_given_birth'];
    $percent_preg_loss_stud  = $_POST['percentage_pregnancy_loss'];
    $percent_impreg_some_stud  = $_POST['percentage_impregnated'];
    $percent_test_hiv_stud  = $_POST['percentage_tested_hiv'];

    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT health_stud_ID  FROM tb_health_services_students WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_health_services_students SET 
                            total_sexually_active = ?,
                            preg_stud = ?,
                            given_birth_stud = ?,
                            preg_loss_stud = ?,
                            impreg_stud = ?,
                            tested_hiv_stud = ?,
                            percent_sexually_act_stud = ?,
                            percent_pregnant_stud = ?,
                            percent_birth_stud = ?, 
                            percent_loss_stud = ?,
                            percent_impreg_stud = ?,
                            percent_hiv_stud = ?
                            WHERE created_year = ?  AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiddddddss", $sex_act_stud, $pregnant_stud, $give_birth_stud, $preg_loss_stud, $impreg_some_stud, $test_hiv_stud, $percent_sex_act_stud, $percent_pregnant_stud, $percent_give_birth_stud, $percent_preg_loss_stud, $percent_impreg_some_stud, $percent_test_hiv_stud, $year, $campus);
            if (! $stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_health_services_students (total_sexually_active, preg_stud, given_birth_stud, preg_loss_stud, impreg_stud, 
            tested_hiv_stud, percent_sexually_act_stud, percent_pregnant_stud, percent_birth_stud, percent_loss_stud, percent_impreg_stud, percent_hiv_stud, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiddddddss", $sex_act_stud, $pregnant_stud, $give_birth_stud, $preg_loss_stud, $impreg_some_stud, $test_hiv_stud, $percent_sex_act_stud, $percent_pregnant_stud, $percent_give_birth_stud, $percent_preg_loss_stud, $percent_impreg_some_stud, $percent_test_hiv_stud, $year, $campus);
            if (!$stmtInsert->execute()) {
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
            $description = ucfirst($action_type) . " data for SDG 3.2.4 - Mental Health Services for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '3',
                '3.2.4',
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
            header('Location: /components/forms/sdgs/indicators/SDG3/3.2/3.2.4.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG3/3.2/3.2.4.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}