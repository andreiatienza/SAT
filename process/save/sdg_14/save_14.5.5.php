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
    $water_start = $_POST['watershedStrategy']; // Ensure this is an integer
    $total_strat = $_POST['total_strategies'];
    $office_role = $_SESSION['office_role'];
    
    $year = $_POST['year'] ?? "";

    // Calculate total points with a maximum of 4
    $points = ($water_start === 'Yes') ? 1 : 0;
    $start_points = $total_strat / 2;
    $raw_points = ($start_points >= 4) ? 4 : $start_points;

    $total_points = $points + $start_points;

    // Ensure total_points does not exceed 4
    $total_points = min(5, $total_points);

    $sdg_id = 14;

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert total research and points into tb_research_content
        $sqlQuery = "INSERT INTO tb_water_manage (aquatic_diversity, total_strat, total_points, created_year, sdg_ID, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param("sidsis", $water_start, $total_strat, $total_points, $year, $sdg_id, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '14.5.5 Watershed management strategy'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }
        
            $indicator_id = 87; // Assuming indicator ID for Clean Energy
                // Check if a record exists in tb_indicator_points
            $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ?";
            $stmtCheck = $conn->prepare($checkIndicator);
            $stmtCheck->bind_param("isi", $indicator_id, $year, $sdg_id);
            $stmtCheck->execute();
            $stmtCheck->store_result();
    
            if ($stmtCheck->num_rows > 0) {
                // Update existing record
                $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ?";
                $stmtPoints = $conn->prepare($updatePoints);
                $stmtPoints->bind_param("diis", $total_points, $indicator_id, $sdg_id, $year);
            } else {
                // Insert new record
                $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year) VALUES (?, ?, ?, ?)";
                $stmtPoints = $conn->prepare($insertPoints);
                $stmtPoints->bind_param("idis", $indicator_id, $total_points, $sdg_id, $year);
            }
    
            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
            }
            
             $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND ts.saved_indicators = '14.4.5 Action plan to reducing plastic waste'";
            $stmtUpdateOffice = $conn->prepare($updateOffice);
            $stmtUpdateOffice->bind_param("s", $office_role);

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
			$desc = "Submitted data for SDG 14.5.5 - Watershed management strategy for year {$year}";
			logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '14', '14.5.5', $conn);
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
        if (isset($stmtResearch))
            $stmtResearch->close();
        if (isset($stmtCheck))
            $stmtCheck->close();
        if (isset($stmtUpdateOffice)) 
            $stmtUpdateOffice->close();
        $conn->close();
    }
}
