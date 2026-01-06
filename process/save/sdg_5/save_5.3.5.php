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
    $year = $_POST['year'] ?? "";

    $total_ppas = $_POST['total_women_entry'] ?? 0;

    $ppa_title = $_POST['ppa_title'] ?? [];
    $ppa_description = $_POST['ppa_description'] ?? [];
    $total_cost = $_POST['total_cost'] ?? [];
    $fund_source = $_POST['fund_source'] ?? [];
    
    $formula = $total_ppas / 2;
    $totalPoints = 0;
    $totalPoints = min($formula, 4);

    $indicator_id = 30;
    $office_role = $_SESSION['office_role'];

    // File upload handling
    $uploadDir = 'upload/sdg5_upload/';
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

    // Check if there are files uploaded
    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;

    $conn->begin_transaction();

    try {
        $sqlPointing = "INSERT INTO tb_women_app_under_subject_pts (total_ppa, total_points, created_year, campus) VALUES (?, ?, ?, ?)";
        $stmtPointing = $conn->prepare($sqlPointing);
        $stmtPointing->bind_param("idss", $total_ppas, $totalPoints, $year, $campus);
        $stmtPointing->execute();
        
        $women_id = $conn->insert_id;
        
        // Handle file uploads only if files are provided
        if ($uploadedFiles) {
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    // Add unique identifier to filename
                    $baseUniqueFilename = 'tb_women_app_under_subject_evidence_' . $women_id . '_' . $cleanFilename;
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
                        $sqlEvidence = "INSERT INTO tb_women_app_under_subject_evidence (woman_app_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                        $stmtEvidence = $conn->prepare($sqlEvidence);
                        $stmtEvidence->bind_param("issss", $women_id, $uniqueFilename, $relativeFilePath, $year, $campus);
                        $stmtEvidence->execute();
                    } else {
                        throw new Exception("Failed to move uploaded file: " . $filename);
                    }
                }
            }
        }

        // Insert into tb_women_app_under_subject_ppa
        $sqlProgram = "INSERT INTO tb_women_app_under_subject_ppa (woman_app_id, ppa_title, ppa_desc, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtProgram = $conn->prepare($sqlProgram);

        foreach ($ppa_title as $index => $ppaTitle) {
            $ppaDesc = $ppa_description[$index];
            $totalCost = $total_cost[$index];
            $fundSource = $fund_source[$index];

            $stmtProgram->bind_param("issssss", $women_id, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);
            $stmtProgram->execute();
        }
        
        $indicator_id = 30;
        $sdg_id = 5;
        // Check if indicator points record exists
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update points
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert points
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
        }
        $stmtPoints->execute();

        // Update tb_saved_indicators
        $indicator_name_like = "5.3.5%";
        $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators LIKE ?";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("sss", $office_role, $campus, $indicator_name_like);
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
            $description = "Submitted data for SDG 5.3.5 - Women's applications under subject areas for year {$year}";
            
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
                '5.3.5',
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
        if (isset($stmtEvidence)) $stmtEvidence->close();
        if (isset($stmtProgram)) $stmtProgram->close();
        if (isset($stmtPointing)) $stmtPointing->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'POST request method required!']);
}