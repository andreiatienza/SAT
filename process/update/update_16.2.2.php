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
    $male_internal  = $_POST['internal_male'];
    $female_internal  = $_POST['internal_female'];
    $internal_org = $male_internal + $female_internal;
    $male_external  = $_POST['external_male'];
    $female_external  = $_POST['external_female'];
    $external_org = $male_external + $female_external;
    $percent_internal = $_POST['internalPercentage'];
    $percent_external = $_POST['externalPercentage'];
    
    $year = $_POST['year'];
    $sdg_id = 16;
    $indicator_id = 94;

    // Define the form version dynamically based on input or logic
    $form_version = '16.2.2';  // Set the version for Form 16.2.2

    // Default value for totalPointsToAdd if not set
    $totalPoints = min($percent_external / 20, 5);

    $conn->begin_transaction();
    try {
        // Check if record exists in tb_stud_union
        $checkQuery = "SELECT union_ID FROM tb_stud_union WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record in tb_stud_union
            $updateQuery = "UPDATE tb_stud_union SET 
                            internal_org_male = ?,
                            internal_org_female = ?,
                            member_internal_org = ?,
                            external_org_male = ?,
                            external_org_female = ?,
                            member_external_org = ?,
                            percent_member_internal = ?,
                            percent_member_external = ?,
                            form_version = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiddsss", $male_internal, $female_internal, $internal_org, $male_external, $female_external, $external_org, $percent_internal, $percent_external, $form_version, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record into tb_stud_union
            $insertQuery = "INSERT INTO tb_stud_union (internal_org_male, internal_org_female, member_internal_org, external_org_male, external_org_female, member_external_org, percent_member_internal, percent_member_external, form_version, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiddsss", $male_internal, $female_internal, $internal_org, $male_external, $female_external, $external_org, $percent_internal, $percent_external, $form_version, $year, $campus);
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
            $stmtPoints->bind_param("iisiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus, $form_version);
        } else {
            // If no record exists, insert a new one with the form version
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, admin_pts, sdg_ID, created_year, campus, form_version) VALUES (?, ?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("iisiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus, $form_version);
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
            $description = ucfirst($action_type) . " data for SDG 16.2.2 - Violence prevention programs for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '16',
                '16.2.2',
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
            header('Location: /components/forms/sdgs/indicators/SDG16/16.2/admin_16.2.2.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG16/16.2/admin_16.2.2.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        $conn->close();
    }
}