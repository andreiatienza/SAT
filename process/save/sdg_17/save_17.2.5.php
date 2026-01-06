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
    
    $year = $_POST['year'] ?? "";
    // Validate and sanitize inputs
    $total_acts_wider = filter_var($_POST['total_ngos_collaboration'], FILTER_VALIDATE_INT);
    $total_acts_camous = filter_var($_POST['total_volunteering_programmes'], FILTER_VALIDATE_INT);
    $total_acts_local = filter_var($_POST['total_research_programmes'], FILTER_VALIDATE_INT);
    $total_acts_displace = filter_var($_POST['total_educational_resources'], FILTER_VALIDATE_INT);

    // Ensure arrays are provided for the detailed data
    $ppa_title = $_POST['ppa_title'] ?? [];
    $description = $_POST['description'] ?? [];
    $tol_cost = $_POST['total_cost'] ?? [];
    $fund_src = $_POST['fund_source'] ?? [];

    $office_role = $_SESSION['office_role'];
    $total_points = ($total_acts_wider >= 10) ? 10 : $total_acts_wider;

    $sdg_id = 17;

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert collaboration totals
        $sqlQuery = "INSERT INTO tb_collaboration (total_sdg_ngos_collaboration, total_volunteering_programmes, total_research_programmes, total_educational_resources, total_points, sdg_ID, created_year, campus) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param("iiiidiss", $total_acts_wider, $total_acts_camous, $total_acts_local, $total_acts_displace, $total_points, $sdg_id, $year, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_collaboration: " . $stmtQuery->error);
        }

        $content_id = $conn->insert_id;

        // Insert each detailed collaboration entry
        $sqlDetail = "INSERT INTO tb_collaboration_content (collab_id, title_ppa, description, total_cost, fund_source, created_year, campus) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtDetail = $conn->prepare($sqlDetail);

        foreach ($ppa_title as $index => $save_ppa) {
            $save_descript = $description[$index];
            $save_cost = $tol_cost[$index];
            $save_fund = $fund_src[$index];

            // Validate that total_cost is a non-empty string
            if (empty($save_cost) || !is_string($save_cost)) {
                throw new Exception("Invalid cost value for entry $index: " . var_export($save_cost, true));
            }

            $stmtDetail->bind_param("issssss", $content_id, $save_ppa, $save_descript, $save_cost, $save_fund, $year, $campus);

            if (!$stmtDetail->execute()) {
                throw new Exception("Error inserting into tb_collaboration_content for entry $index: " . $stmtDetail->error);
            }
        }
        
        // Check if a record exists in tb_indicator_points
        $indicator_id = 98; // Assuming indicator ID for Clean Energy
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

        // Update saved indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
                         LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                         SET ts.isSubmitted = 1
                         WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '17.2.5 Collaboration with NGOs for SDGs'";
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
            $desc = "Submitted data for SDG 17.2.5 - Collaboration with NGOs for SDGs for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '17', '17.2.5', $conn);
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

        // Log error for debugging (optional)
        error_log("Transaction failed: " . $e->getMessage());

        // Error response
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);

    } finally {
        // Close prepared statements and connection
        $stmtQuery->close();
        if (isset($stmtDetail)) $stmtDetail->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
}
