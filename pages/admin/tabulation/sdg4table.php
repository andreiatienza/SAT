<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg4_report_backend.php");

// Fetch points per indicator and total points for SDG 4
function get_sdg4_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 4
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')
                WHERE i.sdg_ID = 4
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')
                WHERE i.sdg_ID = 4
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 4
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $year, $campus);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $pt = $row['points'] ? floatval($row['points']) : 0;
        if ($sessionCampus === 'CSD' && $campus === 'CSD') {
            $pt = round($pt / $campusCount, 2);
        } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
            $pt = round($pt / 4, 2); // Divide by 4 campuses (Pablo Borbon, Lemery, Rosario, San Juan)
        } elseif ($campus === 'ALANGILAN_CAMPUSES') {
            $pt = round($pt / 4, 2); // Divide by 4 campuses (Alangilan, Lobo, Mabini, Balayan)
        }
        $points[$row['indicator_ID']] = $pt;
        $totalPoints += $pt;
    }
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $totalPoints = round($totalPoints, 2);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES' || $campus === 'ALANGILAN_CAMPUSES') {
        $totalPoints = round($totalPoints, 2);
    }
    
    $stmt->close();
    $conn->close();
    return [$points, $totalPoints];
}

$selectedYear = isset($_GET['year']) ? $_GET['year'] : date('Y');
$sessionCampus = $_SESSION['campus'] ?? null;

// Set default campus selection based on user's campus
if (isset($_GET['campus'])) {
    $selectedCampus = $_GET['campus'];
} else {
    // Default to campus group for Alangilan and Pablo Borbon users
    if ($sessionCampus === 'ALANGILAN') {
        $selectedCampus = 'ALANGILAN_CAMPUSES';
    } elseif ($sessionCampus === 'PABLO BORBON') {
        $selectedCampus = 'PABLO_BORBON_CAMPUSES';
    } else {
        $selectedCampus = $sessionCampus;
    }
}
list($indicatorPoints, $totalPoints) = get_sdg4_points($selectedYear, $selectedCampus, $sessionCampus);

$main_campuses = [
    'PABLO BORBON' => ['PABLO BORBON', 'SAN JUAN', 'ROSARIO', 'LEMERY'],
    'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
    'LIPA' => ['LIPA', 'JPLPC-MALVAR', 'ARASOF-NASUGBU'],
    'ABOITIZ-LIMA' => ['ABOITIZ-LIMA'],
    // Add more as needed
];
$current_main = $_SESSION['campus'];
if ($current_main === 'CSD') {
    $all_campuses = [];
    foreach ($main_campuses as $group) {
        $all_campuses = array_merge($all_campuses, $group);
    }
    $sub_campuses = array_unique($all_campuses);
    sort($sub_campuses);
} else {
    $sub_campuses = $main_campuses[$current_main] ?? [$current_main];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 4 Tabulation</title>
    <link rel="stylesheet" href="../../../styles/sdg_report.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px;
        }
        .sdg-header {
            background: #C5192D;
            color: #fff;
            font-weight: bold;
            font-size: 2em;
            padding: 10px 20px;
            display: inline-block;
        }
        .filter-container {
            margin-bottom: 0;
            margin-left: auto;
        }
        .filter-container form {
            display: flex;
            gap: 20px;
            align-items: center;
            background: #fff;
            border-radius: 12px;
            padding: 10px 20px;
        }
        .filter-container label {
            font-weight: 700;
            color: #222;
        }
        .filter-container select {
            border: 2px solid #C5192D;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #8a1120;
        }
        
        /* Enhanced filter container effects to match sdg17_report.php */
        .filter-container {
            transition: all 0.3s ease;
        }
        
        .filter-container:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        

        
        /* Loading state effects for dropdowns */
        .loading {
            opacity: 0.7;
            cursor: wait;
        }
        
        /* Hover effects for select elements */
        .filter-container select:hover {
            border-color: #C5192D;
        }
        
        .filter-container select:focus {
            border-color: #C5192D;
            box-shadow: 0 0 0 2px rgba(197, 25, 45, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        

        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(197, 25, 45, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #C5192D;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #C5192D;
            box-shadow: 0 0 0 2px rgba(197, 25, 45, 0.2);
        }
        

        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(197, 25, 45, 0.2);
        }
        
        /* Loading animation for the entire page */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .filter-container {
            animation: fadeInUp 0.6s ease-out;
        }
        .indicator-table { margin-bottom: 20px; width: 100%; border-collapse: collapse; }
        .indicator-table th, .indicator-table td { border: 1px solid #ddd; padding: 8px; }
        .indicator-table th { background: #f8f9fa; color: #333; }
        .indicator-title {
            background: #C5192D;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(197, 25, 45, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg4-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #C5192D;
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            z-index: 1000;
            transition: background 0.2s;
            text-decoration: none;
        }
        .sdg4-back-btn:hover {
            background: #8a1120;
            color: #fff;
            text-decoration: none;
        }
        .sdg4-back-btn i {
            font-size: 1.2rem;
        }
        
        .indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #fafafa;
            transition: all 0.3s ease;
        }
        
        .indicator-container:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-color: #C5192D;
        }
        
        .indicator-container h3 {
            color: #C5192D;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #C5192D;
        }
        
        .main-indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .main-indicator-title {
            background-color: #C5192D;
            color: white;
            padding: 15px 20px;
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .sub-indicator-container {
            margin: 0 0 20px 0;
            padding: 15px;
            border: 1px solid #aaa;
            border-radius: 4px;
            background-color: #fff;
        }
        
        /* Nested sub-indicator containers (inside main sub-indicators) should remain invisible and have no margin */
        .sub-indicator-container .sub-indicator-container {
            border: 1px solid transparent;
            margin: 0;
            padding: 10px;
        }
        
        .sub-indicator-title {
            color: #C5192D;
            font-size: 1.1em;
            font-weight: 600;
            margin: 0;
            padding-bottom: 8px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .view-toggle-icons {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .view-toggle-icon {
            width: 32px;
            height: 32px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #fff;
        }
        
        .view-toggle-icon.active {
            background: #f5f5f5;
            border-color: #C5192D;
        }
        
        .view-toggle-icon:hover {
            border-color: #C5192D;
            background: #f9f9f9;
        }
        
        .chart-icon {
            width: 20px;
            height: 20px;
            position: relative;
        }
        
        .chart-icon::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 2px;
            width: 4px;
            height: 8px;
            background: #C5192D;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #C5192D;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #C5192D;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #C5192D;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #C5192D;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #C5192D;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #C5192D;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #C5192D;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #C5192D;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #C5192D;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(197, 25, 45, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #C5192D;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #C5192D;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #C5192D;
        }
        
        .dropdown-item label {
            margin-bottom: 0;
            cursor: pointer;
            font-weight: 500;
        }
        
        .dropdown-divider {
            border-color: #e0e0e0;
            margin: 5px 0;
        }
        
        #indicatorFilterBtn {
            min-width: 200px;
            text-align: left;
            position: relative;
        }
        
        #indicatorFilterBtn::after {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            content: '';
            width: 0;
            height: 0;
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 5px solid #C5192D;
        }
        .export-buttons {
            display: flex;
            gap: 6px;
            align-items: center;
            margin-left: 10px;
        }
        .export-btn {
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            background: #fff;
            padding: 4px 8px;
            font-size: 0.95em;
            color: #C5192D;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #C5192D;
            background: #f8f9fa;
            color: #C5192D;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
        
        /* Chart container styling to ensure proper fit */
        .chart-container {
            box-sizing: border-box;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }
        
        /* Ensure chart container fits within nested sub-indicator containers */
        .sub-indicator-container .sub-indicator-container .chart-container {
            width: calc(100% - 20px);
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 4 Quality Education</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php 
            // Define campus arrays
            $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
            $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
            
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #C5192D; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
                    <?php if ($current_main === 'CSD'): ?>
                        <option value="CSD" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'CSD') echo 'selected'; ?>>All Campuses</option>
                        <optgroup label="Pablo Borbon Campuses">
                            <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                            <?php foreach ($pablo_borbon_campuses as $campus): ?>
                        <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                    <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Alangilan Campuses">
                            <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                            <?php foreach ($alangilan_campuses as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Other Constituent Campuses">
                            <option value="ABOITIZ-LIMA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ABOITIZ-LIMA') echo 'selected'; ?>>ABOITIZ-LIMA</option>
                            <option value="LIPA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'LIPA') echo 'selected'; ?>>LIPA</option>
                            <option value="JPLPC-MALVAR" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'JPLPC-MALVAR') echo 'selected'; ?>>JPLPC-MALVAR</option>
                            <option value="ARASOF-NASUGBU" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ARASOF-NASUGBU') echo 'selected'; ?>>ARASOF-NASUGBU</option>
                        </optgroup>
                    <?php elseif ($current_main === 'PABLO BORBON'): ?>
                        <option value="PABLO_BORBON_CAMPUSES" <?php if($selectedCampus == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                        <?php foreach ($pablo_borbon_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($current_main === 'ALANGILAN'): ?>
                        <option value="ALANGILAN_CAMPUSES" <?php if($selectedCampus == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach ($alangilan_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="year-filter">
                <label for="yearFilter" style="font-weight:600; margin-left:20px; color: #444; font-size: 14px;">Filter by Year:</label>
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #C5192D; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
                    <?php
                    $currentYear = date("Y");
                    for ($y = $currentYear; $y >= 2022; $y--) {
                        $selected = (isset($_GET['year']) && $_GET['year'] == $y) ? 'selected' : '';
                        echo "<option value=\"$y\" $selected>$y</option>";
                    } ?>
                </select>
            </div>
            <div class="indicator-filter">
                <label for="indicatorFilter" style="font-weight:600; margin-left:20px; color: #444; font-size: 14px;">Filter by Indicator:</label>
                <div class="custom-select" style="position: relative; display: inline-block; width: 150px;">
                                         <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #C5192D; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #C5192D; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(197, 25, 45, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.1" style="margin-right: 8px;">
                            <label for="indicator-4.1" style="margin: 0; cursor: pointer; font-weight: 500;">4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.1.1" style="margin-right: 8px;">
                            <label for="indicator-4.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">4.1.1</label>
                        </div>

                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.2" style="margin-right: 8px;">
                            <label for="indicator-4.2" style="margin: 0; cursor: pointer; font-weight: 500;">4.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.2.1" style="margin-right: 8px;">
                            <label for="indicator-4.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">4.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.2.2" style="margin-right: 8px;">
                            <label for="indicator-4.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">4.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.3" style="margin-right: 8px;">
                            <label for="indicator-4.3" style="margin: 0; cursor: pointer; font-weight: 500;">4.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.3.1" style="margin-right: 8px;">
                            <label for="indicator-4.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">4.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.3.2" style="margin-right: 8px;">
                            <label for="indicator-4.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">4.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.3.3" style="margin-right: 8px;">
                            <label for="indicator-4.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">4.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.3.4" style="margin-right: 8px;">
                            <label for="indicator-4.3.4" style="margin: 0; cursor: pointer; font-weight: 500;">4.3.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.3.5" style="margin-right: 8px;">
                            <label for="indicator-4.3.5" style="margin: 0; cursor: pointer; font-weight: 500;">4.3.5</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-4.4" style="margin-right: 8px;">
                            <label for="indicator-4.4" style="margin: 0; cursor: pointer; font-weight: 500;">4.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-4.4.1" style="margin-right: 8px;">
                            <label for="indicator-4.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">4.4.1</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add event listeners for view toggle icons
            document.querySelectorAll('.view-toggle-icon').forEach(icon => {
                icon.addEventListener('click', function() {
                    const container = this.closest('.sub-indicator-container');
                    const view = this.getAttribute('data-view') || (this.getAttribute('title') === 'Chart View' ? 'chart' : 'grid');
                    
                    if (view === 'chart') {
                        showChartView(container);
                    } else {
                        showTableView(container);
                    }
                    
                    // Update active state
                    container.querySelectorAll('.view-toggle-icon').forEach(icon => {
                        icon.classList.remove('active');
                    });
                    this.classList.add('active');
                });
            });
            
            function showChartView(container) {
                // Hide all tables in this container
                container.querySelectorAll('.indicator-table').forEach(table => {
                    table.style.display = 'none';
                });
                
                // Create or show chart container
                let chartContainer = container.querySelector('.chart-container');
                if (!chartContainer) {
                    chartContainer = document.createElement('div');
                    chartContainer.className = 'chart-container';
                    chartContainer.style.cssText = `
                        width: 100%;
                        box-sizing: border-box;
                        background: #f8f9fa;
                        border: 1px solid #e0e0e0;
                        border-radius: 8px;
                        padding: 20px;
                        margin-top: 10px;
                        text-align: center;
                        color: #C5192D;
                        height: 200px;
                        min-height: 300px;
                    `;
                    container.appendChild(chartContainer);
                }
                chartContainer.style.display = 'block';
                
                // Create chart based on the sub-indicator data
                createChartForSubIndicator(container, chartContainer);
            }
            
            function showTableView(container) {
                // Hide chart container if it exists
                const chartContainer = container.querySelector('.chart-container');
                if (chartContainer) {
                    chartContainer.style.display = 'none';
                }
                
                // Show all tables in this container
                container.querySelectorAll('.indicator-table').forEach(table => {
                    table.style.display = 'table';
                });
            }
            
            function createChartForSubIndicator(container, chartContainer) {
                // Get sub-indicator title - exclude export buttons
                const titleElement = container.querySelector('.sub-indicator-title');
                const title = titleElement.textContent.replace(/CSV|Excel/g, '').trim();
                
                // Extract data from only the first table (main indicator data)
                const tables = container.querySelectorAll('.indicator-table');
                const chartData = [];
                let isGenderChart = false;
                let genderData = {};
                
                // Check if this is a gender-based chart that should be stacked
                const isEligibleGraduates = title.includes('Eligible Graduates for Licensure');
                const isGraduatesAcquired = title.includes('Graduates Who Acquired Licenses');
                const isGraduatesFailed = title.includes('Graduates Who Failed Licensure Exam');
                const isGraduatesTook = title.includes('Graduates Who Took the Licensure Examination');
                const isLifelongPolicy = title.includes('Lifelong Learning Access Policy');
                
                if (isEligibleGraduates || isGraduatesAcquired || isGraduatesFailed || isGraduatesTook) {
                    isGenderChart = true;
                }
                
                // Only process the first table (main indicator data)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    
                    if (isGenderChart) {
                        // For gender charts, extract Male and Female data
                        rows.forEach(row => {
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 4) { // Program, Male, Female, Total
                                const program = cells[0].textContent.trim();
                                
                                // Skip header rows
                                if (program.toLowerCase().includes('program') || 
                                    program.toLowerCase().includes('no data')) {
                                    return;
                                }
                                
                                const maleValue = parseFloat(cells[1].textContent.replace(/[^\d.-]/g, ''));
                                const femaleValue = parseFloat(cells[2].textContent.replace(/[^\d.-]/g, ''));
                                
                                if (!isNaN(maleValue) && !isNaN(femaleValue)) {
                                    if (!genderData[program]) {
                                        genderData[program] = {};
                                    }
                                    genderData[program].male = maleValue;
                                    genderData[program].female = femaleValue;
                                }
                            }
                        });
                    } else {
                        // Regular chart processing
                        rows.forEach(row => {
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 2) {
                                const label = cells[0].textContent.trim();
                                const value = cells[1].textContent.trim();
                                
                                // Try to parse numeric values
                                const numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                                if (!isNaN(numericValue)) {
                                    chartData.push({
                                        label: label,
                                        value: numericValue
                                    });
                                }
                            }
                        });
                    }
                }
                
                // Clear previous chart
                chartContainer.innerHTML = '';
                
                if (isGenderChart && Object.keys(genderData).length > 0) {
                    // Create stacked gender comparison chart
                    const canvas = document.createElement('canvas');
                    canvas.id = 'chart-' + Math.random().toString(36).substr(2, 9);
                    canvas.style.cssText = `
                        width: 100% !important;
                        height: 400px !important;
                        max-width: 100%;
                        box-sizing: border-box;
                    `;
                    chartContainer.appendChild(canvas);
                    
                    const programs = Object.keys(genderData);
                    const maleData = programs.map(prog => genderData[prog].male);
                    const femaleData = programs.map(prog => genderData[prog].female);
                    
                    // Create stacked chart
                    const ctx = canvas.getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: programs,
                            datasets: [
                                {
                                    label: 'Male',
                                    data: maleData,
                                    backgroundColor: 'rgba(197, 25, 45, 0.8)',  // SDG 4 Red for Male
                                    borderColor: 'rgba(197, 25, 45, 1)',
                                    borderWidth: 2
                                },
                                {
                                    label: 'Female',
                                    data: femaleData,
                                    backgroundColor: 'rgba(46, 204, 113, 0.8)',  // Green for Female
                                    borderColor: 'rgba(46, 204, 113, 1)',
                                    borderWidth: 2
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',  // Horizontal bars
                            scales: {
                                x: {
                                    stacked: true,
                                    beginAtZero: true,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#C5192D'
                                    }
                                },
                                y: {
                                    stacked: true,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#C5192D',
                                        maxRotation: 0,
                                        minRotation: 0
                                    }
                                }
                            },
                            plugins: {
                                title: {
                                    display: true,
                                    text: title,
                                    font: {
                                        size: 16,
                                        weight: 'bold'
                                    },
                                    color: '#C5192D'
                                },
                                legend: {
                                    display: true,
                                    position: 'top',
                                    labels: {
                                        color: '#C5192D'
                                    }
                                }
                            }
                        }
                    });
                } else if (chartData.length > 0) {
                    // Create chart canvas
                    const canvas = document.createElement('canvas');
                    canvas.id = 'chart-' + Math.random().toString(36).substr(2, 9);
                    canvas.style.cssText = `
                        width: 100% !important;
                        height: 400px !important;
                        max-width: 100%;
                        box-sizing: border-box;
                    `;
                    chartContainer.appendChild(canvas);
                    
                    // Create chart
                    const ctx = canvas.getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: chartData.map(item => item.label),
                            datasets: [{
                                label: title,
                                data: chartData.map(item => item.value),
                                backgroundColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(197, 25, 45, 0.8)',   // SDG 4 Red (Primary)
                                        'rgba(52, 152, 219, 0.8)',  // Blue
                                        'rgba(155, 89, 182, 0.8)',  // Purple
                                        'rgba(46, 204, 113, 0.8)',  // Green
                                        'rgba(241, 196, 15, 0.8)',  // Yellow
                                        'rgba(230, 126, 34, 0.8)',  // Orange
                                        'rgba(231, 76, 60, 0.8)',   // Red
                                        'rgba(26, 188, 156, 0.8)',  // Teal
                                        'rgba(142, 68, 173, 0.8)',  // Dark Purple
                                        'rgba(243, 156, 18, 0.8)'   // Dark Orange
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(197, 25, 45, 1)',     // SDG 4 Red (Primary)
                                        'rgba(52, 152, 219, 1)',    // Blue
                                        'rgba(155, 89, 182, 1)',    // Purple
                                        'rgba(46, 204, 113, 1)',    // Green
                                        'rgba(241, 196, 15, 1)',    // Yellow
                                        'rgba(230, 126, 34, 1)',    // Orange
                                        'rgba(231, 76, 60, 1)',     // Red
                                        'rgba(26, 188, 156, 1)',    // Teal
                                        'rgba(142, 68, 173, 1)',    // Dark Purple
                                        'rgba(243, 156, 18, 1)'     // Dark Orange
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            plugins: {
                                title: {
                                    display: true,
                                    text: title,
                                    font: {
                                        size: 16,
                                        weight: 'bold'
                                    },
                                    color: '#C5192D'
                                },
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#C5192D'
                                    }
                                },
                                x: {
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#C5192D',
                                        maxRotation: 90,
                                        minRotation: 0
                                    }
                                }
                            }
                        }
                    });
                } else {
                    // Show message if no data
                    chartContainer.innerHTML = `
                        <div style="font-size: 1.2em; margin-bottom: 10px;">📊</div>
                        <div>Chart View</div>
                        <div style="font-size: 0.9em; color: #666; margin-top: 5px;">No numeric data available for chart visualization</div>
                    `;
                }
            }
            
            // Handle export button clicks
            document.addEventListener('click', function(e) {
                if (e.target.closest('.export-btn')) {
                    const exportBtn = e.target.closest('.export-btn');
                    const subIndicatorContainer = exportBtn.closest('.sub-indicator-container');
                    
                    // Get sub-indicator from data-indicator attribute
                    let subIndicator = subIndicatorContainer.getAttribute('data-indicator');
                    
                    // If not found, try to find it in parent containers
                    if (!subIndicator) {
                        let parent = subIndicatorContainer.parentElement;
                        while (parent && !subIndicator) {
                            if (parent.classList.contains('sub-indicator-container')) {
                                subIndicator = parent.getAttribute('data-indicator');
                            }
                            parent = parent.parentElement;
                        }
                    }
                    
                    if (!subIndicator) {
                        alert('Could not identify sub-indicator');
                        return;
                    }
                    const format = exportBtn.classList.contains('export-csv') ? 'csv' : 'excel';
                    
                    // Get current year and campus from the page
                    const yearFilter = document.getElementById('yearFilter');
                    const campusFilter = document.getElementById('campusFilter');
                    const year = yearFilter ? yearFilter.value : new Date().getFullYear();
                    const campus = campusFilter ? campusFilter.value : '<?php echo $_SESSION['campus']; ?>';
                    
                    // Create export URL
                    const exportUrl = `../sdg_export/sdg4export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                    
                    // Trigger download
                    window.open(exportUrl, '_blank');
                }
            });
            
            // Campus and year filter functionality
            var campusFilter = document.getElementById('campusFilter');
            var yearFilter = document.getElementById('yearFilter');
            if (campusFilter) {
                campusFilter.addEventListener('change', function() {
                    // Add loading state
                    this.classList.add('loading');
                    const url = new URL(window.location.href);
                    url.searchParams.set('campus', this.value);
                    window.location.href = url.toString();
                });
            }
            if (yearFilter) {
                yearFilter.addEventListener('change', function() {
                    // Add loading state
                    this.classList.add('loading');
                    const url = new URL(window.location.href);
                    url.searchParams.set('year', this.value);
                    window.location.href = url.toString();
                });
            }
            
            // Handle indicator filter dropdown
            const indicatorFilterBtn = document.getElementById('indicatorFilterBtn');
            const indicatorFilterDropdown = document.getElementById('indicatorFilterDropdown');
            
            if (indicatorFilterBtn && indicatorFilterDropdown) {
                // Set "All" checkbox as checked by default on page load
                const allCheckbox = document.getElementById('all-indicators');
                if (allCheckbox) {
                    allCheckbox.checked = true;
                }
                
                // Set initial state of "All" checkbox
                updateAllCheckboxState();
                
                // Toggle dropdown on button click
                indicatorFilterBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const isVisible = indicatorFilterDropdown.style.display === 'block';
                    indicatorFilterDropdown.style.display = isVisible ? 'none' : 'block';
                });
                
                // Close dropdown when clicking outside
                document.addEventListener('click', function(e) {
                    if (!indicatorFilterBtn.contains(e.target) && !indicatorFilterDropdown.contains(e.target)) {
                        indicatorFilterDropdown.style.display = 'none';
                    }
                });
                
                // Prevent dropdown from closing when clicking inside
                indicatorFilterDropdown.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
                
                // Handle checkbox changes
                indicatorFilterDropdown.addEventListener('change', function(e) {
                    if (e.target.type === 'checkbox') {
                        handleCheckboxChange(e.target);
                    }
                });
                
                // Add specific click handler for "All" checkbox to ensure it's clickable
                const allCheckboxElement = document.getElementById('all-indicators');
                if (allCheckboxElement) {
                    allCheckboxElement.addEventListener('click', function(e) {
                        // Prevent the event from being blocked if the checkbox is disabled
                        if (this.disabled) {
                            e.preventDefault();
                            return;
                        }
                    });
                }
                
                // Handle dropdown item clicks
                indicatorFilterDropdown.addEventListener('click', function(e) {
                    if (e.target.tagName === 'LABEL') {
                        e.preventDefault();
                        const checkbox = e.target.previousElementSibling;
                        if (checkbox && checkbox.type === 'checkbox') {
                            checkbox.checked = !checkbox.checked;
                            handleCheckboxChange(checkbox);
                        }
                    }
                });
            }
            
            function handleCheckboxChange(checkbox) {
                const value = checkbox.id.replace('indicator-', '');
                
                if (value === 'all') {
                    // Handle "All" checkbox
                    const checkedIndividualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators):checked');
                    
                    // If trying to uncheck "All" and no other checkboxes are selected, prevent it
                    if (!checkbox.checked && checkedIndividualCheckboxes.length === 0) {
                        checkbox.checked = true;
                        return;
                    }
                    
                    // If "All" checkbox is disabled, don't allow unchecking
                    if (checkbox.disabled && !checkbox.checked) {
                        checkbox.checked = true;
                        return;
                    }
                    
                    // When "All" is clicked, uncheck all individual checkboxes
                    const individualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators)');
                    individualCheckboxes.forEach(cb => {
                        cb.checked = false;
                    });
                    // Keep "All" checkbox unchecked
                    checkbox.checked = false;
                } else {
                    // Handle individual indicator checkboxes
                    // When any individual checkbox is clicked, uncheck the "All" checkbox
                    const allCheckbox = document.getElementById('all-indicators');
                    if (allCheckbox) {
                        allCheckbox.checked = false;
                    }
                    
                    // Handle parent-child relationships
                    if (value.includes('.')) {
                        // This is a sub-indicator (e.g., 4.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 4.1)
                        const subIndicatorCheckboxes = document.querySelectorAll(`#indicatorFilterDropdown input[type="checkbox"][id^="indicator-${value}."]`);
                        
                        // If main indicator is checked, check all its sub-indicators
                        // If main indicator is unchecked, uncheck all its sub-indicators
                        subIndicatorCheckboxes.forEach(subCheckbox => {
                            subCheckbox.checked = checkbox.checked;
                        });
                    }
                }
                
                updateVisibleIndicators();
                updateButtonText();
                updateAllCheckboxState();
            }
            
            function updateAllCheckboxState() {
                const allCheckbox = document.getElementById('all-indicators');
                const checkedIndividualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators):checked');
                
                if (allCheckbox) {
                    if (checkedIndividualCheckboxes.length === 0) {
                        // If no individual checkboxes are checked, make "All" checkbox checked and uncheckable
                        allCheckbox.checked = true;
                        allCheckbox.disabled = true;
                        allCheckbox.style.opacity = '0.6';
                    } else {
                        // If any individual checkboxes are checked, make "All" checkbox checkable and unchecked
                        allCheckbox.checked = false;
                        allCheckbox.disabled = false;
                        allCheckbox.style.opacity = '1';
                    }
                }
            }
            
            function updateVisibleIndicators() {
                const checkedCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:checked');
                const allCheckbox = document.getElementById('all-indicators');
                
                // If no checkboxes are checked, default to showing all indicators
                if (checkedCheckboxes.length === 0) {
                    document.querySelectorAll('.main-indicator-container').forEach(container => {
                        container.style.display = 'block';
                    });
                    document.querySelectorAll('.sub-indicator-container').forEach(container => {
                        container.style.display = 'block';
                    });
                    return;
                }
                
                if (allCheckbox && allCheckbox.checked) {
                    // Show all indicators
                    document.querySelectorAll('.main-indicator-container').forEach(container => {
                        container.style.display = 'block';
                    });
                    document.querySelectorAll('.sub-indicator-container').forEach(container => {
                        container.style.display = 'block';
                    });
                } else {
                    // Show only selected indicators and their sub-indicators
                    const selectedValues = Array.from(checkedCheckboxes).map(cb => cb.id.replace('indicator-', ''));
                    
                    document.querySelectorAll('.main-indicator-container').forEach(container => {
                        const indicatorValue = container.dataset.indicator;
                        
                        // Check if this main indicator is selected or has any selected sub-indicators
                        const isMainSelected = selectedValues.includes(indicatorValue);
                        const hasSelectedSubIndicator = selectedValues.some(value => value.startsWith(indicatorValue + '.'));
                        
                        if (isMainSelected || hasSelectedSubIndicator) {
                            container.style.display = 'block';
                            
                            // Show/hide sub-indicators within this main indicator
                            container.querySelectorAll('.sub-indicator-container').forEach(subContainer => {
                                const subIndicatorTitle = subContainer.querySelector('.sub-indicator-title').textContent.trim();
                                
                                // Check if this is a nested sub-indicator (no number in title)
                                const hasNumberInTitle = /^\d+\.\d+(?:\.\d+)?/.test(subIndicatorTitle);
                                
                                if (hasNumberInTitle) {
                                    // This is a main sub-indicator with number (e.g., "4.2.1 Proportion of Graduates with Licensure Qualifications")
                                    const subIndicatorValue = subIndicatorTitle.split(' ')[0]; // Extract "4.2.1" from "4.2.1 Proportion of Graduates with Licensure Qualifications"
                                    
                                    // Show sub-indicator only if:
                                    // 1. The main indicator is selected (show all its sub-indicators)
                                    // 2. This specific sub-indicator is selected (show only this one)
                                    if (isMainSelected) {
                                        // If main indicator is selected, show all its sub-indicators
                                        subContainer.style.display = 'block';
                                    } else if (selectedValues.includes(subIndicatorValue)) {
                                        // If only this specific sub-indicator is selected, show only this one
                                        subContainer.style.display = 'block';
                                    } else {
                                        // Hide this sub-indicator
                                        subContainer.style.display = 'none';
                                    }
                                } else {
                                    // This is a nested sub-indicator without number (e.g., "Eligible Graduates for Licensure")
                                    // For nested sub-indicators, we need to check if their parent sub-indicator is selected
                                    // Find the parent sub-indicator container
                                    const parentSubContainer = subContainer.parentElement.closest('.sub-indicator-container');
                                    if (parentSubContainer) {
                                        const parentTitle = parentSubContainer.querySelector('.sub-indicator-title').textContent.trim();
                                        const parentSubIndicatorValue = parentTitle.split(' ')[0]; // Extract "4.2.1" from "4.2.1 Proportion of Graduates with Licensure Qualifications"
                                        
                                        // Show nested sub-indicator if:
                                        // 1. The main indicator is selected (show all its sub-indicators)
                                        // 2. The parent sub-indicator is selected (show all its nested sub-indicators)
                                        if (isMainSelected || selectedValues.includes(parentSubIndicatorValue)) {
                                            subContainer.style.display = 'block';
                                        } else {
                                            subContainer.style.display = 'none';
                                        }
                                    } else {
                                        // If no parent found, show if main indicator is selected
                                        subContainer.style.display = isMainSelected ? 'block' : 'none';
                                    }
                                }
                            });
                        } else {
                            container.style.display = 'none';
                        }
                    });
                }
            }
            
            function updateButtonText() {
                const checkedCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:checked');
                const allCheckbox = document.getElementById('all-indicators');
                const button = document.getElementById('indicatorFilterBtn');
                
                // If no checkboxes are checked, show "All"
                if (checkedCheckboxes.length === 0) {
                    button.textContent = 'All';
                } else if (allCheckbox && allCheckbox.checked) {
                    button.textContent = 'All';
                } else if (checkedCheckboxes.length === 1) {
                    const label = checkedCheckboxes[0].nextElementSibling.textContent;
                    button.textContent = label;
                } else {
                    button.textContent = `${checkedCheckboxes.length} Selected`;
                }
            }
        });
        
        // Add page load animation for filter container
        const filterContainer = document.querySelector('.filter-container');
        if (filterContainer) {
            filterContainer.style.opacity = '0';
            filterContainer.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
                filterContainer.style.transition = 'all 0.3s ease';
                filterContainer.style.opacity = '1';
                filterContainer.style.transform = 'translateY(0)';
            }, 100);
        }
        </script>
    </div>
    <div>
        <h2>Total SDG 4 Points: <span style="color:#C5192D;"><?php echo $totalPoints; ?></span></h2>
        
        <div class="main-indicator-container" data-indicator="4.1">
            <div class="main-indicator-title">4.1 Research on Early Years and Lifelong Learning Education</div>
            
            <div class="sub-indicator-container" data-indicator="4.1.1">
                <div class="sub-indicator-title">
                    4.1.1 Research on Early Years and Lifelong Learning Education
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="2">Research on Early Years and Lifelong Learning Education</td></tr>
                    <tr><th>Description</th><th>Value</th></tr>
                    <tr><td>Total number of research on early years and lifelong education</td><td><?php echo $total_research_on_education; ?></td></tr>
                </table>
        
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="4">List of Research</td></tr>
            <tr>
                <th>Title of Research</th>
                <th>Author</th>
                <th>Year of Publication</th>
                <th>Total Number of Citations</th>
            </tr>
            <?php if (!empty($sdg4_research)): ?>
                <?php foreach ($sdg4_research as $research): ?>
                    <tr>
                        <td style="width:500px;"><?php echo htmlspecialchars($research['title']); ?></td>
                        <td><?php echo htmlspecialchars($research['author']); ?></td>
                        <td><?php echo htmlspecialchars($research['year']); ?></td>
                        <td><?php echo htmlspecialchars($research['citations']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No research data found.</td></tr>
            <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="4.2">
            <div class="main-indicator-title">4.2 Graduate Eligibility & Licensure Overview</div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    4.2.1 Proportion of Graduates with Licensure Qualifications
                </div>
                
                <!-- 4.2.1.1 Eligible Graduates for Licensure -->
                <div class="sub-indicator-container" data-indicator="4.2.1.1">
                    <div class="sub-indicator-title">
                        Eligible Graduates for Licensure
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="4">Eligible Graduates for Licensure</td></tr>
                        <tr><th style="width:500px;">Program</th><th>Male</th><th>Female</th><th>Eligible Graduates</th></tr>
                    <?php if (!empty($eligible_licensure_details)): ?>
                        <?php foreach ($eligible_licensure_details as $row): ?>
                            <tr>
                                <td style="width:500px;"><?php echo htmlspecialchars($row['program']); ?></td>
                                <td><?php echo htmlspecialchars($row['male_grads']); ?></td>
                                <td><?php echo htmlspecialchars($row['female_grads']); ?></td>
                                    <td><?php echo htmlspecialchars($row['total_grads']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No data available.</td></tr>
                    <?php endif; ?>
                </table>
                </div>

                <!-- 4.2.1.2 Graduates Who Took the Licensure Examination -->
                <div class="sub-indicator-container" data-indicator="4.2.1.5">
                    <div class="sub-indicator-title">
                        Graduates Who Took the Licensure Examination
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="4">Graduates Who Took the Licensure Examination</td></tr>
                        <tr><th style="width:500px;">Program</th><th>Male</th><th>Female</th><th>Took Graduates</th></tr>
                        <?php if (!empty($take_grad_details)): ?>
                            <?php foreach ($take_grad_details as $row): ?>
                                <tr>
                                    <td style="width:500px;"><?php echo htmlspecialchars($row['program']); ?></td>
                                    <td><?php echo htmlspecialchars($row['male_grads']); ?></td>
                                    <td><?php echo htmlspecialchars($row['female_grads']); ?></td>
                                    <td><?php echo htmlspecialchars($row['total_grads']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center;">No data available.</td></tr>
                        <?php endif; ?>
                    </table>
                </div>

                <!-- 4.2.1.3 Graduates Who Acquired Licenses -->
                <div class="sub-indicator-container" data-indicator="4.2.1.2">
                    <div class="sub-indicator-title">
                        Graduates Who Acquired Licenses
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="4">Graduates Who Acquired Licenses</td></tr>
                        <tr><th style="width:500px;">Program</th><th>Male</th><th>Female</th><th>Licensed Graduates</th></tr>
            <?php if (!empty($acquire_grads_details)): ?>
                <?php foreach ($acquire_grads_details as $row): ?>
                    <tr>
                        <td style="width:500px;"><?php echo htmlspecialchars($row['program']); ?></td>
                        <td><?php echo htmlspecialchars($row['male_grads']); ?></td>
                        <td><?php echo htmlspecialchars($row['female_grads']); ?></td>
                                    <td><?php echo htmlspecialchars($row['total_grads']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No data available.</td></tr>
            <?php endif; ?>
        </table>
                </div>

                <!-- 4.2.1.4 Graduates Who Failed Licensure Exam -->
                <div class="sub-indicator-container" data-indicator="4.2.1.3">
                    <div class="sub-indicator-title">
                        Graduates Who Failed Licensure Exam
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="4">Graduates Who Failed Licensure Exam</td></tr>
                        <tr><th style="width:500px;">Program</th><th>Male</th><th>Female</th><th>Failed Graduates</th></tr>
            <?php if (!empty($failed_grads_details)): ?>
                <?php foreach ($failed_grads_details as $row): ?>
                    <tr>
                        <td style="width:500px;"><?php echo htmlspecialchars($row['program']); ?></td>
                        <td><?php echo htmlspecialchars($row['male_grads']); ?></td>
                        <td><?php echo htmlspecialchars($row['female_grads']); ?></td>
                                    <td><?php echo htmlspecialchars($row['total_grads']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No data available.</td></tr>
            <?php endif; ?>
        </table>
                </div>

                <!-- 4.2.1.4 Licensure Statistics Summary -->
                <div class="sub-indicator-container" data-indicator="4.2.1.4">
                    <div class="sub-indicator-title">
                        Licensure Statistics Summary
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="2">Licensure Statistics Summary</td></tr>
            <tr><th style="width:500px;">Description</th><th>Value</th></tr>
            <tr><td style="width:500px;">Percentage of total graduates eligible for licensure examination</td><td><?php echo $percent_eligible; ?>%</td></tr>
            <tr><td style="width:500px;">Percentage of eligible graduates who took the licensure examination</td><td><?php echo $percent_took_exam; ?>%</td></tr>
            <tr><td style="width:500px;">Percentage of examinees who successfully acquired their license</td><td><?php echo $percent_acquire_exam; ?>%</td></tr>
            <tr><td style="width:500px;">Percentage of examinees who failed to pass the licensure examination</td><td><?php echo $percent_failed_exam; ?>%</td></tr>
        </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-indicator="4.2.2">
                <div class="sub-indicator-title">
                    4.2.2 Graduates with Teaching Qualifications (Primary Level)
                </div>
                
                <!-- 4.2.2.1 LET Passers by Program -->
                <div class="sub-indicator-container" data-indicator="4.2.2.1">
                    <div class="sub-indicator-title">
                        LET Passers by Program
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="2">LET Passers by Program</td></tr>
                        <tr><th style="width:500px;">LET Passers</th><th>Number of LET Passers</th></tr>
                        <tr><td style="width:500px;">Total LET Passers</td><td><?php echo $total_let_passers; ?></td></tr>
                        <tr><td style="width:500px;">Total BSED LET passers</td><td><?php echo $total_bsed_passers; ?></td></tr>
                        <tr><td style="width:500px;">Total BEED LET passers</td><td><?php echo $total_beed_passers; ?></td></tr>
                        <tr><td style="width:500px;">Total BPED LET passers</td><td><?php echo $total_bped_passers; ?></td></tr>
                        <tr><td style="width:500px;">Total BTLED LET passers</td><td><?php echo $total_btled_passers; ?></td></tr>
        </table>
                </div>

                <!-- 4.2.2.2 Teaching Qualifications Summary -->
                <div class="sub-indicator-container" data-indicator="4.2.2.2">
                    <div class="sub-indicator-title">
                        Teaching Qualifications Summary
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="2">Teaching Qualifications Summary</td></tr>
            <tr><th style="width:500px;">Description</th><th>Value</th></tr>
            <tr><td>Percentage of graduates who acquired a license and are qualified to teach at primary level</td><td><?php echo $percent_grads_license; ?>%</td></tr>
                </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="4.3">
            <div class="main-indicator-title">4.3 Lifelong learning measures</div>
            <div class="sub-indicator-container" data-indicator="4.3.1">
                <div class="sub-indicator-title">
                    4.3.1 Public Resources for Lifelong Learning
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="2">Public Resources for Lifelong Learning</td></tr>
                    <tr><th style="width:500px;">Description</th><th>Value</th></tr>
                    <tr><td style="width:500px;">Total number of free access programs for the public</td><td><?php echo $total_sdg4_ppa1; ?></td></tr>
                </table>
        
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="4">List of PPAs (Programs, Projects, or Activities)</td></tr>
            <tr>
                <th style="width:500px;">Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg4_ppa1_details)): ?>
                <?php foreach ($sdg4_ppa1_details as $ppa): ?>
                    <tr>
                        <td style="width:500px;"><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPA details available.</td></tr>
            <?php endif; ?>
        </table>

            </div>

            <div class="sub-indicator-container" data-indicator="4.3.2">
                <div class="sub-indicator-title">
                    4.3.2 Public Educational Events for Lifelong Learning
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="2">Public Educational Events for Lifelong Learning</td></tr>
            <tr><th style="width:500px;">Description</th><th>Value</th></tr>
            <tr><td style="width:500px;">Total number of educational events hosted and open to the general public</td><td><?php echo $total_sdg4_ppa2; ?></td></tr>
        </table>
        
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="4">List of Public Educational Events</td></tr>
            <tr>
                <th style="width:500px;">Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg4_ppa2_details)): ?>
                <?php foreach ($sdg4_ppa2_details as $ppa): ?>
                    <tr>
                        <td style="width:500px;"><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No event details available.</td></tr>
            <?php endif; ?>
        </table>

            </div>

            <div class="sub-indicator-container" data-indicator="4.3.3">
                <div class="sub-indicator-title">
                    4.3.3 Vocational Training Events (Open to General Public)
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="2">Vocational Training Events (Open to General Public)</td></tr>
            <tr><th style="width:500px;">Description</th><th>Value</th></tr>
            <tr><td style="width:500px;">Total number of vocational training events hosted for the public</td><td><?php echo $total_sdg4_ppa3; ?></td></tr>
        </table>
        
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="4">List of Vocational Training Events</td></tr>
            <tr>
                <th style="width:500px;">Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg4_ppa3_details)): ?>
                <?php foreach ($sdg4_ppa3_details as $ppa): ?>
                    <tr>
                        <td style="width:500px;"><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No vocational training event details available.</td></tr>
            <?php endif; ?>
        </table>

            </div>

            <div class="sub-indicator-container" data-indicator="4.3.4">
                <div class="sub-indicator-title">
                    4.3.4 Education Outreach Activities Beyond Campus (Extension Activities)
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="2">Education Outreach Activities Beyond Campus (Extension Activities)</td></tr>
            <tr><th style="width:500px;">Description</th><th>Value</th></tr>
            <tr><td style="width:500px;">Total number of education outreach activities conducted off-campus</td><td><?php echo $total_sdg4_ppa4; ?></td></tr>
        </table>
        
                <table class="indicator-table">
                    <tr class="highlight-row"><td colspan="4">List of Outreach Activities</td></tr>
            <tr>
                <th style="width:500px;">Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg4_ppa4_details)): ?>
                <?php foreach ($sdg4_ppa4_details as $ppa): ?>
                    <tr>
                        <td style="width:500px;"><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No outreach activity details available.</td></tr>
            <?php endif; ?>
        </table>
        
            </div>

            <div class="sub-indicator-container" data-indicator="4.3.5">
                <div class="sub-indicator-title">
                    4.3.5 Lifelong Learning Access Policy
                </div>

                <!-- 4.3.5.1 Lifelong Learning Access Policy (with Implemented PPA) -->
                <div class="sub-indicator-container" data-indicator="4.3.5.1">
                    <div class="sub-indicator-title">
                        Lifelong Learning Access Policy
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="2">Lifelong Learning Access Policy</td></tr>
                        <tr><th style="width:500px;">Description</th><th>Value</th></tr>
                        <tr><td style="width:500px;">Total number of students aged 50 years old and above</td><td><?php echo $total_old_student; ?></td></tr>
                        <tr><td style="width:500px;">Total number of lifelong learning access policies</td><td><?php echo $total_sdg4_ppa5; ?></td></tr>
                        <tr><td style="width:500px;">Total number of PPAs implemented in accordance with the policy</td><td><?php echo $total_sdg4_policy; ?></td></tr>
                    </table>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="4">Implemented PPA</td></tr>
                        <tr>
                            <th style="width:500px;">Title of the PPA</th>
                            <th>Short Description</th>
                            <th>Total Cost (PHP)</th>
                            <th>Fund Source</th>
                        </tr>
                        <?php if (!empty($sdg4_ppa5_details)): ?>
                            <?php foreach ($sdg4_ppa5_details as $ppa): ?>
                                <tr>
                                    <td style="width:500px;"><?php echo htmlspecialchars($ppa['title']); ?></td>
                                    <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                    <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                    <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center;">No PPA details available.</td></tr>
                        <?php endif; ?>
                    </table>
                </div>

                <!-- 4.3.5.2 Lifelong Learning Percentages -->
                <div class="sub-indicator-container" data-indicator="4.3.5.2">
                    <div class="sub-indicator-title">
                        Lifelong Learning Percentages
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="2">Lifelong Learning Percentages</td></tr>
                        <tr><th style="width:500px;">Description</th><th>Value</th></tr>
                        <tr><td style="width:500px;">Percentage of the student population aged 50 years old and above</td><td><?php echo $percent_old_stud; ?>%</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="4.4">
            <div class="main-indicator-title">4.4 Proportion of firstgeneration students</div>
            <div class="sub-indicator-container" data-indicator="4.4.1">
                <div class="sub-indicator-title">
                    4.4.1 Proportion of First-Generation Students
                </div>
                
                <!-- 4.4.1.1 First-Generation Student Statistics -->
                <div class="sub-indicator-container" data-indicator="4.4.1.1">
                    <div class="sub-indicator-title">
                        First-Generation Student Statistics
                    <div class="view-toggle-icons">
                        <div class="view-toggle-icon active" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                        <div class="view-toggle-icon" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="2">First-Generation Student Statistics</td></tr>
                    <tr><th style="width:500px;">Description</th><th>Value</th></tr>
                    <tr><td style="width:500px;">Total number of first-generation students</td><td><?php echo $total_first_gen; ?></td></tr>
                    <tr><td style="width:500px;">Total number of first-year students</td><td><?php echo $total_first_stud; ?></td></tr>
                    <tr><td style="width:500px;">Total number of first-generation students in first year</td><td><?php echo $total_first_gen_first_year; ?></td></tr>
                    </table>
                </div>

                <!-- 4.4.1.2 First-Generation Student Percentages -->
                <div class="sub-indicator-container" data-indicator="4.4.1.2">
                    <div class="sub-indicator-title">
                        First-Generation Student Percentages
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" title="Chart View">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row"><td colspan="2">First-Generation Student Percentages</td></tr>
                        <tr><th style="width:500px;">Description</th><th>Value</th></tr>
                    <tr><td style="width:500px;">Percentage of total student population who are first-generation</td><td><?php echo $percent_first_gen; ?>%</td></tr>
                    <tr><td style="width:500px;">Percentage of first-year students who are first-generation</td><td><?php echo $percent_first_year_first_gen; ?>%</td></tr>
                </table>
                </div>
            </div>
        </div>
    </div>

    <a href="../tabulation.php" class="sdg4-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>
</body>
</html> 