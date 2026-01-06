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

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $campus = $_SESSION['campus'] ?? null;
	// Validate and sanitize inputs
	$total_acts_wider = $_POST['total_outreach_community'] ?? 0; // Ensure this is an integer
    $total_acts_camous = $_POST['total_outreach_alumni'] ?? 0;
    $total_acts_local = $_POST['total_outreach_residents'] ?? 0;
    $total_acts_displace = $_POST['total_outreach_displaced'] ?? 0;
    
    
    $year = $_POST['year'] ?? "";


	$partner_title = $_POST['ppa_title'] ?? [];
	$description = $_POST['description'] ?? [];
	$tol_cost = $_POST['total_cost'] ?? [];
	$fund_src = $_POST['fund_source'] ?? [];

	$office_role = $_SESSION['office_role'];

	$total_points = count($partner_title) >= 5 ? 5 : count($partner_title);

	$sdg_id = 17;


	// Start transaction
	$conn->begin_transaction();

	try {
		// Insert total research and points into tb_research_content
		$sqlQuery = "INSERT INTO tb_ppa_wider_community (community_outreach_activities, alumni_outreach_activities, local_residents_outreach_activities, 
		displaced_people_outreach_activities, total_points, sdg_ID, created_year, campus) VALUES 
        (?, ?, ?, ?, ?, ?, ?, ?)";
		$stmtQuery = $conn->prepare($sqlQuery);
		$stmtQuery->bind_param("iiiidiss", $total_acts_wider, $total_acts_camous, $total_acts_local, $total_acts_displace, $total_points, $sdg_id, $year, $campus);

		if (!$stmtQuery->execute()) {
			throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
		}

		$content_id = $conn->insert_id;

		// Prepare to insert each research detail
		$sql = "INSERT INTO tb_ppa_wider_community_contents (ppa_content_id, title_partnership, description, total_cost, fund_source, created_year, campus)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmtResearch = $conn->prepare($sql);

		// Loop through each research entry
		foreach ($partner_title as $index => $researchTitle) {
			$author = $description[$index] ?? ''; // Use a different variable for clarity
			$yearPublished = $tol_cost[$index] ?? '';
			$totalCitations = $fund_src[$index] ?? '';

			$stmtResearch->bind_param("issssss", $content_id, $researchTitle, $author, $yearPublished, $totalCitations, $year, $campus);

			if (!$stmtResearch->execute()) {
				throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtResearch->error);
			}
		}
		

            $indicator_id = 100; // Assuming indicator ID for Clean Energy
            $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
            $stmtCheck = $conn->prepare($checkIndicator);
            $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
            $stmtCheck->execute();
            $stmtCheck->store_result();
    
            if ($stmtCheck->num_rows > 0) {
                // Update existing record
                $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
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
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '17.4.3 Education for SDGs in the wider community'";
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
            $desc = "Submitted data for SDG 17.4.3 - Education for SDGs in the wider community for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '17', '17.4.3', $conn);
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
		if (isset($stmtResearch)) 
			$stmtResearch->close();
		if (isset($stmtPoints))
		    $stmtPoints->close();
		if (isset($stmtUpdateOffice)) 
			$stmtUpdateOffice->close();
		
		$conn->close();
	}
}