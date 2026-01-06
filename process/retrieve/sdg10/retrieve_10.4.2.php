<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$total_male_indigenous_employees = $total_female_indigenous_employees = $percent_emp_ip = 0;

// Query the tb_ip_employees table to get the manually entered/updated data
$sql_ip_employees = "SELECT * FROM tb_ip_employees WHERE created_year = ? AND campus = ?";
$stmt_ip_employees = $conn->prepare($sql_ip_employees);
$stmt_ip_employees->bind_param("is", $selectedYear, $campus);
$stmt_ip_employees->execute();
$result_ip_employees = $stmt_ip_employees->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_ip_employees && $result_ip_employees->num_rows > 0) {
    $ip_employees_data = $result_ip_employees->fetch_assoc();
    
    // Override the values with those from the tb_ip_employees table
    $total_male_indigenous_employees = $ip_employees_data['male_ip_employees'];
    $total_female_indigenous_employees = $ip_employees_data['female_ip_employees'];
    $percent_emp_ip = $ip_employees_data['percentage_ips'];
}

// Close the statement
if (isset($stmt_ip_employees)) {
    $stmt_ip_employees->close();
}


?>