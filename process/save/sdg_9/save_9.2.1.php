<?php
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized.']);
    exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $spin_offs_with_ownership = $_POST['spin_offs_with_ownership'] ?? null;
    $spin_offs_without_ownership = $_POST['spin_offs_without_ownership'] ?? null;
    $annual_net_income_with_ownership = $_POST['annual_net_income_with_ownership'] ?? null;
    $annual_net_income_without_ownership = $_POST['annual_net_income_without_ownership'] ?? null;
    $year = $_POST['year'] ?? "";
     
    
    $office_role = $_SESSION['office_role'];
    $campus = $_SESSION['campus'];
    $indicator_id = 56;
    $sdg_id = 9;


    // File upload handling
    $uploadDir = 'upload/sdg9_upload/'; // Set the relative directory
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

    // Always begin a transaction for consistent behavior
    $conn->begin_transaction();

    try {
        $sqlQuery = "INSERT INTO tb_number_campus_spinoff (total_campus_ownership, total_campus_not_owned, partial_owned, not_owned, created_year, campus) 
        VALUES (?, ?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        if (!$stmtQuery) {
            throw new Exception("Failed to prepare query statement: " . $conn->error);
        }
        $stmtQuery->bind_param("iiiiss", $spin_offs_with_ownership, $spin_offs_without_ownership, $annual_net_income_with_ownership, $annual_net_income_without_ownership, $year, $campus);
        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_number_campus_spinoff: " . $stmtQuery->error);
        }
        $spin_id = $conn->insert_id;

        // Handle file uploads if provided
        if ($uploadedFiles && !empty($uploadedFiles['name'][0])) {
            // Create upload directory if it doesn't exist
            if (!file_exists($absoluteUploadDir)) {
                mkdir($absoluteUploadDir, 0777, true);
            }

            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);

                    // Create unique filename with ID
                    $uniqueFilename = "tb_number_campus_spinoff_evidence_{$spin_id}_{$baseFilename}";
                    $counter = 1;

                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_number_campus_spinoff_evidence_{$spin_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }

                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload file: $filename");
                    }

                    $sqlEvidence = "INSERT INTO tb_number_campus_spinoff_evidence (campus_spin_id, evidence_file_name, evidence_file_path, created_year, campus) 
                    VALUES (?, ?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    if (!$stmtEvidence) {
                        throw new Exception("Failed to prepare evidence statement: " . $conn->error);
                    }
                    $stmtEvidence->bind_param("issss", $spin_id, $finalFilename, $relativeFilePath, $year, $campus);

                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting evidence: " . $stmtEvidence->error);
                    }
                    // Close per-iteration to avoid leaking statements
                    $stmtEvidence->close();
                } else if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading file {$filename}: " . $uploadedFiles['error'][$key]);
                }
            }
        }

        $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '9.2.1 Number of campus spin offs'";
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
            $desc = "Submitted data for SDG 9.2.1 - Number of campus spin offs for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '9', '9.2.1', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
    } finally {
        if (isset($stmtQuery)) $stmtQuery->close();
        if (isset($stmtPPA)) $stmtPPA->close();
        // Do not close $stmtEvidence here; it is closed per-iteration above
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}