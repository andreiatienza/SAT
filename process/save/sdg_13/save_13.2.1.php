<?php

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize inputs
    $energy_jan = floatval($_POST['jan_energy'] ?? 0);
    $energy_feb = floatval($_POST['feb_energy'] ?? 0);
    $energy_mar = floatval($_POST['mar_energy'] ?? 0);
    $energy_apr = floatval($_POST['apr_energy'] ?? 0);
    $energy_may = floatval($_POST['may_energy'] ?? 0);
    $energy_jun = floatval($_POST['jun_energy'] ?? 0);
    $energy_jul = floatval($_POST['jul_energy'] ?? 0);
    $energy_aug = floatval($_POST['aug_energy'] ?? 0);
    $energy_sep = floatval($_POST['sep_energy'] ?? 0);
    $energy_oct = floatval($_POST['oct_energy'] ?? 0);
    $energy_nov = floatval($_POST['nov_energy'] ?? 0);
    $energy_dec = floatval($_POST['dec_energy'] ?? 0);

    $util_jan = floatval($_POST['jan_util'] ?? 0);
    $util_feb = floatval($_POST['feb_util'] ?? 0);
    $util_mar = floatval($_POST['mar_util'] ?? 0);
    $util_apr = floatval($_POST['apr_util'] ?? 0);
    $util_may = floatval($_POST['may_util'] ?? 0);
    $util_jun = floatval($_POST['jun_util'] ?? 0);
    $util_jul = floatval($_POST['jul_util'] ?? 0);
    $util_aug = floatval($_POST['aug_util'] ?? 0);
    $util_sep = floatval($_POST['sep_util'] ?? 0);
    $util_oct = floatval($_POST['oct_util'] ?? 0);
    $util_nov = floatval($_POST['nov_util'] ?? 0);
    $util_dec = floatval($_POST['dec_util'] ?? 0);
    $total_consump = floatval($_POST['total_consumption'] ?? 0);
    $year = $_POST['year'] ?? "";

    $office_role = $_SESSION['office_role'];
    $campus = $_SESSION['campus'] ?? null; // Added campus check
    $total_energy = $energy_jan + $energy_feb + $energy_mar + $energy_apr + $energy_may + $energy_jun + $energy_jul + $energy_aug
        + $energy_sep + $energy_oct + $energy_nov + $energy_dec;

    $low_carb = $util_jan + $util_feb + $util_mar + $util_apr + $util_may + $util_jun + $util_jul + $util_aug +
        $util_sep + $util_oct + $util_nov + $util_dec;

    $percent = ($total_energy - $low_carb) / 100;

    $total_points = $percent / 2;
    $total_points = min(15, $total_points);

    $sgd_id = 13;

    $conn->begin_transaction();

    try {
        $sqlQuery = "INSERT INTO tb_low_carbon (gen_jan, gen_feb, gen_mar, gen_apr, gen_may, gen_jun, gen_jul, gen_aug, gen_sep, gen_oct, 
        gen_nov, gen_dec, uti_jan, uti_feb, uti_mar, uti_apr, uti_may, uti_jun, uti_jul, uti_aug, 
        uti_sep, uti_oct, uti_nov, uti_dec, total_carb_sources, total_carb_utilized, total_consump, precent_energy, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmtQuery = $conn->prepare($sqlQuery);
        if (!$stmtQuery) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmtQuery->bind_param(
            "ddddddddddddddddddddddddddiddiss",
            $energy_jan,
            $energy_feb,
            $energy_mar,
            $energy_apr,
            $energy_may,
            $energy_jun,
            $energy_jul,
            $energy_aug,
            $energy_sep,
            $energy_oct,
            $energy_nov,
            $energy_dec,
            $util_jan,
            $util_feb,
            $util_mar,
            $util_apr,
            $util_may,
            $util_jun,
            $util_jul,
            $util_aug,
            $util_sep,
            $util_oct,
            $util_nov,
            $util_dec,
            $total_energy,
            $low_carb,
            $total_consump,
            $percent,
            $total_points,
            $sgd_id,
            $year, $campus // Ensure year is included
        );

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_low_carbon: " . $stmtQuery->error);
        }

        // Check if a record exists in tb_indicator_points
        $indicator_id = 79; // Assuming indicator ID for Clean Energy
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sgd_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sgd_id, $year, $campus);
        } else {
            // Insert new record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sgd_id, $year, $campus);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
        }

        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '13.2.1 Low carbon energy tracking and usage'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus); // Ensure campus is included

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
            $desc = "Submitted data for SDG 13.2.1 - Low carbon energy tracking and usage for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '13', '13.2.1', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        echo json_encode(['status' => 'success','message' => 'Data submitted successfully!']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);
    } finally {
        $stmtQuery->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
}
