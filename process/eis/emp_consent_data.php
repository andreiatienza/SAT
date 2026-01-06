<?php
session_start();
include '../server/conn.php'; // Include your database connection file

// Assume you have a way to identify the logged-in user, e.g., their emp_card stored in the session
$loggedInUsersrcode = $_SESSION['emp_card'];

// Step 1: Fetch the faculty_ID from tb_student table
$sql_fetch_id = "SELECT faculty_ID FROM tb_faculty WHERE emp_card = ?";
$stmt = $conn->prepare($sql_fetch_id);
$stmt->bind_param("s", $loggedInUsersrcode);
$stmt->execute();
$result = $stmt->get_result();

// Check if a result was returned
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $faculty_ID = $row['faculty_ID'];
} else {
    echo "Error: Faculty ID not found.";
    exit();
}

// Close the statement for fetching faculty_ID
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if 'consent' is set
    if (isset($_POST['consent'])) {
        $consent = $_POST['consent'];

        // Step 2: Check if consent data already exists for this student
        $check_sql = "SELECT * FROM tb_emp_consent WHERE faculty_ID = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $faculty_ID);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            // If a record exists, update it
            $stmt = $conn->prepare("UPDATE tb_emp_consent SET consent = ? WHERE faculty_ID = ?");
            $stmt->bind_param("si", $consent, $faculty_ID);
        } else {
            // If no record exists, insert a new one
            $stmt = $conn->prepare("INSERT INTO tb_emp_consent (faculty_ID, consent) VALUES (?, ?)");
            $stmt->bind_param("is", $faculty_ID, $consent);
        }

        // Execute the insert or update statement
        if ($stmt->execute()) {
            // Redirect based on consent value
            if ($consent === 'Agreed') {
                // Redirect to dashboard if user agreed
                header("Location: /employee/eis");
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