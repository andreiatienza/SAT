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
    $tot_religion  = $_POST['total_students'];
    $male_aglipayan  = $_POST['aglipayan_male'];
    $female_aglipayan  = $_POST['aglipayan_female'];
    $aglipayan = $male_aglipayan + $female_aglipayan;
    $male_born_again  = $_POST['born_again_male'];
    $female_born_again  = $_POST['born_again_female'];
    $born_again = $male_born_again + $female_born_again;
    $male_buddhism  = $_POST['buddhism_male'];
    $female_buddhism  = $_POST['buddhism_female'];
    $buddhism = $male_buddhism + $female_buddhism;
    $male_hinduism  = $_POST['hinduism_male'];
    $female_hinduism  = $_POST['hinduism_female'];
    $hinduism = $male_hinduism + $female_hinduism;
    $male_inc  = $_POST['iglesia_ni_cristo_male'];
    $female_inc  = $_POST['iglesia_ni_cristo_female'];
    $iglesia_ni_cristo = $male_inc + $female_inc;
    $male_islam  = $_POST['islam_male'];
    $female_islam  = $_POST['islam_female'];
    $islam = $male_islam + $female_islam;
    $male_jehovah  = $_POST['jehovahs_witnesses_male'];
    $female_jehovah  = $_POST['jehovahs_witnesses_female'];
    $jehovah = $male_jehovah + $female_jehovah;
    $male_latter  = $_POST['latter_day_saints_male'];
    $female_latter  = $_POST['latter_day_saints_female'];
    $latter_day = $male_latter + $female_latter;
    $male_protestant  = $_POST['protestant_male'];
    $female_protestant  = $_POST['protestant_female'];
    $protestant = $male_protestant + $female_protestant;
    $male_catholic  = $_POST['roman_catholic_male'];
    $female_catholic  = $_POST['roman_catholic_female'];
    $catholic = $male_catholic + $female_catholic;
    $male_adventists = (int) $_POST['seventh_day_adventists_male'];
    $female_adventists = (int) $_POST['seventh_day_adventists_female'];
    $adventists = $male_adventists + $female_adventists;
    $male_others = $_POST['others_male'];
    $female_others = $_POST['others_female'];
    $others = $male_others + $female_others;
    $male_others = $_POST['others_male'];
    $female_others = $_POST['others_female'];
    $others = $male_others + $female_others;
    $first_religion = $_POST['first_religion'];
    $first_percent = $_POST['percent_first'];
    $second_religion = $_POST['second_religion'];
    $second_percent = $_POST['percent_second'];
    $third_religion = $_POST['third_religion'];
    $third_percent = $_POST['percent_third'];
    $no_religion = $_POST['no_religion'];
    $percent_no_religion = $_POST['percent_no_religion'];
    

    $year = $_POST['year'];

    $conn->begin_transaction();
    try {
        // Check if record exists
        $checkQuery = "SELECT stud_ID FROM tb_student_religions WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updateQuery = "UPDATE tb_student_religions SET total_students = ?, aglipayan_male = ?, aglipayan_female = ?, aglipayan = ?, born_again_male = ?,
            born_again_female = ?, born_again = ?, buddhism_male = ?, buddhism_female = ?, buddhism = ?, hinduism_male = ?, hinduism_female = ?, hinduism = ?, 
            iglesia_ni_cristo_male = ?, iglesia_ni_cristo_female = ?, iglesia_ni_cristo = ?, islam_male = ?, islam_female = ?, islam = ?, jehovahs_witnesses_male = ?, jehovahs_witnesses_female = ?,
                            jehovahs_witnesses = ?,
                            latter_day_saints_male = ?,
                            latter_day_saints_female = ?,
                            latter_day_saints = ?,
                            protestant_male = ?,
                            protestant_female = ?,
                            protestant = ?,
                            roman_catholic_male = ?,
                            roman_catholic_female = ?,
                            roman_catholic = ?,
                            seventh_day_adventists_male = ?,
                            seventh_day_adventists_female = ?,
                            seventh_day_adventists = ?,
                            others_male = ?,
                            others_female = ?,
                            others = ?,
                            first_religion = ?,
                            percent_first = ?,
                            second_religion = ?,
                            percent_second = ?,
                            third_religion = ?,
                            percent_third = ?,
                            total_no_religion = ?,
                            percent_no_religion = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiisdsdsdidss", $tot_religion, $male_aglipayan, $female_aglipayan, $aglipayan, $male_born_agai,$female_born_again, $born_again, $male_buddhism, $female_buddhism, $buddhism, $male_hinduism, $female_hinduism, $hinduism, $male_inc, $female_inc, $iglesia_ni_cristo, $male_islam, $female_islam, $islam, $male_jehovah, $female_jehovah, $jehovah, $male_latter, $female_latter, $latter_day, $male_protestant, $female_protestant, $protestant, $male_catholic, $female_catholic, $catholic, $male_adventists, $female_adventists, $adventists, $male_others, $female_others, $others, $first_religion, $first_percent, $second_religion, $second_percent, $third_religion, $third_percent, $no_religion, $percent_no_religion, $year, $campus);
            if (! $stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record
            $insertQuery = "INSERT INTO tb_student_religions (total_students, aglipayan_male, aglipayan_female, aglipayan, born_again_male, born_again_female, born_again, buddhism_male, buddhism_female, buddhism, hinduism_male, hinduism_female, hinduism, iglesia_ni_cristo_male, iglesia_ni_cristo_female, iglesia_ni_cristo, islam_male, islam_female, islam, jehovahs_witnesses_male, jehovahs_witnesses_female, jehovahs_witnesses, latter_day_saints_male, latter_day_saints_female, latter_day_saints, protestant_male, protestant_female, protestant, roman_catholic_male, roman_catholic_female, roman_catholic, seventh_day_adventists_male, seventh_day_adventists_female, seventh_day_adventists, others_male, others_female, others, first_religion, percent_first, second_religion, percent_second, third_religion, percent_third, total_no_religion, percent_no_religion, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiisdsdsdidss", $tot_religion, $male_aglipayan, $female_aglipayan, $aglipayan, $male_born_again, $female_born_again, 
                $born_again, $male_buddhism, $female_buddhism, $buddhism, $male_hinduism, $female_hinduism, $hinduism, $male_inc, $female_inc, $iglesia_ni_cristo, $male_islam, $female_islam, $islam, $male_jehovah, $female_jehovah, $jehovah, $male_latter, $female_latter, $latter_day, $male_protestant, $female_protestant, $protestant, $male_catholic, $female_catholic, $catholic, $male_adventists, $female_adventists, $adventists, $male_others, $female_others, $others, $first_religion, $first_percent, $second_religion, $second_percent, $third_religion, $third_percent, $no_religion, $percent_no_religion, $year, $campus);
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
            $description = ucfirst($action_type) . " data for SDG 10.6.1 - Student religious diversity for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '10',
                '10.6.1',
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
            header('Location: /components/forms/sdgs/indicators/SDG10/10.6/10.6.1.php?year=' . $year);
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
            header('Location: /components/forms/sdgs/indicators/SDG10/10.6/10.6.1.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        $conn->close();
    }
}