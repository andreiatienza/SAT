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
	// Assign POST variables
	$total_maternity_paternity_policies = $_POST['total_maternity_paternity_policies'];
	$total_maternity_paternity_ppas = $_POST['total_maternity_paternity_ppas'];

	$ppa_title = $_POST['ppa_title'];
	$ppa_description = $_POST['ppa_description'];
	$total_cost = $_POST['total_cost'];
	$fund_source = $_POST['fund_source'];
	$uploadedFiles = $_FILES['evidence'];
	$year = $_POST['year'] ?? "";

	$sdg_id = 5;	
	$indicator_id = 33;

	$office_role = $_SESSION['office_role'];

	// File upload handling
	$uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
	$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null; // Check if files were uploaded

	$conn->begin_transaction();

	try {
		// Insert into tb_ppa_contents
		$sqlCount = "INSERT INTO tb_maternity_paternity_policies (total_maternity_paternity_policies, total_ppas_implemented, created_year, campus) VALUES (?, ?, ?, ?)";
		$stmtCount = $conn->prepare($sqlCount);

		if ($stmtCount === false) {
			throw new Exception("Prepare failed: " . $conn->error);
		}

		$stmtCount->bind_param("iiss", $total_maternity_paternity_policies, $total_maternity_paternity_ppas, $year, $campus);

		if (!$stmtCount->execute()) {
			throw new Exception("Error inserting into tb_ppa_contents: " . $stmtCount->error);
		}

		$id = $conn->insert_id;

		// Insert into tb_maternity_paternity_ppas
		$sqlProgram = "INSERT INTO tb_maternity_paternity_ppas (tb_policy_id, ppa_title, ppa_description, total_cost, fund_source, created_year, campus) 
						VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtProgram = $conn->prepare($sqlProgram);

		if ($stmtProgram === false) {
			throw new Exception("Prepare failed: " . $conn->error);
		}

		foreach ($ppa_title as $index => $ppaTitle) {
			$ppaDesc = $ppa_description[$index];
			$totalCost = $total_cost[$index];
			$fundSource = $fund_source[$index];

			$stmtProgram->bind_param("issssss", $id, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);

			if (!$stmtProgram->execute()) {
				throw new Exception("Error inserting into tb_maternity_paternity_ppas for entry $index: " . $stmtProgram->error);
			}
		}

		// Handle file uploads if they exist
		if ($uploadedFiles && !empty($uploadedFiles['name'][0])) {
			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$baseUniqueFilename = 'tb_maternity_paternity_evidence_' . $id . '_' . $cleanFilename;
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
						// Insert into tb_maternity_paternity_evidence with admission_stud_ID
						$sqlEvidence = "INSERT INTO tb_maternity_paternity_evidence (tb_policy_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
						$stmtEvidence = $conn->prepare($sqlEvidence);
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
		WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.6.3 Maternity and paternity policies'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}

		$stmtUpdateOffice->close();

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
			$description = "Submitted data for SDG 5.6.3 - Maternity and paternity policies for year {$year}";
			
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
				'5.6.3',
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
		if (isset($stmtCount))
			$stmtCount->close();
		if (isset($stmtProgram))
			$stmtProgram->close();
		if (isset($stmtEvidence))
			$stmtEvidence->close();
		$conn->close();
	}
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}