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

	$total_courses_integrated = $_POST['total_courses_integrated'] ?? 0;
	
	$year = $_POST['year'] ?? "";

	// File upload handling
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null; // Correct variable

	$office_role = $_SESSION['office_role'];

	$totalPoints = ($total_courses_integrated >= 5) ? 5 : $total_courses_integrated;

	$conn->begin_transaction();

	try {
		$sqlCount = "INSERT INTO tb_courses_gender_perspective (total_courses, total_points, created_year, campus) VALUES (?, ?, ?, ?)";
		$stmtCount = $conn->prepare($sqlCount);
		$stmtCount->bind_param("idss", $total_courses_integrated, $totalPoints, $year, $campus);
		$stmtCount->execute();
		$ppa_contents_ID = $conn->insert_id;

		// Handle file uploads if they exist
		if ($uploadedFiles) {
			$uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
			$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations

			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					$fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
					$baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
					
					// Create unique filename with ID
					$uniqueFilename = "tb_courses_gender_perspective_{$ppa_contents_ID}_{$baseFilename}";
					$counter = 1;
					
					// Check if file exists and append counter if needed
					while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
						$uniqueFilename = "tb_courses_gender_perspective_{$ppa_contents_ID}_{$baseFilename}_{$counter}";
						$counter++;
					}
					
					// Add extension back to filename
					$finalFilename = $uniqueFilename . '.' . $fileExtension;
					$relativeFilePath = $uploadDir . $finalFilename;
					$absoluteFilePath = $absoluteUploadDir . $finalFilename;
					
					if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
						throw new Exception("Failed to move uploaded file {$cleanFilename}");
					}
					
					$sqlEvidence = "INSERT INTO tb_evidence_courses_gender_perspective (courses_id, evidence_file_path, evidence_file_name, created_year, campus) VALUES (?, ?, ?, ?, ?)";
					$stmtEvidence = $conn->prepare($sqlEvidence);
					if (!$stmtEvidence) {
						throw new Exception("Failed to prepare evidence statement: " . $conn->error);
					}
					$stmtEvidence->bind_param("issss", $ppa_contents_ID, $relativeFilePath, $finalFilename, $year, $campus);
					if (!$stmtEvidence->execute()) {
						throw new Exception("Failed to insert evidence record: " . $stmtEvidence->error);
					}
					$stmtEvidence->close();
				} else {
					throw new Exception("Error uploading file {$filename}: " . $uploadedFiles['error'][$key]);
				}
			}
		}

		$sdg_id = 5;
		// Check if a record exists in tb_indicator_points
		$indicator_id = 37; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();
		if ($stmtCheck->num_rows > 0) {
			// Record exists, update the points
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? ANd campus = ? ";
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
		$stmtPoints->close();
		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.10.1 Courses integrated with gender perspective'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);
		$stmtUpdateOffice->execute();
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
			$description = "Submitted data for SDG 5.10.1 - Courses integrated with gender perspective for year {$year}";
			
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
				'5.10.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
	}
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}