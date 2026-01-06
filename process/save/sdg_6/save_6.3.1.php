<?php
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

header('Content-Type: application/json'); // Set the response type to JSON

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	$wastewater_treatment_plant = $_POST['wastewater_treatment_plant'];

	$january_treated_wastewater = (int)$_POST['january_treated_wastewater'];
	$february_treated_wastewater = (int)$_POST['february_treated_wastewater'];
	$march_treated_wastewater = (int)$_POST['march_treated_wastewater'];
	$april_treated_wastewater = (int)$_POST['april_treated_wastewater'];
	$may_treated_wastewater = (int)$_POST['may_treated_wastewater'];
	$june_treated_wastewater = (int)$_POST['june_treated_wastewater'];
	$july_treated_wastewater = (int)$_POST['july_treated_wastewater'];
	$august_treated_wastewater = (int)$_POST['august_treated_wastewater'];
	$september_treated_wastewater = (int)$_POST['september_treated_wastewater'];
	$october_treated_wastewater = (int)$_POST['october_treated_wastewater'];
	$november_treated_wastewater = (int)$_POST['november_treated_wastewater'];
	$december_treated_wastewater = (int)$_POST['december_treated_wastewater'];

	$monthly_avg_treated_wastewater = 
		($january_treated_wastewater + 
		$february_treated_wastewater + 
		$march_treated_wastewater + 
		$april_treated_wastewater + 
		$may_treated_wastewater + 
		$june_treated_wastewater + 
		$july_treated_wastewater + 
		$august_treated_wastewater + 
		$september_treated_wastewater + 
		$october_treated_wastewater + 
		$november_treated_wastewater + 
		$december_treated_wastewater) / 12;

	$year = $_POST['year'] ?? '' ;
	
	$totalPoints = 0;
	$totalPoints = ($wastewater_treatment_plant === 'Yes') ? 5 : 0;

	$office_role = $_SESSION['office_role'];
	$campus = $_SESSION['campus'];

	$conn->begin_transaction();

	try {
		// Insert total low income support and points into tb_ppa_contents
		$sqlQuery = "INSERT INTO tb_wastewater_treatment (wastewater_treatment_plant, monthly_average_treated_wastewater, 
		january_treated_wastewater, february_treated_wastewater, march_treated_wastewater, april_treated_wastewater, may_treated_wastewater, 
		june_treated_wastewater, july_treated_wastewater, august_treated_wastewater, september_treated_wastewater, october_treated_wastewater, 
		november_treated_wastewater, december_treated_wastewater, total_points, created_year, campus)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);

		$stmtQuery->bind_param(
			"sdddddddddddddiss",
			$wastewater_treatment_plant,
			$monthly_avg_treated_wastewater,
			$january_treated_wastewater,
			$february_treated_wastewater,
			$march_treated_wastewater,
			$april_treated_wastewater,
			$may_treated_wastewater,
			$june_treated_wastewater,
			$july_treated_wastewater,
			$august_treated_wastewater,
			$september_treated_wastewater,
			$october_treated_wastewater,
			$november_treated_wastewater,
			$december_treated_wastewater,
			$totalPoints, $year, $campus
		);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_wastewater_treatment: " . $stmtQuery->error);
		}


		$sdg_id = 6;
		// Check if a record exists in tb_indicator_points
		$indicator_id = 41; // Assuming you have an indicator ID to check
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '6.3.1 Wastewater treatment'";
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
        $desc = "Submitted data for SDG 6.3.1 - Wastewater treatment for year {$year}";
        logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '6', '6.3.1', $conn);
    } catch (Exception $e) {
        error_log('Error logging activity: ' . $e->getMessage());
    }
    echo json_encode(["success" => true, "message" => "Data successfully saved."]);
	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		// Close prepared statements
		$stmtQuery->close();
		if (isset($stmtPoints))
			$stmtPoints->close();
		if (isset($stmtUpdateOffice))
			$stmtUpdateOffice->close();
		$conn->close();
	}
}