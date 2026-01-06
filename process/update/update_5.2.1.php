<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require __DIR__ .'/../server/conn.php';
require_once __DIR__ .'/../helpers/activity_logger.php';
require_once __DIR__ .'/../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    
    // Validate and sanitize inputs
    $male_stud  = $_POST['male_students'];
    $female_stud  = $_POST['female_students'];
    $tot_stud_degree =  $male_stud + $female_stud;
    $first_gen_male_stud  = $_POST['first_gen_male'];
    $first_gen_female_stud  = $_POST['first_gen_female'];
    $tot_first_gen = $first_gen_male_stud + $first_gen_female_stud;
    $percent_female_stud  = $_POST['percentage_female'];
    $percent_male_stud  = $_POST['percentage_male'];
    $percent_first_gen_female  = $_POST['percentage_first_gen_female'];
    $percent_first_gen_male  = $_POST['percentage_first_gen_male'];
    
    $year = $_POST['year'];
    $sdg_id = 5;
    $indicator_id = 29;
    $form_version = '5.2.1';
    
    $totalPoints = min($percent_first_gen_female / 10, 25);

    $conn->begin_transaction();
    try {
        // Check if record exists for the form version in tb_proportion_first_gen_female_studs
        $checkQuery = "SELECT first_gen_female_ID FROM tb_proportion_first_gen_female_studs WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_proportion_first_gen_female_studs SET 
                            male_studs = ?,
                            female_studs = ?, 
                            total_studs_degree = ?,
                            male_gen_degree = ?,
                            female_gen_degree = ?,
                            total_first_gen_degree = ?,
                            percent_studs_degree_female = ?,
                            percent_studs_degree_male = ?,
                            percent_first_gen_degree_female = ?,
                            percent_first_gen_degree_male = ?,
                            total_points = ?
                            WHERE created_year = ?
                            AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiidddddss", $male_stud, $female_stud, $tot_stud_degree, $first_gen_male_stud, $first_gen_female_stud, $tot_first_gen, $percent_female_stud, $percent_male_stud, $percent_first_gen_female, $percent_first_gen_male, $totalPointsToAdd, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_proportion_first_gen_female_studs (male_studs, female_studs, male_gen_degree, total_studs_degree, female_gen_degree, total_first_gen_degree, percent_studs_degree_female, percent_studs_degree_male, percent_first_gen_degree_female, percent_first_gen_degree_male, total_points, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiidddddss", $male_stud, $female_stud, $tot_stud_degree, $first_gen_male_stud, $first_gen_female_stud, $tot_first_gen, $percent_female_stud, $percent_male_stud, $percent_first_gen_female, $percent_first_gen_male, $totalPointsToAdd, $year, $campus);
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
            $stmtPoints->bind_param("iisiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus, $form_version);
        } else {
            // If no record exists, insert a new one with the form version
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, admin_pts, sdg_ID, created_year, campus, form_version) VALUES (?, ?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("iisiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus, $form_version);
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
            $description = ucfirst($action_type) . " data for SDG 5.2.1 - Proportion of First-Generation Female Students for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '5',
                '5.2.1',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(["success" => true, "message" => "Data saved successfully."]);
        } else {
            header('Location: /components/forms/sdgs/indicators/SDG5/5.2/5.2.1.php?year=' . $year);
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            header('Location: /components/forms/sdgs/indicators/SDG5/5.2/5.2.1.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        $conn->close();
    }
}