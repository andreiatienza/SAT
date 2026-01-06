<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//=============================== new fetching data ==============================

$total_sex_active = $total_stud_pregnancy = $total_stud_given_birth = $total_stud_pregnancy_loss = $total_stud_impregnated = 
$total_stud_tested_hiv_aids = $percent_sexually_active = $percent_pregnant = $percent_given_birth = $percent_pregnancy_loss = 
$percent_impregnant = $percent_hiv_test = 0;
// Query the tb_health_service table to get the manually entered/updated data
$sql_health_service = "SELECT * FROM tb_health_services_students WHERE created_year = ? AND campus = ?";
$stmt_health_service = $conn->prepare($sql_health_service);
$stmt_health_service->bind_param("is", $selectedYear, $campus);
$stmt_health_service->execute();
$result_health_service = $stmt_health_service->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_health_service && $result_health_service->num_rows > 0) {
    $health_service_data = $result_health_service->fetch_assoc();
    
    // Override the values with those from the tb_health_service table
    $total_sex_active = $health_service_data['total_sexually_active'];
    $total_stud_pregnancy = $health_service_data['preg_stud'];
    $total_stud_given_birth = $health_service_data['given_birth_stud'];
    $total_stud_pregnancy_loss = $health_service_data['preg_loss_stud'];
    $total_stud_impregnated = $health_service_data['impreg_stud'];
    
    $total_stud_tested_hiv_aids = $health_service_data['tested_hiv_stud'];
    $percent_sexually_active = $health_service_data['percent_sexually_act_stud'];
    $percent_pregnant = $health_service_data['percent_pregnant_stud'];

    $percent_given_birth = $health_service_data['percent_birth_stud'];
    $percent_pregnancy_loss = $health_service_data['percent_loss_stud'];
    $percent_impregnant = $health_service_data['percent_impreg_stud'];
    $percent_hiv_test = $health_service_data['percent_hiv_stud'];

}

// Close the statement
if (isset($stmt_health_service)) {
    $stmt_health_service->close();
}
    
    
?>

