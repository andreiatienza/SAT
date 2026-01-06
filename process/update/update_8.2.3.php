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
    $male_internal  = $_POST['internal_male'];
    $female_internal  = $_POST['internal_female'];
    $internal_org = $male_internal + $female_internal;
    $male_external  = $_POST['external_male'];
    $female_external  = $_POST['external_female'];
    $external_org = $male_external + $female_external;
    $percent_internal = $_POST['internal_percentage'];
    $percent_external = $_POST['external_percentage'];
    
    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT union_ID FROM tb_employ_union WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_employ_union SET 
                            internal_org_male = ?,
                            internal_org_female = ?,
                            member_internal_org = ?,
                            external_org_male = ?,
                            external_org_female = ?,
                            member_external_org = ?,
                            percent_member_internal = ?,
                            percent_member_external = ?
                            WHERE created_year = ?
                            AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiddss", $male_internal, $female_internal, $internal_org, $male_external, $female_external, $external_org, $percent_internal, $percent_external, $year, $campus);
            if (! $stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_employ_union (internal_org_male, internal_org_female, member_internal_org, external_org_male, external_org_female, member_external_org, percent_member_internal, percent_member_external, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiddss", $male_internal, $female_internal, $internal_org, $male_external, $female_external, $external_org, $percent_internal, $percent_external, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 8.2.3 - Employee training programs for year {$year}";
            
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
                '8.2.3',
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
            header('Location: /components/forms/sdgs/indicators/SDG8/8.2/admin_8.2.3.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG8/8.2/admin_8.2.3.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}