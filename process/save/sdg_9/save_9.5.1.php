<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	echo json_encode(['success' => false, 'message' => 'Not authorized']);
	exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	$conn->begin_transaction();
	
	try {
		// Get form data with default values
		$total_ppa = isset($_POST['total_ppas']) ? intval($_POST['total_ppas']) : 0;
		
		$ppa_title = $_POST['ppa_title'] ?? [];
		$ppa_description = $_POST['ppa_description'] ?? [];
		$total_bene = $_POST['beneficiaries'] ?? [];
		$total_cost = $_POST['total_cost'] ?? [];
		$fund_source = $_POST['fund_source'] ?? [];
		$office_role = $_SESSION['office_role'];
		$campus = $_SESSION['campus'];
		// Calculate points (even if no PPAs)
		$points = $total_ppa / 5;
		$total_points = min($points, 25);
		
		$year = $_POST['year'] ?? "";
		$sdg_id = 9;
		$indicator_id = 59;

		// Always insert main community data
		$sqlCount = "INSERT INTO tb_community (total_ppa, total_points, sdg_ID, created_year, campus) 
					 VALUES (?, ?, ?, ?, ?)";
		$stmtCount = $conn->prepare($sqlCount);
		if (!$stmtCount) {
			throw new Exception("Error preparing community statement: " . $conn->error);
		}
		$stmtCount->bind_param("iiiss", $total_ppa, $total_points, $sdg_id, $year, $campus);
		if (!$stmtCount->execute()) {
			throw new Exception("Error inserting community data: " . $stmtCount->error);
		}
		$com_id = $conn->insert_id;

		// Insert PPA details if any exist
		if (!empty($ppa_title)) {
			$sqlPPA = "INSERT INTO tb_community_content 
					  (com_id, title_ppa, short_description, num_bene, total_cost, fund_source, created_year, campus) 
					  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
			$stmtPPA = $conn->prepare($sqlPPA);
			if (!$stmtPPA) {
				throw new Exception("Error preparing PPA statement: " . $conn->error);
			}

			foreach ($ppa_title as $index => $ppaTitle) {
				$ppaDesc = $ppa_description[$index] ?? '';
				$totalCost = $total_cost[$index] ?? '0';
				$beneficiary = $total_bene[$index] ?? '0';
				$fundSource = $fund_source[$index] ?? '';
				
				$stmtPPA->bind_param("ississss", 
					$com_id, 
					$ppaTitle, 
					$ppaDesc, 
					$beneficiary, 
					$totalCost, 
					$fundSource, 
					$year, $campus
				);
				if (!$stmtPPA->execute()) {
					throw new Exception("Error inserting PPA data: " . $stmtPPA->error);
				}
			}
		}

		// Handle file uploads if any exist
		if (isset($_FILES['evidence']) && !empty($_FILES['evidence']['name'][0])) {
			$uploadDir = 'upload/sdg9_upload/';
			$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

			// Create directory if it doesn't exist
			if (!file_exists($absoluteUploadDir)) {
				mkdir($absoluteUploadDir, 0777, true);
			}

			foreach ($_FILES['evidence']['name'] as $key => $filename) {
				if ($_FILES['evidence']['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					$fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
					$baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
					
					// Create unique filename with ID
					$uniqueFilename = "tb_community_evidence_{$com_id}_{$baseFilename}";
					$counter = 1;
					
					// Check if file exists and append counter if needed
					while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
						$uniqueFilename = "tb_community_evidence_{$com_id}_{$baseFilename}_{$counter}";
						$counter++;
					}
					
					// Add extension back to filename
					$finalFilename = $uniqueFilename . '.' . $fileExtension;
					$relativeFilePath = $uploadDir . $finalFilename;
					$absoluteFilePath = $absoluteUploadDir . $finalFilename;

					if (!move_uploaded_file($_FILES['evidence']['tmp_name'][$key], $absoluteFilePath)) {
						throw new Exception("Failed to upload file: $filename");
					}

					$sqlEvidence = "INSERT INTO tb_community_evidence 
								  (com_id, evidence_file_name, evidence_file_path, created_year, campus) 
								  VALUES (?, ?, ?, ?, ?)";
					$stmtEvidence = $conn->prepare($sqlEvidence);
					if (!$stmtEvidence) {
						throw new Exception("Error preparing evidence statement: " . $conn->error);
					}
					$stmtEvidence->bind_param("issss", $com_id, $finalFilename, $relativeFilePath, $year, $campus);
					if (!$stmtEvidence->execute()) {
						throw new Exception("Error inserting evidence data: " . $stmtEvidence->error);
					}
				} else if ($_FILES['evidence']['error'][$key] !== UPLOAD_ERR_NO_FILE) {
					throw new Exception("Error uploading file {$filename}: " . $_FILES['evidence']['error'][$key]);
				}
			}
		}

		// Handle indicator points
		$checkIndicator = "SELECT points FROM tb_indicator_points 
						  WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		if (!$stmtCheck) {
			throw new Exception("Error preparing check statement: " . $conn->error);
		}
		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			$updatePoints = "UPDATE tb_indicator_points 
						   SET points = points + ? 
						   WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			if (!$stmtPoints) {
				throw new Exception("Error preparing update points statement: " . $conn->error);
			}
			$stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
		} else {
			$insertPoints = "INSERT INTO tb_indicator_points 
						   (indicator_id, points, sdg_ID, created_year, campus) 
						   VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			if (!$stmtPoints) {
				throw new Exception("Error preparing insert points statement: " . $conn->error);
			}
			$stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
		}
		
		if (!$stmtPoints->execute()) {
			throw new Exception("Error updating points: " . $stmtPoints->error);
		}

		// Always update saved indicators status
		$updateOffice = "UPDATE tb_saved_indicators ts
						LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
						SET ts.isSubmitted = 1
						WHERE tso.saved_offices = ? AND tso.campus = ?
						AND ts.saved_indicators LIKE '%9.5.1%3 I%s in the community%'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		if (!$stmtUpdateOffice) {
			throw new Exception("Error preparing update office statement: " . $conn->error);
		}
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);
		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}
		
		// Verify the update worked
		if ($stmtUpdateOffice->affected_rows == 0) {
			// Try alternative approach - find the exact string first
			$findQuery = "SELECT ts.saved_indicators 
						 FROM tb_saved_indicators ts
						 LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
						 WHERE tso.saved_offices = ? AND tso.campus = ?
						 AND ts.saved_indicators LIKE '%9.5.1%community%'";
			$findStmt = $conn->prepare($findQuery);
			$findStmt->bind_param("ss", $office_role, $campus);
			$findStmt->execute();
			$findResult = $findStmt->get_result();
			
			if ($row = $findResult->fetch_assoc()) {
				// Update using the exact string found
				$exactString = $row['saved_indicators'];
				$updateExact = "UPDATE tb_saved_indicators ts
							   LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
							   SET ts.isSubmitted = 1
							   WHERE tso.saved_offices = ? AND tso.campus = ?
							   AND ts.saved_indicators = ?";
				$stmtExact = $conn->prepare($updateExact);
				$stmtExact->bind_param("sss", $office_role, $campus, $exactString);
				$stmtExact->execute();
				$stmtExact->close();
			}
			$findStmt->close();
		}

		$conn->commit();

		// Log the activity
		try {
			$user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
			$user_name = $_SESSION['name'] ?? 'Unknown User';
			$user_type = 'Office';
			$office_name = $office_role;
			$desc = "Submitted data for SDG 9.5.1 - 3 I's in the community for year {$year}";
			logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '9', '9.5.1', $conn);
		} catch (Exception $e) {
			error_log('Error logging activity: ' . $e->getMessage());
		}

		echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
		
		// Close statements
		if (isset($stmtCount)) $stmtCount->close();
		if (isset($stmtPPA)) $stmtPPA->close();
		if (isset($stmtEvidence)) $stmtEvidence->close();
		if (isset($stmtCheck)) $stmtCheck->close();
		if (isset($stmtPoints)) $stmtPoints->close();
		if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
		$conn->close();
		
	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
		
		// Close statements in case of error
		if (isset($stmtCount)) $stmtCount->close();
		if (isset($stmtPPA)) $stmtPPA->close();
		if (isset($stmtEvidence)) $stmtEvidence->close();
		if (isset($stmtCheck)) $stmtCheck->close();
		if (isset($stmtPoints)) $stmtPoints->close();
		if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
		$conn->close();
	}
} else {
	echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}