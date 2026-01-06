<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

session_start();

if (!isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

$campus = $_SESSION['campus'];

require_once __DIR__ . '/../../process/server/conn.php';
require_once __DIR__ . '/../../process/helpers/activity_logger.php';
require_once __DIR__ . '/../../process/helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $year = isset($_POST['year']) ? (int) $_POST['year'] : date("Y");
    $hunger_male = (int) ($_POST['hunger_male'] ?? 0);
    $hunger_female = (int) ($_POST['hunger_female'] ?? 0);
    $percent_hunger = (float) ($_POST['percent_hunger'] ?? 0);
    $poverty_male = (int) ($_POST['poverty_male'] ?? 0);
    $poverty_female = (int) ($_POST['poverty_female'] ?? 0);
    $percent_poverty = (float) ($_POST['percent_poverty'] ?? 0);

    $total_hunger = $hunger_male + $hunger_female;
    $total_poverty = $poverty_male + $poverty_female;

    $sdg_id = 2;
    $indicator_id = 20;
    $form_version = '2.3.3';

    $newPoints = ($total_hunger == 0) ? 5 : min(100 / $total_hunger, 5);

    $conn->begin_transaction();

    try {
        // Check if record exists
        $check_sql = "SELECT emp_hunger_ID FROM tb_employee_hunger_survey WHERE created_year = ? AND campus = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("is", $year, $campus);
        $check_stmt->execute();
        $check_stmt->store_result();

        if ($check_stmt->num_rows > 0) {
            // Update
            $check_stmt->bind_result($id);
            $check_stmt->fetch();

            $update_sql = "UPDATE tb_employee_hunger_survey SET 
                male_employees_hunger = ?, 
                female_employees_hunger = ?, 
                total_employees_hunger = ?, 
                hunger_percentage = ?, 
                male_employees_weight_loss = ?, 
                female_employees_weight_loss = ?, 
                total_employees_weight_loss = ?, 
                poverty_percentage = ?
                WHERE emp_hunger_ID = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param(
                "iiidiiidi",
                $hunger_male, $hunger_female, $total_hunger, $percent_hunger,
                $poverty_male, $poverty_female, $total_poverty, $percent_poverty,
                $id
            );

            if (!$update_stmt->execute()) {
                throw new Exception("Error updating data: " . $update_stmt->error);
            }
        } else {
            // Insert
            $insert_sql = "INSERT INTO tb_employee_hunger_survey (
                created_year, campus, male_employees_hunger, female_employees_hunger, total_employees_hunger,
                hunger_percentage, male_employees_weight_loss, female_employees_weight_loss,
                total_employees_weight_loss, poverty_percentage
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param(
                "isiiiidiid",
                $year, $campus, $hunger_male, $hunger_female, $total_hunger,
                $percent_hunger, $poverty_male, $poverty_female, $total_poverty, $percent_poverty
            );

            if (!$insert_stmt->execute()) {
                throw new Exception("Error inserting data: " . $insert_stmt->error);
            }
        }

        // Check tb_indicator_points
        $checkPoints = "SELECT admin_pts FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ? AND form_version = ?";
        $stmtPointsCheck = $conn->prepare($checkPoints);
        $stmtPointsCheck->bind_param("isiss", $indicator_id, $year, $sdg_id, $campus, $form_version);
        $stmtPointsCheck->execute();
        $stmtPointsCheck->store_result();

        if ($stmtPointsCheck->num_rows > 0) {
            $updatePoints = "UPDATE tb_indicator_points SET admin_pts = ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ? AND form_version = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("iisiss", $newPoints, $indicator_id, $sdg_id, $year, $campus, $form_version);
        } else {
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, admin_pts, sdg_ID, created_year, campus, form_version)
                             VALUES (?, ?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("iisiss", $indicator_id, $newPoints, $sdg_id, $year, $campus, $form_version);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error saving points: " . $stmtPoints->error);
        }

        $conn->commit();
        
        // Log the activity
        try {
            // Get user information from session
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            
            // Determine user type using helper function
            $user_type_info = determineUserType($campus);
            $user_type = $user_type_info['user_type'];
            $office_name = $user_type_info['office_name'];
            
            // Create the description
            $action_type = ($check_stmt->num_rows > 0) ? 'updated' : 'submitted';
            $description = ucfirst($action_type) . " data for SDG 2.3.3 - Proportion of employees who experience hunger for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '2',
                '2.3.3',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }

        // AJAX or redirect
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            echo json_encode(['success' => true, 'message' => 'Data saved successfully.']);
        } else {
            header("Location: /components/forms/sdgs/indicators/SDG2/2.3/2.3.3.php?year=$year&success=1");
            exit();
        }

    } catch (Exception $e) {
        $conn->rollback();

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
        } else {
            header("Location: /components/forms/sdgs/indicators/SDG2/2.3/2.3.3.php?year=$year&error=" . urlencode($e->getMessage()));
            exit();
        }

    } finally {
        if (isset($check_stmt)) $check_stmt->close();
        if (isset($update_stmt)) $update_stmt->close();
        if (isset($insert_stmt)) $insert_stmt->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtPointsCheck)) $stmtPointsCheck->close();
        $conn->close();
    }

} else {
    echo json_encode(["success" => false, "message" => "Invalid request method. POST required."]);
}