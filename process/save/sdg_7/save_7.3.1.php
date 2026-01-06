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
    // Validate and sanitize inputs
    $year = $_POST['year'] ?? "";
    
    $jan_energy = $_POST['january_energy_used'];
    $feb_energy = $_POST['february_energy_used'];
    $mar_energy = $_POST['march_energy_used'];
    $apr_energy = $_POST['april_energy_used'];
    $may_energy = $_POST['may_energy_used'];
    $jun_energy = $_POST['june_energy_used'];
    $jul_energy = $_POST['july_energy_used'];
    $aug_energy = $_POST['august_energy_used'];
    $sep_energy = $_POST['september_energy_used'];
    $oct_energy = $_POST['october_energy_used'];
    $nov_energy = $_POST['november_energy_used'];
    $dec_energy = $_POST['december_energy_used'];
    
    $monthly_totals = [
        $jan_energy, $feb_energy, $mar_energy, $apr_energy, $may_energy, $jun_energy,
        $jul_energy, $aug_energy, $sep_energy, $oct_energy, $nov_energy, $dec_energy
    ];
    
    $avg_used_energy = array_sum($monthly_totals) / 12;
    
    $office_role = $_SESSION['office_role'];

    $sdg_id = 7;

    // Start transaction
    $conn->begin_transaction();
    try {
        // SQL query to insert into low_carbon_energy_tracking
        $sqlQuery = "INSERT INTO tb_energy_used 
                (en_jan, en_feb, en_mar, en_apr, en_may, en_jun, en_jul, en_aug,
                en_sep, en_oct, en_nov, en_dec, energy_ay_mth, created_year, sdg_ID, campus) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sqlQuery);

        if ($stmt === false) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param(
            "dddddddddddddsis",
        $jan_energy, $feb_energy, $mar_energy, $apr_energy, $may_energy, $jun_energy,
        $jul_energy, $aug_energy, $sep_energy, $oct_energy, $nov_energy, $dec_energy,
        $avg_used_energy, $year, $sdg_id, $campus
        );

        // Execute the statement
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '7.3.1 Total energy used'";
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
            $desc = "Submitted data for SDG 7.3.1 - Total energy used for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '7', '7.3.1', $conn);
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
        if (isset($stmt))
            $stmt->close(); // Close the main prepared statement
        if (isset($stmtUpdateOffice))
            $stmtUpdateOffice->close(); // Close the update prepared statement
        $conn->close(); // Close the database connection
    }

}