<?php
require_once "../server/conn.php";
require_once "../helpers/activity_logger.php";

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$sr_code = trim($_POST['sr_code']);
	$name = trim($_POST['name']);
	$email = trim($_POST['email']);
	$password = $_POST['password'];
	$confirm_password = $_POST['confirm_password'];
	$campus = trim($_POST['campus']);

	// Validate inputs
    if (empty($sr_code) || empty($name) || empty($email) || empty($password) || empty($confirm_password) || empty($campus)) {
        echo "All fields are required.";
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match("/@g\\.batstate-u\\.edu\\.ph$/", $email)) {
        echo "Email must be a BatStateU school email (e.g., @g.batstate-u.edu.ph)";
        exit;
    }
    if (strlen($password) < 8) {
        echo "Password must be at least 8 characters long.";
        exit;
    }
    if ($password !== $confirm_password) {
        echo "Passwords do not match.";
        exit;
	}

    // Remove the check for duplicate email, only check for duplicate SR code
    $check_sql = "SELECT admin_ID FROM tb_admin WHERE sr_code = ?";
	$check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $sr_code);
	$check_stmt->execute();
	$check_stmt->store_result();

	if ($check_stmt->num_rows > 0) {
        echo "SR Code already exists. Please use a different one.";
        exit;
	}

	// Insert new user data
	$hashedPassw = password_hash($password, PASSWORD_DEFAULT);
	$sql = "INSERT INTO tb_admin (sr_code, name, email, password, campus) VALUES (?, ?, ?, ?, ?)";
	$stmt = $conn->prepare($sql);
	$stmt->bind_param("sssss", $sr_code, $name, $email, $hashedPassw, $campus);

	if ($stmt->execute()) {
        // Log the activity
        if (isset($_SESSION['sr_code']) && isset($_SESSION['name']) && isset($_SESSION['campus'])) {
            $user_id = $_SESSION['sr_code'];
            $user_name = $_SESSION['name'];
            $user_campus = $_SESSION['campus'];
            $user_type = 'CSD'; // Only CSD can add SDO accounts
            
            logSDOActivity($user_id, $user_name, $user_type, $user_campus, null, 'add_sdo', $name, $conn);
        }
        
        echo "success";
	} else {
        echo "Registration failed, please try again.";
	}
}