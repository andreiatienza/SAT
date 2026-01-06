<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';


// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$male_emp_gsis = $female_emp_gsis = 0;
$male_emp_sss = $female_emp_sss = 0;
$male_emp_philhealth = $female_emp_philhealth = 0;
$male_emp_pagibig = $female_emp_pagibig = 0;
$percentage_gsis = $percentage_sss = $percentage_philhealth = $percentage_pagibig = 0;


// Query the tb_emp_benefits table to get the manually entered/updated data
$sql_emp_benefits = "SELECT * FROM tb_emp_benefits WHERE created_year = ? AND campus = ?";
$stmt_emp_benefits = $conn->prepare($sql_emp_benefits);
$stmt_emp_benefits->bind_param("is", $selectedYear, $campus);
$stmt_emp_benefits->execute();
$result_emp_benefits = $stmt_emp_benefits->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_emp_benefits && $result_emp_benefits->num_rows > 0) {
    $emp_benefits_data = $result_emp_benefits->fetch_assoc();
    
    // Override the values with those from the tb_emp_benefits table
    $male_emp_gsis = $emp_benefits_data['gsis_male'];
    $female_emp_gsis = $emp_benefits_data['gsis_female'];
    $male_emp_sss = $emp_benefits_data['sss_male'];
    $female_emp_sss = $emp_benefits_data['sss_female'];
    $male_emp_philhealth = $emp_benefits_data['philhealth_male'];
    $female_emp_philhealth = $emp_benefits_data['philhealth_female'];
    $male_emp_pagibig = $emp_benefits_data['pagibig_male'];
    $female_emp_pagibig = $emp_benefits_data['pagibig_female'];
    $percentage_gsis = $emp_benefits_data['gsis_percentage'];
    $percentage_sss = $emp_benefits_data['sss_percentage'];
    $percentage_philhealth = $emp_benefits_data['philhealth_percentage'];
    $percentage_pagibig = $emp_benefits_data['pagibig_percentage'];

}

// Close the statement
if (isset($stmt_emp_benefits)) {
    $stmt_emp_benefits->close();
}


?>