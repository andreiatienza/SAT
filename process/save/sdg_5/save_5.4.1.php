<?php
// Suppress warnings and notices
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 1);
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

    $male_emp = $_POST['male_employees'] ?? 0;
    $female_emp = $_POST['female_employees'] ?? 0;
    $male_acad = $_POST['male_academic_staff'] ?? 0;
    $female_acad = $_POST['female_academic_staff'] ?? 0;
    $male_senior = $_POST['male_senior_academic_staff'] ?? 0;
    $female_senior = $_POST['female_senior_academic_staff'] ?? 0;
    $year = $_POST['year'] ?? [];
    
    $total_emp = $male_emp + $female_emp;
    $total_acad = $male_acad + $female_acad;
    $total_senior = $male_senior + $female_senior;
    
    // Check to avoid division by zero
    $emp_women_percent = $total_emp > 0 ? ($female_emp / $total_emp) * 100 : 0;
    $senior_percent = $total_emp > 0 ? ($total_senior / $total_emp) * 100 : 0;
    $senior_women = $total_senior > 0 ? ($female_senior / $total_senior) * 100 : 0;
    
    $uploadedFiles = $_FILES['evidence'];
    $office_role = $_SESSION['office_role'];
    
    $sdg_id = 5;

    if ($uploadedFiles) {
        $uploadDir = 'upload/sdg5_upload/'; 
        $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; 

        $conn->begin_transaction();

        try {
            $sqlCount = "INSERT INTO tb_proportion_senior_academics (male_employees, female_employees, total_employees, male_academic_staff, female_academic_staff, 
            total_academic_staff, male_senior_academic_staff, female_senior_academic_staff, total_senior_academic_staff, percentage_women_employees, 
            percentage_senior_academic_roles, percentage_women_senior_academic_staff, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtCount = $conn->prepare($sqlCount);
            $stmtCount->bind_param("iiiiiiiiidddiss", $male_emp, $female_emp, $total_emp, $male_acad, $female_acad, $total_acad, $male_senior, $female_senior, $total_senior, $emp_women_percent, $senior_percent, $senior_women, $sdg_id, $year, $campus);
            $stmtCount->execute();
            $senior_acad_id = $conn->insert_id;

            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_senior_female_evidence_' . $senior_acad_id . '_' . $cleanFilename;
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
                        $sqlEvidence = "INSERT INTO tb_senior_female_evidence (senior_acad_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);
                        $stmtEvidence->bind_param("issss", $senior_acad_id, $uniqueFilename, $relativeFilePath, $year, $campus);
                        $stmtEvidence->execute();
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                }
            }

            $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.4.1 Proportion of senior female academics'";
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
                $description = "Submitted data for SDG 5.4.1 - Proportion of senior female academics for year {$year}";
                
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
                    '5.4.1',
                    $conn
                );
            } catch (Exception $e) {
                error_log("Error logging activity: " . $e->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
        } catch (Exception $e) {
            $conn->rollback();
            // Ensure that only JSON is returned, not any HTML warnings
            echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
            exit(); // Add exit to prevent further output
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No files uploaded or file upload error.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}