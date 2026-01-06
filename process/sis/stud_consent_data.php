<?php
session_start();
include '../server/conn.php'; // Include your database connection file

// Ensure user is logged in
if (!isset($_SESSION['sr_code'])) {
    header("Location: /login"); // Redirect to login if session is not set
    exit();
}

// Assume you have a way to identify the logged-in user, e.g., their sr_code stored in the session
$loggedInUsersrcode = $_SESSION['sr_code'];

// Step 1: Fetch the stud_ID from tb_student table
$sql_fetch_id = "SELECT stud_ID FROM tb_student WHERE sr_code = ?";
$stmt = $conn->prepare($sql_fetch_id);
$stmt->bind_param("s", $loggedInUsersrcode);
$stmt->execute();
$result = $stmt->get_result();

// Check if a result was returned
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $stud_ID = $row['stud_ID'];
} else {
    echo "Error: Student ID not found.";
    exit();
}

// Close the statement for fetching stud_ID
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if 'consent' is set
    if (isset($_POST['consent'])) {
        $consent = $_POST['consent'];

        // Step 2: Check if consent data already exists for this student
        $check_sql = "SELECT * FROM tb_stud_consent WHERE stud_ID = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $stud_ID);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            // If a record exists, update it
            $stmt = $conn->prepare("UPDATE tb_stud_consent SET consent = ? WHERE stud_ID = ?");
            $stmt->bind_param("si", $consent, $stud_ID);
        } else {
            // If no record exists, insert a new one
            $stmt = $conn->prepare("INSERT INTO tb_stud_consent (stud_ID, consent) VALUES (?, ?)");
            $stmt->bind_param("is", $stud_ID, $consent);
        }

        // Execute the insert or update statement
        if ($stmt->execute()) {
            // Redirect based on consent value
            if ($consent === 'Agreed') {
                // Redirect to dashboard if user agreed
                header("Location: /student/sis");
                exit();
            }
        } else {
            echo "Error: " . $stmt->error;
        }

        // Close the statement
        $stmt->close();
        $check_stmt->close();
    }
}

// Close the database connection
$conn->close();