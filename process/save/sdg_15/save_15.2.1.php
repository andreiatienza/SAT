<?php

session_start();

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';


if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

require '../../server/conn.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    $total_events = isset($_POST['total_events']) ? intval($_POST['total_events']) : 0; // Ensure this is an integer
    $year = $_POST['year'] ?? "";

    $ppa_title = $_POST['ppa_title'] ?? [];
    $description = $_POST['description'] ?? [];
    $tol_cost = $_POST['total_cost'] ?? [];
    $fund_src = $_POST['fund_source'] ?? [];

    $office_role = $_SESSION['office_role'];

    // Calculate total points based on total_events
    $total_points = $total_events / 2;
    $total_points = min($total_points , 15); // Cap total points at 25

    $subindicator_no = "15.2.1";
    $sdg_id = 15;


    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert total events and points into tb_ppa_contents
        $sqlQuery = "INSERT INTO tb_ppa_contents (total_sustainable_land_practices, total_points, sdg_ID, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        if (!$stmtQuery) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmtQuery->bind_param("idisss", $total_events, $total_points, $sdg_id, $year, $subindicator_no, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_ppa_contents: " . $stmtQuery->error);
        }

        $content_id = $conn->insert_id;

        // Prepare to insert each research detail
        $sql = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, subindicator_no, created_year, campus)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtResearch = $conn->prepare($sql);
        if (!$stmtResearch) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        // Loop through each research entry
        foreach ($ppa_title as $index => $save_ppa) {
            $save_descript = $description[$index]; 
            $save_cost = $tol_cost[$index]; 
            $save_fund = $fund_src[$index]; 

            $stmtResearch->bind_param("isssssss", $content_id, $save_ppa, $save_descript, $save_cost, $save_fund, $subindicator_no, $year, $campus);

            if (!$stmtResearch->execute()) {
                throw new Exception("Error inserting into tb_ppa_details for entry $index: " . $stmtResearch->error);
            }
        }

        $indicator_id = 89; // Assuming indicator ID for Clean Energy
        // Check if a record exists in tb_indicator_points
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        if (!$stmtCheck) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            if (!$stmtPoints) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert new record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            if (!$stmtPoints) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '15.2.1 Measures that promote sustainable land practices'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        if (!$stmtUpdateOffice) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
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
            $desc = "Submitted data for SDG 15.2.1 - Measures that promote sustainable land practices for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '15', '15.2.1', $conn);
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
        if (isset($stmtQuery)) $stmtQuery->close();
        if (isset($stmtResearch)) $stmtResearch->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
}
