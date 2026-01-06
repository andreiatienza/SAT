<?php

$token = $_POST["token"];

$token_hash = hash("sha256", $token);

$mysqli = require __DIR__ . "/../../server/conn.php";

$sql = "SELECT * FROM tb_student
        WHERE reset_token_hash = ?";

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    echo "SQL error in SELECT: " . $mysqli->error;
    die();
}
$stmt->bind_param("s", $token_hash);

$stmt->execute();

$result = $stmt->get_result();

$user = $result->fetch_assoc();

if ($user === null) {
    die("token not found");
}

if (strtotime($user["reset_token_expires_at"]) <= time()) {
    die("token has expired");
}
$passwordError = ''; // Initialize the variable

if (strlen($_POST['new_password']) < 8) {
    $passwordError = 'password must be at least 8 characters';
} elseif (!preg_match("/[a-z]/i", $_POST['new_password'])) {
    $passwordError = 'password must contain at least 1 letter';
} elseif (!preg_match("/[0-9]/", $_POST['new_password'])) {
    $passwordError = 'password must contain at least one number';
}

// Saving the password as plain text
$hashed_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

$sql = "UPDATE tb_student
        SET password = ?, 
            reset_token_hash = NULL,
            reset_token_expires_at = NULL
        WHERE stud_ID = ?";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("si", $hashed_password, $user["stud_ID"]);
$stmt->execute();

if (!$stmt->affected_rows) {
    echo "Error updating password: " . $mysqli->error;
} else {
    header("Location: ./success.php");
    // echo "Password updated. You can now login.";
}