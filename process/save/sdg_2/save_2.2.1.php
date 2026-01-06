<?php
    header('Content-Type: application/json');
    require_once '../../server/conn.php';
    require_once '../../helpers/activity_logger.php';
    require_once '../../helpers/user_type_helper.php';

    session_start();

    if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        
        $campus = $_SESSION['campus'] ?? null;
        $stmtQuery = null;
        $stmtCheck = null;
        $stmtUpdateOffice = null;
        $transaction_started = false;

        try {
            // Get and validate year
            $year = isset($_POST['year']) ? $_POST['year'] : '';
            
            // Get and validate food waste values - matching form field names
            $jan_waste = isset($_POST['total_food_waste_campus_jan']) ? (float)$_POST['total_food_waste_campus_jan'] : 0;
            $feb_waste = isset($_POST['total_food_waste_campus_feb']) ? (float)$_POST['total_food_waste_campus_feb'] : 0;
            $mar_waste = isset($_POST['total_food_waste_campus_mar']) ? (float)$_POST['total_food_waste_campus_mar'] : 0;
            $apr_waste = isset($_POST['total_food_waste_campus_apr']) ? (float)$_POST['total_food_waste_campus_apr'] : 0;
            $may_waste = isset($_POST['total_food_waste_campus_may']) ? (float)$_POST['total_food_waste_campus_may'] : 0;
            $jun_waste = isset($_POST['total_food_waste_campus_jun']) ? (float)$_POST['total_food_waste_campus_jun'] : 0;
            $jul_waste = isset($_POST['total_food_waste_campus_jul']) ? (float)$_POST['total_food_waste_campus_jul'] : 0;
            $aug_waste = isset($_POST['total_food_waste_campus_aug']) ? (float)$_POST['total_food_waste_campus_aug'] : 0;
            $sep_waste = isset($_POST['total_food_waste_campus_sep']) ? (float)$_POST['total_food_waste_campus_sep'] : 0;
            $oct_waste = isset($_POST['total_food_waste_campus_oct']) ? (float)$_POST['total_food_waste_campus_oct'] : 0;
            $nov_waste = isset($_POST['total_food_waste_campus_nov']) ? (float)$_POST['total_food_waste_campus_nov'] : 0;
            $dec_waste = isset($_POST['total_food_waste_campus_dec']) ? (float)$_POST['total_food_waste_campus_dec'] : 0;

            $office_role = $_SESSION['office_role'];
            $sdg_id = 2; // Changed to SDG 2 since this is for food waste

            // Calculate total food waste
            $monthly_totals = [
                $jan_waste, $feb_waste, $mar_waste, $apr_waste, $may_waste, $jun_waste,
                $jul_waste, $aug_waste, $sep_waste, $oct_waste, $nov_waste, $dec_waste
            ];
            $total_food_waste = array_sum($monthly_totals);

            // Start transaction
            $conn->autocommit(FALSE);
            $transaction_started = true;

            // Insert food waste data
            $sqlQuery = "INSERT INTO tb_total_campus_food_waste 
                        (jan_waste, feb_waste, mar_waste, apr_waste, may_waste, jun_waste, 
                         jul_waste, aug_waste, sep_waste, oct_waste, nov_waste, dec_waste, 
                         total_food_waste, created_year, campus) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtQuery = $conn->prepare($sqlQuery);
            if (!$stmtQuery) {
                throw new Exception("Prepare failed: " . $conn->error);
            }

            $stmtQuery->bind_param(
                "dddddddddddddss",
                $jan_waste, $feb_waste, $mar_waste, $apr_waste, $may_waste, $jun_waste,
                $jul_waste, $aug_waste, $sep_waste, $oct_waste, $nov_waste, $dec_waste,
                $total_food_waste, $year, $campus
            );

            if (!$stmtQuery->execute()) {
                throw new Exception("Error inserting food waste data: " . $stmtQuery->error);
            }

            // Update saved indicators
            $updateOffice = "UPDATE tb_saved_indicators ts
                            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                            SET ts.isSubmitted = 1
                            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '2.2.1 Total campus food waste'";
            
            $stmtUpdateOffice = $conn->prepare($updateOffice);
            if (!$stmtUpdateOffice) {
                throw new Exception("Prepare failed for update office: " . $conn->error);
            }
            
            $stmtUpdateOffice->bind_param("ss", $office_role, $campus);
            $stmtUpdateOffice->execute();

            // Commit transaction
            if (!$conn->commit()) {
                throw new Exception("Commit failed");
            }
            
            $conn->autocommit(TRUE);
            
            // Log the activity
            try {
                // Get user information from session
                $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
                $user_name = $_SESSION['name'] ?? 'Unknown User';
                
                // Since this is an office form, the user type is always 'Office'
                $user_type = 'Office';
                $office_name = $office_role; // Use the office role as office name
                
                // Create the description
                $description = "Submitted data for SDG 2.2.1 - Total campus food waste for year {$year}";
                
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
                    '2.2.1',
                    $conn
                );
            } catch (Exception $e) {
                error_log("Error logging activity: " . $e->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'Data submitted successfully']);

        } catch (Exception $e) {
            if ($conn && $transaction_started) {
                $conn->rollback();
                $conn->autocommit(TRUE);
            }
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        } finally {
            if (isset($stmtQuery)) $stmtQuery->close();
            if (isset($stmtCheck)) $stmtCheck->close();
            if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
            $conn->close();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    }