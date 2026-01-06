<?php

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $campus = $_SESSION['campus'] ?? null;
    // Correcting the variable name
    $energy_audit = $_POST['energy_audit'];
    $year = $_POST['year'] ?? "";

    // Calculate total points based on the energy_audit string
    $total_points = ($energy_audit === 'Yes') ? 5 : 0;

    $office_role = $_SESSION['office_role'];
    

    $sdg_id = 7;

    // Start transaction
    $conn->begin_transaction();

    try {
        // SQL query to insert into tb_energy_waste_indetification
        $sqlQuery = "INSERT INTO tb_energy_waste_indetification (energy_audit, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";

        $stmtQuery = $conn->prepare($sqlQuery);

        // Bind the parameters
        $stmtQuery->bind_param("sdiss", $energy_audit, $total_points, $sdg_id, $year, $campus);

        // Execute the statement
        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_energy_waste_indetification: " . $stmtQuery->error);
        }

            $indicator_id = 45; // Assuming indicator ID for Clean Energy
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

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '7.2.5 Energy wasted identification'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }

        // Commit transaction
        $conn->commit();

        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_type = 'Office';
            $office_name = $office_role;
            $desc = "Submitted data for SDG 7.2.5 - Energy wasted identification for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '7', '7.2.5', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        // Success response
        echo json_encode([
            'status' => 'success',
            'message' => 'Data submitted successfully.'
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
        if (isset($stmtUpdateOffice)) {
            $stmtUpdateOffice->close();
        }
        $conn->close();
    }
}
