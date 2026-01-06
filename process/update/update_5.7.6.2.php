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
    $fam_abuse_male  = $_POST['family_abuse_male'];
    $fam_abuse_female  = $_POST['family_abuse_female'];
    $fam_abuse = $fam_abuse_male + $fam_abuse_female;
    $part_abuse_male  = $_POST['partner_abuse_male'];
    $part_abuse_female  = $_POST['partner_abuse_female'];
    $partner_abuse = $part_abuse_male + $part_abuse_female;
    $other_abuse_male  = $_POST['other_abuse_male'];
    $other_abuse_female  = $_POST['other_abuse_female'];
    $other_abuse = $other_abuse_male + $other_abuse_female;
    $report_abuse_male  = $_POST['reported_abuse_male'];
    $report_abuse_female  = $_POST['reported_abuse_female'];
    $report_abuse = $report_abuse_male + $report_abuse_female;
    $confide_abuse_male  = $_POST['confided_abuse_male'];
    $confide_abuse_female  = $_POST['confided_abuse_female'];
    $confide_abuse = $confide_abuse_male + $confide_abuse_female;
    $percent_fam_abuse = $_POST['percentage_family_abuse'];
    $percent_partner_abuse = $_POST['percentage_partner_abuse'];
    $percent_other_abuse = $_POST['percentage_other_abuse'];
    
    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT abuse_emp_ID FROM tb_stat_abuse_employee WHERE created_year = ?  AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_stat_abuse_employee SET 
                            abuse_fam_emp_male = ?,
                            abuse_fam_emp_female = ?,
                            abuse_fam_emp = ?,
                            abuse_former_emp_male = ?,
                            abuse_former_emp_female = ?,
                            abuse_former_emp = ?,
                            abuse_other_emp_male = ?,
                            abuse_other_emp_female = ?,
                            abuse_other_emp = ?,
                            report_emp_male = ?,
                            report_emp_female = ?,
                            report_emp = ?,
                            confide_emp_male = ?,
                            confide_emp_female = ?,
                            confide_emp = ?,
                            percent_fam_emp = ?,
                            percent_former_emp = ?,
                            percent_other_emp = ?
                            WHERE created_year = ?
                            AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiiiiiiidddss", $fam_abuse_male, $fam_abuse_female, $fam_abuse, $part_abuse_male, $part_abuse_female, $partner_abuse, $other_abuse_male, $other_abuse_female, $other_abuse, $report_abuse_male, $report_abuse_female, $report_abuse, $confide_abuse_male, $confide_abuse_female, $confide_abuse, $percent_fam_abuse, $percent_partner_abuse, $percent_other_abuse, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_stat_abuse_employee (abuse_fam_emp_male, abuse_fam_emp_female, abuse_fam_emp, abuse_former_emp_male, abuse_former_emp_female, abuse_former_emp, abuse_other_emp_male, abuse_other_emp_female, abuse_other_emp, report_emp_male, report_emp_female, report_emp, confide_emp_male, confide_emp_female, confide_emp, percent_fam_emp, percent_former_emp, percent_other_emp, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiiiiiiidddss", $fam_abuse_male, $fam_abuse_female, $fam_abuse, $part_abuse_male, $part_abuse_female, $partner_abuse, $other_abuse_male, $other_abuse_female, $other_abuse, $report_abuse_male, $report_abuse_female, $report_abuse, $confide_abuse_male, $confide_abuse_female, $confide_abuse, $percent_fam_abuse, $percent_partner_abuse, $percent_other_abuse, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 5.7.6.2 - Employees Abuse for year {$year}";
            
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
                '5.7.6.2',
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
            header('Location: /components/forms/sdgs/indicators/SDG5/5.7/5.7.6.2.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG5/5.7/5.7.6.2.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}