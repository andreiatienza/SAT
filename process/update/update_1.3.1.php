<?php
header('Content-Type: application/json');
require __DIR__ . '/../server/conn.php';
require_once __DIR__ . '/../helpers/activity_logger.php';
require_once __DIR__ . '/../helpers/user_type_helper.php';

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    $target_low_inc = $_POST['campus_target_low_income_admission'] ?? 0;
    $total_bpa = $_POST['total_bpa'] ?? 0;
    $total_hrm = $_POST['total_hrm'] ?? 0;
    $total_mrm = $_POST['total_mrm'] ?? 0;
    $total_baop = $_POST['total_baop'] ?? 0;
    $total_bsma = $_POST['total_bsma'] ?? 0;
    $total_bsp = $_POST['total_bsp'] ?? 0;
    $total_bac = $_POST['total_bac'] ?? 0;
    $total_bsei = $_POST['total_bsei'] ?? 0;
    $total_bit_et = $_POST['total_bit_et'] ?? 0;
    $total_bit_est = $_POST['total_bit_est'] ?? 0;
    $total_bit_ict = $_POST['total_bit_ict'] ?? 0;
    $total_bit_ct = $_POST['total_bit_ct'] ?? 0;
    $total_bscs = $_POST['total_bscs'] ?? 0;
    $total_bsit = $_POST['total_bsit'] ?? 0;
    $total_bsee = $_POST['total_bsee'] ?? 0;
    $total_bsem = $_POST['total_bsem'] ?? 0;
    $total_bses = $_POST['total_bses'] ?? 0;
    $campus_percent_low = $_POST['campus_percent_low'] ?? 0;
    $year = $_POST['year'] ?? '';

    // Define the form version dynamically based on input or logic
    $form_version = '1.3.1';  // Set the version

    // Calculate new total points
    $totalPoints = ($target_low_inc >= 20) ? 5 : 0;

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
        
        // Check if record exists in tb_admit_low_studs
        $checkQuery = "SELECT admission_stud_ID FROM tb_admit_low_studs WHERE created_year = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkQuery);
        if (!$stmtCheck) {
            throw new Exception("Failed to prepare check query: " . $conn->error);
        }
        $stmtCheck->bind_param("ss", $year, $campus);
        if (!$stmtCheck->execute()) {
            throw new Exception("Failed to execute check query: " . $stmtCheck->error);
        }
        $result = $stmtCheck->get_result();
        $exists = $result->num_rows > 0;
        $recordExists = $exists; // Store for later use
        $stmtCheck->close();

        if ($exists) {
            // Update existing record in tb_admit_low_studs
            $updateQuery = "UPDATE tb_admit_low_studs SET
                                campus_admission_low_income_studs = ?, total_bpa = ?, total_hrm = ?,
                                total_mrm = ?, total_baop = ?, total_bsma = ?, total_bsp = ?, total_bac = ?,
                                total_bsei = ?, total_bit_et = ?, total_bit_est = ?, total_bit_ict = ?,
                                total_bit_ct = ?, total_bscs = ?, total_bsit = ?, total_bsee = ?,
                                total_bsem = ?, total_bses = ?, campus_percent_low = ?, total_points = ? WHERE created_year = ? AND campus = ?";

            $stmtUpdate = $conn->prepare($updateQuery);
            $stmtUpdate->bind_param("diiiiiiiiiiiiiiiiidids",
                $target_low_inc, $total_bpa, $total_hrm, $total_mrm, $total_baop,
                $total_bsma, $total_bsp, $total_bac, $total_bsei, $total_bit_et, $total_bit_est,
                $total_bit_ict, $total_bit_ct, $total_bscs, $total_bsit, $total_bsee, $total_bsem,
                $total_bses, $campus_percent_low, $totalPoints, $year, $campus);

            if (!$stmtUpdate->execute()) {
                throw new Exception("Error updating data: " . $stmtUpdate->error);
            }
        } else {
            // Insert new record in tb_admit_low_studs
            $insertQuery = "INSERT INTO tb_admit_low_studs (
                                campus_admission_low_income_studs, total_bpa, total_hrm, total_mrm,
                                total_baop, total_bsma, total_bsp, total_bac, total_bsei, total_bit_et,
                                total_bit_est, total_bit_ict, total_bit_ct, total_bscs, total_bsit,
                                total_bsee, total_bsem, total_bses, campus_percent_low, total_points, created_year, campus)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtInsert = $conn->prepare($insertQuery);
            $stmtInsert->bind_param("diiiiiiiiiiiiiiiiidids",
                $target_low_inc, $total_bpa, $total_hrm, $total_mrm, $total_baop,
                $total_bsma, $total_bsp, $total_bac, $total_bsei, $total_bit_et, $total_bit_est,
                $total_bit_ict, $total_bit_ct, $total_bscs, $total_bsit, $total_bsee, $total_bsem,
                $total_bses, $campus_percent_low, $totalPoints, $year, $campus);

            if (!$stmtInsert->execute()) {
                throw new Exception("Error inserting data: " . $stmtInsert->error);
            }
        }

        $sdg_id = 1;
        $indicator_id = 15;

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
            $action_type = $recordExists ? 'updated' : 'submitted';
            $description = ucfirst($action_type) . " data for SDG 1.3.1 - Admission Target of Low-Income Students for year {$year}";
            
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
                '1.3.1',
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
            header('Location: /components/forms/sdgs/indicators/SDG1/1.3/admin_1.3.1.php?year=' . $year);
            exit();
        }
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        
        // Log the error for debugging
        error_log("SDG1.3.1 Update Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());

        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            // For AJAX requests, return JSON
            header('Content-Type: application/json');
            echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
        } else {
            // For regular form submissions, redirect with error parameter
            header('Location: /components/forms/sdgs/indicators/SDG1/1.3/admin_1.3.1.php?year=' . $year . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } finally {
        if (isset($stmtUpdate) && $stmtUpdate) $stmtUpdate->close();
        if (isset($stmtInsert) && $stmtInsert) $stmtInsert->close();
        if (isset($stmtPoints) && $stmtPoints) $stmtPoints->close();
        if (isset($stmtCheckIndicator) && $stmtCheckIndicator) $stmtCheckIndicator->close();
        if (isset($stmtCheck) && $stmtCheck) $stmtCheck->close();
        if (isset($conn)) $conn->close();
    }
}