<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg16_report_backend.php");

// Fetch points per indicator and total points for SDG 16
function get_sdg16_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 16
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')
                WHERE i.sdg_ID = 16
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')
                WHERE i.sdg_ID = 16
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 16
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
list($indicatorPoints, $totalPoints) = get_sdg16_points($selectedYear, $selectedCampus, $sessionCampus);

// Define campus arrays
$pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
$alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];

$main_campuses = [
    'PABLO BORBON' => $pablo_borbon_campuses,
    'ALANGILAN' => $alangilan_campuses,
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
    // For non-CSD users, show their own campus and any sub-campuses they manage
    $sub_campuses = $main_campuses[$current_main] ?? [$current_main];
    // Make sure the user's own campus is included
    if (!in_array($current_main, $sub_campuses)) {
        array_unshift($sub_campuses, $current_main);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 16 Tabulation</title>
    <link rel="stylesheet" href="../../../styles/sdg_report.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px;
        }
        .sdg-header {
            background: #00689D;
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
            border: 2px solid #00689D;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #004d75;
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
            border-color: #18486a;
        }
        
        .filter-container select:focus {
            border-color: #18486a;
            box-shadow: 0 0 0 2px rgba(33, 150, 243, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(24, 72, 106, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #18486a;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #18486a;
            box-shadow: 0 0 0 2px rgba(33, 150, 243, 0.2);
        }
        
        #indicatorFilterBtn:active {
            transform: translateY(1px);
        }
        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(24, 72, 106, 0.2);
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
            background: #00689D;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(0, 104, 157, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg16-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #00689D;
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
        .sdg16-back-btn:hover {
            background: #004d75;
            color: #fff;
            text-decoration: none;
        }
        .sdg16-back-btn i {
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
            border-color: #00689D;
        }
        
        .indicator-container h3 {
            color: #00689D;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #00689D;
        }
        
        .main-indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .main-indicator-title {
            background-color: #00689D;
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
            color: #00689D;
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
            border-color: #00689D;
        }
        
        .view-toggle-icon:hover {
            border-color: #00689D;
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
            background: #00689D;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #00689D;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #00689D;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #00689D;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #00689D;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #00689D;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #00689D;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #00689D;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #00689D;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #00689D;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 104, 157, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #00689D;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #00689D;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #00689D;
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
            color: #00689D;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #00689D;
            background: #f8f9fa;
            color: #00689D;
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
        
        /* Enhanced CSS Effects for SDG 16 */
        .filter-container {
            transition: all 0.3s ease;
        }
        
        /* Hover effects for select elements */
        .filter-container select:hover {
            border-color: #19486a;
        }
        
        .filter-container select:focus {
            border-color: #19486a;
            box-shadow: 0 0 0 2px rgba(25, 72, 106, 0.2);
        }
        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(25, 72, 106, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #19486a;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #19486a;
            box-shadow: 0 0 0 2px rgba(25, 72, 106, 0.2);
        }
        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(25, 72, 106, 0.2);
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
        
        /* Indicator Filter Styles */
        #indicatorFilterBtn {
            border: 2px solid #19486a;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
            cursor: pointer;
            text-align: left;
            min-width: 150px;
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
            border-top: 5px solid #19486a;
            pointer-events: none;
        }
        
        /* Loading state for filters */
        .filter-container select.loading {
            opacity: 0.7;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 16 Peace, Justice and Strong Institutions</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php 
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #19486a; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #19486a; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #19486a; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #19486a; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(0, 104, 157, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.1" style="margin-right: 8px;">
                            <label for="indicator-16.1" style="margin: 0; cursor: pointer; font-weight: 500;">16.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.1.1" style="margin-right: 8px;">
                            <label for="indicator-16.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">16.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.2" style="margin-right: 8px;">
                            <label for="indicator-16.2" style="margin: 0; cursor: pointer; font-weight: 500;">16.2</label>
                        </div>
                        <!--<div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.2.1" style="margin-right: 8px;">
                            <label for="indicator-16.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">16.2.1</label>
                        </div> -->
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.2.2" style="margin-right: 8px;">
                            <label for="indicator-16.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">16.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.2.3" style="margin-right: 8px;">
                            <label for="indicator-16.2.3" style="margin: 0; cursor: pointer; font-weight: 500;">16.2.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.2.4" style="margin-right: 8px;">
                            <label for="indicator-16.2.4" style="margin: 0; cursor: pointer; font-weight: 500;">16.2.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.2.5" style="margin-right: 8px;">
                            <label for="indicator-16.2.5" style="margin: 0; cursor: pointer; font-weight: 500;">16.2.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.2.6" style="margin-right: 8px;">
                            <label for="indicator-16.2.6" style="margin: 0; cursor: pointer; font-weight: 500;">16.2.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.2.7" style="margin-right: 8px;">
                            <label for="indicator-16.2.7" style="margin: 0; cursor: pointer; font-weight: 500;">16.2.7</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.3" style="margin-right: 8px;">
                            <label for="indicator-16.3" style="margin: 0; cursor: pointer; font-weight: 500;">16.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.3.1" style="margin-right: 8px;">
                            <label for="indicator-16.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">16.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.3.2" style="margin-right: 8px;">
                            <label for="indicator-16.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">16.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.3.3" style="margin-right: 8px;">
                            <label for="indicator-16.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">16.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.3.4" style="margin-right: 8px;">
                            <label for="indicator-16.3.4" style="margin: 0; cursor: pointer; font-weight: 500;">16.3.4</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.4" style="margin-right: 8px;">
                            <label for="indicator-16.4" style="margin: 0; cursor: pointer; font-weight: 500;">16.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-16.4.1" style="margin-right: 8px;">
                            <label for="indicator-16.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">16.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-16.4.2" style="margin-right: 8px;">
                            <label for="indicator-16.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">16.4.2</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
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

            // Handle view toggle icons (chart/table)
            document.addEventListener('click', function(e) {
                if (e.target.closest('.view-toggle-icon')) {
                    const toggleIcon = e.target.closest('.view-toggle-icon');
                    const subIndicatorContainer = toggleIcon.closest('.sub-indicator-container');
                    const viewType = toggleIcon.dataset.view;
                    
                    // Remove active class from all icons in this sub-indicator
                    subIndicatorContainer.querySelectorAll('.view-toggle-icon').forEach(icon => {
                        icon.classList.remove('active');
                    });
                    
                    // Add active class to clicked icon
                    toggleIcon.classList.add('active');
                    
                    // Handle view switching
                    if (viewType === 'chart') {
                        showChartView(subIndicatorContainer);
                    } else if (viewType === 'grid') {
                        showTableView(subIndicatorContainer);
                    }
                }
            });
            
            function showChartView(container) {
                // Hide all tables in this container
                container.querySelectorAll('.indicator-table').forEach(table => {
                    table.style.display = 'none';
                });
                
                // Show chart container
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
                        color: #00689D;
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
                
                // Extract data from tables
                const tables = container.querySelectorAll('.indicator-table');
                const chartData = [];
                
                // Only process the first table (summary data) for indicators with multiple tables
                // This prevents processing detail tables that contain non-numeric data
                const tableToProcess = tables.length > 1 ? tables[0] : tables[0];
                
                const rows = tableToProcess.querySelectorAll('tr');
                const headers = [];
                
                // Check if this should be a stacked chart (Male/Female data)
                const isStackedChart = (
                    title.includes('Students\' Organizations') ||
                    title.includes('Number of Students that are in Need of Legal Assistance') ||
                    title.includes('Number of Employees that are in Need of Legal Assistance')
                );
                
                let hasMaleFemaleData = false;
                let maleData = [];
                let femaleData = [];
                let labels = [];
                
                // First, get the column headers to understand the data structure
                const headerRow = tableToProcess.querySelector('tr:nth-child(2)'); // Skip the title row
                if (headerRow) {
                    const headerCells = headerRow.querySelectorAll('th');
                    headerCells.forEach(cell => {
                        headers.push(cell.textContent.trim());
                    });
                    
                    // Check if this table has Male/Female columns for stacked charts
                    if (isStackedChart) {
                        hasMaleFemaleData = headerCells.length >= 3 && 
                            headerCells[1].textContent.trim().toLowerCase() === 'male' && 
                            headerCells[2].textContent.trim().toLowerCase() === 'female';
                    }
                }
                
                if (isStackedChart && hasMaleFemaleData) {
                    // Process Male/Female data for stacked chart
                    rows.forEach((row, index) => {
                        if (index > 1) { // Skip highlight row and header row
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 3) {
                                const label = cells[0].textContent.trim();
                                const maleValue = parseFloat(cells[1].textContent.replace(/[^\d.-]/g, ''));
                                const femaleValue = parseFloat(cells[2].textContent.replace(/[^\d.-]/g, ''));
                                
                                if (!isNaN(maleValue) && !isNaN(femaleValue)) {
                                    labels.push(label);
                                    maleData.push(maleValue);
                                    femaleData.push(femaleValue);
                                }
                            }
                        }
                    });
                } else {
                    // Process regular data (multiple columns or single value)
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const values = [];
                            const validHeaders = [];
                            
                            // Collect all numeric values from the row, skip "–" and empty values
                            for (let i = 1; i < cells.length; i++) {
                                const value = cells[i].textContent.trim();
                                // Skip dash values and empty cells
                                if (value === '–' || value === '-' || value === '' || value === 'N/A') {
                                    continue;
                                }
                                const numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                                if (!isNaN(numericValue)) {
                                    values.push(numericValue);
                                    // Store the corresponding header for this value
                                    if (headers[i - 1]) {
                                        validHeaders.push(headers[i - 1]);
                                    }
                                }
                            }
                            
                            if (values.length > 0) {
                                chartData.push({
                                    label: label,
                                    values: values,
                                    headers: validHeaders
                                });
                            }
                        }
                    });
                }
                
                // Clear previous chart
                chartContainer.innerHTML = '';
                
                if ((isStackedChart && hasMaleFemaleData && labels.length > 0) || chartData.length > 0) {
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
                    
                    const ctx = canvas.getContext('2d');
                    
                    if (isStackedChart && hasMaleFemaleData) {
                        // Create Male/Female stacked chart
                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [
                                    {
                                        label: 'Male',
                                        data: maleData,
                                        backgroundColor: 'rgba(0, 104, 157, 0.8)', // SDG 16 Blue
                                        borderColor: 'rgba(0, 104, 157, 1)',
                                        borderWidth: 2
                                    },
                                    {
                                        label: 'Female',
                                        data: femaleData,
                                        backgroundColor: 'rgba(255, 105, 180, 0.8)', // Pink
                                        borderColor: 'rgba(255, 105, 180, 1)',
                                        borderWidth: 2
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                indexAxis: 'y', // This makes the bars horizontal
                                plugins: {
                                    title: {
                                        display: true,
                                        text: title,
                                        font: {
                                            size: 16,
                                            weight: 'bold'
                                        },
                                        color: '#00689D'
                                    },
                                    legend: {
                                        display: true
                                    }
                                },
                                scales: {
                                    x: {
                                        stacked: true,
                                        beginAtZero: true,
                                        grid: {
                                            color: 'rgba(0, 0, 0, 0.1)'
                                        },
                                        ticks: {
                                            color: '#00689D'
                                        }
                                    },
                                    y: {
                                        stacked: true,
                                        grid: {
                                            color: 'rgba(0, 0, 0, 0.1)'
                                        },
                                        ticks: {
                                            color: '#00689D'
                                        }
                                    }
                                }
                            }
                        });
                    } else {
                        // Determine chart type based on data structure
                        const hasMultipleValues = chartData.some(item => item.values.length > 1);
                        
                        if (hasMultipleValues) {
                            // Create grouped bar chart for data with multiple columns (like Male/Female/Total)
                            // Get the maximum number of values across all data points
                            const maxValues = Math.max(...chartData.map(item => item.values.length));
                            
                            new Chart(ctx, {
                                type: 'bar',
                                data: {
                                    labels: chartData.map(item => item.label),
                                    datasets: Array.from({ length: maxValues }, (_, index) => {
                                        // Use actual headers from the data, fallback to generic names
                                        const firstDataPoint = chartData.find(item => item.headers && item.headers[index]);
                                        let header = firstDataPoint ? firstDataPoint.headers[index] : `Column ${index + 1}`;
                                        
                                        // Fix header mapping for 16.4.1 and 16.4.2
                                        if (header === 'Description') {
                                            header = 'Male';
                                        } else if (header === 'Male') {
                                            header = 'Female';
                                        } else if (header === 'Female') {
                                            header = 'Total';
                                        }
                                        
                                        return {
                                            label: header,
                                            data: chartData.map(item => item.values[index] || 0),
                                            backgroundColor: [
                                                'rgba(52, 152, 219, 0.8)',   // Blue for Male
                                                'rgba(255, 105, 180, 0.8)',  // Pink for Female
                                                'rgba(64, 224, 208, 0.8)',   // Teal for Total
                                                'rgba(155, 89, 182, 0.8)',   // Purple for additional columns
                                                'rgba(241, 196, 15, 0.8)'    // Yellow for additional columns
                                            ][index] || 'rgba(0, 104, 157, 0.5)',
                                            borderColor: [
                                                'rgba(52, 152, 219, 1)',     // Blue for Male
                                                'rgba(255, 105, 180, 1)',    // Pink for Female
                                                'rgba(64, 224, 208, 1)',     // Teal for Total
                                                'rgba(155, 89, 182, 1)',     // Purple for additional columns
                                                'rgba(241, 196, 15, 1)'      // Yellow for additional columns
                                            ][index] || 'rgba(0, 104, 157, 1)',
                                            borderWidth: 2
                                        };
                                    })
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
                                            color: '#00689D'
                                        },
                                        legend: {
                                            display: true,
                                            position: 'top'
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            grid: {
                                                color: 'rgba(0, 0, 0, 0.1)'
                                            },
                                            ticks: {
                                                color: '#00689D'
                                            }
                                        },
                                        x: {
                                            grid: {
                                                color: 'rgba(0, 0, 0, 0.1)'
                                            },
                                            ticks: {
                                                color: '#00689D',
                                                maxRotation: 90,
                                                minRotation: 0
                                            }
                                        }
                                    }
                                }
                            });
                        } else {
                            // Create simple bar chart for single value data
                            new Chart(ctx, {
                                type: 'bar',
                                data: {
                                    labels: chartData.map(item => item.label),
                                    datasets: [{
                                        label: title,
                                        data: chartData.map(item => item.values[0]),
                                        backgroundColor: [
                                            'rgba(0, 104, 157, 0.8)',
                                            'rgba(0, 104, 157, 0.6)',
                                            'rgba(0, 104, 157, 0.4)',
                                            'rgba(0, 104, 157, 0.2)'
                                        ],
                                        borderColor: [
                                            'rgba(0, 104, 157, 1)',
                                            'rgba(0, 104, 157, 1)',
                                            'rgba(0, 104, 157, 1)',
                                            'rgba(0, 104, 157, 1)'
                                        ],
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
                                            color: '#00689D'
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
                                                color: '#00689D'
                                            }
                                        },
                                        x: {
                                            grid: {
                                                color: 'rgba(0, 0, 0, 0.1)'
                                            },
                                            ticks: {
                                                color: '#00689D',
                                                maxRotation: 90,
                                                minRotation: 0
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }
                } else {
                    // Show message if no data
                    chartContainer.innerHTML = `
                        <div style="font-size: 1.2em; margin-bottom: 10px;">📊</div>
                        <div>Chart View</div>
                        <div style="font-size: 0.9em; color: #666; margin-top: 5px;">No numeric data available for chart visualization</div>
                    `;
                }
            }
        });

        // Handle export button clicks
        document.addEventListener('click', function(e) {
            if (e.target.closest('.export-btn')) {
                const exportBtn = e.target.closest('.export-btn');
                let subIndicatorContainer = exportBtn.closest('.sub-indicator-container');
                
                // Look for data-indicator or data-sub-indicator attribute, traversing up if needed for nested containers
                let subIndicator = null;
                let currentElement = subIndicatorContainer;
                
                while (currentElement && !subIndicator) {
                    subIndicator = currentElement.getAttribute('data-indicator') || currentElement.getAttribute('data-sub-indicator');
                    if (!subIndicator) {
                        currentElement = currentElement.parentElement?.closest('.sub-indicator-container');
                    }
                }
                
                if (!subIndicator) {
                    alert('Could not identify sub-indicator');
                    console.error('No data-indicator attribute found');
                    return;
                }
                
                const format = exportBtn.classList.contains('export-csv') ? 'csv' : 'excel';
                
                // Get current year and campus from the page
                const yearFilter = document.getElementById('yearFilter');
                const campusFilter = document.getElementById('campusFilter');
                const year = yearFilter ? yearFilter.value : new Date().getFullYear();
                const campus = campusFilter ? campusFilter.value : '<?php echo $_SESSION['campus']; ?>';
                
                // Create export URL
                const exportUrl = `../sdg_export/sdg16export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                
                // Trigger download
                window.open(exportUrl, '_blank');
            }
        });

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
                    // This is a sub-indicator (e.g., 16.1.1)
                    // Don't automatically check parent indicators - let users select only specific sub-indicators
                    // This allows showing only the selected sub-indicators
                } else {
                    // This is a main indicator (e.g., 16.1)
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
                            const subIndicatorDataValue = subContainer.getAttribute('data-sub-indicator');
                            const subIndicatorValue = subContainer.getAttribute('data-indicator');
                            
                            // Show sub-indicator only if:
                            // 1. The main indicator is selected (show all its sub-indicators)
                            // 2. This specific sub-indicator is selected (show only this one)
                            // 3. This is a nested container that belongs to a selected parent sub-indicator
                            if (isMainSelected) {
                                // If main indicator is selected, show all its sub-indicators
                                subContainer.style.display = 'block';
                            } else if (selectedValues.includes(subIndicatorValue)) {
                                // If only this specific sub-indicator is selected, show only this one
                                subContainer.style.display = 'block';
                            } else if (subIndicatorDataValue && subIndicatorDataValue.includes('-')) {
                                // This is a nested container (e.g., 16.2.4-main, 16.2.5-commitments)
                                // Check if the parent sub-indicator is selected
                                const parentSubIndicator = subIndicatorDataValue.split('-')[0]; // Extract "16.2.4" from "16.2.4-main"
                                if (selectedValues.includes(parentSubIndicator)) {
                                    subContainer.style.display = 'block';
                                } else {
                                    subContainer.style.display = 'none';
                                }
                            } else if (subIndicatorValue && subIndicatorValue.includes('.')) {
                                // This is a sub-sub-indicator (e.g., 16.2.2.1, 16.2.2.2)
                                // Check if the parent sub-indicator is selected
                                const parentSubIndicator = subIndicatorValue.substring(0, subIndicatorValue.lastIndexOf('.')); // Extract "16.2.2" from "16.2.2.1"
                                if (selectedValues.includes(parentSubIndicator)) {
                                    subContainer.style.display = 'block';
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
            
            if (allCheckbox && allCheckbox.checked) {
                button.textContent = 'All';
            } else if (checkedCheckboxes.length === 0) {
                button.textContent = 'All';
            } else if (checkedCheckboxes.length === 1) {
                const value = checkedCheckboxes[0].id.replace('indicator-', '');
                button.textContent = value;
            } else {
                button.textContent = `${checkedCheckboxes.length} selected`;
            }
        }
        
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
        <h2>Total SDG 16 Points: <span style="color:#00689D;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- Main Indicator 16.1 Container -->
        <div class="main-indicator-container" data-indicator="16.1">
            <div class="main-indicator-title">
                16.1 Research on peace and justice
            </div>
            
            <!-- Sub-indicator 16.1.1 Container -->
            <div class="sub-indicator-container" data-indicator="16.1.1">
                <div class="sub-indicator-title">
                16.1.1 Research on Peace and Justice
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
                
                <!-- SDG 16.1.1 Research on Peace and Justice -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Research on Peace and Justice</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of research on peace and justice</td>
                        <td><?php echo count($sdg16_research); ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Research Details</td>
                    </tr>
                    <tr>
                        <th>Title of Research</th>
                        <th>Author</th>
                        <th>Year of Publication</th>
                        <th>Total Number of Citations</th>
                    </tr>
                    <?php if (!empty($sdg16_research)): ?>
                        <?php foreach ($sdg16_research as $research): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($research['title']); ?></td>
                                <td><?php echo htmlspecialchars($research['author']); ?></td>
                                <td><?php echo (int)$research['year']; ?></td>
                                <td><?php echo number_format((float)$research['citations'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No research data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div> <!-- End of sub-indicator 16.1.1 -->
        </div> <!-- End of main indicator 16.1 container -->

        <!-- Main Indicator 16.2 Container -->
        <div class="main-indicator-container" data-indicator="16.2">
            <div class="main-indicator-title">
                16.2 University governance measures
            </div>
            
            <!-- Sub-indicator 16.2.1 Container -->
            <!-- <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                16.2.1 Elected Representation
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
                        <td colspan="2">Elected Representation</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Does your campus have elected representation on the campus' highest governing body from students, faculty and staff</td>
                        <td><?php echo htmlspecialchars($gov_reps); ?></td>
                    </tr>
                </table>
            </div> -->

            <!-- Sub-indicator 16.2.2 Container -->
            <div class="sub-indicator-container" data-indicator="16.2.2">
                <div class="sub-indicator-title">
                16.2.2 Students' Organizations
                <div class="view-toggle-icons">
                </div>
            </div>
            
            <!-- 16.2.2.1 Students' Organizations - Main Data -->
            <div class="sub-indicator-container" data-indicator="16.2.2.1">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h4 class="sub-indicator-title" style="margin: 0; color: #00689D;">Students' Organizations - Number</h4>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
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
                        <td colspan="4">Students' Organizations</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <!-- <tr>
                        <td>Total number of recognized campus student organizations</td>
                        <td>–</td>
                        <td>–</td>
                        <td><?php echo (int)$total_organization; ?></td>
                    </tr> -->
                    <tr>
                        <td>Students who are members of internal recognized student organizations</td>
                        <td><?php echo (int)$male_stud_internal; ?></td>
                        <td><?php echo (int)$female_stud_internal; ?></td>
                        <td><?php echo (int)$total_stud_internal; ?></td>
                    </tr>
                    <tr>
                        <td>Students who are members of external organizations</td>
                        <td><?php echo (int)$male_stud_external; ?></td>
                        <td><?php echo (int)$female_stud_external; ?></td>
                        <td><?php echo (int)$total_stud_external; ?></td>
                    </tr>
                </table>
            </div>

            <!-- 16.2.2.2 Students' Organizations - Percentages -->
            <div class="sub-indicator-container" data-indicator="16.2.2.2">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h4 class="sub-indicator-title" style="margin: 0; color: #00689D;">Students' Organizations - Percentages</h4>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart">
                                <div class="chart-icon">
                                    <div class="bar3"></div>
                                </div>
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
                        <td colspan="2">Students' Organizations - Percentages</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Percentage</th>
                    </tr>
                    <tr>
                        <td>Students who are members of internal recognized student organizations</td>
                        <td><?php echo number_format((float)$percent_internal_stud, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>Students who are members of external organizations</td>
                        <td><?php echo number_format((float)$percent_external_stud, 2); ?>%</td>
                    </tr>
                </table>
            </div>
            </div> <!-- End of sub-indicator 16.2.2 -->
            
            <!-- Sub-indicator 16.2.3 Container -->
            <div class="sub-indicator-container" data-indicator="16.2.3">
                <div class="sub-indicator-title">
                16.2.3 Identify and Engage with Local Stakeholders
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
            
            <!-- SDG 16.2.3 Identify and Engage with Local Stakeholders -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Identify and Engage with Local Stakeholders</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of policies and/or procedures for local and external stakeholders engagement</td>
                <td><?php echo (int)$policies_stakeholder; ?></td>
            </tr>
            <tr>
                <td>Total number of PPAs implemented in accordance to the policy</td>
                <td><?php echo (int)$ppas_implemented; ?></td>
            </tr>
        </table>

        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Details</td>
            </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg16_ppa1_details)): ?>
                <?php foreach ($sdg16_ppa1_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">No PPA data available.</td>
                </tr>
            <?php endif; ?>
        </table>
            </div> <!-- End of sub-indicator 16.2.3 -->
            
            <!-- Sub-indicator 16.2.4 Container -->
            <div class="sub-indicator-container" data-indicator="16.2.4">
                <div class="sub-indicator-title">
                16.2.4 Participatory Bodies for Stakeholder Engagement
                </div>
                
                <!-- Nested container for Participatory Bodies for Stakeholder Engagement -->
                <div class="sub-indicator-container" data-sub-indicator="16.2.4-main">
                    <div class="sub-indicator-title">
                        Participatory Bodies for Stakeholder Engagement
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart">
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
                        <td colspan="2">Participatory Bodies for Stakeholder Engagement</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Does your campus ensure that local stakeholders in the campus can participate or has a meaningful mechanism in campus decision making</td>
                        <td><?php echo htmlspecialchars($stakeholder_participation); ?></td>
                    </tr>
                </table>
                </div> <!-- End of nested container 16.2.4-main -->

                <!-- Second table for Total number of strategies -->
                <div class="sub-indicator-container" data-sub-indicator="16.2.4-strategies">
                    <div class="sub-indicator-title">
                        Total number of strategies
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart">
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
                        <td colspan="2">Total number of strategies to ensure that local stakeholders participate in the campus decision making</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Total number of strategies to ensure that local stakeholders participate in the campus decision making</td>
                        <td><?php echo (int)$total_strategies; ?></td>
                    </tr>
                </table>
                </div> <!-- End of sub-indicator 16.2.4-strategies -->
            </div> <!-- End of sub-indicator 16.2.4 -->
            
            <!-- Sub-indicator 16.2.5 Container -->
            <div class="sub-indicator-container" data-indicator="16.2.5">
                <div class="sub-indicator-title">
                16.2.5 University Principles on Corruption and Bribery
                </div>
                
                <!-- Nested container for University Principles on Corruption and Bribery -->
                <div class="sub-indicator-container" data-sub-indicator="16.2.5-main">
                    <div class="sub-indicator-title">
                        University Principles on Corruption and Bribery
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart">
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
                        <td colspan="2">University Principles on Corruption and Bribery</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Does your campus publish any campus principles and commitments on organized crime, corruption and bribery</td>
                        <td><?php echo htmlspecialchars($principles_on_crime_corruption); ?></td>
                    </tr>
                </table>
                </div> <!-- End of nested container 16.2.5-main -->

                <!-- Second table for Number of published campus principles and commitments -->
                <div class="sub-indicator-container" data-sub-indicator="16.2.5-commitments">
                    <div class="sub-indicator-title">
                        Number of published campus principles and commitments
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart">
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
                        <td colspan="2">Number of published campus principles and commitments on organized crime, corruption and bribery</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Number of published campus principles and commitments on organized crime, corruption and bribery</td>
                        <td><?php echo (int)$total_commitments; ?></td>
                    </tr>
                </table>
                </div> <!-- End of sub-indicator 16.2.5-commitments -->
            </div> <!-- End of sub-indicator 16.2.5 -->
            
            <!-- Sub-indicator 16.2.6 Container -->
            <div class="sub-indicator-container" data-indicator="16.2.6">
                <div class="sub-indicator-title">
                16.2.6 Academic Freedom Policy
                </div>
                
                <!-- Nested container for Academic Freedom Policy -->
                <div class="sub-indicator-container" data-sub-indicator="16.2.6-main">
                    <div class="sub-indicator-title">
                        Academic Freedom Policy
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart">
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
                        <td colspan="2">Academic Freedom Policy</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Does your campus have a policy on supporting academic freedom (freedom to choose areas of research and to speak and teach publicly about the area of their research)</td>
                        <td><?php echo htmlspecialchars($has_policy); ?></td>
                    </tr>
                </table>
                </div> <!-- End of nested container 16.2.6-main -->

                <!-- Second table for Total number of PPAs and PPA Details -->
                <div class="sub-indicator-container" data-sub-indicator="16.2.6-ppas">
                    <div class="sub-indicator-title">
                        Total number of PPAs implemented in accordance to the policy and PPA Details
                        <div class="view-toggle-icons">
                            <div class="view-toggle-icon active" data-view="grid">
                                <div class="grid-icon"></div>
                            </div>
                            <div class="view-toggle-icon" data-view="chart">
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
                        <td colspan="2">Total number of PPAs implemented in accordance to the policy</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance to the policy</td>
                        <td><?php echo (int)$total_ppa2; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg16_ppa2_details)): ?>
                        <?php foreach ($sdg16_ppa2_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No PPA data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
                </div> <!-- End of sub-indicator 16.2.6-ppas -->
            </div> <!-- End of sub-indicator 16.2.6 -->
            
            <!-- Sub-indicator 16.2.7 Container -->
            <div class="sub-indicator-container" data-indicator="16.2.7">
                <div class="sub-indicator-title">
                16.2.7 Publish Financial Data
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
                <td colspan="2">Publish Financial Data</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Does your campus have a publication of campus financial data</td>
                <td><?php echo ($publication_data !== "N/A") ? htmlspecialchars($publication_data) : 'No'; ?></td>
            </tr>
        </table>
            </div>
        </div> <!-- End of main indicator 16.2 container -->

        <!-- Main Indicator 16.3 Container -->
        <div class="main-indicator-container" data-indicator="16.3">
            <div class="main-indicator-title">
                16.3 Working with government
            </div>
            
            <!-- Sub-indicator 16.3.1 Container -->
            <div class="sub-indicator-container" data-indicator="16.3.1">
                <div class="sub-indicator-title">
                16.3.1 Provide Expert Advice to Government
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
            
            <!-- SDG 16.3.1 Provide Expert Advice to Government -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Provide Expert Advice to Government</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total number of campus stakeholders' participation in giving expert advice to local, regional or national government</td>
                <td><?php echo (int)$total_participation; ?></td>
            </tr>
        </table>
            </div> <!-- End of sub-indicator 16.3.1 -->
            
            <!-- Sub-indicator 16.3.2 Container -->
            <div class="sub-indicator-container" data-indicator="16.3.2">
                <div class="sub-indicator-title">
                16.3.2 Policy and Lawmakers Outreach and Education
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
            
            <!-- SDG 16.3.2 Policy and Lawmakers Outreach and Education -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Policy and Lawmakers Outreach and Education</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of provided outreach and education to policy and lawmakers</td>
                <td><?php echo (int)$total_ppa3; ?></td>
            </tr>
        </table>

        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Details</td>
            </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg16_ppa3_details)): ?>
                <?php foreach ($sdg16_ppa3_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPA data available.</td></tr>
            <?php endif; ?>
        </table>
            </div> <!-- End of sub-indicator 16.3.2 -->
            
            <!-- Sub-indicator 16.3.3 Container -->
            <div class="sub-indicator-container" data-indicator="16.3.3">
                <div class="sub-indicator-title">
                16.3.3 Participation in Government Research
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
            
            <!-- SDG 16.3.3 Participation in Government Research -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Participation in Government Research</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of policy-focused research undertaken in collaboration with government departments</td>
                <td><?php echo (int)$total_ppa4; ?></td>
            </tr>
        </table>

        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Details</td>
            </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg16_ppa4_details)): ?>
                <?php foreach ($sdg16_ppa4_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPA data available.</td></tr>
            <?php endif; ?>
        </table>
            </div> <!-- End of sub-indicator 16.3.3 -->
            
            <!-- Sub-indicator 16.3.4 Container -->
            <div class="sub-indicator-container" data-indicator="16.3.4">
                <div class="sub-indicator-title">
                16.3.4 Neutral Platform to Discuss Issues
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
            
            <!-- SDG 16.3.4 Neutral Platform to Discuss Issues -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Neutral Platform to Discuss Issues</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Response</th>
            </tr>
            <tr>
                <td>Total number of neutral platforms provided by the campus to discuss issues</td>
                <td><?php echo (int)$total_ppa5; ?></td>
            </tr>
        </table>

        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">PPA Details</td>
            </tr>
            <tr>
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg16_ppa5_details)): ?>
                <?php foreach ($sdg16_ppa5_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPA data available.</td></tr>
            <?php endif; ?>
        </table>
            </div> <!-- End of sub-indicator 16.3.4 -->
        </div> <!-- End of main indicator 16.3 container -->

        <!-- Main Indicator 16.4 Container -->
        <div class="main-indicator-container" data-indicator="16.4">
            <div class="main-indicator-title">
                16.4 Proportion of students and employees that are in need of legal assistance
            </div>
            
            <!-- Sub-indicator 16.4.1 Container -->
            <div class="sub-indicator-container" data-indicator="16.4.1">
                <div class="sub-indicator-title">
                16.4.1 Number of Students that are in Need of Legal Assistance
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
            
            <!-- SDG 16.4.1 Number of Students that are in Need of Legal Assistance -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Number of Students that are in Need of Legal Assistance</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of students in need of legal assistance</td>
                <td><?php echo (int)$male_stud_legal_assist; ?></td>
                <td><?php echo (int)$female_stud_legal_assist; ?></td>
                <td><?php echo (int)$total_stud_legal_assist; ?></td>
            </tr>
        </table>
            </div> <!-- End of sub-indicator 16.4.1 -->
            
            <!-- Sub-indicator 16.4.2 Container -->
            <div class="sub-indicator-container" data-indicator="16.4.2">
                <div class="sub-indicator-title">
                16.4.2 Number of Employees that are in Need of Legal Assistance
                <div class="view-toggle-icons">
                    <div class="view-toggle-icon active" data-view="grid">
                        <div class="grid-icon"></div>
                    </div>
                    <div class="view-toggle-icon" data-view="chart">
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
            
            <!-- SDG 16.4.2 Number of Employees that are in Need of Legal Assistance -->
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Number of Employees that are in Need of Legal Assistance</td>
            </tr>
            <tr>
                <th>Description</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of employees in need of legal assistance</td>
                <td><?php echo (int)$male_emp_legal_assist; ?></td>
                <td><?php echo (int)$female_emp_legal_assist; ?></td>
                <td><?php echo (int)$total_emp_legal_assist; ?></td>
            </tr>
        </table>
            </div> <!-- End of sub-indicator 16.4.2 -->
        </div> <!-- End of main indicator 16.4 container -->
    </div>

    <a href="../tabulation.php" class="sdg16-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>
</body>
</html> 