<?php
header('Content-Type: application/json');
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
	$tot_collabs = $_POST['total_collaborations'];
	$local_collabs = $_POST['local_collaborations'];
	$national_collabs = $_POST['national_collaborations'];
	$global_collabs = $_POST['global_collaborations'];

	$institution_name = $_POST['institution_name'];
	$collaboration_type = $_POST['collaboration_type'];
	$years_in_collaboration = $_POST['years_in_collaboration'];
	$project_title = $_POST['project_title'];
	$total_cost = $_POST['total_cost'];
	$fund_source = $_POST['fund_source'];
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];

	// Define the weights for each level
	$localWeight = 5;
	$nationalWeight = 6;
	$globalWeight = 7;

	$calculation = $local_collabs * $localWeight + $national_collabs * $nationalWeight + $global_collabs * $globalWeight;
	$totalPoints = ($calculation >= 15) ? 15 : $calculation;

	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_current_collaborations (total_collaborations, total_local, total_national, 
        total_global, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iiiiiss", $tot_collabs, $local_collabs, $national_collabs, $global_collabs, $totalPoints, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_current_collaborations: " . $stmtQuery->error);
		}

		$current_ID = $conn->insert_id;

		// Insert each PPA detail
		$sqlCollab = "INSERT INTO tb_list_collabs_health (current_ID, health_institutions, category, number_years_collab, 
            project_title, total_cost, fund_source, created_year, campus) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtCollab = $conn->prepare($sqlCollab);

		foreach ($institution_name as $index => $instName) {
			$collabType = $collaboration_type[$index];
			$yearCollab = $years_in_collaboration[$index];
			$projectTitle = $project_title[$index];
			$totalCost = $total_cost[$index];
			$fundSource = $fund_source[$index];

			$stmtCollab->bind_param("ississsss", $current_ID, $instName, $collabType, $yearCollab, $projectTitle, $totalCost, $fundSource,  $year, $campus);

			if (!$stmtCollab->execute()) {
				throw new Exception("Error inserting into tb_list_collabs_health for entry $index: " . $stmtCollab->error);
			}
		}

		$sdg_id = 3;
		
		// Check if a record exists in tb_indicator_points
		$indicator_id = 23; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("iiis", $indicator_id, $year, $sdg_id, $campus);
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

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '3.2.1 Current collaborations with health institutions'";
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
			$description = "Submitted data for SDG 3.2.1 - Current collaborations with health institutions for year {$year}";
			
			// Log the activity
			logActivity(
				$user_id,
				$user_name,
				$user_type,
				$campus,
				$office_name,
				'answer_sdg',
				$description,
				'3',
				'3.2.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}

		// Success response
		echo json_encode(["success" => true, "message" => "Data submitted successfully!"]);
	} catch (Exception $e) {
		$conn->rollback();
		// Error response
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		$stmtQuery->close();
		if (isset($stmtCollab)) 
			$stmtCollab->close();
		if (isset($stmtPoints))
			$stmtPoints->close();
		if (isset($stmtUpdateOffice)) 
			$stmtUpdateOffice->close();
		$conn->close();
	}
}