<?php
session_start();
require_once '../server/conn.php';
require_once '../helpers/activity_logger.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input values
    $sr_code = trim(filter_var($_POST['sr_code'], FILTER_SANITIZE_STRING));
    $password = $_POST['password']; // Password shouldn't be sanitized as it will affect its integrity

    // Validate the input data
    if (empty($sr_code) || empty($password)) {
        $_SESSION['error_message'] = "Please fill in both fields";
        header("Location: /student/login?message=" . urlencode('Please fill in both fields'));
        exit();
    }

    // Prepare the SQL query to retrieve user data
    $sql = "SELECT password, sr_code, last_name FROM tb_student WHERE sr_code = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("s", $sr_code);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if ($row) {
            $hashed_password = $row['password'];

            // Verify the password
            if (password_verify($password, $hashed_password)) {
                // Get user name from database
                $user_name = $row['last_name'] ?? 'Unknown User';
                
                // Login successful, set session variables
                $_SESSION['sr_code'] = $sr_code; // Store sr_code in session
                $_SESSION['name'] = $user_name; // Store name in session
                $_SESSION['campus'] = 'Student'; // Set campus for student
                
                // Log login activity
                try {
                    $user_type = 'Office'; // Students are considered Office users
                    $office_name = 'Student';
                    logLogin($sr_code, $user_name, $user_type, 'Student', $office_name, $conn);
                } catch (Exception $e) {
                    error_log("Error logging login activity: " . $e->getMessage());
                }

                // Redirect to the rewritten consent page
                header("Location: /student/consent");
                exit();
            } else {
                // Incorrect password
                $_SESSION['error_message'] = "Invalid username or password";
            }
        } else {
            // User does not exist
            $_SESSION['error_message'] = "User does not exist.";
        }

        // Close the statement
        $stmt->close();
    } else {
        // Query preparation failed
        $_SESSION['error_message'] = "An error occurred. Please try again later.";
    }

    // Close the database connection
    $conn->close();
    // Redirect back to the login page with an error message
    header("Location: /student/login?message=" . urlencode($_SESSION['error_message']));
    exit();
} else {
    // Handle invalid request method
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: /student/login?message=" . urlencode($_SESSION['error_message']));
    exit();
}