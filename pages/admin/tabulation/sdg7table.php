<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg7_report_backend.php");

// Pass the selected campus to the backend
$GLOBALS['selectedCampus'] = $selectedCampus;

// Fetch points per indicator and total points for SDG 7
function get_sdg7_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 7
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        $campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ($placeholders)
                WHERE i.sdg_ID = 7
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ($placeholders)
                WHERE i.sdg_ID = 7
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 7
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
            $pt = round($pt / 4, 2); // Divide by 4 campuses
        } elseif ($campus === 'ALANGILAN_CAMPUSES') {
            $pt = round($pt / 4, 2); // Divide by 4 campuses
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
list($indicatorPoints, $totalPoints) = get_sdg7_points($selectedYear, $selectedCampus, $sessionCampus);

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
    <title>SDG 7 Tabulation</title>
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
            background: #FDB713;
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
            border: 2px solid #FDB713;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #C49000;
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
            border-color: #FDB713;
        }
        
        .filter-container select:focus {
            border-color: #FDB713;
            box-shadow: 0 0 0 2px rgba(253, 183, 19, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        

        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(253, 183, 19, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #FDB713;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #FDB713;
            box-shadow: 0 0 0 2px rgba(253, 183, 19, 0.2);
        }
        

        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(253, 183, 19, 0.2);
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
            background: #FDB713;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(253, 183, 19, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg7-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #FDB713;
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
        .sdg7-back-btn:hover {
            background: #C49000;
            color: #fff;
            text-decoration: none;
        }
        .sdg7-back-btn i {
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
            background-color: #FDB713;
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
            color: #FDB713;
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
            border-color: #FDB713;
        }
        
        .view-toggle-icon:hover {
            border-color: #FDB713;
            background: #f9f9f9;
        }
        
        .chart-icon {
            width: 20px;
            height: 20px;
            position: relative;
        }
        
        /* Chart Container Styles */
        .chart-container {
            padding: 20px;
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin: 10px 0;
            text-align: center;
            color: #FDB713;
            min-height: 300px;
            display: none;
        }
        
        .chart-icon::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 2px;
            width: 4px;
            height: 8px;
            background: #FDB713;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #FDB713;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #FDB713;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #FDB713;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #FDB713;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #FDB713;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #FDB713;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #FDB713;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #FDB713;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #FDB713;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(253, 183, 19, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #FDB713;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #FDB713;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #FDB713;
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
            border-top: 5px solid #FDB713;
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
            color: #FDB713;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #FDB713;
            background: #f8f9fa;
            color: #FDB713;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 7 Affordable and Clean Energy</div>
                    <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php 
            // Define campus groups
            $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
            $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
            
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #FDB713; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #FDB713; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #FDB713; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #FDB713; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(253, 183, 19, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.1" style="margin-right: 8px;">
                            <label for="indicator-7.1" style="margin: 0; cursor: pointer; font-weight: 500;">7.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.1.1" style="margin-right: 8px;">
                            <label for="indicator-7.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">7.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.2" style="margin-right: 8px;">
                            <label for="indicator-7.2" style="margin: 0; cursor: pointer; font-weight: 500;">7.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.2.1" style="margin-right: 8px;">
                            <label for="indicator-7.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">7.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.2.2" style="margin-right: 8px;">
                            <label for="indicator-7.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">7.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.2.3" style="margin-right: 8px;">
                            <label for="indicator-7.2.3" style="margin: 0; cursor: pointer; font-weight: 500;">7.2.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.2.4" style="margin-right: 8px;">
                            <label for="indicator-7.2.4" style="margin: 0; cursor: pointer; font-weight: 500;">7.2.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.2.5" style="margin-right: 8px;">
                            <label for="indicator-7.2.5" style="margin: 0; cursor: pointer; font-weight: 500;">7.2.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.2.6" style="margin-right: 8px;">
                            <label for="indicator-7.2.6" style="margin: 0; cursor: pointer; font-weight: 500;">7.2.6</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.3" style="margin-right: 8px;">
                            <label for="indicator-7.3" style="margin: 0; cursor: pointer; font-weight: 500;">7.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.3.1" style="margin-right: 8px;">
                            <label for="indicator-7.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">7.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.3.2" style="margin-right: 8px;">
                            <label for="indicator-7.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">7.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.3.3" style="margin-right: 8px;">
                            <label for="indicator-7.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">7.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.4" style="margin-right: 8px;">
                            <label for="indicator-7.4" style="margin: 0; cursor: pointer; font-weight: 500;">7.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.4.1" style="margin-right: 8px;">
                            <label for="indicator-7.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">7.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.4.2" style="margin-right: 8px;">
                            <label for="indicator-7.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">7.4.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.4.3" style="margin-right: 8px;">
                            <label for="indicator-7.4.3" style="margin: 0; cursor: pointer; font-weight: 500;">7.4.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.4.4" style="margin-right: 8px;">
                            <label for="indicator-7.4.4" style="margin: 0; cursor: pointer; font-weight: 500;">7.4.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.4.5" style="margin-right: 8px;">
                            <label for="indicator-7.4.5" style="margin: 0; cursor: pointer; font-weight: 500;">7.4.5</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.5" style="margin-right: 8px;">
                            <label for="indicator-7.5" style="margin: 0; cursor: pointer; font-weight: 500;">7.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-7.5.1" style="margin-right: 8px;">
                            <label for="indicator-7.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">7.5.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-7.5.2" style="margin-right: 8px;">
                            <label for="indicator-7.5.2" style="margin: 0; cursor: pointer; font-weight: 500;">7.5.2</label>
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
                
                // Special handling for Vehicle Requests table
                if (title.includes('Approved & Served Vehicle Requests')) {
                    createVehicleRequestsStackedChart(container, chartContainer);
                    return;
                }
                
                // Special handling for Fuel Consumption table
                if (title.includes('Fuel Consumption')) {
                    createFuelConsumptionStackedChart(container, chartContainer);
                    return;
                }
                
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
                            
                            // Skip "Monthly Average" and "Total" rows for Solar Energy tables, Monthly Energy Consumption, Monthly Electricity Consumption, and Private Vehicles
                            if ((title.includes('Solar Energy Generation') || title.includes('Solar Energy Usage') || title.includes('Monthly Energy Consumption') || title.includes('Monthly Electricity Consumption') || title.includes('Private Vehicles')) && 
                                (label.toLowerCase() === 'monthly average' || label.toLowerCase() === 'total' || row.classList.contains('highlight-row'))) {
                                return;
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
                    canvas.style.maxHeight = '500px';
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
                                        'rgba(253, 183, 19, 0.8)',   // SDG 7 Yellow (Primary)
                                        'rgba(255, 87, 34, 0.8)',   // Red Orange
                                        'rgba(46, 204, 113, 0.8)',  // Green
                                        'rgba(52, 152, 219, 0.8)',  // Blue
                                        'rgba(155, 89, 182, 0.8)',  // Purple
                                        'rgba(241, 196, 15, 0.8)',  // Yellow
                                        'rgba(230, 126, 34, 0.8)',  // Orange
                                        'rgba(231, 76, 60, 0.8)',   // Red
                                        'rgba(26, 188, 156, 0.8)',  // Teal
                                        'rgba(142, 68, 173, 0.8)',  // Dark Purple
                                        'rgba(243, 156, 18, 0.8)',  // Dark Orange
                                        'rgba(39, 174, 96, 0.8)'    // Dark Green
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(253, 183, 19, 1)',     // SDG 7 Yellow (Primary)
                                        'rgba(255, 87, 34, 1)',     // Red Orange
                                        'rgba(46, 204, 113, 1)',    // Green
                                        'rgba(52, 152, 219, 1)',    // Blue
                                        'rgba(155, 89, 182, 1)',    // Purple
                                        'rgba(241, 196, 15, 1)',    // Yellow
                                        'rgba(230, 126, 34, 1)',    // Orange
                                        'rgba(231, 76, 60, 1)',     // Red
                                        'rgba(26, 188, 156, 1)',    // Teal
                                        'rgba(142, 68, 173, 1)',    // Dark Purple
                                        'rgba(243, 156, 18, 1)',    // Dark Orange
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
                                    color: '#FDB713'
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
                                        color: '#FDB713'
                                    }
                                },
                                x: {
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#FDB713',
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
            
            function createVehicleRequestsStackedChart(container, chartContainer) {
                const table = container.querySelector('.indicator-table');
                if (!table) {
                    chartContainer.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;">No data available for chart</div>';
                    return;
                }
                
                const rows = table.querySelectorAll('tr');
                const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                               'July', 'August', 'September', 'October', 'November', 'December'];
                const vehicleData = [];
                
                // Skip header rows
                for (let i = 2; i < rows.length; i++) {
                    const cells = rows[i].querySelectorAll('td');
                    if (cells.length >= 15) { // Vehicle Type, Description, 12 months, Total
                        const vehicleType = cells[0].textContent.trim();
                        const vehicleDesc = cells[1].textContent.trim();
                        const vehicleLabel = vehicleType; // Only show vehicle type, not description
                        
                        const monthlyData = [];
                        for (let j = 2; j < 14; j++) { // Skip Total column
                            const value = parseFloat(cells[j].textContent.replace(/[^\d.-]/g, '')) || 0;
                            monthlyData.push(value);
                        }
                        
                        vehicleData.push({
                            label: vehicleLabel,
                            data: monthlyData
                        });
                    }
                }
                
                if (vehicleData.length === 0) {
                    chartContainer.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;">No vehicle data available for chart</div>';
                    return;
                }
                
                // Clear previous chart
                chartContainer.innerHTML = '';
                
                // Create chart canvas
                const canvas = document.createElement('canvas');
                canvas.id = 'chart-' + Math.random().toString(36).substr(2, 9);
                canvas.style.maxHeight = '500px';
                chartContainer.appendChild(canvas);
                
                // Create datasets for each month
                const datasets = months.map((month, monthIndex) => {
                    const colors = [
                        'rgba(253, 183, 19, 0.8)',   // SDG 7 Yellow (Primary)
                        'rgba(255, 87, 34, 0.8)',   // Red Orange
                        'rgba(46, 204, 113, 0.8)',  // Green
                        'rgba(52, 152, 219, 0.8)',  // Blue
                        'rgba(155, 89, 182, 0.8)',  // Purple
                        'rgba(241, 196, 15, 0.8)',  // Yellow
                        'rgba(230, 126, 34, 0.8)',  // Orange
                        'rgba(231, 76, 60, 0.8)',   // Red
                        'rgba(26, 188, 156, 0.8)',  // Teal
                        'rgba(142, 68, 173, 0.8)',  // Dark Purple
                        'rgba(243, 156, 18, 0.8)',  // Dark Orange
                        'rgba(39, 174, 96, 0.8)'    // Dark Green
                    ];
                    
                    return {
                        label: month,
                        data: vehicleData.map(vehicle => vehicle.data[monthIndex]),
                        backgroundColor: colors[monthIndex],
                        borderColor: colors[monthIndex].replace('0.8', '1'),
                        borderWidth: 1
                    };
                });
                
                // Create chart
                const ctx = canvas.getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: vehicleData.map(vehicle => vehicle.label),
                        datasets: datasets
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        plugins: {
                            title: {
                                display: true,
                                text: 'Vehicle Requests by Vehicle Type and Month',
                                font: {
                                    size: 16,
                                    weight: 'bold'
                                }
                            },
                            legend: {
                                display: true,
                                position: 'top'
                            }
                        },
                        scales: {
                            x: {
                                stacked: true,
                                title: {
                                    display: true,
                                    text: 'Number of Requests'
                                },
                                beginAtZero: true
                            },
                            y: {
                                stacked: true,
                                title: {
                                    display: true,
                                    text: 'Vehicle Type'
                                }
                            }
                        }
                    }
                });
            }
            
            function createFuelConsumptionStackedChart(container, chartContainer) {
                const table = container.querySelector('.indicator-table');
                if (!table) {
                    chartContainer.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;">No data available for chart</div>';
                    return;
                }
                
                const rows = table.querySelectorAll('tr');
                const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                               'July', 'August', 'September', 'October', 'November', 'December'];
                const vehicleData = [];
                
                // Skip header rows
                for (let i = 2; i < rows.length; i++) {
                    const cells = rows[i].querySelectorAll('td');
                    if (cells.length >= 15) { // Vehicle Type, Description, 12 months, Total
                        const vehicleType = cells[0].textContent.trim();
                        const vehicleDesc = cells[1].textContent.trim();
                        const vehicleLabel = vehicleType; // Only show vehicle type, not description
                        
                        const monthlyData = [];
                        for (let j = 2; j < 14; j++) { // Skip Total column
                            const value = parseFloat(cells[j].textContent.replace(/[^\d.-]/g, '')) || 0;
                            monthlyData.push(value);
                        }
                        
                        vehicleData.push({
                            label: vehicleLabel,
                            data: monthlyData
                        });
                    }
                }
                
                if (vehicleData.length === 0) {
                    chartContainer.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;">No vehicle data available for chart</div>';
                    return;
                }
                
                // Clear previous chart
                chartContainer.innerHTML = '';
                
                // Create chart canvas
                const canvas = document.createElement('canvas');
                canvas.id = 'chart-' + Math.random().toString(36).substr(2, 9);
                canvas.style.maxHeight = '500px';
                chartContainer.appendChild(canvas);
                
                // Create datasets for each month
                const datasets = months.map((month, monthIndex) => {
                    const colors = [
                        'rgba(253, 183, 19, 0.8)',   // SDG 7 Yellow (Primary)
                        'rgba(255, 87, 34, 0.8)',   // Red Orange
                        'rgba(46, 204, 113, 0.8)',  // Green
                        'rgba(52, 152, 219, 0.8)',  // Blue
                        'rgba(155, 89, 182, 0.8)',  // Purple
                        'rgba(241, 196, 15, 0.8)',  // Yellow
                        'rgba(230, 126, 34, 0.8)',  // Orange
                        'rgba(231, 76, 60, 0.8)',   // Red
                        'rgba(26, 188, 156, 0.8)',  // Teal
                        'rgba(142, 68, 173, 0.8)',  // Dark Purple
                        'rgba(243, 156, 18, 0.8)',  // Dark Orange
                        'rgba(39, 174, 96, 0.8)'    // Dark Green
                    ];
                    
                    return {
                        label: month,
                        data: vehicleData.map(vehicle => vehicle.data[monthIndex]),
                        backgroundColor: colors[monthIndex],
                        borderColor: colors[monthIndex].replace('0.8', '1'),
                        borderWidth: 1
                    };
                });
                
                // Create chart
                const ctx = canvas.getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: vehicleData.map(vehicle => vehicle.label),
                        datasets: datasets
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        plugins: {
                            title: {
                                display: true,
                                text: 'Fuel Consumption by Vehicle Type and Month',
                                font: {
                                    size: 16,
                                    weight: 'bold'
                                }
                            },
                            legend: {
                                display: true,
                                position: 'top'
                            }
                        },
                        scales: {
                            x: {
                                stacked: true,
                                title: {
                                    display: true,
                                    text: 'Fuel Consumption (Liters)'
                                },
                                beginAtZero: true
                            },
                            y: {
                                stacked: true,
                                title: {
                                    display: true,
                                    text: 'Vehicle Type'
                                }
                            }
                        }
                    }
                });
            }
            
            // Handle export button clicks
            document.addEventListener('click', function(e) {
                if (e.target.closest('.export-btn')) {
                    const exportBtn = e.target.closest('.export-btn');
                    const subIndicatorContainer = exportBtn.closest('.sub-indicator-container');
                    
                    // Extract sub-indicator number with robust logic
                    let subIndicatorNumber = null;
                    
                    // First try to get from data-indicator attribute
                    const dataIndicator = subIndicatorContainer.getAttribute('data-indicator');
                    if (dataIndicator) {
                        subIndicatorNumber = dataIndicator;
                    } else {
                        // Extract from title text
                        const subIndicatorTitle = subIndicatorContainer.querySelector('.sub-indicator-title');
                        if (subIndicatorTitle) {
                            const titleText = subIndicatorTitle.textContent.trim();
                            const match = titleText.match(/^(\d+\.\d+(?:\.\d+)?)/);
                            if (match) {
                                subIndicatorNumber = match[1];
                            }
                        }
                        
                        // If still not found, look up the hierarchy
                        if (!subIndicatorNumber) {
                            let parent = subIndicatorContainer.parentElement;
                            while (parent && !subIndicatorNumber) {
                                const parentDataIndicator = parent.getAttribute('data-indicator');
                                if (parentDataIndicator) {
                                    subIndicatorNumber = parentDataIndicator;
                                    break;
                                }
                                parent = parent.parentElement;
                            }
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
                    
                    // Handle section parameters for specific sub-indicators
                    let sectionParam = '';
                    
                    // Create export URL
                    const exportUrl = `../sdg_export/sdg7export.php?format=${format}&sub_indicator=${subIndicatorNumber}&year=${year}&campus=${encodeURIComponent(campus)}${sectionParam}`;
                    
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
                        // This is a sub-indicator (e.g., 7.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 7.1)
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
                                
                                // Extract the indicator number from the title
                                const titleMatch = subIndicatorTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                                const hasNumber = titleMatch !== null;
                                
                                if (hasNumber) {
                                    // This is a numbered sub-indicator (e.g., "7.3.2.1 Electricity Consumption")
                                    const subIndicatorValue = titleMatch[1];
                                    
                                    if (isMainSelected || selectedValues.includes(subIndicatorValue)) {
                                        subContainer.style.display = 'block';
                                        
                                        // Show all nested containers within this sub-indicator
                                        subContainer.querySelectorAll('.sub-indicator-container').forEach(nestedContainer => {
                                            nestedContainer.style.display = 'block';
                                        });
                                    } else {
                                        subContainer.style.display = 'none';
                                    }
                                } else {
                                    // This is a nested sub-container without a number (e.g., "Electricity Consumption Summary")
                                    // Check if any parent container should be shown
                                    let shouldShow = false;
                                    let currentContainer = subContainer.parentElement;
                                    
                                    while (currentContainer) {
                                        if (currentContainer.classList.contains('sub-indicator-container')) {
                                            const parentTitle = currentContainer.querySelector('.sub-indicator-title').textContent.trim();
                                            const parentMatch = parentTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                                            
                                            if (parentMatch) {
                                                const parentValue = parentMatch[1];
                                                if (isMainSelected || selectedValues.includes(parentValue)) {
                                                    shouldShow = true;
                                                    break;
                                                }
                                            }
                                        }
                                        currentContainer = currentContainer.parentElement;
                                    }
                                    
                                    subContainer.style.display = shouldShow ? 'block' : 'none';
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
        <h2>Total SDG 7 Points: <span style="color:#FDB713;"><?php echo $totalPoints; ?></span></h2>
        
        <div class="main-indicator-container" data-indicator="7.1">
            <div class="main-indicator-title">7.1 Research on affordable and clean energy</div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.1.1 Research on Clean Energy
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
                <td colspan="2">Research on Clean Energy</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of research on clean energy</td>
                <td><?php echo count($sdg7_research); ?></td>
            </tr>
        </table>

        <!-- Detailed Research Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Research Details</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of Research</th>
                <th>Author</th>
                <th>Year of Publication</th>
                <th>Total Number of Citations</th>
            </tr>

            <?php if (!empty($sdg7_research)): ?>
                <?php foreach ($sdg7_research as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['author']); ?></td>
                        <td><?php echo htmlspecialchars($item['year']); ?></td>
                        <td><?php echo is_numeric($item['citations']) ? number_format($item['citations'], 2) : htmlspecialchars($item['citations']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No data available</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="7.2">
            <div class="main-indicator-title">7.2 Campus measures towards affordable and clean energy</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.2.1 Energy-efficient Renovation and Building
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
                <td colspan="2">Energy-efficient Renovation and Building</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of energy-efficient renovation/building</td>
                <td><?php echo $total_renovation; ?></td>
            </tr>
            <tr>
                <td>Total number of PPAs implemented in accordance with the policy</td>
                <td><?php echo $total_sdg7_ppa1; ?></td>
            </tr>
        </table>

        <!-- Detailed PPAs Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPAs Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa1_details)): ?>
                <?php foreach ($sdg7_ppa1_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['ppa_title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo htmlspecialchars($item['cost']); ?></td>
                        <td><?php echo htmlspecialchars($item['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No data available</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.2.2 Upgrade Buildings to Higher Energy Efficiency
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
                <td colspan="2">Upgrade Buildings to Higher Energy Efficiency</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of plans to upgrade buildings to higher energy efficiency</td>
                <td><?php echo $total_sdg7_plan; ?></td>
            </tr>
            <tr>
                <td>Total number of PPAs implemented in accordance with the plan</td>
                <td><?php echo $total_sdg7_ppa2; ?></td>
            </tr>
        </table>

        <!-- Detailed PPAs Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPAs Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa2_details)): ?>
                <?php foreach ($sdg7_ppa2_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['ppa_title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo htmlspecialchars($item['cost']); ?></td>
                        <td><?php echo htmlspecialchars($item['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No data available</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.2.3 Carbon Reduction and Emission Process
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
                <td colspan="2">Carbon Reduction and Emission Process</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of PPAs targeted to reduce carbon dioxide emissions</td>
                <td><?php echo $total_ppas_reduce_co2_emissions; ?></td>
            </tr>
        </table>

        <!-- Detailed PPAs Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPAs Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa3_details)): ?>
                <?php foreach ($sdg7_ppa3_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo htmlspecialchars($item['cost']); ?></td>
                        <td><?php echo htmlspecialchars($item['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No data available</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.2.4 Plan to Reduce Energy Consumption
                </div>
                
                <!-- 7.2.4.1 Energy Consumption Comparison -->
                <div class="sub-indicator-container" data-indicator="7.2.4.1">
                    <div class="sub-indicator-title">
                        Energy Consumption Comparison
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.2.4.1"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.2.4.1"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Energy Consumption Comparison</td>
                        </tr>
                        <tr class="highlight-row">
                            <th>Description</th>
                            <th>Consumption(kWh)</th>
                        </tr>
                        <tr>
                            <td>Total energy consumption last year</td>
                            <td><?php echo number_format($last_year_consumption, 2); ?> kWh</td>
                        </tr>
                        <tr>
                            <td>Total energy consumption this year</td>
                            <td><?php echo number_format($current_year_consumption, 2); ?> kWh</td>
                        </tr>
                    </table>
                </div>

                <!-- 7.2.4.2 Energy Reduction Plan -->
                <div class="sub-indicator-container" data-indicator="7.2.4.2">
                    <div class="sub-indicator-title">
                        Energy Reduction Plan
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.2.4.2"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.2.4.2"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Energy Reduction Plan</td>
                        </tr>
                        <tr class="highlight-row">
                            <th>Description</th>
                            <th>Percentage(%)</th>
                        </tr>
                        <tr>
                            <td>Change in energy consumption</td>
                            <td>
                                <?php
                                    if ($percentage_change > 0) {
                                        echo number_format($percentage_change, 2) . "% lower than the previous year";
                                    } elseif ($percentage_change < 0) {
                                        echo abs(number_format($percentage_change, 2)) . "% higher than the previous year";
                                    } else {
                                        echo "No change from the previous year";
                                    }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td>Target reduction in the following year</td>
                            <td><?php echo number_format($target_reduction, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-indicator="7.2.5">
                <div class="sub-indicator-title">
                    7.2.5 Energy wasted identification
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
                            <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.2.5"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.2.5"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                        <td colspan="2">Energy wasted identification</td>
            </tr>
            <tr>
                <th>Question</th>
                <th>Answer</th>
            </tr>
            <tr>
                <td>Undergo energy reviews to identify areas where energy waste is highest?</td>
                <td><?php echo !empty($energy_audit) ? htmlspecialchars($energy_audit) : 'No'; ?></td>
            </tr>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.2.6 Divestment Policy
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
                <td colspan="2">Divestment Policy</td>
            </tr>
            <tr class="highlight-row">
                <th>Details</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total number of divestment policies</td>
                <td><?php echo (int)$total_policy; ?></td>
            </tr>
            <tr>
                <td>Total number of PPAs implemented in accordance</td>
                <td><?php echo (int)$total_ppa_policy; ?></td>
            </tr>
        </table>

        <!-- Detailed PPAs Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPAs Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa4_details)): ?>
                <?php foreach ($sdg7_ppa4_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo htmlspecialchars($item['cost']); ?></td>
                        <td><?php echo htmlspecialchars($item['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No data available</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="7.3">
            <div class="main-indicator-title">7.3 Energy efficiency</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.3.1 Total Energy Used
                </div>
                

                <!-- 7.3.1.2 Monthly Energy Consumption -->
                <div class="sub-indicator-container" data-indicator="7.3.1.2">
                    <div class="sub-indicator-title">
                        Monthly Energy Consumption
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
                <td colspan="2">Monthly Energy Consumption (kWh)</td>
            </tr>
            <tr class="highlight-row">
                <th>Month</th>
                <th>Energy Used (kWh)</th>
            </tr>
            <tr><td>January</td><td><?php echo number_format($en_jan, 2); ?></td></tr>
            <tr><td>February</td><td><?php echo number_format($en_feb, 2); ?></td></tr>
            <tr><td>March</td><td><?php echo number_format($en_mar, 2); ?></td></tr>
            <tr><td>April</td><td><?php echo number_format($en_apr, 2); ?></td></tr>
            <tr><td>May</td><td><?php echo number_format($en_may, 2); ?></td></tr>
            <tr><td>June</td><td><?php echo number_format($en_jun, 2); ?></td></tr>
            <tr><td>July</td><td><?php echo number_format($en_jul, 2); ?></td></tr>
            <tr><td>August</td><td><?php echo number_format($en_aug, 2); ?></td></tr>
            <tr><td>September</td><td><?php echo number_format($en_sep, 2); ?></td></tr>
            <tr><td>October</td><td><?php echo number_format($en_oct, 2); ?></td></tr>
            <tr><td>November</td><td><?php echo number_format($en_nov, 2); ?></td></tr>
            <tr><td>December</td><td><?php echo number_format($en_dec, 2); ?></td></tr>
                        <?php
                        $total_energy = $en_jan + $en_feb + $en_mar + $en_apr + $en_may + $en_jun + 
                                       $en_jul + $en_aug + $en_sep + $en_oct + $en_nov + $en_dec;
                        ?>
                        <tr>
                            <td><strong>Monthly Average</strong></td>
                            <td><strong><?php echo number_format($energy_ay_mth, 2); ?></strong></td>
                        </tr>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($total_energy, 2); ?></strong></td>
                        </tr>
        </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.3.2 Energy from non-renewable sources
                    <div class="view-toggle-icons">
                        
                    </div>
                </div>
                
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        7.3.2.1 Electricity Consumption
                    </div>
                    

                    <!-- 7.3.2.1.5 Monthly Electricity Consumption -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.1.5">
                        <div class="sub-indicator-title">
                            Monthly Electricity Consumption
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
                                    <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.3.2.1.5"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.3.2.1.5"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Monthly Electricity Consumption</td>
            </tr>
            <tr class="highlight-row">
                <th>Month</th>
                <th>Electricity Used (kWh)</th>
            </tr>
            <tr><td>January</td><td><?php echo number_format($january_electricity, 2); ?></td></tr>
            <tr><td>February</td><td><?php echo number_format($february_electricity, 2); ?></td></tr>
            <tr><td>March</td><td><?php echo number_format($march_electricity, 2); ?></td></tr>
            <tr><td>April</td><td><?php echo number_format($april_electricity, 2); ?></td></tr>
            <tr><td>May</td><td><?php echo number_format($may_electricity, 2); ?></td></tr>
            <tr><td>June</td><td><?php echo number_format($june_electricity, 2); ?></td></tr>
            <tr><td>July</td><td><?php echo number_format($july_electricity, 2); ?></td></tr>
            <tr><td>August</td><td><?php echo number_format($august_electricity, 2); ?></td></tr>
            <tr><td>September</td><td><?php echo number_format($september_electricity, 2); ?></td></tr>
            <tr><td>October</td><td><?php echo number_format($october_electricity, 2); ?></td></tr>
            <tr><td>November</td><td><?php echo number_format($november_electricity, 2); ?></td></tr>
            <tr><td>December</td><td><?php echo number_format($december_electricity, 2); ?></td></tr>
                            <?php
                            $total_electricity = $january_electricity + $february_electricity + $march_electricity + $april_electricity + 
                                                $may_electricity + $june_electricity + $july_electricity + $august_electricity + 
                                                $september_electricity + $october_electricity + $november_electricity + $december_electricity;
                            ?>
                            <tr>
                                <td><strong>Monthly Average</strong></td>
                                <td><strong><?php echo number_format($monthly_average_electricity, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td><strong><?php echo number_format($total_electricity, 2); ?></strong></td>
                            </tr>
        </table>
                    </div>

                    <!-- 7.3.2.1.2 Electricity Energy Percentage -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.1.2">
                        <div class="sub-indicator-title">
                            Electricity Energy Percentage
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.3.2.1.2"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.3.2.1.2"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                                <td colspan="2">Electricity Energy Percentage</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Percentage (%)</th>
            </tr>
            <tr>
                <td>Percentage of total campus energy from electricity (billed)</td>
                <td><?php echo number_format($electricity_percentage, 2); ?>%</td>
            </tr>
        </table>
                    </div>

                    <!-- 7.3.2.1.3 Campus Population -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.1.3">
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.3.2.1.3"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.3.2.1.3"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                                <td colspan="2">Campus Population</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Population</th>
            </tr>
            <tr>
                <td>Campus population (students + employees)</td>
                <td><?php echo number_format($campus_population); ?></td>
            </tr>
        </table>
                    </div>

                    <!-- 7.3.2.1.4 Electricity Consumption Per Capita -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.1.4">
                        <div class="sub-indicator-title">
                            Electricity Consumption Per Capita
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.3.2.1.4"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.3.2.1.4"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                                <td colspan="2">Electricity Consumption Per Capita</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Consumption Per Capita</th>
            </tr>
            <tr>
                <td>Electricity consumption per capita (monthly)</td>
                <td><?php echo number_format($electricity_consumption_per_capita_month, 2); ?> kWh</td>
            </tr>
            <tr>
                <td>Electricity consumption per capita (annually)</td>
                <td><?php echo number_format($electricity_consumption_per_capita_annum, 2); ?> kWh</td>
            </tr>
        </table>
                    </div>
                    </div>

                <div class="sub-indicator-container">
                        <div class="sub-indicator-title">
                        7.3.2.2 Campus-Owned Vehicles Summary
                    </div>

                    <!-- 7.3.2.2.1 Total Number of Campus-Owned Vehicles -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.2.1">
                        <div class="sub-indicator-title">
                            Total Number of Campus-Owned Vehicles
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.3.2.2.1"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.3.2.2.1"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                                </div>
                            </div>
                        </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                                <td colspan="2">Total Number of Campus-Owned Vehicles</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Total Vehicles</th>
            </tr>
            <tr>
                <td>Total number of campus-owned vehicles</td>
                <td><?php echo number_format($total_vehicles); ?></td>
                            </tr>
        </table>
                    </div>

                    <!-- 7.3.2.2.2 Approved & Served Vehicle Requests -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.2.2">
                        <div class="sub-indicator-title">
                            Approved & Served Vehicle Requests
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
                                <td colspan="15">Approved & Served Vehicle Requests (Per Vehicle, Per Month)</td>
            </tr>
            <tr class="highlight-row">
                                <th>Vehicle Type</th>
                                <th>Vehicle Description</th>
                                <th>January</th>
                                <th>February</th>
                                <th>March</th>
                                <th>April</th>
                                <th>May</th>
                                <th>June</th>
                                <th>July</th>
                                <th>August</th>
                                <th>September</th>
                                <th>October</th>
                                <th>November</th>
                                <th>December</th>
                                <th>Total</th>
            </tr>
            <?php
                            if (!empty($vehicle_requests_data)) {
                                foreach ($vehicle_requests_data as $vehicle) {
                                    $total = $vehicle['january'] + $vehicle['february'] + $vehicle['march'] + $vehicle['april'] + 
                                             $vehicle['may'] + $vehicle['june'] + $vehicle['july'] + $vehicle['august'] + 
                                             $vehicle['september'] + $vehicle['october'] + $vehicle['november'] + $vehicle['december'];
                                    
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars(ucfirst($vehicle['vehicle_category'])) . "</td>";
                                    echo "<td>" . htmlspecialchars($vehicle['vehicle_desc']) . "</td>";
                                    echo "<td>" . number_format($vehicle['january']) . "</td>";
                                    echo "<td>" . number_format($vehicle['february']) . "</td>";
                                    echo "<td>" . number_format($vehicle['march']) . "</td>";
                                    echo "<td>" . number_format($vehicle['april']) . "</td>";
                                    echo "<td>" . number_format($vehicle['may']) . "</td>";
                                    echo "<td>" . number_format($vehicle['june']) . "</td>";
                                    echo "<td>" . number_format($vehicle['july']) . "</td>";
                                    echo "<td>" . number_format($vehicle['august']) . "</td>";
                                    echo "<td>" . number_format($vehicle['september']) . "</td>";
                                    echo "<td>" . number_format($vehicle['october']) . "</td>";
                                    echo "<td>" . number_format($vehicle['november']) . "</td>";
                                    echo "<td>" . number_format($vehicle['december']) . "</td>";
                                    echo "<td><strong>" . number_format($total) . "</strong></td>";
                                    echo "</tr>";
                                }
                            } else {
                                // Show aggregated data if no individual vehicle data
            $months = [
                'January' => $january,
                'February' => $february,
                'March' => $march,
                'April' => $april,
                'May' => $may,
                'June' => $june,
                'July' => $july,
                'August' => $august,
                'September' => $september,
                'October' => $october,
                'November' => $november,
                'December' => $december,
            ];
                                $total = array_sum($months);

                                echo "<tr>";
                                echo "<td>All Vehicles</td>";
                                echo "<td>Aggregated Total</td>";
            foreach ($months as $month => $value) {
                                    echo "<td>" . number_format($value) . "</td>";
                                }
                                echo "<td><strong>" . number_format($total) . "</strong></td>";
                                echo "</tr>";
            }
            ?>
        </table>
                    </div>

                    <!-- 7.3.2.2.3 Fuel Consumption -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.2.3">
                        <div class="sub-indicator-title">
                            Fuel Consumption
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
                                <td colspan="15">Fuel Consumption of Campus-Owned Vehicles (Per Vehicle, Per Month)</td>
            </tr>
            <tr class="highlight-row">
                                <th>Vehicle Type</th>
                                <th>Vehicle Description</th>
                                <th>January</th>
                                <th>February</th>
                                <th>March</th>
                                <th>April</th>
                                <th>May</th>
                                <th>June</th>
                                <th>July</th>
                                <th>August</th>
                                <th>September</th>
                                <th>October</th>
                                <th>November</th>
                                <th>December</th>
                                <th>Total</th>
            </tr>
            <?php
                            if (!empty($fuel_consumption_data)) {
                                foreach ($fuel_consumption_data as $vehicle) {
                                    $total = $vehicle['january'] + $vehicle['february'] + $vehicle['march'] + $vehicle['april'] + 
                                             $vehicle['may'] + $vehicle['june'] + $vehicle['july'] + $vehicle['august'] + 
                                             $vehicle['september'] + $vehicle['october'] + $vehicle['november'] + $vehicle['december'];
                                    
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars(ucfirst($vehicle['vehicle_category'])) . "</td>";
                                    echo "<td>" . htmlspecialchars($vehicle['vehicle_desc']) . "</td>";
                                    echo "<td>" . number_format($vehicle['january'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['february'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['march'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['april'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['may'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['june'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['july'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['august'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['september'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['october'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['november'], 2) . "</td>";
                                    echo "<td>" . number_format($vehicle['december'], 2) . "</td>";
                                    echo "<td><strong>" . number_format($total, 2) . "</strong></td>";
                                    echo "</tr>";
                                }
                            } else {
                                // Show aggregated data if no individual vehicle data
            $fuel = [
                'January' => $jan_fuel,
                'February' => $feb_fuel,
                'March' => $mar_fuel,
                'April' => $apr_fuel,
                'May' => $may_fuel,
                'June' => $jun_fuel,
                'July' => $jul_fuel,
                'August' => $aug_fuel,
                'September' => $sep_fuel,
                'October' => $oct_fuel,
                'November' => $nov_fuel,
                'December' => $dec_fuel,
            ];
                                $total = array_sum($fuel);

                                echo "<tr>";
                                echo "<td>All Vehicles</td>";
                                echo "<td>Aggregated Total</td>";
            foreach ($fuel as $month => $liters) {
                                    echo "<td>" . number_format($liters, 2) . "</td>";
                                }
                                echo "<td><strong>" . number_format($total, 2) . "</strong></td>";
                                echo "</tr>";
            }
            ?>
        </table>
                    </div>

                    <!-- 7.3.2.2.4 Fuel Energy Percentage -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.2.4">
                        <div class="sub-indicator-title">
                            Fuel Energy Percentage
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.3.2.2.4"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.3.2.2.4"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                                <td colspan="2">Fuel Energy Percentage</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Percentage (%)</th>
            </tr>
            <tr>
                <td>Percentage of the campus total energy consumption was used as fuel for campus-owned vehicles</td>
                <td><?php echo number_format($fuel_percent, 2); ?>%</td>
            </tr>
        </table>
                    </div>

                    <!-- 7.3.2.2.5 Private Vehicles -->
                    <div class="sub-indicator-container" data-indicator="7.3.2.2.5">
                        <div class="sub-indicator-title">
                            Private Vehicles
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
                                    <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.3.2.2.5"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.3.2.2.5"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                                </div>
                            </div>
                        </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Total Number of Private Vehicles Entering Campus (Per Month)</td>
            </tr>
            <tr class="highlight-row">
                <th>Month</th>
                <th>Private Vehicles Entering</th>
            </tr>
            <?php
            $private = [
                'January' => $jan_private,
                'February' => $feb_private,
                'March' => $mar_private,
                'April' => $apr_private,
                'May' => $may_private,
                'June' => $jun_private,
                'July' => $jul_private,
                'August' => $aug_private,
                'September' => $sep_private,
                'October' => $oct_private,
                'November' => $nov_private,
                'December' => $dec_private,
            ];

                            $total_private = 0;
            foreach ($private as $month => $count) {
                echo "<tr><td>{$month}</td><td>" . number_format($count) . "</td></tr>";
                                $total_private += $count;
            }
            ?>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td><strong><?php echo number_format($total_private); ?></strong></td>
                            </tr>
        </table>
                    </div>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.3.3 Energy from Renewable Sources
                </div>
                
                <!-- 7.3.3.1 Solar Energy Generation Table -->
                    <div class="sub-indicator-container" data-indicator="7.3.3.1.1">
                        <div class="sub-indicator-title">
                            Solar Energy Generation Data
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
                                <td colspan="2">Solar Energy Generation (kWh)</td>
            </tr>
            <tr class="highlight-row">
                <th>Month</th>
                <th>Solar Energy Generated (kWh)</th>
            </tr>
            <?php
                $months = [
                    'January' => [$jan_solar_gen, $jan_solar_usage],
                    'February' => [$feb_solar_gen, $feb_solar_usage],
                    'March' => [$mar_solar_gen, $mar_solar_usage],
                    'April' => [$apr_solar_gen, $apr_solar_usage],
                    'May' => [$may_solar_gen, $may_solar_usage],
                    'June' => [$jun_solar_gen, $jun_solar_usage],
                    'July' => [$jul_solar_gen, $jul_solar_usage],
                    'August' => [$aug_solar_gen, $aug_solar_usage],
                    'September' => [$sep_solar_gen, $sep_solar_usage],
                    'October' => [$oct_solar_gen, $oct_solar_usage],
                    'November' => [$nov_solar_gen, $nov_solar_usage],
                    'December' => [$dec_solar_gen, $dec_solar_usage],
                ];

                $total_generation = $total_usage = 0;
                foreach ($months as $month => [$gen, $use]) {
                    echo "<tr>
                            <td>{$month}</td>
                            <td>" . number_format($gen, 2) . "</td>
                        </tr>";
                    $total_generation += $gen;
                    $total_usage += $use;
                }

                $monthly_avg_gen = $total_generation / 12;
                $monthly_avg_use = $total_usage / 12;
            ?>
                            <tr>
                                <td><strong>Monthly Average</strong></td>
                                <td><strong><?php echo number_format($monthly_avg_gen, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td><strong><?php echo number_format($total_generation, 2); ?></strong></td>
                            </tr>
                        </table>
                    </div>

                <!-- 7.3.3.2 Solar Energy Usage Table -->
                    <div class="sub-indicator-container" data-indicator="7.3.3.1.2">
                        <div class="sub-indicator-title">
                            Solar Energy Usage Data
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
                                <td colspan="2">Solar Energy Usage (kWh)</td>
            </tr>
            <tr class="highlight-row">
                                <th>Month</th>
                                <th>Solar Energy Used (kWh)</th>
                            </tr>
                            <?php
                                foreach ($months as $month => [$gen, $use]) {
                                    echo "<tr>
                                            <td>{$month}</td>
                                            <td>" . number_format($use, 2) . "</td>
                                        </tr>";
                                }
                            ?>
                            <tr>
                                <td><strong>Monthly Average</strong></td>
                                <td><strong><?php echo number_format($monthly_avg_use, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td><strong><?php echo number_format($total_usage, 2); ?></strong></td>
            </tr>
        </table>
                </div>

                <!-- 7.3.3.2 Energy Source Contribution -->
                <div class="sub-indicator-container" data-indicator="7.3.3.2">
                    <div class="sub-indicator-title">
                        Energy Source Contribution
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.3.3.2"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.3.3.2"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Energy Source Contribution</td>
            </tr>
            <tr>
                <th>Energy Source</th>
                <th>Percentage</th>
            </tr>
            <tr>
                <td>Percentage from Renewable Sources</td>
                <td><?php echo number_format($en_use_renew, 2); ?>%</td>
            </tr>
            <tr>
                <td>Percentage from Non-Renewable Sources</td>
                <td><?php echo number_format($en_non_renew, 2); ?>%</td>
            </tr>
        </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="7.4">
            <div class="main-indicator-title">7.4 Energy and the community</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.4.1 Local Community Outreach for Energy Efficiency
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
        <!-- 7.4.1 Local Community Outreach for Energy Efficiency -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Local Community Outreach for Energy Efficiency</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of PPAs for local community about energy efficiency and clean energy</td>
                <td><?php echo (int)$ppas_energy_efficiency_clean_energy; ?></td>
            </tr>
        </table>

        <!-- Detailed PPAs Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa5_details)): ?>
                <?php foreach ($sdg7_ppa5_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo htmlspecialchars($item['cost']); ?></td>
                        <td><?php echo htmlspecialchars($item['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No data available</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container" data-indicator="7.4.2">
                <div class="sub-indicator-title">
                    7.4.2 100% Renewable Energy Pledge
                </div>

                <!-- 7.4.2.1 Campus Engagement Activities -->
                <div class="sub-indicator-container" data-indicator="7.4.2.1">
                    <div class="sub-indicator-title">
                        Campus Engagement Activities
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.4.2.1"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.4.2.1"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                            <td colspan="2">Campus Engagement Activities</td>
            </tr>
            <tr>
                            <th>Question</th>
                            <th>Answer</th>
            </tr>
            <tr>
                <td>Does your campus promote this promise/agreement by gathering petitions, meetings, or events?</td>
                <td><?php echo !empty($engagement_activities) ? htmlspecialchars($engagement_activities) : 'No'; ?></td>
            </tr>
                    </table>
                </div>

                <!-- 7.4.2.2 PPA Summary and Implementation -->
                <div class="sub-indicator-container" data-indicator="7.4.2.2">
                    <div class="sub-indicator-title">
                        PPA Summary and Implementation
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
                                <button class="export-btn export-csv" title="Export as CSV" data-sub-indicator="7.4.2.2"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" title="Export as Excel" data-sub-indicator="7.4.2.2"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">PPAs for the renewable energy pledge</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Total</th>
                        </tr>
            <tr>
                <td>Total number of PPAs for the renewable energy pledge</td>
                <td><?php echo (int)$total_ppa6; ?></td>
            </tr>
        </table>

                    <!-- PPA Implemented Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa6_details)): ?>
                <?php foreach ($sdg7_ppa6_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo htmlspecialchars($item['cost']); ?></td>
                        <td><?php echo htmlspecialchars($item['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No data available</td>
                </tr>
            <?php endif; ?>
        </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.4.3 Energy Efficiency Services for Industry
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
        <!-- 7.4.3 Energy Efficiency Services for Industry -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Energy Efficiency Services for Industry</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of energy efficiency services provided for industry</td>
                <td><?php echo (int)$total_energy_efficiency_services_industry; ?></td>
            </tr>
        </table>

        <!-- Detailed PPA Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa7_details)): ?>
                <?php foreach ($sdg7_ppa7_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo htmlspecialchars($item['cost']); ?></td>
                        <td><?php echo htmlspecialchars($item['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No PPA implemented for this sub-indicator</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container" data-indicator="7.4.4">
                <div class="sub-indicator-title">
                    7.4.4 Policy Development for Clean Energy Technology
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
        <!-- 7.4.4 Policy Development for Clean Energy Technology -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Policy Development for Clean Energy Technology</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of assistance provided in policy development for clean energy technology</td>
                <td><?php echo (int)$total_assistance_prov; ?></td>
            </tr>
        </table>

        <!-- PPA Implemented Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa8_details)): ?>
                <?php foreach ($sdg7_ppa8_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">No PPA implemented for this sub-indicator</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container" data-indicator="7.4.5">
                <div class="sub-indicator-title">
                    7.4.5 Assistance to Low-Carbon Innovation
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
        <!-- 7.4.5 Assistance to Low-Carbon Innovation -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Assistance to Low-Carbon Innovation</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of assistance provided to low-carbon innovation startups</td>
                <td><?php echo (int)$total_assist_lowcarb; ?></td>
            </tr>
        </table>

        <!-- PPA Implemented Table -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Implemented</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg7_ppa9_details)): ?>
                <?php foreach ($sdg7_ppa9_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">No PPA implemented for this sub-indicator</td>
                </tr>
            <?php endif; ?>
        </table>
            </div>
        </div>

        <div class="main-indicator-container" data-indicator="7.5">
            <div class="main-indicator-title">7.5 Proportion of students and employees with access to electricity</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.5.1 Number of Students with Access to Electricity
                    <div class="view-toggle-icons">
                    </div>
                </div>
        <!-- 7.5.1.1 Number of Students with Access to Electricity -->
        <div class="sub-indicator-container" data-indicator="7.5.1.1">
            <div class="sub-indicator-title">
                Number of Students with Access to Electricity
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
                    <td colspan="2">Number of Students with Access to Electricity</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of students with access to electricity</td>
                <td><?php echo (int)$total_students; ?></td>
            </tr>
            </table>
        </div>
        
        <!-- 7.5.1.2 Percentage of Students with Access to Electricity -->
        <div class="sub-indicator-container" data-indicator="7.5.1.2">
            <div class="sub-indicator-title">
                Percentage of Students with Access to Electricity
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
                    <td colspan="2">Percentage of Students with Access to Electricity</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <th>Response</th>
            </tr>
            <tr>
                <td>Percentage of student population with access to electricity</td>
                <td><?php echo number_format((float)$percentage_access, 2); ?>%</td>
            </tr>
        </table>
        </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    7.5.2 Number of Employees with Access to Electricity
                    <div class="view-toggle-icons">
                    </div>
                </div>
        <!-- 7.5.2 Number of Employees with Access to Electricity -->
        <div class="sub-indicator-container" data-indicator="7.5.2.1">
            <div class="sub-indicator-title">
                Number of Employees with Access to Electricity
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
                    <td colspan="2">Number of Employees with Access to Electricity</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of employees with access to electricity</td>
                <td><?php echo (int)$total_employees; ?></td>
            </tr>
            </table>
        </div>
        
        <!-- 7.5.2.2 Percentage of Employees with Access to Electricity -->
        <div class="sub-indicator-container" data-indicator="7.5.2.2">
            <div class="sub-indicator-title">
                Percentage of Employees with Access to Electricity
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
                    <td colspan="2">Percentage of Employees with Access to Electricity</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <th>Response</th>
            </tr>
            <tr>
                <td>Percentage of employee population with access to electricity</td>
                <td><?php echo number_format((float)$emp_percentage_access, 2); ?>%</td>
            </tr>
        </table>
        </div>
            </div>
        </div>
    </div>

    <a href="../tabulation.php" class="sdg7-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>
</body>
</html> 