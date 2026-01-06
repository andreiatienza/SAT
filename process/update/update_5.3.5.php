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
    $year = $_POST['year'];
    
    // Student counts
    $male_dominated_1 = $_POST['male_dominated_1'];
    $male_dominated_2 = $_POST['male_dominated_2'];
    $male_dominated_3 = $_POST['male_dominated_3'];
    $male_dominated_4 = $_POST['male_dominated_4'];
    $male_dominated_5 = $_POST['male_dominated_5'];
    
    $female_dominated_1 = $_POST['female_dominated_1'];
    $female_dominated_2 = $_POST['female_dominated_2'];
    $female_dominated_3 = $_POST['female_dominated_3'];
    $female_dominated_4 = $_POST['female_dominated_4'];
    $female_dominated_5 = $_POST['female_dominated_5'];
    
    $least_male_dominated_1 = $_POST['least_male_dominated_1'] ?? 0;
    $least_male_dominated_2 = $_POST['least_male_dominated_2'] ?? 0;
    $least_male_dominated_3 = $_POST['least_male_dominated_3'] ?? 0;
    $least_male_dominated_4 = $_POST['least_male_dominated_4'] ?? 0;
    $least_male_dominated_5 = $_POST['least_male_dominated_5'] ?? 0;
    
    $least_female_dominated_1 = $_POST['least_female_dominated_1'] ?? 0;
    $least_female_dominated_2 = $_POST['least_female_dominated_2'] ?? 0;
    $least_female_dominated_3 = $_POST['least_female_dominated_3'] ?? 0;
    $least_female_dominated_4 = $_POST['least_female_dominated_4'] ?? 0;
    $least_female_dominated_5 = $_POST['least_female_dominated_5'] ?? 0;

    // Program names
    $male_dom_one_program = $_POST['programMaleDominated1'] ?? '';
    $male_dom_two_program = $_POST['programMaleDominated2'] ?? '';
    $male_dom_three_program = $_POST['programMaleDominated3'] ?? '';
    $male_dom_four_program = $_POST['programMaleDominated4'] ?? '';
    $male_dom_five_program = $_POST['programMaleDominated5'] ?? '';

    $female_dom_one_program = $_POST['programFemaleDominated1'] ?? '';
    $female_dom_two_program = $_POST['programFemaleDominated2'] ?? '';
    $female_dom_three_program = $_POST['programFemaleDominated3'] ?? '';
    $female_dom_four_program = $_POST['programFemaleDominated4'] ?? '';
    $female_dom_five_program = $_POST['programFemaleDominated5'] ?? '';

    $male_least_one_program = $_POST['programLeastMaleDominated1'] ?? '';
    $male_least_two_program = $_POST['programLeastMaleDominated2'] ?? '';
    $male_least_three_program = $_POST['programLeastMaleDominated3'] ?? '';
    $male_least_four_program = $_POST['programLeastMaleDominated4'] ?? '';
    $male_least_five_program = $_POST['programLeastMaleDominated5'] ?? '';

    $female_least_one_program = $_POST['programLeastFemaleDominated1'] ?? '';
    $female_least_two_program = $_POST['programLeastFemaleDominated2'] ?? '';
    $female_least_three_program = $_POST['programLeastFemaleDominated3'] ?? '';
    $female_least_four_program = $_POST['programLeastFemaleDominated4'] ?? '';
    $female_least_five_program = $_POST['programLeastFemaleDominated5'] ?? '';

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT courses_ID FROM tb_dominant_cources WHERE created_year = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_dominant_cources SET 
                male_dom_one = ?, male_dom_two = ?, male_dom_three = ?, male_dom_four = ?, male_dom_five = ?,
                female_dom_one = ?, female_dom_two = ?, female_dom_three = ?, female_dom_four = ?, female_dom_five = ?,
                male_least_one = ?, male_least_two = ?, male_least_three = ?, male_least_four = ?, male_least_five = ?,
                female_least_one = ?, female_least_two = ?, female_least_three = ?, female_least_four = ?, female_least_five = ?,
                male_dom_one_program = ?, male_dom_two_program = ?, male_dom_three_program = ?, male_dom_four_program = ?, male_dom_five_program = ?,
                female_dom_one_program = ?, female_dom_two_program = ?, female_dom_three_program = ?, female_dom_four_program = ?, female_dom_five_program = ?,
                male_least_one_program = ?, male_least_two_program = ?, male_least_three_program = ?, male_least_four_program = ?, male_least_five_program = ?,
                female_least_one_program = ?, female_least_two_program = ?, female_least_three_program = ?, female_least_four_program = ?, female_least_five_program = ?
                WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param(
                "ssssssssssssssssssssssssssssssssssssssssss",
                $male_dominated_1, $male_dominated_2, $male_dominated_3, $male_dominated_4, $male_dominated_5,
                $female_dominated_1, $female_dominated_2, $female_dominated_3, $female_dominated_4, $female_dominated_5,
                $least_male_dominated_1, $least_male_dominated_2, $least_male_dominated_3, $least_male_dominated_4, $least_male_dominated_5,
                $least_female_dominated_1, $least_female_dominated_2, $least_female_dominated_3, $least_female_dominated_4, $least_female_dominated_5,
                $male_dom_one_program, $male_dom_two_program, $male_dom_three_program, $male_dom_four_program, $male_dom_five_program,
                $female_dom_one_program, $female_dom_two_program, $female_dom_three_program, $female_dom_four_program, $female_dom_five_program,
                $male_least_one_program, $male_least_two_program, $male_least_three_program, $male_least_four_program, $male_least_five_program,
                $female_least_one_program, $female_least_two_program, $female_least_three_program, $female_least_four_program, $female_least_five_program,
                $year, $campus
            );
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_dominant_cources (
                male_dom_one, male_dom_two, male_dom_three, male_dom_four, male_dom_five,
                female_dom_one, female_dom_two, female_dom_three, female_dom_four, female_dom_five,
                male_least_one, male_least_two, male_least_three, male_least_four, male_least_five,
                female_least_one, female_least_two, female_least_three, female_least_four, female_least_five,
                male_dom_one_program, male_dom_two_program, male_dom_three_program, male_dom_four_program, male_dom_five_program,
                female_dom_one_program, female_dom_two_program, female_dom_three_program, female_dom_four_program, female_dom_five_program,
                male_least_one_program, male_least_two_program, male_least_three_program, male_least_four_program, male_least_five_program,
                female_least_one_program, female_least_two_program, female_least_three_program, female_least_four_program, female_least_five_program,
                created_year, campus)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param(
                "ssssssssssssssssssssssssssssssssssssssssss",
                $male_dominated_1, $male_dominated_2, $male_dominated_3, $male_dominated_4, $male_dominated_5,
                $female_dominated_1, $female_dominated_2, $female_dominated_3, $female_dominated_4, $female_dominated_5,
                $least_male_dominated_1, $least_male_dominated_2, $least_male_dominated_3, $least_male_dominated_4, $least_male_dominated_5,
                $least_female_dominated_1, $least_female_dominated_2, $least_female_dominated_3, $least_female_dominated_4, $least_female_dominated_5,
                $male_dom_one_program, $male_dom_two_program, $male_dom_three_program, $male_dom_four_program, $male_dom_five_program,
                $female_dom_one_program, $female_dom_two_program, $female_dom_three_program, $female_dom_four_program, $female_dom_five_program,
                $male_least_one_program, $male_least_two_program, $male_least_three_program, $male_least_four_program, $male_least_five_program,
                $female_least_one_program, $female_least_two_program, $female_least_three_program, $female_least_four_program, $female_least_five_program,
                $year, $campus
            );
            if (!$stmtInsert->execute()) {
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
            $description = ucfirst($action_type) . " data for SDG 5.3.5 - Women's Application in Underrepresented Subjects for year {$year}";
            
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
                '5.3.5',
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
            header('Location: /components/forms/sdgs/indicators/SDG5/5.3/admin_5.3.5.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG5/5.3/admin_5.3.5.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}