<?php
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
    
    $campus = $_SESSION['campus'] ?? null;
    $let_passers_male = $_POST['let_passers_male'];
    $let_passers_female = $_POST['let_passers_female'];
    $total_let_passers = $let_passers_male + $let_passers_female;

    $bsed_passers_male = $_POST['bsed_passers_male'];
    $bsed_passers_female = $_POST['bsed_passers_female'];
    $bsed_passers = $bsed_passers_male + $bsed_passers_female;

    $beed_passers_male = $_POST['beed_passers_male'];
    $beed_passers_female = $_POST['beed_passers_female'];
    $beed_passers = $beed_passers_male + $beed_passers_female;

    $bped_passers_male = $_POST['bped_passers_male'];
    $bped_passers_female = $_POST['bped_passers_female'];
    $bped_passers = $bped_passers_male + $bped_passers_female;

    $btled_passers_male = $_POST['btled_passers_male'];
    $btled_passers_female = $_POST['btled_passers_female'];
    $btled_passers = $btled_passers_male + $btled_passers_female;

    $percentage_teaching_qualifications = $_POST['percentage_teaching_qualifications'];

    $total_lets = [
        $total_let_passers,
        $bsed_passers,
        $beed_passers,
        $bped_passers,
        $btled_passers
    ];

    $office_role = $_SESSION['office_role'];
     $year = $_POST['year'] ?? "";


    $sdg_id = 4;

    // Count total passers
    $total_passers = array_sum($total_lets);

    // Automatically assign 5 points if there are any LET passers
    $totalPoints = ($total_let_passers > 0) ? 5 : 0;

    $conn->begin_transaction();

    try {
        $sqlQuery = "INSERT INTO tb_proportion_graduates_primary (total_let_passers, total_male_let, total_female_let, 
        total_bsed_passers, total_male_bsed, total_female_bsed, total_beed_passers, total_male_beed, total_female_beed, 
        total_bped_passers, total_male_bped, total_female_bped, total_btled_passers, total_male_btled, total_female_btled, 
        percent_grads_license, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param(
            "iiiiiiiiiiiiiiidiss",
            $total_let_passers,
            $let_passers_male,
            $let_passers_female,
            $bsed_passers,
            $bsed_passers_male,
            $bsed_passers_female,
            $beed_passers,
            $beed_passers_male,
            $beed_passers_female,
            $bped_passers,
            $bped_passers_male,
            $bped_passers_female,
            $btled_passers,
            $btled_passers_male,
            $btled_passers_female,
            $percentage_teaching_qualifications,
            $totalPoints,
            $year, $campus
        );

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_proportion_graduates_primary: " . $stmtQuery->error);
        }

        // Check if a record exists in tb_indicator_points
        $indicator_id = 25; // Assuming you have an indicator ID to check
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Record exists, update the points
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
            }
        } else {
            // No record exists, insert a new one
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
            }
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '4.2.2 Proportion of graduates with teaching qualifications to teach at primary level'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);
        $stmtUpdateOffice->execute();

        $conn->commit();
        
        // Log the activity
        try {
            // Get user information from session
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            
            // Since this is an office form, the user type is always 'Office'
            $user_type = 'Office';
            $office_name = $office_role; // Use the office role as office name
            
            // Create the description
            $description = "Submitted data for SDG 4.2.2 - Proportion of graduates with teaching qualifications to teach at primary level for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '4',
                '4.2.2',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
    } finally {
        $stmtQuery->close();
        if (isset($stmtPoints))
            $stmtPoints->close();
        if (isset($stmtUpdateOffice))
            $stmtUpdateOffice->close();
    }
}