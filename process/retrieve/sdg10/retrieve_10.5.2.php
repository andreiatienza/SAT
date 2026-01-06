<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$total_lgbtq_employees = $percentage_emp_lgbt = 0;

// Query the tb_lgbtqia_employees table to get the manually entered/updated data
$sql_lgbtqia_employees = "SELECT * FROM tb_lgbtqia_employees WHERE created_year = ? AND campus = ?";
$stmt_lgbtqia_employees = $conn->prepare($sql_lgbtqia_employees);
$stmt_lgbtqia_employees->bind_param("is", $selectedYear, $campus);
$stmt_lgbtqia_employees->execute();
$result_lgbtqia_employees = $stmt_lgbtqia_employees->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_lgbtqia_employees && $result_lgbtqia_employees->num_rows > 0) {
    $lgbtqia_employees_data = $result_lgbtqia_employees->fetch_assoc();
    
    // Override the values with those from the tb_lgbtqia_employees table
    $total_lgbtq_employees = $lgbtqia_employees_data['total_lgbtqia_employees'];
    $percentage_emp_lgbt = $lgbtqia_employees_data['percentage_lgbtqia_employees'];
}

// Close the statement
if (isset($stmt_lgbtqia_employees)) {
    $stmt_lgbtqia_employees->close();
}


?>