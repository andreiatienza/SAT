<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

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
	// Collect form data with type casting
	$total_campus_gaa = isset($_POST['total_campus_gaa']) ? (float)$_POST['total_campus_gaa'] : 0; // Cast to float
	$total_gad_fund = isset($_POST['total_gad_fund']) ? (float)$_POST['total_gad_fund'] : 0; // Cast to float
	$percentage_gad_fund = isset($_POST['percentage_gad_fund']) ? (float)$_POST['percentage_gad_fund'] : 0; // Cast to float
	$year = $_POST['year'] ?? "";

	$five_percent_total_gaa = $total_campus_gaa * 0.05;

	$office_role = $_SESSION['office_role'];
	$sdg_ID = 5;

	// File upload handling
	$uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
	$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null; // Check if files were uploaded

	$conn->begin_transaction();

	try {
		// Insert into tb_gad_plan table
		$sqlCount = "INSERT INTO tb_gad_plan (total_gaa, percent_gaa, total_gad, percent_gad, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtCount = $conn->prepare($sqlCount);
		if (!$stmtCount) {
			throw new Exception("Prepare failed: " . $conn->error);
		}
		$stmtCount->bind_param("iiidiss", $total_campus_gaa, $five_percent_total_gaa, $total_gad_fund, $percentage_gad_fund, $sdg_ID, $year, $campus);
		$stmtCount->execute();
		$gad_id = $conn->insert_id;

		// Handle file uploads if they exist
		if ($uploadedFiles && !empty($uploadedFiles['name'][0])) {
			$sqlEvidence = "INSERT INTO tb_gad_plan_evidence (gad_id, evidence_file_path, evidence_file_name, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
			$stmtEvidence = $conn->prepare($sqlEvidence);
			if (!$stmtEvidence) {
				throw new Exception("Prepare failed: " . $conn->error);
			}

			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$baseUniqueFilename = 'tb_gad_plan_evidence_' . $gad_id . '_' . $cleanFilename;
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

					// Move the uploaded file to the target location
					if (move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
						$stmtEvidence->bind_param("ississ", $gad_id, $relativeFilePath, $uniqueFilename, $sdg_ID, $year, $campus);
						if (!$stmtEvidence->execute()) {
							throw new Exception("Error inserting evidence data: " . $stmtEvidence->error);
						}
					} else {
						throw new Exception("Failed to move uploaded file: " . $filename);
					}
				} else {
					throw new Exception("File upload error for file: " . $filename . " Error code: " . $uploadedFiles['error'][$key]);
				}
			}
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
		LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
		SET ts.isSubmitted = 1
		WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.8.1 GAD Plan and Budget'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		if (!$stmtUpdateOffice) {
			throw new Exception("Prepare failed: " . $conn->error);
		}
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
			$description = "Submitted data for SDG 5.8.1 - GAD Plan and Budget for year {$year}";
			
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
				'5.8.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
	} catch (Exception $e) {
		$conn->rollback();
		error_log($e->getMessage()); // Log the error to the server log
		echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
	} finally {
		if (isset($stmtCount)) $stmtCount->close();
		if (isset($stmtEvidence)) $stmtEvidence->close();
		if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
		$conn->close();
	}
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}