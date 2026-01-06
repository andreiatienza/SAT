<?php
header('Content-Type: application/json');
require __DIR__ .'/../server/conn.php';
// require_once __DIR__ .'/../helpers/activity_logger.php';
// require_once __DIR__ .'/../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    $year = $_POST['year'] ?? '';
    $working_students = $_POST['working_students'] ?? 0;
    $low_income_working_students = $_POST['low_income_working_students'] ?? 0;
    $low_income_working_stud_percent = $_POST['low_income_working_students_percent'] ?? 0;
    $students_assist = $_POST['students_assist'] ?? 0;
    $amount_paid = $_POST['amout_paid'] ?? 0;
    $low_stud_assist = $_POST['low_stud_assist'] ?? 0;
    $percent_low_stud_assist = (float) ($_POST['percent_low_stud_assist'] ?? 0);

    $form_version = '1.3.4';

    $totalPoints = 0;
    $totalPoints = ($percent_low_stud_assist >= 20) ? 5 : 0;

    $conn->begin_transaction();
    try {
        // Validate inputs
        if (empty($year) || empty($campus)) {
            throw new Exception("Year and campus are required");
        }
        
        // Test database connection
        if (!$conn) {
            throw new Exception("Database connection failed");
        }
        
        // Debug: Log received data
        error_log("SDG1.3.4 Debug - Year: $year, Campus: $campus, Working Students: $working_students");
        error_log("SDG1.3.4 Debug - Session: " . print_r($_SESSION, true));
        
        // Check if record exists in tb_stud_employment
        $checkQuery = "SELECT stud_emp_ID FROM tb_stud_employment WHERE created_year = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkQuery);
        if (!$stmtCheck) {
            throw new Exception("Failed to prepare check query: " . $conn->error);
        }
        $stmtCheck->bind_param("ss", $year, $campus);
        if (!$stmtCheck->execute()) {
            throw new Exception("Failed to execute check query: " . $stmtCheck->error);
        }
        $result = $stmtCheck->get_result();
        $recordExists = $result->num_rows > 0; // Store for later use
        $stmtCheck->close();

        if ($recordExists) {
            // Update existing record in tb_stud_employment
            $updateQuery = "UPDATE tb_stud_employment SET
                                        total_working_stud = ?,
                                        low_income_working = ?,
                                        percent_low_income_working = ?,
                                        total_stud_assist = ?,
                                        total_amount_stiped = ?,
                                        low_stud_assist = ?,
                                        percent_low_stud_assist = ?
                                        WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            if (!$stmtUpdate) {
                throw new Exception("Failed to prepare update query: " . $conn->error);
            }
            $stmtUpdate->bind_param("iidiiidss", $working_students, $low_income_working_students, $low_income_working_stud_percent, $students_assist, $amount_paid, $low_stud_assist, $percent_low_stud_assist, $year, $campus);
            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data in tb_stud_employment: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record in tb_stud_employment
            $insertQuery = "INSERT INTO tb_stud_employment (total_working_stud, low_income_working, percent_low_income_working, total_stud_assist, total_amount_stiped, low_stud_assist, percent_low_stud_assist, created_year, campus)
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            if (!$stmtInsert) {
                throw new Exception("Failed to prepare insert query: " . $conn->error);
            }
            $stmtInsert->bind_param("iidiiidss", $working_students, $low_income_working_students, $low_income_working_stud_percent, $students_assist, $amount_paid, $low_stud_assist, $percent_low_stud_assist, $year, $campus);
            if (!$stmtInsert->execute()) {
                throw new Exception("Error inserting data in tb_stud_employment: " . $stmtInsert->error);
            }
        }

        // Points update - simplified for debugging
        $sdg_id = 1;
        $indicator_id = 18;
        
        // Simple points update without complex checking
        $updatePoints = "INSERT INTO tb_indicator_points (indicator_id, admin_pts, sdg_ID, created_year, campus, form_version) 
                        VALUES (?, ?, ?, ?, ?, ?) 
                        ON DUPLICATE KEY UPDATE admin_pts = VALUES(admin_pts)";
        $stmtPoints = $conn->prepare($updatePoints);
        if (!$stmtPoints) {
            throw new Exception("Failed to prepare points query: " . $conn->error);
        }
        $stmtPoints->bind_param("iisiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus, $form_version);
        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
        }

        $conn->commit();
        
        // Log the activity - temporarily disabled for debugging
        /*
        try {
            // Get user information from session
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            
            // Determine user type using helper function
            $user_type_info = determineUserType($campus);
            $user_type = $user_type_info['user_type'];
            $office_name = $user_type_info['office_name'];
            
            // Create the description
            $action_type = $recordExists ? 'updated' : 'submitted';
            $description = ucfirst($action_type) . " data for SDG 1.3.4 - Student Support Services for year {$year}";
            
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
                '1.3.4',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        */

        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            // For AJAX requests, return JSON
            header('Content-Type: application/json');
            echo json_encode(["success" => true, "message" => "Data saved successfully."]);
        } else {
            // For regular form submissions, redirect back to the form
            header('Location: /components/forms/sdgs/indicators/SDG1/1.3/1.3.4.php?year=' . $year);
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();
        
        // Log the error for debugging
        error_log("SDG1.3.4 Update Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());

        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            // For AJAX requests, return JSON
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            // For regular form submissions, redirect with error parameter
            header('Location: /components/forms/sdgs/indicators/SDG1/1.3/1.3.4.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        if (isset($stmtUpdate) && $stmtUpdate) $stmtUpdate->close();
        if (isset($stmtInsert) && $stmtInsert) $stmtInsert->close();
        if (isset($stmtPoints) && $stmtPoints) $stmtPoints->close();
        if (isset($conn)) $conn->close();
    }
}