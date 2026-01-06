<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;
//================================== 5.7.6.1 Employees  ==================================

$sql_stat_abuse_employee = "SELECT * FROM tb_stat_abuse_employee WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_stat_abuse_employee .= " AND created_year = ?";
}

$stmt_stat_abuse_employee = $conn->prepare($sql_stat_abuse_employee);

if (!empty($selectedYear)) {
    $stmt_stat_abuse_employee->bind_param("i", $selectedYear);
}

$stmt_stat_abuse_employee->execute();
$result_stat_abuse_employee = $stmt_stat_abuse_employee->get_result();

$abuse_fam_emp_male = $abuse_fam_emp_female = $abuse_fam_emp = 0;
$abuse_former_emp_male = $abuse_former_emp_female = $abuse_former_emp = 0;
$abuse_other_emp_male = $abuse_other_emp_female = $abuse_other_emp = 0;
$report_emp_male = $report_emp_female = $report_emp = 0;
$confide_emp_male = $confide_emp_female = $confide_emp = 0;
$percent_fam_emp = $percent_former_emp = $percent_other_emp = 0;

if ($result_stat_abuse_employee && $row = $result_stat_abuse_employee->fetch_assoc()) {
    $abuse_fam_emp_male = $row['abuse_fam_emp_male'] ?? 0;
    $abuse_fam_emp_female = $row['abuse_fam_emp_female'] ?? 0;
    $abuse_fam_emp = $row['abuse_fam_emp'] ?? 0;
    $abuse_former_emp_male = $row['abuse_former_emp_male'] ?? 0;
    $abuse_former_emp_female = $row['abuse_former_emp_female'] ?? 0;
    $abuse_former_emp = $row['abuse_former_emp'] ?? 0;
    $abuse_other_emp_male = $row['abuse_other_emp_male'] ?? 0;
    $abuse_other_emp_female = $row['abuse_other_emp_female'] ?? 0;
    $abuse_other_emp = $row['abuse_other_emp'] ?? 0;
    $report_emp_male = $row['report_emp_male'] ?? 0;
    $report_emp_female = $row['report_emp_female'] ?? 0;
    $report_emp = $row['report_emp'] ?? 0;
    $confide_emp_male = $row['confide_emp_male'] ?? 0;
    $confide_emp_female = $row['confide_emp_female'] ?? 0;
    $confide_emp = $row['confide_emp'] ?? 0;
    $percent_fam_emp = $row['percent_fam_emp'] ?? 0;
    $percent_former_emp = $row['percent_former_emp'] ?? 0;
    $percent_other_emp = $row['percent_other_emp'] ?? 0;
}

$stmt_stat_abuse_employee->close();



?>