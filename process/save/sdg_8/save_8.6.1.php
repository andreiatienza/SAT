<?php
// Disable error reporting to prevent HTML error output
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
session_start();

// Check if user is authorized
if (!isset($_SESSION['office_role']) || !isset($_SESSION['campus'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    // Include database connection
    require_once __DIR__ . '/../../server/conn.php';
    require_once __DIR__ . '/../../helpers/activity_logger.php';
    require_once __DIR__ . '/../../helpers/user_type_helper.php';
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $campus = $_SESSION['campus'];
    $office_role = $_SESSION['office_role'];
    $year = $_POST['year'] ?? "";
    
    // Validate year
    if (empty($year)) {
        throw new Exception('Year is required');
    }
    
    $total_ppa = $_POST['total_extension_ppas'] ?? 0;
    $ppa_title = $_POST['ppa_title'] ?? [];
    $ppa_description = $_POST['ppa_description'] ?? [];
    $total_cost = $_POST['total_cost'] ?? [];
    $fund_source = $_POST['fund_source'] ?? [];
    
    $total_points = $total_ppa > 0 ? min(25, $total_ppa / 10) : 0;
    $sdg_id = 8;
    $indicator_id = 54;
    $subindicator = '8.6.1';
    
    // File upload handling
    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;
    $uploadDir = 'upload/sdg8_upload/';
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;
    
    // Create upload directory if it doesn't exist
    if (!is_dir($absoluteUploadDir)) {
        if (!mkdir($absoluteUploadDir, 0755, true)) {
            throw new Exception('Failed to create upload directory');
        }
    }
    
    $conn->begin_transaction();
    
    // Insert main PPA contents record
    $sqlCount = "INSERT INTO tb_ppa_contents (total_extension_ppas_community_employment, total_points, sdg_ID, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?, ?)";
    $stmtCount = $conn->prepare($sqlCount);
    if (!$stmtCount) {
        throw new Exception("Failed to prepare count statement: " . $conn->error);
    }
    $stmtCount->bind_param("idisss", $total_ppa, $total_points, $sdg_id, $year, $subindicator, $campus);
    if (!$stmtCount->execute()) {
        throw new Exception("Error inserting into tb_ppa_contents: " . $stmtCount->error);
    }
    $ppa_contents_ID = $conn->insert_id;
    $stmtCount->close();
    
    // Insert PPA details if any
    if (!empty($ppa_title)) {
        $sqlPPA = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtPPA = $conn->prepare($sqlPPA);
        if (!$stmtPPA) {
            throw new Exception("Failed to prepare PPA statement: " . $conn->error);
        }

        foreach ($ppa_title as $index => $ppaTitle) {
            $ppaDesc = $ppa_description[$index] ?? '';
            $totalCost = $total_cost[$index] ?? '';
            $fundSource = $fund_source[$index] ?? '';
            $stmtPPA->bind_param("isssssss", $ppa_contents_ID, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $subindicator, $campus);
            if (!$stmtPPA->execute()) {
                throw new Exception("Error inserting PPA details: " . $stmtPPA->error);
            }
        }
        $stmtPPA->close();
    }
    
    // Handle file uploads if any
    if ($uploadedFiles && isset($uploadedFiles['name'][0]) && $uploadedFiles['error'][0] !== UPLOAD_ERR_NO_FILE) {
        foreach ($uploadedFiles['name'] as $key => $filename) {
            if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                $cleanFilename = basename($filename);
                $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                
                // Create unique filename
                $uniqueFilename = "tb_extension_ppa_evidence_{$ppa_contents_ID}_{$baseFilename}";
                $counter = 1;
                
                while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                    $uniqueFilename = "tb_extension_ppa_evidence_{$ppa_contents_ID}_{$baseFilename}_{$counter}";
                    $counter++;
                }
                
                $finalFilename = $uniqueFilename . '.' . $fileExtension;
                $relativeFilePath = $uploadDir . $finalFilename;
                $absoluteFilePath = $absoluteUploadDir . $finalFilename;
                
                if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                    throw new Exception("Failed to upload file: $filename");
                }
                
                // Insert evidence record
                $sqlEvidence = "INSERT INTO tb_extension_ppa_evidence (ppa_contents_ID, evidence_file_name, evidence_file_path, sdg_ID, indicator_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmtEvidence = $conn->prepare($sqlEvidence);
                if (!$stmtEvidence) {
                    throw new Exception("Failed to prepare evidence statement: " . $conn->error);
                }
                $stmtEvidence->bind_param("issiiss", $ppa_contents_ID, $finalFilename, $relativeFilePath, $sdg_id, $indicator_id, $year, $campus);
                if (!$stmtEvidence->execute()) {
                    throw new Exception("Error inserting evidence file: " . $stmtEvidence->error);
                }
                $stmtEvidence->close();
            } else {
                throw new Exception("Error uploading file {$filename}: " . $uploadedFiles['error'][$key]);
            }
        }
    }
    
    // Update indicator points
    $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
    $stmtCheck = $conn->prepare($checkIndicator);
    if (!$stmtCheck) {
        throw new Exception("Failed to prepare check statement: " . $conn->error);
    }
    $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
    $stmtCheck->execute();
    $stmtCheck->store_result();

    if ($stmtCheck->num_rows > 0) {
        // Update points
        $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
        $stmtPoints = $conn->prepare($updatePoints);
        if (!$stmtPoints) {
            throw new Exception("Failed to prepare update points statement: " . $conn->error);
        }
        $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
    } else {
        // Insert new points record
        $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtPoints = $conn->prepare($insertPoints);
        if (!$stmtPoints) {
            throw new Exception("Failed to prepare insert points statement: " . $conn->error);
        }
        $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
    }

    if (!$stmtPoints->execute()) {
        throw new Exception("Error updating/inserting indicator points: " . $stmtPoints->error);
    }
    $stmtPoints->close();
    $stmtCheck->close();
    
    // Update office submission status
    $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '8.6.1 Community employment'";
    $stmtUpdateOffice = $conn->prepare($updateOffice);
    if (!$stmtUpdateOffice) {
        throw new Exception("Failed to prepare update office statement: " . $conn->error);
    }
    $stmtUpdateOffice->bind_param("ss", $office_role, $campus);
    if (!$stmtUpdateOffice->execute()) {
        throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
    }
    $stmtUpdateOffice->close();
    
    $conn->commit();
    
    // Log the activity
    try {
        $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
        $user_name = $_SESSION['name'] ?? 'Unknown User';
        $user_type = 'Office';
        $office_name = $office_role;
        $desc = "Submitted data for SDG 8.6.1 - Community employment for year {$year}";
        logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '8', '8.6.1', $conn);
    } catch (Exception $e) {
        error_log('Error logging activity: ' . $e->getMessage());
    }
    echo json_encode(['success' => true, 'message' => 'Data submitted successfully!']);
    
} catch (Exception $e) {
    if (isset($conn) && $conn->connect_errno === 0) {
        $conn->rollback();
    }
    echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>