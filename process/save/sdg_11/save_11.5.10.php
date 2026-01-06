<?php

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    // Capture the data from the POST request
    $total_policy = $_POST['total_policies'];
    $total_infrastructure = $_POST['total_infrastructure'];
    $total_cost = $_POST['total_cost'];
    $funde_source = $_POST['fund_source'] ?? "";
    
    $year = $_POST['year'] ?? "";

    $office_role = $_SESSION['office_role'];

    $sdg_id = 11;

    $conn->begin_transaction();

    try {
        // SQL query to insert into tb_employee_work_arrangements
        $sqlQuery = "INSERT INTO tb_brownfield 
            (total_policy, campus_infrastruct, total_cost, 
            fund_source, created_year, sdg_ID, campus) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";

        // Prepare the SQL statement
        $stmtQuery = $conn->prepare($sqlQuery);

        // Check if the statement was prepared correctly
        if ($stmtQuery === false) {
            throw new Exception("Error preparing statement: " . $conn->error);
        }

        // Bind the parameters
        $stmtQuery->bind_param(
            "iisssis",
            $total_policy,
            $total_infrastructure,
            $total_cost,
            $funde_source,
            $year,
            $sdg_id,
            $campus
        );

        // Execute the statement
        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_employee_work_arrangements: " . $stmtQuery->error);
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '11.5.10 Build on brownfield sites'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }

        // Commit transaction
        $conn->commit();

        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_type = 'Office';
            $office_name = $office_role;
            $desc = "Submitted data for SDG 11.5.10 - Build on brownfield sites for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '11', '11.5.10', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        // Success response
        echo json_encode(['status' => 'success','message' => 'Data submitted successfully.']);

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();

        // Error response
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);
    } finally {
        // Close prepared statements
        $stmtQuery->close();
        if (isset($stmtResearch)) {
            $stmtResearch->close();
        }
        if (isset($stmtUpdateOffice)) {
            $stmtUpdateOffice->close();
        }
        $conn->close();
    }
}