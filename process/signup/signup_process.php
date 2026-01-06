<?php
session_start();
require_once "../server/conn.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $sr_code = trim($_POST['sr_code']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    $errors = [];
    $form_data = [
        'sr_code' => $sr_code,
        'name' => $name,
        'email' => $email,
    ];

    // Validate the input data
    if (empty($sr_code)) {
        $errors['sr_code'] = "SR-Code is required";
    }

    if (empty($name)) {
        $errors['name'] = "Name is required";
    }

    if (empty($email)) {
        $errors['email'] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email address";
    } elseif (!preg_match("/@g\.batstate-u\.edu\.ph$/", $email)) {
        $errors['email'] = "Email must be a school email (e.g., @g.batstate-u.edu.ph)";
    }

    // Password validation: Must be at least 8 characters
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

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $form_data; // Preserve form data
        header("Location: /student/signup");
        exit();
    }

    // Check if the email or sr_code is already registered
    $check_sql = "SELECT email, sr_code FROM tb_student WHERE email = ? OR sr_code = ?";
    $check_stmt = $conn->prepare($check_sql);

    if (!$check_stmt) {
        echo "Error preparing statement: " . $conn->error . "<br>";
        exit();
    }

    $check_stmt->bind_param("ss", $email, $sr_code);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        // Email or SR Code is already registered
        $errors['em_sr'] = "Email or SR Code is already registered. Please use a different email or SR Code.";
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $form_data; // Preserve form data
        header("Location: /student/signup");
        exit();
    } else {
        // Hash the password for secure storage
        $hashedPassw = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user data
        $sql = "INSERT INTO tb_student (sr_code, name, email, password) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            echo "Error preparing statement: " . $conn->error . "<br>";
            exit();
        }

        $stmt->bind_param("ssss", $sr_code, $name, $email, $hashedPassw);

        if (!$stmt->execute()) {
            echo "Error executing statement: " . $stmt->error . "<br>";
            exit();
        }

        if ($stmt->affected_rows > 0) {
            // Registration successful, redirect to login page
            header("Location: /student/login");
            exit();
        } else {
            $errors['registration'] = "Registration failed, please try again";
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data; // Preserve form data
            header("Location: /student/signup");
            exit();
        }
    }
}

$conn->close(); // Close the database connection
