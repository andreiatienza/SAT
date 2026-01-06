<?php
error_reporting(0);
ini_set('display_errors', 0);
session_start();
require_once '../../../process/server/conn.php';

if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus'])) {
    header('Location: /Sustainability-Assessment-Tool-main/not_authorized.php');
    exit();
}

// // Check if user is logged in and has admin privileges
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
//     header('Location: ../../../index.php');
//     exit();
// }

// Define SDG colors
$sdg_colors = [
    1 => '#E5243B',  // No Poverty - Red
    2 => '#DDA63A',  // Zero Hunger - Yellow
    3 => '#4C9F38',  // Good Health - Green
    4 => '#C5192D',  // Quality Education - Dark Red
    5 => '#FF3A21',  // Gender Equality - Orange Red
    6 => '#26BDE2',  // Clean Water - Light Blue
    7 => '#FCC30B',  // Affordable Energy - Yellow
    8 => '#A21942',  // Decent Work - Burgundy
    9 => '#FD6925',  // Industry Innovation - Orange
    10 => '#DD1367', // Reduced Inequalities - Magenta
    11 => '#FD9D24', // Sustainable Cities - Orange
    12 => '#BF8B2E', // Responsible Consumption - Brown
    13 => '#3F7E44', // Climate Action - Dark Green
    14 => '#0A97D9', // Life Below Water - Blue
    15 => '#56C02B', // Life on Land - Light Green
    16 => '#00689D', // Peace and Justice - Dark Blue
    17 => '#19486A'  // Partnerships - Navy Blue
];

// Fetch SDGs from database
$query = "SELECT * FROM tb_sdgs ORDER BY sdg_ID";
$result = mysqli_query($conn, $query);
$sdgs = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG Reports</title>
    
    <!-- CSS Dependencies -->
    <link rel="shortcut icon" href="../../../assets/images/sdo/sdo-logo-lipa.jpg" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../../styles/report.css">
    <style>
.sdg-report-title {
    color: #800000;
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    font-size: 2.5rem;
    margin: 2.5rem 0 0.5rem 0;
    text-align: left;
    letter-spacing: 1px;
    position: relative;
    display: inline-block;
}
.sdg-report-underline {
    width: 60px;
    height: 6px;
    background: #ffd600;
    border-radius: 3px;
    position: absolute;
    left: 0;
    bottom: -10px;
}
.sdg-info-box {
    background: #eaf7fd;
    border-left: 5px solid #23b6c8;
    color: #222;
    font-family: 'Poppins', Arial, sans-serif;
    font-size: 1.05rem;
    padding: 0.4rem 1.1rem 0.4rem 1.1rem;
    margin-top: 1.2rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    box-shadow: none;
    border-radius: 3px;
    min-height: 32px;
}
.sdg-info-box i {
    color: #222;
    background: #d1ecf1;
    border-radius: 50%;
    font-size: 1.2rem;
    margin-right: 0.7rem;
    padding: 0.25em 0.4em;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
</style>
</head>

<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <?php 
            $current_page = 'admin-reports.php';
            include '../../../components/sidebar/sidebar.php'; 
            ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="sdg-report-title">SDG Reports
                    <div class="sdg-report-underline"></div>
                </div>
                <div class="sdg-info-box">
                    <i class="fas fa-info-circle"></i>
                    Click a goal below to view and print its full report, evidence, and university progress.
                </div>
                <div id="sdg-report-container">
                    <?php
                    $sdg_icons = [
                        1 => "g1.png", 2 => "g2.png", 3 => "g3.png", 4 => "g4.png",
                        5 => "g5.png", 6 => "g6.png", 7 => "g7.png", 8 => "g8.png",
                        9 => "g9.png", 10 => "g10.png", 11 => "g11.png", 12 => "g12.png",
                        13 => "g13.png", 14 => "g14.png", 15 => "g15.png", 16 => "g16.png",
                        17 => "g17.png"
                    ];

                    foreach ($sdg_icons as $sdg_number => $icon) {
                        $color = $sdg_colors[$sdg_number] ?? '#000000'; // Default to black if not found
                        echo "
                        <div class='sdg-card card-loading' 
                             style='background-image: url(\"../../../assets/images/sdg-icons/$icon\");'
                             onclick='viewReport($sdg_number)'>
                            <div class='sdg-number' style='background-color: $color;'>SDG {$sdg_number}</div>
                            <div class='card-content'>
                                <p>Sustainable Development Goal {$sdg_number}</p>
                                <a href='sdg{$sdg_number}_report.php' class='view-report-btn' style='background-color: $color;'>
                                    <i class='fas fa-chart-bar me-2'></i>View Report
                                </a>
                            </div>
                        </div>";
                    }
                    ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    
    
</body>
</html>