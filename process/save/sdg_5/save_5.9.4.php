<?php
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}


header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
	$total_printed_books = isset($_POST['total_printed_books']) ? intval($_POST['total_printed_books']) : 0;
	$total_e_sources_books = isset($_POST['total_e_sources_books']) ? intval($_POST['total_e_sources_books']) : 0;
	$total_amount_utilized = $_POST['total_amount_utilized'];
	$gad_fund_utilization = $_POST['gad_fund_utilization'];
	
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];

	// File upload handling
	$uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
	$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

	$formula = ($total_printed_books + $total_e_sources_books) / 5;
	$totalPoints = min($formula, 2);

	$conn->begin_transaction();

	try {
		$sqlCount = "INSERT INTO tb_libray_resources (total_purchase_gad_printed_books, total_purchase_gad_resources, total_amount, percent_gad_related_library, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtCount = $conn->prepare($sqlCount);
		if (!$stmtCount) {
			throw new Exception("Prepare failed: " . $conn->error);
		}
		$stmtCount->bind_param("iiiddss", $total_printed_books, $total_e_sources_books, $total_amount_utilized, $gad_fund_utilization, $totalPoints, $year, $campus);
		$stmtCount->execute();
		$ppa_contents_ID = $conn->insert_id;

		// Handle file uploads if they exist
		if ($uploadedFiles && !empty($uploadedFiles['name'][0])) {
			$sqlEvidence = "INSERT INTO tb_libray_resources_evidence (library_id, evidence_file_path, evidence_file_name, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtEvidence = $conn->prepare($sqlEvidence);
			if (!$stmtEvidence) {
				throw new Exception("Prepare failed: " . $conn->error);
			}

			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$baseUniqueFilename = 'tb_libray_resources_evidence_' . $ppa_contents_ID . '_' . $cleanFilename;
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
						$stmtEvidence->bind_param("issss", $ppa_contents_ID, $relativeFilePath, $uniqueFilename, $year, $campus);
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

		$sdg_id = 5;
		// Check if a record exists in tb_indicator_points
		$indicator_id = 36; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		if (!$stmtCheck) {
			throw new Exception("Prepare failed: " . $conn->error);
		}
		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			// Record exists, update the points
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			if (!$stmtPoints) {
				throw new Exception("Prepare failed: " . $conn->error);
			}
			$stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
			}
		} else {
			// No record exists, insert a new one
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			if (!$stmtPoints) {
				throw new Exception("Prepare failed: " . $conn->error);
			}
			$stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
			}
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
		LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
		SET ts.isSubmitted = 1
		WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.9.4 Library Resources'";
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
			$description = "Submitted data for SDG 5.9.4 - Library Resources for year {$year}";
			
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
				'5.9.4',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
	} finally {
		if (isset($stmtCount)) $stmtCount->close();
		if (isset($stmtEvidence)) $stmtEvidence->close();
		if (isset($stmtPoints)) $stmtPoints->close();
		if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
		if (isset($stmtCheck)) $stmtCheck->close();
		$conn->close();
	}
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}