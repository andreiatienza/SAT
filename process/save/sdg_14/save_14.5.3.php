<?php

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;

    $total_program = $_POST['total_programs'];
    
    $program = $_POST['program_title'] ?? [];
    $description = $_POST['program_description'] ?? [];
    $total_male = $_POST['total_male'] ?? [];
    $total_female = $_POST['total_female'] ?? [];
    $total_cost = $_POST['total_cost'] ?? [];
    $fund_source = $_POST['fund_source'] ?? [];
    
    $year = $_POST['year'] ?? "";

    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

    $office_role = $_SESSION['office_role'];

    $total_points = $total_program;
    $total_points = min(5, $total_points);

    $sdg_id = 14;
    $indicator_id = 87;

    $uploadDir = 'upload/sdg14_upload/'; // Set the relative directory
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations

    // Create directory if it doesn't exist
    if (!file_exists($absoluteUploadDir)) {
        mkdir($absoluteUploadDir, 0777, true);
    }

    $conn->begin_transaction();

    try {
        // Insert main record first to get the ID
        $sqlCount = "INSERT INTO tb_aquatic_prog (total_proj, total_points, created_year, sdg_ID, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);
        if (!$stmtCount) {
            throw new Exception("Error preparing count statement: " . $conn->error);
        }
        $stmtCount->bind_param("idsis", $total_program, $total_points, $year, $sdg_id, $campus);
        if (!$stmtCount->execute()) {
            throw new Exception("Error inserting into tb_aquatic_prog: " . $stmtCount->error);
        }
        $aqua_id = $conn->insert_id;
        $stmtCount->close();

        // Insert program content
        $sqlPPA = "INSERT INTO tb_aquatic_prog_content (aqua_id, project, short_decsription, tol_male, tol_female, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtPPA = $conn->prepare($sqlPPA);
        if (!$stmtPPA) {
            throw new Exception("Error preparing program statement: " . $conn->error);
        }

        foreach ($program as $index => $save_program) {
            $save_decs = $description[$index];
            $save_male = $total_male[$index];
            $save_female = $total_female[$index];
            $save_cost = $total_cost[$index];
            $save_fund = $fund_source[$index];
            $stmtPPA->bind_param("issiidsss", $aqua_id, $save_program, $save_decs, $save_male, $save_female, $save_cost, $save_fund, $year, $campus);
            if (!$stmtPPA->execute()) {
                throw new Exception("Error inserting program content: " . $stmtPPA->error);
            }
        }
        $stmtPPA->close();

        // Handle file uploads if any files were provided
        if ($uploadedFiles && is_array($uploadedFiles['name'])) {
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_aquatic_prog_evidence_{$aqua_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_aquatic_prog_evidence_{$aqua_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload evidence file: $filename");
                    }

                    $sqlEvidence = "INSERT INTO tb_aquatic_prog_evidence (aqua_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    if (!$stmtEvidence) {
                        throw new Exception("Error preparing evidence statement: " . $conn->error);
                    }

                    $stmtEvidence->bind_param("issss", $aqua_id, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting into tb_aquatic_prog_evidence: " . $stmtEvidence->error);
                    }
                    $stmtEvidence->close();
                } else if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading evidence file {$filename}: " . $uploadedFiles['error'][$key]);
                }
            }
        }

        // Update indicator points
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
        if (isset($stmtPoints))
            $stmtPoints->close();

        // Update saved indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '14.5.3 Programmes towards good aquatic stewardship practices'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }
        if (isset($stmtUpdateOffice))
            $stmtUpdateOffice->close();

        $conn->commit();

        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_type = 'Office';
            $office_name = $office_role;
            $desc = "Submitted data for SDG 14.5.3 - Programmes towards good aquatic stewardship practices for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '14', '14.5.3', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
$conn->close();