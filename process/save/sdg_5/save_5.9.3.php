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

	$total_prod= $_POST['total_gad_iec_produced'];
	$total_cost = $_POST['total_cost'];
	$total_reviewed = $_POST['total_other_iec_reviewed'];
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];

	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_gad_iec_materials (total_materials_prod, total_cost, total_materials_rev, created_year, campus) 
		VALUES (?, ?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("idiss", $total_prod, $total_cost, $total_reviewed, $year, $campus);
		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_gad_iec_materials: " . $stmtQuery->error);
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.9.3 GAD IEC Materials'";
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
			$description = "Submitted data for SDG 5.9.3 - GAD IEC Materials for year {$year}";
			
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
				'5.9.3',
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