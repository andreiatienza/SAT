<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$male_stud_internal = $female_stud_internal = $male_stud_external = $female_stud_external = $percent_internal_stud = $percent_external_stud = 0;

// Query the tb_stud_union table to get the manually entered/updated data
$sql_stud_union = "SELECT * FROM tb_stud_union WHERE created_year = ? AND campus = ?";
$stmt_stud_union = $conn->prepare($sql_stud_union);
$stmt_stud_union->bind_param("is", $selectedYear, $campus);
$stmt_stud_union->execute();
$result_stud_union = $stmt_stud_union->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_stud_union && $result_stud_union->num_rows > 0) {
    $stud_union_data = $result_stud_union->fetch_assoc();
    
    // Override the values with those from the tb_stud_union table
    $male_stud_internal = $stud_union_data['internal_org_male'];
    $female_stud_internal = $stud_union_data['internal_org_female'];
    $male_stud_external = $stud_union_data['external_org_male'];
    $female_stud_external = $stud_union_data['external_org_female'];
    $percent_internal_stud = $stud_union_data['percent_member_internal'];
    $percent_external_stud = $stud_union_data['percent_member_external'];
}

// Close the statement
if (isset($stmt_stud_union)) {
    $stmt_stud_union->close();
}


?>