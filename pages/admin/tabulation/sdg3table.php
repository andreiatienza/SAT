<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg3_report_backend.php");

// Fetch points per indicator and total points for SDG 3
function get_sdg3_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 3
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')
                WHERE i.sdg_ID = 3
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')
                WHERE i.sdg_ID = 3
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 3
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
list($indicatorPoints, $totalPoints) = get_sdg3_points($selectedYear, $selectedCampus, $sessionCampus);

$main_campuses = [
    'PABLO BORBON' => ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'],
    'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
    'LIPA' => ['LIPA'],
    'MALVAR' => ['MALVAR'],
    'NASUGBU' => ['NASUGBU'],
    'ABOITIZ-LIMA' => ['ABOITIZ-LIMA'],
    // Add more as needed
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 3 Tabulation</title>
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
            background: #4C9F44;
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
            border: 2px solid #4C9F44;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #2d5a28;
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
            border-color: #4C9F44;
        }
        
        .filter-container select:focus {
            border-color: #4C9F44;
            box-shadow: 0 0 0 2px rgba(76, 159, 68, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        

        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(76, 159, 68, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #4C9F44;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #4C9F44;
            box-shadow: 0 0 0 2px rgba(76, 159, 68, 0.2);
        }
        

        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(76, 159, 68, 0.2);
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
            background: #4C9F44;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(76, 159, 68, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg3-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #4C9F44;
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
        .sdg3-back-btn:hover {
            background: #2d5a28;
            color: #fff;
            text-decoration: none;
        }
        .sdg3-back-btn i {
            font-size: 1.2rem;
        }
        
        .main-indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .main-indicator-title {
            background-color: #4C9F44;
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
            color: #4C9F44;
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
            border-color: #4C9F44;
        }
        
        .view-toggle-icon:hover {
            border-color: #4C9F44;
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
            background: #4C9F44;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #4C9F44;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #4C9F44;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #4C9F44;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #4C9F44;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #4C9F44;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #4C9F44;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #4C9F44;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #4C9F44;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #4C9F44;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(76, 159, 68, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #4C9F44;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #4C9F44;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #4C9F44;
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
            border-top: 5px solid #4C9F44;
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
            color: #4C9F44;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #4C9F44;
            background: #f8f9fa;
            color: #4C9F44;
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
        <div class="sdg-header">SDG 3 Good Health and Well-being</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                <?php 
            // Define campus arrays for better organization
            $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
            $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
            
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($_SESSION['campus'] === 'CSD' || $_SESSION['campus'] === 'PABLO BORBON' || $_SESSION['campus'] === 'ALANGILAN');
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #4C9F44; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
                    <?php if ($_SESSION['campus'] === 'CSD'): ?>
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
                    <?php elseif ($_SESSION['campus'] === 'PABLO BORBON'): ?>
                        <option value="PABLO_BORBON_CAMPUSES" <?php if($selectedCampus == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                        <?php foreach ($pablo_borbon_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($_SESSION['campus'] === 'ALANGILAN'): ?>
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
        <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #4C9F44; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                                                                 <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #4C9F44; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                 All
             </button>
                                <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #4C9F44; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(76, 159, 68, 0.15);">
                <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                    <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                </div>
                <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.1" style="margin-right: 8px;">
                    <label for="indicator-3.1" style="margin: 0; cursor: pointer; font-weight: 500;">3.1</label>
                </div>
                <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.1.1" style="margin-right: 8px;">
                    <label for="indicator-3.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">3.1.1</label>
                </div>
                <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.2" style="margin-right: 8px;">
                    <label for="indicator-3.2" style="margin: 0; cursor: pointer; font-weight: 500;">3.2</label>
                </div>
                <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.2.1" style="margin-right: 8px;">
                    <label for="indicator-3.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">3.2.1</label>
                </div>
                <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.2.2" style="margin-right: 8px;">
                    <label for="indicator-3.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">3.2.2</label>
                </div>
                <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.2.3" style="margin-right: 8px;">
                    <label for="indicator-3.2.3" style="margin: 0; cursor: pointer; font-weight: 500;">3.2.3</label>
                </div>
                <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.2.4" style="margin-right: 8px;">
                    <label for="indicator-3.2.4" style="margin: 0; cursor: pointer; font-weight: 500;">3.2.4</label>
                </div>
                <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.2.5" style="margin-right: 8px;">
                    <label for="indicator-3.2.5" style="margin: 0; cursor: pointer; font-weight: 500;">3.2.5</label>
                </div>
                <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                    <input type="checkbox" id="indicator-3.2.6" style="margin-right: 8px;">
                    <label for="indicator-3.2.6" style="margin: 0; cursor: pointer; font-weight: 500;">3.2.6</label>
                </div>
                <div style="padding: 8px 12px; padding-left: 32px;">
                    <input type="checkbox" id="indicator-3.2.7" style="margin-right: 8px;">
                    <label for="indicator-3.2.7" style="margin: 0; cursor: pointer; font-weight: 500;">3.2.7</label>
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
                color: #4C9F44;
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
        
        // Only process the first table (main indicator data)
        if (tables.length > 0) {
            const mainTable = tables[0];
            const rows = mainTable.querySelectorAll('tr');
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length >= 2) {
                    const label = cells[0].textContent.trim();
                    const value = cells[1].textContent.trim();
                    
                    // Skip "Total" rows for 3.2.1 Collaborations with Health Institutions
                    if (title.includes('3.2.1 Collaborations with Health Institutions') && 
                        (label.toLowerCase().includes('total') || row.classList.contains('tp-row'))) {
                        return; // Skip this row
                    }
                    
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
        
        // Clear previous chart
        chartContainer.innerHTML = '';
        
        if (chartData.length > 0) {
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
                                'rgba(76, 159, 68, 0.8)',   // SDG 3 Green (Primary)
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
                                'rgba(76, 159, 68, 1)',     // SDG 3 Green (Primary)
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
                            color: '#4C9F44'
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
                                color: '#4C9F44'
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            },
                            ticks: {
                                color: '#4C9F44',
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
            let subIndicatorNumber = subIndicatorContainer.getAttribute('data-indicator');
            
            // If no data-indicator, try to find it in parent containers
            if (!subIndicatorNumber) {
                let parentContainer = subIndicatorContainer.parentElement;
                while (parentContainer && !subIndicatorNumber) {
                    if (parentContainer.classList.contains('sub-indicator-container')) {
                        subIndicatorNumber = parentContainer.getAttribute('data-indicator');
                    }
                    parentContainer = parentContainer.parentElement;
                }
            }
            
            if (!subIndicatorNumber) {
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
            const exportUrl = `../sdg_export/sdg3export.php?format=${format}&sub_indicator=${subIndicatorNumber}&year=${year}&campus=${encodeURIComponent(campus)}`;
            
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
                // This is a sub-indicator (e.g., 3.1.1)
                // Don't automatically check parent indicators - let users select only specific sub-indicators
                // This allows showing only the selected sub-indicators
            } else {
                // This is a main indicator (e.g., 3.1)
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
                            // This is a main sub-indicator with number (e.g., "3.2.1 Collaborations with Health Institutions")
                            const subIndicatorValue = subIndicatorTitle.split(' ')[0]; // Extract "3.2.1" from "3.2.1 Collaborations with Health Institutions"
                            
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
                            // This is a nested sub-indicator without number (e.g., "Student Statistics")
                            // For nested sub-indicators, we need to check if their parent sub-indicator is selected
                            // Find the parent sub-indicator container
                            const parentSubContainer = subContainer.parentElement.closest('.sub-indicator-container');
                            if (parentSubContainer) {
                                const parentTitle = parentSubContainer.querySelector('.sub-indicator-title').textContent.trim();
                                const parentSubIndicatorValue = parentTitle.split(' ')[0]; // Extract "3.2.4" from "3.2.4 Sexual and Reproductive Health Care Services"
                                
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
        <h2>Total SDG 3 Points: <span style="color:#4C9F44;"><?php echo $totalPoints; ?></span></h2>
        
        <div class="main-indicator-container" data-indicator="3.1">
            <div class="main-indicator-title">3.1 Research on Health and Wellbeing</div>
            
            <div class="sub-indicator-container" data-indicator="3.1.1">
                <div class="sub-indicator-title">
                    3.1.1 Research on health and wellbeing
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
                    <tr class="highlight-row"><td colspan="2">Research on health and wellbeing</td></tr>
                    <tr><th>Description</th><th>Value</th></tr>
                    <tr><td>Total number of published research on health and wellbeing</td><td><?php echo $total_research_on_health_wellbeing; ?></td></tr>
                </table>
        
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="5">List of Published Research</td>
                    </tr>
            <tr>
                <th>Title of Research</th>
                <th>Author</th>
                <th>Year</th>
                <th>Clinical Citations</th>
                <th>Total Citations</th>
            </tr>
            <?php if (!empty($sdg3_research)): ?>
                <?php foreach ($sdg3_research as $research): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($research['title']); ?></td>
                        <td><?php echo htmlspecialchars($research['author']); ?></td>
                        <td><?php echo htmlspecialchars($research['year']); ?></td>
                        <td><?php echo htmlspecialchars($research['clinical']); ?></td>
                        <td><?php echo htmlspecialchars($research['citations']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5" style="text-align:center;">No research data available.</td></tr>
            <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="3.2">
            <div class="main-indicator-title">3.2 Collaborations and health services</div>
            <div class="sub-indicator-container" data-indicator="3.2.1">
                <div class="sub-indicator-title">
                    3.2.1 Collaborations with Health Institutions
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
                    <tr class="highlight-row"><td colspan="2">Collaborations with Health Institutions</td></tr>
                    <tr><th>Category</th><th>Count</th></tr>
                    <tr><td>Local collaborations</td><td><?php echo $total_local; ?></td></tr>
                    <tr><td>National collaborations</td><td><?php echo $total_national; ?></td></tr>
                    <tr><td>Global collaborations</td><td><?php echo $total_global; ?></td></tr>
                    <tr><td><strong>Total collaborations</strong></td><td><strong><?php echo $total_collaborations; ?></strong></td></tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="6">Details of Collaborations</td>
                    </tr>
            <tr>
                <th>Name of Health Institution</th>
                <th>Category</th>
                <th>Years in Collaboration</th>
                <th>Project Title/Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($collaboration_details)): ?>
                <?php foreach ($collaboration_details as $collab): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($collab['name']); ?></td>
                        <td><?php echo htmlspecialchars($collab['category']); ?></td>
                        <td><?php echo htmlspecialchars($collab['years']); ?></td>
                        <td><?php echo htmlspecialchars($collab['project']); ?></td>
                        <td><?php echo htmlspecialchars($collab['cost']); ?></td>
                        <td><?php echo htmlspecialchars($collab['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center;">No collaboration details available.</td></tr>
            <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="3.2.2">
                <div class="sub-indicator-title">
                    3.2.2 Health Outreach Programmes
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
                    <tr class="highlight-row"><td colspan="2">Health Outreach Programmes</td></tr>
            <tr><th>Description</th><th>Value</th></tr>
            <tr><td>Total number of health outreach programmes</td><td><?php echo $total_total_health_outreach_programs; ?></td></tr>
        </table>
        
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Details of Health Outreach PPAs</td>
                    </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg3_ppa1_details)): ?>
                <?php foreach ($sdg3_ppa1_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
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

            <div class="sub-indicator-container" data-indicator="3.2.3">
                <div class="sub-indicator-title">
                    3.2.3 Shared Sport Facilities
                </div>
                <!-- 3.2.3.1 Campus Sharing of Sports Facilities -->
                <div class="sub-indicator-container" data-indicator="3.2.3.1">
                    <div class="sub-indicator-title">
                        Campus Sharing of Sports Facilities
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
                        <tr class="highlight-row"><td colspan="2">Campus Sharing of Sports Facilities</td></tr>
                        <tr><th>Description</th><th>Value</th></tr>
                        <tr><td>Does your campus share sports facilities to the general public?</td><td><?php echo htmlspecialchars($result); ?></td></tr>
                    </table>
                </div>

                <!-- 3.2.3.2 Shared Sport Facilities Totals -->
                <div class="sub-indicator-container" data-indicator="3.2.3.2">
                    <div class="sub-indicator-title">
                        Shared Sport Facilities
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
                        <tr class="highlight-row"><td colspan="2">Shared Sport Facilities</td></tr>
                        <tr><th>Description</th><th>Value</th></tr>
                        <tr><td>Total number of approved requests from the community</td><td><?php echo $total_approved_request; ?></td></tr>
                        <tr><td>Total number of guests who benefited from free access</td><td><?php echo $total_guest_free_access; ?></td></tr>
                        <tr><td>Total amount generated from paid access to sport facilities (PHP)</td><td><?php echo $amount_generated; ?></td></tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-indicator="3.2.4">
                <div class="sub-indicator-title">
                    3.2.4 Sexual and Reproductive Health Care Services
                </div>
                
                <!-- 3.2.4.1 Student Statistics -->
                <div class="sub-indicator-container" data-indicator="3.2.4.1">
                    <div class="sub-indicator-title">
                        Student Statistics
                    <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
            <tr class="highlight-row">
                <td colspan="2">Student Statistics</td>
            </tr>
            <tr><th>Indicator</th><th>Count</th></tr>
            <tr><td>Total number of sexually active students (male/female)</td><td><?php echo $total_sexually_active; ?></td></tr>
            <tr><td>Total number of pregnant students</td><td><?php echo $preg_stud; ?></td></tr>
            <tr><td>Total number of students who have already given birth</td><td><?php echo $given_birth_stud; ?></td></tr>
            <tr><td>Total number of students with pregnancy loss</td><td><?php echo $preg_loss_stud; ?></td></tr>
            <tr><td>Total number of students who have impregnated someone</td><td><?php echo $impreg_stud; ?></td></tr>
            <tr><td>Total number of students tested for HIV/AIDS</td><td><?php echo $tested_hiv_stud; ?></td></tr>
        </table>
                </div>

                <!-- 3.2.4.2 Percentage Breakdown -->
                <div class="sub-indicator-container" data-indicator="3.2.4.2">
                    <div class="sub-indicator-title">
                        Percentage Breakdown
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                    <tr class="highlight-row">
                        <td colspan="2">Percentage Breakdown</td>
                    </tr>
                    <tr><th>Description</th><th>Percentage</th></tr>
                    <tr><td>Percentage of total student population who are sexually active</td><td><?php echo $percent_sexually_act_stud; ?>%</td></tr>
                    <tr><td>Percentage of female students currently pregnant</td><td><?php echo $percent_pregnant_stud; ?>%</td></tr>
                    <tr><td>Percentage of female students who have already given birth</td><td><?php echo $percent_birth_stud; ?>%</td></tr>
                    <tr><td>Percentage of female students who experienced pregnancy loss</td><td><?php echo $percent_loss_stud; ?>%</td></tr>
                    <tr><td>Percentage of male students who have impregnated someone</td><td><?php echo $percent_impreg_stud; ?>%</td></tr>
                    <tr><td>Percentage of students (male/female) tested for HIV/AIDS</td><td><?php echo $percent_hiv_stud; ?>%</td></tr>
                </table>
                </div>

                <!-- 3.2.4.3 List of Sexual and Reproductive Health-Care Services (PPAs) -->
                <div class="sub-indicator-container" data-indicator="3.2.4.3">
                    <div class="sub-indicator-title">
                        List of Sexual and Reproductive Health-Care Services (PPAs)
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                <table class="indicator-table" data-table-type="total-students">
                    <tr class="highlight-row"><td colspan="2">Total Sexual and Reproductive Health-Care Services for Students</td></tr>
                    <tr><th style="width:500px;">Description</th><th>Value</th></tr>
                    <tr><td style="width:500px;">Total number of sexual and reproductive health-care services for students</td><td><?php echo $total_total_sexual_repro_stud; ?></td></tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">List of Sexual and Reproductive Health-Care Services (PPAs)</td>
                    </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg3_sdg2_details)): ?>
                <?php foreach ($sdg3_sdg2_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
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
            </div>
            <div class="sub-indicator-container" data-indicator="3.2.5">
                <div class="sub-indicator-title">
                    3.2.5 Sexual and Reproductive Health Care Services for Employees
                </div>
                
                <!-- 3.2.5.1 Employee Statistics -->
                <div class="sub-indicator-container" data-indicator="3.2.5.1">
                    <div class="sub-indicator-title">
                        Employee Statistics
                    <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
            <tr class="highlight-row">
                <td colspan="2">Employee Statistics</td>
            </tr>
            <tr><th>Indicator</th><th>Count</th></tr>
            <tr><td>Total number of sexually active employees</td><td><?php echo $total_sexually_active; ?></td></tr>
            <tr><td>Total number of pregnant employees</td><td><?php echo $preg_emp; ?></td></tr>
            <tr><td>Total number of employees who have already given birth</td><td><?php echo $given_birth_emp; ?></td></tr>
            <tr><td>Total number of employees with pregnancy loss</td><td><?php echo $preg_loss_emp; ?></td></tr>
            <tr><td>Total number of employees who have impregnated someone</td><td><?php echo $impreg_emp; ?></td></tr>
            <tr><td>Total number of employees tested for HIV/AIDS</td><td><?php echo $tested_hiv_emp; ?></td></tr>
        </table>
                </div>

                <!-- 3.2.5.2 Percentage Breakdown -->
                <div class="sub-indicator-container" data-indicator="3.2.5.2">
                    <div class="sub-indicator-title">
                        Percentage Breakdown
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                    <tr class="highlight-row">
                        <td colspan="2">Percentage Breakdown</td>
                    </tr>
                    <tr><th>Description</th><th>Percentage</th></tr>
                    <tr><td>Percentage of employees who are sexually active</td><td><?php echo $percent_sexually_act_emp; ?>%</td></tr>
                    <tr><td>Percentage of female employees currently pregnant</td><td><?php echo $percent_pregnant_emp; ?>%</td></tr>
                    <tr><td>Percentage of female employees who have already given birth</td><td><?php echo $percent_birth_emp; ?>%</td></tr>
                    <tr><td>Percentage of female employees who experienced pregnancy loss</td><td><?php echo $percent_loss_emp; ?>%</td></tr>
                    <tr><td>Percentage of male employees who have impregnated someone</td><td><?php echo $percent_impreg_emp; ?>%</td></tr>
                    <tr><td>Percentage of employees (male and female) who have been tested for HIV/AIDS</td><td><?php echo $percent_hiv_emp; ?>%</td></tr>
                </table>
                </div>

                <!-- 3.2.5.3 Sexual and Reproductive Health-Care Services and List of PPA -->
                <div class="sub-indicator-container" data-indicator="3.2.5.3">
                    <div class="sub-indicator-title">
                        Sexual and Reproductive Health-Care Services
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                    <tr class="highlight-row">
                        <td colspan="2">Sexual and Reproductive Health-Care Services</td>
                    </tr>
            <tr>
                <th>Description</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of sexual and reproductive health-care services for employees</td>
                <td><?php echo $total_total_sexual_repro_emp; ?></td>
            </tr>
        </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">List of PPA</td>
                    </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg3_ppa3_details)): ?>
                <?php foreach ($sdg3_ppa3_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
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
            </div>

            <div class="sub-indicator-container" data-indicator="3.2.6">
                <div class="sub-indicator-title">
                    3.2.6 Mental Health Support for Students and Employees
                </div>
                
                <!-- 3.2.6.1 Mental Health Statistics -->
                <div class="sub-indicator-container" data-indicator="3.2.6.1">
                    <div class="sub-indicator-title">
                        Mental Health Statistics
                    <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
            <tr class="highlight-row">
                <td colspan="2">Mental Health Statistics</td>
            </tr>
            <tr><th>Indicator</th><th>Count</th></tr>
            <tr><td>Total number of students with psychiatric disorders</td><td><?php echo $total_stud_psychiatric; ?></td></tr>
            <tr><td>Total number of employees with psychiatric disorders</td><td><?php echo $total_emp_psychiatric; ?></td></tr>
        </table>
                </div>

                <!-- 3.2.6.2 Mental Health Programs and Activities -->
                <div class="sub-indicator-container" data-indicator="3.2.6.2">
                    <div class="sub-indicator-title">
                        Mental Health Programs and Activities
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                    <tr class="highlight-row">
                        <td colspan="2">Mental Health Programs and Activities</td>
                    </tr>
            <tr>
                <th>Description</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of mental health support services provided</td>
                <td><?php echo $total_total_mental_health_support; ?></td>
            </tr>
        </table>
       
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">List of Mental Health Support PPAs</td>
                    </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg3_ppa4_details)): ?>
                <?php foreach ($sdg3_ppa4_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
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
            </div>

            <div class="sub-indicator-container" data-indicator="3.2.7">
                <div class="sub-indicator-title">
                    3.2.7 Smoke/Vape-Free Policy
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
                    <tr class="highlight-row">
                        <td colspan="2">Smoke/Vape-Free Policy Summary</td>
            </tr>
            <tr><th>Description</th><th>Value</th></tr>
            <tr><td>Total number of smoke/vape-free policies</td><td><?php echo $total_total_number_policy; ?></td></tr>
            <tr><td>Total number of PPAs implemented under the policy</td><td><?php echo $total_ppas_accordance_policy; ?></td></tr>
        </table>
        
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">List of PPAs Aligned with Smoke/Vape-Free Policy</td>
                    </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (PHP)</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg3_ppa5_details)): ?>
                <?php foreach ($sdg3_ppa5_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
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
        </div>
        
    </div>

    <!-- Back Button -->
    <a href="../tabulation.php" class="sdg3-back-btn" title="Back">
        <i class="bi bi-arrow-left"></i>
    </a>
</body>
</html> 