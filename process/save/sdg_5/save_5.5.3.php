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
    $male_stem = $_POST['male_stem_graduates'];
    $female_stem = $_POST['female_stem_graduates'];
    $male_med = $_POST['male_medicine_graduates'];
    $female_med = $_POST['female_medicine_graduates'];
    $male_arts = $_POST['male_arts_graduates'];
    $female_arts = $_POST['female_arts_graduates'];

	$total_stem_grad = $male_stem + $female_stem;
	$total_med_grad = $male_med + $female_med;
	$total_arts_grad = $male_arts + $female_arts;
	
	$year = $_POST['year'] ?? "";
	
	$sdg_ID = 5;

	$office_role = $_SESSION['office_role'];
	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_grad_subj_area (male_stem, female_stem, total_stem, male_med, female_med, total_med, male_arts, female_arts, total_arts, sdg_ID, created_year, campus) 
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iiiiiiiiiiss", $male_stem, $female_stem, $total_stem_grad, $male_med, $female_med, $total_med_grad, $male_arts, $female_arts, $total_arts_grad, $sdg_ID, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_ppa_contents: " . $stmtQuery->error);
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.5.3 Number of graduates by broad subject areas'";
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
			$description = "Submitted data for SDG 5.5.3 - Number of graduates by broad subject areas for year {$year}";
			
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
				'5.5.3',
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
		$stmtQuery->close();
		if (isset($stmtUpdateOffice)) {
			$stmtUpdateOffice->close();
		}
		$conn->close();
	}
}