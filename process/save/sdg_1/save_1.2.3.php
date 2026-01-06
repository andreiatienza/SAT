<?php

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
    header('Location: ../../../not_authorized.php');
    exit();
}

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
    // Validate and sanitize inputs
    $total_student= $_POST['student_support'] ?? 0; // Ensure this is an integer

    $ppa_title = $_POST['ppa_title'] ?? [];
    $ppadescription = $_POST['ppadescription'] ?? [];
    $tol_cost = $_POST['total_cost'] ?? [];
    $fund_src = $_POST['fund_source'] ?? [];

    $office_role = $_SESSION['office_role'];
    
    $year = $_POST['year'] ?? "";
    
    $subindicator_id = '1.2.3';

    $sdg_id = 1;

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert total research and points into tb_research_content
        $sqlQuery = "INSERT INTO tb_ppa_contents (total_low_income_support, sdg_ID, created_year, subindicator_no, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        $stmtQuery->bind_param("iisss", $total_student, $sdg_id, $year, $subindicator_id, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
        }

        $content_id = $conn->insert_id;

        // Prepare to insert each research detail
        $sql = "INSERT INTO  tb_ppa_details (ppa_contents_ID, title, short_description, total_cost, fund_source, subindicator_no, created_year, campus)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtResearch = $conn->prepare($sql);

        // Loop through each research entry
        foreach ($ppa_title as $index => $save_collab) {
            $save_descript = $ppadescription[$index]; // Use a different variable for clarity
            $save_cost = $tol_cost[$index];
            $save_fund = $fund_src[$index];

            $stmtResearch->bind_param("issdssss", $content_id, $save_collab, $save_descript, $save_cost, $save_fund, $subindicator_id, $year, $campus);

            if (!$stmtResearch->execute()) {
                throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtResearch->error);
            }
        }

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '1.2.3 Other low-income support for students'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }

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
            $description = "Submitted data for SDG 1.2.3 - Other low-income support for students for year {$year}";
            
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
                '1.2.3',
                $conn
            );
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }

        // Success response
        echo json_encode([
            'status' => 'success',
            'message' => 'Data successfully saved.'
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();

        // Error response
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);
    } finally {
        // Close prepared statements
        $stmtQuery->close();
        if (isset($stmtResearch)) {
            $stmtResearch->close();
        }
        if (isset($stmtUpdateOffice)) {
            $stmtUpdateOffice->close();
        }
        $conn->close();
    }
}
