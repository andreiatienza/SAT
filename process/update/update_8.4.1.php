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
    $male_inside  = $_POST['male_ojts_inside_campus'];
    $female_inside  = $_POST['female_ojts_inside_campus'];
    $inside_ojt = $male_inside + $female_inside;
    $male_outside  = $_POST['male_ojts_outside_orgs'];
    $female_outside  = $_POST['female_ojts_outside_orgs'];
    $outside_ojt = $male_outside + $female_outside;
    $male_in_out  = $_POST['male_ojts_both_orgs'];
    $female_in_out  = $_POST['female_ojts_both_orgs'];
    $in_out_ojt = $male_in_out + $female_in_out;
    $percent_work  = $_POST['percentage_with_work_placements'];
    
    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT ojt_ID FROM tb_ojt_incampus WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_ojt_incampus SET 
                            male_ojts_inside_campus = ?,
                            female_ojts_inside_campus = ?,
                            ojts_inside_campus = ?,
                            male_ojts_outside_orgs = ?,
                            female_ojts_outside_orgs = ?,
                            ojts_outside_orgs = ?,
                            male_ojts_both_orgs = ?,
                            female_ojts_both_orgs = ?,
                            ojts_both_orgs = ?,
                            percentage_with_work_placements = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiidss", $male_inside, $female_inside, $inside_ojt, $male_outside, $female_outside, $outside_ojt, $male_in_out, $female_in_out, $in_out_ojt, $percent_work, $year, $campus);
            if (! $stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_ojt_incampus (male_ojts_inside_campus, female_ojts_inside_campus, ojts_inside_campus, male_ojts_outside_orgs, female_ojts_outside_orgs, ojts_outside_orgs, male_ojts_both_orgs, female_ojts_both_orgs, ojts_both_orgs, percentage_with_work_placements, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiidss", $male_inside, $female_inside, $inside_ojt, $male_outside, $female_outside, $outside_ojt, $male_in_out, $female_in_out, $in_out_ojt, $percent_work, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 8.4.1 - Resource efficiency programs for year {$year}";
            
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
                '8.4.1',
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
            header('Location: /components/forms/sdgs/indicators/SDG8/8.4/8.4.1.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG8/8.4/8.4.1.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}