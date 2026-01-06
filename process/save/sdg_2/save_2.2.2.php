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
    $waste_month = floatval($_POST['food_waste_monthly']); // Ensure numeric value
    $waste_annum = floatval($_POST['food_waste_annually']); // Ensure numeric value
    
    $year = $_POST['year'] ?? ''; // Ensure this is a single value, not an array
    
    $office_role = $_SESSION['office_role'];
    $sdg_id = 2;
    $indicator_id = 19;

    // Calculate score based on waste per capita per month
    if ($waste_month <= 0.4) {
        $total_points = 25;
    } elseif ($waste_month <= 0.5) {
        $total_points = 20;
    } elseif ($waste_month <= 0.6) {
        $total_points = 15;
    } elseif ($waste_month <= 0.7) {
        $total_points = 10;
    } else {
        $total_points = 0;
    }

    $conn->begin_transaction();

    try {
        // Insert data including the calculated score
        $sqlQuery = "INSERT INTO tb_food_waste_capita (capita_per_month, capita_per_annum, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param("dddss", $waste_month, $waste_annum, $total_points, $year, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_food_waste_capita: " . $stmtQuery->error);
        }
        
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Record exists, update the points
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiis", $total_points, $indicator_id, $sdg_id, $year, $campus); // Use $total_points here

            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
            }
        } else {
            // No record exists, insert a new one
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiis", $indicator_id, $total_points, $sdg_id, $year, $campus); // Use $total_points here

            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
            }
        }

        // Update submission status
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ?
            AND ts.saved_indicators = '2.2.2 Food waste per capita'";

        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);
        $stmtUpdateOffice->execute();

        // Commit transaction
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
            $description = "Submitted data for SDG 2.2.2 - Food waste per capita for year {$year}";
            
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
                '2.2.2',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        echo json_encode(["success" => true, "message" => "Data submitted successfully.", "score" => $total_points]);
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
    } finally {
        // Close prepared statements
        if (isset($stmtQuery)) $stmtQuery->close();
        if (isset($stmtCheck)) $stmtCheck->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
        if ($conn) $conn->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}