<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$percent_campus_walk = $percent_campus_bike = $percent_campus_commute = $percent_campus_vehicle = $percent_campus_carpool = 0 ;

// Query the tb_transportation_percentages table to get the manually entered/updated data
$sql_transport_percent = "SELECT * FROM tb_transportation_percentages WHERE created_year = ? AND campus = ?";
$stmt_transport_percent = $conn->prepare($sql_transport_percent);
$stmt_transport_percent->bind_param("is", $selectedYear, $campus);
$stmt_transport_percent->execute();
$result_transport_percent = $stmt_transport_percent->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_transport_percent && $result_transport_percent->num_rows > 0) {
    $transport_percent_data = $result_transport_percent->fetch_assoc();
    
    // Override the values with those from the tb_transportation_percentages table
    $percent_campus_walk = $transport_percent_data['walk_percentage'];
    $percent_campus_bike = $transport_percent_data['bicycle_percentage'];
    $percent_campus_commute = $transport_percent_data['commute_percentage'];
    $percent_campus_vehicle = $transport_percent_data['own_vehicle_percentage'];
    $percent_campus_carpool = $transport_percent_data['carpool_percentage'];


}

// Close the statement
if (isset($stmt_transport_percent)) {
    $stmt_transport_percent->close();
}


?>