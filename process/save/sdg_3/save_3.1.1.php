<?php
// Start output buffering to prevent any unwanted output
ob_start();

// Set error reporting to prevent PHP errors from corrupting JSON
error_reporting(0);
ini_set('display_errors', 0);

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
    
    // Clear any output buffer
    ob_clean();
    
    $campus = $_SESSION['campus'] ?? null;
    $office_role = $_SESSION['office_role'] ?? null;

    // Validate required session data
    if (!$campus || !$office_role) {
        echo json_encode(["success" => false, "message" => "Session data missing. Please log in again."]);
        exit();
    }

	$total_research = intval($_POST['total_research'] ?? 0);
	$year = $_POST['year'] ?? "";

    // Validate year
    if (empty($year)) {
        echo json_encode(["success" => false, "message" => "Please select a year."]);
        exit();
    }

	$research_title = $_POST['research_title'] ?? [];
	$research_author = $_POST['research_author'] ?? [];
	$year_of_publication = $_POST['year_of_publication'] ?? [];
	$clinical_citations = $_POST['clinical_citations'] ?? [];
	$total_citations = $_POST['total_citations'] ?? [];

    // Validate that we have research data
    if (empty($research_title) || count($research_title) === 0) {
        echo json_encode(["success" => false, "message" => "Please add at least one research entry."]);
        exit();
    }

	$sdg_id = 3;

	$totalPoints = min(25, $total_research * 10);

    // Validate database connection
    if (!$conn) {
        echo json_encode(["success" => false, "message" => "Database connection failed."]);
        exit();
    }

	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_research_content (research_on_health_wellbeing, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";

		$stmtQuery = $conn->prepare($sqlQuery);
		if (!$stmtQuery) {
			throw new Exception("Failed to prepare research content query: " . $conn->error);
		}
		
		$stmtQuery->bind_param("iiiss", $total_research, $totalPoints, $sdg_id, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
		}

		$content_id = $conn->insert_id;

		// Insert each research detail
		$sqlResearch = "INSERT INTO tb_researches (content_id, title_of_research, author, year_of_publication, total_clinical_citations, total_citations, created_year, campus, sdg_ID) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtResearch = $conn->prepare($sqlResearch);
		if (!$stmtResearch) {
			throw new Exception("Failed to prepare research query: " . $conn->error);
		}

		foreach ($research_title as $index => $researchTitle) {
			$author = $research_author[$index] ?? '';
			$yearPub = $year_of_publication[$index] ?? '';
			$clinicalCitations = intval($clinical_citations[$index] ?? 0);
			$totalCitations = intval($total_citations[$index] ?? 0);

			$stmtResearch->bind_param("issiiissi", $content_id, $researchTitle, $author, $yearPub, $clinicalCitations, $totalCitations, $year, $campus, $sdg_id);

			if (!$stmtResearch->execute()) {
				throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtResearch->error);
			}
		}

		// Handle indicator points
		$indicator_id = 22;
		
		// Use INSERT ... ON DUPLICATE KEY UPDATE for simpler points handling
		$pointsQuery = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) 
                       VALUES (?, ?, ?, ?, ?) 
                       ON DUPLICATE KEY UPDATE points = points + VALUES(points)";
		$stmtPoints = $conn->prepare($pointsQuery);
		if (!$stmtPoints) {
			throw new Exception("Failed to prepare points query: " . $conn->error);
		}
		
		$stmtPoints->bind_param("idiis", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
		if (!$stmtPoints->execute()) {
			throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '3.1.1 Research on health and wellbeing'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		if (!$stmtUpdateOffice) {
			throw new Exception("Failed to prepare office update query: " . $conn->error);
		}
		
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}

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
			$description = "Submitted data for SDG 3.1.1 - Research on health and wellbeing for year {$year}";
			
			// Log the activity
			logActivity(
				$user_id,
				$user_name,
				$user_type,
				$campus,
				$office_name,
				'answer_sdg',
				$description,
				'3',
				'3.1.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		// Clear output buffer and send JSON response
		ob_clean();
		echo json_encode(["success" => true, "message" => "Data submitted successfully."]);

	} catch (Exception $e) {
		$conn->rollback();
		
		// Clear output buffer and send JSON error response
		ob_clean();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		// Safely close all statements
		if (isset($stmtQuery) && $stmtQuery) $stmtQuery->close();
		if (isset($stmtResearch) && $stmtResearch) $stmtResearch->close();
		if (isset($stmtPoints) && $stmtPoints) $stmtPoints->close();
		if (isset($stmtUpdateOffice) && $stmtUpdateOffice) $stmtUpdateOffice->close();
		if (isset($conn)) $conn->close();
		
		// End output buffering and flush
		ob_end_flush();
	}
}