<?php

session_start();

if (!isset($_SESSION['office_role'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

require '../../server/conn.php';
require_once '../../helpers/activity_logger.php';
require_once '../../helpers/user_type_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $total_research = (int) $_POST['total_research_poverty'];
    $coauthor = (int) $total_research;
    $research_title = $_POST['research_title'];
    $research_authors = $_POST['author'];
    $year_pub = $_POST['year_publication'];
    $tot_citations = $_POST['total_citations'];

    $sdg_id = 1;
    $office_role = $_SESSION['office_role'];
    $totalPoints = (count($research_title) >= 1) ? 25 : 0;
    $currentYear = 2024;

    $conn->begin_transaction();

    try {
        // Check if data already exists
        $checkExisting = "SELECT content_id FROM tb_research_content WHERE sdg_ID = ?";
        $stmtCheckExisting = $conn->prepare($checkExisting);
        $stmtCheckExisting->bind_param("i", $sdg_id);
        $stmtCheckExisting->execute();
        $stmtCheckExisting->store_result();

        if ($stmtCheckExisting->num_rows > 0) {
            $stmtCheckExisting->bind_result($content_id);
            $stmtCheckExisting->fetch();

            // Update existing research content
            $updateQuery = "UPDATE tb_research_content SET research_on_poverty = ?, research_coauthored_with_lmic = ?, total_points = ? WHERE content_id = ?";
            $stmtUpdateQuery = $conn->prepare($updateQuery);
            $stmtUpdateQuery->bind_param("iiii", $total_research, $coauthor, $totalPoints, $content_id);

            if (!$stmtUpdateQuery->execute()) {
                throw new Exception("Error updating tb_research_content: " . $stmtUpdateQuery->error);
            }

            // Delete old research details before inserting new ones
            $deleteOldResearch = "DELETE FROM tb_researches WHERE content_id = ?";
            $stmtDeleteResearch = $conn->prepare($deleteOldResearch);
            $stmtDeleteResearch->bind_param("i", $content_id);
            $stmtDeleteResearch->execute();
        } else {
            // Insert new research content
            $insertQuery = "INSERT INTO tb_research_content (research_on_poverty, research_coauthored_with_lmic, total_points, sdg_ID) VALUES (?, ?, ?, ?)";
            $stmtInsertQuery = $conn->prepare($insertQuery);
            $stmtInsertQuery->bind_param("iiii", $total_research, $coauthor, $totalPoints, $sdg_id);

            if (!$stmtInsertQuery->execute()) {
                throw new Exception("Error inserting into tb_research_content: " . $stmtInsertQuery->error);
            }
            $content_id = $conn->insert_id;
        }

        // Insert updated research details
        $insertResearch = "INSERT INTO tb_researches (content_id, title_of_research, author, year_of_publication, total_citations) VALUES (?, ?, ?, ?, ?)";
        $stmtResearch = $conn->prepare($insertResearch);

        foreach ($research_title as $index => $researchTitle) {
            $author = $research_authors[$index];
            $yearPublished = !empty($year_pub[$index]) ? (int) $year_pub[$index] : null;
            $totalCitations = !empty($tot_citations[$index]) ? (float) $tot_citations[$index] : null;

            if (!$researchTitle || !$author || !$yearPublished || !$totalCitations) {
                continue;
            }

            $stmtResearch->bind_param("issii", $content_id, $researchTitle, $author, $yearPublished, $totalCitations);
            if (!$stmtResearch->execute()) {
                throw new Exception("Error inserting into tb_researches: " . $stmtResearch->error);
            }
        }

        // Check if indicator points exist
        $indicator_id = 10;
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        $stmtCheck->bind_param("iii", $indicator_id, $currentYear, $sdg_id);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            // Update existing indicator points
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            $stmtPoints->bind_param("diii", $totalPoints, $indicator_id, $sdg_id, $currentYear);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating tb_indicator_points: " . $stmtPoints->error);
            }
        } else {
            // Insert new indicator points
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year) VALUES (?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            $stmtPoints->bind_param("idii", $indicator_id, $totalPoints, $sdg_id, $currentYear);

            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting into tb_indicator_points: " . $stmtPoints->error);
            }
        }

        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND ts.saved_indicators = '1.1.1 Research on poverty'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        $stmtUpdateOffice->bind_param("s", $office_role);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }

        $conn->commit();
        
        // Log the activity
        try {
            // Get user information from session
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $campus = $_SESSION['campus'] ?? 'Unknown Campus';
            
            // Determine user type using helper function
            $user_type_info = determineUserType($campus);
            $user_type = $user_type_info['user_type'];
            $office_name = $user_type_info['office_name'];
            
            // Create the description
            $action_type = ($stmtCheckExisting->num_rows > 0) ? 'updated' : 'submitted';
            $description = ucfirst($action_type) . " data for SDG 1.1.1 - Research on poverty for year {$year}";
            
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
        
        echo json_encode(["status" => "success", "message" => "Data successfully submitted!"]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    } finally {
        $stmtCheckExisting->close();
        $stmtResearch->close();
        $stmtCheck->close();
        $stmtPoints->close();
        $stmtUpdateOffice->close();
        $conn->close();
    }
}