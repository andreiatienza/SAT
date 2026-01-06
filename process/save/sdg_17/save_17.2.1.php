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
    $total_involvement = isset($_POST['total_involvement']) ? intval($_POST['total_involvement']) : 0;
    $policy_title = $_POST['policy_title'] ?? [];
    $description = $_POST['description'] ?? [];
    $tol_cost = $_POST['total_cost'] ?? [];
    $fund_src = $_POST['fund_source'] ?? [];

    $office_role = $_SESSION['office_role'] ?? '';
    $year = $_POST['year'] ?? "";
    
    $total_points = min($total_involvement, 10);

    $sdg_id = 17;

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert into tb_involvement
        $sqlQuery = "INSERT INTO tb_involvement (total_sdg_involve, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param("idiss", $total_involvement, $total_points, $sdg_id, $year, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_involvement: " . $stmtQuery->error);
        }

        $content_id = $conn->insert_id;

        // Insert into tb_involvement_content
        $sql = "INSERT INTO tb_involvement_content (involve_id, policy_title, description, total_cost, fund_source, created_year, campus)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtResearch = $conn->prepare($sql);

        foreach ($policy_title as $index => $save_ppa) {
            $save_descript = $description[$index] ?? '';
            $save_cost = $tol_cost[$index] ?? 0;
            $save_fund = $fund_src[$index] ?? '';

            $stmtResearch->bind_param("issssss", $content_id, $save_ppa, $save_descript, $save_cost, $save_fund, $year, $campus);

            if (!$stmtResearch->execute()) {
                throw new Exception("Error inserting into tb_involvement_content for entry $index: " . $stmtResearch->error);
            }
        }

        // Insert or update tb_indicator_points
        $indicator_id = 98;

        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert new record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
                        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                        SET ts.isSubmitted = 1
                        WHERE tso.saved_offices = ? AND tso.campus = ?
                        AND ts.saved_indicators = '17.2.1 Relationships with regional NGOs and government for SDG policy'";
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
            $desc = "Submitted data for SDG 17.2.1 - Relationships with regional NGOs and government for SDG policy for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '17', '17.2.1', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        // Success response
        echo json_encode([
            'status' => 'success',
            'message' => 'Data submitted successfully.'
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();

        // Log error message for debugging
        error_log("Transaction failed: " . $e->getMessage());

        // Error response
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);
    } finally {
        // Close prepared statements
        $stmtQuery->close();
        if (isset($stmtResearch)) $stmtResearch->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
}
