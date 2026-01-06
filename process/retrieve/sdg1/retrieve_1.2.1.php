<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================================================== 


$sql_tuition_ass = "SELECT * FROM tb_tuition_ass WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_tuition_ass .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_tuition_ass = $conn->prepare($sql_tuition_ass);

if (!empty($selectedYear)) {
    $stmt_tuition_ass->bind_param("i", $selectedYear);
}

$stmt_tuition_ass->execute();
$result_tuition_ass = $stmt_tuition_ass->get_result();

// Initialize variables with default values
$overall_first_year = $overall_second_year = $overall_third_year = $overall_fourth_year = $overall_fifth_year = 0;
$stud_received_tuition_ass = $stud_received_tuition_ass_male = $stud_received_tuition_ass_female = 0;
$private_funded_scholarship = $government_funded_scholarship = $both_scholarships = $other_scholarships = 0;
$tot_first_low_income_students = $first_low_income_students_male = $first_low_income_students_female = 0;
$tot_second_low_income_students = $second_low_income_students_male = $second_low_income_students_female = 0;
$tot_third_low_income_students = $third_low_income_students_male = $third_low_income_students_female = 0;
$tot_fourth_low_income_students = $fourth_low_income_students_male = $fourth_low_income_students_female = 0;
$tot_fifth_low_income_students = $fifth_low_income_students_male = $fifth_low_income_students_female = 0;
$tot_first_mem_4ps_students = $first_mem_4ps_students_male = $first_mem_4ps_students_female = 0;
$tot_second_mem_4ps_students = $second_mem_4ps_students_male = $second_mem_4ps_students_female = 0;
$tot_third_mem_4ps_students = $third_mem_4ps_students_male = $third_mem_4ps_students_female = 0;
$tot_fourth_mem_4ps_students = $fourth_mem_4ps_students_male = $fourth_mem_4ps_students_female = 0;
$tot_fifth_mem_4ps_students = $fifth_mem_4ps_students_male = $fifth_mem_4ps_students_female = 0;
$low_income_private_scholarship = $low_income_government_scholarship = $low_income_both_scholarships = $low_income_other_scholarships = 0;

// Fetch and assign values
if ($result_tuition_ass && $row = $result_tuition_ass->fetch_assoc()) {
    $overall_first_year = $row['overall_first_year'] ?? 0;
    $overall_second_year = $row['overall_second_year'] ?? 0;
    $overall_third_year = $row['overall_third_year'] ?? 0;
    $overall_fourth_year = $row['overall_fourth_year'] ?? 0;
    $overall_fifth_year = $row['overall_fifth_year'] ?? 0;
    $stud_received_tuition_ass = $row['stud_received_tuition_ass'] ?? 0;
    $stud_received_tuition_ass_male = $row['stud_received_tuition_ass_male'] ?? 0;
    $stud_received_tuition_ass_female = $row['stud_received_tuition_ass_female'] ?? 0;
    $private_funded_scholarship = $row['private_funded_scholarship'] ?? 0;
    $government_funded_scholarship = $row['government_funded_scholarship'] ?? 0;
    $both_scholarships = $row['both_scholarships'] ?? 0;
    $other_scholarships = $row['other_scholarships'] ?? 0;
    $tot_first_low_income_students = $row['tot_first_low_income_students'] ?? 0;
    $first_low_income_students_male = $row['first_low_income_students_male'] ?? 0;
    $first_low_income_students_female = $row['first_low_income_students_female'] ?? 0;
    $tot_second_low_income_students = $row['tot_second_low_income_students'] ?? 0;
    $second_low_income_students_male = $row['second_low_income_students_male'] ?? 0;
    $second_low_income_students_female = $row['second_low_income_students_female'] ?? 0;
    $tot_third_low_income_students = $row['tot_third_low_income_students'] ?? 0;
    $third_low_income_students_male = $row['third_low_income_students_male'] ?? 0;
    $third_low_income_students_female = $row['third_low_income_students_female'] ?? 0;
    $tot_fourth_low_income_students = $row['tot_fourth_low_income_students'] ?? 0;
    $fourth_low_income_students_male = $row['fourth_low_income_students_male'] ?? 0;
    $fourth_low_income_students_female = $row['fourth_low_income_students_female'] ?? 0;
    $tot_fifth_low_income_students = $row['tot_fifth_low_income_students'] ?? 0;
    $fifth_low_income_students_male = $row['fifth_low_income_students_male'] ?? 0;
    $fifth_low_income_students_female = $row['fifth_low_income_students_female'] ?? 0;
    $tot_first_mem_4ps_students = $row['tot_first_mem_4ps_students'] ?? 0;
    $first_mem_4ps_students_male = $row['first_mem_4ps_students_male'] ?? 0;
    $first_mem_4ps_students_female = $row['first_mem_4ps_students_female'] ?? 0;
    $tot_second_mem_4ps_students = $row['tot_second_mem_4ps_students'] ?? 0;
    $second_mem_4ps_students_male = $row['second_mem_4ps_students_male'] ?? 0;
    $second_mem_4ps_students_female = $row['second_mem_4ps_students_female'] ?? 0;
    $tot_third_mem_4ps_students = $row['tot_third_mem_4ps_students'] ?? 0;
    $third_mem_4ps_students_male = $row['third_mem_4ps_students_male'] ?? 0;
    $third_mem_4ps_students_female = $row['third_mem_4ps_students_female'] ?? 0;
    $tot_fourth_mem_4ps_students = $row['tot_fourth_mem_4ps_students'] ?? 0;
    $fourth_mem_4ps_students_male = $row['fourth_mem_4ps_students_male'] ?? 0;
    $fourth_mem_4ps_students_female = $row['fourth_mem_4ps_students_female'] ?? 0;
    $tot_fifth_mem_4ps_students = $row['tot_fifth_mem_4ps_students'] ?? 0;
    $fifth_mem_4ps_students_male = $row['fifth_mem_4ps_students_male'] ?? 0;
    $fifth_mem_4ps_students_female = $row['fifth_mem_4ps_students_female'] ?? 0;
    $low_income_private_scholarship = $row['low_income_private_scholarship'] ?? 0;
    $low_income_government_scholarship = $row['low_income_government_scholarship'] ?? 0;
    $low_income_both_scholarships = $row['low_income_both_scholarships'] ?? 0;
    $low_income_other_scholarships = $row['low_income_other_scholarships'] ?? 0;
}

$stmt_tuition_ass->close();

?>