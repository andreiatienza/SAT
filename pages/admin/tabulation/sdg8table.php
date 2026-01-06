<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg8_report_backend.php");

// Pass the selected campus to the backend
$GLOBALS['selectedCampus'] = $selectedCampus;

// Fetch points per indicator and total points for SDG 8
function get_sdg8_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 8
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
                WHERE i.sdg_ID = 8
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
                WHERE i.sdg_ID = 8
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 8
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
list($indicatorPoints, $totalPoints) = get_sdg8_points($selectedYear, $selectedCampus, $sessionCampus);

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
    <title>SDG 8 Tabulation</title>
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
            background: #E5243B;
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
            border: 2px solid #E5243B;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #A21942;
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
            border-color: #E5243B;
        }
        
        .filter-container select:focus {
            border-color: #E5243B;
            box-shadow: 0 0 0 2px rgba(229, 36, 59, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        

        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(229, 36, 59, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #E5243B;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #E5243B;
            box-shadow: 0 0 0 2px rgba(229, 36, 59, 0.2);
        }
        

        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(229, 36, 59, 0.2);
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
            background: #E5243B;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(229, 36, 59, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg8-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #E5243B;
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
        .sdg8-back-btn:hover {
            background: #A21942;
            color: #fff;
            text-decoration: none;
        }
        
        .chart-container {
            padding: 20px;
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin: 10px 0;
            text-align: center;
            color: #E5243B;
            height: 200px;
            min-height: 300px;
        }
        .sdg8-back-btn i {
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
            background-color: #E5243B;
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
            color: #E5243B;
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
            border-color: #E5243B;
        }
        
        .view-toggle-icon:hover {
            border-color: #E5243B;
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
            background: #E5243B;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #E5243B;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #E5243B;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #E5243B;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #E5243B;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #E5243B;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #E5243B;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #E5243B;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #E5243B;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #E5243B;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(229, 36, 59, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #E5243B;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #E5243B;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #E5243B;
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
            border-top: 5px solid #E5243B;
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
            color: #E5243B;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #E5243B;
            background: #f8f9fa;
            color: #E5243B;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 8 Decent Work and Economic Growth</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php 
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
                <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #E5243B; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #E5243B; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #E5243B; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #E5243B; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(229, 36, 59, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.1" style="margin-right: 8px;">
                            <label for="indicator-8.1" style="margin: 0; cursor: pointer; font-weight: 500;">8.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.1.1" style="margin-right: 8px;">
                            <label for="indicator-8.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">8.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2" style="margin-right: 8px;">
                            <label for="indicator-8.2" style="margin: 0; cursor: pointer; font-weight: 500;">8.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2.2" style="margin-right: 8px;">
                            <label for="indicator-8.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">8.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2.3" style="margin-right: 8px;">
                            <label for="indicator-8.2.3" style="margin: 0; cursor: pointer; font-weight: 500;">8.2.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2.4" style="margin-right: 8px;">
                            <label for="indicator-8.2.4" style="margin: 0; cursor: pointer; font-weight: 500;">8.2.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2.5" style="margin-right: 8px;">
                            <label for="indicator-8.2.5" style="margin: 0; cursor: pointer; font-weight: 500;">8.2.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2.6" style="margin-right: 8px;">
                            <label for="indicator-8.2.6" style="margin: 0; cursor: pointer; font-weight: 500;">8.2.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2.7" style="margin-right: 8px;">
                            <label for="indicator-8.2.7" style="margin: 0; cursor: pointer; font-weight: 500;">8.2.7</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2.8" style="margin-right: 8px;">
                            <label for="indicator-8.2.8" style="margin: 0; cursor: pointer; font-weight: 500;">8.2.8</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.2.9" style="margin-right: 8px;">
                            <label for="indicator-8.2.9" style="margin: 0; cursor: pointer; font-weight: 500;">8.2.9</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.3" style="margin-right: 8px;">
                            <label for="indicator-8.3" style="margin: 0; cursor: pointer; font-weight: 500;">8.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.3.1" style="margin-right: 8px;">
                            <label for="indicator-8.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">8.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.3.2" style="margin-right: 8px;">
                            <label for="indicator-8.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">8.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.3.3" style="margin-right: 8px;">
                            <label for="indicator-8.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">8.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.4" style="margin-right: 8px;">
                            <label for="indicator-8.4" style="margin: 0; cursor: pointer; font-weight: 500;">8.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.4.1" style="margin-right: 8px;">
                            <label for="indicator-8.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">8.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.5" style="margin-right: 8px;">
                            <label for="indicator-8.5" style="margin: 0; cursor: pointer; font-weight: 500;">8.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.5.1" style="margin-right: 8px;">
                            <label for="indicator-8.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">8.5.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-8.6" style="margin-right: 8px;">
                            <label for="indicator-8.6" style="margin: 0; cursor: pointer; font-weight: 500;">8.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-8.6.1" style="margin-right: 8px;">
                            <label for="indicator-8.6.1" style="margin: 0; cursor: pointer; font-weight: 500;">8.6.1</label>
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
                        // This is a sub-indicator (e.g., 8.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 8.1)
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
                                const titleMatch = subIndicatorTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                                
                                if (titleMatch) {
                                    const subIndicatorValue = titleMatch[1];
                                    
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
                                    // This is a nested sub-container without a number (e.g., "Campus Expenditure Summary")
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
        <h2>Total SDG 8 Points: <span style="color:#E5243B;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- 8.1 Research on economic growth and employment -->
        <div class="main-indicator-container" data-indicator="8.1">
            <div class="main-indicator-title">8.1 Research on economic growth and employment</div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.1.1 Research on Economic Growth and Employment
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
                        <td colspan="2">Research on Economic Growth and Employment</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Total number of research on economic growth and employment</td>
                        <td><?php echo count($sdg8_research); ?></td>
                    </tr>
                </table>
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
                    <?php if (!empty($sdg8_research)): ?>
                        <?php foreach ($sdg8_research as $research): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($research['title']); ?></td>
                                <td><?php echo htmlspecialchars($research['author']); ?></td>
                                <td><?php echo htmlspecialchars($research['year']); ?></td>
                                <td><?php echo is_numeric($research['citations']) ? number_format($research['citations'], 2) : htmlspecialchars($research['citations']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No research records available for this sub-indicator</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- 8.2 Employment Practice -->
        <div class="main-indicator-container" data-indicator="8.2">
            <div class="main-indicator-title">8.2 Employment Practice</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.2.2 Employee Benefits
                </div>
                
                <!-- Employee Benefits Data Table -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Employee Benefits Data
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
                            <td colspan="4">Employee Benefits Data</td>
                        </tr>
                        <tr class="highlight-row">
                            <th>Benefit Program</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Total Members</th>
                        </tr>
                        <tr>
                            <td>GSIS</td>
                            <td><?php echo (int)$emp_gsis_male; ?></td>
                            <td><?php echo (int)$emp_gsis_female; ?></td>
                            <td><?php echo (int)$emp_gsis_members; ?></td>
                        </tr>
                        <tr>
                            <td>SSS</td>
                            <td><?php echo (int)$emp_sss_male; ?></td>
                            <td><?php echo (int)$emp_sss_female; ?></td>
                            <td><?php echo (int)$emp_sss_members; ?></td>
                        </tr>
                        <tr>
                            <td>PhilHealth</td>
                            <td><?php echo (int)$emp_philhealth_male; ?></td>
                            <td><?php echo (int)$emp_philhealth_female; ?></td>
                            <td><?php echo (int)$emp_philhealth_members; ?></td>
                        </tr>
                        <tr>
                            <td>Pag-Ibig</td>
                            <td><?php echo (int)$emp_pagibig_male; ?></td>
                            <td><?php echo (int)$emp_pagibig_female; ?></td>
                            <td><?php echo (int)$emp_pagibig_members; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo (int)($emp_gsis_male + $emp_sss_male + $emp_philhealth_male + $emp_pagibig_male); ?></strong></td>
                            <td><strong><?php echo (int)($emp_gsis_female + $emp_sss_female + $emp_philhealth_female + $emp_pagibig_female); ?></strong></td>
                            <td><strong><?php echo (int)($emp_gsis_members + $emp_sss_members + $emp_philhealth_members + $emp_pagibig_members); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- Employee Benefits Percentage Table -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Employee Benefits Percentage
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
                            <td colspan="2">Employee Benefits Percentage</td>
                        </tr>
                        <tr class="highlight-row">
                            <th>Benefit Program</th>
                            <th>% of Employee Population</th>
                        </tr>
                        <tr>
                            <td>GSIS</td>
                            <td><?php echo number_format($emp_gsis_percentage, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>SSS</td>
                            <td><?php echo number_format($emp_sss_percentage, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>PhilHealth</td>
                            <td><?php echo number_format($emp_philhealth_percentage, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Pag-Ibig</td>
                            <td><?php echo number_format($emp_pagibig_percentage, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.2.3 Employment Practice – Union
                </div>
                
                <!-- 8.2.3.1 Employee Organizations Summary -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Employee Organizations Summary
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
                            <td colspan="2">Employee Organizations Summary</td>
                        </tr>
                        <tr>
                            <th>Metric</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of existing employee organizations</td>
                            <td><?php echo (int)$existing_orgs; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 8.2.3.2 Membership Details -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Membership Details
                    </div>
                    
                    <!-- Membership Data Table -->
                    <div class="sub-indicator-container">
                        <div class="sub-indicator-title">
                            Membership Data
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
                                <td colspan="4">Membership Data</td>
                            </tr>
                            <tr class="highlight-row">
                                <th>Category</th>
                                <th>Male</th>
                                <th>Female</th>
                                <th>Total Members</th>
                            </tr>
                            <tr>
                                <td>Internal Recognized Organizations</td>
                                <td><?php echo (int)$emp_internal_org_male; ?></td>
                                <td><?php echo (int)$emp_internal_org_female; ?></td>
                                <td><?php echo (int)$emp_member_internal_org; ?></td>
                            </tr>
                            <tr>
                                <td>External Organizations</td>
                                <td><?php echo (int)$emp_external_org_male; ?></td>
                                <td><?php echo (int)$emp_external_org_female; ?></td>
                                <td><?php echo (int)$emp_member_external_org; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td><strong><?php echo (int)($emp_internal_org_male + $emp_external_org_male); ?></strong></td>
                                <td><strong><?php echo (int)($emp_internal_org_female + $emp_external_org_female); ?></strong></td>
                                <td><strong><?php echo (int)($emp_member_internal_org + $emp_member_external_org); ?></strong></td>
                            </tr>
                        </table>
                    </div>

                    <!-- Membership Percentage Table -->
                    <div class="sub-indicator-container">
                        <div class="sub-indicator-title">
                            Membership Percentage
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
                                <td colspan="2">Membership Percentage</td>
                            </tr>
                            <tr class="highlight-row">
                                <th>Category</th>
                                <th>% of Employee Population</th>
                            </tr>
                            <tr>
                                <td>Internal Recognized Organizations</td>
                                <td><?php echo number_format($emp_percent_member_internal, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>External Organizations</td>
                                <td><?php echo number_format($emp_percent_member_external, 2); ?>%</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.2.4 Employment Policy on Discrimination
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
                        <td colspan="2">Employment Policy on Discrimination</td>
                    </tr>
                    <tr>
                        <th>Metric</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of employment policies on discrimination</td>
                        <td><?php echo (int)$num_policy; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with policy</td>
                        <td><?php echo (int)$total_ppa; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Details of PPA(s)</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg8_ppa1_details)): ?>
                        <?php foreach ($sdg8_ppa1_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_decsription']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No PPA records available for this sub-indicator</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.2.5 Employment Policy on Modern Slavery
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
                        <td colspan="2">Employment Policy on Modern Slavery</td>
                    </tr>
                    <tr>
                        <th>Metric</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of employment policies for modern slavery</td>
                        <td><?php echo (int)$total_slavery; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with policy</td>
                        <td><?php echo (int)$total_ppa2; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Details of PPA(s)</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg8_ppa2_details)): ?>
                        <?php foreach ($sdg8_ppa2_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_decsription']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No PPA records available for this sub-indicator</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.2.6 Employment Practice: Equivalent Rights for Outsourced Workers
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
                        <td colspan="2">Employment Practice: Equivalent Rights for Outsourced Workers</td>
                    </tr>
                    <tr>
                        <th>Metric</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of policies for equivalent rights of workers</td>
                        <td><?php echo (int)$total_right; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppa3; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Details of PPA(s)</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg8_ppa3_details)): ?>
                        <?php foreach ($sdg8_ppa3_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_decsription']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No PPA records available for this sub-indicator</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.2.7 Employment Policy: Pay Scale Equity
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
                        <td colspan="2">Employment Policy: Pay Scale Equity</td>
                    </tr>
                    <tr>
                        <th>Metric</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of employment policies for pay scale equity</td>
                        <td><?php echo (int)$total_policy; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppa4; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Details of PPA(s)</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg8_ppa4_details)): ?>
                        <?php foreach ($sdg8_ppa4_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_decsription']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No PPA records available for this sub-indicator</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.2.8 Tracking Pay Scale for Gender Equity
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
                        <td colspan="4">Tracking Pay Scale for Gender Equity</td>
                    </tr>
                    <tr>
                        <th>Salary Grade</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total Employees</th>
                    </tr>
                    <?php 
                    for ($i = 1; $i <= 33; $i++) {
                        $male_var = "male_grade" . $i;
                        $female_var = "female_grade" . $i;
                        $total_var = "total_grade" . $i;
                    ?>
                    <tr>
                        <td>SG <?php echo $i; ?></td>
                        <td><?php echo number_format($$male_var); ?></td>
                        <td><?php echo number_format($$female_var); ?></td>
                        <td><?php echo number_format($$total_var); ?></td>
                    </tr>
                    <?php } ?>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong><?php 
                            $total_male = 0;
                            $total_female = 0;
                            $total_employees = 0;
                            for ($i = 1; $i <= 33; $i++) {
                                $male_var = "male_grade" . $i;
                                $female_var = "female_grade" . $i;
                                $total_var = "total_grade" . $i;
                                $total_male += $$male_var;
                                $total_female += $$female_var;
                                $total_employees += $$total_var;
                            }
                            echo number_format($total_male);
                        ?></strong></td>
                        <td><strong><?php echo number_format($total_female); ?></strong></td>
                        <td><strong><?php echo number_format($total_employees); ?></strong></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.2.9 Employment Practice Appeal Process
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
                        <td colspan="2">Employment Practice Appeal Process</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Total number of employment practice appeal process</td>
                        <td><?php echo (int)$total_emp_appeal; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance to policy</td>
                        <td><?php echo (int)$total_ppa5; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Details of PPA(s)</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg8_ppa5_details)): ?>
                        <?php foreach ($sdg8_ppa5_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No PPA records available for this sub-indicator</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- 8.3 Expenditure per employee -->
        <div class="main-indicator-container" data-indicator="8.3">
            <div class="main-indicator-title">8.3 Expenditure per employee</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.3.1 Employee Population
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
                        <td colspan="4">Employee Population</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of employees</td>
                        <td><?php echo (int)$male_employee; ?></td>
                        <td><?php echo (int)$female_employee; ?></td>
                        <td><?php echo (int)$total_employee; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of teaching staff</td>
                        <td><?php echo (int)$male_teach_staffs; ?></td>
                        <td><?php echo (int)$female_teach_staffs; ?></td>
                        <td><?php echo (int)$total_teach_staffs; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of non-teaching staff</td>
                        <td><?php echo (int)$male_non_teach_staffs; ?></td>
                        <td><?php echo (int)$female_non_teach_staffs; ?></td>
                        <td><?php echo (int)$total_non_teach_staffs; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong><?php echo (int)($male_employee + $male_teach_staffs + $male_non_teach_staffs); ?></strong></td>
                        <td><strong><?php echo (int)($female_employee + $female_teach_staffs + $female_non_teach_staffs); ?></strong></td>
                        <td><strong><?php echo (int)($total_employee + $total_teach_staffs + $total_non_teach_staffs); ?></strong></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.3.2 Campus Expenditure
                </div>
                
                <!-- 8.3.2.1 Campus Expenditure Summary -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Campus Expenditure Summary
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
                            <td colspan="2">Campus Expenditure Summary</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Amount (₱)</th>
                        </tr>
                        <tr>
                            <td>Approved campus total budget</td>
                            <td>₱<?php echo number_format($approved_budget, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Total campus expenditure</td>
                            <td>₱<?php echo number_format($total_expenditure, 2); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 8.3.2.2 Breakdown of Expenditure -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Breakdown of Expenditure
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
                            <td colspan="2">Breakdown of Expenditure</td>
                        </tr>
                        <tr>
                            <th>Expenditure Type</th>
                            <th>Amount (₱)</th>
                        </tr>
                        <tr>
                            <td>Personnel Services</td>
                            <td>₱<?php echo number_format($personnel_services, 2); ?></td>
                        </tr>
                        <tr>
                            <td>MOOE</td>
                            <td>₱<?php echo number_format($mooe, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Capital Expenditure</td>
                            <td>₱<?php echo number_format($capital_expenditure, 2); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.3.3 Campus Expenditure per Employee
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
                        <td colspan="2">Campus Expenditure per Employee</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Amount (₱)</th>
                    </tr>
                    <tr>
                        <td>Campus expenditure per capita (month)</td>
                        <td>₱<?php echo number_format($campus_expenditure_monthly, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Campus expenditure per capita (annum)</td>
                        <td>₱<?php echo number_format($campus_expenditure_annually, 2); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- 8.4 Proportion of students taking work placements -->
        <div class="main-indicator-container" data-indicator="8.4">
            <div class="main-indicator-title">8.4 Proportion of students taking work placements</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.4.1 Proportion of OJT Students
                </div>
                
                <!-- 8.4.1.1 OJT Students Breakdown -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        OJT Students Breakdown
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
                            <td colspan="4">OJT Students Breakdown</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>OJTs working inside the campus</td>
                            <td><?php echo (int)$male_ojts_inside_campus; ?></td>
                            <td><?php echo (int)$female_ojts_inside_campus; ?></td>
                            <td><?php echo (int)$ojts_inside_campus; ?></td>
                        </tr>
                        <tr>
                            <td>OJTs working in outside organizations</td>
                            <td><?php echo (int)$male_ojts_outside_orgs; ?></td>
                            <td><?php echo (int)$female_ojts_outside_orgs; ?></td>
                            <td><?php echo (int)$ojts_outside_orgs; ?></td>
                        </tr>
                        <tr>
                            <td>OJTs working in both inside and outside orgs</td>
                            <td><?php echo (int)$male_ojts_both_orgs; ?></td>
                            <td><?php echo (int)$female_ojts_both_orgs; ?></td>
                            <td><?php echo (int)$ojts_both_orgs; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo (int)($male_ojts_inside_campus + $male_ojts_outside_orgs + $male_ojts_both_orgs); ?></strong></td>
                            <td><strong><?php echo (int)($female_ojts_inside_campus + $female_ojts_outside_orgs + $female_ojts_both_orgs); ?></strong></td>
                            <td><strong><?php echo (int)($ojts_inside_campus + $ojts_outside_orgs + $ojts_both_orgs); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 8.4.1.2 Percentage of Students with Work Placements -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Percentage of Students with Work Placements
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
                            <td colspan="2">Percentage of Students with Work Placements</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Percentage</th>
                        </tr>
                        <tr>
                            <td>Students with work placements over a month (OJT)</td>
                            <td><?php echo number_format($percentage_with_work_placements, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- 8.5 Proportion of employees on secure contracts -->
        <div class="main-indicator-container" data-indicator="8.5">
            <div class="main-indicator-title">8.5 Proportion of employees on secure contracts</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.5.1 Employee Contract Type Summary
                </div>
                
                <!-- 8.5.1.1 Employee Contract Type Summary -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Employee Contract Type Summary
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
                            <td colspan="4">Employee Contract Type Summary</td>
                        </tr>
                        <tr>
                            <th>Contract Type</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Permanent</td>
                            <td><?php echo (int)$male_permanent_emp; ?></td>
                            <td><?php echo (int)$female_permanent_emp; ?></td>
                            <td><?php echo (int)$total_permanent_emp; ?></td>
                        </tr>
                        <tr>
                            <td>Temporary</td>
                            <td><?php echo (int)$male_temporary_emp; ?></td>
                            <td><?php echo (int)$female_temporary_emp; ?></td>
                            <td><?php echo (int)$total_temporary_emp; ?></td>
                        </tr>
                        <tr>
                            <td>Casual</td>
                            <td><?php echo (int)$male_casual_emp; ?></td>
                            <td><?php echo (int)$female_casual_emp; ?></td>
                            <td><?php echo (int)$total_casual_emp; ?></td>
                        </tr>
                        <tr>
                            <td>Job Order</td>
                            <td><?php echo (int)$male_job_order_emp; ?></td>
                            <td><?php echo (int)$female_job_order_emp; ?></td>
                            <td><?php echo (int)$total_job_order_emp; ?></td>
                        </tr>
                        <tr>
                            <td>Contract of Service</td>
                            <td><?php echo (int)$male_contract_service_emp; ?></td>
                            <td><?php echo (int)$female_contract_service_emp; ?></td>
                            <td><?php echo (int)$total_contract_service_emp; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo (int)($male_permanent_emp + $male_temporary_emp + $male_casual_emp + $male_job_order_emp + $male_contract_service_emp); ?></strong></td>
                            <td><strong><?php echo (int)($female_permanent_emp + $female_temporary_emp + $female_casual_emp + $female_job_order_emp + $female_contract_service_emp); ?></strong></td>
                            <td><strong><?php echo (int)($total_permanent_emp + $total_temporary_emp + $total_casual_emp + $total_job_order_emp + $total_contract_service_emp); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 8.5.1.2 Non-Permanent Employees with Over 2 Years of Service -->
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                        Non-Permanent Employees with Over 2 Years of Service
                    </div>
                    
                    <!-- Non-Permanent Employees Data Table -->
                    <div class="sub-indicator-container">
                        <div class="sub-indicator-title">
                            Non-Permanent Employees Data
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
                                <td colspan="4">Non-Permanent Employees Data</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <th>Male</th>
                                <th>Female</th>
                                <th>Total</th>
                            </tr>
                            <tr>
                                <td>Non-permanent employees</td>
                                <td><?php echo (int)$male_non_perm; ?></td>
                                <td><?php echo (int)$female_non_perm; ?></td>
                                <td><?php echo (int)$total_non_perm; ?></td>
                            </tr>
                            <tr>
                                <td>Teaching staff</td>
                                <td><?php echo (int)$male_teach_staff; ?></td>
                                <td><?php echo (int)$female_teach_staff; ?></td>
                                <td><?php echo (int)$total_teach_staff; ?></td>
                            </tr>
                            <tr>
                                <td>Non-teaching staff</td>
                                <td><?php echo (int)$male_non_teach; ?></td>
                                <td><?php echo (int)$female_non_teach; ?></td>
                                <td><?php echo (int)$total_non_teach; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td><strong><?php echo (int)($male_non_perm + $male_teach_staff + $male_non_teach); ?></strong></td>
                                <td><strong><?php echo (int)($female_non_perm + $female_teach_staff + $female_non_teach); ?></strong></td>
                                <td><strong><?php echo (int)($total_non_perm + $total_teach_staff + $total_non_teach); ?></strong></td>
                            </tr>
                        </table>
                    </div>

                    <!-- Non-Permanent Employees Percentage Table -->
                    <div class="sub-indicator-container">
                        <div class="sub-indicator-title">
                            Non-Permanent Employees Percentage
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
                                <td colspan="2">Non-Permanent Employees Percentage</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <th>Percentage</th>
                            </tr>
                            <tr>
                                <td>Non-permanent employees</td>
                                <td><?php echo number_format($percent_non_perm, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Teaching staff</td>
                                <td><?php echo number_format($percent_teach_staff, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Non-teaching staff</td>
                                <td><?php echo number_format($percent_non_teach, 2); ?>%</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 8.6 Community employment -->
        <div class="main-indicator-container" data-indicator="8.6">
            <div class="main-indicator-title">8.6 Community employment</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    8.6.1 Community Employment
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
                        <td colspan="2">Community Employment</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Response</th>
                    </tr>
                    <tr>
                        <td>Total Number of Extension PPAs Related to Community Employment</td>
                        <td><?php echo (int)$total_extension_ppas_community_employment; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Details of PPA(s)</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost (₱)</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg8_ppa6_details)): ?>
                        <?php foreach ($sdg8_ppa6_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No PPA records available for this sub-indicator</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        
    </div>

    <a href="../tabulation.php" class="sdg8-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>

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
                
                // Check if this is a table that should have stacked charts
                const isStackedChart = title.includes('Employee Benefits Data') || 
                                     title.includes('Membership Data') || 
                                     title.includes('Tracking Pay Scale for Gender Equity') ||
                                     title.includes('Employee Population') ||
                                     title.includes('OJT Students Breakdown') ||
                                     title.includes('Employee Contract Type Summary') ||
                                     title.includes('Non-Permanent Employees Data');
                
                // Extract data from only the first table (main indicator data)
                const tables = container.querySelectorAll('.indicator-table');
                const chartData = [];
                
                // Only process the first table (main indicator data)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    
                    if (isStackedChart) {
                        // For stacked charts, extract Male and Female data
                        const stackedData = {
                            labels: [],
                            maleData: [],
                            femaleData: []
                        };
                        
                        rows.forEach(row => {
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 4 && !row.classList.contains('highlight-row')) {
                                const label = cells[0].textContent.trim();
                                
                                // Skip header rows, total rows, and empty values
                                if (label && !label.includes('Description') && !label.includes('Response') && !label.includes('8.') && label !== 'Total') {
                                    let maleValue, femaleValue;
                                    
                                    // Check if Male/Female are in different positions based on table structure
                                    if (cells.length >= 4) {
                                        // For tables with structure: Category | Male | Female | Total
                                        if (title.includes('Non-Permanent Employees Data')) {
                                            maleValue = parseFloat(cells[1].textContent.replace(/[^\d.-]/g, '')) || 0;
                                            femaleValue = parseFloat(cells[2].textContent.replace(/[^\d.-]/g, '')) || 0;
                                        } else {
                                            // For tables with structure: Category | Male | Female | Total
                                            maleValue = parseFloat(cells[1].textContent.replace(/[^\d.-]/g, '')) || 0;
                                            femaleValue = parseFloat(cells[2].textContent.replace(/[^\d.-]/g, '')) || 0;
                                        }
                                        
                                        stackedData.labels.push(label);
                                        stackedData.maleData.push(maleValue);
                                        stackedData.femaleData.push(femaleValue);
                                    }
                                }
                            }
                        });
                        
                        // Create stacked chart if we have data
                        if (stackedData.labels.length > 0) {
                            chartContainer.innerHTML = '';
                            const canvas = document.createElement('canvas');
                            canvas.id = 'chart-' + Math.random().toString(36).substr(2, 9);
                            canvas.style.maxHeight = '500px';
                            chartContainer.appendChild(canvas);
                            
                            const ctx = canvas.getContext('2d');
                            new Chart(ctx, {
                                type: 'bar',
                                data: {
                                    labels: stackedData.labels,
                                    datasets: [{
                                        label: 'Male',
                                        data: stackedData.maleData,
                                        backgroundColor: 'rgba(197, 25, 45, 0.8)', // SDG 8 Red for Male
                                        borderColor: 'rgba(197, 25, 45, 1)',
                                        borderWidth: 2
                                    }, {
                                        label: 'Female',
                                        data: stackedData.femaleData,
                                        backgroundColor: 'rgba(46, 204, 113, 0.8)', // Green for Female
                                        borderColor: 'rgba(46, 204, 113, 1)',
                                        borderWidth: 2
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    indexAxis: 'y',
                                    scales: {
                                        x: {
                                            stacked: true,
                                            beginAtZero: true,
                                            grid: {
                                                color: '#e0e0e0'
                                            },
                                            ticks: {
                                                color: '#E5243B'
                                            }
                                        },
                                        y: {
                                            stacked: true,
                                            grid: {
                                                color: '#e0e0e0'
                                            },
                                            ticks: {
                                                color: '#E5243B'
                                            }
                                        }
                                    },
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'top',
                                            labels: {
                                                color: '#E5243B',
                                                font: {
                                                    weight: 'bold'
                                                }
                                            }
                                        },
                                        title: {
                                            display: true,
                                            text: title,
                                            color: '#E5243B',
                                            font: {
                                                size: 16,
                                                weight: 'bold'
                                            }
                                        }
                                    }
                                }
                            });
                            return; // Exit early for stacked charts
                        }
                    } else {
                        // Regular chart logic for non-stacked tables
                        rows.forEach(row => {
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 2) {
                                const label = cells[0].textContent.trim();
                                const value = cells[1].textContent.trim();
                                
                                // Skip header rows and empty values
                                if (label && value && !label.includes('Description') && !label.includes('Response') && !label.includes('8.1.1') && !label.includes('8.2.2') && !label.includes('8.3.1') && !label.includes('8.4.1') && !label.includes('8.5.1') && !label.includes('8.6.1')) {
                                    // Extract numeric value
                                    const numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                                    if (!isNaN(numericValue)) {
                                        chartData.push({
                                            label: label,
                                            value: numericValue
                                        });
                                    }
                                }
                            }
                        });
                    }
                }
                
                // Create chart if we have data
                if (chartData.length > 0) {
                    const ctx = document.createElement('canvas');
                    chartContainer.innerHTML = '';
                    chartContainer.appendChild(ctx);
                    
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: chartData.map(item => item.label),
                            datasets: [{
                                label: title,
                                data: chartData.map(item => item.value),
                                backgroundColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(197, 25, 45, 0.8)',   // SDG 8 Red (Primary)
                                        'rgba(46, 204, 113, 0.8)',  // Green
                                        'rgba(52, 152, 219, 0.8)',  // Blue
                                        'rgba(155, 89, 182, 0.8)',  // Purple
                                        'rgba(241, 196, 15, 0.8)',  // Yellow
                                        'rgba(230, 126, 34, 0.8)',  // Orange
                                        'rgba(231, 76, 60, 0.8)',   // Red
                                        'rgba(26, 188, 156, 0.8)',  // Teal
                                        'rgba(142, 68, 173, 0.8)',  // Dark Purple
                                        'rgba(243, 156, 18, 0.8)',  // Dark Orange
                                        'rgba(192, 57, 43, 0.8)',   // Dark Red
                                        'rgba(39, 174, 96, 0.8)'    // Dark Green
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderColor: chartData.map((item, index) => {
                                    const colors = [
                                        'rgba(197, 25, 45, 1)',     // SDG 8 Red (Primary)
                                        'rgba(46, 204, 113, 1)',    // Green
                                        'rgba(52, 152, 219, 1)',    // Blue
                                        'rgba(155, 89, 182, 1)',    // Purple
                                        'rgba(241, 196, 15, 1)',    // Yellow
                                        'rgba(230, 126, 34, 1)',    // Orange
                                        'rgba(231, 76, 60, 1)',     // Red
                                        'rgba(26, 188, 156, 1)',    // Teal
                                        'rgba(142, 68, 173, 1)',    // Dark Purple
                                        'rgba(243, 156, 18, 1)',    // Dark Orange
                                        'rgba(192, 57, 43, 1)',     // Dark Red
                                        'rgba(39, 174, 96, 1)'      // Dark Green
                                    ];
                                    return colors[index % colors.length];
                                }),
                                borderWidth: 1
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
                                    text: title,
                                    color: '#E5243B',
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
                                        color: '#E5243B'
                                    },
                                    title: {
                                        color: '#E5243B',
                                        font: {
                                            weight: 'bold'
                                        }
                                    }
                                },
                                y: {
                                    grid: {
                                        color: '#e0e0e0'
                                    },
                                    ticks: {
                                        color: '#E5243B'
                                    },
                                    title: {
                                        color: '#E5243B',
                                        font: {
                                            weight: 'bold'
                                        }
                                    }
                                }
                            }
                        }
                    });
                } else {
                    chartContainer.innerHTML = '<p>No chart data available</p>';
                }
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
                        let parentContainer = subIndicatorContainer.parentElement;
                        while (parentContainer && !subIndicatorNumber) {
                            if (parentContainer.classList.contains('sub-indicator-container')) {
                                subIndicatorNumber = parentContainer.dataset.indicator;
                                if (!subIndicatorNumber) {
                                    const parentTitle = parentContainer.querySelector('.sub-indicator-title').textContent.trim();
                                    const parentMatch = parentTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                                    subIndicatorNumber = parentMatch ? parentMatch[1] : '';
                                }
                            }
                            parentContainer = parentContainer.parentElement;
                        }
                    }
                    
                    // Get current year and campus from the page
                    const yearFilter = document.getElementById('yearFilter');
                    const campusFilter = document.getElementById('campusFilter');
                    const year = yearFilter ? yearFilter.value : new Date().getFullYear();
                    const campus = campusFilter ? campusFilter.value : '<?php echo $_SESSION['campus']; ?>';
                    
                    // Check if this is a specific section for 8.2.2
                    let sectionParam = '';
                    if (subIndicatorNumber === '8.2.2') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Employee Benefits Percentage')) {
                            sectionParam = '&section=percentage';
                        }
                    } else if (subIndicatorNumber === '8.2.3') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Employee Organizations Summary')) {
                            sectionParam = '&section=summary';
                        } else if (title.includes('Membership Data')) {
                            sectionParam = '&section=membership_data';
                        } else if (title.includes('Membership Percentage')) {
                            sectionParam = '&section=membership_percentage';
                        }
                    } else if (subIndicatorNumber === '8.2.4') {
                        // No section needed for 8.2.4 - exports PPA details directly
                    } else if (subIndicatorNumber === '8.2.5') {
                        // No section needed for 8.2.5 - exports PPA details directly
                    } else if (subIndicatorNumber === '8.2.6') {
                        // No section needed for 8.2.6 - exports PPA details directly
                    } else if (subIndicatorNumber === '8.2.7') {
                        // No section needed for 8.2.7 - exports PPA details directly
                    } else if (subIndicatorNumber === '8.2.8') {
                        // No section needed for 8.2.8 - exports salary grade data directly
                    } else if (subIndicatorNumber === '8.2.9') {
                        // No section needed for 8.2.9 - exports PPA details directly
                    } else if (subIndicatorNumber === '8.3.2') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Campus Expenditure Summary')) {
                            sectionParam = '&section=summary';
                        } else if (title.includes('Breakdown of Expenditure')) {
                            // No section needed - exports breakdown by default
                        }
                    } else if (subIndicatorNumber === '8.4.1') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Percentage of Students with Work Placements')) {
                            sectionParam = '&section=percentage';
                        } else if (title.includes('OJT Students Breakdown')) {
                            // No section needed - exports breakdown by default
                        }
                    } else if (subIndicatorNumber === '8.5.1') {
                        const title = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                        if (title.includes('Non-Permanent Employees Data')) {
                            sectionParam = '&section=non_permanent';
                        } else if (title.includes('Non-Permanent Employees Percentage')) {
                            sectionParam = '&section=non_permanent_percentage';
                        } else if (title.includes('Employee Contract Type Summary')) {
                            // No section needed - exports contract type summary by default
                        }
                    }
                    
                    if (exportBtn.classList.contains('export-csv')) {
                        window.open(`../sdg_export/sdg8export.php?sub_indicator=${subIndicatorNumber}${sectionParam}&format=csv&year=${year}${campusFilter ? '&campus=' + campusFilter.value : ''}`, '_blank');
                    } else if (exportBtn.classList.contains('export-excel')) {
                        window.open(`../sdg_export/sdg8export.php?sub_indicator=${subIndicatorNumber}${sectionParam}&format=excel&year=${year}${campusFilter ? '&campus=' + campusFilter.value : ''}`, '_blank');
                    }
                }
            });
            
            // Campus and year filter functionality
            var campusFilter = document.getElementById('campusFilter');
            var yearFilter = document.getElementById('yearFilter');
            if (campusFilter) {
                campusFilter.addEventListener('change', function() {
                    const url = new URL(window.location.href);
                    url.searchParams.set('campus', this.value);
                    window.location.href = url.toString();
                });
            }
            if (yearFilter) {
                yearFilter.addEventListener('change', function() {
                    const url = new URL(window.location.href);
                    url.searchParams.set('year', this.value);
                    window.location.href = url.toString();
                });
            }
        });
    </script>
</body>
</html> 