<?php
session_start();
require_once '../server/conn.php';
require_once '../helpers/activity_logger.php';
require_once '../helpers/user_type_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle both form data and JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    $office_id = isset($_POST['office_ID']) ? intval($_POST['office_ID']) : 
                 (isset($input['office_ID']) ? intval($input['office_ID']) : 0);
    if ($office_id > 0) {
        // Get office name before deletion for logging
        $get_name_stmt = $conn->prepare('SELECT name FROM tb_office_heads WHERE office_ID = ?');
        $get_name_stmt->bind_param('i', $office_id);
        $get_name_stmt->execute();
        $name_result = $get_name_stmt->get_result();
        $office_name = $name_result->fetch_assoc()['name'] ?? 'Unknown Office';
        $get_name_stmt->close();
        
        $stmt = $conn->prepare('DELETE FROM tb_office_heads WHERE office_ID = ?');
        $stmt->bind_param('i', $office_id);
        if ($stmt->execute()) {
            // Log the activity
            try {
                $user_id = $_SESSION['sr_code'] ?? 'unknown';
                $user_name = $_SESSION['name'] ?? 'Unknown User';
                $user_campus = $_SESSION['campus'] ?? 'Unknown';
                
                // Determine user type using helper function
                $user_type_info = determineUserType($user_campus);
                $user_type = $user_type_info['user_type'];
                $user_office_name = $user_type_info['office_name'];
                
                logOfficeActivity($user_id, $user_name, $user_type, $user_campus, $user_office_name, 'delete_office', $office_name, $conn);
            } catch (Exception $e) {
                error_log("Error logging office activity: " . $e->getMessage());
            }
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Delete failed.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid office ID.']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
} 