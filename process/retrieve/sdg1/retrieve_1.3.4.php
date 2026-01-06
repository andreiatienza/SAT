<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//========================================== fetching data ===================================

$sql_stud_employment = "SELECT * FROM tb_stud_employment WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_stud_employment .= " AND created_year = ?";
}

$stmt_stud_employment = $conn->prepare($sql_stud_employment);

if (!empty($selectedYear)) {
    $stmt_stud_employment->bind_param("i", $selectedYear);
}

$stmt_stud_employment->execute();
$result_stud_employment = $stmt_stud_employment->get_result();

// Initialize variables with default values
$total_working_stud = $low_income_working = $percent_low_income_working = 0;
$total_stud_assist = $total_amount_stiped = $low_stud_assist = $percent_low_stud_assist = 0;

// Fetch and assign values
if ($result_stud_employment && $row = $result_stud_employment->fetch_assoc()) {
    $total_working_stud = $row['total_working_stud'] ?? 0;
    $low_income_working = $row['low_income_working'] ?? 0;
    $percent_low_income_working = $row['percent_low_income_working'] ?? 0;
    $total_stud_assist = $row['total_stud_assist'] ?? 0;
    $total_amount_stiped = $row['total_amount_stiped'] ?? 0;
    $low_stud_assist = $row['low_stud_assist'] ?? 0;
    $percent_low_stud_assist = $row['percent_low_stud_assist'] ?? 0;
    
}

$stmt_stud_employment->close();

?>