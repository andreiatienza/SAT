<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

session_start();
header('Content-Type: application/json');
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

// Check if the office role is set
if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

header('Content-Type: application/json');

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	// Check if the connection is valid
	if (!$conn) {
		echo json_encode(["success" => false, "message" => "Database connection failed."]);
		exit();
	}

	try {
		// Validate required fields
		if (!isset($_POST['year']) || empty($_POST['year'])) {
			throw new Exception("Year is required");
		}

		// Assign POST variables with default values
		$total_learning_access_policies = isset($_POST['total_learning_access_policies']) ? (int)$_POST['total_learning_access_policies'] : 0;
		$total_ppas = isset($_POST['total_ppas']) ? (int)$_POST['total_ppas'] : 0;
		$year = $_POST['year'] ?? "";

		$ppa_title = isset($_POST['ppa_title']) ? $_POST['ppa_title'] : [];
		$ppa_description = isset($_POST['ppa_description']) ? $_POST['ppa_description'] : [];
		$total_cost = isset($_POST['total_cost']) ? $_POST['total_cost'] : [];
		$fund_source = isset($_POST['fund_source']) ? $_POST['fund_source'] : [];

		$sdg_id = 4;
		$indicator_id = 26;
		$subindicator = '4.3.5';
		$office_role = $_SESSION['office_role'];
		$campus = $_SESSION['campus'];

		// File upload handling
		$uploadDir = 'upload/sdg4_upload/';
		$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
		
		// Ensure upload directory exists
		if (!file_exists($absoluteUploadDir)) {
			mkdir($absoluteUploadDir, 0777, true);
		}
		
		$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

		// Calculate policy points and total points
		$policyPoints = ($total_learning_access_policies >= 1) ? 1 : 0;
		$ppaPoints = max(0, $total_ppas / 2);
		$totalPoints = min($policyPoints + $ppaPoints, 5);

		// Start transaction
		$conn->begin_transaction();

		// Insert into tb_ppa_contents
		$sqlCount = "INSERT INTO tb_ppa_contents (total_number_policy, total_ppas_accordance_policy, total_points, subindicator_no, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtCount = $conn->prepare($sqlCount);
		if (!$stmtCount) {
			throw new Exception("Error preparing SQL for tb_ppa_contents: " . $conn->error);
		}
		$stmtCount->bind_param("iidsiss", $total_learning_access_policies, $total_ppas, $totalPoints, $subindicator, $sdg_id, $year, $campus);
		if (!$stmtCount->execute()) {
			throw new Exception("Error executing SQL for tb_ppa_contents: " . $stmtCount->error);
		}

		$ppa_contents_ID = $conn->insert_id;

		// Insert into tb_ppa_details only if PPA data exists
		if (!empty($ppa_title)) {
			$sqlProgram = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, subindicator_no, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
			$stmtProgram = $conn->prepare($sqlProgram);
			if (!$stmtProgram) {
				throw new Exception("Error preparing SQL for tb_ppa_details: " . $conn->error);
			}

			foreach ($ppa_title as $index => $admitProgram) {
				// Ensure all variables are set
				$description = $ppa_description[$index] ?? '';
				$cost = $total_cost[$index] ?? '';
				$source = $fund_source[$index] ?? '';

				$stmtProgram->bind_param("isssssss",
					$ppa_contents_ID,
					$admitProgram,
					$description,
					$cost,
					$source,
					$subindicator,
					$year,
					$campus
				);
				
				if (!$stmtProgram->execute()) {
					throw new Exception("Error executing SQL for tb_ppa_details: " . $stmtProgram->error);
				}
			}
		}

		// Handle file uploads
		if ($uploadedFiles && isset($uploadedFiles['name'][0]) && $uploadedFiles['error'][0] !== UPLOAD_ERR_NO_FILE) {
			foreach ($uploadedFiles['name'] as $key => $filename) {
				if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$baseUniqueFilename = 'tb_lifelong_access_policy_evidence_' . $ppa_contents_ID . '_' . $cleanFilename;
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

					if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
						throw new Exception("Failed to move uploaded file: " . $filename);
					}

					$sqlEvidence = "INSERT INTO tb_lifelong_access_policy_evidence (evidence_file_path, evidence_file_name, ppa_contents_ID, sdg_ID, indicator_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
					$stmtEvidence = $conn->prepare($sqlEvidence);
					if (!$stmtEvidence) {
						throw new Exception("Error preparing SQL for evidence: " . $conn->error);
					}
					$stmtEvidence->bind_param("ssiiiss", $relativeFilePath, $uniqueFilename, $ppa_contents_ID, $sdg_id, $indicator_id, $year, $campus);
					if (!$stmtEvidence->execute()) {
						throw new Exception("Error executing SQL for evidence: " . $stmtEvidence->error);
					}
				}
			}
		}

		// Update or insert indicator points
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		if (!$stmtCheck) {
			throw new Exception("Error preparing SQL for checking indicator: " . $conn->error);
		}
		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			$stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
		} else {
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
			WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '4.3.5 Lifelong learning access policy'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		if (!$stmtUpdateOffice) {
			throw new Exception("Error preparing SQL for updating office: " . $conn->error);
		}
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);
		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error executing SQL for updating office: " . $stmtUpdateOffice->error);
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
			$description = "Submitted data for SDG 4.3.5 - Lifelong learning access policy for year {$year}";
			
			// Log the activity
			logActivity(
				$user_id,
				$user_name,
				$user_type,
				$campus,
				$office_name,
				'answer_sdg',
				$description,
				'4',
				'4.3.5',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["success" => true, "message" => "Data submitted successfully."]);

	} catch (Exception $e) {
		// Rollback transaction in case of an error
		if (isset($conn)) {
			$conn->rollback();
		}
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		// Close statements and connection
		if (isset($stmtCount)) $stmtCount->close();
		if (isset($stmtProgram)) $stmtProgram->close();
		if (isset($stmtCheck)) $stmtCheck->close();
		if (isset($stmtPoints)) $stmtPoints->close();
		if (isset($stmtEvidence)) $stmtEvidence->close();
		if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
		if (isset($conn)) $conn->close();
	}
} else {
	echo json_encode(['success' => false, 'message' => 'POST request method required!']);
}