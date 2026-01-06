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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campus = $_SESSION['campus'] ?? null;
	// Capture the data from the POST request
	$total_activities = $_POST['total_activities'] ?? 0;
	$activities_list = $_POST['activities_list'];
	$activities_participants = $_POST['activities_participants'] ?? 0;

	$total_public_events = (int) ($_POST['total_public_events'] ?? 0);
	$public_events_list = $_POST['public_events_list'];
	$public_events_participants = $_POST['public_events_participants'] ?? 0;
	
	$year = $_POST['year'] ?? "";

	$formula = $total_public_events / 2;

    $totalPoints = 0;
	$totalPoints = min($formula, 4);
	
	$sdg_id = 11;
    $indicator_id = 69;
	
	$office_role = $_SESSION['office_role'];

	$conn->begin_transaction();

	try {
		// SQL query to insert into tb_museum_data
		$sqlQuery = "INSERT INTO tb_museum_data 
        (total_activities, activities_list, activities_participants, 
         total_public_events, public_events_list, public_events_participants, total_points, created_year, campus) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);

		// Bind the parameters
		$stmtQuery->bind_param(
			"isiisiiss",
			$total_activities,
			$activities_list,
			$activities_participants,
			$total_public_events,
			$public_events_list,
			$public_events_participants,
			$totalPoints, 
			$year, 
			$campus
		);

		// Execute the statement
		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_museum_data: " . $stmtQuery->error);
		}
		
            // Assuming indicator ID for Clean Energy
            // Check if a record exists in tb_indicator_points
            $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
            $stmtCheck = $conn->prepare($checkIndicator);
            $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
            $stmtCheck->execute();
            $stmtCheck->store_result();
    
            if ($stmtCheck->num_rows > 0) {
                // Update existing record
                $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
                $stmtPoints = $conn->prepare($updatePoints);
                $stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
            } else {
                // Insert new record
                $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                $stmtPoints = $conn->prepare($insertPoints);
                $stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
            }
    
            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
            }
            
            $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '11.3.4 Public access to green spaces'";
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
			$desc = "Submitted data for SDG 11.3.4 - Public access to green spaces for year {$year}";
			logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '11', '11.3.4', $conn);
		} catch (Exception $e) {
			error_log('Error logging activity: ' . $e->getMessage());
		}

		echo json_encode(['status' => 'success','message' => 'Data submitted successfully.']);

	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);
	} finally {
		// Close prepared statements
		$stmtQuery->close();
		$stmtPoints->close();
        // Close connection
        $conn->close();
	}
}