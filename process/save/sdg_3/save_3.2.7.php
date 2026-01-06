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
	$total_number_of_policies = $_POST['total_number_of_policies'] ?? 0;
	$total_ppas_implemented = $_POST['total_count'] ?? 0;
	$year = $_POST['year'] ?? "";

	$ppa_title = $_POST['ppa_title'] ?? [];
	$ppa_description = $_POST['ppa_description'] ?? [];
	$total_cost = $_POST['total_cost'] ?? [];
	$fund_source = $_POST['fund_source'] ?? [];

	// File upload handling
	$uploadDir = 'upload/sdg3_upload/'; // Set the relative directory
	$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null; // Check if files are uploaded

	$sdg_id = 3;
	$subindicator = '3.2.7';
	
	$office_role = $_SESSION['office_role'];

	$policy_points = ($total_number_of_policies >= 1 ? 1 : 0); // 1 point for at least 1 policy
	$ppa_points = $total_ppas_implemented / 2;
	$totalPoints = min($policy_points + $ppa_points, 10);

	$conn->begin_transaction();

	try {
		// Prepare the first SQL statement
		$sqlCount = "INSERT INTO tb_ppa_contents (total_number_policy, total_ppas_accordance_policy, total_points, sdg_ID, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtCount = $conn->prepare($sqlCount);
		if (!$stmtCount) {
			throw new Exception("Prepare failed: " . $conn->error);
		}
		$stmtCount->bind_param("iidisss", $total_number_of_policies, $total_ppas_implemented, $totalPoints, $sdg_id, $year, $subindicator, $campus);
		$stmtCount->execute();
		$ppa_contents_ID = $conn->insert_id;

		// Prepare the second SQL statement
		$sqlPPA = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, subindicator_no, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtPPA = $conn->prepare($sqlPPA);
		if (!$stmtPPA) {
			throw new Exception("Prepare failed: " . $conn->error);
		}

		foreach ($ppa_title as $index => $ppaTitle) {
			$ppaDesc = $ppa_description[$index];
			$totalCost = $total_cost[$index];
			$fundSource = $fund_source[$index];
			$subIndicator = $subindicator;
			
			$stmtPPA->bind_param("isssssss", $ppa_contents_ID, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $subIndicator, $year, $campus);
			$stmtPPA->execute();
		}

		// Handle file uploads only if files are present
		if ($uploadedFiles && $uploadedFiles['error'][0] === UPLOAD_ERR_OK) {
			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$baseUniqueFilename = 'tb_smoke_vape_evidence_' . $ppa_contents_ID . '_' . $cleanFilename;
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

					move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath);

					$sqlEvidence = "INSERT INTO tb_smoke_vape_evidence (ppa_contents_ID, evidence_file_path, evidence_file_name, created_year, campus) VALUES (?, ?, ?, ?, ?)";
					$stmtEvidence = $conn->prepare($sqlEvidence);
					if (!$stmtEvidence) {
						throw new Exception("Prepare failed: " . $conn->error);
					}
					$stmtEvidence->bind_param("issss", $ppa_contents_ID, $relativeFilePath, $uniqueFilename, $year, $campus);
					$stmtEvidence->execute();
				}
			}
		}

		// Check if a record exists in tb_indicator_points
		$indicator_id = 23; // Assuming you have an indicator ID to check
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
		$updateOffice =
			"UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '3.2.7 Smoke/vape-free policy'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		if (!$stmtUpdateOffice) {
			throw new Exception("Prepare failed: " . $conn->error);
		}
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
			$description = "Submitted data for SDG 3.2.7 - Smoke/vape-free policy for year {$year}";
			
			// Log the activity
			logActivity(
				$user_id,
				$user_name,
				$user_type,
				$campus,
				$office_name,
				'answer_sdg',
				$description,
				'3',
				'3.2.7',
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