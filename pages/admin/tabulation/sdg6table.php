<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg6_report_backend.php");

// Pass the selected campus to the backend
$GLOBALS['selectedCampus'] = $selectedCampus;

// Fetch points per indicator and total points for SDG 6
function get_sdg6_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 6
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')
                WHERE i.sdg_ID = 6
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')
                WHERE i.sdg_ID = 6
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 6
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
list($indicatorPoints, $totalPoints) = get_sdg6_points($selectedYear, $selectedCampus, $sessionCampus);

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
    <title>SDG 6 Tabulation</title>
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
            background: #26BDE2;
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
            border: 2px solid #26BDE2;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #1E9BC2;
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
            border-color: #26BDE2;
        }
        
        .filter-container select:focus {
            border-color: #26BDE2;
            box-shadow: 0 0 0 2px rgba(38, 189, 226, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        

        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(38, 189, 226, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #26BDE2;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #26BDE2;
            box-shadow: 0 0 0 2px rgba(38, 189, 226, 0.2);
        }
        

        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(38, 189, 226, 0.2);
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
            background: #26BDE2;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(38, 189, 226, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg6-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #26BDE2;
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
        .sdg6-back-btn:hover {
            background: #1E9BC2;
            color: #fff;
            text-decoration: none;
        }
        .sdg6-back-btn i {
            font-size: 1.2rem;
        }
        
        .chart-container {
            width: 100%;
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-top: 10px;
            text-align: center;
            color: #26BDE2;
            min-height: 300px;
        }
        
        .main-indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .main-indicator-title {
            background-color: #26BDE2;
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
        }
        
        .sub-indicator-title {
            color: #26BDE2;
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
            border-color: #26BDE2;
        }
        
        /* Indicator Filter Styles */
        #indicatorFilterBtn {
            cursor: pointer;
        }
        

        
        .view-toggle-icon:hover {
            border-color: #26BDE2;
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
            background: #26BDE2;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #26BDE2;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #26BDE2;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #26BDE2;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #26BDE2;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #26BDE2;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #26BDE2;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #26BDE2;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #26BDE2;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #26BDE2;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(38, 189, 226, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #26BDE2;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #26BDE2;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #26BDE2;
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
            content: '';
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 5px solid #26BDE2;
            pointer-events: none;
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
            color: #26BDE2;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #26BDE2;
            background: #f8f9fa;
            color: #26BDE2;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 6 Clean Water and Sanitation</div>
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
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #26BDE2; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #26BDE2; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #26BDE2; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #26BDE2; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(38, 189, 226, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.1" style="margin-right: 8px;">
                            <label for="indicator-6.1" style="margin: 0; cursor: pointer; font-weight: 500;">6.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.1.1" style="margin-right: 8px;">
                            <label for="indicator-6.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">6.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.2" style="margin-right: 8px;">
                            <label for="indicator-6.2" style="margin: 0; cursor: pointer; font-weight: 500;">6.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.2.1" style="margin-right: 8px;">
                            <label for="indicator-6.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">6.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.2.2" style="margin-right: 8px;">
                            <label for="indicator-6.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">6.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.3" style="margin-right: 8px;">
                            <label for="indicator-6.3" style="margin: 0; cursor: pointer; font-weight: 500;">6.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.3.1" style="margin-right: 8px;">
                            <label for="indicator-6.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">6.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.3.2" style="margin-right: 8px;">
                            <label for="indicator-6.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">6.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.3.3" style="margin-right: 8px;">
                            <label for="indicator-6.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">6.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.3.4" style="margin-right: 8px;">
                            <label for="indicator-6.3.4" style="margin: 0; cursor: pointer; font-weight: 500;">6.3.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.3.5" style="margin-right: 8px;">
                            <label for="indicator-6.3.5" style="margin: 0; cursor: pointer; font-weight: 500;">6.3.5</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.4" style="margin-right: 8px;">
                            <label for="indicator-6.4" style="margin: 0; cursor: pointer; font-weight: 500;">6.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.4.1" style="margin-right: 8px;">
                            <label for="indicator-6.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">6.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.4.2" style="margin-right: 8px;">
                            <label for="indicator-6.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">6.4.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.5" style="margin-right: 8px;">
                            <label for="indicator-6.5" style="margin: 0; cursor: pointer; font-weight: 500;">6.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.5.1" style="margin-right: 8px;">
                            <label for="indicator-6.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">6.5.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.5.2" style="margin-right: 8px;">
                            <label for="indicator-6.5.2" style="margin: 0; cursor: pointer; font-weight: 500;">6.5.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.5.3" style="margin-right: 8px;">
                            <label for="indicator-6.5.3" style="margin: 0; cursor: pointer; font-weight: 500;">6.5.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-6.5.4" style="margin-right: 8px;">
                            <label for="indicator-6.5.4" style="margin: 0; cursor: pointer; font-weight: 500;">6.5.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-6.5.5" style="margin-right: 8px;">
                            <label for="indicator-6.5.5" style="margin: 0; cursor: pointer; font-weight: 500;">6.5.5</label>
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
                        margin: 10px 0;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        height: 200px;
                        min-height: 350px;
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
                            
                            // Skip "Monthly Average" and "Total" rows for Monthly Water and Wastewater tables
                            if ((title.includes('Detailed Monthly Water Consumption') || 
                                 title.includes('Monthly Water Consumption') || 
                                 title.includes('Monthly Drinking Water') ||
                                 title.includes('Monthly Volume of Treated Wastewater')) && 
                                (label.toLowerCase() === 'monthly average' || label.toLowerCase() === 'total' || label.toLowerCase() === 'annual total' || row.classList.contains('tp-row'))) {
                                return;
                            }
                            
                            // Handle different table structures
                            let value = '';
                            let unit = '';
                            if (title.includes('Water Consumption') || title.includes('Annual') || title.includes('Monthly Water') || title.includes('Per Capita') || title.includes('Wastewater')) {
                                // For Water Consumption and Wastewater related tables (monthly, annual, and per capita)
                                if (cells.length >= 3) {
                                    unit = cells[1].textContent.trim(); // Unit column
                                    value = cells[2].textContent.trim(); // Value (Monthly Average, Annual Total, or Per Capita)
                                } else if (cells.length >= 2) {
                                    // For tables with only 2 columns
                                    value = cells[1].textContent.trim();
                                }
                            } else {
                                // For other tables, use the second column
                                value = cells[1].textContent.trim();
                            }
                                
                            // Try to parse numeric values for all tables
                                const numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                                if (!isNaN(numericValue)) {
                                    chartData.push({
                                        label: label,
                                        value: numericValue,
                                        unit: unit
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
                    
                    // Special handling for Water Consumption and Wastewater related tables to show units in labels
                    let chartLabels = chartData.map(item => item.label);
                    if (title.includes('Water Consumption') || title.includes('Annual') || title.includes('Monthly Water') || title.includes('Per Capita') || title.includes('Wastewater')) {
                        chartLabels = chartData.map(item => item.unit ? `${item.label} (${item.unit})` : item.label);
                    }
                    
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: chartLabels,
                            datasets: [{
                                label: title,
                                data: chartData.map(item => item.value),
                                backgroundColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(38, 189, 226, 0.8)',   // SDG 6 Blue (Primary)
                                        'rgba(46, 204, 113, 0.8)',  // Green
                                        'rgba(241, 196, 15, 0.8)',  // Yellow
                                        'rgba(231, 76, 60, 0.8)',   // Red
                                        'rgba(155, 89, 182, 0.8)',  // Purple
                                        'rgba(230, 126, 34, 0.8)',  // Orange
                                        'rgba(26, 188, 156, 0.8)',  // Teal
                                        'rgba(52, 152, 219, 0.8)',  // Light Blue
                                        'rgba(142, 68, 173, 0.8)',  // Dark Purple
                                        'rgba(243, 156, 18, 0.8)',  // Dark Orange
                                        'rgba(192, 57, 43, 0.8)',   // Dark Red
                                        'rgba(39, 174, 96, 0.8)'    // Dark Green
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(38, 189, 226, 1)',     // SDG 6 Blue (Primary)
                                        'rgba(46, 204, 113, 1)',    // Green
                                        'rgba(241, 196, 15, 1)',    // Yellow
                                        'rgba(231, 76, 60, 1)',     // Red
                                        'rgba(155, 89, 182, 1)',    // Purple
                                        'rgba(230, 126, 34, 1)',    // Orange
                                        'rgba(26, 188, 156, 1)',    // Teal
                                        'rgba(52, 152, 219, 1)',    // Light Blue
                                        'rgba(142, 68, 173, 1)',    // Dark Purple
                                        'rgba(243, 156, 18, 1)',    // Dark Orange
                                        'rgba(192, 57, 43, 1)',     // Dark Red
                                        'rgba(39, 174, 96, 1)'      // Dark Green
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
                                    color: '#26BDE2'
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
                                        color: '#26BDE2'
                                    }
                                },
                                x: {
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#26BDE2',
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
                    const exportUrl = `../sdg_export/sdg6export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                    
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
                        // This is a sub-indicator (e.g., 6.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 6.1)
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
                                const subIndicatorValue = subIndicatorTitle.split(' ')[0]; // Extract "6.1.1" from "6.1.1 Research into..."
                                
                                // Check if this sub-container has a number in its title
                                const hasNumberInTitle = /^\d+\.\d+(?:\.\d+)?/.test(subIndicatorValue);
                                
                                // Show sub-indicator only if:
                                // 1. The main indicator is selected (show all its sub-indicators)
                                // 2. This specific sub-indicator is selected (show only this one)
                                // 3. This is a nested sub-container without a number, so check if its parent sub-indicator is selected
                                if (isMainSelected) {
                                    // If main indicator is selected, show all its sub-indicators
                                    subContainer.style.display = 'block';
                                } else if (hasNumberInTitle && selectedValues.includes(subIndicatorValue)) {
                                    // If this specific sub-indicator is selected and has a number in title
                                    subContainer.style.display = 'block';
                                } else if (!hasNumberInTitle) {
                                    // This is a nested sub-container without a number (e.g., "Water Consumption Summary")
                                    // Check if its parent sub-indicator is selected by looking up to the parent container
                                    const parentSubContainer = subContainer.parentElement.closest('.sub-indicator-container');
                                    if (parentSubContainer) {
                                        const parentTitle = parentSubContainer.querySelector('.sub-indicator-title').textContent.trim();
                                        const parentValue = parentTitle.split(' ')[0];
                                        if (selectedValues.includes(parentValue)) {
                                            subContainer.style.display = 'block';
                                        } else {
                                            subContainer.style.display = 'none';
                                        }
                                    } else {
                                        subContainer.style.display = 'none';
                                    }
                                } else {
                                    // Hide this sub-indicator
                                    subContainer.style.display = 'none';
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
        <h2>Total SDG 6 Points: <span style="color:#26BDE2;"><?php echo $totalPoints; ?></span></h2>
        
        <div class="main-indicator-container" data-indicator="6.1">
            <div class="main-indicator-title">6.1 Research on Clean Water and Sanitation</div>
            <div class="sub-indicator-container" data-indicator="6.1.1">
                <div class="sub-indicator-title">
                    6.1.1 Research on Clean Water and Sanitation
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
                    <tr class="highlight-row"><td colspan="2">Research on Clean Water and Sanitation</td></tr>
                    <tr><th>Description</th><th>Value</th></tr>
                    <tr><td>Total number of research on clean water and sanitation</td><td><?php echo $total_research_on_clean_water; ?></td></tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">List of Research</td>
                    </tr>
                    <tr>
                        <th>Title of Research</th>
                        <th>Author</th>
                        <th>Year of Publication</th>
                        <th>Total Citations</th>
                    </tr>
                    <?php if (!empty($sdg6_research)): ?>
                        <?php foreach ($sdg6_research as $research): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($research['title']); ?></td>
                                <td><?php echo htmlspecialchars($research['author']); ?></td>
                                <td><?php echo htmlspecialchars($research['year']); ?></td>
                                <td><?php echo htmlspecialchars($research['citations']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No research data available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="6.2">
            <div class="main-indicator-title">6.2 Water Consumption Tracking</div>
            
            <div class="sub-indicator-container" data-indicator="6.2.1">
                <div class="sub-indicator-title">
                    6.2.1 Water consumption tracking
                </div>
                
                <!-- 6.2.1.1 Water Consumption Summary (container removed; children now direct) -->

                <!-- 6.2.1.2 Detailed Monthly Water Consumption (container removed; children now direct) -->
                    <!-- Monthly Water Consumption Sub-container -->
                    <div class="sub-indicator-container" data-indicator="6.2.1.2.1">
                        <div class="sub-indicator-title">
                        Monthly Water Consumption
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
                            <td colspan="2">Monthly Water Consumption</td>
                    </tr>
                    <tr>
                        <th>Month</th>
                        <th>Water (m&sup3;)</th>
                    </tr>
                        <tr><td>January</td><td><?php echo $january_water; ?></td></tr>
                        <tr><td>February</td><td><?php echo $february_water; ?></td></tr>
                        <tr><td>March</td><td><?php echo $march_water; ?></td></tr>
                        <tr><td>April</td><td><?php echo $april_water; ?></td></tr>
                        <tr><td>May</td><td><?php echo $may_water; ?></td></tr>
                        <tr><td>June</td><td><?php echo $june_water; ?></td></tr>
                        <tr><td>July</td><td><?php echo $july_water; ?></td></tr>
                        <tr><td>August</td><td><?php echo $august_water; ?></td></tr>
                        <tr><td>September</td><td><?php echo $september_water; ?></td></tr>
                        <tr><td>October</td><td><?php echo $october_water; ?></td></tr>
                        <tr><td>November</td><td><?php echo $november_water; ?></td></tr>
                        <tr><td>December</td><td><?php echo $december_water; ?></td></tr>
                        <?php
                            $total_monthly_water = (
                        $january_water + $february_water + $march_water + $april_water + $may_water + $june_water +
                        $july_water + $august_water + $september_water + $october_water + $november_water + $december_water
                            );
                            $monthly_avg_water = $monthly_average_water_consumption ?? ($total_monthly_water / 12);
                        ?>
                        <tr><td><strong>Monthly Average</strong></td><td><strong><?php echo number_format($monthly_avg_water, 2); ?></strong></td></tr>
                        <tr><td><strong>Annual Total</strong></td><td><strong><?php echo number_format($total_monthly_water, 2); ?></strong></td></tr>
                    </table>
                    </div> <!-- End of monthly water consumption sub-container -->

                    <!-- Monthly Drinking Water Consumption Sub-container -->
                    <div class="sub-indicator-container" data-indicator="6.2.1.2.2">
                        <div class="sub-indicator-title">
                        Monthly Drinking Water Consumption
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
                            <td colspan="2">Monthly Drinking Water Consumption</td>
                        </tr>
                        <tr>
                            <th>Month</th>
                            <th>Drinking Water (L)</th>
                        </tr>
                        <tr><td>January</td><td><?php echo $january_drinking; ?></td></tr>
                        <tr><td>February</td><td><?php echo $february_drinking; ?></td></tr>
                        <tr><td>March</td><td><?php echo $march_drinking; ?></td></tr>
                        <tr><td>April</td><td><?php echo $april_drinking; ?></td></tr>
                        <tr><td>May</td><td><?php echo $may_drinking; ?></td></tr>
                        <tr><td>June</td><td><?php echo $june_drinking; ?></td></tr>
                        <tr><td>July</td><td><?php echo $july_drinking; ?></td></tr>
                        <tr><td>August</td><td><?php echo $august_drinking; ?></td></tr>
                        <tr><td>September</td><td><?php echo $september_drinking; ?></td></tr>
                        <tr><td>October</td><td><?php echo $october_drinking; ?></td></tr>
                        <tr><td>November</td><td><?php echo $november_drinking; ?></td></tr>
                        <tr><td>December</td><td><?php echo $december_drinking; ?></td></tr>
                        <?php
                            $total_monthly_drinking = (
                        $january_drinking + $february_drinking + $march_drinking + $april_drinking + $may_drinking + $june_drinking +
                        $july_drinking + $august_drinking + $september_drinking + $october_drinking + $november_drinking + $december_drinking
                            );
                            $monthly_avg_drinking = $monthly_average_drinking_water_consumption ?? ($total_monthly_drinking / 12);
                        ?>
                        <tr><td><strong>Monthly Average</strong></td><td><strong><?php echo number_format($monthly_avg_drinking, 2); ?></strong></td></tr>
                        <tr><td><strong>Annual Total</strong></td><td><strong><?php echo number_format($total_monthly_drinking, 2); ?></strong></td></tr>
                </table>
                    </div> <!-- End of monthly drinking water consumption sub-container -->
                
                    <!-- Campus Population Sub-container -->
                    <div class="sub-indicator-container" data-indicator="6.2.1.1.1">
                        <div class="sub-indicator-title">
                        Campus Population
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
                        <tr class="highlight-row"><td colspan="2">Campus Population</td></tr>
                        <tr>
                            <th>Description</th>
                            <th>Population</th>
                        </tr>
                        <tr>
                            <td>Total Campus Population (students + employees)</td>
                            <td><?php echo number_format($campus_population); ?></td>
                        </tr>
                    </table>
                    </div> <!-- End of campus population sub-container -->

            </div>

            <div class="sub-indicator-container" data-indicator="6.2.2">
                <div class="sub-indicator-title">
                    6.2.2 Water Consumption Per Capita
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
                        <td colspan="2">Water Consumption Per Capita</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Metric</th>
                        <th>Value (in liters)</th>
                    </tr>
                    <tr>
                        <td>Water consumption per capita (month)</td>
                        <td><?php echo $water_consumpt_capita_month; ?></td>
                    </tr>
                    <tr>
                        <td>Water consumption per capita (annum)</td>
                        <td><?php echo $water_consumpt_capita_annum; ?></td>
                    </tr>
                    <tr>
                        <td>Water consumption per capita (day)</td>
                        <td><?php echo $water_consumpt_capita_day; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="6.3">
            <div class="main-indicator-title">6.3 Water usage and care</div>
            
            <div class="sub-indicator-container" data-indicator="6.3.1">
                <div class="sub-indicator-title">
                    6.3.1 Wastewater Treatment
                </div>
                
                <!-- 6.3.1.1 Wastewater/Sewage Treatment Plant -->
                <div class="sub-indicator-container" data-indicator="6.3.1.1">
                    <div class="sub-indicator-title">
                        Wastewater/Sewage Treatment Plant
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="6.3.1.1"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="6.3.1.1"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Wastewater/Sewage Treatment Plant</td>
                        </tr>
                        <tr class="highlight-row">
                            <th>Question</th>
                            <th>Answer</th>
                    </tr>
                    <tr>
                            <td>Does your campus have a wastewater/sewage treatment plant?</td>
                            <td><?php echo ($wastewater_treatment_plant ?? 0) > 0 ? 'Yes' : 'No'; ?></td>
                    </tr>
                </table>
                </div>

                

                <!-- 6.3.1.2 Monthly Volume of Treated Wastewater -->
                <div class="sub-indicator-container" data-indicator="6.3.1.2">
                    <div class="sub-indicator-title">
                        Monthly Volume of Treated Wastewater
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
                        <td colspan="2">Monthly Volume of Treated Wastewater (in cubic meters)</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Month</th>
                        <th>Volume (m&sup3;)</th>
                    </tr>
                    <tr><td>January</td><td><?php echo $january_treated_wastewater; ?></td></tr>
                    <tr><td>February</td><td><?php echo $february_treated_wastewater; ?></td></tr>
                    <tr><td>March</td><td><?php echo $march_treated_wastewater; ?></td></tr>
                    <tr><td>April</td><td><?php echo $april_treated_wastewater; ?></td></tr>
                    <tr><td>May</td><td><?php echo $may_treated_wastewater; ?></td></tr>
                    <tr><td>June</td><td><?php echo $june_treated_wastewater; ?></td></tr>
                    <tr><td>July</td><td><?php echo $july_treated_wastewater; ?></td></tr>
                    <tr><td>August</td><td><?php echo $august_treated_wastewater; ?></td></tr>
                    <tr><td>September</td><td><?php echo $september_treated_wastewater; ?></td></tr>
                    <tr><td>October</td><td><?php echo $october_treated_wastewater; ?></td></tr>
                    <tr><td>November</td><td><?php echo $november_treated_wastewater; ?></td></tr>
                    <tr><td>December</td><td><?php echo $december_treated_wastewater; ?></td></tr>
                        <?php
                            $total_treated = (
                            $january_treated_wastewater + $february_treated_wastewater + $march_treated_wastewater + $april_treated_wastewater + $may_treated_wastewater + $june_treated_wastewater +
                            $july_treated_wastewater + $august_treated_wastewater + $september_treated_wastewater + $october_treated_wastewater + $november_treated_wastewater + $december_treated_wastewater
                            );
                            $avg_treated = $total_treated / 12;
                        ?>
                        <tr><td><strong>Monthly Average</strong></td><td><strong><?php echo number_format($avg_treated, 2); ?></strong></td></tr>
                        <tr><td><strong>Annual Total</strong></td><td><strong><?php echo number_format($total_treated, 2); ?></strong></td></tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-indicator="6.3.2">
                <div class="sub-indicator-title">
                    6.3.2 Preventing Water System Pollution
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
                        <td colspan="2">Preventing Water System Pollution</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total Number of Pollution Prevention Processes</td>
                        <td><?php echo $total_process_prevent_polluted_water; ?></td>
                    </tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Process Details</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Process Name</th>
                        <th>Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg6_ppa1_details)): ?>
                        <?php foreach ($sdg6_ppa1_details as $process): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($process['processes']); ?></td>
                                <td><?php echo htmlspecialchars($process['description']); ?></td>
                                <td><?php echo htmlspecialchars($process['cost']); ?></td>
                                <td><?php echo htmlspecialchars($process['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No process details available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="6.3.3">
                <div class="sub-indicator-title">
                    6.3.3 Free Drinking Water Provided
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
                        <td colspan="2">Free Drinking Water Provided</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Facility Type</th>
                        <th>Quantity</th>
                    </tr>
                    <tr>
                        <td>Total number of drinking water fountains, bottle refilling stations, and water dispensers on campus</td>
                        <td><?php echo $total_drinking_water_fountains; ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="6.3.4">
                <div class="sub-indicator-title">
                    6.3.4 Water-Conscious Building Standards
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
                        <td colspan="2">Water-Conscious Building Standards</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total Number of Building Standards Applied</td>
                        <td><?php echo $total_building_standards_water_use; ?></td>
                    </tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Process Details</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Process</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg6_ppa2_details)): ?>
                        <?php foreach ($sdg6_ppa2_details as $process): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($process['title']); ?></td>
                                <td><?php echo htmlspecialchars($process['description']); ?></td>
                                <td><?php echo htmlspecialchars($process['cost']); ?></td>
                                <td><?php echo htmlspecialchars($process['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No process details available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="6.3.5">
                <div class="sub-indicator-title">
                    6.3.5 Water-Conscious Planting
                </div>
                
                <!-- 6.3.5.1 Tree Data -->
                <div class="sub-indicator-container" data-indicator="6.3.5.1">
                    <div class="sub-indicator-title">
                        Tree Data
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
                        <td colspan="2">Tree Data</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of trees in the campus</td>
                        <td><?php echo $total_trees_campus; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of native trees in the campus</td>
                        <td><?php echo $total_native_trees_campus; ?></td>
                    </tr>
                </table>
                </div>

                <!-- 6.3.5.2 Plant Data -->
                <div class="sub-indicator-container" data-indicator="6.3.5.2">
                    <div class="sub-indicator-title">
                        Plant Data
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
                        <td colspan="2">Plant Data</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of plants in the campus</td>
                        <td><?php echo $total_plants_campus ?? 0; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of native plants in the campus</td>
                        <td><?php echo $total_native_plants_campus ?? 0; ?></td>
                    </tr>
                    </table>
                </div>

                <!-- 6.3.5.3 Native Species Proportion -->
                <div class="sub-indicator-container" data-indicator="6.3.5.3">
                    <div class="sub-indicator-title">
                        Native Species Proportion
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
                            <td colspan="2">Native Species Proportion</td>
                        </tr>
                        <tr class="highlight-row">
                            <th>Description</th>
                            <th>Percentage (%)</th>
                    </tr>
                    <tr>
                            <td>Proportion of native trees in the campus</td>
                            <td><?php echo $proportion_native_trees_campus; ?>%</td>
                        </tr>
                        <tr>
                            <td>Proportion of native plants in the campus</td>
                        <td><?php echo $proportion_native_plants_campus ?? 0; ?>%</td>
                    </tr>
                </table>
                </div>

                <!-- 6.3.5.4 & 6.3.5.5 Irrigation & Conservation and Campus Soil Conservation Practices -->
                <div class="sub-indicator-container" data-indicator="6.3.5.4">
                    <div class="sub-indicator-title">
                        Irrigation & Conservation and Campus Soil Conservation Practices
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
                        <td colspan="2">Irrigation & Conservation</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of drip irrigation/smart irrigation systems</td>
                        <td><?php echo $total_irrigation_smart_campus ?? 0; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of campus soil conservation practices</td>
                        <td><?php echo $total_campus_soil_conservation ?? 0; ?></td>
                    </tr>
                </table>
                
                <!-- Campus Soil Conservation Practices table (now part of combined container) -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Campus Soil Conservation Practices</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Process</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg6_ppa8_details)): ?>
                        <?php foreach ($sdg6_ppa8_details as $process): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($process['title']); ?></td>
                                <td><?php echo htmlspecialchars($process['description']); ?></td>
                                <td><?php echo htmlspecialchars($process['cost']); ?></td>
                                <td><?php echo htmlspecialchars($process['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No process details available.</td></tr>
                    <?php endif; ?>
                </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="6.4">
            <div class="main-indicator-title">6.4 Water Reuse</div>
            
            <div class="sub-indicator-container" data-indicator="6.4.1">
                <div class="sub-indicator-title">
                    6.4.1 Water Reuse Policy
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
                        <td colspan="2">Water Reuse Policy</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of water reuse policy</td>
                        <td><?php echo $total_water_reuse_policies; ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="6.4.2">
                <div class="sub-indicator-title">
                    6.4.2 Water Reuse Measurement
                </div>
                <!-- 6.4.2.2 Monthly Volume of Treated Wastewater Reused -->
                <div class="sub-indicator-container" data-indicator="6.4.2.2">
                    <div class="sub-indicator-title">
                        Monthly Volume of Treated Wastewater Reused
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
                        <td colspan="2">Monthly Volume of Treated Wastewater Reused</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Month</th>
                        <th>Volume (m&sup3;)</th>
                    </tr>
                    <tr><td>January</td><td><?php echo $jan_wastewater; ?></td></tr>
                    <tr><td>February</td><td><?php echo $feb_wastewater; ?></td></tr>
                    <tr><td>March</td><td><?php echo $mar_wastewater; ?></td></tr>
                    <tr><td>April</td><td><?php echo $apr_wastewater; ?></td></tr>
                    <tr><td>May</td><td><?php echo $may_wastewater; ?></td></tr>
                    <tr><td>June</td><td><?php echo $jun_wastewater; ?></td></tr>
                    <tr><td>July</td><td><?php echo $jul_wastewater; ?></td></tr>
                    <tr><td>August</td><td><?php echo $aug_wastewater; ?></td></tr>
                    <tr><td>September</td><td><?php echo $sep_wastewater; ?></td></tr>
                    <tr><td>October</td><td><?php echo $oct_wastewater; ?></td></tr>
                    <tr><td>November</td><td><?php echo $nov_wastewater; ?></td></tr>
                    <tr><td>December</td><td><?php echo $dec_wastewater; ?></td></tr>
                        <?php
                            $total_reused = (
                                $jan_wastewater + $feb_wastewater + $mar_wastewater + $apr_wastewater + $may_wastewater + $jun_wastewater +
                                $jul_wastewater + $aug_wastewater + $sep_wastewater + $oct_wastewater + $nov_wastewater + $dec_wastewater
                            );
                            $avg_reused = $total_reused / 12;
                        ?>
                        <tr><td><strong>Monthly Average</strong></td><td><strong><?php echo number_format($avg_reused, 2); ?></strong></td></tr>
                        <tr><td><strong>Annual Total</strong></td><td><strong><?php echo number_format($total_reused, 2); ?></strong></td></tr>
                </table>
                </div>

            </div>
        </div>

        <div class="main-indicator-container" data-indicator="6.5">
            <div class="main-indicator-title">6.5 Water in the Community</div>
            
            <div class="sub-indicator-container" data-indicator="6.5.1">
                <div class="sub-indicator-title">
                    6.5.1 Water Management Educational Opportunities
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
                        <td colspan="2">Water Management Educational Opportunities</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of water management educational opportunities</td>
                        <td><?php echo $total_water_management_education; ?></td>
                    </tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Detailed Educational Opportunities</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Process</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg6_ppa3_details)): ?>
                        <?php foreach ($sdg6_ppa3_details as $process): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($process['title']); ?></td>
                                <td><?php echo htmlspecialchars($process['description']); ?></td>
                                <td><?php echo htmlspecialchars($process['cost']); ?></td>
                                <td><?php echo htmlspecialchars($process['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No educational opportunities available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="6.5.2">
                <div class="sub-indicator-title">
                    6.5.2 Promoting Conscious Water Usage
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
                        <td colspan="2">Promoting Conscious Water Usage</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs (Programs, Projects, and Activities) promoting conscious water usage on campus</td>
                        <td><?php echo $total_ppas_promote_conscious_water_usage; ?></td>
                    </tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Detailed PPAs</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Process</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg6_ppa4_details)): ?>
                        <?php foreach ($sdg6_ppa4_details as $process): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($process['title']); ?></td>
                                <td><?php echo htmlspecialchars($process['description']); ?></td>
                                <td><?php echo htmlspecialchars($process['cost']); ?></td>
                                <td><?php echo htmlspecialchars($process['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="6.5.3">
                <div class="sub-indicator-title">
                    6.5.3 Off-Campus Water Conservation Support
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
                        <td colspan="2">Off-Campus Water Conservation Support</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of off-campus programs supporting water conservation</td>
                        <td><?php echo $total_off_campus_water_conservation; ?></td>
                    </tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Detailed Programs</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Process</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg6_ppa5_details)): ?>
                        <?php foreach ($sdg6_ppa5_details as $process): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($process['title']); ?></td>
                                <td><?php echo htmlspecialchars($process['description']); ?></td>
                                <td><?php echo htmlspecialchars($process['cost']); ?></td>
                                <td><?php echo htmlspecialchars($process['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No programs available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="6.5.4">
                <div class="sub-indicator-title">
                    6.5.4 Sustainable Water Extraction on Campus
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
                        <td colspan="2">Sustainable Water Extraction on Campus</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of sustainable water extraction technologies used in the campus</td>
                        <td><?php echo $total_technology; ?></td>
                    </tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Detailed Information</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Process</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg6_ppa6_details)): ?>
                        <?php foreach ($sdg6_ppa6_details as $process): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($process['title']); ?></td>
                                <td><?php echo htmlspecialchars($process['description']); ?></td>
                                <td><?php echo htmlspecialchars($process['cost']); ?></td>
                                <td><?php echo htmlspecialchars($process['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No detailed information available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-indicator="6.5.5">
                <div class="sub-indicator-title">
                    6.5.5 Cooperation on Water Security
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
                        <td colspan="2">Cooperation on Water Security</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of programs partnered with local, regional, national, or global movements on water security</td>
                        <td><?php echo $total_programs_partnership_water_security; ?></td>
                    </tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Detailed Information</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Process</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg6_ppa7_details)): ?>
                        <?php foreach ($sdg6_ppa7_details as $process): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($process['title']); ?></td>
                                <td><?php echo htmlspecialchars($process['description']); ?></td>
                                <td><?php echo htmlspecialchars($process['cost']); ?></td>
                                <td><?php echo htmlspecialchars($process['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No detailed information available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <a href="../tabulation.php" class="sdg6-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>
</body>
</html> 