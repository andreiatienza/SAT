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

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $year = $_POST['year'] ?? "";
	$total_trees = $_POST['total_trees'];
	$total_native_trees = $_POST['total_native_trees'];
	$proportion_native_trees = $_POST['proportion_native_trees'];
	$evidenceTrees = isset($_FILES['evidence1']) ? $_FILES['evidence1'] : null;

	$total_plants = $_POST['total_plants'];
	$total_native_plants = $_POST['total_native_plants'];
	$proportion_native_plants = $_POST['proportion_native_plants'];
	$evidencePlants = isset($_FILES['evidence2']) ? $_FILES['evidence2'] : null;

	$total_irrigation = $_POST['total_irrigation'];
	$evidenceIrrigation = isset($_FILES['evidence3']) ? $_FILES['evidence3'] : null;

	// Validate the input data
	$total_soil_conservation = $_POST['total_soil_conservation'];
	$ppa_title = isset($_POST['ppa_title']) ? $_POST['ppa_title'] : [];
	$short_description = isset($_POST['short_description']) ? $_POST['short_description'] : [];
	$total_cost = isset($_POST['total_cost']) ? $_POST['total_cost'] : [];
	$fund_source = isset($_POST['fund_source']) ? $_POST['fund_source'] : [];

	$office_role = $_SESSION['office_role'];
	$campus = $_SESSION['campus'];

	$formula = $total_soil_conservation / 5;
	$totalPoints = 0;
	$totalPoints = min($total_soil_conservation, 5);

	if ($evidenceTrees || $evidencePlants || $evidenceIrrigation) {
		$uploadDir = 'upload/sdg6_upload/';
		$absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
		$conn->begin_transaction();

		try {
			// Insert parent record for trees
			$sqlTree = "INSERT INTO tb_water_conscious_planting (total_trees_campus, total_native_trees_campus, proportion_native_trees_campus, created_year, campus) 
			VALUES (?, ?, ?, ?, ?)";
			$stmtTree = $conn->prepare($sqlTree);
			if (!$stmtTree) {
				throw new Exception("Failed to prepare tree statement: " . $conn->error);
			}
			$stmtTree->bind_param("iidss", $total_trees, $total_native_trees, $proportion_native_trees, $year, $campus);
			$stmtTree->execute();
			$tree_id = $conn->insert_id;

			// Handle uploaded files for trees
			$treeEvidence = "INSERT INTO tb_water_conscious_planting_evidence (tree_id, evidence_file_path, evidence_file_name, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtTreeEvidence = $conn->prepare($treeEvidence);
			if (!$stmtTreeEvidence) {
				throw new Exception("Failed to prepare tree evidence statement: " . $conn->error);
			}

			foreach ($evidenceTrees['name'] as $key => $filename) {
				if ($evidenceTrees['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$uniqueFilename = 'tb_water_conscious_planting_evidence_' . $tree_id . '_' . $cleanFilename;
					$relativeFilePath = $uploadDir . $uniqueFilename;
					$absoluteFilePath = $absoluteUploadDir . $uniqueFilename;

					if (move_uploaded_file($evidenceTrees['tmp_name'][$key], $absoluteFilePath)) {
						$stmtTreeEvidence->bind_param("issss", $tree_id, $relativeFilePath, $uniqueFilename, $year, $campus);
						$stmtTreeEvidence->execute();
					}
				}
			}

			// Insert parent record for plants
			$sqlPlant = "INSERT INTO tb_plants_campus (total_plants_campus, total_native_plants_campus, proportion_native_plants_campus, created_year, campus) 
			VALUES (?, ?, ?, ?, ?)";
			$stmtPlant = $conn->prepare($sqlPlant);
			if (!$stmtPlant) {
				throw new Exception("Failed to prepare plant statement: " . $conn->error);
			}
			$stmtPlant->bind_param("iidss", $total_plants, $total_native_plants, $proportion_native_plants, $year, $campus);
			$stmtPlant->execute();
			$plant_id = $conn->insert_id;

			// Handle uploaded files for plants
			$plantEvidence = "INSERT INTO tb_plants_campus_evidence (plant_id, evidence_file_path, evidence_file_name, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPlantEvidence = $conn->prepare($plantEvidence);
			if (!$stmtPlantEvidence) {
				throw new Exception("Failed to prepare plant evidence statement: " . $conn->error);
			}

			foreach ($evidencePlants['name'] as $key => $filename) {
				if ($evidencePlants['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$uniqueFilename = 'tb_plants_campus_evidence_' . $plant_id . '_' . $cleanFilename;
					$relativeFilePath = $uploadDir . $uniqueFilename;
					$absoluteFilePath = $absoluteUploadDir . $uniqueFilename;

					if (move_uploaded_file($evidencePlants['tmp_name'][$key], $absoluteFilePath)) {
						$stmtPlantEvidence->bind_param("issss", $plant_id, $relativeFilePath, $uniqueFilename, $year, $campus);
						$stmtPlantEvidence->execute();
					}
				}
			}

			$sqlIrrigation = "INSERT INTO tb_irrigation_campus (total_irrigation_smart_campus, created_year, campus) VALUES (?, ?, ?)";
			$stmtIrrigation = $conn->prepare($sqlIrrigation);
			if (!$stmtIrrigation) {
				throw new Exception("Failed to prepare irrigation statement: " . $conn->error);
			}
			$stmtIrrigation->bind_param("iss", $total_irrigation, $year, $campus);
			$stmtIrrigation->execute();
			$irrigation_id = $conn->insert_id;

			$irrigationEvidence = "INSERT INTO tb_irrigation_campus_evidence (irrigation_campus_id, evidence_file_path, evidence_file_name, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtIrrigationEvidence = $conn->prepare($irrigationEvidence);
			if (!$stmtIrrigationEvidence) {
				throw new Exception("Failed to prepare irrigation evidence statement: " . $conn->error);
			}	
			
			foreach ($evidenceIrrigation['name'] as $key => $filename) {
				if ($evidenceIrrigation['error'][$key] === UPLOAD_ERR_OK) {
					$cleanFilename = basename($filename);
					// Add unique identifier to filename
					$uniqueFilename = 'tb_irrigation_campus_evidence_' . $irrigation_id . '_' . $cleanFilename;
					$relativeFilePath = $uploadDir . $uniqueFilename;
					$absoluteFilePath = $absoluteUploadDir . $uniqueFilename;
					
					if (move_uploaded_file($evidenceIrrigation['tmp_name'][$key], $absoluteFilePath)) {
						$stmtIrrigationEvidence->bind_param("issss", $irrigation_id, $relativeFilePath, $uniqueFilename, $year, $campus);
						$stmtIrrigationEvidence->execute();
					}
				}
			}
			
			// Insert parent record for soil conservation
			$sqlConservation = "INSERT INTO tb_campus_soil_conservation (total_campus_soil_conservation, total_points, created_year, campus) VALUES (?, ?, ?, ?)";
			$stmtConservation = $conn->prepare($sqlConservation);
			if (!$stmtConservation) {
				throw new Exception("Failed to prepare conservation statement: " . $conn->error);
			}
			$stmtConservation->bind_param("iiis", $total_soil_conservation, $totalPoints, $year, $campus);
			$stmtConservation->execute();
			$conserve_id = $conn->insert_id;

			// Insert child records (PPAs)
			$sqlPPA = "INSERT INTO tb_ppas_campus_soil_conservation (conserve_id, title_ppa, short_description, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
			$stmtPPA = $conn->prepare($sqlPPA);
			if (!$stmtPPA) {
				throw new Exception("Failed to prepare PPA statement: " . $conn->error);
			}
			if (!empty($ppa_title) && is_array($ppa_title)) {
				foreach ($ppa_title as $index => $ppaTitle) {
					$shortdesc = isset($short_description[$index]) ? $short_description[$index] : '';
					$totalCost = isset($total_cost[$index]) ? $total_cost[$index] : '';
					$fundSource = isset($fund_source[$index]) ? $fund_source[$index] : '';
					$stmtPPA->bind_param("issssis", $conserve_id, $ppaTitle, $shortdesc, $totalCost, $fundSource, $year, $campus);
					$stmtPPA->execute();
				}
			}
			
			$sdg_id = 6;
			$indicator_id = 41;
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

			// Update office indicators
			$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus= ? AND ts.saved_indicators = '6.3.5 Water-conscious planting'";
			$stmtUpdateOffice = $conn->prepare($updateOffice);
			if (!$stmtUpdateOffice) {
				throw new Exception("Failed to prepare update office statement: " . $conn->error);
			}
			$stmtUpdateOffice->bind_param("ss", $office_role, $campus);
			if (!$stmtUpdateOffice->execute()) {
				throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
			}

            $conn->commit();
            
            // Log the activity
            try {
                $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
                $user_name = $_SESSION['name'] ?? 'Unknown User';
                $user_type = 'Office';
                $office_name = $office_role;
                $desc = "Submitted data for SDG 6.3.5 - Water-conscious planting for year {$year}";
                logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '6', '6.3.5', $conn);
            } catch (Exception $e) {
                error_log('Error logging activity: ' . $e->getMessage());
            }
            echo json_encode(['success' => true, 'message' => 'Data successfully saved.']);
		} catch (Exception $e) {
			$conn->rollback();
			echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
		} finally {
		    if (isset($stmtTree)) $stmtTree->close();
		    if (isset($stmtTreeEvidence)) $stmtTreeEvidence->close();
		    if (isset($stmtPlant)) $stmtPlant->close();
		    if (isset($stmtPlantEvidence)) $stmtPlantEvidence->close();
			if (isset($stmtIrrigation)) $stmtIrrigation->close();
			if (isset($stmtIrrigationEvidence)) $stmtIrrigationEvidence->close();
			if (isset($stmtConservation)) $stmtConservation->close();
			if (isset($stmtPPA)) $stmtPPA->close();
			if (isset($stmtPoints)) $stmtPoints->close();
			if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
			$conn->close();
		}
	} else {
		echo json_encode(['success' => false, 'message' => 'No files uploaded or file upload error.']);
	}
} else {
	echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}