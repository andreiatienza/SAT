<?php
require_once '../server/conn.php';
require_once '../helpers/activity_logger.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_id = $_POST['admin_id'];
    $sr_code = $_POST['sr_code'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $campus = $_POST['campus'];
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (empty($admin_id) || empty($sr_code) || empty($name) || empty($email) || empty($campus)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    // If password fields are filled, validate and update password
    if (!empty($password) || !empty($confirm_password)) {
        if (strlen($password) < 8) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
            exit;
        }
        if ($password !== $confirm_password) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
            exit;
        }
        $hashedPassw = password_hash($password, PASSWORD_DEFAULT);
        $sql = "UPDATE tb_admin SET sr_code = ?, name = ?, email = ?, campus = ?, password = ? WHERE admin_ID = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            echo json_encode(['success' => false, 'message' => 'Failed to prepare the statement.']);
            exit;
        }
        $stmt->bind_param("sssssi", $sr_code, $name, $email, $campus, $hashedPassw, $admin_id);
    } else {
        // No password change
        $sql = "UPDATE tb_admin SET sr_code = ?, name = ?, email = ?, campus = ? WHERE admin_ID = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            echo json_encode(['success' => false, 'message' => 'Failed to prepare the statement.']);
            exit;
        }
        $stmt->bind_param("ssssi", $sr_code, $name, $email, $campus, $admin_id);
    }

    if ($stmt->execute()) {
        // Log the activity
        if (isset($_SESSION['sr_code']) && isset($_SESSION['name']) && isset($_SESSION['campus'])) {
            $user_id = $_SESSION['sr_code'];
            $user_name = $_SESSION['name'];
            $user_campus = $_SESSION['campus'];
            $user_type = 'CSD'; // Only CSD can update SDO accounts
            
            logSDOActivity($user_id, $user_name, $user_type, $user_campus, null, 'update_sdo', $name, $conn);
        }
        
        echo json_encode(['success' => true, 'message' => 'Admin account updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update admin account.']);
    }

    $stmt->close();
    $conn->close();
}
?> 