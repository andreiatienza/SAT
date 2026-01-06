<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
header('Content-Type: application/json');

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    $office_role = $_SESSION['office_role'];
    
    // Get data from POST with default values
    $year = $_POST['year'] ?? '';
    
    // Initialize these variables from calculated values instead of POST
    $percent_take = 0;
    $percent_acquire = 0; 
    $percent_failed = 0;

    // Ensure these are arrays with default empty arrays
    $male_graduates = isset($_POST['male_graduates']) ? array_map('intval', $_POST['male_graduates']) : [];
    $female_graduates = isset($_POST['female_graduates']) ? array_map('intval', $_POST['female_graduates']) : [];
    $program = $_POST['program'] ?? [];

    $male_taking = isset($_POST['male_taking']) ? array_map('intval', $_POST['male_taking']) : [];
    $female_taking = isset($_POST['female_taking']) ? array_map('intval', $_POST['female_taking']) : [];
    $taked_program = $_POST['taked_program'] ?? [];

    $male_acquiring = isset($_POST['male_acquiring']) ? array_map('intval', $_POST['male_acquiring']) : [];
    $female_acquiring = isset($_POST['female_acquiring']) ? array_map('intval', $_POST['female_acquiring']) : [];
    $acquiring_program = $_POST['acquiring_program'] ?? [];

    $male_failing = isset($_POST['male_failing']) ? array_map('intval', $_POST['male_failing']) : [];
    $female_failing = isset($_POST['female_failing']) ? array_map('intval', $_POST['female_failing']) : [];
    $failing_program = $_POST['failing_program'] ?? [];

    // Pre-calculate totals for each category in arrays
    $totalEligdeGrads = [];
    foreach ($male_graduates as $index => $maleCount) {
        $femaleCount = isset($female_graduates[$index]) ? $female_graduates[$index] : 0;
        $totalEligdeGrads[$index] = $maleCount + $femaleCount;
    }

    $totalTakingGrads = [];
    foreach ($male_taking as $index => $maleCount) {
        $femaleCount = isset($female_taking[$index]) ? $female_taking[$index] : 0;
        $totalTakingGrads[$index] = $maleCount + $femaleCount;
    }

    $totalAcquireGrads = [];
    foreach ($male_acquiring as $index => $maleCount) {
        $femaleCount = isset($female_acquiring[$index]) ? $female_acquiring[$index] : 0;
        $totalAcquireGrads[$index] = $maleCount + $femaleCount;
    }

    $totalFailedGrads = [];
    foreach ($male_failing as $index => $maleCount) {
        $femaleCount = isset($female_failing[$index]) ? $female_failing[$index] : 0;
        $totalFailedGrads[$index] = $maleCount + $femaleCount;
    }

    // Compute total graduates
    $total_graduates = 
        array_sum($totalEligdeGrads) + 
        array_sum($totalTakingGrads) + 
        array_sum($totalAcquireGrads) + 
        array_sum($totalFailedGrads);

    // Avoid division by zero
    $percent_eligible = $total_graduates > 0 ? (array_sum($totalEligdeGrads) / $total_graduates) * 100 : 0;
    $percent_take = $total_graduates > 0 ? (array_sum($totalTakingGrads) / $total_graduates) * 100 : 0;
    $percent_acquire = $total_graduates > 0 ? (array_sum($totalAcquireGrads) / $total_graduates) * 100 : 0;
    $percent_failed = $total_graduates > 0 ? (array_sum($totalFailedGrads) / $total_graduates) * 100 : 0;

    // File upload handling
    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

    // Calculate points - simplified
    $totalPoints = 0;
    if (array_sum((array)$male_acquiring) > 0 || array_sum((array)$female_acquiring) > 0) {
        $totalPoints = 20;
    }

    if ($uploadedFiles) {
        $uploadDir = 'upload/sdg4_upload/';
        $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

        // Create directory if it doesn't exist
        if (!is_dir($absoluteUploadDir)) {
            mkdir($absoluteUploadDir, 0755, true);
        }

        $conn->begin_transaction();

        try {
            $sqlPoints = "INSERT INTO tb_grad_pts (percent_eligible, percent_took_exam, percent_acquire_exam, percent_failed_exam, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($sqlPoints);
            $stmtPoints->bind_param("dddddss", $percent_eligible, $percent_take, $percent_acquire, $percent_failed, $totalPoints, $year, $campus);
            $stmtPoints->execute();
            $stmtPoints->close();

            // Handle eligible graduates
            $sqlElidgeGrads = "INSERT INTO tb_eligible_grads_programs (male_grads, female_grads, total_grads, program, created_year, campus)
                              VALUES (?, ?, ?, ?, ?, ?)";
            $stmtElidge = $conn->prepare($sqlElidgeGrads);

            foreach ($male_graduates as $index => $maleGrads) {
                $femaleGrads = isset($female_graduates[$index]) ? $female_graduates[$index] : 0;
                $totalElidge = isset($totalEligdeGrads[$index]) ? $totalEligdeGrads[$index] : ($maleGrads + $femaleGrads);
                $elidgeProgram = isset($program[$index]) ? $program[$index] : '';
                
                $stmtElidge->bind_param("iiisss", $maleGrads, $femaleGrads, $totalElidge, $elidgeProgram, $year, $campus);
                $stmtElidge->execute();
            }
            $stmtElidge->close();

            // Handle taking graduates
            $sqlTake = "INSERT INTO tb_take_grads_programs (male_grads, female_grads, total_grads, program, created_year, campus)
                        VALUES (?, ?, ?, ?, ?, ?)";
            $stmtTake = $conn->prepare($sqlTake);

            foreach ($male_taking as $index => $maleGrads) {
                $femaleGrads = isset($female_taking[$index]) ? $female_taking[$index] : 0;
                $totalTake = isset($totalTakingGrads[$index]) ? $totalTakingGrads[$index] : ($maleGrads + $femaleGrads);
                $takeProgram = isset($taked_program[$index]) ? $taked_program[$index] : '';
                
                $stmtTake->bind_param("iiisss", $maleGrads, $femaleGrads, $totalTake, $takeProgram, $year, $campus);
                $stmtTake->execute();
            }
            $stmtTake->close();

            // Handle acquiring graduates - fixed from the original code
            $sqlAcquire = "INSERT INTO tb_acquire_grads_programs (male_grads, female_grads, total_grads, program, created_year, campus)
                           VALUES (?, ?, ?, ?, ?, ?)";
            $stmtAcquire = $conn->prepare($sqlAcquire);

            foreach ($male_acquiring as $index => $maleGrads) {
                $femaleGrads = isset($female_acquiring[$index]) ? $female_acquiring[$index] : 0;
                $totalAcquire = isset($totalAcquireGrads[$index]) ? $totalAcquireGrads[$index] : ($maleGrads + $femaleGrads);
                $acquireProgram = isset($acquiring_program[$index]) ? $acquiring_program[$index] : '';
                
                $stmtAcquire->bind_param("iiisss", $maleGrads, $femaleGrads, $totalAcquire, $acquireProgram, $year, $campus);
                $stmtAcquire->execute();
            }
            $stmtAcquire->close();

            // Handle failing graduates - fixed from the original code
            $sqlFail = "INSERT INTO tb_failed_grads_programs (male_grads, female_grads, total_grads, program, created_year, campus)
                        VALUES (?, ?, ?, ?, ?, ?)";
            $stmtFail = $conn->prepare($sqlFail);

            foreach ($male_failing as $index => $maleGrads) {
                $femaleGrads = isset($female_failing[$index]) ? $female_failing[$index] : 0;
                $totalFail = isset($totalFailedGrads[$index]) ? $totalFailedGrads[$index] : ($maleGrads + $femaleGrads);
                $failProgram = isset($failing_program[$index]) ? $failing_program[$index] : '';
                
                $stmtFail->bind_param("iiisss", $maleGrads, $femaleGrads, $totalFail, $failProgram, $year, $campus);
                $stmtFail->execute();
            }
            $stmtFail->close();

            // Handle file uploads
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_grads_evidence_' . $year . '_' . $cleanFilename;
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

                    move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath);

                    $sqlEvidence = "INSERT INTO tb_grads_evidence (evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    $stmtEvidence->bind_param("ssss", $uniqueFilename, $relativeFilePath, $year, $campus);
                    $stmtEvidence->execute();
                    $stmtEvidence->close();
                }
            }

            $sdg_id = 4;
            $indicator_id = 25;
            
            // Check if a record exists in tb_indicator_points
            $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
            $stmtCheck = $conn->prepare($checkIndicator);
            if (!$stmtCheck) {
                throw new Exception("Failed to prepare check statement: " . $conn->error);
            }
            
            $stmtCheck->bind_param("isss", $indicator_id, $year, $sdg_id, $campus);
            if (!$stmtCheck->execute()) {
                throw new Exception("Failed to execute check statement: " . $stmtCheck->error);
            }
            
            $stmtCheck->store_result();
            $rowExists = $stmtCheck->num_rows > 0;
            $stmtCheck->close();

            if ($rowExists) {
                $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
                $stmtUpdatePoints = $conn->prepare($updatePoints);
                $stmtUpdatePoints->bind_param("disss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
                $stmtUpdatePoints->execute();
                $stmtUpdatePoints->close();
            } else {
                $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                $stmtInsertPoints = $conn->prepare($insertPoints);
                $stmtInsertPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
                $stmtInsertPoints->execute();
                $stmtInsertPoints->close();
            }

            $updateOffice = "UPDATE tb_saved_indicators ts
                             LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                             SET ts.isSubmitted = 1
                             WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '4.2.1 Proportion of graduates with relevant qualifications in each respective field'";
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
                $description = "Submitted data for SDG 4.2.1 - Proportion of graduates with relevant qualifications in each respective field for year {$year}";
                
                // Log the activity
                logActivity(
                    $user_id,
                    $user_name,
                    $user_type,
                    $campus,
                    $office_name,
                    'answer_sdg',
                    $description,
                    '4',
                    '4.2.1',
                    $conn
                );
            } catch (Exception $e) {
                error_log("Error logging activity: " . $e->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'Data submitted successfully!']);
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error in save_4.2.1.php: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
            exit();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No files uploaded or file upload error.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}