<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg9_report_backend.php");

// Pass the selected campus to the backend
$GLOBALS['selectedCampus'] = $selectedCampus;

// Fetch points per indicator and total points for SDG 9
function get_sdg9_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 9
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
                WHERE i.sdg_ID = 9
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
                WHERE i.sdg_ID = 9
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 9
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
list($indicatorPoints, $totalPoints) = get_sdg9_points($selectedYear, $selectedCampus, $sessionCampus);

$main_campuses = [
    'PABLO BORBON' => ['PABLO BORBON', 'SAN JUAN', 'ROSARIO', 'LEMERY'],
    'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
    'LIPA' => ['LIPA', 'JPLPC-MALVAR', 'ARASOF-NASUGBU'],
    'ABOITIZ-LIMA' => ['ABOITIZ-LIMA'],
    // Add more as needed
];

// Define campus groups for dropdown (matching sdg1table.php format)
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
    <title>SDG 9 Tabulation</title>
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
            background: #FD6925;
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
            border: 2px solid #FD6925;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #d95a1f;
        }
        
        /* Enhanced filter container effects to match sdg17_report.php */
        .filter-container {
            transition: all 0.3s ease;
        }
        .filter-container:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        
        /* Loading state */
        .loading { opacity: 0.7; cursor: wait; }
        
        /* Hover/focus for selects */
        .filter-container select:hover { border-color: #FD6925; }
        .filter-container select:focus {
            border-color: #FD6925;
            box-shadow: 0 0 0 2px rgba(253, 105, 37, 0.2);
        }
        
        /* Smooth transitions for sections */
        .campus-filter, .year-filter, .indicator-filter { transition: all 0.3s ease; }

        .filter-container:focus-within { box-shadow: 0 0 0 3px rgba(253, 105, 37, 0.2); }
        
        /* Button effects */
        #indicatorFilterBtn:hover { border-color: #FD6925; }
        #indicatorFilterBtn:focus {
            border-color: #FD6925;
            box-shadow: 0 0 0 2px rgba(253, 105, 37, 0.2);
        }

        
        /* Dropdown transitions */
        #indicatorFilterDropdown { transition: all 0.3s ease; }
        #indicatorFilterDropdown:hover { box-shadow: 0 6px 16px rgba(253, 105, 37, 0.2); }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .filter-container { animation: fadeInUp 0.6s ease-out; }
        .indicator-table { margin-bottom: 20px; width: 100%; border-collapse: collapse; }
        .indicator-table th, .indicator-table td { border: 1px solid #ddd; padding: 8px; }
        .indicator-table th { background: #f8f9fa; color: #333; }
        .indicator-title {
            background: #FD6925;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(253, 105, 37, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg9-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #FD6925;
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
        .sdg9-back-btn:hover {
            background: #d95a1f;
            color: #fff;
            text-decoration: none;
        }
        .sdg9-back-btn i {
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
            background-color: #FD6925;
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
            color: #FD6925;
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
            border-color: #FD6925;
        }
        
        .view-toggle-icon:hover {
            border-color: #FD6925;
            background: #f9f9f9;
        }
        
        .chart-container {
            padding: 20px;
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin: 10px 0;
            text-align: center;
            color: #FD6925;
            height: 200px;
            min-height: 200px;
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
            background: #FD6925;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #FD6925;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #FD6925;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #FD6925;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #FD6925;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #FD6925;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #FD6925;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #FD6925;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #FD6925;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #FD6925;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(253, 105, 37, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #FD6925;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #FD6925;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #FD6925;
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
            border-top: 5px solid #FD6925;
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
            color: #FD6925;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #FD6925;
            background: #f8f9fa;
            color: #FD6925;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 9 Industry, Innovation and Infrastructure</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php 
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
                <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #FD6925; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #FD6925; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #FD6925; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #FD6925; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(253, 105, 37, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.1" style="margin-right: 8px;">
                            <label for="indicator-9.1" style="margin: 0; cursor: pointer; font-weight: 500;">9.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.1.1" style="margin-right: 8px;">
                            <label for="indicator-9.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">9.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.2" style="margin-right: 8px;">
                            <label for="indicator-9.2" style="margin: 0; cursor: pointer; font-weight: 500;">9.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.2.1" style="margin-right: 8px;">
                            <label for="indicator-9.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">9.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.3" style="margin-right: 8px;">
                            <label for="indicator-9.3" style="margin: 0; cursor: pointer; font-weight: 500;">9.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.3.1" style="margin-right: 8px;">
                            <label for="indicator-9.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">9.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.3.2" style="margin-right: 8px;">
                            <label for="indicator-9.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">9.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.4" style="margin-right: 8px;">
                            <label for="indicator-9.4" style="margin: 0; cursor: pointer; font-weight: 500;">9.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.4.1" style="margin-right: 8px;">
                            <label for="indicator-9.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">9.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.4.2" style="margin-right: 8px;">
                            <label for="indicator-9.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">9.4.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-9.5" style="margin-right: 8px;">
                            <label for="indicator-9.5" style="margin: 0; cursor: pointer; font-weight: 500;">9.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-9.5.1" style="margin-right: 8px;">
                            <label for="indicator-9.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">9.5.1</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var campusFilter = document.getElementById('campusFilter');
            var yearFilter = document.getElementById('yearFilter');
            if (campusFilter) {
                campusFilter.addEventListener('change', function() {
                    this.classList.add('loading');
                    const url = new URL(window.location.href);
                    url.searchParams.set('campus', this.value);
                    window.location.href = url.toString();
                });
            }
            if (yearFilter) {
                yearFilter.addEventListener('change', function() {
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
                        // This is a sub-indicator (e.g., 9.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 9.1)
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
                                const subIndicatorValue = subContainer.dataset.indicator;
                                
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
                
                // Remove existing chart container if any
                const existingChart = container.querySelector('.chart-container');
                if (existingChart) {
                    existingChart.remove();
                }
                
                // Create chart container
                const chartContainer = document.createElement('div');
                chartContainer.className = 'chart-container';
                chartContainer.style.display = 'block';
                
                // Insert chart container after the title
                const title = container.querySelector('.sub-indicator-title');
                title.parentNode.insertBefore(chartContainer, title.nextSibling);
                
                // Create chart
                createChartForSubIndicator(container);
            }
            
            function showTableView(container) {
                // Show all tables in this container
                container.querySelectorAll('.indicator-table').forEach(table => {
                    table.style.display = 'table';
                });
                
                // Remove chart container if any
                const chartContainer = container.querySelector('.chart-container');
                if (chartContainer) {
                    chartContainer.remove();
                }
            }
            
            function createChartForSubIndicator(container) {
                const chartContainer = container.querySelector('.chart-container');
                if (!chartContainer) return;
                
                // Create canvas for chart
                const canvas = document.createElement('canvas');
                chartContainer.appendChild(canvas);
                
                // Get data from tables
                const tables = container.querySelectorAll('.indicator-table');
                let chartData = [];
                let chartLabels = [];
                
                // Special handling for 9.1.1 - only use the first table (summary table)
                const indicatorNumber = container.dataset.indicator;
                let tablesToProcess = tables;
                if (indicatorNumber === '9.1.1') {
                    tablesToProcess = [tables[0]]; // Only use the first table
                }
                
                tablesToProcess.forEach(table => {
                    const rows = table.querySelectorAll('tr');
                    rows.forEach((row, index) => {
                        if (index === 0) return; // Skip header row
                        
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Extract numeric value
                            const numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartLabels.push(label);
                                chartData.push(numericValue);
                            }
                        }
                    });
                });
                
                // Create chart
                const ctx = canvas.getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: chartLabels,
                        datasets: [{
                            label: 'Data',
                            data: chartData,
                            backgroundColor: function(context) {
                                const colors = [
                                    '#FD6925', // SDG 9 primary orange
                                    '#2E86AB', // Blue
                                    '#A23B72', // Purple
                                    '#F18F01', // Orange
                                    '#C73E1D', // Red
                                    '#4CAF50', // Green
                                    '#9C27B0', // Purple
                                    '#FF9800', // Orange
                                    '#2196F3', // Blue
                                    '#F44336', // Red
                                    '#8BC34A', // Light Green
                                    '#FF5722', // Deep Orange
                                    '#3F51B5', // Indigo
                                    '#009688', // Teal
                                    '#E91E63', // Pink
                                    '#795548', // Brown
                                    '#607D8B', // Blue Grey
                                    '#FFC107', // Amber
                                    '#9E9E9E', // Grey
                                    '#00BCD4'  // Cyan
                                ];
                                return colors[context.dataIndex % colors.length];
                            },
                            borderColor: 'transparent',
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: true,
                                text: container.querySelector('.sub-indicator-title').childNodes[0].textContent.trim(),
                                color: '#FD6925',
                                font: {
                                    size: 16,
                                    weight: 'bold'
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grid: {
                                    color: '#e0e0e0'
                                },
                                ticks: {
                                    color: '#FD6925'
                                }
                            },
                            y: {
                                grid: {
                                    color: '#e0e0e0'
                                },
                                ticks: {
                                    color: '#FD6925'
                                }
                            }
                        }
                    }
                });
            }
            
            // Handle export buttons
            document.addEventListener('click', function(e) {
                if (e.target.closest('.export-btn')) {
                    const exportBtn = e.target.closest('.export-btn');
                    const subIndicatorContainer = exportBtn.closest('.sub-indicator-container');
                    
                    // Try to get sub-indicator number from data attribute first
                    let subIndicatorNumber = subIndicatorContainer.dataset.indicator;
                    
                    // If not found in data attribute, try to extract from title
                    if (!subIndicatorNumber) {
                        const subIndicatorTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                    const subIndicatorMatch = subIndicatorTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                        subIndicatorNumber = subIndicatorMatch ? subIndicatorMatch[1] : '';
                    }
                    
                    // If still not found, look for parent container with sub-indicator number
                    if (!subIndicatorNumber) {
                        const parentContainer = subIndicatorContainer.parentElement.closest('.sub-indicator-container');
                        if (parentContainer) {
                            subIndicatorNumber = parentContainer.dataset.indicator;
                            if (!subIndicatorNumber) {
                                const parentTitle = parentContainer.querySelector('.sub-indicator-title').textContent.trim();
                                const parentMatch = parentTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                                subIndicatorNumber = parentMatch ? parentMatch[1] : '';
                            }
                        }
                    }
                    
                    // Check if this is the income section for 9.2.1
                    let sectionParam = '';
                    if (subIndicatorNumber === '9.2.1') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Annual Net Income')) {
                            sectionParam = '&section=income';
                        }
                    } else if (subIndicatorNumber === '9.3.1') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Research Income by Subject Area')) {
                            sectionParam = '&section=subject_area';
                        }
                    } else if (subIndicatorNumber === '9.4.1') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Percentage of Total Student Population')) {
                            sectionParam = '&section=percentage';
                        }
                    } else if (subIndicatorNumber === '9.4.2') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Percentage of Total Employee Population')) {
                            sectionParam = '&section=percentage';
                        }
                    }
                    
                    if (exportBtn.classList.contains('export-csv')) {
                        window.open(`../sdg_export/sdg9export.php?sub_indicator=${subIndicatorNumber}&format=csv&year=${yearFilter.value}${campusFilter ? '&campus=' + campusFilter.value : ''}${sectionParam}`, '_blank');
                    } else if (exportBtn.classList.contains('export-excel')) {
                        window.open(`../sdg_export/sdg9export.php?sub_indicator=${subIndicatorNumber}&format=excel&year=${yearFilter.value}${campusFilter ? '&campus=' + campusFilter.value : ''}${sectionParam}`, '_blank');
                    }
                }
            });
        });
        // Page load animation for filter container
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
        <h2>Total SDG 9 Points: <span style="color:#FD6925;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- 9.1 Research on industry, innovation and infrastructure -->
        <div class="main-indicator-container" data-indicator="9.1">
            <div class="main-indicator-title">9.1 Research on industry, innovation and infrastructure</div>
            
            <div class="sub-indicator-container" data-indicator="9.1.1">
                <div class="sub-indicator-title">
                    9.1.1 Research on industry, innovation and infrastructure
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
                        <td colspan="2">Research on industry, innovation and infrastructure</td>
                    </tr>
                    <tr><th>Content</th><th>Value</th></tr>
                    <tr><td>Total number of published research on industry, innovation and infrastructure</td><td><?php echo isset($total_research_on_industry) ? $total_research_on_industry : 0; ?></td></tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="5">Research Details</td>
                    </tr>
                    <tr>
                        <th>Title of Research</th>
                        <th>Author</th>
                        <th>Year of Publication</th>
                        <th>Total Citations</th>
                        <th>Total Patents Citing</th>
                    </tr>
                    <?php if (!empty($sdg9_research)): ?>
                        <?php foreach ($sdg9_research as $research): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($research['title']); ?></td>
                                <td><?php echo htmlspecialchars($research['author']); ?></td>
                                <td><?php echo htmlspecialchars($research['year']); ?></td>
                                <td><?php echo number_format($research['citations'], 2); ?></td>
                                <td><?php echo number_format($research['patents'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center;">No research data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- 9.2 Infrastructure development -->
        <div class="main-indicator-container" data-indicator="9.2">
            <div class="main-indicator-title">9.2 Infrastructure development</div>
            
            <!-- 9.2.1 Number of Campus Spin-Offs Container -->
            <div class="sub-indicator-container" data-indicator="9.2.1">
                <div class="sub-indicator-title">
                    9.2.1 Number of Campus Spin-Offs
                    <div class="view-toggle-icons">
                    </div>
                </div>
                
                <!-- Sub-indicator 9.2.1.1 Container -->
                <div class="sub-indicator-container" data-indicator="9.2.1">
                    <div class="sub-indicator-title">
                        Number of Campus Spin-Offs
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
                            <td colspan="2">Number of Campus Spin-Offs</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of spin-offs with some campus ownership</td>
                            <td><?php echo (int)$total_campus_ownership; ?></td>
                        </tr>
                        <tr>
                            <td>Total number of spin-offs not owned by the campus</td>
                            <td><?php echo (int)$total_campus_not_owned; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Sub-indicator 9.2.1.2 Container -->
                <div class="sub-indicator-container" data-indicator="9.2.1">
                    <div class="sub-indicator-title">
                        Annual Net Income from Spin-Offs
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
                            <td colspan="2">Annual Net Income from Spin-Offs</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Annual net income from spin-offs (partially owned)</td>
                            <td><?php echo (int)$partial_owned; ?></td>
                        </tr>
                        <tr>
                            <td>Annual net income from spin-offs (not owned by campus)</td>
                            <td><?php echo (int)$not_owned; ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- 9.3 Innovation initiatives -->
        <div class="main-indicator-container" data-indicator="9.3">
            <div class="main-indicator-title">9.3 Innovation initiatives</div>
            
            <!-- 9.3.1 Research Income from Industry and Commerce per Academic Staff Container -->
            <div class="sub-indicator-container" data-indicator="9.3.1">
                <div class="sub-indicator-title">
                    9.3.1 Research Income from Industry and Commerce per Academic Staff
                    <div class="view-toggle-icons">
                    </div>
                </div>
                
                <!-- Sub-indicator 9.3.1.1 Container -->
                <div class="sub-indicator-container" data-indicator="9.3.1">
                    <div class="sub-indicator-title">
                        Total Research Income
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
                            <td colspan="2">Total Research Income</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total research income from industry and commerce</td>
                            <td><?php echo number_format((float)$total_research_income, 2); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Sub-indicator 9.3.1.2 Container -->
                <div class="sub-indicator-container" data-indicator="9.3.1">
                    <div class="sub-indicator-title">
                        Research Income by Subject Area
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
                            <td colspan="2">Research Income by Subject Area</td>
                        </tr>
                        <tr>
                            <th>Subject Area</th>
                            <th>Research Income (Php)</th>
                        </tr>
                        <tr>
                            <td>STEM</td>
                            <td><?php echo number_format((float)$research_stem, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Medicine</td>
                            <td><?php echo number_format((float)$research_medicine, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Arts and Humanities / Social Sciences</td>
                            <td><?php echo number_format((float)$research_humanities, 2); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-indicator="9.3.2">
                <div class="sub-indicator-title">
                    9.3.2 Number of Academic Staff by Subject Area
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
                        <td colspan="2">Number of Academic Staff by Subject Area</td>
                    </tr>
                    <tr>
                        <th>Subject Area</th>
                        <th>Number of Academic Staff</th>
                    </tr>
                    <tr>
                        <td>STEM</td>
                        <td><?php echo (int)$acads_stem; ?></td>
                    </tr>
                    <tr>
                        <td>Medicine</td>
                        <td><?php echo (int)$acads_medic; ?></td>
                    </tr>
                    <tr>
                        <td>Arts and Humanities / Social Sciences</td>
                        <td><?php echo (int)$acads_arts; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- 9.4 Proportion of students and employees with access to Internet -->
        <div class="main-indicator-container" data-indicator="9.4">
            <div class="main-indicator-title">9.4 Proportion of students and employees with access to Internet</div>
            
            <div class="sub-indicator-container" data-indicator="9.4.1">
                <div class="sub-indicator-title">
                    9.4.1 Proportion of Students with Access to the Internet
                    <div class="view-toggle-icons">
                        
                    </div>
                </div>
                
                <div class="sub-indicator-container" data-indicator="9.4.1">
                    <div class="sub-indicator-title">
                        Proportion of Students with Access to the Internet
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
                            <td colspan="2">Proportion of Students with Access to the Internet</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of students with Internet access</td>
                            <td><?php echo (int)$emp_total_students_with_internet; ?></td>
                        </tr>
                    </table>
                </div>

                <div class="sub-indicator-container" data-indicator="9.4.1">
                    <div class="sub-indicator-title">
                        Percentage of Total Student Population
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
                            <td colspan="2">Percentage of Total Student Population</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Percentage of total student population</td>
                            <td><?php echo number_format($student_percentage_with_internet, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container" data-indicator="9.4.2">
                <div class="sub-indicator-title">
                    9.4.2 Proportion of Employees with Access to the Internet
                    <div class="view-toggle-icons">
                    </div>
                </div>
                
                <div class="sub-indicator-container" data-indicator="9.4.2">
                    <div class="sub-indicator-title">
                        Proportion of Employees with Access to the Internet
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
                            <td colspan="2">Proportion of Employees with Access to the Internet</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of employees with Internet access</td>
                            <td><?php echo (int)$emp_total_employees_with_internet; ?></td>
                        </tr>
                    </table>
                </div>

                <div class="sub-indicator-container" data-indicator="9.4.2">
                    <div class="sub-indicator-title">
                        Percentage of Total Employee Population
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
                            <td colspan="2">Percentage of Total Employee Population</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Percentage of total employee population</td>
                            <td><?php echo number_format($employee_percentage_with_internet, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- 9.5 Industry, Innovation, and Infrastructure in the community -->
        <div class="main-indicator-container" data-indicator="9.5">
            <div class="main-indicator-title">9.5 Industry, Innovation, and Infrastructure in the community</div>
            
            <div class="sub-indicator-container" data-indicator="9.5.1">
                <div class="sub-indicator-title">
                    9.5.1 3 I's in the Community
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
                        <td colspan="2">3 I's in the Community</td>
                    </tr>       
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of extension PPAs related to industry, innovation, and infrastructure</td>
                        <td><?php echo (int)$total_ppa; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="5">Extension PPAs Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Number of Beneficiaries (Male/Female)</th>
                        <th>Total Cost (Php)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg9_ppa1)): ?>
                        <?php foreach ($sdg9_ppa1 as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['beneficiary']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center;">No ppa data found</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <a href="../tabulation.php" class="sdg9-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>
</body>
</html> 