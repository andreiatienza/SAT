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
    $agreement = $_POST['promote_agreement'];
    $total_ppa = $_POST['total_renewable_ppas'];
    $year = $_POST['year'] ?? "";

    $ppa_title = $_POST['ppa_title'];
    $ppa_description = $_POST['ppa_description'];
    $total_cost = $_POST['total_cost'];
    $fund_source = $_POST['fund_source'];

    $uploadedFiles = $_FILES['evidence'];

    $office_role = $_SESSION['office_role'];

    $total_points = min(5, $total_ppa / 2);
    $sdg_id = 7;

    $uploadDir = 'upload/sdg7_upload/'; // Relative directory for database
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir; // Absolute directory for file operations

    $conn->begin_transaction();

    try {
        $sqlCount = "INSERT INTO tb_renewable_pledge (engagement_activities, total_ppa, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);
        if (!$stmtCount) {
            throw new Exception("Failed to prepare count statement: " . $conn->error);
        }
        $stmtCount->bind_param("sidiss", $agreement, $total_ppa, $total_points, $sdg_id, $year, $campus);
        if (!$stmtCount->execute()) {
            throw new Exception("Error inserting into tb_renewable_pledge: " . $stmtCount->error);
        }
        $renewable_id = $conn->insert_id;

        $sqlPPA = "INSERT INTO tb_renewable_pledge_content (renewable_id, ppa_title, short_decsription, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtPPA = $conn->prepare($sqlPPA);
        if (!$stmtPPA) {
            throw new Exception("Failed to prepare PPA statement: " . $conn->error);
        }

        foreach ($ppa_title as $index => $ppaTitle) {
            $ppaDesc = $ppa_description[$index];
            $totalCost = $total_cost[$index];
            $fundSource = $fund_source[$index];
            $stmtPPA->bind_param("issssss", $renewable_id, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);
            if (!$stmtPPA->execute()) {
                throw new Exception("Error inserting into tb_renewable_pledge_content: " . $stmtPPA->error);
            }
        }
        $stmtPPA->close();

        // Handle file uploads if they exist
        if (!empty($_FILES['evidence']['name'][0])) {
            foreach ($_FILES['evidence']['name'] as $key => $filename) {
                if ($_FILES['evidence']['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_renewable_pledge_evidence_{$renewable_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_renewable_pledge_evidence_{$renewable_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($_FILES['evidence']['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload file: $filename");
                    }

                    $sqlEvidence = "INSERT INTO tb_renewable_pledge_evidence (renewable_id, evidence_file_name, evidence_file_path, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    if (!$stmtEvidence) {
                        throw new Exception("Failed to prepare evidence statement: " . $conn->error);
                    }
                    $stmtEvidence->bind_param("ississ", $renewable_id, $finalFilename, $relativeFilePath, $sdg_id, $year, $campus);
                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting evidence file: " . $stmtEvidence->error);
                    }
                    $stmtEvidence->close();
                } else {
                    throw new Exception("Error uploading file {$filename}: " . $_FILES['evidence']['error'][$key]);
                }
            }
        }

        $indicator_id = 47;

        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
        } else {
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
        }

        $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '7.4.2 100% renewable energy pledge'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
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
            $desc = "Submitted data for SDG 7.4.2 - 100% renewable energy pledge for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '7', '7.4.2', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}