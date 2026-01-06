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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $campus = $_SESSION['campus'] ?? null;
	// Initialize arrays to hold multiple research entries
	$total_research = $_POST['total_research'] ?? [];
	$year = $_POST['year'] ?? [];

	$title = $_POST['research_title']  ?? [];
	$author = $_POST['research_author'] ?? [];
	$year_pub = $_POST['year_publication'] ?? [];
	$citation = $_POST['total_citations'] ?? [];
	

	$office_role = $_SESSION['office_role'];

	$sdg_id = 2;

	$totalPoints = min(25, $total_research * 10);
 
	$conn->begin_transaction();

	try {
		// Insert total points into tb_research_content
		$sqlQuery = "INSERT INTO tb_research_content (research_on_hunger, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);

		if (!$stmtQuery) {
			throw new Exception("Prepare failed: " . $conn->error);
		}

		$stmtQuery->bind_param("idiss", $total_research, $totalPoints, $sdg_id, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
		}

		// Get the last inserted ID (primary key)
		$content_id = $conn->insert_id;

		// Step 3: Insert participation details into tb_participation_policy
		$sqlResearch = "INSERT INTO tb_researches (content_id, title_of_research, author, year_of_publication, total_citations, created_year, campus, sdg_ID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtResearch = $conn->prepare($sqlResearch);

		if (!$stmtResearch) {
			throw new Exception("Prepare failed for tb_researches: " . $conn->error);
		}
        
                // Loop through each research entry
                foreach ($title as $index => $researchTitle) {
            $researchAuthor = $author[$index]; 
            $yearPublished = !empty($year_pub[$index]) ? (int) $year_pub[$index] : null; 
            $totalCitations = !empty($citation[$index]) ? (float) $citation[$index] : null;
        
            if (!$researchTitle || !$researchAuthor || !$yearPublished || !$totalCitations) {
                continue;
            }
        
            $stmtResearch->bind_param("issiissi", $content_id, $researchTitle, $researchAuthor, $yearPublished, $totalCitations, $year, $campus, $sdg_id);
        
            if (!$stmtResearch->execute()) {
                throw new Exception("Error inserting into tb_researches: " . $stmtResearch->error);
            }
        }



		// Check if a record exists in tb_indicator_points
		$indicator_id = 18; // Assuming you have an indicator ID to check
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

		// Update tb_saved_indicators
		$updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '2.1.1 Research on hunger'";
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
			$description = "Submitted data for SDG 2.1.1 - Research on hunger for year {$year}";
			
			// Log the activity
			logActivity(
				$user_id,
				$user_name,
				$user_type,
				$campus,
				$office_name,
				'answer_sdg',
				$description,
				'2',
				'2.1.1',
				$conn
			);
		} catch (Exception $e) {
			error_log("Error logging activity: " . $e->getMessage());
		}
		
		echo json_encode(["success" => true, "message" => "Data submitted successfully."]);
	} catch (Exception $e) {
		// Rollback transaction on error
		$conn->rollback();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		$stmtQuery->close();
		if (isset($stmtResearch))
			$stmtResearch->close();
		if (isset($stmtUpdateOffice))
			$stmtUpdateOffice->close();
		$conn->close();
	}
}