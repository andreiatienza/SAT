<?php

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

	$total_gad_obv = $_POST['total_gad_observances'] ?? 0;

	$ppa_title = $_POST['ppa_title'] ?? [];
	$ppa_description = $_POST['ppa_description'] ?? [];
	$total_cost = $_POST['total_cost'] ?? [];
	$fund_source = $_POST['fund_source'] ?? [];
	$sdg_id = 5;
	
	$year = $_POST['year'] ?? "";
	$subindicator_id = "5.9.2";
	
	$office_role = $_SESSION['office_role'];

	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_ppa_contents (total_conducted_gad, sdg_ID, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iisss", $total_gad_obv,  $sdg_id, $year, $subindicator_id, $campus);
		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_ppa_contents: " . $stmtQuery->error);
		}

		$ppa_contents_ID = $conn->insert_id;

		// Insert each PPA detail
		$sqlPPA = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, subindicator_no, created_year, campus) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtPPA = $conn->prepare($sqlPPA);

		foreach ($ppa_title as $index => $ppaTitle) {
			$ppaDesc = $ppa_description[$index];
			$totalCost = $total_cost[$index]; // Validate cost as float
			$fundSource = $fund_source[$index];

			$stmtPPA->bind_param("isssssss", $ppa_contents_ID, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $subindicator_id, $year, $campus);

			if (!$stmtPPA->execute()) {
				throw new Exception("Error inserting into tb_ppa_details for entry $index: " . $stmtPPA->error);
			}
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.9.2 GAD Observances'";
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
			$description = "Submitted data for SDG 5.9.2 - GAD Observances for year {$year}";
			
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
				'5.9.2',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["status" => "success", "message" => "Data submitted successfully."]);

	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(["status" => "error", "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		$stmtQuery->close();
		if (isset($stmtPPA)) {
			$stmtPPA->close();
		}
		if (isset($stmtUpdateOffice)) {
			$stmtUpdateOffice->close();
		}
		$conn->close();
	}
}