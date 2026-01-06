<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;
    
//=============================== new fetching data ==============================

$sql_dominant_cources = "SELECT * FROM tb_dominant_cources WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_dominant_cources .= " AND created_year = ?";
}

$stmt_dominant_cources = $conn->prepare($sql_dominant_cources);

if (!empty($selectedYear)) {
    $stmt_dominant_cources->bind_param("i", $selectedYear);
}

$stmt_dominant_cources->execute();
$result_dominant_cources = $stmt_dominant_cources->get_result();

// Initialize variables for student counts
$male_dom_one = $male_dom_two = $male_dom_three = $male_dom_four = $male_dom_five = 0;
$female_dom_one = $female_dom_two = $female_dom_three = $female_dom_four = $female_dom_five = 0;
$male_least_one = $male_least_two = $male_least_three = $male_least_four = $male_least_five = 0;
$female_least_one = $female_least_two = $female_least_three = $female_least_four = $female_least_five = 0;

// Initialize variables for program names
$male_dom_one_program = $male_dom_two_program = $male_dom_three_program = $male_dom_four_program = $male_dom_five_program = '';
$female_dom_one_program = $female_dom_two_program = $female_dom_three_program = $female_dom_four_program = $female_dom_five_program = '';
$male_least_one_program = $male_least_two_program = $male_least_three_program = $male_least_four_program = $male_least_five_program = '';
$female_least_one_program = $female_least_two_program = $female_least_three_program = $female_least_four_program = $female_least_five_program = '';

if ($result_dominant_cources && $row = $result_dominant_cources->fetch_assoc()) {
    // Student counts
    $male_dom_one = $row['male_dom_one'] ?? 0;
    $male_dom_two = $row['male_dom_two'] ?? 0;
    $male_dom_three = $row['male_dom_three'] ?? 0;
    $male_dom_four = $row['male_dom_four'] ?? 0;
    $male_dom_five = $row['male_dom_five'] ?? 0;

    $female_dom_one = $row['female_dom_one'] ?? 0;
    $female_dom_two = $row['female_dom_two'] ?? 0;
    $female_dom_three = $row['female_dom_three'] ?? 0;
    $female_dom_four = $row['female_dom_four'] ?? 0;
    $female_dom_five = $row['female_dom_five'] ?? 0;

    $male_least_one = $row['male_least_one'] ?? 0;
    $male_least_two = $row['male_least_two'] ?? 0;
    $male_least_three = $row['male_least_three'] ?? 0;
    $male_least_four = $row['male_least_four'] ?? 0;
    $male_least_five = $row['male_least_five'] ?? 0;

    $female_least_one = $row['female_least_one'] ?? 0;
    $female_least_two = $row['female_least_two'] ?? 0;
    $female_least_three = $row['female_least_three'] ?? 0;
    $female_least_four = $row['female_least_four'] ?? 0;
    $female_least_five = $row['female_least_five'] ?? 0;

    // Program names
    $male_dom_one_program = $row['male_dom_one_program'] ?? '';
    $male_dom_two_program = $row['male_dom_two_program'] ?? '';
    $male_dom_three_program = $row['male_dom_three_program'] ?? '';
    $male_dom_four_program = $row['male_dom_four_program'] ?? '';
    $male_dom_five_program = $row['male_dom_five_program'] ?? '';

    $female_dom_one_program = $row['female_dom_one_program'] ?? '';
    $female_dom_two_program = $row['female_dom_two_program'] ?? '';
    $female_dom_three_program = $row['female_dom_three_program'] ?? '';
    $female_dom_four_program = $row['female_dom_four_program'] ?? '';
    $female_dom_five_program = $row['female_dom_five_program'] ?? '';

    $male_least_one_program = $row['male_least_one_program'] ?? '';
    $male_least_two_program = $row['male_least_two_program'] ?? '';
    $male_least_three_program = $row['male_least_three_program'] ?? '';
    $male_least_four_program = $row['male_least_four_program'] ?? '';
    $male_least_five_program = $row['male_least_five_program'] ?? '';

    $female_least_one_program = $row['female_least_one_program'] ?? '';
    $female_least_two_program = $row['female_least_two_program'] ?? '';
    $female_least_three_program = $row['female_least_three_program'] ?? '';
    $female_least_four_program = $row['female_least_four_program'] ?? '';
    $female_least_five_program = $row['female_least_five_program'] ?? '';
}

$stmt_dominant_cources->close();
