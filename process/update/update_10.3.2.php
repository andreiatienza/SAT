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
    $disability_male  = $_POST['male_employees_with_disabilities'];
    $disability_female  = $_POST['female_employees_with_disabilities'];
    $tot_disability = $disability_male + $disability_female;
    $psychosocial  = $_POST['psychiatric_disorder'];
    $chronic_ill  = $_POST['chronic_illness_disability'];
    $learning  = $_POST['learning_disability'];
    $visual  = $_POST['visual_disability'];
    $orthopedic  = $_POST['orthopedic_disability'];
    $communication  = $_POST['communication_disability'];
    $congenital  = $_POST['congenital_disability'];
    $percent_pwd  = $_POST['percentage_pwds'];
    $tot_pwd_id  = $_POST['total_pwd_employees_with_id'];
    $percent_pwd_id = $_POST['percentage_pwd_employees_with_id'];

    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT rmp_ID  FROM tb_employees_with_disabilities WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_employees_with_disabilities SET 
                            male_employees_with_disabilities = ?,
                            female_employees_with_disabilities = ?,
                            total_employees_with_disabilities = ?,
                            psychiatric_disorder = ?,
                            chronic_illness_disability = ?,
                            learning_disability = ?,
                            visual_disability = ?,
                            orthopedic_disability = ?,
                            communication_disability = ?,
                            congenital_disability = ?,
                            percentage_pwds = ?,
                            total_pwd_employees_with_id = ?,
                            percentage_pwd_employees_with_id = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiididss", $disability_male, $disability_female, $tot_disability, $psychosocial, $chronic_ill, $learning, $visual, $orthopedic, $communication, $congenital, $percent_pwd, $tot_pwd_id, $percent_pwd_id, $year, $campus);
            if (! $stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_employees_with_disabilities (male_employees_with_disabilities, female_employees_with_disabilities, total_employees_with_disabilities, psychiatric_disorder, chronic_illness_disability, learning_disability, visual_disability, orthopedic_disability, communication_disability, congenital_disability, percentage_pwds, total_pwd_employees_with_id, percentage_pwd_employees_with_id, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiididss", $disability_male, $disability_female, $tot_disability, $psychosocial, $chronic_ill, $learning, $visual, $orthopedic, $communication, $congenital, $percent_pwd, $tot_pwd_id, $percent_pwd_id, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 10.3.2 - Employees with disabilities for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '10',
                '10.3.2',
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
            header('Location: /components/forms/sdgs/indicators/SDG10/10.3/10.3.2.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG10/10.3/10.3.2.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}