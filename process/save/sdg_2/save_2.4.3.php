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
    
    $campus = $_SESSION['campus'] ?? null;
	$male_farmers = isset($_POST['male_farmers']) ? intval($_POST['male_farmers']) : 0;
	$female_farmers = isset($_POST['female_farmers']) ? intval($_POST['female_farmers']) : 0;
	$total_ppas = isset($_POST['total_ppas']) ? floatval($_POST['total_ppas']) : 0;	
	$year = $_POST['year'] ?? "";

	$tot_farmer = $male_farmers + $female_farmers;

	$office_role = $_SESSION['office_role'];

	//formula
	$formula = $tot_farmer / 10;

	$totalPoints = min($formula, 5);

	$conn->begin_transaction();

	try {
		// Insert into tb_local_farmers_producers
		$sqlQuery = "INSERT INTO tb_local_farmers_producers (total_farmers, male, female, total_points, created_year, campus)
                    VALUES (?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
        		$stmtQuery->bind_param(
            "iiidss",
            $tot_farmer,
            $male_farmers,
            $female_farmers,
            $totalPoints,
            $year,
            $campus
        );


		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_local_farmers_producers: " . $stmtQuery->error);
		}

		$sdg_id = 2;
		// Check if a record exists in tb_indicator_points
		$indicator_id = 21; // Assuming you have an indicator ID to check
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '2.4.3 Access of local farmers and food producers to University facilities'";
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
			$description = "Submitted data for SDG 2.4.3 - Access of local farmers and food producers to University facilities for year {$year}";
			
			// Log the activity
			logActivity(
				$user_id,
				$user_name,
				$user_type,
				$campus,
				$office_name,
				'answer_sdg',
				$description,
				'2',
				'2.4.3',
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
		if (isset($stmtPoints))
			$stmtPoints->close();
		if (isset($stmtUpdateOffice)) {
			$stmtUpdateOffice->close();
		}
	}
}