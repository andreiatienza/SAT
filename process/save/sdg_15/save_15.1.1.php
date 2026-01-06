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
	$total_research = $_POST['total_research'];
	$research_title = $_POST['research_title'];
	$research_authors = $_POST['author'];
	$year_pub = $_POST['year_publication'];
	$tot_citations = $_POST['total_citations'];
	$year = $_POST['year'] ?? '';

	$office_role = $_SESSION['office_role'];
	$sgd_id = 15;
    $indicator_id = 88; // Assuming a unique indicator ID for SDG 15
	$totalPoints = min(25, $total_research * 10);

	$conn->begin_transaction();

	try {
		// Insert total research and points into tb_research_content
		$sqlQuery = "INSERT INTO tb_research_content (research_on_land_ecosystems, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iiiss", $total_research,  $totalPoints, $sgd_id, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
		}

		$content_id = $conn->insert_id;

		// Insert each research detail
		$sqlResearch = "INSERT INTO tb_researches (content_id, title_of_research, author, year_of_publication, total_citations, created_year, campus, sdg_ID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtResearch = $conn->prepare($sqlResearch);

		foreach ($research_title as $index => $researchTitle) {
			$author = $research_authors[$index];
			$yearPublished = !empty($year_pub[$index]) ? (int) $year_pub[$index] : null;
			$totalCitations = !empty($tot_citations[$index]) ? (float) $tot_citations[$index] : null;

			if (!$researchTitle || !$author || !$yearPublished || !$totalCitations) {
				continue;
			}

			$stmtResearch->bind_param("isssissi", $content_id, $researchTitle, $author, $yearPublished, $totalCitations, $year, $campus, $sgd_id);

			if (!$stmtResearch->execute()) {
				throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtResearch->error);
			}
		}

		// Check and update tb_indicator_points
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("iiis", $indicator_id, $year, $sgd_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			$stmtPoints->bind_param("diiis", $totalPoints, $indicator_id, $sgd_id, $year , $campus);
		} else {
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			$stmtPoints->bind_param("idiis", $indicator_id, $totalPoints, $sgd_id, $year, $campus);
		}

		if (!$stmtPoints->execute()) {
			throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
			LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
			SET ts.isSubmitted = 1
			WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '15.1.1 Research on land ecosystems'";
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
			$desc = "Submitted data for SDG 15.1.1 - Research on land ecosystems for year {$year}";
			logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '15', '15.1.1', $conn);
		} catch (Exception $e) {
			error_log('Error logging activity: ' . $e->getMessage());
		}

		echo json_encode([ 'status' => 'success', 'message' => 'Data submitted successfully.' ]);

	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode([ 'status' => 'error', 'message' => 'Transaction failed: ' . $e->getMessage() ]);
	} finally {
		$stmtQuery->close();
		if (isset($stmtResearch)) {
			$stmtResearch->close();
		}
		if (isset($stmtPoints)) {
			$stmtPoints->close();
		}
		if (isset($stmtUpdateOffice)) {
			$stmtUpdateOffice->close();
		}
		$conn->close();
	}
}