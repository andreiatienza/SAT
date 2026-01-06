<?php

$token = $_POST["token"];

$token_hash = hash("sha256", $token);

$mysqli = require __DIR__ . "/../../server/conn.php";

$sql = "SELECT * FROM tb_office_heads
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

if ($passwordError) {
    echo $passwordError;
    die();
}

// Hash the new password
$hashed_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

$sql = "UPDATE tb_office_heads
        SET password = ?, 
            reset_token_hash = NULL,
            reset_token_expires_at = NULL
        WHERE office_ID = ?";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("si", $hashed_password, $user["office_ID"]);
$stmt->execute();

if (!$stmt->affected_rows) {
    echo "Error updating password: " . $mysqli->error;
} else {
    header("Location: ./success.php");
    // echo "Password updated. You can now login.";
}