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
	// Validate and sanitize inputs
	$offers_courses = $_POST['sustainability_courses_offer'] ?? ""; // Use null coalescing to avoid undefined index
	$total_course = $_POST['total_specific_courses'] ?? 0; // Default to 0 if not set
	$course_title = $_POST['course_title'] ?? [];
	$type_course = $_POST['type_course'] ?? [];
	$description = $_POST['description'] ?? [];
	$tol_cost = $_POST['total_cost'] ?? [];
	$fund_src = $_POST['fund_source'] ?? [];
	$office_role = $_SESSION['office_role'];
	$year = $_POST['year'] ?? "";



	$total_points = ($total_course >= 5) ? 5 : $total_course;
	$sdg_id = 17;

	// Start transaction
	$conn->begin_transaction();

	try {
		// Insert total research and points into tb_specific_course
		$sqlQuery = "INSERT INTO tb_specific_course (offers_sustainability_courses, total_sustainability_courses, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("sidiss", $offers_courses, $total_course, $total_points, $sdg_id, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_specific_course: " . $stmtQuery->error);
		}

		$content_id = $conn->insert_id;

		// Prepare to insert each course detail
		$sql = "INSERT INTO tb_specific_course_content (course_id, course_title, course_type, description, total_cost, fund_source, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtResearch = $conn->prepare($sql);

		// Loop through each course entry
		foreach ($course_title as $index => $title_course) {
			$save_type = $type_course[$index] ?? '';
			$save_descrip = $description[$index] ?? ''; // Use a different variable for clarity
			$save_cost = $tol_cost[$index] ?? 0;
			$save_fund = $fund_src[$index] ?? '';

			$stmtResearch->bind_param("isssssss", $content_id, $title_course, $save_type, $save_descrip, $save_cost, $save_fund, $year, $campus);

			if (!$stmtResearch->execute()) {
				throw new Exception("Error inserting into tb_specific_course_content for entry $index: " . $stmtResearch->error);
			}
		}

		// Update points in tb_indicator_points
		$indicator_id = 100; // Assuming indicator ID for Clean Energy
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			// Update existing record
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND SDG_ID = ? AND created_year = ? AND campus = ?";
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
						 WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '17.4.2 Education for SDGs: specific courses on sustainability'";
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
            $desc = "Submitted data for SDG 17.4.2 - Education for SDGs: specific courses on sustainability for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '17', '17.4.2', $conn);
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
		if (isset($stmtResearch)) $stmtResearch->close();
		if (isset($stmtPoints)) $stmtPoints->close();
		if (isset($stmtUpdateOffice)) $stmtUpdateOffice->close();
		$conn->close();
	}
}