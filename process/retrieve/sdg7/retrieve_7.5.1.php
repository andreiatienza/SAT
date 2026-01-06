<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';


// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=================================== fetching data ====================
$sql_student_access_electricity = "
SELECT * FROM tb_student_access_electricity WHERE campus = '$campus'
";

if (! empty($selectedYear)) {
$sql_student_access_electricity .= " AND created_year = ?";
}

$stmt_student_access_electricity = $conn->prepare($sql_student_access_electricity);
if (! empty($selectedYear)) {
$stmt_student_access_electricity->bind_param("i", $selectedYear);
}
$stmt_student_access_electricity->execute();
$count_student_access_electricity = $stmt_student_access_electricity->get_result();

$total_students = $percentage_access = 0;
if ($count_student_access_electricity && $count_student_access_electricity->num_rows > 0) {
$countRow  = $count_student_access_electricity->fetch_assoc();
$total_students = $countRow['total_students'] ?? 0;
$percentage_access = $countRow['percentage_access'] ?? 0;

}
$stmt_student_access_electricity->close();

?>