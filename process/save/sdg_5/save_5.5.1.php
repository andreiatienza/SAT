<?php
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

header('Content-Type: application/json');

// Add error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    // Cast to integers to avoid type errors
    $male_graduates = (int)($_POST['male_graduates'] ?? 0);
    $female_graduates = (int)($_POST['female_graduates'] ?? 0);

    $total_graduates = $male_graduates + $female_graduates;

    // Check to avoid division by zero
    $male_percentage = ($total_graduates > 0) ? ($male_graduates / $total_graduates) * 100 : 0;
    $female_percentage = ($total_graduates > 0) ? ($female_graduates / $total_graduates) * 100 : 0;
    
    $year = $_POST['year'] ?? "";

    $office_role = $_SESSION['office_role'];

    // File upload handling
    $uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
	$uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

    // Check if files were uploaded and there's no error
	if ($uploadedFiles && isset($uploadedFiles['error']) && $uploadedFiles['error'][0] === UPLOAD_ERR_OK) {
        $conn->begin_transaction();

        try {
            // Insert into tb_ppa_contents
            $sqlCount = "INSERT INTO tb_proportion_female_grads (total_graduates, total_grads_male, total_grads_female, percentage_male_grads,
            percentage_female_grads, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmtCount = $conn->prepare($sqlCount);

            if ($stmtCount === false) {
                throw new Exception("Prepare failed: " . $conn->error);
            }

            $stmtCount->bind_param("iiiddss", $total_graduates, $male_graduates, $female_graduates, $male_percentage, $female_percentage, $year, $campus);

            if (!$stmtCount->execute()) {
                throw new Exception("Error inserting into tb_ppa_contents: " . $stmtCount->error);
            }

            $ppa_contents_ID = $conn->insert_id;

            // Handle file uploads
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_proportion_female_grads_evidence_' . $ppa_contents_ID . '_' . $cleanFilename;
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
                        // Insert into tb_proportion_female_grads_evidence with admission_stud_ID
                        $sqlEvidence = "INSERT INTO tb_proportion_female_grads_evidence (female_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);

                        if ($stmtEvidence === false) {
                            throw new Exception("Prepare failed: " . $conn->error);
                        }

                        $stmtEvidence->bind_param("issss", $ppa_contents_ID, $uniqueFilename, $relativeFilePath, $year, $campus);

                        if (!$stmtEvidence->execute()) {
                            throw new Exception("Error inserting into tb_proportion_female_grads_evidence: " . $stmtEvidence->error);
                        }
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                } else {
                    throw new Exception("File upload error for file: " . $filename . " Error code: " . $uploadedFiles['error'][$key]);
                }
            }

            // Update tb_saved_indicators
            $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.5.1 Proportion of female graduates'";
            $stmtUpdateOffice = $conn->prepare($updateOffice);
            $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

            if (!$stmtUpdateOffice->execute()) {
                throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
            }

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
                $description = "Submitted data for SDG 5.5.1 - Proportion of female graduates for year {$year}";
                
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
                    '5.5.1',
                    $conn
                );
            } catch (Exception $e) {
                error_log("Error logging activity: " . $e->getMessage());
            }
            
            echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } finally {
            if (isset($stmtCount))
                $stmtCount->close();
            if (isset($stmtEvidence))
                $stmtEvidence->close();
            $conn->close();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No files uploaded or file upload error.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}