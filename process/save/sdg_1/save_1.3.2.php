<?php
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
    $year = $_POST['year'] ?? "";
    $admit_low_studs = $_POST['campus_target_low_income_graduation'] ?? 0;
    $admit_program = $_POST['admitted_students_program'] ?? [];
    $total_admit_male = $_POST['total_admitted_students_male'] ?? [];
    $total_admit_female = $_POST['total_admitted_students_female'] ?? [];
    $male_low_income = (int) ($_POST['male_low_income'] ?? 0);
    $female_low_income = (int) ($_POST['female_low_income'] ?? 0);
    
    $total_low_income_stud = $male_low_income + $female_low_income;

    $office_role = $_SESSION['office_role'];
    $sdg_id = 1;

    // Calculate total points based on the admission target
    $totalPoints = ($admit_low_studs >= 80) ? 5 : 0;

    $conn->begin_transaction();

    try {
        // Insert into tb_admission_target_stud
        $sqlCount = "INSERT INTO tb_admission_target_stud (campus_admission_low_income_studs, total_male_low_income, total_female_low_income, total_low_income_stud, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);

        if ($stmtCount === false) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        $stmtCount->bind_param("diiidiss", $admit_low_studs, $male_low_income, $female_low_income, $total_low_income_stud, $totalPoints, $sdg_id, $year, $campus);
        if (!$stmtCount->execute()) {
            throw new Exception("Error inserting into tb_admission_target_stud: " . $stmtCount->error);
        }

        $admission_stud_ID = $conn->insert_id;
        if (!$admission_stud_ID) {
            throw new Exception("Failed to retrieve admission_stud_ID after insert.");
        }

        // Insert into tb_program_details
        $sqlProgram = "INSERT INTO tb_admission_program (admit_id, program, total_graduates, total_male_graduates, total_female_graduates, campus, created_year) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtProgram = $conn->prepare($sqlProgram);

        if ($stmtProgram === false) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        foreach ($admit_program as $index => $admitProgram) {
            $totalMale = $total_admit_male[$index];
            $totalFemale = $total_admit_female[$index];
            $totalAdmit = $totalMale + $totalFemale;

            $stmtProgram->bind_param("isiiiss", $admission_stud_ID, $admitProgram, $totalAdmit, $totalMale, $totalFemale, $campus, $year);

            if (!$stmtProgram->execute()) {
                throw new Exception("Error inserting into tb_program_details for entry $index: " . $stmtProgram->error);
            }
        }

        // Handle file uploads if present
        if (!empty($_FILES['evidence']['name'][0])) {
            $uploadDir = 'upload/sdg1_upload/';
            $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
            $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_evidence_admission_studs_' . $admission_stud_ID . '_' . $cleanFilename;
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
                        $sqlEvidence = "INSERT INTO tb_evidence_admission_studs (admission_stud_ID, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);

                        if ($stmtEvidence === false) {
                            throw new Exception("Prepare failed: " . $conn->error);
                        }

                        $stmtEvidence->bind_param("issss", $admission_stud_ID, $uniqueFilename, $relativeFilePath, $year, $campus);

                        if (!$stmtEvidence->execute()) {
                            throw new Exception("Error inserting into tb_evidence_admission_studs: " . $stmtEvidence->error);
                        }
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                } else {
                    throw new Exception("File upload error for file: " . $filename . " Error code: " . $uploadedFiles['error'][$key]);
                }
            }
        }

        // Check if a record exists in tb_indicator_points
        $indicator_id = 15;
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("iiis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update points
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiis", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert new record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiis", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
                        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                        SET ts.isSubmitted = 1
                        WHERE tso.saved_offices = ? AND tso.campus = ?
                        AND ts.saved_indicators = '1.3.2 Graduation/completion targets of low-income students'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);
        $stmtUpdateOffice->execute();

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
            $description = "Submitted data for SDG 1.3.2 - Graduation/completion targets of low-income students for year {$year}";
            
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
                '1.3.2',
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
        if (isset($stmtCount)) $stmtCount->close();
        if (isset($stmtProgram)) $stmtProgram->close();
        if (isset($stmtEvidence)) $stmtEvidence->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
    }
} else {
    echo json_encode(["success" => false, "message" => "POST request method required!"]);
}
