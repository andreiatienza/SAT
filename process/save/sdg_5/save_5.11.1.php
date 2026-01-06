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
	$total_ppas_integrated = isset($_POST['total_ppas_integrated']) ? intval($_POST['total_ppas_integrated']) : 0;
	$ppa_title = $_POST['ppa_title'] ?? [];
	$ppa_description = $_POST['ppa_description'] ?? [];
	$male_beneficiary = $_POST['male_beneficiary'] ?? [];
	$female_beneficiary = $_POST['female_beneficiary'] ?? [];
	$total_cost = $_POST['total_cost'] ?? [];
	$fund_source = $_POST['fund_source'] ?? [];
	
	$year = $_POST['year'] ?? "";
	
	$subindicator_id = "5.11.1";
	

	// File upload handling
	$uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
	$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

	$sdg_ID = 5;

	$formula = $total_ppas_integrated / 7;
	$totalPoints = min($formula, 5);

	$office_role = $_SESSION['office_role']; // Uncomment if session-based office role is needed

	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_ppa_contents (total_extension_ppas_gender_perspective, total_points, sdg_ID, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("idisss", $total_ppas_integrated, $totalPoints, $sdg_ID, $year, $subindicator_id, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_ppa_contents: " . $stmtQuery->error);
		}

		$ppa_contents_ID = $conn->insert_id;

		// Insert into tb_ppa_details
		$sqlPPA = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, number_of_beneficiaries_male, number_of_beneficiaries_female, total_cost, fund_source, created_year, subindicator_no, campus) 
				   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtPPA = $conn->prepare($sqlPPA);

		foreach ($ppa_title as $index => $ppaTitle) {
			$ppaDesc = $ppa_description[$index];
			$maleBen = $male_beneficiary[$index];
			$femaleBen = $female_beneficiary[$index];
			$totalCost = $total_cost[$index];
			$fundSource = $fund_source[$index];

			$stmtPPA->bind_param("issiisssss", $ppa_contents_ID, $ppaTitle, $ppaDesc, $maleBen, $femaleBen, $totalCost, $fundSource, $year, $subindicator_id, $campus);

			if (!$stmtPPA->execute()) {
				throw new Exception("Error inserting into tb_ppa_details for entry $index: " . $stmtPPA->error);
			}
		}

		// Handle file uploads if they exist
		if ($uploadedFiles) {
			// Handle file uploads
			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					$fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
					$baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
					
					// Create unique filename with ID
					$uniqueFilename = "tb_ppa_extension_evidence_{$ppa_contents_ID}_{$baseFilename}";
					$counter = 1;
					
					// Check if file exists and append counter if needed
					while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
						$uniqueFilename = "tb_ppa_extension_evidence_{$ppa_contents_ID}_{$baseFilename}_{$counter}";
						$counter++;
					}
					
					// Add extension back to filename
					$finalFilename = $uniqueFilename . '.' . $fileExtension;
					$relativeFilePath = $uploadDir . $finalFilename;
					$absoluteFilePath = $absoluteUploadDir . $finalFilename;

					if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
						throw new Exception("Failed to upload file: $filename");
					}

					$sqlEvidence = "INSERT INTO tb_ppa_extension_evidence (ppa_id, evidence_file_path, evidence_file_name, created_year, campus) VALUES (?, ?, ?, ?, ?)";
					$stmtEvidence = $conn->prepare($sqlEvidence);
					if (!$stmtEvidence) {
						throw new Exception("Failed to prepare evidence statement: " . $conn->error);
					}
					$stmtEvidence->bind_param("issss", $ppa_contents_ID, $relativeFilePath, $finalFilename, $year, $campus);
					if (!$stmtEvidence->execute()) {
						throw new Exception("Error inserting evidence file: " . $stmtEvidence->error);
					}
					$stmtEvidence->close();
				} else {
					throw new Exception("Error uploading file {$filename}: " . $uploadedFiles['error'][$key]);
				}
			}
		}

		$sdg_id = 5;
		// Check if a record exists in tb_indicator_points
		$indicator_id = 38; // Assuming you have an indicator ID to check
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

		$stmtPoints->close();

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
		LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
		SET ts.isSubmitted = 1
		WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.11.1 Extension PPAs integrated with gender perspective'";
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
			$description = "Submitted data for SDG 5.11.1 - Extension PPAs integrated with gender perspective for year {$year}";
			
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
				'5.11.1',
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