<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;
    
//=============================== new fetching data ==============================

// Initialize employee transportation-related variables with default values
$male_emp_walk = $female_emp_walk = 0;
$male_emp_bike = $female_emp_bike = 0;
$male_emp_commute = $female_emp_commute = 0;
$male_emp_vehicle = $female_emp_vehicle = 0;
$male_emp_carpool = $female_emp_carpool = 0;
$percent_emp_walk = $percent_emp_bike = $percent_emp_commute = 0;
$percent_emp_own = $percent_emp_carpool = 0;


// Query the tb_transportation_emp_data table to get the manually entered/updated data
$sql_transport_data = "SELECT * FROM tb_transportation_emp_data WHERE created_year = ? AND campus = ?";
$stmt_transport_data = $conn->prepare($sql_transport_data);
$stmt_transport_data->bind_param("is", $selectedYear, $campus);
$stmt_transport_data->execute();
$result_transport_data = $stmt_transport_data->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_transport_data && $result_transport_data->num_rows > 0) {
    $transport_data_data = $result_transport_data->fetch_assoc();
    
    // Override the values with those from the tb_transportation_emp_data table
    $male_emp_walk = $transport_data_data['walk_male'];
    $female_emp_walk = $transport_data_data['walk_female'];
    $male_emp_bike = $transport_data_data['bicycle_male'];
    $female_emp_bike = $transport_data_data['bicycle_female'];
    $male_emp_commute = $transport_data_data['commute_male'];
    $female_emp_commute = $transport_data_data['commute_female'];
    $male_emp_vehicle = $transport_data_data['own_vehicle_male'];
    $female_emp_vehicle = $transport_data_data['own_vehicle_female'];
    $male_emp_carpool = $transport_data_data['carpool_male'];
    $female_emp_carpool = $transport_data_data['carpool_female'];
    $percent_emp_walk = $transport_data_data['walk_percentage'];
    $percent_emp_bike = $transport_data_data['bicycle_percentage'];
    $percent_emp_commute = $transport_data_data['commute_percentage'];
    $percent_emp_own = $transport_data_data['own_vehicle_percentage'];
    $percent_emp_carpool = $transport_data_data['carpool_percentage'];

}

// Close the statement
if (isset($stmt_transport_data)) {
    $stmt_transport_data->close();
}


?>