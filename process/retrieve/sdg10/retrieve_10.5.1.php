<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$total_lgbtq_students = $percentage_stud_lgbt = 0;

// Query the tb_lgbtqia_students table to get the manually entered/updated data
$sql_lgbtqia_students = "SELECT * FROM tb_lgbtqia_students WHERE created_year = ? AND campus = ?";
$stmt_lgbtqia_students = $conn->prepare($sql_lgbtqia_students);
$stmt_lgbtqia_students->bind_param("is", $selectedYear, $campus);
$stmt_lgbtqia_students->execute();
$result_lgbtqia_students = $stmt_lgbtqia_students->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_lgbtqia_students && $result_lgbtqia_students->num_rows > 0) {
    $lgbtqia_students_data = $result_lgbtqia_students->fetch_assoc();
    
    // Override the values with those from the tb_lgbtqia_students table
    $total_lgbtq_students = $lgbtqia_students_data['total_lgbtqia_students'];
    $percentage_stud_lgbt = $lgbtqia_students_data['percentage_lgbtqia'];
}

// Close the statement
if (isset($stmt_lgbtqia_students)) {
    $stmt_lgbtqia_students->close();
}


?>