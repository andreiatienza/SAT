<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$male_emp_org_in_bsu = $female_emp_org_in_bsu = $male_emp_org_out_bsu = $female_emp_org_out_bsu = 
$percentage_internal =  $percentage_external = 0;

// Query the tb_employ_union table to get the manually entered/updated data
$sql_employ_union = "SELECT * FROM tb_employ_union WHERE created_year = ? AND campus = ?";
$stmt_employ_union = $conn->prepare($sql_employ_union);
$stmt_employ_union->bind_param("is", $selectedYear, $campus);
$stmt_employ_union->execute();
$result_employ_union = $stmt_employ_union->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_employ_union && $result_employ_union->num_rows > 0) {
    $employ_union_data = $result_employ_union->fetch_assoc();
    

    // Override the values with those from the tb_employ_union table
    $male_emp_org_in_bsu = $employ_union_data['internal_org_male'];
    $female_emp_org_in_bsu = $employ_union_data['internal_org_female'];
    $male_emp_org_out_bsu = $employ_union_data['external_org_male'];
    $female_emp_org_out_bsu = $employ_union_data['external_org_female'];
    $percentage_internal = $employ_union_data['percent_member_internal'];
    $percentage_external = $employ_union_data['percent_member_external'];

}

// Close the statement
if (isset($stmt_employ_union)) {
    $stmt_employ_union->close();
}


?>