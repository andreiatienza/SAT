<?php
// Start output buffering to prevent any unwanted output
ob_start();

// Set error reporting to prevent PHP errors from corrupting JSON
error_reporting(0);
ini_set('display_errors', 0);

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
    // Clear any output buffer
    ob_clean();
    
    $campus = $_SESSION['campus'] ?? null;
    $office_role = $_SESSION['office_role'] ?? null;

    // Validate required session data
    if (!$campus || !$office_role) {
        echo json_encode(["status" => "error", "message" => "Session data missing. Please log in again."]);
        exit();
    }

    $total_policies = intval($_POST['total_Policies'] ?? 0);
    $total_ppa = intval($_POST['total_PPAs'] ?? 0);

    $ppa_title = $_POST['ppa_title'] ?? [];
    $description = $_POST['description'] ?? [];
    $tol_cost = $_POST['total_cost'] ?? [];
    $fund_src = $_POST['fund_source'] ?? [];
    
    $year = $_POST['year'] ?? "";
    
    // Validate year
    if (empty($year)) {
        echo json_encode(["status" => "error", "message" => "Please select a year."]);
        exit();
    }
    
    $uploadedFiles = isset($_FILES['evidence']) ? $_FILES['evidence'] : null;
    
    // Calculate policy points correctly
    $policy_points = ($total_policies >= 1) ? 1 : 0;
    
    // Calculate total points (original formula)
    $points = $total_ppa / 2;
    $ppa_points = ($points >= 4) ? 4 : $points;
    
    $total_points = $ppa_points + $policy_points;

    $sdg_id = 16;
    $indicator_id = 94;

    // Validate database connection
    if (!$conn) {
        echo json_encode(["status" => "error", "message" => "Database connection failed."]);
        exit();
    }

    $uploadDir = 'upload/sdg16_upload/'; 
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

    // Create directory if it doesn't exist
    if (!file_exists($absoluteUploadDir)) {
        mkdir($absoluteUploadDir, 0777, true);
    }
    
    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert total research and points into tb_research_content
        $sqlQuery = "INSERT INTO tb_stakeholders (policies_stakeholder, ppas_implemented, total_points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtQuery = $conn->prepare($sqlQuery);
        if (!$stmtQuery) {
            throw new Exception("Error preparing query statement: " . $conn->error);
        }
        $stmtQuery->bind_param("iiiiss", $total_policies, $total_ppa, $total_points, $sdg_id, $year, $campus);

        if (!$stmtQuery->execute()) {
            throw new Exception("Error inserting into tb_research_content: " . $stmtQuery->error);
        }

        $content_id = $conn->insert_id;

        // Prepare to insert each research detail
        $sql = "INSERT INTO tb_stakeholders_content (stakeholder_id, title_ppa, description, total_cost, fund_source, created_year, campus)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtResearch = $conn->prepare($sql);
        if (!$stmtResearch) {
            throw new Exception("Error preparing research statement: " . $conn->error);
        }

        // Loop through each research entry
        foreach ($ppa_title as $index => $save_ppa) {
            $save_descript = $description[$index]; // Use a different variable for clarity
            $save_cost = $tol_cost[$index];
            $save_fund = $fund_src[$index];

            $stmtResearch->bind_param("issssss", $content_id, $save_ppa, $save_descript, $save_cost, $save_fund, $year, $campus);

            if (!$stmtResearch->execute()) {
                throw new Exception("Error inserting into tb_researches for entry $index: " . $stmtResearch->error);
            }
        }
        $stmtResearch->close();
        
        // Handle file uploads if any files were provided
        if ($uploadedFiles && is_array($uploadedFiles['name'])) {
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if ($uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_stakeholders_evidence_{$content_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_stakeholders_evidence_{$content_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload evidence file: $filename");
                    }

                    $sqlEvidence = "INSERT INTO tb_stakeholders_evidence (stakeholder_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                    $stmtEvidence = $conn->prepare($sqlEvidence);
                    if (!$stmtEvidence) {
                        throw new Exception("Error preparing evidence statement: " . $conn->error);
                    }

                    $stmtEvidence->bind_param("issss", $content_id, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtEvidence->execute()) {
                        throw new Exception("Error inserting into tb_stakeholders_evidence: " . $stmtEvidence->error);
                    }
                    $stmtEvidence->close();
                } else if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading evidence file {$filename}: " . $uploadedFiles['error'][$key]);
                }
            }
        }

        // Check if a record exists in tb_indicator_points
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        if (!$stmtCheck) {
            throw new Exception("Error preparing check statement: " . $conn->error);
        }
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        $stmtCheck->execute();
        $stmtCheck->store_result();
    
        if ($stmtCheck->num_rows > 0) {
            // Update existing record
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            if (!$stmtPoints) {
                throw new Exception("Error preparing update points statement: " . $conn->error);
            }
            $stmtPoints->bind_param("diiss", $total_points, $indicator_id, $sdg_id, $year, $campus);
        } else {
            // Insert new record
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            if (!$stmtPoints) {
                throw new Exception("Error preparing insert points statement: " . $conn->error);
            }
            $stmtPoints->bind_param("idiss", $indicator_id, $total_points, $sdg_id, $year, $campus);
        }
    
        if (!$stmtPoints->execute()) {
            throw new Exception("Error updating/inserting tb_indicator_points: " . $stmtPoints->error);
        }
        $stmtPoints->close();

        // Update tb_saved_indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
            LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
            SET ts.isSubmitted = 1
            WHERE tso.saved_offices = ? AND tso.campus = ? AND ts.saved_indicators = '16.2.3 Identify and engage with local stakeholders'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        if (!$stmtUpdateOffice) {
            throw new Exception("Error preparing update office statement: " . $conn->error);
        }
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);

        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }
        $stmtUpdateOffice->close();

        // Commit transaction
        $conn->commit();

        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_type = 'Office';
            $office_name = $office_role;
            $desc = "Submitted data for SDG 16.2.3 - Identify and engage with local stakeholders for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '16', '16.2.3', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        // Clear output buffer and send JSON response
        ob_clean();
        echo json_encode([
            'status' => 'success',
            'message' => 'Data submitted successfully.'
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();

        // Clear output buffer and send JSON error response
        ob_clean();
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction failed: ' . $e->getMessage()
        ]);

    } finally {
        // Safely close all statements
        if (isset($stmtQuery) && $stmtQuery) $stmtQuery->close();
        if (isset($stmtCheck) && $stmtCheck) $stmtCheck->close();
        if (isset($conn)) $conn->close();
        
        // End output buffering and flush
        ob_end_flush();
    }
}