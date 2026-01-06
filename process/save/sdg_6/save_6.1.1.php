<?php
require '../../server/conn.php';
require '../../helpers/activity_logger.php';
require '../../helpers/user_type_helper.php';

header('Content-Type: application/json'); // Set the response type to JSON

session_start();
    
if (!isset($_SESSION['office_role']) && !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	$campus = $_SESSION['campus'];
	$total_research = $_POST['total_research'];
	$research = $_POST['research_title'];
	$description = $_POST['research_description'];
	$year = $_POST['year_pub'];
	$total_citation = $_POST['citation'];
	 $year = $_POST['year'] ?? [];
	

	$office_role = $_SESSION['office_role'];
	$sdg_id = 6;
	$subindicator_id = '6.1.1';

    $totalPoints = 0;
	$totalPoints = min(25, $total_research * 10);

	$conn->begin_transaction();

	try {
		$sqlQuery = "INSERT INTO tb_research_content (research_on_clean_water_sanitation, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("idiss", $total_research, $totalPoints, $sdg_id, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
		}

		$ppa_contents_ID = $conn->insert_id;

		// Insert each research detail
		$sqlPPA = "INSERT INTO tb_researches (content_id, title_of_research, author, year_of_publication, total_citations, created_year, campus, sdg_ID) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtPPA = $conn->prepare($sqlPPA);

		foreach ($research as $index => $researchTitle) {
			$descrip = $description[$index];
			$save_year = $year[$index];
			$save_citation = $total_citation[$index];

			$stmtPPA->bind_param("ississsi", $ppa_contents_ID, $researchTitle, $descrip, $save_year, $save_citation, $year, $campus, $sdg_id);

			if (!$stmtPPA->execute()) {
				throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtPPA->error);
			}
		}

		// Check if a record exists in tb_indicator_points
		$indicator_id = 39; // Assuming you have an indicator ID to check
		$checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '6.1.1 Research on clean water and sanitation'";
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
            $desc = "Submitted data for SDG 6.1.1 - Research on clean water and sanitation for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '6', '6.1.1', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }
        
        echo json_encode(["success" => true, "message" => "Data submitted successfully."]);

	} catch (Exception $e) {
		$conn->rollback();
		echo json_encode(["success" => false, "message" => "Transaction failed: " . $e->getMessage()]);
	} finally {
		$stmtQuery->close();
		if (isset($stmtPPA)) {
			$stmtPPA->close();
		}
		if (isset($stmtUpdateOffice)) {
			$stmtUpdateOffice->close();
		}
		$conn->close();
	}
}