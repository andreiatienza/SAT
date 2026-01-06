<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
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
    // Convert empty strings to 0 for numeric fields
    $applicant_male = (int) ($_POST['applicant_male'] ?? 0);
    $applicant_female = (int) ($_POST['applicant_female'] ?? 0);
    $total_applicants = $applicant_male + $applicant_female;

    // Calculate the percentage of male and female applicants
    $percentage_male = $total_applicants > 0 ? ($applicant_male / $total_applicants) * 100 : 0;
    $percentage_female = $total_applicants > 0 ? ($applicant_female / $total_applicants) * 100 : 0;

    $admitted_male_applicants = (int) ($_POST['admitted_male_applicants'] ?? 0);
    $admitted_female_applicants = (int) ($_POST['admitted_female_applicants'] ?? 0);
    $total_admitted_applicants = $admitted_male_applicants + $admitted_female_applicants;

    // Calculate the percentage of admitted male and female applicants
    $percentage_admitted_male = $total_admitted_applicants > 0 ? ($admitted_male_applicants / $total_admitted_applicants) * 100 : 0;
    $percentage_admitted_female = $total_admitted_applicants > 0 ? ($admitted_female_applicants / $total_admitted_applicants) * 100 : 0;
    
    $year = $_POST['year'] ?? "";

    $program_select = $_POST['program_select'] ?? [];
    $enrolled_male = $_POST['enrolled_male'] ?? [];
    $enrolled_female = $_POST['enrolled_female'] ?? [];

    // Initialize total_enrollees to 0
    $total_enrollees = 0;
    
    $office_role = $_SESSION['office_role'];

    // File upload handling
    $uploadDir = 'upload/sdg5_upload/';
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
    $uploadedFiles = $_FILES['evidence'] ?? null;

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert into tb_tracking_measures
        $sqlQuery = "INSERT INTO tb_tracking_measures (total_collage_applicants, total_collage_male, total_collage_female, 
        percent_collage_female, percent_collage_male, total_admitted_collage, total_admitted_male, total_admitted_female, created_year, campus)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmtQuery = $conn->prepare($sqlQuery);
        if ($stmtQuery === false) {
            throw new Exception("Error preparing query: " . $conn->error);
        }
        
        $stmtQuery->bind_param(
            "iiiddiiiss",
            $total_applicants,
            $applicant_male,
            $applicant_female,
            $percentage_male,
            $percentage_female,
            $total_admitted_applicants,
            $admitted_male_applicants,
            $admitted_female_applicants,
            $year,
            $campus
        );

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_tracking_measures: " . $stmtQuery->error);
        }

        // Get the track_ID of the last inserted record
        $track_ID = $conn->insert_id;

        // Loop through the enrollee data
        if (!empty($program_select)) {
            for ($i = 0; $i < count($program_select); $i++) {
                $male_count = !empty($enrolled_male[$i]) ? (int)$enrolled_male[$i] : 0;
                $female_count = !empty($enrolled_female[$i]) ? (int)$enrolled_female[$i] : 0;
                $program = $program_select[$i];

                // Calculate total enrollees for this entry
                $entry_total_enrollees = $male_count + $female_count;

                // Accumulate the total enrollees
                $total_enrollees += $entry_total_enrollees;

                // Calculate percentages
                $percent_female_admitted = $entry_total_enrollees > 0 ? ($female_count / $entry_total_enrollees) * 100 : 0;
                $percent_male_admitted = $entry_total_enrollees > 0 ? ($male_count / $entry_total_enrollees) * 100 : 0;

                // Insert each enrollee detail
                $sqlEnrollees = "INSERT INTO tb_number_enrollees (track_ID, total_enrollees, total_male_enrollees, 
                total_female_enrollees, program, percent_female_admitted, percent_male_admitted, created_year, campus) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmtEnrollees = $conn->prepare($sqlEnrollees);
                if ($stmtEnrollees === false) {
                    throw new Exception("Error preparing enrollees query: " . $conn->error);
                }

                $stmtEnrollees->bind_param(
                    "iiiisddss",
                    $track_ID,
                    $entry_total_enrollees,
                    $male_count,
                    $female_count,
                    $program,
                    $percent_female_admitted,
                    $percent_male_admitted,
                    $year,
                    $campus
                );

                if (!$stmtEnrollees->execute()) {
                    throw new Exception("Error inserting into tb_number_enrollees: " . $stmtEnrollees->error);
                }
                
                $stmtEnrollees->close();
            }
        }

        // Handle file uploads only if files were actually uploaded
        if (isset($uploadedFiles) && is_array($uploadedFiles['name']) && !empty($uploadedFiles['name'][0])) {
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_tracking_measures_evidence_' . $track_ID . '_' . $cleanFilename;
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
                        // Insert into tb_tracking_measures_evidence
                        $indicator_id = 30;
                        $sqlEvidence = "INSERT INTO tb_tracking_measures_evidence (track_id, evidence_file_path, evidence_file_name, indicator_id, created_year, campus)
                                    VALUES (?, ?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);
                        $stmtEvidence->bind_param("ississ", $track_ID, $relativeFilePath, $uniqueFilename, $indicator_id, $year, $campus);

                        if (!$stmtEvidence->execute()) {
                            throw new Exception("Error inserting into tb_tracking_measures_evidence: " . $stmtEvidence->error);
                        }
                        $stmtEvidence->close();
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                }
            }
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.3.1 Tracking access measures for students'";
        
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
            $description = "Submitted data for SDG 5.3.1 - Proportion of women in senior positions for year {$year}";
            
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
                '5.3.1',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        echo json_encode(['status' => 'success', 'message' => 'Data submitted successfully!']);
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        error_log("Error in save_5.3.1.php: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'There was an error saving your data. Please try again.']);
    } finally {
        // Close all statements
        if (isset($stmtQuery)) $stmtQuery->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}