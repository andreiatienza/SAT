<?php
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
	// Retrieve and validate input data
	$total_activities = $_POST['total_activities'] ?? 0;

	$ppa_title = $_POST['ppa_title'] ?? "";
	$ppa_description = $_POST['ppa_description'] ?? "";
	$total_cost = $_POST['total_cost'] ?? "";
	$fund_source = $_POST['fund_source'] ?? "";

	$formula = $total_activities / 2;

	$office_role = $_SESSION['office_role'];

	$condition = ($formula >= 4) ? 4 : $formula;
	$totalPoints = min($condition, 4);
	
	$year = $_POST['year'] ?? "";

	$sdg_id = 5;
	$subindicator_id = '5.7.2';
	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_ppa_contents (total_activities_campus_codi, total_points, sdg_ID, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		if (!$stmtQuery) {
			throw new Exception("Error preparing query for tb_ppa_contents: " . $conn->error);
		}
		$stmtQuery->bind_param("idisss", $total_activities, $totalPoints, $sdg_id, $year, $subindicator_id, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_ppa_contents: " . $stmtQuery->error);
		}

		$ppa_contents_ID = $conn->insert_id;

		$sqlPPA = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, subindicator_no, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtPPA = $conn->prepare($sqlPPA);
		if (!$stmtPPA) {
			throw new Exception("Error preparing query for tb_ppa_details: " . $conn->error);
		}

		foreach ($ppa_title as $index => $ppaTitle) {
			$ppaDesc = $ppa_description[$index];
			$totalCost = $total_cost[$index];
			$fundSource = $fund_source[$index];

			$stmtPPA->bind_param("isssssss", $ppa_contents_ID, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $subindicator_id, $year, $campus);

			if (!$stmtPPA->execute()) {
				throw new Exception("Error inserting into tb_ppa_details for entry $index: " . $stmtPPA->error);
			}
		}

		// Check if a record exists in tb_indicator_points
		$indicator_id = 34; // Assuming you have an indicator ID to check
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.7.2 Committee on Decorum and Investigation CODI'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);
		$stmtUpdateOffice->execute();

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
			$description = "Submitted data for SDG 5.7.2 - Committee on Decorum and Investigation CODI for year {$year}";
			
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
				'5.7.2',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["success" => true, "message" => "Data submitted successfully."]);

	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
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