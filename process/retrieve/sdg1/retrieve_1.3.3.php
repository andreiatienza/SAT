<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//========================================== fetching data ===================================

$sql_low_income = "SELECT * FROM tb_low_income_student_support WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_low_income .= " AND created_year = ?";
}

$stmt_low_income = $conn->prepare($sql_low_income);

if (!empty($selectedYear)) {
    $stmt_low_income->bind_param("i", $selectedYear);
}

$stmt_low_income->execute();
$result_low_income = $stmt_low_income->get_result();

// Initialize variables with default values
$low_income_students_cut_meals = $low_income_students_cut_meals_male = $low_income_students_cut_meals_female = 0;
$low_income_students_eat_less = $low_income_students_eat_less_male = $low_income_students_eat_less_female = 0;
$low_income_students_boarding_house = $low_income_students_boarding_house_male = $low_income_students_boarding_house_female = 0;
$low_income_students_commuting = $low_income_students_commuting_male = $low_income_students_commuting_female = 0;
$low_income_students_legal_ass = $low_income_students_legal_male = $low_income_students_legal_female = 0;

// Fetch and assign values
if ($result_low_income && $row = $result_low_income->fetch_assoc()) {
    $low_income_students_cut_meals = $row['low_income_students_cut_meals'] ?? 0;
    $low_income_students_cut_meals_male = $row['low_income_students_cut_meals_male'] ?? 0;
    $low_income_students_cut_meals_female = $row['low_income_students_cut_meals_female'] ?? 0;
    $low_income_students_eat_less = $row['low_income_students_eat_less'] ?? 0;
    $low_income_students_eat_less_male = $row['low_income_students_eat_less_male'] ?? 0;
    $low_income_students_eat_less_female = $row['low_income_students_eat_less_female'] ?? 0;
    $low_income_students_boarding_house = $row['low_income_students_boarding_house'] ?? 0;
    $low_income_students_boarding_house_male = $row['low_income_students_boarding_house_male'] ?? 0;
    $low_income_students_boarding_house_female = $row['low_income_students_boarding_house_female'] ?? 0;
    $low_income_students_commuting = $row['low_income_students_commuting'] ?? 0;
    $low_income_students_commuting_male = $row['low_income_students_commuting_male'] ?? 0;
    $low_income_students_commuting_female = $row['low_income_students_commuting_female'] ?? 0;
    $low_income_students_legal_ass = $row['low_income_students_legal_ass'] ?? 0;
    $low_income_students_legal_male = $row['low_income_students_legal_male'] ?? 0;
    $low_income_students_legal_female = $row['low_income_students_legal_female'] ?? 0;
}

$stmt_low_income->close();

?>