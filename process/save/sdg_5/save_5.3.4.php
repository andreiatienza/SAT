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

    $total_ppas_women = $_POST['total_ppas_women'] ?? 0;
    $internal_ppas = $_POST['internal_ppas'] ?? 0;
    $external_ppas = $_POST['external_ppas'] ?? 0;

    $ppa_title = $_POST['ppa_title'] ?? [];
    $ppa_description = $_POST['ppa_description'] ?? [];
    $total_cost = $_POST['total_cost'] ?? [];
    $fund_source = $_POST['fund_source'] ?? [];

    $formula = $total_ppas_women / 2;
    $totalPoints = min($formula, 3);

    $office_role = $_SESSION['office_role'];

    $sdg_id = 5;
    $indicator_id = 30;
    $year = $_POST['year'] ?? "";

    try {
        $conn->begin_transaction();

        // Insert into tb_women_access_scheme
        $sqlCount = "INSERT INTO tb_women_access_scheme (total_ppas_exclusive_women, number_internal_ppa, number_external_ppa, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtCount = $conn->prepare($sqlCount);
        $stmtCount->bind_param("iiidss", $total_ppas_women, $internal_ppas, $external_ppas, $totalPoints, $year, $campus);
        $stmtCount->execute();

        $women_id = $conn->insert_id;

        // Insert into tb_women_access_scheme_ppa
        $sqlPPA = "INSERT INTO tb_women_access_scheme_ppa (women_id, title, short_description, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtPPA = $conn->prepare($sqlPPA);

        foreach ($ppa_title as $index => $ppaTitle) {
            $ppaDesc = $ppa_description[$index];
            $totalCost = $total_cost[$index];
            $fundSource = $fund_source[$index];

            $stmtPPA->bind_param("issssss", $women_id, $ppaTitle, $ppaDesc, $totalCost, $fundSource, $year, $campus);
            $stmtPPA->execute();
        }

        // Check if indicator points record exists
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update points
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert points
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
        }
        $stmtPoints->execute();

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.3.4 Women’s access schemes (Internal/External)'";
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
            $description = "Submitted data for SDG 5.3.4 - Women's access schemes (Internal/External) for year {$year}";
            
            // Log the activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'answer_sdg',
                $description,
                '5',
                '5.3.4',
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
        $stmtCount->close();
        if (isset($stmtPPA)) $stmtPPA->close();
        if (isset($stmtCheck)) $stmtCheck->close();
        if (isset($stmtPoints)) $stmtPoints->close();
        if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();

        $conn->close();
    }
}
