<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg12_report_backend.php");

// Fetch points per indicator and total points for SDG 12
function get_sdg12_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 12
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
                WHERE i.sdg_ID = 12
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
                WHERE i.sdg_ID = 12
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
        $campusCount = count($campuses);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 12
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $year, $campus);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $pt = $row['points'] ? floatval($row['points']) : 0;
        // Apply averaging for CSD and campus groups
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
    // Apply rounding for campus groups as well as CSD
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
list($indicatorPoints, $totalPoints) = get_sdg12_points($selectedYear, $selectedCampus, $sessionCampus);

$main_campuses = [
    'PABLO BORBON' => ['PABLO BORBON', 'SAN JUAN', 'ROSARIO', 'LEMERY'],
    'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
    'LIPA' => ['LIPA', 'JPLPC-MALVAR', 'ARASOF-NASUGBU'],
    'ABOITIZ-LIMA' => ['ABOITIZ-LIMA'],
    // Add more as needed
];
// Define campus groups for dropdown (standardized)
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
    <title>SDG 12 Tabulation</title>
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
            background: #BF8B2E;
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
            border: 2px solid #BF8B2E;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #9a6f25;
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
            background: #BF8B2E;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(191, 139, 46, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg12-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #BF8B2E;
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
        .sdg12-back-btn:hover {
            background: #9a6f25;
            color: #fff;
            text-decoration: none;
        }
        .sdg12-back-btn i {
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
            border-color: #BF8B2E;
        }
        
        .indicator-container h3 {
            color: #BF8B2E;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #BF8B2E;
        }
        
        .main-indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .main-indicator-title {
            background-color: #BF8B2E;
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
            color: #BF8B2E;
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
            border-color: #BF8B2E;
        }
        
        .view-toggle-icon:hover {
            border-color: #BF8B2E;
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
            background: #BF8B2E;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #BF8B2E;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #BF8B2E;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #BF8B2E;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #BF8B2E;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #BF8B2E;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #BF8B2E;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #BF8B2E;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #BF8B2E;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #BF8B2E;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(191, 139, 46, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #BF8B2E;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #BF8B2E;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #BF8B2E;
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
            color: #BF8B2E;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #BF8B2E;
            background: #f8f9fa;
            color: #BF8B2E;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
        
        /* Enhanced CSS Effects for SDG 12 */
        .filter-container {
            transition: all 0.3s ease;
        }
        
        /* Hover effects for select elements */
        .filter-container select:hover {
            border-color: #bf8b2e;
        }
        
        .filter-container select:focus {
            border-color: #bf8b2e;
            box-shadow: 0 0 0 2px rgba(191, 139, 46, 0.2);
        }
        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(191, 139, 46, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #bf8b2e;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #bf8b2e;
            box-shadow: 0 0 0 2px rgba(191, 139, 46, 0.2);
        }
        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(191, 139, 46, 0.2);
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
            border: 2px solid #bf8b2e;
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
            border-top: 5px solid #bf8b2e;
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
        <div class="sdg-header">SDG 12 Responsible Consumption and Production</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php
            // Standardized campus dropdown using current_main
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            if ($showCampusDropdown): ?>
                <div class="campus-filter">
                    <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                    <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #bf8b2e; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #bf8b2e; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #bf8b2e; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #bf8b2e; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(191, 139, 46, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.1" style="margin-right: 8px;">
                            <label for="indicator-12.1" style="margin: 0; cursor: pointer; font-weight: 500;">12.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.1.1" style="margin-right: 8px;">
                            <label for="indicator-12.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">12.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.2" style="margin-right: 8px;">
                            <label for="indicator-12.2" style="margin: 0; cursor: pointer; font-weight: 500;">12.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.2.1" style="margin-right: 8px;">
                            <label for="indicator-12.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">12.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.2.2" style="margin-right: 8px;">
                            <label for="indicator-12.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">12.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.2.3" style="margin-right: 8px;">
                            <label for="indicator-12.2.3" style="margin: 0; cursor: pointer; font-weight: 500;">12.2.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.2.4" style="margin-right: 8px;">
                            <label for="indicator-12.2.4" style="margin: 0; cursor: pointer; font-weight: 500;">12.2.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.2.5" style="margin-right: 8px;">
                            <label for="indicator-12.2.5" style="margin: 0; cursor: pointer; font-weight: 500;">12.2.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.2.6" style="margin-right: 8px;">
                            <label for="indicator-12.2.6" style="margin: 0; cursor: pointer; font-weight: 500;">12.2.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.2.7" style="margin-right: 8px;">
                            <label for="indicator-12.2.7" style="margin: 0; cursor: pointer; font-weight: 500;">12.2.7</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.3" style="margin-right: 8px;">
                            <label for="indicator-12.3" style="margin: 0; cursor: pointer; font-weight: 500;">12.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.3.1" style="margin-right: 8px;">
                            <label for="indicator-12.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">12.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.5" style="margin-right: 8px;">
                            <label for="indicator-12.5" style="margin: 0; cursor: pointer; font-weight: 500;">12.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.5.1" style="margin-right: 8px;">
                            <label for="indicator-12.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">12.5.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-12.6" style="margin-right: 8px;">
                            <label for="indicator-12.6" style="margin: 0; cursor: pointer; font-weight: 500;">12.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-12.6.1" style="margin-right: 8px;">
                            <label for="indicator-12.6.1" style="margin: 0; cursor: pointer; font-weight: 500;">12.6.1</label>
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
                        // This is a sub-indicator (e.g., 12.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 12.1)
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
                        // For nested sub-indicators, we need to check if their parent sub-indicator is selected
                        const hasNumberInTitle = /^\d+\.\d+(?:\.\d+)?/.test(subIndicatorTitle);
                        
                        // Special handling for 12.3.1 nested sub-indicators
                        if (subIndicatorTitle.includes('12.3.1.1') || subIndicatorTitle.includes('12.3.1.2') || 
                            subIndicatorTitle.includes('12.3.1.3') || subIndicatorTitle.includes('12.3.1.4')) {
                            // These are nested sub-indicators within 12.3.1
                            // Show if main indicator (12.3) is selected or if 12.3.1 is selected
                            if (isMainSelected || selectedValues.includes('12.3.1')) {
                                subContainer.style.display = 'block';
                            } else {
                                subContainer.style.display = 'none';
                            }
                            return; // Skip the rest of the logic for these nested indicators
                        }
                                
                                if (hasNumberInTitle) {
                                    // This is a main sub-indicator with number (e.g., "12.1.1 Research on Responsible Consumption and Production")
                                    const subIndicatorValue = subIndicatorTitle.split(' ')[0]; // Extract "12.1.1" from "12.1.1 Research on Responsible Consumption and Production"
                                    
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
                                    // This is a nested sub-indicator without number (e.g., "Campus Waste Generation - Amounts")
                                    // For nested sub-indicators, we need to check if their parent sub-indicator is selected
                                    // Find the parent sub-indicator container
                                    const parentSubContainer = subContainer.parentElement.closest('.sub-indicator-container');
                                    if (parentSubContainer) {
                                        const parentTitle = parentSubContainer.querySelector('.sub-indicator-title').textContent.trim();
                                        const parentSubIndicatorValue = parentTitle.split(' ')[0]; // Extract "12.3.1" from "12.3.1 Waste Tracking"
                                        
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
        <h2>Total SDG 12 Points: <span style="color:#BF8B2E;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- Main Indicator 12.1 Container -->
        <div class="main-indicator-container" data-indicator="12.1">
            <div class="main-indicator-title">
                12.1 Research on responsible consumption and production
            </div>
            
            <!-- Sub-indicator 12.1.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.1.1">
                <div class="sub-indicator-title">
                    12.1.1 Research on Responsible Consumption and Production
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
                
                <!-- 12.1.1 – Research on Responsible Consumption and Production -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Research on Responsible Consumption and Production</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of research on responsible consumption and production</td>
                        <td><?php echo count($sdg12_research); ?></td>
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
                    <?php if (!empty($sdg12_research)): ?>
                        <?php foreach ($sdg12_research as $research): ?>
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

        <!-- Main Indicator 12.2 Container -->
        <div class="main-indicator-container" data-indicator="12.2">
            <div class="main-indicator-title">
                12.2 Operational measures
            </div>
            
            <!-- Sub-indicator 12.2.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.2.1">
                <div class="sub-indicator-title">
                    12.2.1 Ethical Sourcing Policy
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
                
                <!-- 12.2.1 – Ethical Sourcing Policy -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Ethical Sourcing Policy</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of ethical sourcing policy</td>
                        <td><?php echo (int)$total_sources; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppas; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Ethical Sourcing PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg12_ppa1_details)): ?>
                        <?php foreach ($sdg12_ppa1_details as $ppa): ?>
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
            
            <!-- Sub-indicator 12.2.2 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.2.2">
                <div class="sub-indicator-title">
                    12.2.2 Policy Waste Disposal – Hazardous Materials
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
                
                <!-- 12.2.2 – Policy Waste Disposal – Hazardous Materials -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Policy Waste Disposal – Hazardous Materials</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of waste disposal policy for hazardous waste</td>
                        <td><?php echo (int)$total_policies_ppa2; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppas_ppa2; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Hazardous Waste PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg12_ppa2_details)): ?>
                        <?php foreach ($sdg12_ppa2_details as $ppa): ?>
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
            
            <!-- Sub-indicator 12.2.3 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.2.3">
                <div class="sub-indicator-title">
                    12.2.3 Policy Waste Disposal – Landfill Policy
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
                
                <!-- 12.2.3 – Policy Waste Disposal – Landfill Policy -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Policy Waste Disposal – Landfill Policy</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of waste disposal policy for landfill waste</td>
                        <td><?php echo (int)$total_policies_ppa3; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppas_ppa3; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Landfill Waste PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg12_ppa3_details)): ?>
                        <?php foreach ($sdg12_ppa3_details as $ppa): ?>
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
            
            <!-- Sub-indicator 12.2.4 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.2.4">
                <div class="sub-indicator-title">
                    12.2.4 Policy for Minimization of Plastic Use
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
                
                <!-- 12.2.4 – Policy for Minimization of Plastic Use -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Policy for Minimization of Plastic Use</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of minimization policy for plastic use</td>
                        <td><?php echo (int)$total_use_ppa4; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppas_ppa4; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Plastic Minimization PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg12_ppa4_details)): ?>
                        <?php foreach ($sdg12_ppa4_details as $ppa): ?>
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
            
            <!-- Sub-indicator 12.2.5 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.2.5">
                <div class="sub-indicator-title">
                    12.2.5 Policy for Minimization of Disposable Items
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
                
                <!-- 12.2.5 – Policy for Minimization of Disposable Items -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Policy for Minimization of Disposable Items</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of minimization policy for disposable items</td>
                        <td><?php echo (int)$total_policies_ppa5; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance to the policy</td>
                        <td><?php echo (int)$total_ppas_ppa5; ?></td>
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
                    <?php if (!empty($sdg12_ppa5_details)): ?>
                        <?php foreach ($sdg12_ppa5_details as $ppa): ?>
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
            
            <!-- Sub-indicator 12.2.6 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.2.6">
                <div class="sub-indicator-title">
                    12.2.6 Disposable Policy: Extensions to Services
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
                
                <!-- 12.2.6 – Disposable Policy: Extensions to Services -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Disposable Policy: Extensions to Services</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of disposable policy for external suppliers</td>
                        <td><?php echo (int)$total_disposable_ppa6; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_policies_ppa6; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Disposable Extension PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg12_ppa6_details)): ?>
                        <?php foreach ($sdg12_ppa6_details as $ppa): ?>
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
            
            <!-- Sub-indicator 12.2.7 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.2.7">
                <div class="sub-indicator-title">
                    12.2.7 Minimization Policies Extended to Suppliers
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
                
                <!-- 12.2.7 – Minimization Policies Extended to Suppliers -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Minimization Policies Extended to Suppliers</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of minimization policy extended to external suppliers</td>
                        <td><?php echo (int)$total_policies_ppa7; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppas_ppa7; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Minimization Extension PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg12_ppa7_details)): ?>
                        <?php foreach ($sdg12_ppa7_details as $ppa): ?>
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

        <!-- Main Indicator 12.3 Container -->
        <div class="main-indicator-container" data-indicator="12.3">
            <div class="main-indicator-title">
                12.3 Proportion of recycled waste
            </div>
            
            <!-- Sub-indicator 12.3.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.3.1">
                <div class="sub-indicator-title">
                    12.3.1 Waste Tracking
                </div>
                
                <!-- 12.3.1.1 Campus Waste Generation - Amounts -->
                <div class="sub-indicator-container" data-sub-indicator="12.3.1.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #BF8B2E;">Campus Waste Generation - Amounts</h4>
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
                            <td colspan="2">Campus Waste Generation - Amounts (per month)</td>
                        </tr>
                        <tr>
                            <th>Waste Type</th>
                            <th>Amount (kg)</th>
                        </tr>
                        <tr>
                            <td>Biodegradable</td>
                            <td><?php echo number_format($total_biodegradable, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Recyclable</td>
                            <td><?php echo number_format($total_recyclable, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Residual</td>
                            <td><?php echo number_format($total_residual, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Agricultural</td>
                            <td><?php echo number_format($total_agricultural, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Special</td>
                            <td><?php echo number_format($total_special, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Industrial</td>
                            <td><?php echo number_format($total_industrial, 2); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($total_biodegradable + $total_recyclable + $total_residual + $total_agricultural + $total_special + $total_industrial, 2); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 12.3.1.2 Campus Waste Generation - Percentages -->
                <div class="sub-indicator-container" data-sub-indicator="12.3.1.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #BF8B2E;">Campus Waste Generation - Percentages</h4>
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
                            <td colspan="2">Campus Waste Generation - Percentages (per month)</td>
                        </tr>
                        <tr>
                            <th>Waste Type</th>
                            <th>% of Total Waste</th>
                        </tr>
                        <tr>
                            <td>Biodegradable</td>
                            <td><?php echo number_format($avg_biodegradable_percentage, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Recyclable</td>
                            <td><?php echo number_format($avg_recyclable_percentage, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Residual</td>
                            <td><?php echo number_format($avg_residual_percentage, 2); ?>%</td>
                        </tr>
                    </table>
                </div>

                <!-- 12.3.1.3 Waste Recycled -->
                <div class="sub-indicator-container" data-sub-indicator="12.3.1.3">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #BF8B2E;">Waste Recycled</h4>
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
                            <td colspan="2">Waste Recycled (per month)</td>
                        </tr>
                        <tr>
                            <th>Month</th>
                            <th>Recycled (kg)</th>
                        </tr>
                        <?php
                        $months = ["January"=>$jan_recycled, "February"=>$feb_recycled, "March"=>$mar_recycled, "April"=>$apr_recycled,
                                "May"=>$may_recycled, "June"=>$jun_recycled, "July"=>$jul_recycled, "August"=>$aug_recycled,
                                "September"=>$sep_recycled, "October"=>$oct_recycled, "November"=>$nov_recycled, "December"=>$dec_recycled];

                        foreach ($months as $month => $value) {
                            echo "<tr><td>$month</td><td>" . number_format($value, 2) . "</td></tr>";
                        }
                        ?>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($total_recycled, 2); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 12.3.1.4 Waste Sent to Landfill -->
                <div class="sub-indicator-container" data-sub-indicator="12.3.1.4">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #BF8B2E;">Waste Sent to Landfill</h4>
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
                            <td colspan="2">Waste Sent to Landfill (per month)</td>
                        </tr>
                        <tr>
                            <th>Month</th>
                            <th>Landfilled (kg)</th>
                        </tr>
                        <?php
                        $landfill_months = ["January"=>$jan_landfill, "February"=>$feb_landfill, "March"=>$mar_landfill, "April"=>$apr_landfill,
                                            "May"=>$may_landfill, "June"=>$jun_landfill, "July"=>$jul_landfill, "August"=>$aug_landfill,
                                            "September"=>$sep_landfill, "October"=>$oct_landfill, "November"=>$nov_landfill, "December"=>$dec_landfill];

                        foreach ($landfill_months as $month => $value) {
                            echo "<tr><td>$month</td><td>" . number_format($value, 2) . "</td></tr>";
                        }
                        ?>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($total_landfill, 2); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 12.3.1.5 Total Campus Income from Recyclables -->
                <div class="sub-indicator-container" data-sub-indicator="12.3.1.5">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #BF8B2E;">Income from Recyclables</h4>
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
                            <td colspan="2">Income from Recyclables (per month)</td>
                        </tr>
                        <tr>
                            <th>Month</th>
                            <th>Income</th>
                        </tr>
                        <?php
                        $income_months = [
                            "January"=>$jan_income, "February"=>$feb_income, "March"=>$mar_income, "April"=>$apr_income,
                            "May"=>$may_income, "June"=>$jun_income, "July"=>$jul_income, "August"=>$aug_income,
                            "September"=>$sep_income, "October"=>$oct_income, "November"=>$nov_income, "December"=>$dec_income
                        ];

                        $income_total = 0;
                        foreach ($income_months as $month => $value) {
                            $amount = (float)$value;
                            $income_total += $amount;
                            echo "<tr><td>$month</td><td>" . number_format($amount, 2) . "</td></tr>";
                        }
                        ?>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($income_total, 2); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 12.3.1.5 Campus Waste Management Statistics -->
                <div class="sub-indicator-container" data-sub-indicator="12.3.1.6">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #BF8B2E;">Campus Waste Management Statistics</h4>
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
                            <td colspan="2">Campus Waste Management Statistics</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Percentage (%)</th>
                        </tr>
                        <tr>
                            <td>Total campus waste recycled</td>
                            <td><?php echo number_format((float)$avg_recycled_percentage, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Total campus waste to landfill</td>
                            <td><?php echo number_format((float)$avg_landfill_percentage, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Main Indicator 12.5 Container -->
        <div class="main-indicator-container" data-indicator="12.5">
            <div class="main-indicator-title">
                12.5 Campus Procurement
            </div>
            
            <!-- Sub-indicator 12.5.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.5.1">
                <div class="sub-indicator-title">
                    12.5.1 Campus Procurement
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
                        <td colspan="2">Campus Procurement</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Total Amount Incurred</th>
                    </tr>
                    <tr>
                        <td>Common-Use Supplies and Equipment (CSE)</td>
                        <td><?php echo number_format((float)$total_cse, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Non-CSE Goods</td>
                        <td><?php echo number_format((float)$total_non_cse, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Infrastructure Projects</td>
                        <td><?php echo number_format((float)$total_infrac_proj, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Services</td>
                        <td><?php echo number_format((float)$total_service, 2); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Main Indicator 12.6 Container -->
        <div class="main-indicator-container" data-indicator="12.6">
            <div class="main-indicator-title">
                12.6 Responsible consumption and production in the community
            </div>
            
            <!-- Sub-indicator 12.6.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="12.6.1">
                <div class="sub-indicator-title">
                    12.6.1 Responsible Consumption and Production in the Community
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
                        <td colspan="2">Responsible Consumption and Production in the Community</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of extension PPAs related to responsible consumption and production</td>
                        <td><?php echo (int)$total_extension_ppas_responsible_consumption; ?></td>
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
                    <?php if (!empty($sdg12_ppa8_details)): ?>
                        <?php foreach ($sdg12_ppa8_details as $ppa): ?>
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

    <a href="../tabulation.php" class="sdg12-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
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
                    color: #BF8B2E;
                    height: 300px;
                    min-height: 200px;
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
                        
                        // Skip only rows whose label is exactly "Total" (not phrases containing it)
                        if (label.trim().toLowerCase() === 'total') {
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
                canvas.style.maxHeight = '400px';
                chartContainer.appendChild(canvas);
                
                // Create chart
                const ctx = canvas.getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: chartData.map(item => item.label.length > 30 ? item.label.substring(0, 30) + '...' : item.label),
                        datasets: [{
                            label: title,
                            data: chartData.map(item => item.value),
                            backgroundColor: [
                                'rgba(191, 139, 46, 0.8)',
                                'rgba(230, 126, 34, 0.8)',
                                'rgba(52, 152, 219, 0.8)',
                                'rgba(155, 89, 182, 0.8)',
                                'rgba(46, 204, 113, 0.8)',
                                'rgba(231, 76, 60, 0.8)'
                            ],
                            borderColor: [
                                'rgba(191, 139, 46, 1)',
                                'rgba(230, 126, 34, 1)',
                                'rgba(52, 152, 219, 1)',
                                'rgba(155, 89, 182, 1)',
                                'rgba(46, 204, 113, 1)',
                                'rgba(231, 76, 60, 1)'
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
                                color: '#BF8B2E'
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
                                    color: '#BF8B2E'
                                }
                            },
                            x: {
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                ticks: {
                                    color: '#BF8B2E',
                                    maxRotation: 45,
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
                const exportUrl = `../sdg_export/sdg12export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                
                // Trigger download
                window.open(exportUrl, '_blank');
            }
        });
    });
    </script>
</body>
</html> 