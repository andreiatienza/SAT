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

    $representation = $_POST['campusRepresentation'];

    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;
    
    $year = $_POST['year'] ?? "";

    $office_role = $_SESSION['office_role'];

    $total_points = ($representation === "Yes") ? 5 : 0;
    $total_points = min($total_points, 5);

    $sdg_id = 16;
    $indicator_id = 94;

    if ($uploadedFiles) {
        $uploadDir = 'upload/sdg16_upload/'; // Set the relative directory
        $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations

        $conn->begin_transaction();

        try {
            $sqlCount = "INSERT INTO tb_representation (gov_reps, total_points, created_year, sdg_ID, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtCount = $conn->prepare($sqlCount);
            $stmtCount->bind_param("sdsis", $representation, $total_points, $year, $sdg_id, $campus);
            $stmtCount->execute();
            $repre_id = $conn->insert_id;

            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename); // Ensure clean file name
                    $relativeFilePath = $uploadDir . $cleanFilename; // Relative path for database
                    $absoluteFilePath = $absoluteUploadDir . $cleanFilename; // Absolute path for moving files

                    move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath);

                    $sqlEvidence = "INSERT INTO tb_representation_evidence (repre_id, evidence_file_name, evidence_file_path, created_year, sdg_ID, indicator_ID, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    $stmtEvidence->bind_param("isssiis", $repre_id, $cleanFilename, $relativeFilePath, $year, $sdg_id, $indicator_id, $campus);
                    $stmtEvidence->execute();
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '16.2.1 Elected representation'";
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
                $desc = "Submitted data for SDG 16.2.1 - Elected representation for year {$year}";
                logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '16', '16.2.1', $conn);
            } catch (Exception $e) {
                error_log('Error logging activity: ' . $e->getMessage());
            }

            echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
        } finally {
            $stmtCount->close();
            if (isset($stmtPPA))
                $stmtPPA->close();
            if (isset($stmtEvidence))
                $stmtEvidence->close();
            if (isset($stmtPoints))
                $stmtPoints->close();
            if (isset($stmtUpdateOffice))
                $stmtUpdateOffice->close();
            $conn->close();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No files uploaded or file upload error.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}