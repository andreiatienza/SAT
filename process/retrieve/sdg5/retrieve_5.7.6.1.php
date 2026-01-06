<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//================================================== 5.7.6.1 Students =================================  

//====================================== total female student who experince abuse in the family =================================
$sql_stat_abuse_student = "SELECT * FROM tb_stat_abuse_student WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_stat_abuse_student .= " AND created_year = ?";
}

$stmt_stat_abuse_student = $conn->prepare($sql_stat_abuse_student);

if (!empty($selectedYear)) {
    $stmt_stat_abuse_student->bind_param("i", $selectedYear);
}

$stmt_stat_abuse_student->execute();
$result_stat_abuse_student = $stmt_stat_abuse_student->get_result();

$abuse_fam_stud_male = $abuse_fam_stud_female = $abuse_fam_stud = 0;
$abuse_former_stud_male = $abuse_former_stud_female = $abuse_former_stud = 0;
$abuse_other_stud_male = $abuse_other_stud_female = $abuse_other_stud = 0;
$report_stud_male = $report_stud_female = $report_stud = 0;
$confide_stud_male = $confide_stud_female = $confide_stud = 0;
$percent_fam_stud = $percent_former_stud = $percent_other_stud = 0;

if ($result_stat_abuse_student && $row = $result_stat_abuse_student->fetch_assoc()) {
    $abuse_fam_stud_male = $row['abuse_fam_stud_male'] ?? 0;
    $abuse_fam_stud_female = $row['abuse_fam_stud_female'] ?? 0;
    $abuse_fam_stud = $row['abuse_fam_stud'] ?? 0;
    $abuse_former_stud_male = $row['abuse_former_stud_male'] ?? 0;
    $abuse_former_stud_female = $row['abuse_former_stud_female'] ?? 0;
    $abuse_former_stud = $row['abuse_former_stud'] ?? 0;
    $abuse_other_stud_male = $row['abuse_other_stud_male'] ?? 0;
    $abuse_other_stud_female = $row['abuse_other_stud_female'] ?? 0;
    $abuse_other_stud = $row['abuse_other_stud'] ?? 0;
    $report_stud_male = $row['report_stud_male'] ?? 0;
    $report_stud_female = $row['report_stud_female'] ?? 0;
    $report_stud = $row['report_stud'] ?? 0;
    $confide_stud_male = $row['confide_stud_male'] ?? 0;
    $confide_stud_female = $row['confide_stud_female'] ?? 0;
    $confide_stud = $row['confide_stud'] ?? 0;
    $percent_fam_stud = $row['percent_fam_stud'] ?? 0;
    $percent_former_stud = $row['percent_former_stud'] ?? 0;
    $percent_other_stud = $row['percent_other_stud'] ?? 0;
}

$stmt_stat_abuse_student->close();

?>