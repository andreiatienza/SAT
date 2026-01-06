<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

// ========================================= 10.3.1 Proportion of students with disabilities =============================

// Initialize variables with default values
$total_male_students_with_disabilities = $total_female_students_with_disabilities = 0;
$total_students_with_psychiatric_disorder = $total_students_with_chronic_illness = 0;
$total_students_with_learning_disability = $total_students_with_visual_disability = 0;
$total_students_with_orthopedic_disability = $total_students_with_communication_disability = 0;
$percentage_stud_pwd = $total_student_pwd = $percentage_stud_pwd_id = 0;

// Query the tb_students_with_disabilities table to get the manually entered/updated data
$sql_stud_disability = "SELECT * FROM tb_students_with_disabilities WHERE created_year = ? AND campus = ?";
$stmt_stud_disability = $conn->prepare($sql_stud_disability);
$stmt_stud_disability->bind_param("is", $selectedYear, $campus);
$stmt_stud_disability->execute();
$result_stud_disability = $stmt_stud_disability->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_stud_disability && $result_stud_disability->num_rows > 0) {
    $stud_disability_data = $result_stud_disability->fetch_assoc();
    
    // Override the values with those from the tb_students_with_disabilities table
    $total_male_students_with_disabilities = $stud_disability_data['male_students_with_disabilities'];
    $total_female_students_with_disabilities = $stud_disability_data['female_students_with_disabilities'];
    $total_students_with_psychiatric_disorder = $stud_disability_data['psychosocial_disability'];
    $total_students_with_chronic_illness = $stud_disability_data['chronic_illness_disability'];
    $total_students_with_learning_disability = $stud_disability_data['learning_disability'];
    $total_students_with_visual_disability = $stud_disability_data['visual_disability'];
    $total_students_with_orthopedic_disability = $stud_disability_data['orthopedic_disability'];
    $total_students_with_communication_disability = $stud_disability_data['communication_disability'];
    $percentage_stud_pwd = $stud_disability_data['percentage_pwds'];
    $total_student_pwd = $stud_disability_data['total_pwd_students_with_id'];
    $percentage_stud_pwd_id = $stud_disability_data['percentage_pwds_with_id'];

}

// Close the statement
if (isset($stmt_stud_disability)) {
    $stmt_stud_disability->close();
}


?>