<?php
require_once "../server/conn.php";
require_once "../helpers/activity_logger.php";

// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input values
    $sr_code = trim(filter_var($_POST['sr_code'], FILTER_SANITIZE_STRING));
    $password = $_POST['password']; // Password should not be sanitized
    $campus = trim(filter_var($_POST['campus'], FILTER_SANITIZE_STRING));

    // Validate input fields
    if (empty($sr_code) || empty($password) || empty($campus)) {
        $_SESSION['error_message'] = "Please fill in all fields.";
        header("Location: ../../pages/office/office-login.php");
        exit();
    }

    // Prepare the SQL query to retrieve user data
    $sql = "SELECT password, office_ID, office_role, campus FROM tb_office_heads WHERE sr_code = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("s", $sr_code);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if ($row) {
            $hashed_password = $row['password'];
            $stored_campus = $row['campus'];

            // Verify campus
            if (strtolower($campus) !== strtolower($stored_campus)) {
                $_SESSION['error_message'] = "The campus does not match our records.";
                $stmt->close();
                $conn->close();
                header("Location: ../../pages/office/office-login.php");
                exit();
            }

            // Verify password
            if (password_verify($password, $hashed_password)) {
                // Get user name from database
                $name_sql = "SELECT name FROM tb_office_heads WHERE sr_code = ? AND campus = ?";
                $name_stmt = $conn->prepare($name_sql);
                $name_stmt->bind_param("ss", $sr_code, $stored_campus);
                $name_stmt->execute();
                $name_result = $name_stmt->get_result();
                $name_row = $name_result->fetch_assoc();
                $user_name = $name_row['name'] ?? 'Unknown User';
                
                // Set session variables for successful login
                $_SESSION['office_ID'] = $row['office_ID'];
                $_SESSION['office_role'] = $row['office_role'];
                $_SESSION['campus'] = $row['campus'];
                $_SESSION['username'] = $sr_code;
                $_SESSION['sr_code'] = $sr_code; // Add sr_code for consistency
                $_SESSION['name'] = $user_name; // Store name in session

                // Log login activity
                try {
                    $user_type = 'Office'; // Office accounts are always Office type
                    $office_name = $row['office_role']; // Use office role as office name
                    logLogin($sr_code, $user_name, $user_type, $stored_campus, $office_name, $conn);
                } catch (Exception $e) {
                    error_log("Error logging login activity: " . $e->getMessage());
                }

                // Redirect to the updated dashboard URL
                $stmt->close();
                $conn->close();
                header("Location: ../../pages/office/office-dashboard.php");
                exit();
            } else {
                $_SESSION['error_message'] = "Invalid username or password.";
            }
        } else {
            $_SESSION['error_message'] = "User does not exist.";
        }

        // Close the statement
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "An error occurred. Please try again later.";
    }

    // Redirect back to the login page on failure
    $conn->close();
    header("Location: ../../pages/office/office-login.php");
    exit();
} else {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: https://sat-batstateulipa.org/office/login");
    exit();
}