<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$male_employee = $female_employee = $total_employee = $male_teach_staff = 
$female_teach_staff =  $total_teach_staff = $male_non_teach = $female_non_teach = 
$total_non_teach = 0;

// Query the tb_employee_population table to get the manually entered/updated data
$sql_employee_population = "SELECT * FROM tb_employee_population WHERE created_year = ? AND campus = ?";
$stmt_employee_population = $conn->prepare($sql_employee_population);
$stmt_employee_population->bind_param("is", $selectedYear, $campus);
$stmt_employee_population->execute();
$result_employee_population = $stmt_employee_population->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_employee_population && $result_employee_population->num_rows > 0) {
    $employee_population_data = $result_employee_population->fetch_assoc();
    

    // Override the values with those from the tb_employee_population table
    $male_employee = $employee_population_data['male_employee'];
    $female_employee = $employee_population_data['female_employee'];
    $total_employee = $employee_population_data['total_employee'];
    $male_teach_staff = $employee_population_data['male_teach_staff'];
    $female_teach_staff = $employee_population_data['female_teach_staff'];
    $total_teach_staff = $employee_population_data['total_teach_staff'];
    $male_non_teach = $employee_population_data['male_non_teach'];
    $female_non_teach = $employee_population_data['female_non_teach'];
    $total_non_teach = $employee_population_data['total_non_teach'];

}

// Close the statement
if (isset($stmt_employee_population)) {
    $stmt_employee_population->close();
}


?>