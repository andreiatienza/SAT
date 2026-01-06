<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
$local_log_file = __DIR__ . '/debug_log.txt';
ini_set('error_log', $local_log_file);
header('Content-Type: application/json');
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
    $first_year  = $_POST['first_year'];
    $second_year = $_POST['second_year'];
    $third_year  = $_POST['third_year'];
    $fourth_year = $_POST['fourth_year'];
    $fifth_year = $_POST['fifth_year'];

    $stud_rec_tuit_ass_male = $_POST['stud_received_tuition_ass_male'];
    $stud_rec_tuit_ass_female = $_POST['stud_received_tuition_ass_female'];
    $stud_rec_tuit_ass = $stud_rec_tuit_ass_male + $stud_rec_tuit_ass_female;
    
    $priv_fund_scholar = $_POST['private_funded_scholarship'];
    $gov_fund_scholar = $_POST['government_funded_scholarship'];
    $both_scholar = $_POST['both_scholarships'];
    $other_scholar = $_POST['other_scholarships'];
    
    $first_low_inc_stud_male = $_POST['first_low_income_students_male'];
    $first_low_inc_stud_female = $_POST['first_low_income_students_female'];
    $tot_first_low_inc_stud = $first_low_inc_stud_male + $first_low_inc_stud_female;
    
    $sec_low_inc_stud_male = $_POST['second_low_income_students_male'];  
    $sec_low_inc_stud_female = $_POST['second_low_income_students_female'];
    $tot_second_low_inc_stud = $sec_low_inc_stud_male + $sec_low_inc_stud_female;
    
    
    $third_low_inc_stud_male = $_POST['third_low_income_students_male'];
    $third_low_inc_stud_female = $_POST['third_low_income_students_female'];
    $tot_third_low_inc_stud = $third_low_inc_stud_male + $third_low_inc_stud_female;
    
    
    $fourth_low_inc_stud_male = $_POST['fourth_low_income_students_male'];
    $fourth_low_inc_stud_female = $_POST['fourth_low_income_students_female'];
    $tot_fourth_low_inc_stud = $fourth_low_inc_stud_male + $fourth_low_inc_stud_female;
    
    
    $fifth_low_inc_stud_male = $_POST['fifth_low_income_students_male'];
    $fifth_low_inc_stud_female = $_POST['fifth_low_income_students_female'];
    $tot_fifth_low_inc_stud = $fifth_low_inc_stud_male + $fifth_low_inc_stud_female;
    
    
    $first_4ps_mem_male = $_POST['first_mem_4ps_students_male'];
    $first_4ps_mem_female = $_POST['first_mem_4ps_students_female'];
    $tot_first_4ps_mem = $first_4ps_mem_male + $first_4ps_mem_female;
    
    
    $second_4ps_mem_male = $_POST['second_mem_4ps_students_male'];
    $second_4ps_mem_female = $_POST['second_mem_4ps_students_female'];
    $tot_second_4ps_mem = $second_4ps_mem_male + $second_4ps_mem_female;
    
    
    $third_4ps_mem_male = $_POST['third_mem_4ps_students_male'];
    $third_4ps_mem_female = $_POST['third_mem_4ps_students_female'];
    $tot_third_4ps_mem = $third_4ps_mem_male + $third_4ps_mem_female;
    
    
    $fourth_4ps_mem_male = $_POST['fourth_mem_4ps_students_male'];
    $fourth_4ps_mem_female = $_POST['fourth_mem_4ps_students_female'];
    $tot_fourth_4ps_mem = $fourth_4ps_mem_male + $fourth_4ps_mem_female;
    
    
    $fifth_4ps_mem_male = $_POST['fifth_mem_4ps_students_male'];
    $fifth_4ps_mem_female = $_POST['fifth_mem_4ps_students_female'];
    $tot_fifth_4ps_mem = $fifth_4ps_mem_male + $fifth_4ps_mem_female;
    
    
    $low_inc_priv_scholar = $_POST['low_income_private_scholarship'];
    $low_inc_gov_scholar = $_POST['low_income_government_scholarship'];
    $low_inc_both_scholar = $_POST['low_income_both_scholarships'];
    $low_inc_other_scholar = $_POST['low_income_other_scholarships'];
    $year = $_POST['year'];
    
    // Calculate total low-income students
    $totalLowIncomeStudents = 
        $tot_first_low_inc_stud + 
        $tot_second_low_inc_stud + 
        $tot_third_low_inc_stud + 
        $tot_fourth_low_inc_stud + 
        $tot_fifth_low_inc_stud;
        
    // Initialize total points
    $totalPoints = 0;

    // Check conditions and assign points
    if ($totalLowIncomeStudents > 0) {
        // At least 5% of the campus low income students' population received private funded scholarship (4 points)
        if ($low_inc_priv_scholar >= 5) {
            $totalPoints += 4;
        }
    
        // At least 60% of the campus low income students' population received government-funded scholarship (10 points)
        if ($low_inc_gov_scholar >= 60) {
            $totalPoints += 10;
        }
    
        // At least 5% of the campus low income students' population received both government and private funded scholarship (4 points)
        if ($low_inc_both_scholar >= 5) {
            $totalPoints += 4;
        }
    
        // At least 5% of the campus low income students' population received other available scholarship (2 points)
        if ($low_inc_other_scholar >= 5) {
            $totalPoints += 2;
        }
    }
    
    // Define the form version dynamically based on input or logic
    $form_version = '1.2.1';  // Set the version
    
    // Cap the total points at 20
    $totalPoints = min($totalPoints, 20);
    
    // Start transaction
    $conn->begin_transaction();

    try {
        // Check if record exists
        $checkQuery = "SELECT tuition_ID FROM tb_tuition_ass WHERE created_year = ? AND campus = ?";
        $stmtCheck  = $conn->prepare($checkQuery);
        $stmtCheck->bind_param("ss", $year, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Record exists, update it
            $updateQuery = "UPDATE tb_tuition_ass SET
                            overall_first_year = ?,
                            overall_second_year = ?,
                            overall_third_year = ?,
                            overall_fourth_year = ?,
                            overall_fifth_year = ?,
                            stud_received_tuition_ass = ?,
                            stud_received_tuition_ass_male = ?,
                            stud_received_tuition_ass_female = ?,
                            private_funded_scholarship = ?,
                            government_funded_scholarship = ?,
                            both_scholarships = ?,
                            other_scholarships = ?,
                            tot_first_low_income_students = ?,
                            first_low_income_students_male = ?,
                            first_low_income_students_female = ?,
                            tot_second_low_income_students = ?,
                            second_low_income_students_male = ?,
                            second_low_income_students_female = ?,
                            tot_third_low_income_students = ?,
                            third_low_income_students_male = ?,
                            third_low_income_students_female = ?,
                            tot_fourth_low_income_students = ?,
                            fourth_low_income_students_male = ?,
                            fourth_low_income_students_female = ?,
                            tot_fifth_low_income_students = ?,
                            fifth_low_income_students_male = ?,
                            fifth_low_income_students_female = ?,
                            tot_first_mem_4ps_students = ?,
                            first_mem_4ps_students_male = ?,
                            first_mem_4ps_students_female = ?,
                            tot_second_mem_4ps_students = ?,
                            second_mem_4ps_students_male = ?,
                            second_mem_4ps_students_female = ?,
                            tot_third_mem_4ps_students = ?,
                            third_mem_4ps_students_male = ?,
                            third_mem_4ps_students_female = ?,
                            tot_fourth_mem_4ps_students = ?,
                            fourth_mem_4ps_students_male = ?,
                            fourth_mem_4ps_students_female = ?,
                            tot_fifth_mem_4ps_students = ?,
                            fifth_mem_4ps_students_male = ?,
                            fifth_mem_4ps_students_female = ?,
                            low_income_private_scholarship = ?,
                            low_income_government_scholarship = ?,
                            low_income_both_scholarships = ?,
                            low_income_other_scholarships = ?
                            WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("iiiiiiiiddddiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiddddss", 
                $first_year, $second_year, $third_year, $fourth_year, $fifth_year, 
                $stud_rec_tuit_ass, $stud_rec_tuit_ass_male, $stud_rec_tuit_ass_female, 
                $priv_fund_scholar, $gov_fund_scholar, $both_scholar, $other_scholar, 
                $tot_first_low_inc_stud, $first_low_inc_stud_male, $first_low_inc_stud_female, 
                $tot_second_low_inc_stud, $sec_low_inc_stud_male, $sec_low_inc_stud_female, 
                $tot_third_low_inc_stud, $third_low_inc_stud_male, $third_low_inc_stud_female, 
                $tot_fourth_low_inc_stud, $fourth_low_inc_stud_male, $fourth_low_inc_stud_female, 
                $tot_fifth_low_inc_stud, $fifth_low_inc_stud_male, $fifth_low_inc_stud_female, 
                $tot_first_4ps_mem, $first_4ps_mem_male, $first_4ps_mem_female, 
                $tot_second_4ps_mem, $second_4ps_mem_male, $second_4ps_mem_female, 
                $tot_third_4ps_mem, $third_4ps_mem_male, $third_4ps_mem_female, 
                $tot_fourth_4ps_mem, $fourth_4ps_mem_male, $fourth_4ps_mem_female,
                $tot_fifth_4ps_mem, $fifth_4ps_mem_male, $fifth_4ps_mem_female, 
                $low_inc_priv_scholar, $low_inc_gov_scholar, $low_inc_both_scholar, $low_inc_other_scholar, 
                $year, $campus);

            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
            
        } else {
            // No record exists, insert a new one
            $insertQuery = "INSERT INTO tb_tuition_ass (overall_first_year, overall_second_year,
                            overall_third_year, overall_fourth_year, overall_fifth_year, stud_received_tuition_ass, stud_received_tuition_ass_male, stud_received_tuition_ass_female, private_funded_scholarship, government_funded_scholarship, both_scholarships, other_scholarships, tot_first_low_income_students, first_low_income_students_male, first_low_income_students_female, tot_second_low_income_students, second_low_income_students_male, second_low_income_students_female, tot_third_low_income_students, third_low_income_students_male, third_low_income_students_female, tot_fourth_low_income_students, fourth_low_income_students_male, fourth_low_income_students_female, tot_fifth_low_income_students, fifth_low_income_students_male, fifth_low_income_students_female, tot_first_mem_4ps_students, first_mem_4ps_students_male, first_mem_4ps_students_female, tot_second_mem_4ps_students, second_mem_4ps_students_male, second_mem_4ps_students_female, tot_third_mem_4ps_students, third_mem_4ps_students_male, third_mem_4ps_students_female, tot_fourth_mem_4ps_students, fourth_mem_4ps_students_male, fourth_mem_4ps_students_female, tot_fifth_mem_4ps_students, fifth_mem_4ps_students_male, fifth_mem_4ps_students_female, low_income_private_scholarship, low_income_government_scholarship, low_income_both_scholarships, low_income_other_scholarships, created_year, campus)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("iiiiiiiiddddiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiddddss", 
                $first_year, $second_year, $third_year, $fourth_year, $fifth_year, 
                $stud_rec_tuit_ass, $stud_rec_tuit_ass_male, $stud_rec_tuit_ass_female, 
                $priv_fund_scholar, $gov_fund_scholar, $both_scholar, $other_scholar, 
                $tot_first_low_inc_stud, $first_low_inc_stud_male, $first_low_inc_stud_female, 
                $tot_second_low_inc_stud, $sec_low_inc_stud_male, $sec_low_inc_stud_female, 
                $tot_third_low_inc_stud, $third_low_inc_stud_male, $third_low_inc_stud_female, 
                $tot_fourth_low_inc_stud, $fourth_low_inc_stud_male, $fourth_low_inc_stud_female, 
                $tot_fifth_low_inc_stud, $fifth_low_inc_stud_male, $fifth_low_inc_stud_female, 
                $tot_first_4ps_mem, $first_4ps_mem_male, $first_4ps_mem_female, 
                $tot_second_4ps_mem, $second_4ps_mem_male, $second_4ps_mem_female, 
                $tot_third_4ps_mem, $third_4ps_mem_male, $third_4ps_mem_female, 
                $tot_fourth_4ps_mem, $fourth_4ps_mem_male, $fourth_4ps_mem_female, 
                $tot_fifth_4ps_mem, $fifth_4ps_mem_male, $fifth_4ps_mem_female, 
                $low_inc_priv_scholar, $low_inc_gov_scholar, $low_inc_both_scholar, $low_inc_other_scholar, 
                $year, $campus);

            if (!$stmtInsert->execute()) {
                throw new Exception("Error inserting data: " . $stmtInsert->error);
            }
            
        }

        $sdg_id = 1;
        $indicator_id = 11; // Assuming this remains the same
        
        // Now, check for the admin points with the current form version in tb_indicator_points
        $checkIndicator = "SELECT admin_pts FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ? AND form_version = ?";
        $stmtCheckIndicator = $conn->prepare($checkIndicator);
        $stmtCheckIndicator->bind_param("isiss", $indicator_id, $year, $sdg_id, $campus, $form_version);
        $stmtCheckIndicator->execute();
        $stmtCheckIndicator->store_result();

        if ($stmtCheckIndicator->num_rows > 0) {
            // Update existing points for the current form version
            $updatePoints = "UPDATE tb_indicator_points SET admin_pts = ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ? AND form_version = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("iiisss", $totalPoints, $indicator_id, $sdg_id, $year, $campus, $form_version);
            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
            }
        } else {
            // Insert new points record with the current form version
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, admin_pts, sdg_ID, created_year, campus, form_version) VALUES (?, ?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("iisiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus, $form_version);
            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
            }
        }

        $stmtCheckIndicator->close();
        if (isset($stmtPoints)) $stmtPoints->close();

        // Commit transaction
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
            $description = ucfirst($action_type) . " data for SDG 1.2.1 - Tuition assistance for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '1',
                '1.2.1',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
       // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            // Return JSON response for AJAX requests
            echo json_encode(["success" => true, "message" => "Data updated successfully"]);
        } else {
            // Redirect for regular form submissions
            header('Location: /components/forms/sdgs/indicators/SDG1/1.2/1.2.1.php?year=' . $year . '&success=1');
        }
        exit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        error_log("Error in transaction: " . $e->getMessage());
        
        // For AJAX requests, return JSON
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            // For regular form submissions, redirect with error parameter
            header('Location: /components/forms/sdgs/indicators/SDG1/1.2/1.2.1.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
        }
        exit();
    } finally {
        $stmtCheck->close();
        if (isset($stmtUpdate)) $stmtUpdate->close();
        if (isset($stmtInsert)) $stmtInsert->close();
        if (isset($stmtCheckIndicator)) $stmtCheckIndicator->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        $conn->close();
    }
}