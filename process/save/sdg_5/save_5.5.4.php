<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}


require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    $fem_grad_stem = $_POST['percentageFemaleSTEM'] ?? [];
    $fem_grad_meds = $_POST['percentageFemaleMedicine'] ?? [];
    $fem_grad_arts = $_POST['percentageFemaleArts'] ?? [];
    $year = $_POST['year'] ?? "";


    $uploadedFiles = $_FILES['evidence'];

    $office_role = $_SESSION['office_role'];

    $sdg_id = 5;

    $indicator_id = 32;

    if ($uploadedFiles) {
        $uploadDir = 'upload/sdg5_upload/'; 
        $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; 

        $conn->begin_transaction();

        try {
            $sqlCount = "INSERT INTO tb_female_grad (fem_stem, fem_meds, fem_arts, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
            $stmtCount = $conn->prepare($sqlCount);
            $stmtCount->bind_param("sssiss", $fem_grad_stem, $fem_grad_meds, $fem_grad_arts, $sdg_id, $year, $campus);
            $stmtCount->execute();
            $fem_grad_id = $conn->insert_id;

            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_female_grad_evidence_' . $fem_grad_id . '_' . $cleanFilename;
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

                    // Move the uploaded file to the target location
                    if (move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        $sqlEvidence = "INSERT INTO tb_female_grad_evidence (fem_grad_id, evidence_file_name, evidence_file_path, sdg_ID, indicator_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);
                        $stmtEvidence->bind_param("issiiss", $fem_grad_id, $uniqueFilename, $relativeFilePath, $sdg_id, $indicator_id, $year, $campus);
                        $stmtEvidence->execute();
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                } else {
                    throw new Exception("File upload error for file: " . $filename . " Error code: " . $uploadedFiles['error'][$key]);
                }
            }

            $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.5.4 Proportion of female graduates by broad subject areas'";
            $stmtUpdateOffice = $conn->prepare($updateOffice);
            $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

            if (!$stmtUpdateOffice->execute()) {
                throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
            }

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
                $description = "Submitted data for SDG 5.5.4 - Proportion of female graduates by broad subject areas for year {$year}";
                
                // Log the activity
                logActivity(
                    $user_id,
                    $user_name,
                    $user_type,
                    $campus,
                    $office_name,
                    'answer_sdg',
                    $description,
                    '5',
                    '5.5.4',
                    $conn
                );
            } catch (Exception $e) {
                error_log("Error logging activity: " . $e->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No files uploaded or file upload error.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}