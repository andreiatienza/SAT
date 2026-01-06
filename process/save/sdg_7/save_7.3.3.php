<?php

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

header('Content-Type: application/json');


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    $office_role = $_SESSION['office_role'];
    $year = $_POST['year'] ?? "";
	
	$january_solar_generation = $_POST['january_solar_generation'];
	$february_solar_generation = $_POST['february_solar_generation'];
	$march_solar_generation = $_POST['march_solar_generation'];
	$april_solar_generation = $_POST['april_solar_generation'];
	$may_solar_generation = $_POST['may_solar_generation'];
	$june_solar_generation = $_POST['june_solar_generation'];
	$july_solar_generation = $_POST['july_solar_generation'];
	$august_solar_generation = $_POST['august_solar_generation'];
	$september_solar_generation = $_POST['september_solar_generation'];
	$october_solar_generation = $_POST['october_solar_generation'];
	$november_solar_generation = $_POST['november_solar_generation'];
	$december_solar_generation = $_POST['december_solar_generation'];
	
	$monthly_avg_solar_generation = 
		($january_solar_generation + 
		$february_solar_generation + 
		$march_solar_generation + 
		$april_solar_generation + 
		$may_solar_generation + 
		$june_solar_generation + 
		$july_solar_generation + 
		$august_solar_generation + 
		$september_solar_generation + 
		$october_solar_generation + 
		$november_solar_generation + 
		$december_solar_generation) / 12;

	$january_solar_usage = $_POST['january_solar_usage'];
	$february_solar_usage = $_POST['february_solar_usage'];
	$march_solar_usage = $_POST['march_solar_usage'];
	$april_solar_usage = $_POST['april_solar_usage'];
	$may_solar_usage = $_POST['may_solar_usage'];
	$june_solar_usage = $_POST['june_solar_usage'];
	$july_solar_usage = $_POST['july_solar_usage'];
	$august_solar_usage = $_POST['august_solar_usage'];
	$september_solar_usage = $_POST['september_solar_usage'];
	$october_solar_usage = $_POST['october_solar_usage'];
	$november_solar_usage = $_POST['november_solar_usage'];
	$december_solar_usage = $_POST['december_solar_usage'];
	
	$monthly_totals = [
        $january_solar_usage, $february_solar_usage, $march_solar_usage, $april_solar_usage, $may_solar_usage, $june_solar_usage,
        $july_solar_usage, $august_solar_usage, $september_solar_usage, $october_solar_usage, $november_solar_usage, $december_solar_usage
    ];
    
    $monthly_avg_solar_usage = 0;
    
    $monthly_avg_solar_usage = array_sum($monthly_totals) / 12;
	

	$non_renewable_energy_percentage = $_POST['non_renewable_energy_percentage'];
	$renewable_energy_percentage = $_POST['renewable_energy_percentage'];

	$formula = $renewable_energy_percentage / 50;
	$totalPoints = 0;
	$totalPoints = min(max($formula, 0), 12.5);
	
	$sdg_id = 7;

	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_solar_energy_data (ave_solar_energy, january_solar_generation, february_solar_generation, march_solar_generation, april_solar_generation, may_solar_generation, june_solar_generation, july_solar_generation, august_solar_generation, september_solar_generation, october_solar_generation, november_solar_generation, december_solar_generation, january_solar_usage, february_solar_usage, march_solar_usage, april_solar_usage, may_solar_usage, june_solar_usage, july_solar_usage, august_solar_usage, september_solar_usage, october_solar_usage, november_solar_usage, december_solar_usage, monthly_avg_solar_usage, energy_use_renew, energy_use_non_renew, total_points, created_year, sdg_ID, campus) 
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? )";

		$stmtQuery = $conn->prepare($sqlQuery);

		$stmtQuery->bind_param(
			"dddddddddddddddddddddddddddddsis",
			$monthly_avg_solar_generation,
			$january_solar_generation,
			$february_solar_generation,
			$march_solar_generation,
			$april_solar_generation,
			$may_solar_generation,
			$june_solar_generation,
			$july_solar_generation,
			$august_solar_generation,
			$september_solar_generation,
			$october_solar_generation,
			$november_solar_usage,
			$december_solar_usage,
			$january_solar_usage,
			$february_solar_usage,
			$march_solar_usage,
			$april_solar_usage,
			$may_solar_usage,
			$june_solar_usage,
			$july_solar_usage,
			$august_solar_usage,
			$september_solar_usage,
			$october_solar_usage,
			$november_solar_usage,
			$december_solar_usage,
			$monthly_avg_solar_usage,
			$non_renewable_energy_percentage,
			$renewable_energy_percentage,
			$totalPoints,
			$year,
			$sdg_id,
			$campus
		);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_solar_energy_data: " . $stmtQuery->error);
		}

			$indicator_id = 46; // Assuming indicator ID for Clean Energy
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '7.3.3 Energy from renewable sources'";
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
            $desc = "Submitted data for SDG 7.3.3 - Energy from renewable sources for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '7', '7.3.3', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Data submitted successfully.'
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);
    } finally {
        $stmtQuery->close();
        if (isset($stmtUpdateOffice)) {
            $stmtUpdateOffice->close();
        }
        if (isset($stmtPoints)) 
            $stmtPoints->close();
        $conn->close();
    }
}