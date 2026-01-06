<?php
session_start();
require_once '../server/conn.php';
require_once '../helpers/activity_logger.php';
require_once '../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $office_id = $_POST['office_id'];
    $sr_code = $_POST['sr_code'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $office_role = $_POST['office_role'];
    $campus = $_POST['campus'];
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($office_id) || empty($sr_code) || empty($name) || empty($email) || empty($office_role) || empty($campus)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    if (!empty($password)) {
        if (strlen($password) < 8) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
            exit;
        }
        $hashedPassw = password_hash($password, PASSWORD_DEFAULT);
        $sql = "UPDATE tb_office_heads SET sr_code = ?, name = ?, email = ?, office_role = ?, campus = ?, password = ? WHERE office_ID = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            echo json_encode(['success' => false, 'message' => 'Failed to prepare the statement.']);
            exit;
        }
        $stmt->bind_param("ssssssi", $sr_code, $name, $email, $office_role, $campus, $hashedPassw, $office_id);
    } else {
    $sql = "UPDATE tb_office_heads SET sr_code = ?, name = ?, email = ?, office_role = ?, campus = ? WHERE office_ID = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        echo json_encode(['success' => false, 'message' => 'Failed to prepare the statement.']);
        exit;
    }
    $stmt->bind_param("sssssi", $sr_code, $name, $email, $office_role, $campus, $office_id);
    }

    if ($stmt->execute()) {
        // Log the activity
        try {
            $user_id = $_SESSION['sr_code'] ?? 'unknown';
            $user_name = $_SESSION['name'] ?? 'Unknown User';
            $user_campus = $_SESSION['campus'] ?? 'Unknown';
            
            // Determine user type using helper function
            $user_type_info = determineUserType($user_campus);
            $user_type = $user_type_info['user_type'];
            $office_name = $user_type_info['office_name'];
            
            logOfficeActivity($user_id, $user_name, $user_type, $user_campus, $office_name, 'update_office', $name, $conn);
        } catch (Exception $e) {
            error_log("Error logging office activity: " . $e->getMessage());
        }
        
        echo json_encode(['success' => true, 'message' => 'Office account updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update office account.']);
    }

    $stmt->close();
    $conn->close();
}
?> 