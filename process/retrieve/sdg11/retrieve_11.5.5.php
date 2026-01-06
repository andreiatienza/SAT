<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

// Initialize employee housing-related variables with default values
$male_emp_own_house = $female_emp_own_house = 0;
$male_emp_living_relatives = $female_emp_living_relatives = 0;
$male_emp_board_house = $female_emp_board_house = 0;
$male_emp_apartment = $female_emp_apartment = 0;
$male_emp_dormitory = $female_emp_dormitory = 0;
$percent_emp_own_house = $percent_emp_living_relatives = 0;
$percent_emp_boarding = $percent_emp_apartment = $percent_emp_dormitory = 0;

// Query the tb_housing_statistics_emp table to get the manually entered/updated data
$sql_housing_stats = "SELECT * FROM tb_housing_statistics_emp WHERE created_year = ? AND campus = ?";
$stmt_housing_stats = $conn->prepare($sql_housing_stats);
$stmt_housing_stats->bind_param("is", $selectedYear, $campus);
$stmt_housing_stats->execute();
$result_housing_stats = $stmt_housing_stats->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_housing_stats && $result_housing_stats->num_rows > 0) {
    $housing_stats_data = $result_housing_stats->fetch_assoc();
    
    // Override the values with those from the tb_housing_statistics_emp table
    $male_emp_own_house = $housing_stats_data['own_house_male'];
    $female_emp_own_house = $housing_stats_data['own_house_female'];
    $male_emp_living_relatives = $housing_stats_data['living_with_relatives_male'];
    $female_emp_living_relatives = $housing_stats_data['living_with_relatives_female'];
    $male_emp_board_house = $housing_stats_data['boarding_house_male'];
    $female_emp_board_house = $housing_stats_data['boarding_house_female'];
    $male_emp_apartment = $housing_stats_data['apartment_rental_male'];
    $female_emp_apartment = $housing_stats_data['apartment_rental_female'];
    $male_emp_dormitory = $housing_stats_data['dormitory_male'];
    $female_emp_dormitory = $housing_stats_data['dormitory_female'];
    $percent_emp_own_house = $housing_stats_data['own_house_percentage'];
    $percent_emp_living_relatives = $housing_stats_data['living_with_relatives_percentage'];
    $percent_emp_boarding = $housing_stats_data['boarding_house_percentage'];
    $percent_emp_apartment = $housing_stats_data['apartment_rental_percentage'];
    $percent_emp_dormitory = $housing_stats_data['dormitory_percentage'];

}

// Close the statement
if (isset($stmt_housing_stats)) {
    $stmt_housing_stats->close();
}


?>