<?php

// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);

header('Content-Type: application/json');
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Location: ../../../not_authorized.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $monthly_water_consumption_per_capita = $_POST['monthly_water_consumption_per_capita'] ?? 0;
    $annual_water_consumption_per_capita = $_POST['annual_water_consumption_per_capita'] ?? 0;
    $daily_water_consumption_per_capita = $_POST['daily_water_consumption_per_capita'] ?? 0;
     $year = $_POST['year'] ?? "";

    $formula = ($daily_water_consumption_per_capita > 0) ? 10 / $daily_water_consumption_per_capita : 0;
    $office_role = $_SESSION['office_role'];
    $campus = $_SESSION['campus'];
    
    $totalPoints = 0;
    $totalPoints = min(20, max(0, $formula));

    $conn->begin_transaction();

    try {
        $sqlQuery = "INSERT INTO tb_water_consumption_capita (water_consumpt_capita_month, water_consumpt_capita_annum, 
        water_consumpt_capita_day, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";

        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param("ddddss", $monthly_water_consumption_per_capita, $annual_water_consumption_per_capita, $daily_water_consumption_per_capita, $totalPoints, $year, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_water_consumption_capita: " . $stmtQuery->error);
        }

        $sdg_id = 6;
        $indicator_id = 40;
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
            }
        } else {
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
            }
        }

        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '6.2.2 Water consumption per capita'";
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
            $desc = "Submitted data for SDG 6.2.2 - Water consumption per capita for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '6', '6.2.2', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
    } finally {
        $stmtQuery->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        $conn->close();
    }
}
?>
