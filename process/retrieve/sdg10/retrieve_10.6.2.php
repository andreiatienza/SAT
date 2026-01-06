<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

// Initialize employee religion-related variables with default values
$total_emp_religion = $total_male_aglipayan_employees = $total_female_aglipayan_employees = 0;
$total_male_born_again_employees = $total_female_born_again_employees = 0;
$total_male_buddhist_employees = $total_female_buddhist_employees = 0;
$total_male_hindu_employees = $total_female_hindu_employees = 0;
$total_male_inc_employees = $total_female_inc_employees = 0;
$total_male_islam_employees = $total_female_islam_employees = 0;
$total_male_jehovah_employees = $total_female_jehovah_employees = 0;
$total_male_lds_employees = $total_female_lds_employees = 0;
$total_male_protestant_employees = $total_female_protestant_employees = 0;
$total_male_catholic_employees = $total_female_catholic_employees = 0;
$total_male_adventist_employees = $total_female_adventist_employees = 0;
$total_male_other_religion_employees = $total_female_other_religion_employees = 0;
$emp_majority_religion = $emp_second_religion = $emp_third_religion = '';
$emp_majority_percentage = $emp_second_percentage = $emp_third_percentage = 0;
$emp_no_religion_count = $emp_no_religion_percentage = 0;


// Query the tb_employee_religions table to get the manually entered/updated data
$sql_employee_religions = "SELECT * FROM tb_employee_religions WHERE created_year = ? AND campus = ?";
$stmt_employee_religions = $conn->prepare($sql_employee_religions);
$stmt_employee_religions->bind_param("is", $selectedYear, $campus);
$stmt_employee_religions->execute();
$result_employee_religions = $stmt_employee_religions->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_employee_religions && $result_employee_religions->num_rows > 0) {
    $employee_religions_data = $result_employee_religions->fetch_assoc();
    
    // Override the values with those from the tb_employee_religions table
    $total_emp_religion = $employee_religions_data['total_employees'];
    $total_male_aglipayan_employees = $employee_religions_data['aglipayan_male'];
    $total_female_aglipayan_employees = $employee_religions_data['aglipayan_female'];
    $total_male_born_again_employees = $employee_religions_data['born_again_male'];
    $total_female_born_again_employees = $employee_religions_data['born_again_female'];
    $total_male_buddhist_employees = $employee_religions_data['buddhism_male'];
    $total_female_buddhist_employees = $employee_religions_data['buddhism_female'];
    $total_male_hindu_employees = $employee_religions_data['hinduism_male'];
    $total_female_hindu_employees = $employee_religions_data['hinduism_female'];
    $total_male_inc_employees = $employee_religions_data['iglesia_ni_cristo_male'];
    $total_female_inc_employees = $employee_religions_data['iglesia_ni_cristo_female'];
    $total_male_islam_employees = $employee_religions_data['islam_male'];
    $total_female_islam_employees = $employee_religions_data['islam_female'];
    $total_male_jehovah_employees = $employee_religions_data['jehovahs_witnesses_male'];
    $total_female_jehovah_employees = $employee_religions_data['jehovahs_witnesses_female'];
    $total_male_lds_employees = $employee_religions_data['latter_day_saints_male'];
    $total_female_lds_employees = $employee_religions_data['latter_day_saints_female'];
    $total_male_protestant_employees = $employee_religions_data['protestant_male'];
    $total_female_protestant_employees = $employee_religions_data['protestant_female'];
    $total_male_catholic_employees = $employee_religions_data['roman_catholic_male'];
    $total_female_catholic_employees = $employee_religions_data['roman_catholic_female'];
    $total_male_adventist_employees = $employee_religions_data['seventh_day_adventists_male'];
    $total_female_adventist_employees = $employee_religions_data['seventh_day_adventists_female'];
    $total_male_other_religion_employees = $employee_religions_data['others_male'];
    $total_female_other_religion_employees = $employee_religions_data['others_female'];
    $emp_majority_religion = $employee_religions_data['first_religion'];
    $emp_majority_percentage = $employee_religions_data['percent_first'];
    $emp_second_religion = $employee_religions_data['second_religion'];
    $emp_second_percentage = $employee_religions_data['percent_second'];
    $emp_third_religion = $employee_religions_data['third_religion'];
    $emp_third_percentage = $employee_religions_data['percent_third'];
    $emp_no_religion_count = $employee_religions_data['total_no_religion'];
    $emp_no_religion_percentage = $employee_religions_data['percent_no_religion'];
}

// Close the statement
if (isset($stmt_employee_religions)) {
    $stmt_employee_religions->close();
}


?>