<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$total_net_access = $percent_stud_net = 0;

// Query the tb_student_internet_access table to get the manually entered/updated data
$sql_stud_net_access = "SELECT * FROM tb_student_internet_access WHERE created_year = ? AND campus = ?";
$stmt_stud_net_access = $conn->prepare($sql_stud_net_access);
$stmt_stud_net_access->bind_param("is", $selectedYear, $campus);
$stmt_stud_net_access->execute();
$result_stud_net_access = $stmt_stud_net_access->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_stud_net_access && $result_stud_net_access->num_rows > 0) {
    $stud_net_access_data = $result_stud_net_access->fetch_assoc();
    
    // Override the values with those from the tb_student_internet_access table
    $total_net_access = $stud_net_access_data['total_students_with_internet'];
    $percent_stud_net = $stud_net_access_data['percentage_with_internet'];

}

// Close the statement
if (isset($stmt_stud_net_access)) {
    $stmt_stud_net_access->close();
}


?>