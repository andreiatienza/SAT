<?php

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}


require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    
    
    $male_int = $_POST['male_internal'];
    $female_int = $_POST['female_internal'];
    $male_guest = $_POST['male_guests'];
    $female_guest = $_POST['female_guests'];
    $internal = $_POST['borrowed_by_internal'];
    $guest = $_POST['borrowed_by_guests'];
    
    $year = $_POST['year'] ?? "";

    $office_role = $_SESSION['office_role'];

    $sdg_id = 11;

    $stakeholders = $male_int + $female_int;
    $tol_guest = $male_guest + $female_guest;


    $points = $tol_guest / 2;

    $total_points = ($points >= 25) ? 5 : $points;

    $total_points = min(5, $total_points);

    $conn->begin_transaction();

    try {
       $sqlQuery = "INSERT INTO tb_public_lib (
        internal_stakeholders, male_internal, female_internal, total_guests, 
        male_guests, female_guests, borrowed_by_internal, borrowed_by_guests, total_points, created_year, sdg_ID, campus
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param(
            "iiiiiiiidsis", 
            $stakeholders, $male_int, $female_int, $tol_guest, 
            $male_guest, $female_guest, $internal, $guest, $total_points, $year, $sdg_id, $campus
        );

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_low_carbon: " . $stmtQuery->error);
        }
        
            $indicator_id = 69; // Assuming indicator ID for Clean Energy
                // Check if a record exists in tb_indicator_points
            $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
            $stmtCheck = $conn->prepare($checkIndicator);
            $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
            $stmtCheck->execute();
            $stmtCheck->store_result();
    
            if ($stmtCheck->num_rows > 0) {
                // Update existing record
                $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
                $stmtPoints = $conn->prepare($updatePoints);
                $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
            } else {
                // Insert new record
                $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                $stmtPoints = $conn->prepare($insertPoints);
                $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
            }
    
            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
            }

        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '11.3.2 Public access to libraries'";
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
            $desc = "Submitted data for SDG 11.3.2 - Public access to libraries for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '11', '11.3.2', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        echo json_encode(['status' => 'success','message' => 'Data submitted successfully.']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);
    } finally {
        $stmtQuery->close();
        if (isset($stmtUpdateOffice))
            $stmtUpdateOffice->close();
        if (isset($stmtPoints))
            $stmtPoints->close();
        $conn->close();
    }
}
