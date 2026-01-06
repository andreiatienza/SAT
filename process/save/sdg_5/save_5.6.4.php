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
	$total_paternity_leave = $_POST['total_paternity_leave'];
	$total_paternity_leave_amount = $_POST['total_paternity_leave_amount'];

	$total_maternity_leave = $_POST['total_maternity_leave'];
	$total_maternity_leave_amount = $_POST['total_maternity_leave_amount'];
	$total_solo_parent_leave = $_POST['total_solo_parent_leave'];
	$total_solo_parent_leave_amount = $_POST['total_solo_parent_leave_amount'];
	$total_vawc_leave = $_POST['total_vawc_leave'];
	$total_vawc_leave_amount = $_POST['total_vawc_leave_amount'];
	$total_special_leave = $_POST['total_special_leave'];
	$total_special_leave_amount = $_POST['total_special_leave_amount'];
	
	$year = $_POST['year'] ?? "";


	$office_role = $_SESSION['office_role'];

	// File upload handling
	$uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
	$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null; // Check if files were uploaded

	$conn->begin_transaction();

	try {
		// Insert parent record
		$sqlCount = "INSERT INTO tb_leave_statistics (total_paternity_leave, total_amount_paternity_leave, total_maternity_leave, 
		total_amount_maternity_leave, total_solo_parent_leave, total_amount_solo_parent_leave, total_ten_day_leave_vawc, 
		total_amount_ten_day_leave_vawc, total_special_leave, total_amount_special_leave, created_year, campus) 
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtCount = $conn->prepare($sqlCount);

		if (!$stmtCount) {
			throw new Exception("Prepare failed: " . $conn->error);
		}

		$stmtCount->bind_param(
			"iiiiiiiiiiss",
			$total_paternity_leave,
			$total_paternity_leave_amount,
			$total_maternity_leave,
			$total_maternity_leave_amount,
			$total_solo_parent_leave,
			$total_solo_parent_leave_amount,
			$total_vawc_leave,
			$total_vawc_leave_amount,
			$total_special_leave,
			$total_special_leave_amount,
			$year,
			$campus
		);
		$stmtCount->execute();

		// Get the newly inserted trans_id
		$id = $conn->insert_id;

		// Handle file uploads if they exist
		if ($uploadedFiles && !empty($uploadedFiles['name'][0])) {
			$sqlEvidence = "INSERT INTO tb_leave_statistics_evidence (leave_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtEvidence = $conn->prepare($sqlEvidence);

			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$baseUniqueFilename = 'tb_leave_statistics_evidence_' . $id . '_' . $cleanFilename;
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
						$stmtEvidence->bind_param("issss", $id, $uniqueFilename, $relativeFilePath, $year, $campus);
						$stmtEvidence->execute();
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
		WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.6.4 Leave privileges of employees'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}

		$stmtUpdateOffice->close();
		// Commit the transaction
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
			$description = "Submitted data for SDG 5.6.4 - Leave privileges of employees for year {$year}";
			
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
				'5.6.4',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		// Single JSON response
		echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
	} finally {
		$stmtCount->close();
		if (isset($stmtEvidence))
			$stmtEvidence->close();
		$conn->close();
	}
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}