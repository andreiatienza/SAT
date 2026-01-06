<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;
    
//=============================== new fetching data ==============================

// Initialize all variables to 0
$total_male_first_students = 0;
$total_female_first_students = 0;
$total_man_first_students = 0;
$total_fem_first_students = 0;
$percent_fem_degree = 0;
$percent_male_degree = 0;
$percent_female_first_gen = 0;
$percent_man_first_gen = 0;

// Query the tb_proportion_first_gen_female_studs table to get the manually entered/updated data
$sql_first_gen_fem = "SELECT * FROM tb_proportion_first_gen_female_studs WHERE created_year = ? AND campus = ?";
$stmt_first_gen_fem = $conn->prepare($sql_first_gen_fem);
$stmt_first_gen_fem->bind_param("is", $selectedYear, $campus);
$stmt_first_gen_fem->execute();
$result_first_gen_fem = $stmt_first_gen_fem->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_first_gen_fem && $result_first_gen_fem->num_rows > 0) {
    $first_gen_fem_data = $result_first_gen_fem->fetch_assoc();

    // Override the values with those from the tb_proportion_first_gen_female_studs table
    $total_male_first_students = $first_gen_fem_data['male_studs'];
    $total_female_first_students = $first_gen_fem_data['female_studs'];
    $total_man_first_students = $first_gen_fem_data['male_gen_degree'];
    $total_fem_first_students = $first_gen_fem_data['female_gen_degree'];
    $percent_fem_degree = $first_gen_fem_data['percent_studs_degree_female'];
    $percent_male_degree = $first_gen_fem_data['percent_studs_degree_male'];
    $percent_female_first_gen = $first_gen_fem_data['percent_first_gen_degree_male'];
    $percent_man_first_gen = $first_gen_fem_data['percent_first_gen_degree_female'];
}

// Close the statement
if (isset($stmt_first_gen_fem)) {
    $stmt_first_gen_fem->close();
}