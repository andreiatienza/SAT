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
	$tot_local_food = isset($_POST['total_amount_purchased']) ? intval($_POST['total_amount_purchased']) : 0;
	$local_producers = isset($_POST['number_producers']) ? intval($_POST['number_producers']) : 0;
	 $year = $_POST['year'] ?? "";


	// Calculation logic for total points
	$calculation = $local_producers / 10;
	$totalPoints = ($calculation >= 10) ? 10 : $calculation;

	$office_role = $_SESSION['office_role'];
	
	$sdg_id = 2;

	// File upload handling
	$uploadDir = 'upload/sdg2_upload/'; // Set the relative directory
	$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

	// Start transaction
	$conn->begin_transaction();

	try {
		// Insert into tb_sustainable_food
		$sqlQuery = "INSERT INTO tb_sustainable_food (total_locally_purchase_food, number_local_producers, total_points, created_year, sdg_ID, campus)
                    VALUES (?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iiisis", $tot_local_food, $local_producers, $totalPoints, $year, $sdg_id, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_sustainable_food: " . $stmtQuery->error);
		}

		// Get the sustainable_ID of the last inserted record
		$sustainable_ID = $conn->insert_id;

		// Handle file uploads only if files were uploaded
		if ($uploadedFiles && isset($uploadedFiles['name'][0]) && $uploadedFiles['error'][0] !== UPLOAD_ERR_NO_FILE) {
			// Ensure upload directory exists
			if (!file_exists($absoluteUploadDir)) {
				mkdir($absoluteUploadDir, 0777, true);
			}

			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$baseUniqueFilename = 'tb_sustainable_evidence_' . $sustainable_ID . '_' . $cleanFilename;
					$uniqueFilename = $baseUniqueFilename;
					$counter = 1;

					// Check if file exists and append number if it does
					while (file_exists($absoluteUploadDir . $uniqueFilename)) {
						$fileInfo = pathinfo($baseUniqueFilename);
						$uniqueFilename = $fileInfo['filename'] . '(' . $counter . ').' . $fileInfo['extension'];
						$counter++;
					}

					$relativeFilePath = $uploadDir . $uniqueFilename;
					$absoluteFilePath = $absoluteUploadDir . $uniqueFilename;

					if (move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
						$sqlEvidence = "INSERT INTO tb_sustainable_evidence (sustainable_ID, evidence_file_path, evidence_file_name, created_year, sdg_ID, campus)
                                    VALUES (?, ?, ?, ?, ?, ?)";
						$stmtEvidence = $conn->prepare($sqlEvidence);
						$stmtEvidence->bind_param("isssis", $sustainable_ID, $relativeFilePath, $uniqueFilename, $year, $sdg_id, $campus);

						if (!$stmtEvidence->execute()) {
							throw new Exception("Error inserting into tb_sustainable_evidence: " . $stmtEvidence->error);
						}
					} else {
						throw new Exception("Failed to move uploaded file: " . $filename);
					}
				}
			}
		}

		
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
		} else {
			// No record exists, insert a new one
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			$stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
		}

		if (!$stmtPoints->execute()) {
			throw new Exception("Error updating/inserting points: " . $stmtPoints->error);
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
			LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
			SET ts.isSubmitted = 1
			WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '2.4.4 Sustainable food purchases'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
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
			$description = "Submitted data for SDG 2.4.4 - Sustainable food purchases for year {$year}";
			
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
				'2.4.4',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(['success' => true, 'message' => 'Data submitted successfully']);
	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
	} finally {
		// Close all statements
		if (isset($stmtQuery)) $stmtQuery->close();
		if (isset($stmtEvidence)) $stmtEvidence->close();
		if (isset($stmtCheck)) $stmtCheck->close();
		if (isset($stmtPoints)) $stmtPoints->close();
		if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
		if (isset($conn)) $conn->close();
	}
} else {
	echo json_encode(['success' => false, 'message' => 'POST request method required!']);
}