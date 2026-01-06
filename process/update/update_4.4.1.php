<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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
    $tot_first_gen_stud  = $_POST['total_first_gen_students'];
    $tot_first_yr  = $_POST['total_first_year_students'];
    $first_yr_first_gen  = $_POST['first_gen_first_year_students'];
    $percent_first_gen  = $_POST['percentage_first_gen'];
    $percent_first_gen_yr  = $_POST['percentage_first_year_first_gen'];

    $year = $_POST['year'];
    $sdg_id = 4;
    $indicator_id = 27;
    $form_version = '4.4.1';

    // Calculate new points
    $totalPoints = min($percent_first_gen_yr / 10, 25);

    $conn->begin_transaction();
    try {
        // Check if the record exists in tb_proportion_first_gen_studs
        $checkQuery = "SELECT first_gen_ID FROM tb_proportion_first_gen_studs WHERE created_year = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_proportion_first_gen_studs SET 
                            total_first_gen_studs = ?,
                            total_first_year_studs = ?,
                            total_first_gen_first_year = ?,
                            percent_studs_first_gen = ?,
                            percent_first_year_first_gen = ?,
                            total_points = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiidss", $tot_first_gen_stud, $tot_first_yr, $first_yr_first_gen, $percent_first_gen, $percent_first_gen_yr, $newPoints, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_proportion_first_gen_studs (total_first_gen_studs, total_first_year_studs, total_first_gen_first_year, percent_studs_first_gen, percent_first_year_first_gen, total_points, created_year, campus)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiidss", $tot_first_gen_stud, $tot_first_yr, $first_yr_first_gen, $percent_first_gen, $percent_first_gen_yr, $newPoints, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 4.4.1 - Skills Development Programs for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '4',
                '4.4.1',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(["success" => true, "message" => "Data saved successfully."]);
        } else {
            header('Location: /components/forms/sdgs/indicators/SDG4/4.4/4.4.1.php?year=' . $year);
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            header('Location: /components/forms/sdgs/indicators/SDG4/4.4/4.4.1.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        if (isset($stmtCheck) && $stmtCheck instanceof mysqli_stmt) {
            $stmtCheck->close();
        }
        if (isset($stmtUpdate) && $stmtUpdate instanceof mysqli_stmt) {
            $stmtUpdate->close();
        }
        if (isset($stmtInsert) && $stmtInsert instanceof mysqli_stmt) {
            $stmtInsert->close();
        }
        if (isset($stmtPoints) && $stmtPoints instanceof mysqli_stmt) {
            $stmtPoints->close();
        }
        $conn->close();
    }
}