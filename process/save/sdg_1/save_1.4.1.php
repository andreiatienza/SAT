<?php
header('Content-Type: application/json');
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
	$tot_assistance = $_POST['total_assistance'] ?? 0;

	$ppa_title = $_POST['ppa_title'] ?? [];
	$ppa_desc = $_POST['ppa_description'] ?? [];
	$tot_cost = $_POST['total_cost'] ?? [];
	$fund_source = $_POST['fund_source'] ?? [];
	
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];
    $subindicator_id = '1.4.1';
	$sdg_id = 1;

    $totalPoints = 0;
	$totalPoints = ($tot_assistance >= 5) ? 5 : $tot_assistance;

	// Start transaction
	$conn->begin_transaction();

	try {
		// Insert total low income support and points into tb_ppa_contents
		$sqlQuery = "INSERT INTO tb_ppa_contents (total_assistance_startup, total_points, sdg_ID, subindicator_no, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);

		if (!$stmtQuery) {
			throw new Exception("Failed to prepare statement for tb_ppa_contents: " . $conn->error);
		}

		$stmtQuery->bind_param("idisss", $tot_assistance, $totalPoints, $sdg_id, $subindicator_id, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Failed to execute statement for tb_ppa_contents: " . $stmtQuery->error);
		}

		// Retrieve the generated ID
		$ppa_contents_ID = $conn->insert_id;

		// Insert each PPA detail
		$sqlPPA = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, subindicator_no, created_year, campus) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtPPA = $conn->prepare($sqlPPA);

		if (!$stmtPPA) {
			throw new Exception("Failed to prepare statement for tb_ppa_details: " . $conn->error);
		}

		foreach ($ppa_title as $index => $titleofPPA) {
			$shortDesc = $ppa_desc[$index];
			$totalCost = $tot_cost[$index];
			$fundSource = $fund_source[$index];


			$stmtPPA->bind_param("isssssss", $ppa_contents_ID, $titleofPPA, $shortDesc, $totalCost, $fundSource, $subindicator_id, $year, $campus);

			if (!$stmtPPA->execute()) {
				throw new Exception("Error inserting into tb_ppa_details for entry $index: " . $stmtPPA->error);
			}
		}

		// Check if a record exists in tb_indicator_points  
		$indicator_id = 16; // Assuming you have an indicator ID to check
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

		// Update office submission status
		$updateOffice = "UPDATE tb_saved_indicators ts
							LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
							SET ts.isSubmitted = 1
							WHERE tso.saved_offices = ? AND tso.campus = ?
							AND ts.saved_indicators = '1.4.1 Local Start-Up Assistance'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);

		if (!$stmtUpdateOffice) {
			throw new Exception("Failed to prepare statement for updating office: " . $conn->error);
		}

		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Failed to execute statement for updating office: " . $stmtUpdateOffice->error);
		}

		// Commit transaction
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
			$description = "Submitted data for SDG 1.4.1 - Local Start-Up Assistance for year {$year}";
			
			// Log the activity
			logActivity(
				$user_id,
				$user_name,
				$user_type,
				$campus,
				$office_name,
				'answer_sdg',
				$description,
				'1',
				'1.4.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["success" => true, "message" => "Data successfully saved."]);

	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		// Close prepared statements
		if (isset($stmtQuery))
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