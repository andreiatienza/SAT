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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    
    $camp_expe = $_POST['total_expenditure'] ?? 0;
    $budget_allo = (float) ($_POST['budget_utilized_percentage'] ?? 0);
    $total_campus_budj = $_POST['expenditure_allotted_percentage'] ?? 0;
    
    $raw_point = $budget_allo / 100;
    
    $total_points = min($raw_point, 5);
    
    $year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];

    $sdg_id = 11;

		$conn->begin_transaction();

		try {
			$sqlCount = "INSERT INTO tb_budget_expenditure (total_expenditure, budget_utilized_percentage, expenditure_allotted_percentage, total_points, created_year, sdg_ID, campus) VALUES 
			(?, ?, ?, ?, ?, ? , ?)";
			$stmtCount = $conn->prepare($sqlCount);
			$stmtCount->bind_param("ddddsis", $camp_expe, $budget_allo, $total_campus_budj, $total_points, $year, $sdg_id, $campus);
			$stmtCount->execute();
			
            $indicator_id = 70; // Assuming indicator ID for Clean Energy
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '11.4.1 Arts and heritage expenditure'";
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
				$desc = "Submitted data for SDG 11.4.1 - Arts and heritage expenditure for year {$year}";
				logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '11', '11.4.1', $conn);
			} catch (Exception $e) {
				error_log('Error logging activity: ' . $e->getMessage());
			}

			echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
		} catch (Exception $e) {
			$conn->rollback();
			echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
		}
		finally {
		    $stmtCount->close();
		    if (isset($stmtPoints))
		       $stmtPoints->close();
		}
} else {
	echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}