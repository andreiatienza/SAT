<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
require __DIR__ . '/../server/conn.php';
require_once __DIR__ . '/../helpers/activity_logger.php';
require_once __DIR__ . '/../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['sr_code']) && !isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    $tot_male_stud_hungry = $_POST['hunger_male'];
    $tot_female_stud_hungry = $_POST['hunger_female'];
    $tot_stud_hungry = $tot_male_stud_hungry + $tot_female_stud_hungry;
    $percent_stud_hungry = $_POST['percent_hunger'];
    $tot_male_stud_poverty = $_POST['poverty_male'];
    $tot_female_stud_poverty = $_POST['poverty_female'];
    $tot_stud_poverty = $tot_male_stud_poverty + $tot_female_stud_poverty;
    $percent_stud_poverty = $_POST['percent_poverty'];
    $year = $_POST['year'];

    $sdg_id = 2;
    $indicator_id = 20;
    $form_version = '2.3.1';  // Set the form version

    // Calculate new points (max 5)
    $newTotalPoints = ($tot_stud_hungry == 0) ? 5 : min(100 / $tot_stud_hungry, 5);

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT proportion_ID FROM tb_proportion_studs_hunger WHERE created_year = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_proportion_studs_hunger SET 
                            total_male_hunger = ?,
                            total_female_hunger = ?,
                            total_students_exp_hunger = ?,
                            percent_exp_hunger = ?,
                            total_male_lose_weight = ?,
                            total_female_lose_weight = ?,
                            total_students_lose_weight = ?,
                            percent_losing_weight = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiidss", 
                $tot_male_stud_hungry, 
                $tot_female_stud_hungry, 
                $tot_stud_hungry, 
                $percent_stud_hungry, 
                $tot_male_stud_poverty, 
                $tot_female_stud_poverty, 
                $tot_stud_poverty, 
                $percent_stud_poverty, 
                $year,
                $campus
            );

            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_proportion_studs_hunger (total_male_hunger, total_female_hunger, total_students_exp_hunger, percent_exp_hunger, total_male_lose_weight, total_female_lose_weight, total_students_lose_weight, percent_losing_weight, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiidss", 
                $tot_male_stud_hungry, 
                $tot_female_stud_hungry, 
                $tot_stud_hungry, 
                $percent_stud_hungry, 
                $tot_male_stud_poverty, 
                $tot_female_stud_poverty, 
                $tot_stud_poverty, 
                $percent_stud_poverty, 
                $year,
                $campus
            );

            if (!$stmtInsert->execute()) {
                throw new Exception("Error inserting data: " . $stmtInsert->error);
            }
        }

        // Now, check for the admin points with form version in tb_indicator_points
        $checkIndicator = "SELECT admin_pts, form_version FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ? AND form_version = ?";
        $stmtCheckIndicator = $conn->prepare($checkIndicator);
        $stmtCheckIndicator->bind_param("isiss", $indicator_id, $year, $sdg_id, $campus, $form_version);
        $stmtCheckIndicator->execute();
        $stmtCheckIndicator->store_result();

        $recordExists = $stmtCheckIndicator->num_rows > 0;
        $previousPoints = 0;
        $currentFormVersion = null;
        if ($recordExists) {
            $stmtCheckIndicator->bind_result($previousPoints, $currentFormVersion);
            $stmtCheckIndicator->fetch();
        }
        $stmtCheckIndicator->free_result();

        // Update points dynamically based on form version checking
        if ($recordExists) {
            // If record exists, update the points for this specific form version
            $updatePoints = "UPDATE tb_indicator_points SET admin_pts = ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ? AND form_version = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("iisiss", $newTotalPoints, $indicator_id, $sdg_id, $year, $campus, $form_version);
        } else {
            // If no record exists, insert a new one with the form version
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, admin_pts, sdg_ID, created_year, campus, form_version) VALUES (?, ?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("iisiss", $indicator_id, $newTotalPoints, $sdg_id, $year, $campus, $form_version);
        }

        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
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
            $action_type = ($stmtCheck->num_rows > 0) ? 'updated' : 'submitted';
            $description = ucfirst($action_type) . " data for SDG 2.3.1 - Proportion of students who experience hunger for year {$year}";
            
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
                '2.3.1',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }

        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
                "success" => true, 
                "message" => "Data saved successfully."
            ]);
        } else {
            header('Location: /components/forms/sdgs/indicators/SDG2/2.3/2.3.1.php?year=' . $year . '&success=1');
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            header('Location: /components/forms/sdgs/indicators/SDG2/2.3/2.3.1.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        if (isset($stmtCheck)) $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        $conn->close();
    }
} else {
    // Not a POST request
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "Invalid request method. POST required."]);
}