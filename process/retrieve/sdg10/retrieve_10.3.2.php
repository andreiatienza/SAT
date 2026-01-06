<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

// Initialize employee disability-related variables with default values
$total_male_disability_employees = $total_female_disability_employees = 0;
$total_employees_with_psychiatric_disorder = $total_employees_with_chronic_illness = 0;
$total_employees_with_learning_disability = $total_employees_with_visual_disability = 0;
$total_employees_with_orthopedic_disability = $total_employees_with_communication_disability = 0;
$total_employees_with_congenital_disability = $percent_emp_pwd = 0;
$total_employee_pwd_id = $percent_emp_pwd_id = 0;

// Query the tb_employees_with_disabilities table to get the manually entered/updated data
$sql_emp_disability = "SELECT * FROM tb_employees_with_disabilities WHERE created_year = ? AND campus = ?";
$stmt_emp_disability = $conn->prepare($sql_emp_disability);
$stmt_emp_disability->bind_param("is", $selectedYear, $campus);
$stmt_emp_disability->execute();
$result_emp_disability = $stmt_emp_disability->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_emp_disability && $result_emp_disability->num_rows > 0) {
    $emp_disability_data = $result_emp_disability->fetch_assoc();
    
    // Override the values with those from the tb_employees_with_disabilities table
    $total_male_disability_employees = $emp_disability_data['male_employees_with_disabilities'];
    $total_female_disability_employees = $emp_disability_data['female_employees_with_disabilities'];
    $total_employees_with_psychiatric_disorder = $emp_disability_data['psychiatric_disorder'];
    $total_employees_with_chronic_illness = $emp_disability_data['chronic_illness_disability'];
    $total_employees_with_learning_disability = $emp_disability_data['learning_disability'];
    $total_employees_with_visual_disability = $emp_disability_data['visual_disability'];
    $total_employees_with_orthopedic_disability = $emp_disability_data['orthopedic_disability'];
    $total_employees_with_communication_disability = $emp_disability_data['communication_disability'];
    $total_employees_with_congenital_disability = $emp_disability_data['congenital_disability'];
    $percent_emp_pwd = $emp_disability_data['percentage_pwds'];
    $total_employee_pwd_id = $emp_disability_data['total_pwd_employees_with_id'];
    $percent_emp_pwd_id = $emp_disability_data['percentage_pwd_employees_with_id'];

}

// Close the statement
if (isset($stmt_emp_disability)) {
    $stmt_emp_disability->close();
}


?>