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
    $total_appeal = $_POST['total_appeal_processes'] ?? 0;
    $total_ppa = $_POST['total_ppas'] ?? 0;

    $ppa_title = $_POST['ppa_title'] ?? [];
    $ppa_description = $_POST['ppa_description'] ?? [];
    $total_cost = $_POST['total_cost'] ?? [];
    $fund_source = $_POST['fund_source'] ?? [];

    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

    $office_role = $_SESSION['office_role'];
    
    $year = $_POST['year'] ?? "";
    $indicator_id = 50;

    $appeal_points = ($total_appeal >= 1 ) ? 1 : 0;


    $ppa_points = $total_ppa / 2;
    $total_points = $appeal_points + $ppa_points;
    $total_points = min(10, $total_points);

    $sdg_id = 8;

    $conn->begin_transaction();

    try {
        $sqlAppeal = "INSERT INTO tb_appeal (total_emp_appeal, total_ppa, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtAppeal = $conn->prepare($sqlAppeal);
        if (!$stmtAppeal) {
            throw new Exception("Failed to prepare appeal statement: " . $conn->error);
        }
        $stmtAppeal->bind_param("iidiss", $total_appeal, $total_ppa, $total_points, $sdg_id, $year, $campus);
        if (!$stmtAppeal->execute()) {
            throw new Exception("Error inserting into tb_appeal: " . $stmtAppeal->error);
        }
        $appeal_id = $conn->insert_id;

        // Insert appeal content
        $sqlContent = "INSERT INTO tb_appeal_content (appeal_id, ppa_title, short_decsription, total_cost, fund_source, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtContent = $conn->prepare($sqlContent);
        if (!$stmtContent) {
            throw new Exception("Failed to prepare content statement: " . $conn->error);
        }

        foreach ($ppa_title as $key => $title) {
            if (empty($title)) {
                continue;
            }
            $content = $ppa_description[$key];
            $totalCost = $total_cost[$key];
            $fundSource = $fund_source[$key];
            $stmtContent->bind_param("issssiss", $appeal_id, $title, $content, $totalCost, $fundSource, $sdg_id, $year, $campus);
            if (!$stmtContent->execute()) {
                throw new Exception("Error inserting appeal content: " . $stmtContent->error);
            }
        }

        // Handle file uploads if they exist
        if ($uploadedFiles && isset($uploadedFiles['name'][0]) && $uploadedFiles['error'][0] !== UPLOAD_ERR_NO_FILE) {
            // Create directory if it doesn't exist
            $uploadDir = 'upload/sdg8_upload/';
            $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
            if (!is_dir($absoluteUploadDir)) {
                if (!mkdir($absoluteUploadDir, 0755, true)) {
                    throw new Exception("Failed to create upload directory: $absoluteUploadDir");
                }
            }
            
            $sqlEvidence = "INSERT INTO tb_appeal_evedence (appeal_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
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
                    $uniqueFilename = "tb_appeal_evidence_{$appeal_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_appeal_evidence_{$appeal_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload file: $filename");
                    }

                    $stmtEvidence->bind_param("issss", $appeal_id, $finalFilename, $relativeFilePath, $year, $campus);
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
        $checkPoints = "SELECT * FROM tb_indicator_points WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
        $stmtCheckPoints = $conn->prepare($checkPoints);
        if (!$stmtCheckPoints) {
            throw new Exception("Failed to prepare check points statement: " . $conn->error);
        }
        $stmtCheckPoints->bind_param("iiss", $indicator_id, $sdg_id, $year, $campus);
        if (!$stmtCheckPoints->execute()) {
            throw new Exception("Error checking indicator points: " . $stmtCheckPoints->error);
        }
        $result = $stmtCheckPoints->get_result();
        $stmtCheckPoints->close();

        if ($result->num_rows > 0) {
            // Update existing record
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtUpdatePoints = $conn->prepare($updatePoints);
            if (!$stmtUpdatePoints) {
                throw new Exception("Failed to prepare update points statement: " . $conn->error);
            }
            $stmtUpdatePoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
            if (!$stmtUpdatePoints->execute()) {
                throw new Exception("Error updating indicator points: " . $stmtUpdatePoints->error);
            }
            $stmtUpdatePoints->close();
        } else {
            // Insert new record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtInsertPoints = $conn->prepare($insertPoints);
            if (!$stmtInsertPoints) {
                throw new Exception("Failed to prepare insert points statement: " . $conn->error);
            }
            $stmtInsertPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
            if (!$stmtInsertPoints->execute()) {
                throw new Exception("Error inserting indicator points: " . $stmtInsertPoints->error);
            }
            $stmtInsertPoints->close();
        }

        // Update office submission status
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '8.2.9 Employment practice appeal process'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        if (!$stmtUpdateOffice) {
            throw new Exception("Failed to prepare update office statement: " . $conn->error);
        }
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);
        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }
        $stmtUpdateOffice->close();

        $conn->commit();
        
        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_type = 'Office';
            $office_name = $office_role;
            $desc = "Submitted data for SDG 8.2.9 - Employment practice appeal process for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '8', '8.2.9', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
        
        // Close any statements that might still be open
        if (isset($stmtAppeal) && $stmtAppeal) {
            $stmtAppeal->close();
        }
        if (isset($stmtContent) && $stmtContent) {
            $stmtContent->close();
        }
        if (isset($stmtEvidence) && $stmtEvidence) {
            $stmtEvidence->close();
        }
        if (isset($stmtCheckPoints) && $stmtCheckPoints) {
            $stmtCheckPoints->close();
        }
        if (isset($stmtUpdatePoints) && $stmtUpdatePoints) {
            $stmtUpdatePoints->close();
        }
        if (isset($stmtInsertPoints) && $stmtInsertPoints) {
            $stmtInsertPoints->close();
        }
        if (isset($stmtUpdateOffice) && $stmtUpdateOffice) {
            $stmtUpdateOffice->close();
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}