<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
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
    $male_applicants = isset($_POST['male_applicants']) ? intval($_POST['male_applicants']) : 0; // Accept empty value
    $female_applicants = isset($_POST['female_applicants']) ? intval($_POST['female_applicants']) : 0; // Accept empty value
    $total_applicants = $male_applicants + $female_applicants;
    
    $year = $_POST['year'] ?? ""; // Ensure year is a string, not an array

    $percentage_successful_female_graduates = isset($_POST['percentage_successful_female_graduates']) ? intval($_POST['percentage_successful_female_graduates']) : 0;
    $percentage_successful_male_graduates = isset($_POST['percentage_successful_male_graduates']) ? intval($_POST['percentage_successful_male_graduates']) : 0;

    // Keep percentages as integers
    $percentage_successful_graduates = $percentage_successful_female_graduates + $percentage_successful_male_graduates;

    // File upload handling (if present)
    $uploadDir = 'upload/sdg5_upload/';
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

    $office_role = $_SESSION['office_role'];

    $formula = $percentage_successful_female_graduates / 50;
    $totalPoints = min($formula, 10);

    $conn->begin_transaction();
    try {
        // Insert data into tb_proportion_applicants_grads table
        $sqlCount = "INSERT INTO tb_proportion_applicants_grads (total_applicants, total_male, total_female, 
        percentage_grads_graduate, percentage_female_graduate, percentage_male_graduate, total_points, created_year, campus) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);

        if ($stmtCount === false) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        $stmtCount->bind_param(
            "iiiddddss",
            $total_applicants,
            $male_applicants,
            $female_applicants,
            $percentage_successful_graduates,
            $percentage_successful_female_graduates,
            $percentage_successful_male_graduates,
            $totalPoints,
            $year,
            $campus
        );

        if (!$stmtCount->execute()) {
            throw new Exception("Error inserting into tb_proportion_applicants_grads: " . $stmtCount->error);
        }

        $id = $conn->insert_id;

        // Handle file uploads if files are uploaded
        if ($uploadedFiles && $uploadedFiles['error'][0] === UPLOAD_ERR_OK) {
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_proportion_applicants_grads_evidence_' . $id . '_' . $cleanFilename;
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
                        // Insert into tb_proportion_applicants_grads_evidence table
                        $sqlEvidence = "INSERT INTO tb_proportion_applicants_grads_evidence (grads_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);

                        if ($stmtEvidence === false) {
                            throw new Exception("Prepare failed: " . $conn->error);
                        }

                        $stmtEvidence->bind_param("issss", $id, $uniqueFilename, $relativeFilePath, $year, $campus);

                        if (!$stmtEvidence->execute()) {
                            throw new Exception("Error inserting into tb_proportion_applicants_grads_evidence: " . $stmtEvidence->error);
                        }
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                } else {
                    throw new Exception("File upload error for file: " . $filename . " Error code: " . $uploadedFiles['error'][$key]);
                }
            }
        }

        // Update tb_indicator_points
        $sdg_id = 5;
        $indicator_id = 32; // Assuming you have an indicator ID to check
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update points if the record exists
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
            }
        } else {
            // Insert new record if no record exists
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
            }
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.5.2 Proportion of applicants for graduation to total number of graduates'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }

        // Commit transaction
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
            $description = "Submitted data for SDG 5.5.2 - Proportion of applicants for graduation to total number of graduates for year {$year}";
            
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
                '5.5.2',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }

        // Return success message
        echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
    } catch (Exception $e) {
        // Rollback in case of error
        $conn->rollback();
        echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
    } finally {
        // Clean up
        $stmtCount->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtEvidence)) $stmtEvidence->close();
        $conn->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'POST request method required!']);
}