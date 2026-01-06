<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;
    
//=============================== new fetching data ==============================

$male_emp_gardening = $female_emp_gardening = $male_emp_vertical_garden = $female_emp_vertical_garden = $percent_emp_gardening = $percent_emp_vertical_garden = 0;

// Query the tb_gardening_data_emp table to get the manually entered/updated data
$sql_garden_data = "SELECT * FROM tb_gardening_data_emp WHERE created_year = ? AND campus = ?";
$stmt_garden_data = $conn->prepare($sql_garden_data);
$stmt_garden_data->bind_param("is", $selectedYear, $campus);
$stmt_garden_data->execute();
$result_garden_data = $stmt_garden_data->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_garden_data && $result_garden_data->num_rows > 0) {
    $garden_data_data = $result_garden_data->fetch_assoc();
    
    // Override the values with those from the tb_gardening_data_emp table
    $male_emp_gardening = $garden_data_data['male_gardening'];
    $female_emp_gardening = $garden_data_data['female_gardening'];
    $male_emp_vertical_garden = $garden_data_data['male_vertical_gardening'];
    $female_emp_vertical_garden = $garden_data_data['female_vertical_gardening'];
    $percent_emp_gardening = $garden_data_data['percentage_gardening'];
    $percent_emp_vertical_garden = $garden_data_data['percentage_vertical_gardening'];

}

// Close the statement
if (isset($stmt_garden_data)) {
    $stmt_garden_data->close();
}

?>