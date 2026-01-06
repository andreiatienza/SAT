<?php


session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authorized.']);
    exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate and sanitize inputs
    $total_supp = floatval($_POST['total_support_services'] ?? 0);
    $year = $_POST['year'] ?? "";

    $sup_title = $_POST['support_title'] ?? [];
    $description = $_POST['description'] ?? [];
    $tol_cost = $_POST['total_cost'] ?? [];
    $fund_src = $_POST['fund_source'] ?? [];

    $office_role = $_SESSION['office_role'];
    $campus = $_SESSION['campus'];
    // Calculate total points (original formula)
    $raw_points = $total_supp / 5;
    $total_points = ($raw_points >= 9) ? 9 : $raw_points;
    $total_points = min(9, $total_points);

    $sdg_id = 10;

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert total research and points into tb_research_content
        $sqlQuery = "INSERT INTO tb_support_services_pwd (total_services, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        if (!$stmtQuery) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmtQuery->bind_param("idiss", $total_supp, $total_points, $sdg_id, $year, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
        }

        $content_id = $conn->insert_id;

        // Prepare to insert each research detail
        $sql = "INSERT INTO tb_support_services_dets (support_service_id, service_title, description, total_cost, fund_source, sdg_ID, created_year, campus)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtResearch = $conn->prepare($sql);
        if (!$stmtResearch) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        // Loop through each research entry
        foreach ($sup_title as $index => $save_sup) {
            $save_descript = $description[$index]; // Use a different variable for clarity
            $save_cost = $tol_cost[$index];
            $save_fund = $fund_src[$index];

            $stmtResearch->bind_param("isssssss", $content_id, $save_sup, $save_descript, $save_cost, $save_fund, $sdg_id, $year, $campus);

            if (!$stmtResearch->execute()) {
                throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtResearch->error);
            }
        }
        
            // Check if a record exists in tb_indicator_points  
    		$indicator_id = 66; // Assuming you have an indicator ID to check
    		$sdg_id = 10;
    		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
    		$stmtCheck = $conn->prepare($checkIndicator);
    		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
    		$stmtCheck->execute();
    		$stmtCheck->store_result();
    
    		if ($stmtCheck->num_rows > 0) {
    			// Record exists, update the points
    			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
    			$stmtPoints = $conn->prepare($updatePoints);
    			$stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
    
    			if (!$stmtPoints->execute()) {
    				throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
    			}
    		} else {
    			// No record exists, insert a new one
    			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
    			$stmtPoints = $conn->prepare($insertPoints);
    			$stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
    
    			if (!$stmtPoints->execute()) {
    				throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
    			}
    		}

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '10.8.8 Disability support services for students and employees'";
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
            $desc = "Submitted data for SDG 10.8.8 - Disability support services for students and employees for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '10', '10.8.8', $conn);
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
        if (isset($stmtQuery)) 
            $stmtQuery->close();
        if (isset($stmtResearch)) 
            $stmtResearch->close();
        if (isset($stmtPoints))
            $stmtPoints->close();
        if (isset($stmtUpdateOffice)) 
            $stmtUpdateOffice->close();
        $conn->close();
    }
} else {
    // Handle non-POST requests
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request method.'
    ]);
}
