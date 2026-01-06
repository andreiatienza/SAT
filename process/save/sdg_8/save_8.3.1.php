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
    
    // Insert main employee population record
    $sqlEmployee = "INSERT INTO tb_employee_population (male_employee, female_employee, total_employee, male_teach_staff, female_teach_staff, total_teach_staff, male_non_teach, female_non_teach, total_non_teach, created_year, campus) VALUES (0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?)";
    $stmtEmployee = $conn->prepare($sqlEmployee);
    if (!$stmtEmployee) {
        throw new Exception("Failed to prepare employee statement: " . $conn->error);
    }
    $stmtEmployee->bind_param("ss", $year, $campus);
    if (!$stmtEmployee->execute()) {
        throw new Exception("Error inserting into tb_employee_population: " . $stmtEmployee->error);
    }
    $employee_ID = $conn->insert_id;
    $stmtEmployee->close();
    
    // Handle file uploads if any
    if ($uploadedFiles && isset($uploadedFiles['name'][0]) && $uploadedFiles['error'][0] !== UPLOAD_ERR_NO_FILE) {
        foreach ($uploadedFiles['name'] as $key => $filename) {
            if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                $cleanFilename = basename($filename);
                $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                
                // Create unique filename
                $uniqueFilename = "tb_employee_population_evidence_{$employee_ID}_{$baseFilename}";
                $counter = 1;
                
                while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                    $uniqueFilename = "tb_employee_population_evidence_{$employee_ID}_{$baseFilename}_{$counter}";
                    $counter++;
                }
                
                $finalFilename = $uniqueFilename . '.' . $fileExtension;
                $relativeFilePath = $uploadDir . $finalFilename;
                $absoluteFilePath = $absoluteUploadDir . $finalFilename;
                
                if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                    throw new Exception("Failed to upload file: $filename");
                }
                
                // Insert evidence record
                $sqlEvidence = "INSERT INTO tb_employee_population_evidence (evidence_file_name, evidence_file_path, campus, created_year, sdg_ID, indicator_ID) VALUES (?, ?, ?, ?, ?, ?)";
                $stmtEvidence = $conn->prepare($sqlEvidence);
                if (!$stmtEvidence) {
                    throw new Exception("Failed to prepare evidence statement: " . $conn->error);
                }
                $sdg_id = 8;
                $indicator_id = '8.3.1';
                $stmtEvidence->bind_param("ssssis", $finalFilename, $relativeFilePath, $campus, $year, $sdg_id, $indicator_id);
                if (!$stmtEvidence->execute()) {
                    throw new Exception("Error inserting evidence file: " . $stmtEvidence->error);
                }
                $stmtEvidence->close();
            } else {
                throw new Exception("Error uploading file {$filename}: " . $uploadedFiles['error'][$key]);
            }
        }
    }
    
    // Update office submission status
    $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '8.3.1 Employee population'";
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
        $desc = "Submitted data for SDG 8.3.1 - Employee population for year {$year}";
        require_once __DIR__ . '/../../helpers/activity_logger.php';
        require_once __DIR__ . '/../../helpers/user_type_helper.php';
        logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '8', '8.3.1', $conn);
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