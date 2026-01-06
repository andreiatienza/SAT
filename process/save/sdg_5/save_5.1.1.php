<?php
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';
session_start();

if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}


header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	// Validate and sanitize inputs
	
	$campus = $_SESSION['campus'] ?? null;
	$total_research = $_POST['total_research'] ?? 0; // Ensure this is an integer

	$research_title = $_POST['research_title'] ?? [];
	$research_authors = $_POST['author'] ?? [];
	$year_pub = $_POST['year_publication'] ?? [];
	$tot_citations = $_POST['total_citations'] ?? [];
	
	$year = $_POST['year'] ?? "";

	$sdg_id = 5;

	$office_role = $_SESSION['office_role'];

	// Calculate total points based on the number of research titles
	$totalPoints = min(25, $total_research * 10);
	// Start transaction
	$conn->begin_transaction();

	try {
		// Insert total research and points into tb_research_content
		$sqlQuery = "INSERT INTO tb_research_content (research_on_gender_equality, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iiiss", $total_research, $totalPoints, $sdg_id, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
		}

		$content_id = $conn->insert_id;

		// Prepare to insert each research detail
		$sqlResearch = "INSERT INTO tb_researches (content_id, title_of_research, author, year_of_publication, total_citations, created_year, campus, sdg_ID) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtResearch = $conn->prepare($sqlResearch);

		// Loop through each research entry
		foreach ($research_title as $index => $researchTitle) {
			$author = $research_authors[$index]; // Use a different variable for clarity
			$yearPublished = $year_pub[$index];
			$totalCitations = $tot_citations[$index];

			$stmtResearch->bind_param("issiissi", $content_id, $researchTitle, $author, $yearPublished, $totalCitations, $year, $campus, $sdg_id);

			if (!$stmtResearch->execute()) {
				throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtResearch->error);
			}
		}

		// Check if a record exists in tb_indicator_points
		$indicator_id = 28; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ?  AND campus = ?";
		$stmtCheck = $conn->prepare($checkIndicator);
		$stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
		$stmtCheck->execute();
		$stmtCheck->store_result();

		if ($stmtCheck->num_rows > 0) {
			// Record exists, update the points
			$updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
			$stmtPoints = $conn->prepare($updatePoints);
			$stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
			}
		} else {
			// No record exists, insert a new one
			$insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
			$stmtPoints = $conn->prepare($insertPoints);
			$stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);

			if (!$stmtPoints->execute()) {
				throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
			}
		}

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '5.1.1 Research on gender equality'";
		$stmtUpdateOffice = $conn->prepare($updateOffice);
		$stmtUpdateOffice->bind_param("ss", $office_role, $campus);

		if (!$stmtUpdateOffice->execute()) {
			throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
		}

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
			$description = "Submitted data for SDG 5.1.1 - Research on gender equality for year {$year}";
			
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
				'5.1.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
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
		if (isset($stmtResearch)) 
			$stmtResearch->close();
		if (isset($stmtPoints))
			$stmtPoints->close();
		if (isset($stmtUpdateOffice)) 
			$stmtUpdateOffice->close();
		
		$conn->close();
	}
}