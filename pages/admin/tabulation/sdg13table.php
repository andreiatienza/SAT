<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg13_report_backend.php");

// Fetch points per indicator and total points for SDG 13
function get_sdg13_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 13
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
                WHERE i.sdg_ID = 13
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
                WHERE i.sdg_ID = 13
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 13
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
list($indicatorPoints, $totalPoints) = get_sdg13_points($selectedYear, $selectedCampus, $sessionCampus);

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
    <title>SDG 13 Tabulation</title>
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
            background: #3F7E44;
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
            border: 2px solid #3F7E44;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #2d5a30;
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
            background: #3F7E44;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(63, 126, 68, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg13-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #3F7E44;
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
        .sdg13-back-btn:hover {
            background: #2d5a30;
            color: #fff;
            text-decoration: none;
        }
        .sdg13-back-btn i {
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
            background-color: #3F7E44;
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
            border: 1px solid #eee;
            border-radius: 4px;
            background-color: #fff;
        }
        
        /* Nested sub-indicator containers (inside main sub-indicators) should remain invisible and have no margin */
        .sub-indicator-container .sub-indicator-container {
            border: 1px solid transparent;
            margin: 0;
        }
        
        .sub-indicator-title {
            color: #3F7E44;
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
            border-color: #3F7E44;
        }
        
        .view-toggle-icon:hover {
            border-color: #3F7E44;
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
            background: #3F7E44;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #3F7E44;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #3F7E44;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #3F7E44;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #3F7E44;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #3F7E44;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #3F7E44;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #3F7E44;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #3F7E44;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #3F7E44;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(63, 126, 68, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #3F7E44;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #3F7E44;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #3F7E44;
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
            color: #3F7E44;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #3F7E44;
            background: #f8f9fa;
            color: #3F7E44;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
        
        /* Enhanced CSS Effects for SDG 13 */
        .filter-container {
            transition: all 0.3s ease;
        }
        
        /* Hover effects for select elements */
        .filter-container select:hover {
            border-color: #3f7e44;
        }
        
        .filter-container select:focus {
            border-color: #3f7e44;
            box-shadow: 0 0 0 2px rgba(63, 126, 68, 0.2);
        }
        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(63, 126, 68, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #3f7e44;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #3f7e44;
            box-shadow: 0 0 0 2px rgba(63, 126, 68, 0.2);
        }
        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(63, 126, 68, 0.2);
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
            border: 2px solid #3f7e44;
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
            border-top: 5px solid #3f7e44;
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
        <div class="sdg-header">SDG 13 Climate Action</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #3f7e44; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #3f7e44; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #3f7e44; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #3f7e44; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(63, 126, 68, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.1" style="margin-right: 8px;">
                            <label for="indicator-13.1" style="margin: 0; cursor: pointer; font-weight: 500;">13.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.1.1" style="margin-right: 8px;">
                            <label for="indicator-13.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">13.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.2" style="margin-right: 8px;">
                            <label for="indicator-13.2" style="margin: 0; cursor: pointer; font-weight: 500;">13.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.2.1" style="margin-right: 8px;">
                            <label for="indicator-13.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">13.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.3" style="margin-right: 8px;">
                            <label for="indicator-13.3" style="margin: 0; cursor: pointer; font-weight: 500;">13.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.3.1" style="margin-right: 8px;">
                            <label for="indicator-13.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">13.3.1</label>
                        </div>

                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.3.3" style="margin-right: 8px;">
                            <label for="indicator-13.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">13.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.3.4" style="margin-right: 8px;">
                            <label for="indicator-13.3.4" style="margin: 0; cursor: pointer; font-weight: 500;">13.3.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.3.5" style="margin-right: 8px;">
                            <label for="indicator-13.3.5" style="margin: 0; cursor: pointer; font-weight: 500;">13.3.5</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.4" style="margin-right: 8px;">
                            <label for="indicator-13.4" style="margin: 0; cursor: pointer; font-weight: 500;">13.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.4.1" style="margin-right: 8px;">
                            <label for="indicator-13.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">13.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.4.2" style="margin-right: 8px;">
                            <label for="indicator-13.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">13.4.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.4.3" style="margin-right: 8px;">
                            <label for="indicator-13.4.3" style="margin: 0; cursor: pointer; font-weight: 500;">13.4.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.4.4" style="margin-right: 8px;">
                            <label for="indicator-13.4.4" style="margin: 0; cursor: pointer; font-weight: 500;">13.4.4</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-13.5" style="margin-right: 8px;">
                            <label for="indicator-13.5" style="margin: 0; cursor: pointer; font-weight: 500;">13.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-13.5.1" style="margin-right: 8px;">
                            <label for="indicator-13.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">13.5.1</label>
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
                        // This is a sub-indicator (e.g., 13.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 13.1)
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
                                    // This is a main sub-indicator with number (e.g., "13.1.1 Research on Climate Action")
                                    const subIndicatorValue = subIndicatorTitle.split(' ')[0]; // Extract "13.1.1" from "13.1.1 Research on Climate Action"
                                    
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
                                    // This is a nested sub-indicator without number (e.g., "Low Carbon Energy Summary")
                                    // For nested sub-indicators, we need to check if their parent sub-indicator is selected
                                    // Find the parent sub-indicator container
                                    const parentSubContainer = subContainer.parentElement.closest('.sub-indicator-container');
                                    if (parentSubContainer) {
                                        const parentTitle = parentSubContainer.querySelector('.sub-indicator-title').textContent.trim();
                                        const parentSubIndicatorValue = parentTitle.split(' ')[0]; // Extract "13.2.1" from "13.2.1 Low Carbon Energy Tracking and Usage"
                                        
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
        <h2>Total SDG 13 Points: <span style="color:#3F7E44;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- Main Indicator 13.1 Container -->
        <div class="main-indicator-container" data-indicator="13.1">
            <div class="main-indicator-title">
                13.1 Research on climate action
            </div>
            
            <!-- Sub-indicator 13.1.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.1.1">
                <div class="sub-indicator-title">
                    13.1.1 Research on Climate Action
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
                
                <!-- 13.1.1 – Research on Climate Action -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Research on Climate Action</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of research on climate action</td>
                        <td><?php echo count($sdg13_research); ?></td>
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
                    <?php if (!empty($sdg13_research)): ?>
                        <?php foreach ($sdg13_research as $research): ?>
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

        <!-- Main Indicator 13.2 Container -->
        <div class="main-indicator-container" data-indicator="13.2">
            <div class="main-indicator-title">
                13.2 Low-carbon energy use
            </div>
            
            <!-- Sub-indicator 13.2.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.2.1">
                <div class="sub-indicator-title">
                    13.2.1 Low Carbon Energy Tracking and Usage
                </div>

                <!-- 13.2.1.2 Monthly Energy Generated -->
                <div class="sub-indicator-container" data-sub-indicator="13.2.1.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #3F7E44;">Monthly Energy Generated</h4>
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
                            <td colspan="2">Monthly Breakdown – Energy Generated (kWh)</td>
                        </tr>
                        <tr>
                            <th>Month</th>
                            <th>Generated (kWh)</th>
                        </tr>
                        <?php
                        $months = [
                            'January' => $gen_jan,
                            'February' => $gen_feb,
                            'March' => $gen_mar,
                            'April' => $gen_apr,
                            'May' => $gen_may,
                            'June' => $gen_jun,
                            'July' => $gen_jul,
                            'August' => $gen_aug,
                            'September' => $gen_sep,
                            'October' => $gen_oct,
                            'November' => $gen_nov,
                            'December' => $gen_dec,
                        ];

                        foreach ($months as $month => $gen) {
                            echo "<tr>
                                    <td>{$month}</td>
                                    <td>" . number_format((float)$gen, 2) . "</td>
                                </tr>";
                        }
                        ?>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($gen_jan + $gen_feb + $gen_mar + $gen_apr + $gen_may + $gen_jun + $gen_jul + $gen_aug + $gen_sep + $gen_oct + $gen_nov + $gen_dec, 2); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 13.2.1.3 Monthly Energy Utilized -->
                <div class="sub-indicator-container" data-sub-indicator="13.2.1.3">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #3F7E44;">Monthly Energy Utilized</h4>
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
                            <td colspan="2">Monthly Breakdown – Energy Utilized (kWh)</td>
                        </tr>
                        <tr>
                            <th>Month</th>
                            <th>Utilized (kWh)</th>
                        </tr>
                        <?php
                        $utilized_months = [
                            'January' => $uti_jan,
                            'February' => $uti_feb,
                            'March' => $uti_mar,
                            'April' => $uti_apr,
                            'May' => $uti_may,
                            'June' => $uti_jun,
                            'July' => $uti_jul,
                            'August' => $uti_aug,
                            'September' => $uti_sep,
                            'October' => $uti_oct,
                            'November' => $uti_nov,
                            'December' => $uti_dec,
                        ];

                        foreach ($utilized_months as $month => $uti) {
                            echo "<tr>
                                    <td>{$month}</td>
                                    <td>" . number_format((float)$uti, 2) . "</td>
                                </tr>";
                        }
                        ?>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($uti_jan + $uti_feb + $uti_mar + $uti_apr + $uti_may + $uti_jun + $uti_jul + $uti_aug + $uti_sep + $uti_oct + $uti_nov + $uti_dec, 2); ?></strong></td>
                        </tr>
                    </table>
                </div>

                <!-- 13.2.1.4 Total Equivalent Amount of Consumption -->
                <div class="sub-indicator-container" data-sub-indicator="13.2.1.4">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #3F7E44;">Total Equivalent Amount of Consumption</h4>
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
                            <td colspan="2">Total Equivalent Amount of Consumption</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total equivalent amount of consumption (in Php)</td>
                            <td>₱<?php echo number_format((float)$total_consump, 2); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 13.2.1.5 Percentage of Campus Total Energy from Low Carbon Sources -->
                <div class="sub-indicator-container" data-sub-indicator="13.2.1.5">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #3F7E44;">Percentage of Campus Total Energy from Low Carbon Sources</h4>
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
                            <td colspan="2">Percentage of Campus Total Energy from Low Carbon Sources</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Percentage of campus total energy used was from low carbon sources</td>
                            <td><?php echo number_format((float)$avg_percent_energy, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Main Indicator 13.3 Container -->
        <div class="main-indicator-container" data-indicator="13.3">
            <div class="main-indicator-title">
                13.3 Environmental education measures
            </div>
            
            <!-- Sub-indicator 13.3.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.3.1">
                <div class="sub-indicator-title">
                    13.3.1 Local Education Programme on Climate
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
                
                <!-- 13.3.1 – Local Education Programme on Climate -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Local Education Programme on Climate</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of local education programmes on climate change</td>
                        <td><?php echo (int)$sdg13_ppa1_total_local_education_climate_change; ?></td>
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
                    <?php if (!empty($sdg13_ppa1_details)): ?>
                        <?php foreach ($sdg13_ppa1_details as $ppa): ?>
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
            
            <!-- Sub-indicator 13.3.3 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.3.3">
                <div class="sub-indicator-title">
                    13.3.3 Co-operative Planning for Climate Change Disasters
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
                
                <!-- 13.3.3 – Co-operative Planning for Climate Change Disasters -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Co-operative Planning for Climate Change Disasters</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of partnerships/engagements with LGU in planning for climate change induced disasters</td>
                        <td><?php echo (int)$sdg13_ppa2_total_partnerships; ?></td>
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
                    <?php if (!empty($sdg13_ppa2_details)): ?>
                        <?php foreach ($sdg13_ppa2_details as $ppa): ?>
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
            
            <!-- Sub-indicator 13.3.4 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.3.4">
                <div class="sub-indicator-title">
                    13.3.4 Inform and Support Government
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
                
                <!-- 13.3.4 – Inform and Support Government -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Inform and Support Government</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of partnerships/engagements with LGU for risk warning and monitoring</td>
                        <td><?php echo (int)$sdg13_ppa3_total_partnerships; ?></td>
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
                    <?php if (!empty($sdg13_ppa3_details)): ?>
                        <?php foreach ($sdg13_ppa3_details as $ppa): ?>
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
            
            <!-- Sub-indicator 13.3.5 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.3.5">
                <div class="sub-indicator-title">
                    13.3.5 Environmental Education Collaborate with NGO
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
                
                <!-- 13.3.5 – Environmental Education Collaborate with NGO -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Environmental Education Collaborate with NGO</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs in environmental education implemented in partnership with NGO</td>
                        <td><?php echo (int)$sdg13_ppa4_total_education_ngos; ?></td>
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
                    <?php if (!empty($sdg13_ppa4_details)): ?>
                        <?php foreach ($sdg13_ppa4_details as $ppa): ?>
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

        <!-- Main Indicator 13.4 Container -->
        <div class="main-indicator-container" data-indicator="13.4">
            <div class="main-indicator-title">
                13.4 Disaster risk reduction management
            </div>
            
            <!-- Sub-indicator 13.4.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.4.1">
                <div class="sub-indicator-title">
                    13.4.1 Programs Relative to DRRM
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
                
                <!-- 13.4.1 – Programs Relative to DRRM -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Programs Relative to DRRM</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs for DRRM</td>
                        <td><?php echo (int)$sdg13_ppa5_total_drrm; ?></td>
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
                    <?php if (!empty($sdg13_ppa5_details)): ?>
                        <?php foreach ($sdg13_ppa5_details as $ppa): ?>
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
            
            <!-- Sub-indicator 13.4.2 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.4.2">
                <div class="sub-indicator-title">
                    13.4.2 Available Technology for DRRM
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
                
                <!-- 13.4.2 – Available Technology for DRRM -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Available Technology for DRRM</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of available technology</td>
                        <td><?php echo (int)$total_avail_techno; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Technology Details</td>
                    </tr>
                    <tr>
                        <th>Name/Title of Technology</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($avail_techno_details)): ?>
                        <?php foreach ($avail_techno_details as $tech): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($tech['title']); ?></td>
                                <td><?php echo htmlspecialchars($tech['description']); ?></td>
                                <td><?php echo htmlspecialchars($tech['cost']); ?></td>
                                <td><?php echo htmlspecialchars($tech['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No technology data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Sub-indicator 13.4.3 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.4.3">
                <div class="sub-indicator-title">
                    13.4.3 Proportion of Students Living in Disaster-Prone Areas
                </div>
                
                <!-- 13.4.3.1 Total Students in Disaster-Prone Areas -->
                <div class="sub-indicator-container" data-sub-indicator="13.4.3.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #3F7E44;">Students in Disaster-Prone Areas</h4>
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
                            <td colspan="2">Total Students in Disaster-Prone Areas</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of students living in disaster-prone areas</td>
                            <td><?php echo (int)$total_prone_disasters; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 13.4.3.2 Percentage of Students in Disaster-Prone Areas -->
                <div class="sub-indicator-container" data-sub-indicator="13.4.3.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #3F7E44;">Percentage of Students in Disaster-Prone Areas</h4>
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
                            <td colspan="2">Percentage of Students in Disaster-Prone Areas</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Percentage of total student population</td>
                            <td><?php echo number_format((float)$percentage_stud_disaster, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Sub-indicator 13.4.4 Container -->
            <div class="sub-indicator-container" data-sub-indicator="13.4.4">
                <div class="sub-indicator-title">
                    13.4.4 Proportion of Employees Living in Disaster-Prone Areas
                </div>
                
                <!-- 13.4.4.1 Total Employees in Disaster-Prone Areas -->
                <div class="sub-indicator-container" data-sub-indicator="13.4.4.1">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #3F7E44;">Employees in Disaster-Prone Areas</h4>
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
                            <td colspan="2">Total Employees in Disaster-Prone Areas</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of employees living in disaster-prone areas</td>
                            <td><?php echo (int)$total_emp_prone_disasters; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- 13.4.4.2 Percentage of Employees in Disaster-Prone Areas -->
                <div class="sub-indicator-container" data-sub-indicator="13.4.4.2">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #3F7E44;">Percentage of Employees in Disaster-Prone Areas</h4>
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
                            <td colspan="2">Percentage of Employees in Disaster-Prone Areas</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Percentage of total employee population</td>
                            <td><?php echo number_format((float)$percentage_emp_disaster, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Main Indicator 13.5 Container -->
        <div class="main-indicator-container" data-indicator="13.5">
            <div class="main-indicator-title">
                13.5 Commitment to carbon neutral campus
            </div>
            
            <!-- Sub-indicator 13.5.1 Container (Parent) -->
            <div class="sub-indicator-container" data-indicator="13.5.1">
                <div class="sub-indicator-title">
                    13.5.1 Commitment to Carbon Neutral Campus
                </div>

                <!-- Nested container for main question -->
                <div class="sub-indicator-container" data-sub-indicator="13.5.1-main">
                    <div class="sub-indicator-title">
                        Commitment to Carbon Neutral Campus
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
                            <td colspan="2">Commitment to Carbon Neutral Campus</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Response</th>
                        </tr>
                        <tr>
                            <td>Does your campus have a commitment to be a carbon neutral campus?</td>
                            <td><?php echo htmlspecialchars($ppa6_is_carbon_neutral); ?></td>
                        </tr>
                    </table>
                </div> <!-- End 13.5.1-main -->

                <!-- Nested container for total and PPA details -->
                <div class="sub-indicator-container" data-sub-indicator="13.5.1-ppas">
                    <div class="sub-indicator-title">
                        Total number of PPAs and Implemented PPAs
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
                            <td colspan="2">Total number of PPAs</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of PPAs implemented in accordance to the commitment</td>
                            <td><?php echo (int)$ppa6_total_ppa; ?></td>
                        </tr>
                    </table>

                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="4">Implemented PPAs</td>
                        </tr>
                        <tr>
                            <th>Title of the PPA</th>
                            <th>Short Description</th>
                            <th>Total Cost</th>
                            <th>Fund Source</th>
                        </tr>
                        <?php if (!empty($ppa6_details)): ?>
                            <?php foreach ($ppa6_details as $ppa): ?>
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
                </div> <!-- End 13.5.1-ppas -->
            </div>
        </div>
    </div>

    <a href="../tabulation.php" class="sdg13-back-btn">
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
                    color: #3F7E44;
                    height: 10px;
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
                        
                        // Skip "Total" row for chart visualization in 13.2.1.2 and 13.2.1.3 sections
                        const containerTitle = container.querySelector('.sub-indicator-title h4')?.textContent || container.querySelector('.sub-indicator-title')?.textContent || '';
                        if ((label === 'Total' || label.includes('Total')) && 
                            (containerTitle.includes('Monthly Energy Generated') || containerTitle.includes('Monthly Energy Utilized'))) {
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
                        labels: chartData.map(item => item.label),
                        datasets: [{
                            label: title,
                            data: chartData.map(item => item.value),
                            backgroundColor: [
                                'rgba(63, 126, 68, 0.8)',
                                'rgba(52, 152, 219, 0.8)',
                                'rgba(155, 89, 182, 0.8)',
                                'rgba(46, 204, 113, 0.8)',
                                'rgba(230, 126, 34, 0.8)',
                                'rgba(231, 76, 60, 0.8)',
                                'rgba(26, 188, 156, 0.8)',
                                'rgba(241, 196, 15, 0.8)',
                                'rgba(142, 68, 173, 0.8)',
                                'rgba(52, 73, 94, 0.8)',
                                'rgba(211, 84, 0, 0.8)',
                                'rgba(192, 57, 43, 0.8)'
                            ],
                            borderColor: [
                                'rgba(63, 126, 68, 1)',
                                'rgba(52, 152, 219, 1)',
                                'rgba(155, 89, 182, 1)',
                                'rgba(46, 204, 113, 1)',
                                'rgba(230, 126, 34, 1)',
                                'rgba(231, 76, 60, 1)',
                                'rgba(26, 188, 156, 1)',
                                'rgba(241, 196, 15, 1)',
                                'rgba(142, 68, 173, 1)',
                                'rgba(52, 73, 94, 1)',
                                'rgba(211, 84, 0, 1)',
                                'rgba(192, 57, 43, 1)'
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
                                color: '#3F7E44'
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
                                    color: '#3F7E44'
                                }
                            },
                            x: {
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                ticks: {
                                    color: '#3F7E44',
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
                    const subIndicatorMatch = subIndicatorTitle.match(/^(\d+\.\d+(?:\.\d+)*)/);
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
                const exportUrl = `../sdg_export/sdg13export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                
                // Trigger download
                window.open(exportUrl, '_blank');
            }
        });
    });
    </script>
</body>
</html> 