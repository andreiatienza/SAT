<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg10_report_backend.php");

// Fetch points per indicator and total points for SDG 10
function get_sdg10_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 10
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
                WHERE i.sdg_ID = 10
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
        $campusCount = count($campuses);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ($placeholders)
                WHERE i.sdg_ID = 10
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
        $campusCount = count($campuses);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 10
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
list($indicatorPoints, $totalPoints) = get_sdg10_points($selectedYear, $selectedCampus, $sessionCampus);

$main_campuses = [
    'PABLO BORBON' => ['PABLO BORBON', 'SAN JUAN', 'ROSARIO', 'LEMERY'],
    'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
    'LIPA' => ['LIPA', 'JPLPC-MALVAR', 'ARASOF-NASUGBU'],
    'ABOITIZ-LIMA' => ['ABOITIZ-LIMA'],
    // Add more as needed
];
$pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
$alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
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
    <title>SDG 10 Tabulation</title>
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
            background: #DD1367;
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
            border: 2px solid #DD1367;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #b30f52;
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
            border-color: #DD1367;
        }
        
        .filter-container select:focus {
            border-color: #DD1367;
            box-shadow: 0 0 0 2px rgba(221, 19, 103, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        

        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(221, 19, 103, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #DD1367;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #DD1367;
            box-shadow: 0 0 0 2px rgba(221, 19, 103, 0.2);
        }
        

        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(221, 19, 103, 0.2);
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
            border: 2px solid #DD1367;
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
            border-top: 5px solid #DD1367;
            pointer-events: none;
        }
        .indicator-table { margin-bottom: 20px; width: 100%; border-collapse: collapse; }
        .indicator-table th, .indicator-table td { border: 1px solid #ddd; padding: 8px; }
        .indicator-table th { background: #f8f9fa; color: #333; }
        .indicator-title {
            background: #DD1367;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(221, 19, 103, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg10-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #DD1367;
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
        .sdg10-back-btn:hover {
            background: #b30f52;
            color: #fff;
            text-decoration: none;
        }
        .sdg10-back-btn i {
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
            background-color: #DD1367;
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
            color: #DD1367;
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
            border-color: #DD1367;
        }
        
        .view-toggle-icon:hover {
            border-color: #DD1367;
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
            background: #DD1367;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #DD1367;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #DD1367;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #DD1367;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #DD1367;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #DD1367;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #DD1367;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #DD1367;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #DD1367;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #DD1367;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(221, 19, 103, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #DD1367;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #DD1367;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #DD1367;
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
            color: #DD1367;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #DD1367;
            background: #f8f9fa;
            color: #DD1367;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 10 Reduced Inequalities</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #DD1367; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                            <option value="MALVAR" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'MALVAR') echo 'selected'; ?>>MALVAR</option>
                            <option value="NASUGBU" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'NASUGBU') echo 'selected'; ?>>NASUGBU</option>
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #DD1367; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #DD1367; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #DD1367; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(221, 19, 103, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.1" style="margin-right: 8px;">
                            <label for="indicator-10.1" style="margin: 0; cursor: pointer; font-weight: 500;">10.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.1.1" style="margin-right: 8px;">
                            <label for="indicator-10.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">10.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.3" style="margin-right: 8px;">
                            <label for="indicator-10.3" style="margin: 0; cursor: pointer; font-weight: 500;">10.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.3.1" style="margin-right: 8px;">
                            <label for="indicator-10.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">10.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.3.2" style="margin-right: 8px;">
                            <label for="indicator-10.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">10.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.4" style="margin-right: 8px;">
                            <label for="indicator-10.4" style="margin: 0; cursor: pointer; font-weight: 500;">10.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.4.1" style="margin-right: 8px;">
                            <label for="indicator-10.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">10.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.4.2" style="margin-right: 8px;">
                            <label for="indicator-10.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">10.4.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.5" style="margin-right: 8px;">
                            <label for="indicator-10.5" style="margin: 0; cursor: pointer; font-weight: 500;">10.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.5.1" style="margin-right: 8px;">
                            <label for="indicator-10.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">10.5.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.5.2" style="margin-right: 8px;">
                            <label for="indicator-10.5.2" style="margin: 0; cursor: pointer; font-weight: 500;">10.5.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.6" style="margin-right: 8px;">
                            <label for="indicator-10.6" style="margin: 0; cursor: pointer; font-weight: 500;">10.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.6.1" style="margin-right: 8px;">
                            <label for="indicator-10.6.1" style="margin: 0; cursor: pointer; font-weight: 500;">10.6.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.6.2" style="margin-right: 8px;">
                            <label for="indicator-10.6.2" style="margin: 0; cursor: pointer; font-weight: 500;">10.6.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.7" style="margin-right: 8px;">
                            <label for="indicator-10.7" style="margin: 0; cursor: pointer; font-weight: 500;">10.7</label>
                    </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.7.1" style="margin-right: 8px;">
                            <label for="indicator-10.7.1" style="margin: 0; cursor: pointer; font-weight: 500;">10.7.1</label>
                </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.7.2" style="margin-right: 8px;">
                            <label for="indicator-10.7.2" style="margin: 0; cursor: pointer; font-weight: 500;">10.7.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8" style="margin-right: 8px;">
                            <label for="indicator-10.8" style="margin: 0; cursor: pointer; font-weight: 500;">10.8</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8.1" style="margin-right: 8px;">
                            <label for="indicator-10.8.1" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8.2" style="margin-right: 8px;">
                            <label for="indicator-10.8.2" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8.3" style="margin-right: 8px;">
                            <label for="indicator-10.8.3" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8.4" style="margin-right: 8px;">
                            <label for="indicator-10.8.4" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.4</label>
                        </div>
                          <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                             <input type="checkbox" id="indicator-10.8.5" style="margin-right: 8px;">
                             <label for="indicator-10.8.5" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.5</label>
                          </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8.6" style="margin-right: 8px;">
                            <label for="indicator-10.8.6" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8.7" style="margin-right: 8px;">
                            <label for="indicator-10.8.7" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.7</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8.8" style="margin-right: 8px;">
                            <label for="indicator-10.8.8" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.8</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-10.8.9" style="margin-right: 8px;">
                            <label for="indicator-10.8.9" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.9</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-10.8.10" style="margin-right: 8px;">
                            <label for="indicator-10.8.10" style="margin: 0; cursor: pointer; font-weight: 500;">10.8.10</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var campusFilter = document.getElementById('campusFilter');
            var yearFilter = document.getElementById('yearFilter');
            var indicatorFilter = document.getElementById('indicatorFilter');
            
            if (campusFilter) {
                campusFilter.addEventListener('change', function() {
                    // Add loading state
                    this.classList.add('loading');
                    const url = new URL(window.location.href);
                    url.searchParams.set('campus', this.value);
                    // Preserve year parameter if it exists
                    if (yearFilter && yearFilter.value) {
                        url.searchParams.set('year', yearFilter.value);
                    }
                    window.location.href = url.toString();
                });
            }
            
            if (yearFilter) {
                yearFilter.addEventListener('change', function() {
                    // Add loading state
                    this.classList.add('loading');
                    const url = new URL(window.location.href);
                    url.searchParams.set('year', this.value);
                    // Preserve campus parameter if it exists
                    if (campusFilter && campusFilter.value) {
                        url.searchParams.set('campus', campusFilter.value);
                    }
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
                        // This is a sub-indicator (e.g., 10.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 10.1)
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
                                
                                // Map sub-indicator titles to their corresponding indicator numbers
                                const titleToIndicatorMap = {
                                    'Student Disability Overview': '10.3.1',
                                    'Types of Disabilities': '10.3.1',
                                    'Employee Disability Overview': '10.3.2',
                                    'IP Students - Numbers': '10.4.1',
                                    'IP Students - Percentages': '10.4.1',
                                    'IP Employees - Numbers': '10.4.2',
                                    'IP Employees - Percentages': '10.4.2',
                                    'LGBTQIA+ Students - Numbers': '10.5.1',
                                    'LGBTQIA+ Students - Percentages': '10.5.1',
                                    'LGBTQIA+ Employees - Numbers': '10.5.2',
                                    'LGBTQIA+ Employees - Percentages': '10.5.2',
                                    'Religious Groups Distribution': '10.6.1',
                                    'Top 3 Religious Affiliations (Student Population)': '10.6.1',
                                    '10.6.2 Proportion of Employees Based on Religion': '10.6.2',
                                    'Proportion of Employees Based on Religion': '10.6.2',
                                    'Religious Groups Distribution (Employee Population)': '10.6.2',
                                    'Top 3 Religious Affiliations (Employee Population)': '10.6.2',
                                    'Refugee Students - Numbers': '10.7.1',
                                    'Refugee Students - Percentages': '10.7.1',
                                    'Refugee Employees - Numbers': '10.7.2',
                                    'Refugee Employees - Percentages': '10.7.2',
                                    'Access to university track underrepresented groups applications': '10.8.2',
                                    'Student Applicants Tracking': '10.8.2',
                                    'Job Applicants Tracking': '10.8.2',
                                    'Student Applicants Tracking - Numbers': '10.8.2',
                                    'Student Applicants Tracking - Percentages': '10.8.2',
                                    'Job Applicants Tracking - Numbers': '10.8.2',
                                    'Job Applicants Tracking - Percentages': '10.8.2'
                                };
                                
                                // Try to extract indicator number from the title
                                let subIndicatorValue = '';
                                
                                // First, try to find the indicator number at the start of the title
                                const titleMatch = subIndicatorTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                                if (titleMatch) {
                                    subIndicatorValue = titleMatch[1];
                                } else {
                                    // If no indicator number at start, look for it anywhere in the title
                                    const anyMatch = subIndicatorTitle.match(/(\d+\.\d+(?:\.\d+)?)/);
                                    if (anyMatch) {
                                        subIndicatorValue = anyMatch[1];
                                    } else {
                                        // If no indicator number found, try to map from title
                                        for (const [title, indicator] of Object.entries(titleToIndicatorMap)) {
                                            if (subIndicatorTitle.includes(title)) {
                                                subIndicatorValue = indicator;
                                                break;
                                            }
                                        }
                                    }
                                }
                                
                                // Additional check for 10.6.2 specifically
                                if (subIndicatorTitle.includes('10.6.2')) {
                                    subIndicatorValue = '10.6.2';
                                }
                                
                                // Special handling for 10.6.2 - check if the title starts with 10.6.2
                                if (!subIndicatorValue && subIndicatorTitle.startsWith('10.6.2')) {
                                    subIndicatorValue = '10.6.2';
                                }
                                

                                
                                // Show sub-indicator only if:
                                // 1. The main indicator is selected (show all its sub-indicators)
                                // 2. This specific sub-indicator is selected (show only this one)
                                if (isMainSelected) {
                                    // If main indicator is selected, show all its sub-indicators
                                    subContainer.style.display = 'block';
                                } else if (subIndicatorValue && selectedValues.includes(subIndicatorValue)) {
                                    // If only this specific sub-indicator is selected, show only this one
                                    subContainer.style.display = 'block';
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
        <h2>Total SDG 10 Points: <span style="color:#DD1367;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- 10.1 Research on reduced inequalities -->
        <div class="main-indicator-container" data-indicator="10.1">
            <div class="main-indicator-title">10.1 Research on reduced inequalities</div>
            
            <div class="sub-indicator-container" data-sub-indicator="10.1.1">
                <div class="sub-indicator-title">
                    10.1.1 Research on Reduced Inequalities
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
                        <td colspan="2">Research on Reduced Inequalities</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of research on reduced inequalities</td>
                        <td><?php echo count($sdg10_research); ?></td>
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
                    <?php if (!empty($sdg10_research)): ?>
                        <?php foreach ($sdg10_research as $research): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($research['title']); ?></td>
                                <td><?php echo htmlspecialchars($research['author']); ?></td>
                                <td><?php echo htmlspecialchars($research['year']); ?></td>
                                <td><?php echo number_format((float)$research['citations'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No research data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>


        <!-- 10.3 Proportion of students and employees with disabilities -->
        <div class="main-indicator-container" data-indicator="10.3">
            <div class="main-indicator-title">10.3 Proportion of students and employees with disabilities</div>
            
            <!-- 10.3.1 – Proportion of Students with Disabilities -->
            <div class="sub-indicator-container" data-sub-indicator="10.3.1">
                <div class="sub-indicator-title">
                    10.3.1 Proportion of Students with Disabilities
                </div>
                
                <!-- ================== 10.3.1.1 Student Disability Overview ================== -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Student Disability Overview
                    </div>
                    
                    <!-- 10.3.1.1.1 Student Disability Overview - Numbers -->
                    <div class="sub-indicator-container" data-sub-indicator="10.3.1.1.1">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Student Disability Overview - Numbers</h4>
                            <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                    <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                    <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                                <td colspan="2">Student Disability Overview - Number of Students</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Number of Students</th>
                    </tr>
                    <tr>
                        <td>Total number of PWD students</td>
                        <td><?php echo (int)$students_total_with_disabilities; ?></td>
                    </tr>
                    <tr>
                        <td>With PWD ID</td>
                        <td><?php echo (int)$students_total_pwd_students_with_id; ?></td>
                            </tr>
                        </table>
                    </div>

                    <!-- 10.3.1.1.2 Student Disability Overview - Percentages -->
                    <div class="sub-indicator-container" data-sub-indicator="10.3.1.1.2">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Student Disability Overview - Percentages</h4>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <div class="view-toggle-icons">
                                    <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                        <div class="grid-icon"></div>
                                    </div>
                                    <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                                <td colspan="2">Student Disability Overview - Percentages</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <th>Percentage</th>
                            </tr>
                            <tr>
                                <td>Total number of PWD students</td>
                                <td><?php echo number_format((float)$students_percentage_pwds, 2); ?>% of students</td>
                            </tr>
                            <tr>
                                <td>With PWD ID</td>
                        <td><?php echo number_format((float)$students_percentage_pwds_with_id, 2); ?>% of PWD students</td>
                    </tr>
                </table>
                    </div>
                </div>

                <!-- ================== 10.3.1.2 Types of Disabilities ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.3.1.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Types of Disabilities</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                        <td colspan="2">Types of Disabilities Among Students</td>
                    </tr>
                    <tr>
                        <th>Type of Disability</th>
                        <th>Number of Students</th>
                    </tr>
                    <tr>
                        <td>Psychosocial disability (e.g., anxiety, depression)</td>
                        <td><?php echo (int)$students_psychosocial_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Disability caused by chronic illness</td>
                        <td><?php echo (int)$students_chronic_illness_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Learning disability</td>
                        <td><?php echo (int)$students_learning_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Visual disability</td>
                        <td><?php echo (int)$students_visual_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Orthopedic/Locomotor disability</td>
                        <td><?php echo (int)$students_orthopedic_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Communication disability</td>
                        <td><?php echo (int)$students_communication_disability; ?></td>
                    </tr>
                </table>
                </div>
            </div>

            <!-- 10.3.2 – Proportion of Employees with Disabilities -->
            <div class="sub-indicator-container" data-sub-indicator="10.3.2">
                <div class="sub-indicator-title">
                    10.3.2 Proportion of Employees with Disabilities
                </div>
                
                <!-- ================== 10.3.2.1 Employee Disability Overview ================== -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Employee Disability Overview
                    </div>
                    
                    <!-- 10.3.2.1.1 Employee Disability Overview - Numbers -->
                    <div class="sub-indicator-container" data-sub-indicator="10.3.2.1.1">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Employee Disability Overview - Numbers</h4>
                            <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                    <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                    <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                                <td colspan="2">Employee Disability Overview - Numbers</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Number of Employees</th>
                    </tr>
                    <tr>
                        <td>Total number of PWD employees</td>
                        <td><?php echo (int)$employees_total_with_disabilities; ?></td>
                    </tr>
                    <tr>
                        <td>With PWD ID</td>
                        <td><?php echo (int)$employees_total_pwd_employees_with_id; ?></td>
                            </tr>
                        </table>
                    </div>

                    <!-- 10.3.2.1.2 Employee Disability Overview - Percentages -->
                    <div class="sub-indicator-container" data-sub-indicator="10.3.2.1.2">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Employee Disability Overview - Percentages</h4>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <div class="view-toggle-icons">
                                    <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                        <div class="grid-icon"></div>
                                    </div>
                                    <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                                <td colspan="2">Employee Disability Overview - Percentages</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <th>Percentage</th>
                            </tr>
                            <tr>
                                <td>Total number of PWD employees</td>
                                <td><?php echo number_format((float)$employees_percentage_pwds, 2); ?>% of employees</td>
                            </tr>
                            <tr>
                                <td>With PWD ID</td>
                        <td><?php echo number_format((float)$employees_percentage_pwd_employees_with_id, 2); ?>% of PWD employees</td>
                    </tr>
                </table>
                    </div>
                </div>

                <!-- ================== 10.3.2.2 Types of Disabilities ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.3.2.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Types of Disabilities</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                        <td colspan="2">Types of Disabilities Among Employees</td>
                    </tr>
                    <tr>
                        <th>Type of Disability</th>
                        <th>Number of Employees</th>
                    </tr>
                    <tr>
                        <td>Psychiatric disorder</td>
                        <td><?php echo (int)$employees_psychiatric_disorder; ?></td>
                    </tr>
                    <tr>
                        <td>Disability caused by chronic illness</td>
                        <td><?php echo (int)$employees_chronic_illness_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Learning disability</td>
                        <td><?php echo (int)$employees_learning_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Visual disability</td>
                        <td><?php echo (int)$employees_visual_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Orthopedic/Locomotor disability</td>
                        <td><?php echo (int)$employees_orthopedic_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Communication disability</td>
                        <td><?php echo (int)$employees_communication_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Congenital</td>
                        <td><?php echo (int)$employees_congenital_disability; ?></td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <!-- 10.4 Proportion of students and employees who belong to Indigenous Peoples (IPs) group -->
        <div class="main-indicator-container" data-indicator="10.4">
            <div class="main-indicator-title">10.4 Proportion of students and employees who belong to Indigenous Peoples (IPs) group</div>
            
            <div class="sub-indicator-container" data-sub-indicator="10.4.1">
                <div class="sub-indicator-title">
                    10.4.1 Proportion of Students Who Belong to Indigenous Peoples (IPs)
                </div>
                
                <!-- 10.4.1.1 IP Students - Numbers -->
                <div class="sub-indicator-container" data-sub-indicator="10.4.1.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">IP Students - Numbers</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="4">IP Students - Numbers</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>IP Students</td>
                        <td><?php echo (int)$ip_students_male; ?></td>
                        <td><?php echo (int)$ip_students_female; ?></td>
                        <td><?php echo (int)$ip_students_total; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 10.4.1.2 IP Students - Percentages -->
                <div class="sub-indicator-container" data-sub-indicator="10.4.1.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">IP Students - Percentages</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="2">IP Students - Percentages</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Percentage of Total Student Population</th>
                        </tr>
                        <tr>
                            <td>IP Students</td>
                        <td><?php echo number_format((float)$ip_students_percentage, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.4.2">
                <div class="sub-indicator-title">
                    10.4.2 Proportion of Employees Who Belong to Indigenous Peoples (IPs)
                </div>
                
                <!-- 10.4.2.1 IP Employees - Numbers -->
                <div class="sub-indicator-container" data-sub-indicator="10.4.2.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">IP Employees - Numbers</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="4">IP Employees - Numbers</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>IP Employees</td>
                        <td><?php echo (int)$ip_employees_male; ?></td>
                        <td><?php echo (int)$ip_employees_female; ?></td>
                        <td><?php echo (int)$ip_employees_total; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 10.4.2.2 IP Employees - Percentages -->
                <div class="sub-indicator-container" data-sub-indicator="10.4.2.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">IP Employees - Percentages</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="2">IP Employees - Percentages</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Percentage of Total Employee Population</th>
                        </tr>
                        <tr>
                            <td>IP Employees</td>
                        <td><?php echo number_format((float)$ip_employees_percentage, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <!-- 10.5 Proportion of students and employees who are member of LGBTQIA+ group -->
        <div class="main-indicator-container" data-indicator="10.5">
            <div class="main-indicator-title">10.5 Proportion of students and employees who are member of LGBTQIA+ group</div>
            
            <div class="sub-indicator-container" data-sub-indicator="10.5.1">
                <div class="sub-indicator-title">
                    10.5.1 Proportion of Students Who Are Members of the LGBTQIA+ Group
                </div>
                
                <!-- 10.5.1.1 LGBTQIA+ Students - Numbers -->
                <div class="sub-indicator-container" data-sub-indicator="10.5.1.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">LGBTQIA+ Students - Numbers</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="2">LGBTQIA+ Students - Numbers</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>LGBTQIA+ Students</td>
                        <td><?php echo (int)$lgbtqia_students_total; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 10.5.1.2 LGBTQIA+ Students - Percentages -->
                <div class="sub-indicator-container" data-sub-indicator="10.5.1.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">LGBTQIA+ Students - Percentages</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="2">LGBTQIA+ Students - Percentages</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Percentage of Total Student Population</th>
                        </tr>
                        <tr>
                            <td>LGBTQIA+ Students</td>
                        <td><?php echo number_format((float)$lgbtqia_students_percentage, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.5.2">
                <div class="sub-indicator-title">
                    10.5.2 Proportion of Employees Who Are Members of the LGBTQIA+ Group
                </div>
                
                <!-- 10.5.2.1 LGBTQIA+ Employees - Numbers -->
                <div class="sub-indicator-container" data-sub-indicator="10.5.2.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">LGBTQIA+ Employees - Numbers</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="2">LGBTQIA+ Employees - Numbers</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>LGBTQIA+ Employees</td>
                        <td><?php echo (int)$lgbtqia_employees_total; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 10.5.2.2 LGBTQIA+ Employees - Percentages -->
                <div class="sub-indicator-container" data-sub-indicator="10.5.2.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">LGBTQIA+ Employees - Percentages</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="2">LGBTQIA+ Employees - Percentages</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Percentage of Total Employee Population</th>
                        </tr>
                        <tr>
                            <td>LGBTQIA+ Employees</td>
                        <td><?php echo number_format((float)$lgbtqia_employees_percentage, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <!-- 10.6 Proportion of students and employees based on religion -->
        <div class="main-indicator-container" data-indicator="10.6">
            <div class="main-indicator-title">10.6 Proportion of students and employees based on religion</div>
            
            <div class="sub-indicator-container" data-sub-indicator="10.6.1">
                <div class="sub-indicator-title">
                    10.6.1 Proportion of Students Based on Religion
                </div>
                
                <!-- ================== 10.6.1.1 Religious Groups Distribution ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.6.1.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Religious Groups Distribution (Student Population)</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                                    </div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" data-indicator="10.6.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="10.6.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                            <td colspan="4">Religious Groups Distribution</td>
                    </tr>
                    <tr>
                        <th>Religious Group</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Aglipayan</td>
                        <td><?php echo (int)$stud_aglipayan_male; ?></td>
                        <td><?php echo (int)$stud_aglipayan_female; ?></td>
                        <td><?php echo (int)$stud_aglipayan; ?></td>
                    </tr>
                    <tr>
                        <td>Born Again</td>
                        <td><?php echo (int)$stud_born_again_male; ?></td>
                        <td><?php echo (int)$stud_born_again_female; ?></td>
                        <td><?php echo (int)$stud_born_again; ?></td>
                    </tr>
                    <tr>
                        <td>Buddhism</td>
                        <td><?php echo (int)$stud_buddhism_male; ?></td>
                        <td><?php echo (int)$stud_buddhism_female; ?></td>
                        <td><?php echo (int)$stud_buddhism; ?></td>
                    </tr>
                    <tr>
                        <td>Hinduism</td>
                        <td><?php echo (int)$stud_hinduism_male; ?></td>
                        <td><?php echo (int)$stud_hinduism_female; ?></td>
                        <td><?php echo (int)$stud_hinduism; ?></td>
                    </tr>
                    <tr>
                        <td>Iglesia ni Cristo</td>
                        <td><?php echo (int)$stud_iglesia_ni_cristo_male; ?></td>
                        <td><?php echo (int)$stud_iglesia_ni_cristo_female; ?></td>
                        <td><?php echo (int)$stud_iglesia_ni_cristo; ?></td>
                    </tr>
                    <tr>
                        <td>Islam</td>
                        <td><?php echo (int)$stud_islam_male; ?></td>
                        <td><?php echo (int)$stud_islam_female; ?></td>
                        <td><?php echo (int)$stud_islam; ?></td>
                    </tr>
                    <tr>
                        <td>Jehovah's Witnesses</td>
                        <td><?php echo (int)$stud_jehovahs_witnesses_male; ?></td>
                        <td><?php echo (int)$stud_jehovahs_witnesses_female; ?></td>
                        <td><?php echo (int)$stud_jehovahs_witnesses; ?></td>
                    </tr>
                    <tr>
                        <td>Latter-Day Saints</td>
                        <td><?php echo (int)$stud_latter_day_saints_male; ?></td>
                        <td><?php echo (int)$stud_latter_day_saints_female; ?></td>
                        <td><?php echo (int)$stud_latter_day_saints; ?></td>
                    </tr>
                    <tr>
                        <td>Protestant</td>
                        <td><?php echo (int)$stud_protestant_male; ?></td>
                        <td><?php echo (int)$stud_protestant_female; ?></td>
                        <td><?php echo (int)$stud_protestant; ?></td>
                    </tr>
                    <tr>
                        <td>Roman Catholic</td>
                        <td><?php echo (int)$stud_roman_catholic_male; ?></td>
                        <td><?php echo (int)$stud_roman_catholic_female; ?></td>
                        <td><?php echo (int)$stud_roman_catholic; ?></td>
                    </tr>
                    <tr>
                        <td>Seventh-day Adventists</td>
                        <td><?php echo (int)$stud_seventh_day_adventists_male; ?></td>
                        <td><?php echo (int)$stud_seventh_day_adventists_female; ?></td>
                        <td><?php echo (int)$stud_seventh_day_adventists; ?></td>
                    </tr>
                    <tr>
                        <td>Others</td>
                        <td><?php echo (int)$stud_others_male; ?></td>
                        <td><?php echo (int)$stud_others_female; ?></td>
                        <td><?php echo (int)$stud_others; ?></td>
                    </tr>
                </table>
                </div>

                <!-- ================== 10.6.1.2 Top 3 Religious Affiliations ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.6.1.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Top 3 Religious Affiliations (Student Population)</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                    <div class="chart-icon">
                                        <div class="bar3"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" data-indicator="10.6.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="10.6.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Top 3 Religious Affiliations (Student Population)</td>
                    </tr>
                    <tr>
                        <th>Religion</th>
                        <th>Percentage</th>
                    </tr>
                    <tr>
                        <td>1. <?php echo htmlspecialchars($stud_first_religion); ?></td>
                        <td><?php echo number_format((float)$stud_percent_first, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>2. <?php echo htmlspecialchars($stud_second_religion); ?></td>
                        <td><?php echo number_format((float)$stud_percent_second, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>3. <?php echo htmlspecialchars($stud_third_religion); ?></td>
                        <td><?php echo number_format((float)$stud_percent_third, 2); ?>%</td>
                    </tr>
                </table>
                </div>

                <!-- ================== 10.6.1.3 Not Affiliated (No Religion) - Total Numbers ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.6.1.3">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Not Affiliated (No Religion) - Total Numbers</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                    <div class="chart-icon">
                                        <div class="bar3"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" data-indicator="10.6.1.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="10.6.1.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Not Affiliated (No Religion) - Total Numbers</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Total number of students who are not affiliated with any religious denomination</td>
                            <td><?php echo (int)$stud_total_no_religion; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 10.6.1.4 Not Affiliated (No Religion) - Percentage ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.6.1.4">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Not Affiliated (No Religion) - Percentage</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                    <div class="chart-icon">
                                        <div class="bar3"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" data-indicator="10.6.1.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="10.6.1.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Not Affiliated (No Religion) - Percentage</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Percentage</th>
                        </tr>
                        <tr>
                            <td>Percentage of students who are not affiliated with any religious denomination</td>
                            <td><?php echo number_format((float)$stud_percent_no_religion, 2); ?>%</td>
                        </tr>
                    </table>
                </div>

            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.6.2">
                <div class="sub-indicator-title">
                    10.6.2 Proportion of Employees Based on Religion
                </div>
                
                <!-- ================== 10.6.2.1 Religious Groups Distribution ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.6.2.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Religious Groups Distribution (Employee Population)</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
                            <div class="chart-icon">
                                <div class="bar3"></div>
                                    </div>
                            </div>
                        </div>
                        <div class="export-buttons">
                            <button class="export-btn export-csv" data-indicator="10.6.2.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="10.6.2.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                            <td colspan="4">Religious Groups Distribution</td>
                    </tr>
                    <tr>
                        <th>Religious Group</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Aglipayan</td>
                        <td><?php echo (int)$emp_aglipayan_male; ?></td>
                        <td><?php echo (int)$emp_aglipayan_female; ?></td>
                        <td><?php echo (int)$emp_aglipayan; ?></td>
                    </tr>
                    <tr>
                        <td>Born Again</td>
                        <td><?php echo (int)$emp_born_again_male; ?></td>
                        <td><?php echo (int)$emp_born_again_female; ?></td>
                        <td><?php echo (int)$emp_born_again; ?></td>
                    </tr>
                    <tr>
                        <td>Buddhism</td>
                        <td><?php echo (int)$emp_buddhism_male; ?></td>
                        <td><?php echo (int)$emp_buddhism_female; ?></td>
                        <td><?php echo (int)$emp_buddhism; ?></td>
                    </tr>
                    <tr>
                        <td>Hinduism</td>
                        <td><?php echo (int)$emp_hinduism_male; ?></td>
                        <td><?php echo (int)$emp_hinduism_female; ?></td>
                        <td><?php echo (int)$emp_hinduism; ?></td>
                    </tr>
                    <tr>
                        <td>Iglesia ni Cristo</td>
                        <td><?php echo (int)$emp_iglesia_ni_cristo_male; ?></td>
                        <td><?php echo (int)$emp_iglesia_ni_cristo_female; ?></td>
                        <td><?php echo (int)$emp_iglesia_ni_cristo; ?></td>
                    </tr>
                    <tr>
                        <td>Islam</td>
                        <td><?php echo (int)$emp_islam_male; ?></td>
                        <td><?php echo (int)$emp_islam_female; ?></td>
                        <td><?php echo (int)$emp_islam; ?></td>
                    </tr>
                    <tr>
                        <td>Jehovah's Witnesses</td>
                        <td><?php echo (int)$emp_jehovahs_witnesses_male; ?></td>
                        <td><?php echo (int)$emp_jehovahs_witnesses_female; ?></td>
                        <td><?php echo (int)$emp_jehovahs_witnesses; ?></td>
                    </tr>
                    <tr>
                        <td>Latter-Day Saints</td>
                        <td><?php echo (int)$emp_latter_day_saints_male; ?></td>
                        <td><?php echo (int)$emp_latter_day_saints_female; ?></td>
                        <td><?php echo (int)$emp_latter_day_saints; ?></td>
                    </tr>
                    <tr>
                        <td>Protestant</td>
                        <td><?php echo (int)$emp_protestant_male; ?></td>
                        <td><?php echo (int)$emp_protestant_female; ?></td>
                        <td><?php echo (int)$emp_protestant; ?></td>
                    </tr>
                    <tr>
                        <td>Roman Catholic</td>
                        <td><?php echo (int)$emp_roman_catholic_male; ?></td>
                        <td><?php echo (int)$emp_roman_catholic_female; ?></td>
                        <td><?php echo (int)$emp_roman_catholic; ?></td>
                    </tr>
                    <tr>
                        <td>Seventh-day Adventists</td>
                        <td><?php echo (int)$emp_seventh_day_adventists_male; ?></td>
                        <td><?php echo (int)$emp_seventh_day_adventists_female; ?></td>
                        <td><?php echo (int)$emp_seventh_day_adventists; ?></td>
                    </tr>
                    <tr>
                        <td>Others</td>
                        <td><?php echo (int)$emp_others_male; ?></td>
                        <td><?php echo (int)$emp_others_female; ?></td>
                        <td><?php echo (int)$emp_others; ?></td>
                    </tr>
                </table>
                </div>

                <!-- ================== 10.6.2.2 Top 3 Religious Affiliations ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.6.2.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Top 3 Religious Affiliations (Employee Population)</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                    <div class="chart-icon">
                                        <div class="bar3"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" data-indicator="10.6.2.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="10.6.2.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Top 3 Religious Affiliations (Employee Population)</td>
                    </tr>
                    <tr>
                        <th>Religion</th>
                        <th>Percentage</th>
                    </tr>
                    <tr>
                        <td>1. <?php echo htmlspecialchars($emp_first_religion); ?></td>
                        <td><?php echo number_format((float)$emp_percent_first, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>2. <?php echo htmlspecialchars($emp_second_religion); ?></td>
                        <td><?php echo number_format((float)$emp_percent_second, 2); ?>%</td>
                    </tr>
                    <tr>
                        <td>3. <?php echo htmlspecialchars($emp_third_religion); ?></td>
                        <td><?php echo number_format((float)$emp_percent_third, 2); ?>%</td>
                    </tr>
                </table>
                </div>

                <!-- ================== 10.6.2.3 Not Affiliated (No Religion) - Total Numbers ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.6.2.3">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Not Affiliated (No Religion) - Total Numbers</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                    <div class="chart-icon">
                                        <div class="bar3"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" data-indicator="10.6.2.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="10.6.2.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Not Affiliated (No Religion) - Total Numbers</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Total number of employees who are not affiliated with any religious denomination</td>
                            <td><?php echo (int)$emp_total_no_religion; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 10.6.2.4 Not Affiliated (No Religion) - Percentage ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.6.2.4">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Not Affiliated (No Religion) - Percentage</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
                                    <div class="chart-icon">
                                        <div class="bar3"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="export-buttons">
                                <button class="export-btn export-csv" data-indicator="10.6.2.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="10.6.2.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Not Affiliated (No Religion) - Percentage</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Percentage</th>
                        </tr>
                        <tr>
                            <td>Percentage of employees who are not affiliated with any religious denomination</td>
                            <td><?php echo number_format((float)$emp_percent_no_religion, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- 10.7 Proportion of refugee students and employees -->
        <div class="main-indicator-container" data-indicator="10.7">
            <div class="main-indicator-title">10.7 Proportion of refugee students and employees</div>
            
            <div class="sub-indicator-container" data-sub-indicator="10.7.1">
                <div class="sub-indicator-title">
                    10.7.1 Proportion of Refugee Students
                </div>
                
                <!-- 10.7.1.1 Refugee Students - Numbers -->
                <div class="sub-indicator-container" data-sub-indicator="10.7.1.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Refugee Students - Numbers</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="4">Refugee Students - Numbers</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Refugee Students</td>
                        <td><?php echo (int)$male_students; ?></td>
                        <td><?php echo (int)$female_students; ?></td>
                        <td><?php echo (int)$total_refugee_students; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 10.7.1.2 Refugee Students - Percentages -->
                <div class="sub-indicator-container" data-sub-indicator="10.7.1.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Refugee Students - Percentages</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="2">Refugee Students - Percentages</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Percentage of Total Student Population</th>
                        </tr>
                        <tr>
                            <td>Refugee Students</td>
                        <td><?php echo number_format((float)$percentage_stud_refugees, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.7.2">
                <div class="sub-indicator-title">
                    10.7.2 Proportion of Refugee Employees
                </div>
                
                <!-- 10.7.2.1 Refugee Employees - Numbers -->
                <div class="sub-indicator-container" data-sub-indicator="10.7.2.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Refugee Employees - Numbers</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="4">Refugee Employees - Numbers</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Refugee Employees</td>
                        <td><?php echo (int)$male_employees; ?></td>
                        <td><?php echo (int)$female_employees; ?></td>
                        <td><?php echo (int)$total_refugee_employees; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 10.7.2.2 Refugee Employees - Percentages -->
                <div class="sub-indicator-container" data-sub-indicator="10.7.2.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Refugee Employees - Percentages</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div class="view-toggle-icons">
                                <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                    <div class="grid-icon"></div>
                                </div>
                                <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                            <td colspan="2">Refugee Employees - Percentages</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Percentage of Total Employee Population</th>
                        </tr>
                        <tr>
                            <td>Refugee Employees</td>
                        <td><?php echo number_format((float)$percentage_refugees, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <!-- 10.8 Measures against discrimination on students and employees -->
        <div class="main-indicator-container" data-indicator="10.8">
            <div class="main-indicator-title">10.8 Measures against discrimination on students and employees</div>
            
            <div class="sub-indicator-container" data-sub-indicator="10.8.1">
                <div class="sub-indicator-title">
                    10.8.1 Non-discriminatory Admissions Policy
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
                        <td colspan="2">Non-discriminatory Admissions Policy</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Total number of non-discriminatory admission policy</td>
                        <td><?php echo (int)$total_policy1; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppa1; ?></td>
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
                    <?php if (!empty($sdg10_ppa1_details)): ?>
                        <?php foreach ($sdg10_ppa1_details as $ppa): ?>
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
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.8.2">
                <div class="sub-indicator-title">
                    10.8.2 Access to university track underrepresented groups applications
                </div>
                
                <!-- ================== 10.8.2.1 Student Applicants Tracking ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.8.2.1">
                    <div class="sub-indicator-title">
                        Student Applicants Tracking
                    </div>
                    
                    <!-- 10.8.2.1.1 Student Applicants Tracking - Numbers -->
                    <div class="sub-indicator-container" data-sub-indicator="10.8.2.1.1">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Student Applicants Tracking - Numbers</h4>
                            <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle-icons">
                                    <div class="view-toggle-icon active" data-view="grid" title="Table View">
                            <div class="grid-icon"></div>
                        </div>
                                    <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                                <td colspan="4">Student Applicants Tracking - Numbers</td>
                    </tr>
                    <tr>
                        <th>Underrepresented Group</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total Applicants</th>
                    </tr>
                    <tr>
                        <td>Low-income families</td>
                        <td><?php echo (int)$total_low_income_male; ?></td>
                        <td><?php echo (int)$total_low_income_female; ?></td>
                        <td><?php echo (int)$total_low_income; ?></td>
                    </tr>
                    <tr>
                        <td>LGBTQIA+ group</td>
                        <td><?php echo (int)$total_lgbtqia_male; ?></td>
                        <td><?php echo (int)$total_lgbtqia_female; ?></td>
                        <td><?php echo (int)$total_lgbtqia; ?></td>
                    </tr>
                    <tr>
                        <td>Refugees</td>
                        <td><?php echo (int)$total_male_refugee; ?></td>
                        <td><?php echo (int)$total_female_refugee; ?></td>
                        <td><?php echo (int)$total_refugee; ?></td>
                    </tr>
                    <tr>
                        <td>Disabled students</td>
                        <td><?php echo (int)$total_male_disability; ?></td>
                        <td><?php echo (int)$total_female_disability; ?></td>
                        <td><?php echo (int)$total_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Child of solo parent</td>
                        <td><?php echo (int)$total_male_solo_parent; ?></td>
                        <td><?php echo (int)$total_female_solo_parent; ?></td>
                        <td><?php echo (int)$total_solo_parent; ?></td>
                    </tr>
                    <tr>
                        <td>Member of Indigenous Peoples (IPs)</td>
                        <td><?php echo (int)$total_male_indigenous; ?></td>
                        <td><?php echo (int)$total_female_indigenous; ?></td>
                        <td><?php echo (int)$total_indigenous; ?></td>
                            </tr>
                        </table>
                    </div>

                    <!-- 10.8.2.1.2 Student Applicants Tracking - Percentages -->
                    <div class="sub-indicator-container" data-sub-indicator="10.8.2.1.2">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Student Applicants Tracking - Percentages</h4>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <div class="view-toggle-icons">
                                    <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                        <div class="grid-icon"></div>
                                    </div>
                                    <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                                <td colspan="2">Student Applicants Tracking - Percentages</td>
                            </tr>
                            <tr>
                                <th>Underrepresented Group</th>
                                <th>Percentage</th>
                            </tr>
                            <tr>
                                <td>Low-income families</td>
                                <td><?php echo number_format((float)$avg_percent_low_income, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>LGBTQIA+ group</td>
                                <td><?php echo number_format((float)$avg_percent_lgbtqia, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Refugees</td>
                                <td><?php echo number_format((float)$avg_percent_refugee, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Disabled students</td>
                                <td><?php echo number_format((float)$avg_percent_disabled, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Child of solo parent</td>
                                <td><?php echo number_format((float)$avg_percent_child_solo_parent, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Member of Indigenous Peoples (IPs)</td>
                        <td><?php echo number_format((float)$avg_percent_ips, 2); ?>%</td>
                    </tr>
                </table>
                    </div>
                </div>

                <!-- ================== 10.8.2.2 Job Applicants Tracking ================== -->
                <div class="sub-indicator-container" data-sub-indicator="10.8.2.2">
                    <div class="sub-indicator-title">
                        Job Applicants Tracking
                    </div>
                    
                    <!-- 10.8.2.2.1 Job Applicants Tracking - Numbers -->
                    <div class="sub-indicator-container" data-sub-indicator="10.8.2.2.1">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Job Applicants Tracking - Numbers</h4>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <div class="view-toggle-icons">
                                    <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                        <div class="grid-icon"></div>
                                    </div>
                                    <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                                <td colspan="4">Job Applicants Tracking - Numbers</td>
                    </tr>
                    <tr>
                        <th>Underrepresented Group</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total Applicants</th>
                    </tr>
                    <tr>
                        <td>Low-income families</td>
                        <td><?php echo (int)$total_job_low_income_male; ?></td>
                        <td><?php echo (int)$total_job_low_income_female; ?></td>
                        <td><?php echo (int)$total_job_low_income; ?></td>
                    </tr>
                    <tr>
                        <td>LGBTQIA+ group</td>
                        <td><?php echo (int)$total_job_lgbtqia_male; ?></td>
                        <td><?php echo (int)$total_job_lgbtqia_female; ?></td>
                        <td><?php echo (int)$total_job_lgbtqia; ?></td>
                    </tr>
                    <tr>
                        <td>Refugees</td>
                        <td><?php echo (int)$total_job_male_refugee; ?></td>
                        <td><?php echo (int)$total_job_female_refugee; ?></td>
                        <td><?php echo (int)$total_job_refugee; ?></td>
                    </tr>
                    <tr>
                        <td>Disabled individuals</td>
                        <td><?php echo (int)$total_job_male_disability; ?></td>
                        <td><?php echo (int)$total_job_female_disability; ?></td>
                        <td><?php echo (int)$total_job_disability; ?></td>
                    </tr>
                    <tr>
                        <td>Solo parents</td>
                        <td><?php echo (int)$total_job_male_solo_parent; ?></td>
                        <td><?php echo (int)$total_job_female_solo_parent; ?></td>
                        <td><?php echo (int)$total_job_solo_parent; ?></td>
                    </tr>
                    <tr>
                        <td>Member of Indigenous Peoples (IPs)</td>
                        <td><?php echo (int)$total_job_male_indigenous; ?></td>
                        <td><?php echo (int)$total_job_female_indigenous; ?></td>
                        <td><?php echo (int)$total_job_indigenous; ?></td>
                            </tr>
                        </table>
                    </div>

                    <!-- 10.8.2.2.2 Job Applicants Tracking - Percentages -->
                    <div class="sub-indicator-container" data-sub-indicator="10.8.2.2.2">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #DD1367;">Job Applicants Tracking - Percentages</h4>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <div class="view-toggle-icons">
                                    <div class="view-toggle-icon active" data-view="grid" title="Table View">
                                        <div class="grid-icon"></div>
                                    </div>
                                    <div class="view-toggle-icon" data-view="chart" title="Chart View">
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
                                <td colspan="2">Job Applicants Tracking - Percentages</td>
                            </tr>
                            <tr>
                                <th>Underrepresented Group</th>
                                <th>Percentage</th>
                            </tr>
                            <tr>
                                <td>Low-income families</td>
                                <td><?php echo number_format((float)$avg_job_percent_low_income, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>LGBTQIA+ group</td>
                                <td><?php echo number_format((float)$avg_job_percent_lgbtqia, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Refugees</td>
                                <td><?php echo number_format((float)$avg_job_percent_refugee, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Disabled individuals</td>
                                <td><?php echo number_format((float)$avg_job_percent_disabled, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Solo parents</td>
                                <td><?php echo number_format((float)$avg_job_percent_child_solo_parent, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Member of Indigenous Peoples (IPs)</td>
                        <td><?php echo number_format((float)$avg_job_percent_ips, 2); ?>%</td>
                    </tr>
                </table>
                    </div>
                </div>
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.8.3">
                <div class="sub-indicator-title">
                    10.8.3 Access to University Underrepresented Groups Recruit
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
                        <td colspan="2">Access to University Underrepresented Groups Recruit</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Total number of recruitment programs for student and staff underrepresented groups</td>
                        <td><?php echo (int)$total_rec_program; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Recruitment Program Details</td>
                    </tr>
                    <tr>
                        <th>Title of Recruitment Program</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg10_ppa2_details)): ?>
                        <?php foreach ($sdg10_ppa2_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No recruitment program data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.8.4">
                <div class="sub-indicator-title">
                    10.8.4 Anti-Discrimination Policies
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
                        <td colspan="2">Anti-Discrimination Policies</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance to the policy</td>
                        <td><?php echo (int)$total_ppa_ppa3; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Policy-Aligned PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg10_ppa3_details)): ?>
                        <?php foreach ($sdg10_ppa3_details as $ppa): ?>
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
             </div>

             <div class="sub-indicator-container" data-sub-indicator="10.8.5">
                 <div class="sub-indicator-title">
                     10.8.5 Campus diversity officer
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
                             <button class="export-btn export-csv" data-indicator="10.8.5" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                             <button class="export-btn export-excel" data-indicator="10.8.5" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                         </div>
                     </div>
                 </div>
                 
                 <table class="indicator-table">
                     <tr class="highlight-row">
                         <td colspan="2">Campus diversity officer</td>
                     </tr>
                     <tr>
                         <th>Description</th>
                         <th>Response</th>
                     </tr>
                     <tr>
                         <td>Existence of committee and/or offices</td>
                         <td><?php echo htmlspecialchars($committee_existence); ?></td>
                     </tr>
                 </table>
             </div>
  
              <div class="sub-indicator-container" data-sub-indicator="10.8.6">
                <div class="sub-indicator-title">
                    10.8.6 Support for Underrepresented Groups (exclude PWDs)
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
                        <td colspan="2">Support for Underrepresented Groups (exclude PWDs)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of implemented PPAs to support underrepresented groups</td>
                        <td><?php echo (int)$total_ppas_support_underrepresented_groups; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">PPAs Implemented</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg10_ppa4_details)): ?>
                        <?php foreach ($sdg10_ppa4_details as $ppa): ?>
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
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.8.7">
                <div class="sub-indicator-title">
                    10.8.7 Accessible Facilities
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
                        <td colspan="2">Accessible Facilities</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of facilities available in the campus for PWDs</td>
                        <td><?php echo (int)$total_facility_count; ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.8.8">
                <div class="sub-indicator-title">
                    10.8.8 Disability Support Services for Students and Employees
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
                        <td colspan="2">Disability Support Services for Students and Employees</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of support services for PWDs</td>
                        <td><?php echo (int)$total_services_ppa5; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Support Services Implemented</td>
                    </tr>
                    <tr>
                        <th>Title of the Support Service</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>

                    <?php if (!empty($sdg10_ppa5_details)): ?>
                        <?php foreach ($sdg10_ppa5_details as $service): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($service['title']); ?></td>
                                <td><?php echo htmlspecialchars($service['description']); ?></td>
                                <td><?php echo htmlspecialchars($service['cost']); ?></td>
                                <td><?php echo htmlspecialchars($service['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No support service data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.8.9">
                <div class="sub-indicator-title">
                    10.8.9 Disability Access Scheme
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
                        <td colspan="2">Disability Access Scheme</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of access schemes for PWDs</td>
                        <td><?php echo (int)$total_access_ppa6; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Access Schemes Implemented</td>
                    </tr>
                    <tr>
                        <th>Title of the Access Scheme</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>

                    <?php if (!empty($sdg10_ppa6_details)): ?>
                        <?php foreach ($sdg10_ppa6_details as $scheme): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($scheme['title']); ?></td>
                                <td><?php echo htmlspecialchars($scheme['description']); ?></td>
                                <td><?php echo htmlspecialchars($scheme['cost']); ?></td>
                                <td><?php echo htmlspecialchars($scheme['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No access scheme data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container" data-sub-indicator="10.8.10">
                <div class="sub-indicator-title">
                    10.8.10 Disability Accommodation Policy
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
                        <td colspan="2">Disability Accommodation Policy</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of disability accommodation policy (e.g., OUP Memo)</td>
                        <td><?php echo (int)$total_accommodation_ppa7; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance to the policy</td>
                        <td><?php echo (int)$total_ppa_ppa7; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">PPAs Implemented</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>

                    <?php if (!empty($sdg10_ppa7_details)): ?>
                        <?php foreach ($sdg10_ppa7_details as $ppa): ?>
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
            </div>
        </div>
    </div>

    <a href="../tabulation.php" class="sdg10-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var campusFilter = document.getElementById('campusFilter');
            var yearFilter = document.getElementById('yearFilter');
            
            if (campusFilter) {
                campusFilter.addEventListener('change', function() {
                    const url = new URL(window.location.href);
                    url.searchParams.set('campus', this.value);
                    // Preserve year parameter if it exists
                    if (yearFilter && yearFilter.value) {
                        url.searchParams.set('year', yearFilter.value);
                    }
                    window.location.href = url.toString();
                });
            }
            
            if (yearFilter) {
                yearFilter.addEventListener('change', function() {
                    const url = new URL(window.location.href);
                    url.searchParams.set('year', this.value);
                    // Preserve campus parameter if it exists
                    if (campusFilter && campusFilter.value) {
                        url.searchParams.set('campus', campusFilter.value);
                    }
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
                        padding: 20px;
                        background: #fff;
                        border: 1px solid #e0e0e0;
                        border-radius: 8px;
                        margin: 10px 0;
                        text-align: center;
                        color: #DD1367;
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
                let hasMaleFemaleData = false;
                let maleData = [];
                let femaleData = [];
                let labels = [];
                
                // Only process the first table (main indicator data)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    
                    // Check if this table has Male/Female columns
                    const headerRow = rows[1]; // Skip highlight row
                    if (headerRow) {
                        const headerCells = headerRow.querySelectorAll('th');
                        hasMaleFemaleData = headerCells.length >= 3 && 
                            headerCells[1].textContent.trim().toLowerCase() === 'male' && 
                            headerCells[2].textContent.trim().toLowerCase() === 'female';
                    }
                    
                    if (hasMaleFemaleData) {
                        // Process Male/Female data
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
                        // Process regular data (single column)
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
                
                if ((hasMaleFemaleData && labels.length > 0) || chartData.length > 0) {
                    // Create chart canvas
                    const canvas = document.createElement('canvas');
                    canvas.id = 'chart-' + Math.random().toString(36).substr(2, 9);
                    canvas.style.maxHeight = '500px';
                    chartContainer.appendChild(canvas);
                    
                    // Create chart
                    const ctx = canvas.getContext('2d');
                    
                    let chartConfig;
                    
                    if (hasMaleFemaleData) {
                        // Create Male/Female stacked chart
                        chartConfig = {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [
                                    {
                                        label: 'Male',
                                        data: maleData,
                                        backgroundColor: 'rgba(221, 19, 103, 0.8)', // Hot Pink
                                        borderColor: 'rgba(221, 19, 103, 1)',
                                        borderWidth: 2
                                    },
                                    {
                                        label: 'Female',
                                        data: femaleData,
                                        backgroundColor: 'rgba(40, 167, 69, 0.8)', // Lime Green
                                        borderColor: 'rgba(40, 167, 69, 1)',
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
                                        color: '#DD1367'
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
                                            color: '#DD1367'
                                        }
                                    },
                                    y: {
                                        stacked: true,
                                        grid: {
                                            color: 'rgba(0, 0, 0, 0.1)'
                                        },
                                        ticks: {
                                            color: '#DD1367'
                                        }
                                    }
                                }
                            }
                    };
                } else {
                    // Create regular chart (single dataset)
                    chartConfig = {
                        type: 'bar',
                        data: {
                            labels: chartData.map(item => item.label),
                            datasets: [{
                                label: title,
                                data: chartData.map(item => item.value),
                                backgroundColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(221, 19, 103, 0.8)',   // SDG 10 Pink
                                        'rgba(255, 193, 7, 0.8)',   // Yellow
                                        'rgba(40, 167, 69, 0.8)',   // Green
                                        'rgba(23, 162, 184, 0.8)',  // Cyan
                                        'rgba(102, 16, 242, 0.8)',  // Purple
                                        'rgba(255, 69, 0, 0.8)',    // Orange
                                        'rgba(220, 53, 69, 0.8)',   // Red
                                        'rgba(108, 117, 125, 0.8)', // Gray
                                        'rgba(40, 167, 69, 0.8)',   // Green
                                        'rgba(255, 193, 7, 0.8)'    // Yellow
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(221, 19, 103, 1)',     // SDG 10 Pink
                                        'rgba(255, 193, 7, 1)',     // Yellow
                                        'rgba(40, 167, 69, 1)',     // Green
                                        'rgba(23, 162, 184, 1)',    // Cyan
                                        'rgba(102, 16, 242, 1)',    // Purple
                                        'rgba(255, 69, 0, 1)',      // Orange
                                        'rgba(220, 53, 69, 1)',     // Red
                                        'rgba(108, 117, 125, 1)',   // Gray
                                        'rgba(40, 167, 69, 1)',     // Green
                                        'rgba(255, 193, 7, 1)'      // Yellow
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderWidth: 2
                            }]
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
                                    color: '#DD1367'
                                },
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#DD1367'
                                    }
                                },
                                y: {
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#DD1367'
                                    }
                                }
                            }
                        }
                    };
                }
                
                // Create the chart
                new Chart(ctx, chartConfig);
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
                    
                    // First try to get sub-indicator from data attribute
                    let subIndicator = subIndicatorContainer.getAttribute('data-sub-indicator');
                    
                    // If not found, try to extract from title text
                    if (!subIndicator) {
                        const subIndicatorTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        const subIndicatorMatch = subIndicatorTitle.match(/^(\d+\.\d+(?:\.\d+)*)/); // Improved regex
                    if (!subIndicatorMatch) {
                        alert('Could not identify sub-indicator');
                        return;
                        }
                        subIndicator = subIndicatorMatch[1];
                    }
                    
                    const format = exportBtn.classList.contains('export-csv') ? 'csv' : 'excel';
                    
                    // Get current year and campus from the page
                    const yearFilter = document.getElementById('yearFilter');
                    const campusFilter = document.getElementById('campusFilter');
                    const year = yearFilter ? yearFilter.value : new Date().getFullYear();
                    const campus = campusFilter ? campusFilter.value : '<?php echo $_SESSION['campus']; ?>';
                    
                    // Create export URL
                    const exportUrl = `../sdg_export/sdg10export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                    
                    // Trigger download
                    window.open(exportUrl, '_blank');
                }
            });
        });
    </script>
</body>
</html> 