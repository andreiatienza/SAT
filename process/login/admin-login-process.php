<?php
session_start(); // Ensure the session is started at the top
require_once '../server/conn.php';
require_once '../helpers/activity_logger.php';
require_once '../helpers/user_type_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sr_code = trim($_POST['sr_code']); // Trim input to remove whitespace
    $password = $_POST['password'];
    $campus = trim($_POST['campus']); // Get the selected campus

    // Check if fields are empty
    if (empty($sr_code) || empty($password) || empty($campus)) {
        $_SESSION['error_message'] = "Please fill in all fields, including campus.";
        header("Location: ../../pages/admin/admin-login.php");
        exit();
    } else {
        // Check if user exists and retrieve hashed password
        $sql = "SELECT password, campus FROM tb_admin WHERE sr_code = ? AND campus = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $sr_code, $campus);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if ($row) {
            $hashed_password = $row['password'];
            if (password_verify($password, $hashed_password)) {
                // Get user name from database
                $name_sql = "SELECT name FROM tb_admin WHERE sr_code = ? AND campus = ?";
                $name_stmt = $conn->prepare($name_sql);
                $name_stmt->bind_param("ss", $sr_code, $campus);
                $name_stmt->execute();
                $name_result = $name_stmt->get_result();
                $name_row = $name_result->fetch_assoc();
                $user_name = $name_row['name'] ?? 'Unknown User';
                
                // Login successful
                $_SESSION['sr_code'] = $sr_code;
                $_SESSION['campus'] = $campus; // Store campus in session
                $_SESSION['name'] = $user_name; // Store name in session
                
                // Log login activity
                try {
                    // Determine user type based on campus using helper function
                    $user_type_info = determineUserType($campus);
                    $user_type = $user_type_info['user_type'];
                    $office_name = $user_type_info['office_name'];
                    logLogin($sr_code, $user_name, $user_type, $campus, $office_name, $conn);
                } catch (Exception $e) {
                    error_log("Error logging login activity: " . $e->getMessage());
                }
                
                header("Location: ../../pages/admin/admin-dashboard.php");
                exit();
            } else {
                $_SESSION['error_message'] = "Invalid SR Code, Password, or Campus.";
                header("Location: ../../pages/admin/admin-login.php");
                exit();
            }
        } else {
            $_SESSION['error_message'] = "User does not exist or campus is incorrect.";
            header("Location: ../../pages/admin/admin-login.php");
            exit();
        }
    }
}
$conn->close();