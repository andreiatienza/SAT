<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
	// Validate and sanitize inputs
	// Capture the data from the POST request
	$male_flexible_employees = $_POST['male_flexible_employees'];
	$female_flexible_employees = $_POST['female_flexible_employees'];
	$total_flexible_employees = $male_flexible_employees + $female_flexible_employees;
	
	$male_remote_employees = $_POST['male_remote_employees'];
	$female_remote_employees = $_POST['female_remote_employees'];
	$total_remote_employees = $male_remote_employees + $female_remote_employees;
	
	$male_condensed_week_employees = $_POST['male_condensed_week_employees'];
	$female_condensed_week_employees = $_POST['female_condensed_week_employees'];
	$total_condensed_week_employees = $male_condensed_week_employees + $female_condensed_week_employees;
	
	$sustainable_work_percentage = $_POST['sustainable_work_percentage'];
	
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];


	$raw_points = $sustainable_work_percentage / 25;
	$total_points = ($raw_points >= 5) ? 5 : $raw_points;

	$total_points = min(5, $total_points);

	$sdg_id = 11;

	$conn->begin_transaction();

	try {
		// SQL query to insert into tb_employee_work_arrangements
		$sqlQuery = "INSERT INTO tb_employee_work_arrangements 
            (total_flexible_employees, female_flexible_employees, male_flexible_employees, total_remote_employees, 
            male_remote_employees, female_remote_employees, total_condensed_week_employees, 
            male_condensed_week_employees, female_condensed_week_employees, sustainable_work_percentage, total_points, created_year ,sdg_ID, campus) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

		// Prepare the SQL statement
		$stmtQuery = $conn->prepare($sqlQuery);

		// Check if the statement was prepared correctly
		if ($stmtQuery === false) {
			throw new Exception("Error preparing statement: " . $conn->error);
		}

		// Bind the parameters
		$stmtQuery->bind_param(
			"iiiiiiiiidisis",
			$total_flexible_employees,
			$male_flexible_employees,
			$female_flexible_employees,
			$total_remote_employees,
			$male_remote_employees,
			$female_remote_employees,
			$total_condensed_week_employees,
			$male_condensed_week_employees,
			$female_condensed_week_employees,
			$sustainable_work_percentage,
			$total_points, $year, $sdg_id, $campus
		);

		// Execute the statement
		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_employee_work_arrangements: " . $stmtQuery->error);
		}
		
            $indicator_id = 71; // Assuming indicator ID for Clean Energy
                // Check if a record exists in tb_indicator_points
            $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
            $stmtCheck = $conn->prepare($checkIndicator);
            $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
            $stmtCheck->execute();
            $stmtCheck->store_result();
    
            if ($stmtCheck->num_rows > 0) {
                // Update existing record
                $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
                $stmtPoints = $conn->prepare($updatePoints);
                $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
            } else {
                // Insert new record
                $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                $stmtPoints = $conn->prepare($insertPoints);
                $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
            }
    
            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
            }

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '11.5.4 Proportion of employees that practice remote working'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}

		// Commit transaction
		$conn->commit();

		// Log the activity
		try {
			$user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
			$user_name = $_SESSION['name'] ?? 'Unknown User';
			$user_type = 'Office';
			$office_name = $office_role;
			$desc = "Submitted data for SDG 11.5.4 - Proportion of employees that practice remote working for year {$year}";
			logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '11', '11.5.4', $conn);
		} catch (Exception $e) {
			error_log('Error logging activity: ' . $e->getMessage());
		}

		// Success response
		echo json_encode(['status' => 'success','message' => 'Data submitted successfully.']);

	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();

		// Error response
		echo json_encode([
			'status' => 'error',
			'message' => 'Transaction failed: ' . $e->getMessage()
		]);
	} finally {
		// Close prepared statements
		$stmtQuery->close();
		if (isset($stmtResearch)) {
			$stmtResearch->close();
		}
		if (isset($stmtUpdateOffice)) {
			$stmtUpdateOffice->close();
		}
		if (isset($stmtPoints))
		    $stmtPoints->close();
		$conn->close();
	}
}