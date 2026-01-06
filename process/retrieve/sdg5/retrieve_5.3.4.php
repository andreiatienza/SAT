<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
$campus = $_SESSION['campus'] ?? null;
    
//=============================== new fetching data ==============================

$sql_womens_access_schemes = "SELECT * FROM tb_womens_access_schemes WHERE campus = '$campus'";

if (!empty($selectedYear)) {
    $sql_womens_access_schemes .= " AND created_year = ?";
}

$stmt_womens_access_schemes = $conn->prepare($sql_womens_access_schemes);

if (!empty($selectedYear)) {
    $stmt_womens_access_schemes->bind_param("i", $selectedYear);
}

$stmt_womens_access_schemes->execute();
$result_womens_access_schemes = $stmt_womens_access_schemes->get_result();

$percent_scholar_female = $percent_scholar_male = $percent_private_female = 0;
$percent_govern_female = $percent_priv_gov_female = $percent_rec_other_female = 0;

if ($result_womens_access_schemes && $row = $result_womens_access_schemes->fetch_assoc()) {
    $percent_scholar_female = $row['percent_scholar_female'] ?? 0;
    $percent_scholar_male = $row['percent_scholar_male'] ?? 0;
    $percent_private_female = $row['percent_private_female'] ?? 0;
    $percent_govern_female = $row['percent_govern_female'] ?? 0;
    $percent_priv_gov_female = $row['percent_priv_gov_female'] ?? 0;
    $percent_rec_other_female = $row['percent_rec_other_female'] ?? 0;
}

$stmt_womens_access_schemes->close();


?>