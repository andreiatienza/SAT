<?php
header('Content-Type: application/json');
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();

if (!isset($_SESSION['office_role']) || !isset($_SESSION['campus'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access or missing campus']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get campus from session
    $campus = $_SESSION['campus'];
    $office_role = $_SESSION['office_role'];

    // Assuming these arrays are coming from your form
    $total_free_access = $_POST['total_free_access'];
    $year = $_POST['year'] ?? "";

    // Validate required fields
    if (empty($year) || empty($campus)) {
        echo json_encode(['success' => false, 'message' => 'Year and campus are required']);
        exit();
    }

    $ppa_title = $_POST['ppa_title'] ?? [];
    $ppa_description = $_POST['ppa_description'] ?? [];
    $total_cost = $_POST['total_cost'] ?? [];
    $fund_source = $_POST['fund_source'] ?? [];

    $sdg_id = 4;
    $subindicator = '4.3.1';

    $formula = $total_free_access / 2;
    $totalPoints = min($formula, 5);

    // Start transaction
    $conn->begin_transaction();

    try {

        // Insert total points into tb_ppa_contents
        $sqlQuery = "INSERT INTO tb_ppa_contents (total_free_access_public, total_points, sdg_ID, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param("idisss", $total_free_access, $totalPoints, $sdg_id, $year, $subindicator, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_ppa_contents: " . $stmtQuery->error);
        }

        // Get the last inserted ID (primary key)
        $ppa_contents_ID = $conn->insert_id;

        // Step 3: Insert participation details into tb_participation_policy
        $sqlDetailQuery = "INSERT INTO tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, subindicator_no, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtDetailQuery = $conn->prepare($sqlDetailQuery);

        foreach ($ppa_title as $index => $ppaTitle) {
            $ppaDesc = $ppa_description[$index];
            $totalCost = $total_cost[$index];
            $fundSource = $fund_source[$index];
            $subIndicator = $subindicator;

            // Bind parameters and execute for each participation entry
            $stmtDetailQuery->bind_param("isssssss", $ppa_contents_ID, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $subIndicator, $year, $campus);
            if (!$stmtDetailQuery->execute()) {
                throw new Exception("Error inserting into tb_ppa_details: " . $stmtDetailQuery->error);
            }
        }

        // Check if a record exists in tb_indicator_points
        $indicator_id = 26; // Assuming you have an indicator ID to check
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '4.3.1 Public resources (lifelong learning)'";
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
            $description = "Submitted data for SDG 4.3.1 - Public resources (lifelong learning) for year {$year}";
            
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
                '4.3.1',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
        
        echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        error_log("Error in save_4.3.1.php: " . $e->getMessage());
        echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
    } finally {
        // Close prepared statements
        if (isset($stmtQuery))
            $stmtQuery->close();
        if (isset($stmtDetailQuery))
            $stmtDetailQuery->close();
        if (isset($stmtPoints))
            $stmtPoints->close();
        if (isset($stmtUpdateOffice))
            $stmtUpdateOffice->close();
        $conn->close();
    }
}