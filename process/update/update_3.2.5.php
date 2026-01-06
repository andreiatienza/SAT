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
    $sex_act_emp  = $_POST['sexually_active_employees'];
    $pregnant_emp  = $_POST['pregnant_employees'];
    $give_birth_emp  = $_POST['employees_given_birth'];
    $preg_loss_emp  = $_POST['employees_pregnancy_loss'];
    $impreg_some_emp  = $_POST['employees_impregnated_someone'];
    $test_hiv_emp  = $_POST['employees_tested_hiv'];
    $percent_sex_act_emp  = $_POST['percentage_sexually_active'];
    $percent_pregnant_emp  = $_POST['percentage_pregnant'];
    $percent_give_birth_emp  = $_POST['percentage_given_birth'];
    $percent_preg_loss_emp  = $_POST['percentage_pregnancy_loss'];
    $percent_impreg_some_emp  = $_POST['percentage_impregnated'];
    $percent_test_hiv_emp  = $_POST['percentage_tested_hiv'];

    $year = $_POST['year'];
    
    $conn->begin_transaction();
    
    try {
        // Check if record exists
        $checkQuery = "SELECT health_emp_ID FROM tb_health_services_employee WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_health_services_employee SET 
                            total_sexually_active = ?,
                            preg_emp = ?,
                            given_birth_emp = ?,
                            preg_loss_emp = ?,
                            impreg_emp = ?,
                            tested_hiv_emp = ?,
                            percent_sexually_act_emp = ?,
                            percent_pregnant_emp = ?,
                            percent_birth_emp = ?, 
                            percent_loss_emp = ?,
                            percent_impreg_emp = ?,
                            percent_hiv_emp = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiddddddss", $sex_act_emp, $pregnant_emp, $give_birth_emp, $preg_loss_emp, $impreg_some_emp, $test_hiv_emp, $percent_sex_act_emp, $percent_pregnant_emp, $percent_give_birth_emp, $percent_preg_loss_emp, $percent_impreg_some_emp, $percent_test_hiv_emp, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_health_services_employee (total_sexually_active, preg_emp, given_birth_emp, preg_loss_emp, impreg_emp, 
            tested_hiv_emp, percent_sexually_act_emp, percent_pregnant_emp, percent_birth_emp, percent_loss_emp, percent_impreg_emp, percent_hiv_emp, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiddddddss", $sex_act_emp, $pregnant_emp, $give_birth_emp, $preg_loss_emp, $impreg_some_emp, $test_hiv_emp, $percent_sex_act_emp, $percent_pregnant_emp, $percent_give_birth_emp, $percent_preg_loss_emp, $percent_impreg_some_emp, $percent_test_hiv_emp, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 3.2.5 - Substance Abuse Prevention for year {$year}";
            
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
                '3.2.5',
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
            header('Location: /components/forms/sdgs/indicators/SDG3/3.2/3.2.5.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG3/3.2/3.2.5.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}