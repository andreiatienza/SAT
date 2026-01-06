<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

// Initialize student transportation-related variables with default values
$male_stud_walk = $female_stud_walk = 0;
$male_stud_bike = $female_stud_bike = 0;
$male_stud_commute = $female_stud_commute = 0;
$male_stud_vehicle = $female_stud_vehicle = 0;
$male_stud_carpool = $female_stud_carpool = 0;
$percent_stud_walk = $percent_stud_bike = $percent_stud_commute = 0;
$percent_stud_own = $percent_stud_carpool = 0;

// Query the tb_transportation_data table to get the manually entered/updated data
$sql_transport_data = "SELECT * FROM tb_transportation_data WHERE created_year = ? AND campus = ?";
$stmt_transport_data = $conn->prepare($sql_transport_data);
$stmt_transport_data->bind_param("is", $selectedYear, $campus);
$stmt_transport_data->execute();
$result_transport_data = $stmt_transport_data->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_transport_data && $result_transport_data->num_rows > 0) {
    $transport_data_data = $result_transport_data->fetch_assoc();
    
    // Override the values with those from the tb_transportation_data table
    $male_stud_walk = $transport_data_data['walk_male'];
    $female_stud_walk = $transport_data_data['walk_female'];
    $male_stud_bike = $transport_data_data['bicycle_male'];
    $female_stud_bike = $transport_data_data['bicycle_female'];
    $male_stud_commute = $transport_data_data['commute_male'];
    $female_stud_commute = $transport_data_data['commute_female'];
    $male_stud_vehicle = $transport_data_data['vehicle_male'];
    $female_stud_vehicle = $transport_data_data['vehicle_female'];
    $male_stud_carpool = $transport_data_data['carpool_male'];
    $female_stud_carpool = $transport_data_data['carpool_female'];
    $percent_stud_walk = $transport_data_data['walk_percentage'];
    $percent_stud_bike = $transport_data_data['bicycle_percentage'];
    $percent_stud_commute = $transport_data_data['commute_percentage'];
    $percent_stud_own = $transport_data_data['own_vehicle_percentage'];
    $percent_stud_carpool = $transport_data_data['carpool_percentage'];

}

// Close the statement
if (isset($stmt_transport_data)) {
    $stmt_transport_data->close();
}


?>