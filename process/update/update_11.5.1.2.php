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
    
	$walk_male = $_POST['walk_male'];
	$walk_female = $_POST['walk_female'];
	$walk_to_work = $walk_male + $walk_female;

	$bicycle_male = $_POST['bicycle_male'];
	$bicycle_female = $_POST['bicycle_female'];
	$bicycle = $bicycle_male + $bicycle_female;

	$commute_male = $_POST['commute_male'];
	$commute_female = $_POST['commute_female'];
	$commute = $commute_male + $commute_female;

	$vehicle_male = $_POST['vehicle_male'];
	$vehicle_female = $_POST['vehicle_female'];
	
	$own_vehicle = $vehicle_male + $vehicle_female;

	$carpool_male = $_POST['carpool_male'];
	$carpool_female = $_POST['carpool_female'];
	$carpool = $carpool_male +$carpool_female;

	$walk_percentage = $_POST['walk_percentage'];
	$bicycle_percentage = $_POST['bicycle_percentage'];
	$commute_percentage = $_POST['commute_percentage'];
	$own_vehicle_percentage = $_POST['own_vehicle_percentage'];
	$carpool_percentage = $_POST['carpool_percentage'];

    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT id FROM tb_transportation_emp_data WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_transportation_emp_data SET 
                            walk_male = ?,
                            walk_female = ?, 
                            walk_to_work = ?,
                            bicycle_male = ?,
                            bicycle_female = ?,
                            bicycle_total = ?,
                            commute_male = ?,
                            commute_female = ?,
                            commute_total = ?,
                            own_vehicle_male = ?,
                            own_vehicle_female = ?,
                            own_vehicle_total = ?,
                            carpool_male = ?, 
                            carpool_female = ?,
                            carpool_total = ?,
                            walk_percentage = ?,
                            bicycle_percentage = ?,
                            commute_percentage = ?,
                            own_vehicle_percentage = ?,
                            carpool_percentage = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiiiiiiidddddss", $walk_male, $walk_female, $walk_to_work, $bicycle_male, $bicycle_female, $bicycle, $commute_male, $commute_female, $commute, $vehicle_male, $vehicle_female, $own_vehicle, $carpool_male, $carpool_female, $carpool, $walk_percentage, $bicycle_percentage, $commute_percentage, $own_vehicle_percentage, $carpool_percentage, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_transportation_emp_data (walk_male, walk_female, walk_to_work, bicycle_male, bicycle_female, bicycle_total, commute_male, commute_female, commute_total, own_vehicle_male, own_vehicle_female, own_vehicle_total, carpool_male, carpool_female, carpool_total, walk_percentage, bicycle_percentage, commute_percentage, own_vehicle_percentage, carpool_percentage, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiiiiiiidddddss", $walk_male, $walk_female, $walk_to_work, $bicycle_male, $bicycle_female, $bicycle, $commute_male, $commute_female, $commute, $vehicle_male, $vehicle_female, $own_vehicle, $carpool_male, $carpool_female, $carpool, $walk_percentage, $bicycle_percentage, $commute_percentage, $own_vehicle_percentage, $carpool_percentage, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 11.5.1.2 - Employee transportation data for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '11',
                '11.5.1.2',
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
            header('Location: /components/forms/sdgs/indicators/SDG11/11.5/11.5.1.2.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG11/11.5/11.5.1.2.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}