<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
header('Content-Type: application/json'); // Set the response type to JSON
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	echo json_encode(['status' => 'error', 'message' => 'Not authorized']);
	exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	// Collect POST data
	
	$campus_population = $_POST['campus_population'];
	$january_water = (int)$_POST['january_water'];
	$february_water = (int)$_POST['february_water'];
	$march_water = (int)$_POST['march_water'];
	$april_water = (int)$_POST['april_water'];
	$may_water = (int)$_POST['may_water'];
	$june_water = (int)$_POST['june_water'];
	$july_water = (int)$_POST['july_water'];
	$august_water = (int)$_POST['august_water'];
	$september_water = (int)$_POST['september_water'];
	$october_water = (int)$_POST['october_water'];
	$november_water = (int)$_POST['november_water'];
	$december_water = (int)$_POST['december_water'];

	$monthly_average_water_consumption = 
		($january_water + 
		$february_water + 
		$march_water + 
		$april_water + 
		$may_water + 
		$june_water + 
		$july_water + 
		$august_water + 
		$september_water + 
		$october_water + 
		$november_water + 
		$december_water) / 12;

	$january_drinking = (int)$_POST['january_drinking'];
	$february_drinking = (int)$_POST['february_drinking'];
	$march_drinking = (int)$_POST['march_drinking'];
	$april_drinking = (int)$_POST['april_drinking'];
	$may_drinking = (int)$_POST['may_drinking'];
	$june_drinking = (int)$_POST['june_drinking'];
	$july_drinking = (int)$_POST['july_drinking'];
	$august_drinking = (int)$_POST['august_drinking'];
	$september_drinking = (int)$_POST['september_drinking'];
	$october_drinking = (int)$_POST['october_drinking'];
	$november_drinking = (int)$_POST['november_drinking'];
	$december_drinking = (int)$_POST['december_drinking'];

	$monthly_average_drinking_water_consumption = 
		($january_drinking + 
		$february_drinking + 
		$march_drinking + 
		$april_drinking + 
		$may_drinking + 
		$june_drinking + 
		$july_drinking + 
		$august_drinking + 
		$september_drinking + 
		$october_drinking + 
		$november_drinking + 
		$december_drinking) / 12;
	
	$year = $_POST['year'] ?? "";
	
	$office_role = $_SESSION['office_role'];
	$campus = $_SESSION['campus'];

	$conn->begin_transaction();

	try {
		// Insert data into tb_water_consumption_tracking
		$sqlQuery = "INSERT INTO tb_water_consumption_tracking (campus_population,
            monthly_average_water_consumption,
            january_water, february_water, march_water, april_water, may_water, 
            june_water, july_water, august_water, september_water, october_water, 
            november_water, december_water,
            monthly_average_drinking_water_consumption,
            january_drinking, february_drinking, march_drinking, april_drinking,
            may_drinking, june_drinking, july_drinking, august_drinking,
            september_drinking, october_drinking, november_drinking, december_drinking, created_year, campus
            
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param(
			"iddddddddddddddddddddddddddss",
			$campus_population,
			$monthly_average_water_consumption,
			$january_water,
			$february_water,
			$march_water,
			$april_water,
			$may_water,
			$june_water,
			$july_water,
			$august_water,
			$september_water,
			$october_water,
			$november_water,
			$december_water,
			$monthly_average_drinking_water_consumption,
			$january_drinking,
			$february_drinking,
			$march_drinking,
			$april_drinking,
			$may_drinking,
			$june_drinking,
			$july_drinking,
			$august_drinking,
			$september_drinking,
			$october_drinking,
			$november_drinking,
			$december_drinking,
			$year, $campus
		);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_water_consumption_tracking: " . $stmtQuery->error);
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '6.2.1 Water consumption tracking '";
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
            $desc = "Submitted data for SDG 6.2.1 - Water consumption tracking for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '6', '6.2.1', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        echo json_encode(['status' => 'success', 'message' => 'Data submitted successfully.']);

	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
	} finally {
		// Close prepared statements
		if (isset($stmtQuery)) {
			$stmtQuery->close();
		}
		if (isset($stmtUpdateOffice)) {
			$stmtUpdateOffice->close();
		}
		$conn->close();
	}
}