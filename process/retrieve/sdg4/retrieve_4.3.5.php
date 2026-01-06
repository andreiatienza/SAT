<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;


//================================================= 4.4.1 Proportion of first-generation students  =============================
$total_old_stud = $percent_old_stud = 0;

// Query the tb_old_student table to get the manually entered/updated data
$sql_old_student = "SELECT * FROM tb_old_student WHERE created_year = ? AND campus = ?";
$stmt_old_student = $conn->prepare($sql_old_student);
$stmt_old_student->bind_param("is", $selectedYear, $campus);
$stmt_old_student->execute();
$result_old_student = $stmt_old_student->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_old_student && $result_old_student->num_rows > 0) {
    $old_student_data = $result_old_student->fetch_assoc();
    
    // Override the values with those from the tb_old_student table
    $total_old_stud = $old_student_data['total_old_stud'];
    $percent_old_stud = $old_student_data['percent_old_stud'];

}

// Close the statement
if (isset($stmt_old_student)) {
    $stmt_old_student->close();
}


?>