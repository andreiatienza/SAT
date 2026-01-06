<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;

    
//=============================== new fetching data ==============================

$male_ojt_inside_campus = $female_ojt_inside_campus = 0;
$male_ojt_outside_campus = $female_ojt_outside_campus = 0;
$male_ojt_both_campus = $female_ojt_both_campus = 0;
$percent_workplace = 0;

// Query the tb_ojt_incampus table to get the manually entered/updated data
$sql_ojt_incampus = "SELECT * FROM tb_ojt_incampus WHERE created_year = ? AND campus = ?";
$stmt_ojt_incampus = $conn->prepare($sql_ojt_incampus);
$stmt_ojt_incampus->bind_param("is", $selectedYear, $campus);
$stmt_ojt_incampus->execute();
$result_ojt_incampus = $stmt_ojt_incampus->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_ojt_incampus && $result_ojt_incampus->num_rows > 0) {
    $ojt_incampus_data = $result_ojt_incampus->fetch_assoc();
    
    // Override the values with those from the tb_ojt_incampus table
    $male_ojt_inside_campus = $ojt_incampus_data['male_ojts_inside_campus'];
    $female_ojt_inside_campus = $ojt_incampus_data['female_ojts_inside_campus'];
    $male_ojt_outside_campus = $ojt_incampus_data['male_ojts_outside_orgs'];
    $female_ojt_outside_campus = $ojt_incampus_data['female_ojts_outside_orgs'];
    $male_ojt_both_campus = $ojt_incampus_data['male_ojts_both_orgs'];
    $female_ojt_both_campus = $ojt_incampus_data['female_ojts_both_orgs'];
    $percent_workplace = $ojt_incampus_data['percentage_with_work_placements'];

}

// Close the statement
if (isset($stmt_ojt_incampus)) {
    $stmt_ojt_incampus->close();
}


?>