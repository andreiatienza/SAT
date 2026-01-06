<?php
error_reporting(0);
session_start();

// SDG colors (same as report.php)
$sdg_colors = [
    1 => '#E5243B', 2 => '#DDA63A', 3 => '#4C9F38', 4 => '#C5192D',
    5 => '#FF3A21', 6 => '#26BDE2', 7 => '#FCC30B', 8 => '#A21942',
    9 => '#FD6925', 10 => '#DD1367', 11 => '#FD9D24', 12 => '#BF8B2E',
    13 => '#3F7E44', 14 => '#0A97D9', 15 => '#56C02B', 16 => '#00689D', 17 => '#19486A'
];
$sdg_icons = [
    1 => "g1.png", 2 => "g2.png", 3 => "g3.png", 4 => "g4.png",
    5 => "g5.png", 6 => "g6.png", 7 => "g7.png", 8 => "g8.png",
    9 => "g9.png", 10 => "g10.png", 11 => "g11.png", 12 => "g12.png",
    13 => "g13.png", 14 => "g14.png", 15 => "g15.png", 16 => "g16.png", 17 => "g17.png"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG Tabulation</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../styles/report.css">
    <style>
        body { background: linear-gradient(135deg, #f4f4f4 60%, #e9ecef 100%); min-height: 100vh; }
        .tabulation-title {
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
        .tabulation-underline {
            width: 60px;
            height: 6px;
            background: #ffd600;
            border-radius: 3px;
            position: absolute;
            left: 0;
            bottom: -10px;
        }
        .info-box {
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
        .info-box i {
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
        .tabulation-divider {
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, #e5243b, #4c9f38, #19486a);
            border-radius: 2px;
            margin: 0 auto 2rem auto;
            opacity: 0.7;
            display: none;
        }
        #sdg-report-container {
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            border-radius: 18px;
            background: #fff;
            padding: 2.5rem 2rem 2rem 2rem;
            margin-bottom: 2rem;
        }
        .sdg-card {
            box-shadow: 0 4px 18px rgba(44, 62, 80, 0.13);
            border: 1.5px solid #f0f0f0;
            transition: box-shadow 0.3s, transform 0.3s;
        }
        .sdg-card:hover {
            box-shadow: 0 12px 32px rgba(44, 62, 80, 0.18);
            transform: translateY(-8px) scale(1.03);
            z-index: 2;
        }
        @media (max-width: 768px) {
            #sdg-report-container {
                padding: 1.2rem 0.5rem 1.5rem 0.5rem;
        }
            .tabulation-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <?php if (file_exists('../../components/sidebar/sidebar.php')) include '../../components/sidebar/sidebar.php'; ?>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="tabulation-title">SDG Tabulation
                  <div class="tabulation-underline"></div>
                </div>
                <div class="info-box">
                  <i class="fas fa-info-circle"></i>
                  Select a Sustainable Development Goal below to view its tabulated data and analytics.
                </div>
                <div class="tabulation-divider"></div>
                <div id="sdg-report-container">
                    <?php
                    for ($i = 1; $i <= 17; $i++) {
                        $color = $sdg_colors[$i] ?? '#000000';
                        $icon = $sdg_icons[$i];
                        $tableUrl = "tabulation/sdg{$i}table.php";
                        echo "
                        <div class='sdg-card card-loading' style='background-image: url(\"../../assets/images/sdg-icons/$icon\");'>
                            <div class='sdg-number' style='background-color: $color;'>SDG {$i}</div>
                            <div class='card-content'>
                                <p>Sustainable Development Goal {$i}</p>
                                <a href='$tableUrl' class='view-report-btn' style='background-color: $color;'>
                                    <i class='fas fa-table me-2'></i>View Tabulation
                                </a>
                            </div>
                        </div>";
                    }
                    ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
