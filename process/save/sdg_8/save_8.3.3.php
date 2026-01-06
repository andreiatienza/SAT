<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Define a custom log file (ensure the directory exists)
$logFile = __DIR__ . "/../../logs/errors.log";
ini_set("log_errors", 1);
ini_set("error_log", $logFile);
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

    $expenditureMonth = $_POST['expenditure_per_capita_month'] ?? 0;
    $expenditureAnnum = $_POST['expenditure_per_capita_annum'] ?? 0;

    $office_role = $_SESSION['office_role'];

    $conn->begin_transaction();

    try {
        $sqlExpenditure = "INSERT INTO tb_campus_expenditure_employee (campus_expenditure_monthly, campus_expenditure_annually, created_year, campus) VALUES (?, ?, ?, ?)";
        $stmtExpenditure = $conn->prepare($sqlExpenditure);
        $stmtExpenditure->bind_param('iiss', $expenditureMonth, $expenditureAnnum, $year, $campus);
        $stmtExpenditure->execute();

        $updateOffice = "UPDATE tb_saved_indicators ts
        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
        SET ts.isSubmitted = 1
        WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '8.3.3 Campus expenditure per employee'";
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
            $desc = "Submitted data for SDG 8.3.3 - Campus expenditure per employee for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '8', '8.3.3', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(['status' => 'success', 'message' => 'Data submitted successfully!']);
    } catch (Exception $e) {
        $conn->rollback();
        
        // Log error details
        error_log("[ERROR] " . $e->getMessage() . " | File: " . $e->getFile() . " | Line: " . $e->getLine() . "\n", 3, $logFile);
        
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    } finally {
        if (isset($stmtExpenditure)) $stmtExpenditure->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}