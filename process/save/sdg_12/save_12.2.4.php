<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}
require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;

    $policy = $_POST['total_policies'];
    $total_ppa = $_POST['total_ppa'];
    

    $ppa_title = $_POST['ppa_title'] ?? [];
    $ppa_description = $_POST['ppa_description'] ?? [];
    $total_cost = $_POST['total_cost'] ?? [];
    $fund_source = $_POST['fund_source'] ?? [];
    
    $year = $_POST['year'] ?? "";

    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

    $office_role = $_SESSION['office_role'];
    
    
    $policy_formula = $policy / 1;
    $policy_points = ($policy_formula >=1) ? 2 : 0;
    $ppa_points = $total_ppa / 2;

    $total_points = $policy_points + $ppa_points;
    $total_points = min(10, $total_points);

    $sdg_id = 12;

    $indicator_id = 73;

    $uploadDir = 'upload/sdg12_upload/'; // Set the relative directory
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations

    // Create directory if it doesn't exist
    if (!file_exists($absoluteUploadDir)) {
        mkdir($absoluteUploadDir, 0777, true);
    }

    $conn->begin_transaction();

    try {
        $sqlCount = "INSERT INTO tb_min_plastics (total_use, total_ppa, total_points, created_year, sdg_ID, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);
        if (!$stmtCount) {
            throw new Exception("Error preparing count statement: " . $conn->error);
        }
        $stmtCount->bind_param("iidsis", $policy, $total_ppa, $total_points, $year, $sdg_id, $campus);
        if (!$stmtCount->execute()) {
            throw new Exception("Error inserting into tb_min_plastics: " . $stmtCount->error);
        }
        $plastic_id = $conn->insert_id;

        $sqlPPA = "INSERT INTO tb_min_plastics_content(plastic_id, ppa_title, short_decsription, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtPPA = $conn->prepare($sqlPPA);
        if (!$stmtPPA) {
            throw new Exception("Error preparing PPA statement: " . $conn->error);
        }

        foreach ($ppa_title as $index => $ppaTitle) {
            $ppaDesc = $ppa_description[$index];
            $totalCost = $total_cost[$index];
            $fundSource = $fund_source[$index];
            $stmtPPA->bind_param("issssss", $plastic_id, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);
            if (!$stmtPPA->execute()) {
                throw new Exception("Error inserting PPA content: " . $stmtPPA->error);
            }
        }

        // Handle file uploads if any files were provided
        if ($uploadedFiles && is_array($uploadedFiles['name'])) {
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_min_plastics_evidence_{$plastic_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_min_plastics_evidence_{$plastic_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload evidence file: $filename");
                    }

                    $sqlEvidence = "INSERT INTO tb_min_plastics_evidence (plastic_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    if (!$stmtEvidence) {
                        throw new Exception("Error preparing evidence statement: " . $conn->error);
                    }

                    $stmtEvidence->bind_param("issss", $plastic_id, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting into tb_min_plastics_evidence: " . $stmtEvidence->error);
                    }
                } else if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading evidence file {$filename}: " . $uploadedFiles['error'][$key]);
                }
            }
        }

        // Check if a record exists in tb_indicator_points
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert new record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
        }

        $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '12.2.4 Policy for minimization of plastic use'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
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
            $desc = "Submitted data for SDG 12.2.4 - Policy for minimization of plastic use for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '12', '12.2.4', $conn);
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
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}