<?php
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	echo json_encode(['success' => false, 'message' => 'Not authorized.']);
	exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
	$staff_acads_stem = $_POST['stem_staff'];
	$staff_acads_medic = $_POST['medicine_staff'];
	$staff_acads_art = $_POST['arts_humanities_staff'];
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];
	$campus = $_SESSION['campus'];
    $sdg_id = 9;

		$conn->begin_transaction();

		try {
    		$sqlCount = "INSERT INTO tb_num_acad_staff (acads_stem, acads_medic, acads_arts, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
			$stmtCount = $conn->prepare($sqlCount);
			$stmtCount->bind_param("iiiiss", $staff_acads_stem, $staff_acads_medic, $staff_acads_art, $sdg_id, $year, $campus);
			$stmtCount->execute();
			
			
            $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '9.3.2 Number of academic staff by subject area'";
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
				$desc = "Submitted data for SDG 9.3.2 - Number of academic staff by subject area for year {$year}";
				logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '9', '9.3.2', $conn);
			} catch (Exception $e) {
				error_log('Error logging activity: ' . $e->getMessage());
			}

			echo json_encode(['success' => true, 'message' => 'Data submitted successfully.']);
		} catch (Exception $e) {
			$conn->rollback();
			echo json_encode(['success' => false, 'message' => 'Failed to save data: ' . $e->getMessage()]);
		}
    } else {
	echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    }