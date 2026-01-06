<?php

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    $year = $_POST['year'] ?? "";

    $maleGrade1 = (int) ($_POST['male_grade_1'] ?? 0);
    $femaleGrade1 = (int) ($_POST['female_grade_1'] ?? 0);
    $totalGrade1 = $maleGrade1 + $femaleGrade1;

    $maleGrade2 = (int) ($_POST['male_grade_2'] ?? 0);
    $femaleGrade2 = (int) ($_POST['female_grade_2'] ?? 0);
    $totalGrade2 = $maleGrade2 + $femaleGrade2;

    $maleGrade3 = (int) ($_POST['male_grade_3'] ?? 0);
    $femaleGrade3 = (int) ($_POST['female_grade_3'] ?? 0);
    $totalGrade3 = $maleGrade3 + $femaleGrade3;

    $maleGrade4 = (int) ($_POST['male_grade_4'] ?? 0);
    $femaleGrade4 = (int) ($_POST['female_grade_4'] ?? 0);
    $totalGrade4 = $maleGrade4 + $femaleGrade4;

    $maleGrade5 = (int) ($_POST['male_grade_5'] ?? 0);
    $femaleGrade5 = (int) ($_POST['female_grade_5'] ?? 0);
    $totalGrade5 = $maleGrade5 + $femaleGrade5;

    $maleGrade6 = (int) ($_POST['male_grade_6'] ?? 0);
    $femaleGrade6 = (int) ($_POST['female_grade_6'] ?? 0);
    $totalGrade6 = $maleGrade6 + $femaleGrade6;

    $maleGrade7 = (int) ($_POST['male_grade_7'] ?? 0);
    $femaleGrade7 = (int) ($_POST['female_grade_7'] ?? 0);
    $totalGrade7 = $maleGrade7 + $femaleGrade7;

    $maleGrade8 = (int) ($_POST['male_grade_8'] ?? 0);
    $femaleGrade8 = (int) ($_POST['female_grade_8'] ?? 0);
    $totalGrade8 = $maleGrade8 + $femaleGrade8;

    $maleGrade9 = (int) ($_POST['male_grade_9'] ?? 0);
    $femaleGrade9 = (int) ($_POST['female_grade_9'] ?? 0);
    $totalGrade9 = $maleGrade9 + $femaleGrade9;

    $maleGrade10 = (int) ($_POST['male_grade_10'] ?? 0);
    $femaleGrade10 = (int) ($_POST['female_grade_10'] ?? 0);
    $totalGrade10 = $maleGrade10 + $femaleGrade10;

    $maleGrade11 = (int) ($_POST['male_grade_11'] ?? 0);
    $femaleGrade11 = (int) ($_POST['female_grade_11'] ?? 0);
    $totalGrade11 = $maleGrade11 + $femaleGrade11;

    $maleGrade12 = (int) ($_POST['male_grade_12'] ?? 0);
    $femaleGrade12 = (int) ($_POST['female_grade_12'] ?? 0);
    $totalGrade12 = $maleGrade12 + $femaleGrade12;

    $maleGrade13 = (int) ($_POST['male_grade_13'] ?? 0);
    $femaleGrade13 = (int) ($_POST['female_grade_13'] ?? 0);
    $totalGrade13 = $maleGrade13 + $femaleGrade13;

    $maleGrade14 = (int) ($_POST['male_grade_14'] ?? 0);
    $femaleGrade14 = (int) ($_POST['female_grade_14'] ?? 0);
    $totalGrade14 = $maleGrade14 + $femaleGrade14;

    $maleGrade15 = (int) ($_POST['male_grade_15'] ?? 0);
    $femaleGrade15 = (int) ($_POST['female_grade_15'] ?? 0);
    $totalGrade15 = $maleGrade15 + $femaleGrade15;

    $maleGrade16 = (int) ($_POST['male_grade_16'] ?? 0);
    $femaleGrade16 = (int) ($_POST['female_grade_16'] ?? 0);
    $totalGrade16 = $maleGrade16 + $femaleGrade16;

    $maleGrade17 = (int) ($_POST['male_grade_17'] ?? 0);
    $femaleGrade17 = (int) ($_POST['female_grade_17'] ?? 0);
    $totalGrade17 = $maleGrade17 + $femaleGrade17;

    $maleGrade18 = (int) ($_POST['male_grade_18'] ?? 0);
    $femaleGrade18 = (int) ($_POST['female_grade_18'] ?? 0);
    $totalGrade18 = $maleGrade18 + $femaleGrade18;

    $maleGrade19 = (int) ($_POST['male_grade_19'] ?? 0);
    $femaleGrade19 = (int) ($_POST['female_grade_19'] ?? 0);
    $totalGrade19 = $maleGrade19 + $femaleGrade19;

    $maleGrade20 = (int) ($_POST['male_grade_20'] ?? 0);
    $femaleGrade20 = (int) ($_POST['female_grade_20'] ?? 0);
    $totalGrade20 = $maleGrade20 + $femaleGrade20;

    $maleGrade21 = (int) ($_POST['male_grade_21'] ?? 0);
    $femaleGrade21 = (int) ($_POST['female_grade_21'] ?? 0);
    $totalGrade21 = $maleGrade21 + $femaleGrade21;

    $maleGrade22 = (int) ($_POST['male_grade_22'] ?? 0);
    $femaleGrade22 = (int) ($_POST['female_grade_22'] ?? 0);
    $totalGrade22 = $maleGrade22 + $femaleGrade22;

    $maleGrade23 = (int) ($_POST['male_grade_23'] ?? 0);
    $femaleGrade23 = (int) ($_POST['female_grade_23'] ?? 0);
    $totalGrade23 = $maleGrade23 + $femaleGrade23;

    $maleGrade24 = (int) ($_POST['male_grade_24'] ?? 0);
    $femaleGrade24 = (int) ($_POST['female_grade_24'] ?? 0);
    $totalGrade24 = $maleGrade24 + $femaleGrade24;

    $maleGrade25 = (int) ($_POST['male_grade_25'] ?? 0);
    $femaleGrade25 = (int) ($_POST['female_grade_25'] ?? 0);
    $totalGrade25 = $maleGrade25 + $femaleGrade25;

    $maleGrade26 = (int) ($_POST['male_grade_26'] ?? 0);
    $femaleGrade26 = (int) ($_POST['female_grade_26'] ?? 0);
    $totalGrade26 = $maleGrade26 + $femaleGrade26;

    $maleGrade27 = (int) ($_POST['male_grade_27'] ?? 0);
    $femaleGrade27 = (int) ($_POST['female_grade_27'] ?? 0);
    $totalGrade27 = $maleGrade27 + $femaleGrade27;

    $maleGrade28 = (int) ($_POST['male_grade_28'] ?? 0);
    $femaleGrade28 = (int) ($_POST['female_grade_28'] ?? 0);
    $totalGrade28 = $maleGrade28 + $femaleGrade28;

    $maleGrade29 = (int) ($_POST['male_grade_29'] ?? 0);
    $femaleGrade29 = (int) ($_POST['female_grade_29'] ?? 0);
    $totalGrade29 = $maleGrade29 + $femaleGrade29;

    $maleGrade30 = (int) ($_POST['male_grade_30'] ?? 0);
    $femaleGrade30 = (int) ($_POST['female_grade_30'] ?? 0);
    $totalGrade30 = $maleGrade30 + $femaleGrade30;

    $maleGrade31 = (int) ($_POST['male_grade_31'] ?? 0);
    $femaleGrade31 = (int) ($_POST['female_grade_31'] ?? 0);
    $totalGrade31 = $maleGrade31 + $femaleGrade31;

    $maleGrade32 = (int) ($_POST['male_grade_32'] ?? 0);
    $femaleGrade32 = (int) ($_POST['female_grade_32'] ?? 0);
    $totalGrade32 = $maleGrade32 + $femaleGrade32;

    $maleGrade33 = (int) ($_POST['male_grade_33'] ?? 0);
    $femaleGrade33 = (int) ($_POST['female_grade_33'] ?? 0);
    $totalGrade33 = $maleGrade33 + $femaleGrade33;

    // File upload handling
    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;
    $uploadDir = 'upload/sdg8_upload/'; // Set the relative directory
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations

    $office_role = $_SESSION['office_role'];

    $conn->begin_transaction();

    try {
        $sqlTrack = "INSERT INTO tb_track_pay_gender (
            male_grade1, female_grade1, total_grade1, 
            male_grade2, female_grade2, total_grade2, 
            male_grade3, female_grade3, total_grade3, 
            male_grade4, female_grade4, total_grade4, 
            male_grade5, female_grade5, total_grade5, 
            male_grade6, female_grade6, total_grade6, 
            male_grade7, female_grade7, total_grade7, 
            male_grade8, female_grade8, total_grade8, 
            male_grade9, female_grade9, total_grade9, 
            male_grade10, female_grade10, total_grade10, 
            male_grade11, female_grade11, total_grade11, 
            male_grade12, female_grade12, total_grade12, 
            male_grade13, female_grade13, total_grade13, 
            male_grade14, female_grade14, total_grade14, 
            male_grade15, female_grade15, total_grade15, 
            male_grade16, female_grade16, total_grade16, 
            male_grade17, female_grade17, total_grade17, 
            male_grade18, female_grade18, total_grade18, 
            male_grade19, female_grade19, total_grade19, 
            male_grade20, female_grade20, total_grade20, 
            male_grade21, female_grade21, total_grade21, 
            male_grade22, female_grade22, total_grade22, 
            male_grade23, female_grade23, total_grade23, 
            male_grade24, female_grade24, total_grade24, 
            male_grade25, female_grade25, total_grade25, 
            male_grade26, female_grade26, total_grade26, 
            male_grade27, female_grade27, total_grade27, 
            male_grade28, female_grade28, total_grade28, 
            male_grade29, female_grade29, total_grade29, 
            male_grade30, female_grade30, total_grade30, 
            male_grade31, female_grade31, total_grade31, 
            male_grade32, female_grade32, total_grade32, 
            male_grade33, female_grade33, total_grade33,
            created_year, campus
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )";
        $stmtTrack = $conn->prepare($sqlTrack);
        if (!$stmtTrack) {
            throw new Exception("Failed to prepare track statement: " . $conn->error);
        }
        $stmtTrack->bind_param(
            str_repeat('i', 99) . 'ss',
            $maleGrade1,
            $femaleGrade1,
            $totalGrade1,
            $maleGrade2,
            $femaleGrade2,
            $totalGrade2,
            $maleGrade3,
            $femaleGrade3,
            $totalGrade3,
            $maleGrade4,
            $femaleGrade4,
            $totalGrade4,
            $maleGrade5,
            $femaleGrade5,
            $totalGrade5,
            $maleGrade6,
            $femaleGrade6,
            $totalGrade6,
            $maleGrade7,
            $femaleGrade7,
            $totalGrade7,
            $maleGrade8,
            $femaleGrade8,
            $totalGrade8,
            $maleGrade9,
            $femaleGrade9,
            $totalGrade9,
            $maleGrade10,
            $femaleGrade10,
            $totalGrade10,
            $maleGrade11,
            $femaleGrade11,
            $totalGrade11,
            $maleGrade12,
            $femaleGrade12,
            $totalGrade12,
            $maleGrade13,
            $femaleGrade13,
            $totalGrade13,
            $maleGrade14,
            $femaleGrade14,
            $totalGrade14,
            $maleGrade15,
            $femaleGrade15,
            $totalGrade15,
            $maleGrade16,
            $femaleGrade16,
            $totalGrade16,
            $maleGrade17,
            $femaleGrade17,
            $totalGrade17,
            $maleGrade18,
            $femaleGrade18,
            $totalGrade18,
            $maleGrade19,
            $femaleGrade19,
            $totalGrade19,
            $maleGrade20,
            $femaleGrade20,
            $totalGrade20,
            $maleGrade21,
            $femaleGrade21,
            $totalGrade21,
            $maleGrade22,
            $femaleGrade22,
            $totalGrade22,
            $maleGrade23,
            $femaleGrade23,
            $totalGrade23,
            $maleGrade24,
            $femaleGrade24,
            $totalGrade24,
            $maleGrade25,
            $femaleGrade25,
            $totalGrade25,
            $maleGrade26,
            $femaleGrade26,
            $totalGrade26,
            $maleGrade27,
            $femaleGrade27,
            $totalGrade27,
            $maleGrade28,
            $femaleGrade28,
            $totalGrade28,
            $maleGrade29,
            $femaleGrade29,
            $totalGrade29,
            $maleGrade30,
            $femaleGrade30,
            $totalGrade30,
            $maleGrade31,
            $femaleGrade31,
            $totalGrade31,
            $maleGrade32,
            $femaleGrade32,
            $totalGrade32,
            $maleGrade33,
            $femaleGrade33,
            $totalGrade33,
            $year,
            $campus
        );
        if (!$stmtTrack->execute()) {
            throw new Exception("Error inserting into tb_track_pay_gender: " . $stmtTrack->error);
        }
        $track_id = $conn->insert_id;

        // Handle file uploads if they exist
        if ($uploadedFiles && isset($uploadedFiles['name'][0]) && $uploadedFiles['error'][0] !== UPLOAD_ERR_NO_FILE) {
            // Create directory if it doesn't exist
            if (!is_dir($absoluteUploadDir)) {
                if (!mkdir($absoluteUploadDir, 0755, true)) {
                    throw new Exception("Failed to create upload directory: $absoluteUploadDir");
                }
            }
            
            $sqlEvidence = "INSERT INTO tb_track_pay_gender_evidence (track_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtEvidence = $conn->prepare($sqlEvidence);
            if (!$stmtEvidence) {
                throw new Exception("Failed to prepare evidence statement: " . $conn->error);
            }

            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_track_pay_gender_evidence_{$track_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_track_pay_gender_evidence_{$track_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload file: $filename");
                    }

                    $stmtEvidence->bind_param("issss", $track_id, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting evidence file: " . $stmtEvidence->error);
                    }
                    // Debug: Log successful file save
                    error_log("Evidence file saved to database: $finalFilename");
                } else {
                    throw new Exception("Error uploading file {$filename}: " . $uploadedFiles['error'][$key]);
                }
            }
        }

        // Update office submission status
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '8.2.8 Tracking pay scale for gender equity'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        if (!$stmtUpdateOffice) {
            throw new Exception("Failed to prepare update office statement: " . $conn->error);
        }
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
            $desc = "Submitted data for SDG 8.2.8 - Tracking pay scale for gender equity for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '8', '8.2.8', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
        
        // Close statements
        if (isset($stmtTrack)) {
            $stmtTrack->close();
        }
        if (isset($stmtEvidence)) {
            $stmtEvidence->close();
        }
        if (isset($stmtUpdateOffice)) {
            $stmtUpdateOffice->close();
        }
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
        
        // Close statements
        if (isset($stmtTrack)) {
            $stmtTrack->close();
        }
        if (isset($stmtEvidence)) {
            $stmtEvidence->close();
        }
        if (isset($stmtUpdateOffice)) {
            $stmtUpdateOffice->close();
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}