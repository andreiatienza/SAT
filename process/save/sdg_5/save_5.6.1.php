<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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
	// Assign POST variables with checks
	$total_policies = isset($_POST['total_policies']) ? floatval($_POST['total_policies']) : 0;
	$total_ppas = isset($_POST['total_ppas']) ? floatval($_POST['total_ppas']) : 0;

	$ppa_title = $_POST['ppa_title'] ?? [];
	$ppa_description = $_POST['ppa_description'] ?? [];
	$total_cost = $_POST['total_cost'] ?? [];
	$fund_source = $_POST['fund_source'] ?? [];
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];

	// File upload handling
	$uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
	$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null; // Check if files were uploaded

	$policyPoints = $total_policies / 4;
	$policyPPAPoints = $total_ppas / 6;

	$totalPoints = min($policyPoints + $policyPPAPoints, 10);

	// Check if files were uploaded and there's no error
	if ($uploadedFiles) {
		$conn->begin_transaction();

		try {
			// Insert into tb_ppa_contents
			$sqlCount = "INSERT INTO tb_policy_non_dis_women (total_non_discrimination_women, total_ppas, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtCount = $conn->prepare($sqlCount);

			if ($stmtCount === false) {
				throw new Exception("Prepare failed: " . $conn->error);
			}

			$stmtCount->bind_param("iidss", $total_policies, $total_ppas, $totalPoints, $year, $campus);

			if (!$stmtCount->execute()) {
				throw new Exception("Error inserting into tb_ppa_contents: " . $stmtCount->error);
			}

			$id = $conn->insert_id;

			// Insert into tb_ppa_details
			$sqlPPA = "INSERT INTO tb_policy_non_dis_women_ppa (policy_id, title, short_description, total_cost, fund_source, created_year, campus) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)";
			$stmtPPA = $conn->prepare($sqlPPA);

			if ($stmtPPA === false) {
				throw new Exception("Prepare failed: " . $conn->error);
			}

			foreach ($ppa_title as $index => $ppaTitle) {
				$ppaDesc = $ppa_description[$index];
				$totalCost = $total_cost[$index];
				$fundSource = $fund_source[$index];

				$stmtPPA->bind_param("issssss", $id, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);

				if (!$stmtPPA->execute()) {
					throw new Exception("Error inserting into tb_ppa_details for entry $index: " . $stmtPPA->error);
				}
			}
			
			// Handle file uploads
			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$baseUniqueFilename = 'tb_policy_non_dis_women_evidence_' . $id . '_' . $cleanFilename;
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
						// Insert into tb_non_discrimation_trans_evidence with admission_stud_ID
						$sqlEvidence = "INSERT INTO tb_policy_non_dis_women_evidence (policy_id, evidence_file_path, evidence_file_name, created_year, campus) VALUES (?, ?, ?, ?, ?)";
						$stmtEvidence = $conn->prepare($sqlEvidence);
						$stmtEvidence->bind_param("issss", $id, $relativeFilePath, $uniqueFilename, $year, $campus);
						$stmtEvidence->execute();
					} else {
						throw new Exception("Failed to move uploaded file: " . $filename);
					}
				} else {
					throw new Exception("File upload error for file: " . $filename . " Error code: " . $uploadedFiles['error'][$key]);
				}
			}

			$sdg_id = 5;
			// Check if a record exists in tb_indicator_points
			$indicator_id = 33; // Assuming you have an indicator ID to check
			$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
			$stmtCheck = $conn->prepare($checkIndicator);
			$stmtCheck->bind_param("iiis", $indicator_id, $year, $sdg_id, $campus);
			$stmtCheck->execute();
			$stmtCheck->store_result();

			if ($stmtCheck->num_rows > 0) {
				// Record exists, update the points
				$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
				$stmtPoints = $conn->prepare($updatePoints);
				$stmtPoints->bind_param("diiis", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

				if (!$stmtPoints->execute()) {
					throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
				}
			} else {
				// No record exists, insert a new one
				$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
				$stmtPoints = $conn->prepare($insertPoints);
				$stmtPoints->bind_param("idiis", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

				if (!$stmtPoints->execute()) {
					throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
				}
			}

			// Update tb_saved_indicators
			$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.6.1 Policy of non-discrimination against women'";
			$stmtUpdateOffice = $conn->prepare($updateOffice);
			$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

			if (!$stmtUpdateOffice->execute()) {
				throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
			}

			// Check if any rows were affected
			if ($stmtUpdateOffice->affected_rows === 0) {
				echo json_encode(["success" => true, "message" => "No records updated, but submission was successful."]);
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
				$description = "Submitted data for SDG 5.6.1 - Policy of non-discrimination against women for year {$year}";
				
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
					'5.6.1',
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
			if (isset($stmtPPA))
				$stmtPPA->close();
			if (isset($stmtPoints))
				$stmtPoints->close();
			if (isset($stmtEvidence))
				$stmtEvidence->close();
			$conn->close();
		}
	} else {
        echo json_encode(['success' => false, 'message' => 'No files uploaded or file upload error.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}