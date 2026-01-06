<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;
//================================================== 5.6.5 Solo parent =================================  

$sql_solo_parent = "SELECT * FROM tb_solo_parent WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_solo_parent .= " AND created_year = ?";
}

$stmt_solo_parent = $conn->prepare($sql_solo_parent);

if (!empty($selectedYear)) {
    $stmt_solo_parent->bind_param("i", $selectedYear);
}

$stmt_solo_parent->execute();
$result_solo_parent = $stmt_solo_parent->get_result();

$solo_parent_emp_male = $solo_parent_emp_female = $solo_parent_emp = 0;
$solo_emp_id_male = $solo_emp_id_female = $solo_emp_id = 0;
$solo_parent_stud_male = $solo_parent_stud_female = $solo_parent_stud = 0;
$solo_stud_id_male = $solo_stud_id_female = $solo_stud_id = 0;
$child_solo_emp = $child_solo_stud = 0;

if ($result_solo_parent && $row = $result_solo_parent->fetch_assoc()) {
    $solo_parent_emp_male = $row['solo_parent_emp_male'] ?? 0;
    $solo_parent_emp_female = $row['solo_parent_emp_female'] ?? 0;
    $solo_parent_emp = $row['solo_parent_emp'] ?? 0;
    $solo_emp_id_male = $row['solo_emp_id_male'] ?? 0;
    $solo_emp_id_female = $row['solo_emp_id_female'] ?? 0;
    $solo_emp_id = $row['solo_emp_id'] ?? 0;
    $solo_parent_stud_male = $row['solo_parent_stud_male'] ?? 0;
    $solo_parent_stud_female = $row['solo_parent_stud_female'] ?? 0;
    $solo_parent_stud = $row['solo_parent_stud'] ?? 0;
    $solo_stud_id_male = $row['solo_stud_id_male'] ?? 0;
    $solo_stud_id_female = $row['solo_stud_id_female'] ?? 0;
    $solo_stud_id = $row['solo_stud_id'] ?? 0;
    $child_solo_emp = $row['child_solo_emp'] ?? 0;
    $child_solo_stud = $row['child_solo_stud'] ?? 0;
}

$stmt_solo_parent->close();


?>