<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

    
//=============================== new fetching data ==============================

$male_stud_legal_assist = $female_stud_legal_assist = 0;

// Query the tb_student_legal_ass table to get the manually entered/updated data
$sql_stud_legal_ass = "SELECT * FROM tb_student_legal_ass WHERE created_year = ? AND campus = ?";
$stmt_stud_legal_ass = $conn->prepare($sql_stud_legal_ass);
$stmt_stud_legal_ass->bind_param("is", $selectedYear, $campus);
$stmt_stud_legal_ass->execute();
$result_stud_legal_ass = $stmt_stud_legal_ass->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_stud_legal_ass && $result_stud_legal_ass->num_rows > 0) {
    $stud_legal_ass_data = $result_stud_legal_ass->fetch_assoc();
    
    // Override the values with those from the tb_student_legal_ass table
    $male_stud_legal_assist = $stud_legal_ass_data['students_male'];
    $female_stud_legal_assist = $stud_legal_ass_data['students_female'];

}

// Close the statement
if (isset($stmt_stud_legal_ass)) {
    $stmt_stud_legal_ass->close();
}


?>