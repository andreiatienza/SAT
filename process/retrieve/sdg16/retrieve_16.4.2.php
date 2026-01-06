<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$male_emp_legal_assist = $female_emp_legal_assist = 0; 

// Query the tb_employee_legal_ass table to get the manually entered/updated data
$sql_emp_legal_ass = "SELECT * FROM tb_employee_legal_ass WHERE created_year = ? AND campus = ?";
$stmt_emp_legal_ass = $conn->prepare($sql_emp_legal_ass);
$stmt_emp_legal_ass->bind_param("is", $selectedYear, $campus);
$stmt_emp_legal_ass->execute();
$result_emp_legal_ass = $stmt_emp_legal_ass->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_emp_legal_ass && $result_emp_legal_ass->num_rows > 0) {
    $emp_legal_ass_data = $result_emp_legal_ass->fetch_assoc();
    
    // Override the values with those from the tb_employee_legal_ass table
    $male_emp_legal_assist = $emp_legal_ass_data['employees_male'];
    $female_emp_legal_assist = $emp_legal_ass_data['employees_female'];

}

// Close the statement
if (isset($stmt_emp_legal_ass)) {
    $stmt_emp_legal_ass->close();
}


?>