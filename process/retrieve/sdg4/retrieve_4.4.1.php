<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//================================================= 4.4.1 Proportion of first-generation students  =============================
$total_first_gen = $total_first_stud = $total_first_gen_first_year = $percent_first_gen = $percent_first_year_first_gen = 0;

// Query the tb_first_gen_stud table to get the manually entered/updated data
$sql_first_gen_stud = "SELECT * FROM tb_proportion_first_gen_studs WHERE created_year = ? AND campus = ?";
$stmt_first_gen_stud = $conn->prepare($sql_first_gen_stud);
$stmt_first_gen_stud->bind_param("is", $selectedYear, $campus);
$stmt_first_gen_stud->execute();
$result_first_gen_stud = $stmt_first_gen_stud->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_first_gen_stud && $result_first_gen_stud->num_rows > 0) {
    $first_gen_stud_data = $result_first_gen_stud->fetch_assoc();
    
    // Override the values with those from the tb_first_gen_stud table
    $total_first_gen = $first_gen_stud_data['total_first_gen_studs'];
    $total_first_stud = $first_gen_stud_data['total_first_year_studs'];
    $total_first_gen_first_year = $first_gen_stud_data['total_first_gen_first_year'];
    $percent_first_gen = $first_gen_stud_data['percent_studs_first_gen'];
    $percent_first_year_first_gen = $first_gen_stud_data['percent_first_year_first_gen'];
    
}

// Close the statement
if (isset($stmt_first_gen_stud)) {
    $stmt_first_gen_stud->close();
}


?>