<?php
require_once '../server/conn.php';
require_once '../helpers/activity_logger.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle both form data and JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    $admin_id = isset($_POST['admin_ID']) ? intval($_POST['admin_ID']) : 
                (isset($input['admin_ID']) ? intval($input['admin_ID']) : 0);
    if ($admin_id > 0) {
        // First, get the SDO account details before deleting
        $get_stmt = $conn->prepare('SELECT name FROM tb_admin WHERE admin_ID = ?');
        $get_stmt->bind_param('i', $admin_id);
        $get_stmt->execute();
        $result = $get_stmt->get_result();
        $sdo_data = $result->fetch_assoc();
        $sdo_name = $sdo_data ? $sdo_data['name'] : 'Unknown SDO';
        $get_stmt->close();
        
        $stmt = $conn->prepare('DELETE FROM tb_admin WHERE admin_ID = ?');
        $stmt->bind_param('i', $admin_id);
        if ($stmt->execute()) {
            // Log the activity
            if (isset($_SESSION['sr_code']) && isset($_SESSION['name']) && isset($_SESSION['campus'])) {
                $user_id = $_SESSION['sr_code'];
                $user_name = $_SESSION['name'];
                $user_campus = $_SESSION['campus'];
                $user_type = 'CSD'; // Only CSD can delete SDO accounts
                
                logSDOActivity($user_id, $user_name, $user_type, $user_campus, null, 'delete_sdo', $sdo_name, $conn);
            }
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Delete failed.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid admin ID.']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
} 