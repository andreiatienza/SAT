<?php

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

	$committee_existence = $_POST['committee_existence'];
	$totalPoints = 0;
	$totalPoints = ($committee_existence === 'Yes') ? 3 : 0;
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];
	$campus = $_SESSION['campus'];
	$sdg_id = 10;

	// Start transaction
	$conn->begin_transaction();

	try {
		// SQL query to insert into tb_committee_existence
		$sqlQuery = "INSERT INTO tb_committee_existence (committee_existence, total_points, created_year, campus) VALUES (?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);

		// Bind the parameter
		$stmtQuery->bind_param("siss", $committee_existence, $totalPoints, $year, $campus);

		// Execute the statement
		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_committee_existence: " . $stmtQuery->error);
		}
		
		    // Check if a record exists in tb_indicator_points  
    		$indicator_id = 66; // Assuming you have an indicator ID to check
    		$sdg_id = 10;
    		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
    		$stmtCheck = $conn->prepare($checkIndicator);
    		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
    		$stmtCheck->execute();
    		$stmtCheck->store_result();
    
    		if ($stmtCheck->num_rows > 0) {
    			// Record exists, update the points
    			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
    			$stmtPoints = $conn->prepare($updatePoints);
    			$stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
    
    			if (!$stmtPoints->execute()) {
    				throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
    			}
    		} else {
    			// No record exists, insert a new one
    			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
    			$stmtPoints = $conn->prepare($insertPoints);
    			$stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
    
    			if (!$stmtPoints->execute()) {
    				throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
    			}
    		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '10.8.5 Campus diversity officer'";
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
			$desc = "Submitted data for SDG 10.8.5 - Campus diversity officer for year {$year}";
			logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '10', '10.8.5', $conn);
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
		if (isset($stmtResearch)) 
			$stmtResearch->close();
		if (isset($stmtPoints))
		    $stmtPoints->close();
		if (isset($stmtUpdateOffice))
			$stmtUpdateOffice->close();
		$conn->close();
	}
}
