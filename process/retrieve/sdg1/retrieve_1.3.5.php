<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//========================================== fetching data ===================================

$sql_stud_support = "SELECT * FROM tb_stud_support WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_stud_support .= " AND created_year = ?";
}

$stmt_stud_support = $conn->prepare($sql_stud_support);

if (!empty($selectedYear)) {
    $stmt_stud_support->bind_param("i", $selectedYear);
}

$stmt_stud_support->execute();
$result_stud_support = $stmt_stud_support->get_result();

// Initialize variables with default values
$foreign_male = $foreign_female = $total_foreign_low_male = $total_foreign_low_female = $total_foreign_finance_male = 
$total_foreign_finance_female = $percent_study = $percent_finance = $total_grants = $list_scholarship = 0;

// Fetch and assign values
if ($result_stud_support && $row = $result_stud_support->fetch_assoc()) {
    $foreign_male = $row['foreign_male'] ?? 0;
    $foreign_female = $row['foreign_female'] ?? 0;
    $total_foreign_low_male = $row['total_foreign_low_male'] ?? 0;
    $total_foreign_low_female = $row['total_foreign_low_female'] ?? 0;
    $total_foreign_finance_male = $row['total_foreign_finance_male'] ?? 0;
    $total_foreign_finance_female = $row['total_foreign_finance_female'] ?? 0;
    $percent_study = $row['percent_study'] ?? 0;
    $percent_finance = $row['percent_finance'] ?? 0;
    $total_grants = $row['total_grants'] ?? 0;
    $list_scholarship = $row['list_scholarship'] ?? 0;
    
}

$stmt_stud_support->close();

?>