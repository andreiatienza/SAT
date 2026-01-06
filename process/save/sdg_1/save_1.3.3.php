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
    $total_ppa = $_POST['total_ppas_supporting_low_income_students'] ?? 0;
    
	$ppa_title = $_POST['ppa_title'] ?? [];
	$ppa_desc = $_POST['ppa_description'] ?? [];
	$tot_cost = $_POST['total_cost'] ?? [];
	$fund_source = $_POST['fund_source'] ?? [];
	
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];
	
	// Calculate points based on the number of PPAs
	$num_PPAs = count($ppa_title);

	$calculation = $num_PPAs / 4;
	$totalPoints = min($calculation, 5); // Maximum of 5 totalPoints
	

	// Start transaction
	$conn->begin_transaction();

	try {
		// Insert total low income support and totalPoints into tb_ppa_contents
		$sqlQuery = "INSERT INTO tb_low_income_student_support_pts (total_ppa, total_points, created_year, campus) 
		VALUES (?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);

		$stmtQuery->bind_param("idss", $total_ppa, $totalPoints, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_low_income_student_support: " . $stmtQuery->error);
		}

		$id = $conn->insert_id;

		// Insert each PPA detail
		$sqlPPA = "INSERT INTO tb_ppa_details_stud_support (points_id, ppa_title, ppa_desc, total_cost, fund_source, created_year, campus) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtPPA = $conn->prepare($sqlPPA);

		foreach ($ppa_title as $index => $titleofPPA) {
			$shortDesc = $ppa_desc[$index];
			$totalCost = $tot_cost[$index];
			$fundSource = $fund_source[$index];

			$stmtPPA->bind_param("issssss", $id, $titleofPPA, $shortDesc, $totalCost, $fundSource, $year, $campus);

			if (!$stmtPPA->execute()) {
				throw new Exception("Error inserting into tb_ppa_details for entry $index: " . $stmtPPA->error);
			}
		}

		$sdg_id = 1;
		$indicator_id = 15; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND campus = ? AND created_year = ? AND sdg_ID = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("isii", $indicator_id, $campus, $year, $sdg_id);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			// Record exists, update the points
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			$stmtPoints->bind_param("diiis", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
			}
		} else {
			// No record exists, insert a new one
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			$stmtPoints->bind_param("idiis", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
			}
		}

		$updateOffice = "UPDATE tb_saved_indicators ts
                LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                SET ts.isSubmitted = 1
                WHERE tso.saved_offices = ? AND tso.campus = ?
                AND ts.saved_indicators = '1.3.3 Low-income student support'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);
		$stmtUpdateOffice->execute();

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
			$description = "Submitted data for SDG 1.3.3 - Low-income student support for year {$year}";
			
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
				'1.3.3',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		// Close prepared statements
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