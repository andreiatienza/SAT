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

	$january_volume = (int)$_POST['january_volume'];
	$february_volume = (int)$_POST['february_volume'];
	$march_volume = (int)$_POST['march_volume'];
	$april_volume = (int)$_POST['april_volume'];
	$may_volume = (int)$_POST['may_volume'];
	$june_volume = (int)$_POST['june_volume'];
	$july_volume = (int)$_POST['july_volume'];
	$august_volume = (int)$_POST['august_volume'];
	$september_volume = (int)$_POST['september_volume'];
	$october_volume = (int)$_POST['october_volume'];
	$november_volume = (int)$_POST['november_volume'];
	$december_volume = (int)$_POST['december_volume'];
	 $year = $_POST['year'] ?? '';

	// Calculate total volume
	$total_volume = $january_volume + $february_volume + $march_volume + $april_volume +
		$may_volume + $june_volume + $july_volume + $august_volume +
		$september_volume + $october_volume + $november_volume + $december_volume;

	// Calculate average volume
	$monthly_average_volume = $total_volume / 12;
	
        	if ($total_volume == 0) {
            $reuse_percentage = 0; // Or handle it in another way
        } else {
            $reuse_percentage = ($monthly_average_volume / $total_volume) * 100;
        }



	$office_role = $_SESSION['office_role'];
	$campus = $_SESSION['campus'];

	$formula = $reuse_percentage / 90;
	$totalPoints = min($formula, 9);

	$conn->begin_transaction();

	$sdg_id = 6;
	try {
		$sqlQuery = "INSERT INTO tb_treated_wastewater (average_treated_wastewater, jan_wastewater, feb_wastewater, mar_wastewater, apr_wastewater, may_wastewater, 
		jun_wastewater, jul_wastewater, aug_wastewater, sep_wastewater, oct_wastewater, nov_wastewater, dec_wastewater, percent_wastewater_reused, total_points, created_year, campus) 
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param(
			"dddddddddddddddss",
			$monthly_average_volume,
			$january_volume,
			$february_volume,
			$march_volume,
			$april_volume,
			$may_volume,
			$june_volume,
			$july_volume,
			$august_volume,
			$september_volume,
			$october_volume,
			$november_volume,
			$december_volume,
			$reuse_percentage,
			$totalPoints,
			$year, $campus
		);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_treated_wastewater: " . $stmtQuery->error);
		}

		$sdg_id = 6;

		// Check if a record exists in tb_indicator_points
		$indicator_id = 42; // Assuming you have an indicator ID to check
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
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year) VALUES (?, ?, ?, ?, ?)";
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '6.4.2 Water reuse measurement'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}

        $conn->commit();
        
        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_type = 'Office';
            $office_name = $office_role;
            $desc = "Submitted data for SDG 6.4.2 - Water reuse measurement for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '6', '6.4.2', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(["success" => true, "message" => "Data successfully saved."]);

	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		$stmtQuery->close();
		if (isset($stmtPoints))
			$stmtPoints->close();
		if (isset($stmtUpdateOffice)) 
			$stmtUpdateOffice->close();
		$conn->close();
	}
}