<?php
session_start();
require_once '../../process/server/conn.php';
require_once '../../process/helpers/activity_logger.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Check if fields are empty
    if (empty($username) || empty($password)) {
        $_SESSION['error_message'] = "Please fill in both fields";
        header("Location: /employee/login");
        exit();
    } else {
        // Check if user exists and retrieve hashed password
        $sql = "SELECT * FROM tb_faculty WHERE emp_card = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        // Check if user exists and verify password
        if ($row) {
            $hashed_password = $row['password'];
            if (password_verify($password, $hashed_password)) {
                // Get user name from database
                $user_name = $row['last_name'] ?? 'Unknown User';
                
                // Login successful, start a session and store the emp_card
                $_SESSION['emp_card'] = $username;
                $_SESSION['sr_code'] = $username; // Add sr_code for consistency
                $_SESSION['name'] = $user_name; // Store name in session
                $_SESSION['campus'] = 'Employee'; // Set campus for employee
                
                // Log login activity
                try {
                    $user_type = 'Office'; // Employees are considered Office users
                    $office_name = 'Employee';
                    logLogin($username, $user_name, $user_type, 'Employee', $office_name, $conn);
                } catch (Exception $e) {
                    error_log("Error logging login activity: " . $e->getMessage());
                }
                
                header("Location: /employee/consent/");
                exit();
            } else {
                // Password incorrect
                $_SESSION['error_message'] = "Invalid username or password";
                header("Location: /employee/login");
                exit();
            }
        } else {
            // User does not exist
            $_SESSION['error_message'] = "User does not exist.";
            header("Location: /employee/login");
            exit();
        }
    }
}

$conn->close();