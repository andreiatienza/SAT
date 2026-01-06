<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Remove JSON header since we'll be redirecting for non-AJAX requests
// header('Content-Type: application/json');
require __DIR__ .'/../server/conn.php';
require_once __DIR__ .'/../helpers/activity_logger.php';
require_once __DIR__ .'/../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['sr_code']) && !isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    $male_gsis  = $_POST['gsis_male'];
    $female_gsis  = $_POST['gsis_female'];
    $gsis = $male_gsis + $female_gsis;
    $male_sss  = $_POST['sss_male'];
    $female_sss  = $_POST['sss_female'];
    $sss = $male_sss + $female_sss;
    $male_philhealth  = $_POST['philhealth_male'];
    $female_philhealth  = $_POST['philhealth_female'];
    $philhealth = $male_philhealth + $female_philhealth;
    $male_pagibig  = $_POST['pagibig_male'];
    $female_pagibig  = $_POST['pagibig_female'];
    $pagibig = $male_pagibig + $female_pagibig;
    $percent_gsis  = $_POST['gsis_percentage'];
    $percent_sss  = $_POST['sss_percentage'];
    $percent_philhealth  = $_POST['philhealth_percentage'];
    $percent_pagibig  = $_POST['pagibig_percentage'];
    
    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT member_ID FROM tb_emp_benefits WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_emp_benefits SET 
                            gsis_male = ?,
                            gsis_female = ?,
                            gsis_members = ?,
                            sss_male = ?,
                            sss_female = ?,
                            sss_members = ?,
                            philhealth_male = ?,
                            philhealth_female = ?,
                            philhealth_members = ?,
                            pagibig_male = ?,
                            pagibig_female = ?,
                            pagibig_members = ?,
                            gsis_percentage = ?,
                            sss_percentage = ?,
                            philhealth_percentage = ?,
                            pagibig_percentage = ?
                            WHERE created_year = ?
                            AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiiiddddsss", $male_gsis, $female_gsis, $gsis, $male_sss, $female_sss, $sss, $male_philhealth, $female_philhealth, $philhealth, $male_pagibig, $female_pagibig, $pagibig, $percent_gsis, $percent_sss, $percent_philhealth, $percent_pagibig, $year, $campus);
            if (! $stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_emp_benefits (gsis_male, gsis_female, gsis_members, sss_male, sss_female, sss_members, philhealth_male, philhealth_female, philhealth_members, pagibig_male, pagibig_female, pagibig_members, gsis_percentage, sss_percentage, philhealth_percentage, pagibig_percentage, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiiiiddddss", $male_gsis, $female_gsis, $gsis, $male_sss, $female_sss, $female_sss, $male_philhealth, $female_philhealth, $philhealth, $male_pagibig, $female_pagibig, $pagibig, $percent_gsis, $percent_sss, $percent_philhealth, $percent_pagibig, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 8.2.2 - Employee benefits for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '8',
                '8.2.2',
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
            header('Location: /components/forms/sdgs/indicators/SDG8/8.2/8.2.2.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG8/8.2/8.2.2.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}