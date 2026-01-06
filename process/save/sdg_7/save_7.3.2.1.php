<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    $year = $_POST['year'] ?? "";
    // Validate and sanitize inputs
    $january_electricity = $_POST['january_electricity'];
	$february_electricity = $_POST['february_electricity'];
	$march_electricity = $_POST['march_electricity'];
	$april_electricity = $_POST['april_electricity'];
	$may_electricity = $_POST['may_electricity'];
	$june_electricity = $_POST['june_electricity'];
	$july_electricity = $_POST['july_electricity'];
	$august_electricity = $_POST['august_electricity'];
	$september_electricity = $_POST['september_electricity'];
	$october_electricity = $_POST['october_electricity'];
	$november_electricity = $_POST['november_electricity'];
	$december_electricity = $_POST['december_electricity'];
	
	$percent_consumpt = $_POST['energy_consumption'];
	
	$electricity_consumption_per_capita_month = $_POST['electricity_consumption_per_capita_month'];
	$electricity_consumption_per_capita_annum = $_POST['electricity_consumption_per_capita_annum'];
	
	$monthly_totals = [
        $january_electricity, $february_electricity, $march_electricity, $april_electricity, $may_electricity, $june_electricity,
        $july_electricity, $august_electricity, $september_electricity, $october_electricity, $november_electricity, $december_electricity
    ];
    
    $avg_electricity = array_sum($monthly_totals) / 12;
    

    $office_role = $_SESSION['office_role'];
    
    $sdg_id = 7;

    $total_points = 5 / $electricity_consumption_per_capita_month;
    $total_points = min($total_points, 12.5);

    $conn->begin_transaction();

    try {
       $sqlQuery = "INSERT INTO tb_electricity_consumption (
           january_electricity, february_electricity, march_electricity, april_electricity, may_electricity, june_electricity, july_electricity, august_electricity, september_electricity, october_electricity, november_electricity, december_electricity, electricity_percentage, electricity_consumption_per_capita_month, electricity_consumption_per_capita_annum, monthly_average_electricity, total_points, created_year, sdg_ID, campus ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param(
            "dddddddddddddddddsis", 
            $january_electricity, $february_electricity, $march_electricity, $april_electricity, $may_electricity, $june_electricity, $july_electricity, $august_electricity, $september_electricity, $october_electricity, $november_electricity, $december_electricity, $percent_consumpt, $electricity_consumption_per_capita_month,
            $electricity_consumption_per_capita_annum, $avg_electricity, $total_points, $year, $sdg_id, $campus
        );

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_low_carbon: " . $stmtQuery->error);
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

        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '7.3.2.1 (Electricity Consumption)'";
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
            $desc = "Submitted data for SDG 7.3.2.1 - Electricity consumption for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '7', '7.3.2.1', $conn);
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
