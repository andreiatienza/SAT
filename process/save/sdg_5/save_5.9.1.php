<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1); // Display errors on the screen
ini_set('log_errors', 1); // Log errors to a file
ini_set('error_log', 'path/to/your/error.log'); // Specify the path to your error log file

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}


header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
	$total_cap_dev_sessions = $_POST['total_cap_dev_sessions'] ?? 0;

	$male_beneficiaries = isset($_POST['male_beneficiaries']) ? intval($_POST['male_beneficiaries']) : 0;
	$female_beneficiaries = isset($_POST['female_beneficiaries']) ? intval($_POST['female_beneficiaries']) : 0;
	$total_beneficiaries = $male_beneficiaries + $female_beneficiaries;
	
	$ppa_title = $_POST['ppa_title'] ?? [];
	$ppa_description = $_POST['ppa_description'] ?? [];
	$total_cost = $_POST['total_cost'] ?? [];
	$fund_source = $_POST['fund_source'] ?? "";
	
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];

	$formula = $total_cap_dev_sessions / 11;
	$totalPoints = min($formula, 8);

	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_capacity_dev_session (total_capdev_sessions, total_beneficiaries, 
        male_beneficiery, female_beneficiery, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iiiidss", $total_cap_dev_sessions, $total_beneficiaries, $male_beneficiaries, $female_beneficiaries, $totalPoints, $year, $campus);

		if (!$stmtQuery->execute()) {
			error_log("Error inserting into tb_capacity_dev_session: " . $stmtQuery->error); // Log error
			throw new Exception("Error inserting into tb_capacity_dev_session: " . $stmtQuery->error);
		}

		$ppa_contents_ID = $conn->insert_id;

    		$sqlPPA = "INSERT INTO tb_ppa_capacity_dev_session (capacity_id, title_ppa, short_description, total_cost, fund_source, created_year, campus) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtPPA = $conn->prepare($sqlPPA);

		foreach ($ppa_title as $index => $ppaTitle) {
			$ppaDesc = !empty($ppa_description[$index]) ? $ppa_description[$index] : null; // Set to NULL if empty
			$totalCost = !empty($total_cost[$index]) ? $total_cost[$index] : null; // Set to NULL if empty
			$fundSource = !empty($fund_source[$index]) ? $fund_source[$index] : null; // Set to NULL if empty

			$stmtPPA->bind_param("issssss", $ppa_contents_ID, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);

			if (!$stmtPPA->execute()) {
				error_log("Error inserting into tb_ppa_details for entry $index: " . $stmtPPA->error); // Log error
				throw new Exception("Error inserting into tb_ppa_details for entry $index: " . $stmtPPA->error);
			}
		}

		$sdg_id = 5;
		// Check if a record exists in tb_indicator_points
		$indicator_id = 36; // Assuming you have an indicator ID to check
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.9.1 Capacity Development Sessions'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}

		$conn->commit();
		
		// Log the activity
		try {
			// Get user information from session
			$user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
			$user_name = $_SESSION['name'] ?? 'Unknown User';
			
			// Since this is an office form, the user type is always 'Office'
			$user_type = 'Office';
			$office_name = $office_role; // Use the office role as office name
			
			// Create the description
			$description = "Submitted data for SDG 5.9.1 - Capacity Development Sessions for year {$year}";
			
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
				'5.9.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["status" => "success", "message" => "Data submitted successfully."]);

	} catch (Exception $e) {
		$conn->rollback();
		error_log("Transaction failed: " . $e->getMessage()); // Log error
		echo json_encode(["status" => "error", "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		$stmtQuery->close();
		if (isset($stmtPPA)) 
			$stmtPPA->close();
		if (isset($stmtPoints))
			$stmtPoints->close();
		if (isset($stmtUpdateOffice)) 
			$stmtUpdateOffice->close();
		
		$conn->close();
	}
}