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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Clear any output buffer
    ob_clean();
    
    $campus = $_SESSION['campus'] ?? null;
    $office_role = $_SESSION['office_role'] ?? null;

    // Validate required session data
    if (!$campus || !$office_role) {
        echo json_encode(["success" => false, "message" => "Session data missing. Please log in again."]);
        exit();
    }
    
    $year = $_POST['year'] ?? "";
    
    // Validate year
    if (empty($year)) {
        echo json_encode(["success" => false, "message" => "Please select a year."]);
        exit();
    }
    
    // Temporary debugging - log the received data
    error_log("SDG11.3.5 Debug - Received POST data: " . print_r($_POST, true));
    $male_performers = (int) ($_POST['male_performers'] ?? 0);
    $female_performers = (int) ($_POST['female_performers'] ?? 0);
    $total_performers = $male_performers + $female_performers;

    $choir_internal = (int) ($_POST['choir_internal'] ?? 0);
    $choir_external = (int) ($_POST['choir_external'] ?? 0);
    $choir_events_list = $_POST['choir_events_list'] ?? "";
    $total_choirs = $choir_internal + $choir_external;

    $theater_internal = (int) ($_POST['theater_internal'] ?? 0);
    $theater_external = (int) ($_POST['theater_external'] ?? 0);
    $theater_events_list = $_POST['theater_events_list'] ?? "";
    $total_theaters = $theater_internal + $theater_external;

    $dance_internal = (int) ($_POST['dance_internal'] ?? 0);
    $dance_external = (int) ($_POST['dance_external'] ?? 0);
    $dance_events_list = $_POST['dance_events_list'] ?? "";
    $total_dances = $dance_internal + $dance_external;

    $band_internal = (int) ($_POST['band_internal'] ?? 0);
    $band_external = (int) ($_POST['band_external'] ?? 0);
    $band_events_list = $_POST['band_events_list'] ?? "";
    $total_bands = $band_internal + $band_external;

    $total_performances = $total_choirs + $total_theaters + $total_dances + $total_bands;

    $donated_paintings = (int) ($_POST['donated_paintings'] ?? 0);
    $donation_value = (int) ($_POST['donation_value'] ?? 0);
    
    $indicator_id = 69;
    $sdg_id = 11;

    // Validate database connection
    if (!$conn) {
        echo json_encode(["success" => false, "message" => "Database connection failed."]);
        exit();
    }

    // File handling
    $arts_evidence = $_FILES['evidence'] ?? null;
    $uploadedFiles = $_FILES['evidence2'] ?? null;

    $uploadDir = 'upload/sdg11_upload/';
    $absoluteUploadDir = __DIR__ . '/../../' . $uploadDir;

    // Create directory if it doesn't exist
    if (!file_exists($absoluteUploadDir)) {
        mkdir($absoluteUploadDir, 0777, true);
    }

    // Debug checkpoint
    error_log("SDG11.3.5 Debug - About to start transaction");
    
    $conn->begin_transaction();

    try {
        error_log("SDG11.3.5 Debug - Inside try block");
        
        // Simplified arts table insert for debugging
        $sqlArts = "INSERT INTO tb_arts_heritage_con (male_performers, female_performers, total_performers, total_performances, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        error_log("SDG11.3.5 Debug - SQL: " . $sqlArts);

        $stmtArts = $conn->prepare($sqlArts);
        if (!$stmtArts) {
            throw new Exception("Error preparing arts statement: " . $conn->error);
        }

        $arts_formula = $total_performances / 4;
        $total_art_points = min($arts_formula, 4);

        // Simplified binding for debugging
        $stmtArts->bind_param(
            "iiiidss",
            $male_performers,
            $female_performers,
            $total_performers,
            $total_performances,
            $total_art_points,
            $year,
            $campus
        );
        
        error_log("SDG11.3.5 Debug - Bound parameters: male=$male_performers, female=$female_performers, total_perf=$total_performers, total_performances=$total_performances, points=$total_art_points, year=$year, campus=$campus");

        if (!$stmtArts->execute()) {
            throw new Exception("Error inserting into tb_arts_heritage_con: " . $stmtArts->error);
        }

        $arts_id = $conn->insert_id;
        error_log("SDG11.3.5 Debug - Arts insert successful, ID: $arts_id");

        // Temporarily disable file uploads for debugging
        /* 
        // Handle file uploads for evidence2 (if any)
        if (!empty($uploadedFiles) && is_array($uploadedFiles['name'])) {
            foreach ($uploadedFiles['name'] as $key => $filename) {
                if (!empty($filename) && $uploadedFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_arts_heritage_con_evidence_{$arts_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_arts_heritage_con_evidence_{$arts_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($uploadedFiles['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload evidence file: $filename");
                    }

                    $sqlArtsEvidence = "INSERT INTO tb_arts_heritage_con_evidence (arts_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                    $stmtArtsEvidence = $conn->prepare($sqlArtsEvidence);
                    if (!$stmtArtsEvidence) {
                        throw new Exception("Error preparing arts evidence statement: " . $conn->error);
                    }

                    $stmtArtsEvidence->bind_param("issss", $arts_id, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtArtsEvidence->execute()) {
                        throw new Exception("Error inserting into tb_arts_heritage_con_evidence: " . $stmtArtsEvidence->error);
                    }
                    $stmtArtsEvidence->close();
                } else if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading evidence file {$filename}: " . $uploadedFiles['error'][$key]);
                }
            }
        }
        */

        $total_donate_points = min($donated_paintings, 4 * 1);
        
        // Simplified donate table insert
        $sqlDonate = "INSERT INTO tb_donated_paint_sculp (donated_paint_scupt, amount_donated_paint_sculp, total_points, created_year, campus) VALUES (?, ?, ?, ?, ?)";
        $stmtDonate = $conn->prepare($sqlDonate);
        if (!$stmtDonate) {
            throw new Exception("Error preparing donate statement: " . $conn->error);
        }

        $stmtDonate->bind_param("iddss", $donated_paintings, $donation_value, $total_donate_points, $year, $campus);
        
        error_log("SDG11.3.5 Debug - Donate params: paintings=$donated_paintings, value=$donation_value, points=$total_donate_points, year=$year, campus=$campus");
        if (!$stmtDonate->execute()) {
            throw new Exception("Error inserting into tb_donated_paint_sculp: " . $stmtDonate->error);
        }

        $donate_id = $conn->insert_id;
        error_log("SDG11.3.5 Debug - Donate insert successful, ID: $donate_id");

        // Temporarily disable file uploads for debugging
        /*
        // Handle file uploads for evidence (if any)
        if (!empty($arts_evidence) && is_array($arts_evidence['name'])) {
            foreach ($arts_evidence['name'] as $key => $filename) {
                if (!empty($filename) && $arts_evidence['error'][$key] === UPLOAD_ERR_OK) {
                    $cleanFilename = basename($filename);
                    $fileExtension = pathinfo($cleanFilename, PATHINFO_EXTENSION);
                    $baseFilename = pathinfo($cleanFilename, PATHINFO_FILENAME);
                    
                    // Create unique filename with ID
                    $uniqueFilename = "tb_donated_paint_sculp_evidence_{$donate_id}_{$baseFilename}";
                    $counter = 1;
                    
                    // Check if file exists and append counter if needed
                    while (file_exists($absoluteUploadDir . $uniqueFilename . '.' . $fileExtension)) {
                        $uniqueFilename = "tb_donated_paint_sculp_evidence_{$donate_id}_{$baseFilename}_{$counter}";
                        $counter++;
                    }
                    
                    // Add extension back to filename
                    $finalFilename = $uniqueFilename . '.' . $fileExtension;
                    $relativeFilePath = $uploadDir . $finalFilename;
                    $absoluteFilePath = $absoluteUploadDir . $finalFilename;

                    if (!move_uploaded_file($arts_evidence['tmp_name'][$key], $absoluteFilePath)) {
                        throw new Exception("Failed to upload evidence file: $filename");
                    }

                    $sqlArtsEvidence = "INSERT INTO tb_donated_paint_sculp_evidence (donated_id, evidence_file_name, evidence_file_path, created_year, campus) VALUES (?, ?, ?, ?, ?)";
                    $stmtArtsEvidence = $conn->prepare($sqlArtsEvidence);
                    if (!$stmtArtsEvidence) {
                        throw new Exception("Error preparing donate evidence statement: " . $conn->error);
                    }

                    $stmtArtsEvidence->bind_param("issss", $donate_id, $finalFilename, $relativeFilePath, $year, $campus);
                    if (!$stmtArtsEvidence->execute()) {
                        throw new Exception("Error inserting into tb_donated_paint_sculp_evidence: " . $stmtArtsEvidence->error);
                    }
                    $stmtArtsEvidence->close();
                } else if ($arts_evidence['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception("Error uploading evidence file {$filename}: " . $arts_evidence['error'][$key]);
                }
            }
        }
        */

        $totalPoints = $total_art_points + $total_donate_points;
        
        // Check if a record exists in tb_indicator_points
        $checkIndicator = "SELECT points FROM tb_indicator_points WHERE indicator_id = ? AND created_year = ? AND sdg_ID = ? AND campus = ?";
        $stmtCheck = $conn->prepare($checkIndicator);
        if (!$stmtCheck) {
            throw new Exception("Error preparing check indicator statement: " . $conn->error);
        }
        $stmtCheck->bind_param("isis", $indicator_id, $year, $sdg_id, $campus);
        if (!$stmtCheck->execute()) {
            throw new Exception("Error checking indicator points: " . $stmtCheck->error);
        }
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $updatePoints = "UPDATE tb_indicator_points SET points = points + ? WHERE indicator_id = ? AND sdg_ID = ? AND created_year = ? AND campus = ?";
            $stmtPoints = $conn->prepare($updatePoints);
            if (!$stmtPoints) {
                throw new Exception("Error preparing update points statement: " . $conn->error);
            }
            $stmtPoints->bind_param("diiss", $totalPoints, $indicator_id, $sdg_id, $year, $campus);
            if (!$stmtPoints->execute()) {
                throw new Exception("Error updating indicator points: " . $stmtPoints->error);
            }
        } else {
            $insertPoints = "INSERT INTO tb_indicator_points (indicator_id, points, sdg_ID, created_year, campus) VALUES (?, ?, ?, ?, ?)";
            $stmtPoints = $conn->prepare($insertPoints);
            if (!$stmtPoints) {
                throw new Exception("Error preparing insert points statement: " . $conn->error);
            }
            $stmtPoints->bind_param("idiss", $indicator_id, $totalPoints, $sdg_id, $year, $campus);
            if (!$stmtPoints->execute()) {
                throw new Exception("Error inserting indicator points: " . $stmtPoints->error);
            }
        }

        // Update office indicators
        $updateOffice = "UPDATE tb_saved_indicators ts
                        LEFT JOIN tb_saved_office tso ON ts.saved_officeID = tso.saved_officeID
                        SET ts.isSubmitted = 1
                        WHERE tso.saved_offices = ? AND tso.campus = ? 
                        AND ts.saved_indicators = '11.3.5 Arts and heritage contribution'";
        $stmtUpdateOffice = $conn->prepare($updateOffice);
        if (!$stmtUpdateOffice) {
            throw new Exception("Error preparing update office statement: " . $conn->error);
        }
        $stmtUpdateOffice->bind_param("ss", $office_role, $campus);
        if (!$stmtUpdateOffice->execute()) {
            throw new Exception("Error updating saved indicators: " . $stmtUpdateOffice->error);
        }

        $conn->commit();
        error_log("SDG11.3.5 Debug - Transaction committed successfully");

        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? $_SESSION['emp_card'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_type = 'Office';
            $office_name = $office_role;
            $desc = "Submitted data for SDG 11.3.5 - Arts and heritage contribution for year {$year}";
            logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $desc, '11', '11.3.5', $conn);
        } catch (Exception $e) {
            error_log('Error logging activity: ' . $e->getMessage());
        }

        // Clear output buffer and send JSON response
        ob_clean();
        echo json_encode(['success' => true, 'message' => 'Data submitted successfully!']);
    } catch (Exception $e) {
        if (isset($conn)) {
            $conn->rollback();
        }
        
        // Log the error for debugging
        error_log("SDG11.3.5 Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
        
        // Clear output buffer and send JSON error response
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
    } finally {
        // Safely close all statements
        if (isset($stmtArts) && $stmtArts) $stmtArts->close();
        if (isset($stmtDonate) && $stmtDonate) $stmtDonate->close();
        if (isset($stmtArtsEvidence) && $stmtArtsEvidence) $stmtArtsEvidence->close();
        if (isset($stmtCheck) && $stmtCheck) $stmtCheck->close();
        if (isset($stmtPoints) && $stmtPoints) $stmtPoints->close();
        if (isset($stmtUpdateOffice) && $stmtUpdateOffice) $stmtUpdateOffice->close();
        if (isset($conn)) $conn->close();
        
        // End output buffering and flush
        ob_end_flush();
    }
} else {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    ob_end_flush();
}