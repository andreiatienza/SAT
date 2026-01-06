<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

header('Content-Type: application/json'); // Set the response type to JSON

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

	$totalProcesses = $_POST['totalProcesses'];
	
     $year = $_POST['year'] ?? '';

	$process = $_POST['process'] ?? [];
	$description = $_POST['description']  ?? [];
	$total_cost = $_POST['total_cost'] ?? [];
	$fund_source = $_POST['fund_source'] ?? [];

	$office_role = $_SESSION['office_role']; 
	$campus = $_SESSION['campus'];
	$formula = $totalProcesses / 5;
	$totalPoints = min($formula, 5);

	// office_role = $_SESSION['office_role'];
	$conn->begin_transaction();
	
	        try {
            $sqlCount = "INSERT INTO tb_prevent_water_pollution (total_process_prevent_polluted_water, total_points, created_year, campus) VALUES (?, ?, ?, ?)";
            $stmtCount = $conn->prepare($sqlCount);
            $stmtCount->bind_param("iiss", $totalProcesses, $totalPoints, $year, $campus);
            $stmtCount->execute();
            $ppa_contents_ID = $conn->insert_id;

            $sqlPPA = "INSERT INTO tb_prevent_water_pollution_process (prevent_water_pollution_id, processes, short_description, total_cost, fund_source, created_year, campus) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmtPPA = $conn->prepare($sqlPPA);

            foreach ($process as $index => $processName) {
                $processDesc = $description[$index] ?? '';
                $totalCost = $total_cost[$index] ?? '';
                $fundSource = $fund_source[$index] ?? '';
                $stmtPPA->bind_param("issssss", $ppa_contents_ID, $processName, $processDesc, $totalCost, $fundSource, $year, $campus);
                $stmtPPA->execute();
            }
            
		$sdg_id = 6;
		// Check if a record exists in tb_indicator_points
		$indicator_id = 41; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			// Record exists, update the points
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			$stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
			}
		} else {
			// No record exists, insert a new one
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			$stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
			}
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '6.3.2 Preventing water system pollution'";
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
            $desc = "Submitted data for SDG 6.3.2 - Preventing water system pollution for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '6', '6.3.2', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(["status" => "error", "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		if (isset($stmtQuery))
			$stmtQuery->close();
		if (isset($stmtPPA))
			$stmtPPA->close();
		if (isset($stmtPoints))
			$stmtPoints->close();	
		if (isset($stmtUpdateOffice))
			$stmtUpdateOffice->close();
		$conn->close();
	}
}