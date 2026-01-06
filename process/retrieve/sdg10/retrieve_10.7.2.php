<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$total_male_refugee_employees = $total_female_refugee_employees = $percentage_emp_refugee = 0;

// Query the tb_refugee_employees table to get the manually entered/updated data
$sql_refugee_employees = "SELECT * FROM tb_refugee_employees WHERE created_year = ? AND campus = ?";
$stmt_refugee_employees = $conn->prepare($sql_refugee_employees);
$stmt_refugee_employees->bind_param("is", $selectedYear, $campus);
$stmt_refugee_employees->execute();
$result_refugee_employees = $stmt_refugee_employees->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_refugee_employees && $result_refugee_employees->num_rows > 0) {
    $refugee_employees_data = $result_refugee_employees->fetch_assoc();
    
    // Override the values with those from the tb_refugee_employees table
    $total_male_refugee_employees = $refugee_employees_data['male_employees'];
    $total_female_refugee_employees = $refugee_employees_data['female_employees'];
    $percentage_emp_refugee = $refugee_employees_data['percentage_refugees'];
    
}


// Close the statement
if (isset($stmt_refugee_employees)) {
    $stmt_refugee_employees->close();
}


?>