<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

//================================================ 3.2.5 Sexual and reproductive health care services for employees ====================================
//=============================== new fetching data ==============================

$total_emp_sexually_active = $total_emp_pregnant = $total_emp_given_birth = $total_emp_pregnancy_loss = $total_emp_impregnated = $total_emp_tested_hiv_aids =
$percent_emp_sexually_active = $percent_emp_pregnant = $percent_emp_given_birth = $percent_emp_pregnancy_loss = $percent_emp_impregnant = $percent_emp_hiv_test = 0; 

// Query the tb_health_service table to get the manually entered/updated data
$sql_health_service = "SELECT * FROM tb_health_services_employee WHERE created_year = ? AND campus = ?";
$stmt_health_service = $conn->prepare($sql_health_service);
$stmt_health_service->bind_param("is", $selectedYear, $campus);
$stmt_health_service->execute();
$result_health_service = $stmt_health_service->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_health_service && $result_health_service->num_rows > 0) {
    $health_service_data = $result_health_service->fetch_assoc();
    
    // Override the values with those from the tb_health_service table
    $total_emp_sexually_active = $health_service_data['total_sexually_active'];
    $total_emp_pregnant = $health_service_data['preg_emp'];
    $total_emp_given_birth = $health_service_data['given_birth_emp'];
    $total_emp_pregnancy_loss = $health_service_data['preg_loss_emp'];
    $total_emp_impregnated = $health_service_data['impreg_emp'];
    
    $total_emp_tested_hiv_aids = $health_service_data['tested_hiv_emp'];
    $percent_emp_sexually_active = $health_service_data['percent_sexually_act_emp'];
    $percent_emp_pregnant = $health_service_data['percent_pregnant_emp'];

    $percent_emp_given_birth = $health_service_data['percent_birth_emp'];
    $percent_emp_pregnancy_loss = $health_service_data['percent_loss_emp'];
    $percent_emp_impregnant = $health_service_data['percent_impreg_emp'];
    $percent_emp_hiv_test = $health_service_data['percent_hiv_emp'];

}

// Close the statement
if (isset($stmt_health_service)) {
    $stmt_health_service->close();
}
    
    
?>

