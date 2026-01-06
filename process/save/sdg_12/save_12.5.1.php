<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ./not_authorized.php');
	exit();
}

require '../../server/conn.php';
require_once __DIR__ . '/../../helpers/activity_logger.php';
require_once __DIR__ . '/../../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
    
	$cse_amount = $_POST['cseAmount'];
	$non_cse_amount = $_POST['nonCseAmount'];
	$infrac_amount = $_POST['infrastructureAmount'];
	$services_amount = $_POST['servicesAmount'];
	
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];

    $sdg_id = 12;

		$conn->begin_transaction();

		try {
			$sqlCount = "INSERT INTO tb_campus_procurement (total_cse, total_non_cse, total_infrac_proj, total_service, created_year, sdg_ID, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
			$stmtCount = $conn->prepare($sqlCount);
			$stmtCount->bind_param("iiiisis", $cse_amount, $non_cse_amount, $infrac_amount, $services_amount, $year, $sdg_id, $campus);
			$stmtCount->execute();
			
			
            $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '12.5.1 Campus Procurement'";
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
				$desc = "Submitted data for SDG 12.5.1 - Campus Procurement for year {$year}";
				logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '12', '12.5.1', $conn);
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