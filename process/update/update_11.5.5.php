<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Remove JSON header since we'll be redirecting for non-AJAX requests
// header('Content-Type: application/json');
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
    $housing_male = $_POST['male_housing'];
    $housing_female = $_POST['female_housing'];
    $housing = $housing_male + $housing_female;
    $relatives_male = $_POST['male_living_with_relatives'];
    $relatives_female = $_POST['female_living_with_relatives'];
    $relatives = $relatives_male + $relatives_female;
    $boarding_male = $_POST['male_boarding_house'];
    $boarding_female = $_POST['female_boarding_house'];
    $boarding = $boarding_male + $boarding_female;
    $apartment_male = $_POST['male_rents_apartment'];
    $apartment_female = $_POST['female_rents_apartment'];
    $apartment = $apartment_male + $apartment_female;
    $dorm_male = $_POST['male_dormitory'];
    $dorm_female = $_POST['female_dormitory'];
    $dorm = $dorm_male + $dorm_female;
    $percent_own = $_POST['percentage_own_house'];
    $percent_relative = $_POST['percentage_relatives'];
    $percent_board = $_POST['percentage_board'];
    $percent_apartment= $_POST['percentage_apartment'];
    $percent_dorm = $_POST['percentage_dorm'];

    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT id FROM tb_housing_statistics_emp WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE  tb_housing_statistics_emp_emp SET 
                            own_house_male = ?,
                            own_house_female = ?,
                            own_house = ?,
                            living_with_relatives_male = ?,
                            living_with_relatives_female = ?,
                            living_relatives = ?,
                            boarding_house_male = ?,
                            boarding_house_female = ?, 
                            boarding = ?,
                            apartment_rental_male = ?,
                            apartment_rental_female = ?,
                            apartment = ?,
                            dormitory_male = ?,
                            dormitory_female = ?,
                            dormitory = ?,
                            own_house_percentage = ?,
                            living_with_relatives_percentage = ?,
                            boarding_house_percentage = ?, 
                            apartment_rental_percentage = ?,
                            dormitory_percentage = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiiiiiiidddddss", $housing_male, $housing_female, $housing, $relatives_male, $relatives_female, $relatives, $boarding_male, $boarding_female, $boarding, $apartment_male, $apartment_female, $apartment, $dorm_male, $dorm_female, $dorm, $percent_own, $percent_relative, $percent_board, $percent_apartment, $percent_dorm, $year, $campus);
            if (! $stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_housing_statistics_emp (own_house_male, own_house_female, own_house, living_with_relatives_male, living_with_relatives_female, living_relatives, boarding_house_male, boarding_house_female, boarding, apartment_rental_male, apartment_rental_female, apartment, dormitory_male, dormitory_female, dormitory, own_house_percentage, living_with_relatives_percentage, boarding_house_percentage, apartment_rental_percentage, dormitory_percentage, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiiiiiiidddddss", $housing_male, $housing_female, $housing, $relatives_male, $relatives_female, $relatives, $boarding_male, $boarding_female, $boarding, $apartment_male, $apartment_female, $apartment, $dorm_male, $dorm_female, $dorm, $percent_own, $percent_relative, $percent_board, $percent_apartment, $percent_dorm, $year, $campus);
            if (! $stmtInsert->execute()) {
                throw new Exception("Error inserting data: " . $stmtInsert->error);
            }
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
            $description = ucfirst($action_type) . " data for SDG 11.5.5 - Employee housing statistics for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '11',
                '11.5.5',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            // For AJAX requests, return JSON
            header('Content-Type: application/json');
            echo json_encode(["success" => true, "message" => "Data saved successfully."]);
        } else {
            // For regular form submissions, redirect back to the form
            header('Location: /components/forms/sdgs/indicators/SDG11/11.5/admin_11.5.5.php?year=' . $year);
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();
        
        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            // For AJAX requests, return JSON
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            // For regular form submissions, redirect with error parameter
            header('Location: /components/forms/sdgs/indicators/SDG11/11.5/admin_11.5.5.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}