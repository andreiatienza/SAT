<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$total_male_refugee_students = $total_female_refugee_students = $percentage_stud_refugee = 0;


// Query the tb_refugee_students table to get the manually entered/updated data
$sql_refugee_students = "SELECT * FROM tb_refugee_students WHERE created_year = ? AND campus = ?";
$stmt_refugee_students = $conn->prepare($sql_refugee_students);
$stmt_refugee_students->bind_param("is", $selectedYear, $campus);
$stmt_refugee_students->execute();
$result_refugee_students = $stmt_refugee_students->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_refugee_students && $result_refugee_students->num_rows > 0) {
    $refugee_students_data = $result_refugee_students->fetch_assoc();
    
    // Override the values with those from the tb_refugee_students table
    $total_male_refugee_students = $refugee_students_data['male_students'];
    $total_female_refugee_students = $refugee_students_data['female_students'];
    $percentage_stud_refugee = $refugee_students_data['percentage_refugees'];
    
}


// Close the statement
if (isset($stmt_refugee_students)) {
    $stmt_refugee_students->close();
}


?>