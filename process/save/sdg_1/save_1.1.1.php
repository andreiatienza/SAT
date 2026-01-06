<?php

session_start();

if (!isset($_SESSION['office_role']) || !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

$campus = $_SESSION['campus'] ?? null;

require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	// Validate and sanitize inputs
	$total_research = (int) $_POST['total_research_poverty'] ?? 0; // Ensure this is an integer
	$coauthor = (int) $total_research; // Assuming coauthor is the same as total_research
    $year = $_POST['year'] ?? "";

	$research_title = $_POST['research_title'] ?? [];
	$research_authors = $_POST['author'] ?? [];
	$year_pub = $_POST['year_publication'] ?? [];
	$tot_citations = $_POST['total_citations'] ?? [];

	$sdg_id = 1; // Assuming this is the sdg_ID you want to use

	$office_role = $_SESSION['office_role'];

	// Calculate total points based on the number of research titles
	$totalPoints = min(25, $total_research * 10);

	// Start transaction
	$conn->begin_transaction();

	try {
		// Insert total research and points into tb_research_content
		$sqlQuery = "INSERT INTO tb_research_content (research_on_poverty, research_coauthored_with_lmic, campus, total_points, sdg_ID, created_year) VALUES (?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iisiis", $total_research, $coauthor, $campus, $totalPoints, $sdg_id, $year);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
		}

		$content_id = $conn->insert_id;

		// Prepare to insert each research detail
		$sqlResearch = "INSERT INTO tb_researches (content_id, title_of_research, author, year_of_publication, total_citations, campus, created_year, sdg_ID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtResearch = $conn->prepare($sqlResearch);

        // Loop through each research entry
            foreach ($research_title as $index => $researchTitle) {
                $author = $research_authors[$index]; // Use a different variable for clarity
                $yearPublished = !empty($year_pub[$index]) ? (int) $year_pub[$index] : null; // Use null if empty
                $totalCitations = !empty($tot_citations[$index]) ? (float) $tot_citations[$index] : null; // Use null if empty
            
                // Skip empty or invalid rows (e.g., rows with year 0 or citations 0)
                if (!$researchTitle || !$author || !$yearPublished || !$totalCitations) {
                    continue; // Skip this iteration if data is missing
                }
            
                $stmtResearch->bind_param("issiissi", $content_id, $researchTitle, $author, $yearPublished, $totalCitations, $campus, $year, $sdg_id);
            
                if (!$stmtResearch->execute()) {
                    throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtResearch->error);
                }
            }

		// Check if a record exists in tb_indicator_points
		$indicator_id = 10; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("iiis", $indicator_id, $year, $sdg_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			// Record exists, update the points
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			$stmtPoints->bind_param("diiis", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
			}
		} else {
			// No record exists, insert a new one
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			$stmtPoints->bind_param("idiis", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
			}
		}

		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '1.1.1 Research on poverty'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}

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
			$description = "Submitted data for SDG 1.1.1 - Research on poverty for year {$year}";
			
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
				'1.1.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["status" => "success", "message" => "Data submitted successfully."]);

	} catch (Exception $e) {
		// Rollback the transaction in case of error
		$conn->rollback();
		echo json_encode(["status" => "error", "message" => $e->getMessage()]);
	} finally {
		// Close all prepared statements
		$stmtQuery->close();
		$stmtResearch->close();
		$stmtCheck->close();
		$stmtPoints->close();
		$stmtUpdateOffice->close();
		// Close the database connection
		$conn->close();
	}
}