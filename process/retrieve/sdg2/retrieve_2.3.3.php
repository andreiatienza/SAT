<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . './error_log.txt');

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
// Ensure the 'campus' session variable is set
if (!isset($_SESSION['campus'])) {
    // If the campus is not set, you can either redirect or handle the error here
    die("Error: Campus is not set. Please log in again.");
}

$campus = $_SESSION['campus']; // Now you are guaranteed that 'campus' is set


//=============================== new fetching data ==============================

$total_students_exp_hunger = $total_male_emp_hunger = $total_female_emp_hunger = $percentage_emp_hunger = $total_students_lose_weight
= $total_male_emp_lose_weight = $total_female_emp_lose_weight = $percentage_emp_lose_weight = 0;

// Query the tb_emp_hunger table to get the manually entered/updated data
$sql_emp_hunger = "SELECT * FROM tb_employee_hunger_survey WHERE created_year = ? AND campus = ?";
$stmt_emp_hunger = $conn->prepare($sql_emp_hunger);
$stmt_emp_hunger->bind_param("is", $selectedYear, $campus);
$stmt_emp_hunger->execute();
$result_emp_hunger = $stmt_emp_hunger->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_emp_hunger && $result_emp_hunger->num_rows > 0) {
    $emp_hunger_data = $result_emp_hunger->fetch_assoc();
    
    // Override the values with those from the tb_emp_hunger table
    $total_students_exp_hunger = $emp_hunger_data['total_employees_hunger'];
    $total_male_emp_hunger = $emp_hunger_data['male_employees_hunger'];
    $total_female_emp_hunger = $emp_hunger_data['female_employees_hunger'];
    $percentage_emp_hunger = $emp_hunger_data['hunger_percentage'];
    $total_students_lose_weight = $emp_hunger_data['total_employees_weight_loss'];
    
    $total_male_emp_lose_weight = $emp_hunger_data['male_employees_weight_loss'];
    $total_female_emp_lose_weight = $emp_hunger_data['female_employees_weight_loss'];
    $percentage_emp_lose_weight = $emp_hunger_data['poverty_percentage'];

}

// Close the statement
if (isset($stmt_emp_hunger)) {
    $stmt_emp_hunger->close();
}