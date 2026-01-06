<?php
   ini_set('display_errors', 1);
   ini_set('display_startup_errors', 1);
   error_reporting(E_ALL);
header('Content-Type: application/json');
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

$campus = $_SESSION['campus'] ?? null;
$applicant_male = (int) ($_POST['applicant_male'] ?? 0);
$applicant_female = (int) ($_POST['applicant_female'] ?? 0);
$total_applicants = $applicant_male + $applicant_female;

    // Calculate the percentage of male and female applicants
    if ($total_applicants > 0) {
        $percentage_male = ($applicant_male / $total_applicants) * 100;
        $percentage_female = ($applicant_female / $total_applicants) * 100;
    } else {
        // Handle the case where there are no applicants
        $percentage_male = 0;
        $percentage_female = 0;
    }

    $hired_male =(int) ($_POST['hired_male'] ?? 0);
    $hired_female = (int) ($_POST['hired_female'] ?? 0);
    $total_hired = $hired_male + $hired_female;

    if ($total_hired > 0) {
        $percentage_hired_male = ($hired_male / $total_hired) * 100;
        $percentage_hired_female = ($hired_female / $total_hired) * 100;
    } else {
        // Handle the case where there are no hired applicants
        $percentage_hired_male = 0;
        $percentage_hired_female = 0;
    }
    
    $year = $_POST['year'] ?? ''; // Allow empty year input
    $uploadedFiles = $_FILES['evidence'] ?? null; // Allow for empty file input
    
    $sdg_ID = 5;
    $indicator_id = 30;

    $office_role = $_SESSION['office_role'];

    // Check if files were uploaded or if the input is empty
    if ($uploadedFiles) {
        $uploadDir = 'upload/sdg5_upload/'; // Set the relative directory
        $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations
        
        $conn->begin_transaction();

        try {
            // Insert into tb_tracking_measures_emp
            $sqlQuery = "INSERT INTO tb_tracking_measures_emp (total_job_applicants, male_applicants, female_applicants, 
            percent_female_applicants, percent_male_applicants, total_newly_hired_emp, new_hired_male, new_hired_female, 
            percent_female_hired, percent_male_hired, created_year, campus)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtQuery = $conn->prepare($sqlQuery);
            if ($stmtQuery === false) {
                throw new Exception("Error preparing query: " . $conn->error);
            }
            $stmtQuery->bind_param(
                "iiiddiiiddss",
                $total_applicants,
                $applicant_male,
                $applicant_female,
                $percentage_female,
                $percentage_male,
                $total_hired,
                $hired_male,
                $hired_female,
                $percentage_hired_female,
                $percentage_hired_male,
                $year,
                $campus
            );

            if (!$stmtQuery->execute()) {
                throw new Exception("Error inserting into tb_tracking_measures_emp: " . $stmtQuery->error);
            }

            // Get the sustainable_ID of the last inserted record
            $id = $conn->insert_id;

            // Handle file uploads
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_tracking_measures_emp_evidence_' . $id . '_' . $cleanFilename;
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
                        // Insert into tb_tracking_measures_emp_evidence with sustainable_ID
                        $sqlEvidence = "INSERT INTO tb_tracking_measures_emp_evidence (emp_id, evidence_file_name, evidence_file_path, sdg_ID, indicator_ID, created_year, campus)
                                    VALUES (?, ?, ?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);
                        $stmtEvidence->bind_param("issiiss", $id, $uniqueFilename, $relativeFilePath, $sdg_ID, $indicator_id, $year, $campus);
                        $stmtEvidence->execute();
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                }
            }

            // Update tb_saved_indicators
            $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.3.2 Tracking access measures for employees'";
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
                $description = "Submitted data for SDG 5.3.2 - Proportion of women in middle management positions for year {$year}";
                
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
                    '5.3.2',
                    $conn
                );
            } catch (Exception $e) {
                error_log("Error logging activity: " . $e->getMessage());
            }
            
            echo json_encode(['status' => 'success', 'message' => 'Data submitted successfully']);
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            
            // Log the error message to a file
            error_log("Error: " . $e->getMessage(), 3, '/path/to/your/error.log'); // Change the path as needed
            
            // Return a more detailed error message
            echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
        }
    } else {
        // Handle the case where no files were uploaded or an empty file input
        error_log("No files uploaded or file upload error.", 3, '/path/to/your/error.log'); // Change the path as needed
        echo json_encode(['success' => false, 'message' => 'No files uploaded or file upload error.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}