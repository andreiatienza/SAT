<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//================================================ 3.2.6 Mental health support for students and employees  ====================================

$stud_psychiatric = $emp_psychiatric = 0;
// Query the tb_mental_health table to get the manually entered/updated data
$sql_mental_health = "SELECT * FROM tb_mental_health_support WHERE created_year = ? AND campus = ?";
$stmt_mental_health = $conn->prepare($sql_mental_health);
$stmt_mental_health->bind_param("is", $selectedYear, $campus);
$stmt_mental_health->execute();
$result_mental_health = $stmt_mental_health->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_mental_health && $result_mental_health->num_rows > 0) {
    $mental_health_data = $result_mental_health->fetch_assoc();
    
    // Override the values with those from the tb_mental_health table
    $stud_psychiatric = $mental_health_data['total_stud_psychiatric'];
    $emp_psychiatric = $mental_health_data['total_emp_psychiatric'];

}

// Close the statement
if (isset($stmt_mental_health)) {
    $stmt_mental_health->close();
}
    
    
?>

