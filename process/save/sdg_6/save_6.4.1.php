<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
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
	$total_water_reuse_policies = (int) $_POST['total_water_reuse_policies'];
	 $year = $_POST['year'] ?? '';

	$office_role = $_SESSION['office_role'];
	$campus = $_SESSION['campus'];
	$formula = $total_water_reuse_policies / 1;
	$totalPoints = min($formula, 1);

	$conn->begin_transaction();

	try {
		// Insert total low income support and points into tb_ppa_contents
		$sqlQuery = "INSERT INTO tb_water_reuse_policy (total_water_reuse_policies, total_points, created_year, campus) VALUES (?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);

		$stmtQuery->bind_param(
			"iiss",
			$total_water_reuse_policies,
			$totalPoints,
			$year, $campus
		);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_water_reuse_policy: " . $stmtQuery->error);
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '6.4.1 Water reuse policy'";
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
            $desc = "Submitted data for SDG 6.4.1 - Water reuse policy for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '6', '6.4.1', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(["status" => "success", "message" => "Data submitted successfully."]);
	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode(["status" => "error", "message" => "Transaction failed: " . $e->getMessage()]);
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