<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$total_male_indigenous_students = $total_female_indigenous_students = $percent_stud_ip = 0;

// Query the tb_ip_students table to get the manually entered/updated data
$sql_ip_students = "SELECT * FROM tb_ip_students WHERE created_year = ? AND campus = ?";
$stmt_ip_students = $conn->prepare($sql_ip_students);
$stmt_ip_students->bind_param("is", $selectedYear, $campus);
$stmt_ip_students->execute();
$result_ip_students = $stmt_ip_students->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_ip_students && $result_ip_students->num_rows > 0) {
    $ip_students_data = $result_ip_students->fetch_assoc();
    
    // Override the values with those from the tb_ip_students table
    $total_male_indigenous_students = $ip_students_data['male_ip_students'];
    $total_female_indigenous_students = $ip_students_data['female_ip_students'];
    $percent_stud_ip = $ip_students_data['percentage_ips'];
}

// Close the statement
if (isset($stmt_ip_students)) {
    $stmt_ip_students->close();
}


?>