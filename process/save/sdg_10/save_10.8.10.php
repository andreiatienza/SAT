<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Location: /unauthorized');
    exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $total_policies = $_POST['total_policies'];
        $total_ppa = $_POST['total_ppa'];
        $year = $_POST['year'] ?? "";
        
        $ppa_title = $_POST['ppa_title'] ?? [];
        $ppa_description = $_POST['ppa_description'] ?? [];
        $total_cost = $_POST['total_cost'] ?? [];
        $fund_source = $_POST['fund_source'] ?? [];

        $uploadedFiles = $_FILES['evidence'] ?? null;

        $office_role = $_SESSION['office_role'];
        $campus = $_SESSION['campus'];
        $policy_points = ($total_policies >= 1) ? 1 : 0;
        $ppa_points = $total_ppa / 2;

        $total_points = $policy_points + $ppa_points;
        $total_points = min(10, $total_points);

        $sdg_id = 10;
        $indicator_id = 66;

        $uploadDir = 'upload/sdg10_upload/';
        $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

        // Create directory if it doesn't exist
        if (!file_exists($absoluteUploadDir)) {
            mkdir($absoluteUploadDir, 0777, true);
        }

        $conn->begin_transaction();

        // Insert main record
        $sqlCount = "INSERT INTO tb_disability (total_accomodation, total_ppa, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);
        if (!$stmtCount) {
            throw new Exception("Error preparing count statement: " . $conn->error);
        }
        $stmtCount->bind_param("iidiss", $total_policies, $total_ppa, $total_points, $sdg_id, $year, $campus);
        if (!$stmtCount->execute()) {
            throw new Exception("Error inserting into tb_disability: " . $stmtCount->error);
        }
        
        $disability_id = $conn->insert_id;

        // Insert PPA details
        $sqlPPA = "INSERT INTO tb_disability_content (disability_id, title_ppa, short_description, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtPPA = $conn->prepare($sqlPPA);
        if (!$stmtPPA) {
            throw new Exception("Error preparing PPA statement: " . $conn->error);
        }

        foreach ($ppa_title as $index => $ppaTitle) {
            $ppaDesc = $ppa_description[$index];
            $totalCost = $total_cost[$index];
            $fundSource = $fund_source[$index];
            $stmtPPA->bind_param("issssss", $disability_id, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);
            if (!$stmtPPA->execute()) {
                throw new Exception("Error inserting PPA data: " . $stmtPPA->error);
            }
        }

        // Handle file uploads if they exist
        if ($uploadedFiles && !empty($uploadedFiles['name'][0])) {
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_disability_evidence_{$disability_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_disability_evidence_{$disability_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload evidence file: $filename");
                    }

                    $sqlEvidence = "INSERT INTO tb_disability_evidence (disability_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    if (!$stmtEvidence) {
                        throw new Exception("Error preparing evidence statement: " . $conn->error);
                    }
                    $stmtEvidence->bind_param("issss", $disability_id, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting evidence data: " . $stmtEvidence->error);
                    }
                } else if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading evidence file {$filename}: " . $uploadedFiles['error'][$key]);
                }
            }
        }
        
        // Check if a record exists in tb_indicator_points  
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        if (!$stmtCheck) {
            throw new Exception("Error preparing check indicator statement: " . $conn->error);
        }
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        if (!$stmtCheck->execute()) {
            throw new Exception("Error checking indicator points: " . $stmtCheck->error);
        }
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            if (!$stmtPoints) {
                throw new Exception("Error preparing update points statement: " . $conn->error);
            }
            $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating indicator points: " . $stmtPoints->error);
            }
        } else {
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            if (!$stmtPoints) {
                throw new Exception("Error preparing insert points statement: " . $conn->error);
            }
            $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting indicator points: " . $stmtPoints->error);
            }
        }

        // Update office indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
                        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                        SET ts.isSubmitted = 1
                        WHERE tso.saved_offices = ? AND tso.campus = ? 
                        AND ts.saved_indicators = '10.8.10 Disability accommodation policy'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        if (!$stmtUpdateOffice) {
            throw new Exception("Error preparing update office statement: " . $conn->error);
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
            $desc = "Submitted data for SDG 10.8.10 - Disability accommodation policy for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '10', '10.8.10', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'message' => 'Data submitted successfully!']);
        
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
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        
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
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}