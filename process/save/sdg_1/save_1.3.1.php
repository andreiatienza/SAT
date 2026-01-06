<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    $admit_low_studs = (int) $_POST['campus_target_low_income_admission'] ?? 0;
    $year = $_POST['year'] ?? "";
    $office_role = $_SESSION['office_role'];
    
    $sdg_id = 1;
    $indicator_id = 15;
    $form_version = '1.3.1';
    
    $totalPoints = min($admit_low_studs / 20, 5);

    $conn->begin_transaction();

    try {
        // Insert the main data
        $sqlQuery = "INSERT INTO tb_admit_low_studs (campus_admission_low_income_studs, total_points, created_year, campus) VALUES (?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param("isds", $admit_low_studs, $totalPoints, $year, $campus);
        $stmtQuery->execute();
        $admit_id = $conn->insert_id;

        // Handle file uploads if any
        if (!empty($_FILES['evidence']['name'][0])) {
            $uploadedFiles = $_FILES['evidence'];
            $uploadDir = 'upload/sdg1_upload/';
            $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_admit_studs_evidence_' . $admit_id . '_' . $cleanFilename;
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

                    if (move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        $sqlEvidence = "INSERT INTO tb_admit_studs_evidence (admission_stud_ID, evidence_file_name, evidence_file_path, indicator_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);
                        $stmtEvidence->bind_param("ississ", $admit_id, $uniqueFilename, $relativeFilePath, $indicator_id, $year, $campus);
                        $stmtEvidence->execute();
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                } else if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("File upload error for file: " . $filename . " Error code: " . $uploadedFiles['error'][$key]);
                }
            }
        }
        
        // Update or insert into tb_indicator_points
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ? AND form_version = ?";
        $stmtCheckIndicator = $conn->prepare($checkIndicator);
        $stmtCheckIndicator->bind_param("isiss", $indicator_id, $year, $sdg_id, $campus, $form_version);
        $stmtCheckIndicator->execute();
        $stmtCheckIndicator->store_result();

        if ($stmtCheckIndicator->num_rows > 0) {
            // Record exists, update with the new points
            $updatePoints = "UPDATE tb_indicator_points SET points = ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ? AND form_version = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diisss", $totalPoints, $indicator_id, $sdg_id, $year, $campus, $form_version);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
            }
        } else {
            // No record exists, insert a new one with the new points
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus, form_version) VALUES (?, ?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idisss", $indicator_id, $totalPoints, $sdg_id, $year, $campus, $form_version);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
            }
        }
        
        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '1.3.1 Admission target of low-income students'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);
        $stmtUpdateOffice->execute();
        $stmtUpdateOffice->close();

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
            $description = "Submitted data for SDG 1.3.1 - Admission target of low-income students for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '1',
                '1.3.1',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        echo json_encode(['status' => 'success', 'message' => 'Data submitted successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    } finally {
        if (isset($stmtQuery)) $stmtQuery->close();
        if (isset($stmtEvidence)) $stmtEvidence->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        $conn->close();
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'POST request method required!']);
}