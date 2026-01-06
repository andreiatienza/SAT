<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}


require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    $year = $_POST['year'] ?? "";
    $total_policy = $_POST['total_policies'];
    $total_ppa = $_POST['total_ppas'];
    $ppa_title = $_POST['ppa_title'];
    $ppa_description = $_POST['ppa_description'];
    $total_cost = $_POST['total_cost'];
    $fund_source = $_POST['fund_source'];
    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;
    $office_role = $_SESSION['office_role'];

    $appeal_points = ($total_policy >= 1) ? 1 : 0;
    $ppa_points = $total_ppa / 2;
    $total_points = min(10, $appeal_points + $ppa_points);
    $sdg_id = 8;
    $indicator_id = 50;

    $uploadDir = 'upload/sdg8_upload/';
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

    $conn->begin_transaction();

    try {
        // Insert main record
        $sqlCount = "INSERT INTO tb_emp_slavery (total_slavery, total_ppa, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);
        if (!$stmtCount) {
            throw new Exception("Failed to prepare count statement: " . $conn->error);
        }
        $stmtCount->bind_param("iidiss", $total_policy, $total_ppa, $total_points, $sdg_id, $year, $campus);
        if (!$stmtCount->execute()) {
            throw new Exception("Error inserting into tb_emp_slavery: " . $stmtCount->error);
        }
        $slavery_id = $conn->insert_id;

        // Insert PPA content
        if (!empty($ppa_title)) {
            $sqlPPA = "INSERT INTO tb_emp_slavery_content (slavery_id, ppa_title, short_decsription, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmtPPA = $conn->prepare($sqlPPA);
            if (!$stmtPPA) {
                throw new Exception("Failed to prepare PPA statement: " . $conn->error);
            }
            foreach ($ppa_title as $index => $ppaTitle) {
                $ppaDesc = $ppa_description[$index];
                $totalCost = $total_cost[$index];
                $fundSource = $fund_source[$index];
                $stmtPPA->bind_param("issssss", $slavery_id, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);
                if (!$stmtPPA->execute()) {
                    throw new Exception("Error inserting into tb_emp_slavery_content: " . $stmtPPA->error);
                }
            }
        }

        // Handle file uploads if they exist
        if ($uploadedFiles && isset($uploadedFiles['name'][0]) && $uploadedFiles['error'][0] !== UPLOAD_ERR_NO_FILE) {
            // Create directory if it doesn't exist
            if (!is_dir($absoluteUploadDir)) {
                if (!mkdir($absoluteUploadDir, 0755, true)) {
                    throw new Exception("Failed to create upload directory: $absoluteUploadDir");
                }
            }
            
            $sqlEvidence = "INSERT INTO tb_emp_slavery_evidence (slavery_id, evidence_file_name, evidence_file_path, indicator_ID, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmtEvidence = $conn->prepare($sqlEvidence);
            if (!$stmtEvidence) {
                throw new Exception("Failed to prepare evidence statement: " . $conn->error);
            }

            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_emp_slavery_evidence_{$slavery_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_emp_slavery_evidence_{$slavery_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload file: $filename");
                    }

                    $stmtEvidence->bind_param("issiiss", $slavery_id, $finalFilename, $relativeFilePath, $indicator_id, $sdg_id, $year, $campus);
                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting evidence file: " . $stmtEvidence->error);
                    }
                    // Debug: Log successful file save
                    error_log("Evidence file saved to database: $finalFilename");
                } else {
                    throw new Exception("Error uploading file {$filename}: " . $uploadedFiles['error'][$key]);
                }
            }
        }
        
        // Check if record exists in tb_indicator_points
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        if (!$stmtCheck) {
            throw new Exception("Failed to prepare check indicator statement: " . $conn->error);
        }
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        if (!$stmtCheck->execute()) {
            throw new Exception("Error checking indicator points: " . $stmtCheck->error);
        }
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update points
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            if (!$stmtPoints) {
                throw new Exception("Failed to prepare update points statement: " . $conn->error);
            }
            $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert new points record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            if (!$stmtPoints) {
                throw new Exception("Failed to prepare insert points statement: " . $conn->error);
            }
            $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating/inserting indicator points: " . $stmtPoints->error);
        }

        // Update submission status
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '8.2.5 Employment policy modern slavery'";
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
            $desc = "Submitted data for SDG 8.2.5 - Employment policy modern slavery for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '8', '8.2.5', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
        
        // Close statements
        if (isset($stmtCount)) {
            $stmtCount->close();
        }
        if (isset($stmtPPA)) {
            $stmtPPA->close();
        }
        if (isset($stmtEvidence)) {
            $stmtEvidence->close();
        }
        if (isset($stmtCheck)) {
            $stmtCheck->close();
        }
        if (isset($stmtPoints)) {
            $stmtPoints->close();
        }
        if (isset($stmtUpdateOffice)) {
            $stmtUpdateOffice->close();
        }
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
        
        // Close statements
        if (isset($stmtCount)) {
            $stmtCount->close();
        }
        if (isset($stmtPPA)) {
            $stmtPPA->close();
        }
        if (isset($stmtEvidence)) {
            $stmtEvidence->close();
        }
        if (isset($stmtCheck)) {
            $stmtCheck->close();
        }
        if (isset($stmtPoints)) {
            $stmtPoints->close();
        }
        if (isset($stmtUpdateOffice)) {
            $stmtUpdateOffice->close();
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}