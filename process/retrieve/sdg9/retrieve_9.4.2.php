<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;


//=============================== new fetching data ==============================

$total_emp_net_access = $percent_emp_net = 0;

// Query the tb_emp_internet_access table to get the manually entered/updated data
$sql_emp_net_access = "SELECT * FROM tb_emp_internet_access WHERE created_year = ? AND campus = ?";
$stmt_emp_net_access = $conn->prepare($sql_emp_net_access);
$stmt_emp_net_access->bind_param("is", $selectedYear, $campus);
$stmt_emp_net_access->execute();
$result_emp_net_access = $stmt_emp_net_access->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_emp_net_access && $result_emp_net_access->num_rows > 0) {
    $emp_net_access_data = $result_emp_net_access->fetch_assoc();
    
    // Override the values with those from the tb_emp_internet_access table
    $total_emp_net_access = $emp_net_access_data['total_employees_with_internet'];
    $percent_emp_net = $emp_net_access_data['percentage_with_internet'];

}

// Close the statement
if (isset($stmt_emp_net_access)) {
    $stmt_emp_net_access->close();
}


?>