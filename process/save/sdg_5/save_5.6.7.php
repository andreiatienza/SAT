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


// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
	// Retrieve POST data
	$total_staff_faculty_using_childcare = $_POST['total_staff_faculty_using_childcare'];
	$paid_free_staff_faculty = $_POST['paid_free_staff_faculty'];
	$total_income_from_paid_staff_faculty = $_POST['total_income_from_paid_staff_faculty'];
	
	$year = $_POST['year'] ?? "";

	$office_role = $_SESSION['office_role'];

	// Start a database transaction
	$conn->begin_transaction();

	try {
		// Prepare SQL insert statement
		$sqlQuery = "INSERT INTO tb_childcare_facility_staff_faculty (total_staff_faculty_childcare_facility, compensated, total_amount_income, created_year, campus) VALUES (?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);

		if (!$stmtQuery) {
			throw new Exception("SQL prepare error: " . $conn->error);
		}

		// Bind parameters
		$stmtQuery->bind_param("isiss", $total_staff_faculty_using_childcare, $paid_free_staff_faculty, $total_income_from_paid_staff_faculty, $year, $campus);

		// Execute the statement
		if (!$stmtQuery->execute()) {
			throw new Exception("Execution error: " . $stmtQuery->error);
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.6.7 Childcare facilities for staff and faculty'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);
		$stmtUpdateOffice->execute();

		// Commit the transaction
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
			$description = "Submitted data for SDG 5.6.7 - Childcare facilities for staff and faculty for year {$year}";
			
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
				'5.6.7',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}

		// Return success response
		echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
	} catch (Exception $e) {
		// Rollback the transaction on error
		$conn->rollback();

		// Return error response
		echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
	} finally {
		// Close the prepared statement and database connection
		if (isset($stmtQuery)) {
			$stmtQuery->close();
		}
		$conn->close();
	}
}