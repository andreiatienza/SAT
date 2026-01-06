<?php
session_start();
require_once "../server/conn.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_card = trim($_POST['employee_card']);
    $employee_lastname = trim($_POST['employee_lastname']);
    $email = trim($_POST['email_add']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $hashedPassw = password_hash($password, PASSWORD_DEFAULT);
    $errors = [];
    $form_data = [
        'employee_card' => $employee_card,
        'employee_lastname' => $employee_lastname,
        'email_add' => $email,
    ];

    // Validate inputs
    if (empty($employee_card)) {
        $errors['employee_card'] = "Employee card number is required";
    }

    if (empty($employee_lastname)) {
        $errors['employee_lastname'] = "Last name is required";
    }

    if (empty($email)) {
        $errors['email_add'] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email_add'] = "Invalid email address";
    } elseif (!preg_match("/@g\.batstate-u\.edu\.ph$/", $email)) {
        $errors['email_add'] = "Email must be a school email (e.g., @g.batstate-u.edu.ph)";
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

    // Redirect back with errors if validation fails
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $form_data; // Preserve form data
        header("Location: /employee/signup");
        exit();
    }

    // Check if the email or employee_card is already registered
    $check_sql = "SELECT email, emp_card FROM tb_faculty WHERE email = ? OR emp_card = ?";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        die('Prepare failed: ' . $conn->error);
    }
    $check_stmt->bind_param("ss", $email, $employee_card);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        $errors['em_sr'] = "Email or Employee Card is already registered. Please use a different email or Employee Card.";
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $form_data; // Preserve form data
        header("Location: /employee/signup");
        exit();
    }

    // Insert new user data
    $sql = "INSERT INTO tb_faculty (emp_card, last_name, email, password) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die('Prepare failed: ' . $conn->error);
    }

    $stmt->bind_param("ssss", $employee_card, $employee_lastname, $email, $hashedPassw);

    if (!$stmt->execute()) {
        error_log('Execute failed: ' . $stmt->error);
        $errors['registration'] = "Registration failed, please try again.";
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $form_data; // Preserve form data
        header("Location: /employee/signup");
        exit();
    }

    // Registration successful, clear session data and redirect to login page
    unset($_SESSION['form_data']);
    $_SESSION['success'] = "Registration successful! Please login.";
    header("Location:  /employee/signup");
    exit();
}
?>
