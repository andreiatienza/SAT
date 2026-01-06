<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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

// Validate and sanitize inputs
$stud_vouchers = $_POST['student_book_vouchers'] ?? null;
$amount_books = $_POST['total_amount_provided_books'] ?? null;

$computer_vouchers = $_POST['student_computer_vouchers'] ?? null;
$provided_computers = $_POST['total_amount_provided_computers'] ?? null;

$supplies_vouchers = $_POST['student_school_supplies_vouchers'] ?? null;
$provided_supplies = $_POST['total_amount_provided_supplies'] ?? null;

$percentage_receive_study = 
    (($stud_vouchers + 
    $computer_vouchers + 
    $supplies_vouchers) / 3) * 100;

$year = $_POST['year'];

$office_role = $_SESSION['office_role'];

// Define max points
$maxPoints = 5;

$totalPointsToAdd = 0;
// Assign points: 5 if at least one voucher has data, otherwise 0
$totalPointsToAdd = (!empty($stud_vouchers) || !empty($computer_vouchers) || !empty($supplies_vouchers)) ? $maxPoints : 0;


	$sdg_id = 1;

	// Start transaction
	$conn->begin_transaction();

	try {
		// Step 1: Insert the new data
		$sqlQuery = "INSERT INTO tb_vouchers_study_expenses (student_book_vouchers, total_amount_provided_books, 
                    student_computer_vouchers, total_amount_provided_computers, student_school_supplies_vouchers, 
                    total_amount_provided_supplies, student_vouchers_study_expenses, campus, total_points, created_year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

		if ($stmt = $conn->prepare($sqlQuery)) {
			$stmt->bind_param(
				"idididdsds",
				$stud_vouchers,
				$amount_books,
				$computer_vouchers,
				$provided_computers,
				$supplies_vouchers,
				$provided_supplies,
				$percentage_receive_study,
				$campus,
				$totalPointsToAdd,
				$year
			);

			// Execute the statement
			if (!$stmt->execute()) {
				throw new Exception("Error inserting data: " . $stmt->error);
			}

			// Close the statement
		} else {
			throw new Exception("Error preparing statement: " . $conn->error);
		}
		

		// Check if a record exists in tb_indicator_points
		$indicator_id = 11; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND campus = ? AND created_year = ? AND sdg_ID = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("isii", $indicator_id, $campus, $year, $sdg_id);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			// Record exists, update the points
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			$stmtPoints->bind_param("diiis", $totalPointsToAdd, $indicator_id, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
			}
		} else {
			// No record exists, insert a new one
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			$stmtPoints->bind_param("idiis", $indicator_id, $totalPointsToAdd, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
			}
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '1.2.2 Vouchers for study related expenses'";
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
			$description = "Submitted data for SDG 1.2.2 - Vouchers for study related expenses for year {$year}";
			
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
				'1.2.2',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["success" => true, "message" => "Data inserted and points updated successfully."]);
	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		$stmt->close();
		if (isset($stmtUpdateOffice))
			$stmtUpdateOffice->close();
		$conn->close();
	}
}