<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;
    
//=============================== new fetching data ==============================

$total_emp_prone_disasters = $percentage_emp_disaster = 0;

// Query the tb_employee_disaster_prone_data table to get the manually entered/updated data
$sql_disaster_prone = "SELECT * FROM tb_employee_disaster_prone_data WHERE created_year = ? AND campus = ?";
$stmt_disaster_prone = $conn->prepare($sql_disaster_prone);
$stmt_disaster_prone->bind_param("is", $selectedYear, $campus);
$stmt_disaster_prone->execute();
$result_disaster_prone = $stmt_disaster_prone->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_disaster_prone && $result_disaster_prone->num_rows > 0) {
    $disaster_prone_data = $result_disaster_prone->fetch_assoc();
    
    // Override the values with those from the tb_employee_disaster_prone_data table
    $total_emp_prone_disasters = $disaster_prone_data['total_employees'];
    $percentage_emp_disaster = $disaster_prone_data['percentage_in_disaster_prone'];
 
}

// Close the statement
if (isset($stmt_disaster_prone)) {
    $stmt_disaster_prone->close();
}


?>