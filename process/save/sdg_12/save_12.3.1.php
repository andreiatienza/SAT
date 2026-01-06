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
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
             $campus = $_SESSION['campus'] ?? null;
    // Capture the data from the POST request in the order of the form
    // Calculate total campus waste
        $totalCampusWaste = 
            (float)($_POST['waste_jan_total'] ?? 0.0) +
            (float)($_POST['waste_feb_total'] ?? 0.0) +
            (float)($_POST['waste_mar_total'] ?? 0.0) +
            (float)($_POST['waste_apr_total'] ?? 0.0) +
            (float)($_POST['waste_may_total'] ?? 0.0) +
            (float)($_POST['waste_jun_total'] ?? 0.0) +
            (float)($_POST['waste_jul_total'] ?? 0.0) +
            (float)($_POST['waste_aug_total'] ?? 0.0) +
            (float)($_POST['waste_sep_total'] ?? 0.0) +
            (float)($_POST['waste_oct_total'] ?? 0.0) +
            (float)($_POST['waste_nov_total'] ?? 0.0) +
            (float)($_POST['waste_dec_total'] ?? 0.0);
    
        $msw = 
        (float) ($_POST['biodegradable'] ?? 0.0) + 
        (float) ($_POST['recyclableWaste'] ?? 0.0) + 
        (float) ($_POST['agriculturalWaste'] ?? 0.0) + 
        (float) ($_POST['specialWaste'] ?? 0.0) + 
        (float) ($_POST['industrialWaste'] ?? 0.0) + 
        (float) ($_POST['residualWaste'] ?? 0.0);

    // Calculate total recycled waste
        $totalRecycled = 
            (float)($_POST['january_rec'] ?? 0.0) +
            (float)($_POST['february_rec'] ?? 0.0) +
            (float)($_POST['mar_rec'] ?? 0.0) +
            (float)($_POST['apr_rec'] ?? 0.0) +
            (float)($_POST['may_rec'] ?? 0.0) +
            (float)($_POST['jun_rec'] ?? 0.0) +
            (float)($_POST['jul_rec'] ?? 0.0) +
            (float)($_POST['aug_rec'] ?? 0.0) +
            (float)($_POST['sep_rec'] ?? 0.0) +
            (float)($_POST['oct_rec'] ?? 0.0) +
            (float)($_POST['nov_rec'] ?? 0.0) +
            (float)($_POST['dec_rec'] ?? 0.0);

    // Calculate total landfill waste
        $totalLandfill = 
            (float)($_POST['janLandfill'] ?? 0.0) +
            (float)($_POST['febLandfill'] ?? 0.0) +
            (float)($_POST['marLandfill'] ?? 0.0) +
            (float)($_POST['aprLandfill'] ?? 0.0) +
            (float)($_POST['mayLandfill'] ?? 0.0) +
            (float)($_POST['junLandfill'] ?? 0.0) +
            (float)($_POST['julLandfill'] ?? 0.0) +
            (float)($_POST['augLandfill'] ?? 0.0) +
            (float)($_POST['sepLandfill'] ?? 0.0) +
            (float)($_POST['octLandfill'] ?? 0.0) +
            (float)($_POST['novLandfill'] ?? 0.0) +
            (float)($_POST['decLandfill'] ?? 0.0);

    // Calculate total recyclable income
        $totalRecyclableIncome = 
            (float)($_POST['jan_rec_income'] ?? 0.0) +
            (float)($_POST['feb_rec_income'] ?? 0.0) +
            (float)($_POST['mar_rec_income'] ?? 0.0) +
            (float)($_POST['apr_rec_income'] ?? 0.0) +
            (float)($_POST['may_rec_income'] ?? 0.0) +
            (float)($_POST['jun_rec_income'] ?? 0.0) +
            (float)($_POST['jul_rec_income'] ?? 0.0) +
            (float)($_POST['aug_rec_income'] ?? 0.0) +
            (float)($_POST['sep_rec_income'] ?? 0.0) +
            (float)($_POST['oct_rec_income'] ?? 0.0) +
            (float)($_POST['nov_rec_income'] ?? 0.0) +
            (float)($_POST['dec_rec_income'] ?? 0.0);

    $biodegradablePercentage = ($msw > 0) ? ((float) ($_POST['biodegradable'] ?? 0.0) / $msw) * 100 : 0.0;

    $recyclablePercentage = ($msw > 0) ? ((float) ($_POST['recyclableWaste'] ?? 0.0) / $msw) * 100 : 0.0;
    $residualPercentage = ($msw > 0) ? ((float) ($_POST['residualWaste'] ?? 0.0) / $msw) * 100 : 0.0;

    $recycledPercentageTotal = ($totalRecycled / $totalCampusWaste) * 100;
    $landfillPercentageTotal = ($totalLandfill / $totalCampusWaste) * 100;

    $points = 0;
    $points = min(15, $recycledPercentageTotal / 10);
    
    $year = $_POST['year'] ?? "";
    $office_role = $_SESSION['office_role'];

    $sdg_id = 12;

    // Start transaction
    $conn->begin_transaction();

    try {
        $sqlQuery = "INSERT INTO tb_campus_waste_management 
        (jan_waste, feb_waste, mar_waste, apr_waste, may_waste, jun_waste, jul_waste, aug_waste, 
        sep_waste, oct_waste, nov_waste, dec_waste, total_campus_waste, municipal_solid_waste, biodegradable, recyclable, agricultural_waste,
        special_waste, industrial_waste, residual_waste, biodegradable_percentage, recyclable_percentage,
        residual_percentage, total_recycled, jan_recycled, feb_recycled, mar_recycled,
        apr_recycled, may_recycled, jun_recycled, jul_recycled, aug_recycled,
        sep_recycled, oct_recycled, nov_recycled, dec_recycled, total_landfill,
        jan_landfill, feb_landfill, mar_landfill, apr_landfill, may_landfill,
        jun_landfill, jul_landfill, aug_landfill, sep_landfill, oct_landfill,
        nov_landfill, dec_landfill, jan_income, feb_income, mar_income, 
        apr_income, may_income, jun_income, jul_income, aug_income, 
        sep_income, oct_income, nov_income, dec_income, total_recyclable_income, 
        recycled_percentage_total, landfill_percentage_total, total_points, created_year, campus
        ) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?)";

        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param( 
            "dddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddss",
            $_POST['waste_jan_total'], $_POST['waste_feb_total'], $_POST['waste_mar_total'], $_POST['waste_apr_total'], 
            $_POST['waste_may_total'], $_POST['waste_jun_total'], $_POST['waste_jul_total'], $_POST['waste_aug_total'],
            $_POST['waste_sep_total'], $_POST['waste_oct_total'], $_POST['waste_nov_total'], $_POST['waste_dec_total'], 
            $totalCampusWaste, $msw, $_POST['biodegradable'], $_POST['recyclableWaste'], $_POST['agriculturalWaste'],
            $_POST['specialWaste'], $_POST['industrialWaste'], $_POST['residualWaste'], $biodegradablePercentage, $recyclablePercentage,
            $residualPercentage, $totalRecycled, $_POST['january_rec'], $_POST['february_rec'], $_POST['mar_rec'],
            $_POST['apr_rec'], $_POST['may_rec'], $_POST['jun_rec'], $_POST['jul_rec'], $_POST['aug_rec'],
            $_POST['sep_rec'], $_POST['oct_rec'], $_POST['nov_rec'], $_POST['dec_rec'], $totalLandfill,
            $_POST['janLandfill'], $_POST['febLandfill'], $_POST['marLandfill'], $_POST['aprLandfill'], $_POST['mayLandfill'],
            $_POST['junLandfill'], $_POST['julLandfill'], $_POST['augLandfill'], $_POST['sepLandfill'], $_POST['octLandfill'],
            $_POST['novLandfill'], $_POST['decLandfill'], $_POST['jan_rec_income'], $_POST['feb_rec_income'], $_POST['mar_rec_income'],
            $_POST['apr_rec_income'], $_POST['may_rec_income'], $_POST['jun_rec_income'], $_POST['jul_rec_income'], $_POST['aug_rec_income'], 
            $_POST['sep_rec_income'], $_POST['oct_rec_income'], $_POST['nov_rec_income'], $_POST['dec_rec_income'], $totalRecyclableIncome, 
            $recycledPercentageTotal, $landfillPercentageTotal, $points, $year, $campus
        );

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
        }
        
            $indicator_id = 74; // Assuming indicator ID for Clean Energy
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
                $stmtPoints->bind_param("diiss", $points, $indicator_id, $sdg_id, $year, $campus);
            } else {
                // Insert new record
                $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                $stmtPoints = $conn->prepare($insertPoints);
                $stmtPoints->bind_param("idiss", $indicator_id, $points, $sdg_id, $year, $campus);
            }
    
            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
            }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '12.3.1 Waste tracking'";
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
			$desc = "Submitted data for SDG 12.3.1 - Waste tracking for year {$year}";
			logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '12', '12.3.1', $conn);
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
        if (isset($stmtPoints))
            $stmtPoints->close();
        if (isset($stmtUpdateOffice)) 
            $stmtUpdateOffice->close();
        $conn->close();
    }
}