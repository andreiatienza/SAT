<?php
session_start();
require_once "../server/conn.php";
require_once "../helpers/activity_logger.php";
require_once "../helpers/user_type_helper.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sr_code = $_POST['sr_code'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $office_role = $_POST['office_role'];
    $campus = $_POST['campus'];

    $errors = [];

    // Validate required fields
    if (empty($sr_code)) {
        $errors['sr_code'] = "SR-Code is required";
    }

    if (empty($name)) {
        $errors['name'] = "Name is required";
    }

    if (empty($email)) {
        $errors['email'] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format";
    } elseif (!preg_match("/@g\.batstate-u\.edu\.ph$/", $email)) {
        $errors['email'] = "Email must be a BatStateU school email (e.g., @g.batstate-u.edu.ph)";
    }

    if (empty($password)) {
        $errors['password'] = "Password is required";
    } elseif (strlen($password) < 8) {
        $errors['password'] = "Password must be at least 8 characters long";
    }

    if (empty($confirm_password)) {
        $errors['confirm_password'] = "Confirm Password is required";
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = "Passwords do not match";
    }

    if (empty($office_role)) {
        $errors['office_role'] = "Role is required";
    }

    if (empty($campus)) {
        $errors['campus'] = "Campus is required";
    }

    // Remove ENUM validation for 'office', validate 'office_role' instead
    // Fetch ENUM values for office validation
    $enum_query = "
        SELECT COLUMN_TYPE 
        FROM information_schema.COLUMNS 
        WHERE TABLE_NAME = 'tb_office_heads' 
        AND COLUMN_NAME = 'office_role' 
        AND TABLE_SCHEMA = DATABASE()
    ";

    $enum_result = mysqli_query($conn, $enum_query);

    if ($enum_result && mysqli_num_rows($enum_result) > 0) {
        $row = mysqli_fetch_assoc($enum_result);
        $enum_raw = $row['COLUMN_TYPE'];

        preg_match_all("/'([^']+)'/", $enum_raw, $matches);
        $enum_values = array_map('strtolower', $matches[1]);

        // Validate office against ENUM values
        if (!in_array(strtolower($office_role), $enum_values)) {
            $errors['office_role'] = "Invalid role selection";
        }
    } else {
        $errors['office_role'] = "Unable to validate role";
    }

    $isAjax = (
        (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') ||
        (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
        (isset($_SERVER['HTTP_SEC_FETCH_MODE']) && $_SERVER['HTTP_SEC_FETCH_MODE'] === 'cors')
    );

    // If there are validation errors, return JSON or redirect
    if (!empty($errors)) {
        if ($isAjax) {
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit();
        } else {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST; // Store old inputs
        header("Location: /office/signup");
        exit();
        }
    }

    // Proceed if no errors
    $hashedPassw = password_hash($password, PASSWORD_DEFAULT);

    // Remove the check for duplicate email, only check for duplicate SR code
    $check_sql = "SELECT office_ID FROM tb_office_heads WHERE sr_code = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $sr_code);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        $errors['em_sr'] = "SR Code already exists. Please use a different one.";
        if ($isAjax) {
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit();
        } else {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: /office/signup");
        exit();
        }
    }

    // Insert into database
    $insert_sql = "INSERT INTO tb_office_heads (sr_code, name, email, password, office_role, campus) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("ssssss", $sr_code, $name, $email, $hashedPassw, $office_role, $campus);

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
            
            logOfficeActivity($user_id, $user_name, $user_type, $user_campus, $office_name, 'add_office', $name, $conn);
        } catch (Exception $e) {
            error_log("Error logging office activity: " . $e->getMessage());
        }
        
        // Registration success
        if ($isAjax) {
            echo 'success';
            exit();
        } else {
        header("Location: /office/login");
        exit();
        }
    } else {
        $errors['registration'] = "Something went wrong. Please try again later.";
        if ($isAjax) {
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit();
        } else {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: /office/signup");
        exit();
        }
    }
}