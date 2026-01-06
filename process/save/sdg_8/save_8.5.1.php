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
    
    // Initialize all variables with default values
    $male_permanent_employees = isset($_POST['male_permanent_employees']) ? (int)$_POST['male_permanent_employees'] : 0;
    $female_permanent_employees = isset($_POST['female_permanent_employees']) ? (int)$_POST['female_permanent_employees'] : 0;
    $total_permanent_employees = $male_permanent_employees + $female_permanent_employees;
    
    $male_temporary_employees = isset($_POST['male_temporary_employees']) ? (int)$_POST['male_temporary_employees'] : 0;
    $female_temporary_employees = isset($_POST['female_temporary_employees']) ? (int)$_POST['female_temporary_employees'] : 0;
    $total_temporary_employees = $male_temporary_employees + $female_temporary_employees;
    
    $male_casual_employees = isset($_POST['male_casual_employees']) ? (int)$_POST['male_casual_employees'] : 0;
    $female_casual_employees = isset($_POST['female_casual_employees']) ? (int)$_POST['female_casual_employees'] : 0;
    $total_casual_employees = $male_casual_employees + $female_casual_employees;
    
    $male_job_order_employees = isset($_POST['male_job_order_employees']) ? (int)$_POST['male_job_order_employees'] : 0;
    $female_job_order_employees = isset($_POST['female_job_order_employees']) ? (int)$_POST['female_job_order_employees'] : 0;
    $total_job_order_employees = $male_job_order_employees + $female_job_order_employees;
    
    $male_contract_of_service_employees = isset($_POST['male_contract_of_service_employees']) ? (int)$_POST['male_contract_of_service_employees'] : 0;
    $female_contract_of_service_employees = isset($_POST['female_contract_of_service_employees']) ? (int)$_POST['female_contract_of_service_employees'] : 0;
    $total_contract_of_service_employees = $male_contract_of_service_employees + $female_contract_of_service_employees;

    $total_non_permanent_employees = 
        $total_temporary_employees + 
        $total_casual_employees + 
        $total_job_order_employees + 
        $total_contract_of_service_employees;
    
    $male_non_permanent_employees_over_2_years = isset($_POST['male_non_permanent_employees_over_2_years']) ? (int)$_POST['male_non_permanent_employees_over_2_years'] : 0;
    $female_non_permanent_employees_over_2_years = isset($_POST['female_non_permanent_employees_over_2_years']) ? (int)$_POST['female_non_permanent_employees_over_2_years'] : 0;
    $total_non_permanent_employees_over_2_years = $male_non_permanent_employees_over_2_years + $female_non_permanent_employees_over_2_years;
    
    $percentage_non_permanent_employees_over_2_years = $total_non_permanent_employees > 0 ? ($total_non_permanent_employees_over_2_years / $total_non_permanent_employees) * 100 : 0;
    
    $male_teaching_staff_over_2_years = isset($_POST['male_teaching_staff_over_2_years']) ? (int)$_POST['male_teaching_staff_over_2_years'] : 0;
    $female_teaching_staff_over_2_years = isset($_POST['female_teaching_staff_over_2_years']) ? (int)$_POST['female_teaching_staff_over_2_years'] : 0;
    $total_teaching_staff_over_2_year = $male_teaching_staff_over_2_years + $female_teaching_staff_over_2_years;
    
    $percentage_teaching_staff_over_2_years = $total_non_permanent_employees > 0 ? ($total_teaching_staff_over_2_year / $total_non_permanent_employees) * 100 : 0;
    
    $male_non_teaching_staff_over_2_years = isset($_POST['male_non_teaching_staff_over_2_years']) ? (int)$_POST['male_non_teaching_staff_over_2_years'] : 0;
    $female_non_teaching_staff_over_2_years = isset($_POST['female_non_teaching_staff_over_2_years']) ? (int)$_POST['female_non_teaching_staff_over_2_years'] : 0;
    $total_non_teaching_staff_over_2_years = $male_non_teaching_staff_over_2_years + $female_non_teaching_staff_over_2_years;
    
    $percentage_non_teaching_staff_over_2_years = $total_non_permanent_employees > 0 ? ($total_non_teaching_staff_over_2_years / $total_non_permanent_employees) * 100 : 0;
    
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
    
    // Insert into tb_portion_employee_secure_contracts
    $sqlQuery = "INSERT INTO tb_portion_employee_secure_contracts 
                (total_perm_emp, male_perm_emp, female_perm_emp, total_temp_emp, male_temp_emp, female_temp_emp, total_casual_emp,
                male_casual_emp, female_casual_emp, total_job_emp, male_job_emp, female_job_emp, total_contr_emp, male_contr_emp,	
                female_contr_emp, total_non_perm, male_non_perm, female_non_perm, percent_non_perm, total_teach_staff, male_teach_staff,
                female_teach_staff, percent_teach_staff, total_non_teach, male_non_teach, female_non_teach, percent_non_teach, created_year, campus) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmtQuery = $conn->prepare($sqlQuery);
    if (!$stmtQuery) {
        throw new Exception("Failed to prepare statement: " . $conn->error);
    }

    $stmtQuery->bind_param(
        "iiiiiiiiiiiiiiiiiidiiidiiidss",
        $total_permanent_employees,
        $male_permanent_employees,
        $female_permanent_employees,
        $total_temporary_employees,
        $male_temporary_employees,
        $female_temporary_employees,
        $total_casual_employees,
        $male_casual_employees,
        $female_casual_employees,
        $total_job_order_employees,
        $male_job_order_employees,
        $female_job_order_employees,
        $total_contract_of_service_employees,
        $male_contract_of_service_employees,
        $female_contract_of_service_employees,
        $total_non_permanent_employees_over_2_years,
        $male_non_permanent_employees_over_2_years,
        $female_non_permanent_employees_over_2_years,
        $percentage_non_permanent_employees_over_2_years,
        $total_teaching_staff_over_2_year,
        $male_teaching_staff_over_2_years,
        $female_teaching_staff_over_2_years,
        $percentage_teaching_staff_over_2_years,
        $total_non_teaching_staff_over_2_years,
        $male_non_teaching_staff_over_2_years,
        $female_non_teaching_staff_over_2_years,
        $percentage_non_teaching_staff_over_2_years,
        $year, $campus
    );

    if (!$stmtQuery->execute()) {
        throw new Exception("Error inserting into tb_portion_employee_secure_contracts: " . $stmtQuery->error);
    }
    $contracts_evi_id = $conn->insert_id;
    $stmtQuery->close();
    
    // Handle file uploads if any
    if ($uploadedFiles && isset($uploadedFiles['name'][0]) && $uploadedFiles['error'][0] !== UPLOAD_ERR_NO_FILE) {
        foreach ($uploadedFiles['name'] as $key => $filename) {
            if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                $cleanFilename = basename($filename);
                $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                
                // Create unique filename
                $uniqueFilename = "tb_portion_emp_secure_contracts_evidence_{$contracts_evi_id}_{$baseFilename}";
                $counter = 1;
                
                while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                    $uniqueFilename = "tb_portion_emp_secure_contracts_evidence_{$contracts_evi_id}_{$baseFilename}_{$counter}";
                    $counter++;
                }
                
                $finalFilename = $uniqueFilename . '.' . $fileExtension;
                $relativeFilePath = $uploadDir . $finalFilename;
                $absoluteFilePath = $absoluteUploadDir . $finalFilename;
                
                if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                    throw new Exception("Failed to upload file: $filename");
                }
                
                // Insert evidence record
                $sqlEvidence = "INSERT INTO tb_portion_emp_secure_contracts_evidence (secure_contracts_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                $stmtEvidence = $conn->prepare($sqlEvidence);
                if (!$stmtEvidence) {
                    throw new Exception("Failed to prepare evidence statement: " . $conn->error);
                }
                $stmtEvidence->bind_param("issss", $contracts_evi_id, $finalFilename, $relativeFilePath, $year, $campus);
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
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '8.5.1 Proportion of employees with secure contracts'";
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
        $desc = "Submitted data for SDG 8.5.1 - Proportion of employees with secure contracts for year {$year}";
        logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '8', '8.5.1', $conn);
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