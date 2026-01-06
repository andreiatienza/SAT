<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================
$total_male_stud_hunger = $total_female_stud_hunger = $tot_stud_hunger = $percentage_stud_hunger = $total_male_stud_lose_weight =
$total_female_stud_lose_weight = $tot_stud_lose_weight = $percentage_stud_lose_weight = 0;

// Query the tb_studs_hunger table to get the manually entered/updated data
$sql_studs_hunger = "SELECT * FROM tb_proportion_studs_hunger WHERE created_year = ? AND campus = ?";
$stmt_studs_hunger = $conn->prepare($sql_studs_hunger);
$stmt_studs_hunger->bind_param("is", $selectedYear, $campus);
$stmt_studs_hunger->execute();
$result_studs_hunger = $stmt_studs_hunger->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_studs_hunger && $result_studs_hunger->num_rows > 0) {
    $studs_hunger_data = $result_studs_hunger->fetch_assoc();
    
    // Override the values with those from the tb_studs_hunger table
    $total_male_stud_hunger = $studs_hunger_data['total_male_hunger'];
    $total_female_stud_hunger = $studs_hunger_data['total_female_hunger'];
    $tot_stud_hunger = $studs_hunger_data['total_students_exp_hunger'];
    $percentage_stud_hunger = $studs_hunger_data['percent_exp_hunger'];
    $total_male_stud_lose_weight = $studs_hunger_data['total_male_lose_weight'];
    $total_female_stud_lose_weight = $studs_hunger_data['total_female_lose_weight'];
    $tot_stud_lose_weight = $studs_hunger_data['total_students_lose_weight'];
    $percentage_stud_lose_weight = $studs_hunger_data['percent_losing_weight'];
}

// Close the statement
if (isset($stmt_studs_hunger)) {
    $stmt_studs_hunger->close();
}
?>