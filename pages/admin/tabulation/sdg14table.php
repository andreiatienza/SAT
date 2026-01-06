<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg14_report_backend.php");

// Fetch points per indicator and total points for SDG 14
function get_sdg14_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    // Handle different campus filter values
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        // Show all campuses data
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 14
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        // Show aggregated data for Pablo Borbon and its sub-campuses
        $campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ($placeholders)
                WHERE i.sdg_ID = 14
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        // Show aggregated data for Alangilan and its sub-campuses
        $campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ($placeholders)
                WHERE i.sdg_ID = 14
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } else {
        // Show data for specific campus
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 14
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
list($indicatorPoints, $totalPoints) = get_sdg14_points($selectedYear, $selectedCampus, $sessionCampus);

$main_campuses = [
    'PABLO BORBON' => ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'],
    'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
    'LIPA' => ['LIPA'],
    'MALVAR' => ['MALVAR'],
    'NASUGBU' => ['NASUGBU'],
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
    <title>SDG 14 Tabulation</title>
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
            background: #0A97D9;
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
            border: 2px solid #0A97D9;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #0878b0;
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
            background: #0A97D9;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(10, 151, 217, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg14-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #0A97D9;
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
        .sdg14-back-btn:hover {
            background: #0878b0;
            color: #fff;
            text-decoration: none;
        }
        .sdg14-back-btn i {
            font-size: 1.2rem;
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
        
        .main-indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .main-indicator-title {
            background-color: #0A97D9;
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
            color: #0A97D9;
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
            border-color: #0A97D9;
        }
        
        .view-toggle-icon:hover {
            border-color: #0A97D9;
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
            background: #0A97D9;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #0A97D9;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #0A97D9;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #0A97D9;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #0A97D9;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #0A97D9;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #0A97D9;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #0A97D9;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #0A97D9;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #0A97D9;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(10, 151, 217, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #0A97D9;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #0A97D9;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #0A97D9;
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
            color: #0A97D9;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #0A97D9;
            background: #f8f9fa;
            color: #0A97D9;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
        
        /* Enhanced CSS Effects for SDG 14 */
        .filter-container {
            transition: all 0.3s ease;
        }
        
        /* Hover effects for select elements */
        .filter-container select:hover {
            border-color: #0a97d9;
        }
        
        .filter-container select:focus {
            border-color: #0a97d9;
            box-shadow: 0 0 0 2px rgba(10, 151, 217, 0.2);
        }
        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(10, 151, 217, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #0a97d9;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #0a97d9;
            box-shadow: 0 0 0 2px rgba(10, 151, 217, 0.2);
        }
        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(10, 151, 217, 0.2);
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
            border: 2px solid #0a97d9;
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
            border-top: 5px solid #0a97d9;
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
        <div class="sdg-header">SDG 14 Life Below Water</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #0a97d9; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
            <!-- Campus filter is hidden for single-campus users (LIPA, MALVAR, NASUGBU) -->
            <div class="year-filter">
                <label for="yearFilter" style="font-weight:600; margin-left:20px; color: #444; font-size: 14px;">Filter by Year:</label>
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #0a97d9; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #0a97d9; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #0a97d9; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(10, 151, 217, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.1" style="margin-right: 8px;">
                            <label for="indicator-14.1" style="margin: 0; cursor: pointer; font-weight: 500;">14.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.1.1" style="margin-right: 8px;">
                            <label for="indicator-14.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">14.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.2" style="margin-right: 8px;">
                            <label for="indicator-14.2" style="margin: 0; cursor: pointer; font-weight: 500;">14.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.2.1" style="margin-right: 8px;">
                            <label for="indicator-14.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">14.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.2.2" style="margin-right: 8px;">
                            <label for="indicator-14.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">14.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.2.3" style="margin-right: 8px;">
                            <label for="indicator-14.2.3" style="margin: 0; cursor: pointer; font-weight: 500;">14.2.3</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.3" style="margin-right: 8px;">
                            <label for="indicator-14.3" style="margin: 0; cursor: pointer; font-weight: 500;">14.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.3.1" style="margin-right: 8px;">
                            <label for="indicator-14.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">14.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.3.2" style="margin-right: 8px;">
                            <label for="indicator-14.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">14.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.3.3" style="margin-right: 8px;">
                            <label for="indicator-14.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">14.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.3.4" style="margin-right: 8px;">
                            <label for="indicator-14.3.4" style="margin: 0; cursor: pointer; font-weight: 500;">14.3.4</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.4" style="margin-right: 8px;">
                            <label for="indicator-14.4" style="margin: 0; cursor: pointer; font-weight: 500;">14.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.4.1" style="margin-right: 8px;">
                            <label for="indicator-14.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">14.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.4.2" style="margin-right: 8px;">
                            <label for="indicator-14.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">14.4.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.4.3" style="margin-right: 8px;">
                            <label for="indicator-14.4.3" style="margin: 0; cursor: pointer; font-weight: 500;">14.4.3</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.5" style="margin-right: 8px;">
                            <label for="indicator-14.5" style="margin: 0; cursor: pointer; font-weight: 500;">14.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.5.1" style="margin-right: 8px;">
                            <label for="indicator-14.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">14.5.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.5.2" style="margin-right: 8px;">
                            <label for="indicator-14.5.2" style="margin: 0; cursor: pointer; font-weight: 500;">14.5.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.5.3" style="margin-right: 8px;">
                            <label for="indicator-14.5.3" style="margin: 0; cursor: pointer; font-weight: 500;">14.5.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.5.4" style="margin-right: 8px;">
                            <label for="indicator-14.5.4" style="margin: 0; cursor: pointer; font-weight: 500;">14.5.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-14.5.5" style="margin-right: 8px;">
                            <label for="indicator-14.5.5" style="margin: 0; cursor: pointer; font-weight: 500;">14.5.5</label>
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
                    
                    // Check/uncheck all other checkboxes
                    const allCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators)');
                    allCheckboxes.forEach(cb => {
                        cb.checked = checkbox.checked;
                    });
                } else {
                    // Handle individual checkbox
                    const allCheckbox = document.getElementById('all-indicators');
                    const checkedIndividualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators):checked');
                    
                    // If this checkbox is being checked and all others are checked, check "All"
                    if (checkbox.checked && checkedIndividualCheckboxes.length === document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators)').length) {
                        allCheckbox.checked = true;
                    } else if (!checkbox.checked) {
                        // If this checkbox is being unchecked, uncheck "All"
                        allCheckbox.checked = false;
                    }
                }
                
                // Update button text and visible indicators
                updateButtonText();
                updateVisibleIndicators();
            }
            
            function updateAllCheckboxState() {
                const allCheckbox = document.getElementById('all-indicators');
                const individualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators)');
                const checkedIndividualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators):checked');
                
                if (checkedIndividualCheckboxes.length === individualCheckboxes.length) {
                    allCheckbox.checked = true;
                    allCheckbox.disabled = false;
                } else if (checkedIndividualCheckboxes.length === 0) {
                    allCheckbox.checked = false;
                    allCheckbox.disabled = true;
                } else {
                    allCheckbox.checked = false;
                    allCheckbox.disabled = false;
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
                                const titleText = (subContainer.querySelector('.sub-indicator-title')?.textContent || '').trim();
                                const titleMatch = titleText.match(/^(\d+\.\d+(?:\.\d+)*)/);
                                const titleNumber = titleMatch ? titleMatch[1] : '';

                                if (isMainSelected) {
                                    subContainer.style.display = 'block';
                                    return;
                                }

                                if (subIndicatorDataValue) {
                                    // Exact selection (e.g., 14.1.1 or 14.4.1-main)
                                    if (selectedValues.includes(subIndicatorDataValue)) {
                                        subContainer.style.display = 'block';
                                        return;
                                    }

                                    // Dash-nested (e.g., 14.4.1-main, 14.4.1-ppas, 14.5.5-strategies)
                                    if (subIndicatorDataValue.includes('-')) {
                                        const parentSubIndicator = subIndicatorDataValue.split('-')[0];
                                        subContainer.style.display = selectedValues.includes(parentSubIndicator) ? 'block' : 'none';
                                        return;
                                    }

                                    // Dot-nested (e.g., 14.2.2.1)
                                    if (subIndicatorDataValue.includes('.')) {
                                        const parentSubIndicator = subIndicatorDataValue.substring(0, subIndicatorDataValue.lastIndexOf('.'));
                                        subContainer.style.display = selectedValues.includes(parentSubIndicator) ? 'block' : 'none';
                                        return;
                                    }
                                }

                                // Fallback to title-derived number if no data-sub-indicator
                                if (titleNumber) {
                                    if (selectedValues.includes(titleNumber)) {
                                        subContainer.style.display = 'block';
                                        return;
                                    }
                                    if (titleNumber.includes('.')) {
                                        const parentFromTitle = titleNumber.substring(0, titleNumber.lastIndexOf('.'));
                                        subContainer.style.display = selectedValues.includes(parentFromTitle) ? 'block' : 'none';
                                        return;
                                    }
                                }

                                // Hide by default
                                subContainer.style.display = 'none';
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
        <h2>Total SDG 14 Points: <span style="color:#0A97D9;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- Main Indicator 14.1 Container -->
        <div class="main-indicator-container" data-indicator="14.1">
            <div class="main-indicator-title">
                14.1 Research on life below water
            </div>
            
            <!-- Sub-indicator 14.1.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.1.1">
                <div class="sub-indicator-title">
                    14.1.1 Research on Life Below Water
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
                
                <!-- 14.1.1 – Research on Life Below Water -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Research on Life Below Water</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                    <tr>
                        <td>Total number of research on life below water</td>
                        <td><?php echo count($sdg14_research); ?></td>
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
                    <?php if (!empty($sdg14_research)): ?>
                        <?php foreach ($sdg14_research as $research): ?>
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

        <!-- Main Indicator 14.2 Container -->
        <div class="main-indicator-container" data-indicator="14.2">
            <div class="main-indicator-title">
                14.2 Supporting aquatic ecosystems through education
            </div>
            
            <!-- Sub-indicator 14.2.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.2.1">
                <div class="sub-indicator-title">
                    14.2.1 Fresh-water Ecosystems (Community Outreach)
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
                
                <!-- 14.2.1 – Fresh-water Ecosystems (Community Outreach) -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Fresh-water Ecosystems (Community Outreach)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of educational programs on freshwater ecosystems for the community</td>
                        <td><?php echo (int)$total_educational_programs; ?></td>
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
                    <?php if (!empty($sdg14_ppa1_details)): ?>
                        <?php foreach ($sdg14_ppa1_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align: center;">No PPA data available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Sub-indicator 14.2.2 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.2.2">
                <div class="sub-indicator-title">
                    14.2.2 Sustainable Fisheries (Community Outreach)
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
                
                <!-- 14.2.2 – Sustainable Fisheries (Community Outreach) -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Sustainable Fisheries (Community Outreach)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of educational programs on sustainable fisheries for the community</td>
                        <td><?php echo (int)$total_educational_programs_fish; ?></td>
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
                    <?php if (!empty($sdg14_ppa2_details)): ?>
                        <?php foreach ($sdg14_ppa2_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align: center;">No PPA data available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Sub-indicator 14.2.3 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.2.3">
                <div class="sub-indicator-title">
                    14.2.3 Overfishing (Community Outreach)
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
                
                <!-- 14.2.3 – Overfishing (Community Outreach) -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Overfishing (Community Outreach)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of educational programs addressing overfishing</td>
                        <td><?php echo (int)$total_educational_programs_ovr; ?></td>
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
                    <?php if (!empty($sdg14_ppa3_details)): ?>
                        <?php foreach ($sdg14_ppa3_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align: center;">No PPA data available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- Main Indicator 14.3 Container -->
        <div class="main-indicator-container" data-indicator="14.3">
            <div class="main-indicator-title">
                14.3 Supporting aquatic ecosystems through action
            </div>
            
            <!-- Sub-indicator 14.3.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.3.1">
                <div class="sub-indicator-title">
                    14.3.1 Conservation and Sustainable Utilization of the Oceans (Events)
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
                
                <!-- 14.3.1 – Conservation and Sustainable Utilization of the Oceans (Events) -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Conservation and Sustainable Utilization of the Oceans (Events)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs</td>
                        <td><?php echo (int)$total_ppas_conservation; ?></td>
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
                    <?php if (!empty($sdg14_ppa4_details)): ?>
                        <?php foreach ($sdg14_ppa4_details as $ppa): ?>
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
            
            <!-- Sub-indicator 14.3.2 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.3.2">
                <div class="sub-indicator-title">
                    14.3.2 Food from Aquatic Ecosystems (Policy)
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
                
                <!-- 14.3.2 – Food from Aquatic Ecosystems (Policy) -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Food from Aquatic Ecosystems (Policy)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of policies for sustainable harvesting of aquatic ecosystems</td>
                        <td><?php echo (int)$total_policies; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs implemented in accordance with the policy</td>
                        <td><?php echo (int)$total_ppa5; ?></td>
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
                    <?php if (!empty($sdg14_ppa5_details)): ?>
                        <?php foreach ($sdg14_ppa5_details as $ppa): ?>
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
            
            <!-- Sub-indicator 14.3.3 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.3.3">
                <div class="sub-indicator-title">
                    14.3.3 Maintain Ecosystems and Their Biodiversity (Direct Work)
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
                
                <!-- ====================== 14.3.3 Maintain Ecosystems and Their Biodiversity (Direct Work) ======================== -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Maintain Ecosystems and Their Biodiversity (Direct Work)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs that aim to maintain ecosystems and biodiversity</td>
                        <td><?php echo (int)$total_ppas_maintain_ecosystems; ?></td>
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
                    <?php if (!empty($sdg14_ppa6_details)): ?>
                        <?php foreach ($sdg14_ppa6_details as $ppa): ?>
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
            
            <!-- Sub-indicator 14.3.4 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.3.4">
                <div class="sub-indicator-title">
                    14.3.4 Technologies Towards Aquatic Ecosystem Damage Prevention (Direct Work)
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
                
                <!-- =================== 14.3.4 Technologies Towards Aquatic Ecosystem Damage Prevention (Direct Work) ===================== -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Technologies Towards Aquatic Ecosystem Damage Prevention (Direct Work)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                    <tr>
                        <td>Total number of technologies/practices that aim to minimize or prevent damage to aquatic ecosystems</td>
                        <td><?php echo (int)$total_minimize_damage; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Technology / PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg14_ppa7_details)): ?>
                        <?php foreach ($sdg14_ppa7_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- Main Indicator 14.4 Container -->
        <div class="main-indicator-container" data-indicator="14.4">
            <div class="main-indicator-title">
                14.4 Water sensitive waste disposal
            </div>
            
            <!-- Sub-indicator 14.4.1 Container (Parent) -->
            <div class="sub-indicator-container" data-indicator="14.4.1">
                <div class="sub-indicator-title">
                    14.4.1 Water Discharge Guidelines and Standards
                </div>

                <!-- Nested container for main question -->
                <div class="sub-indicator-container" data-sub-indicator="14.4.1-main">
                    <div class="sub-indicator-title">
                        Water Discharge Guidelines and Standards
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
                            <td colspan="2">Water Discharge Guidelines and Standards</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Details</th>
                        </tr>
                        <tr>
                            <td>Does your campus have water quality standards and guidelines for water discharges?</td>
                            <td><?php echo htmlspecialchars($ppa8_water_quality); ?></td>
                        </tr>
                    </table>
                </div> <!-- End 14.4.1-main -->

                <!-- Nested container for total PPAs and PPA details -->
                <div class="sub-indicator-container" data-sub-indicator="14.4.1-ppas">
                    <div class="sub-indicator-title">
                        Total PPAs and PPA Details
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
                            <td colspan="2">Total number of PPAs implemented in accordance to the guidelines and standards</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of PPAs implemented in accordance to the guidelines and standards</td>
                            <td><?php echo (int)$ppa8_total_ppa; ?></td>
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
                        <?php if (!empty($ppa8_details)): ?>
                            <?php foreach ($ppa8_details as $ppa): ?>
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
                </div> <!-- End 14.4.1-ppas -->
            </div> <!-- End parent 14.4.1 -->
            
            <!-- Sub-indicator 14.4.2 Container (Parent) -->
            <div class="sub-indicator-container" data-indicator="14.4.2">
                <div class="sub-indicator-title">
                    14.4.2 Action Plan to Reduce Plastic Waste
                </div>

                <!-- Nested container for main question -->
                <div class="sub-indicator-container" data-sub-indicator="14.4.2-main">
                    <div class="sub-indicator-title">
                        Action Plan to Reduce Plastic Waste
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
                            <td colspan="2">Action Plan to Reduce Plastic Waste</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Details</th>
                        </tr>
                        <tr>
                            <td>Does your campus have a plastic waste reduction policy?</td>
                            <td><?php echo htmlspecialchars($ppa9_plastic_waste_action); ?></td>
                        </tr>
                    </table>
                </div> <!-- End 14.4.2-main -->

                <!-- Nested container for total PPAs and PPA details -->
                <div class="sub-indicator-container" data-sub-indicator="14.4.2-ppas">
                    <div class="sub-indicator-title">
                        Total PPAs and PPA Details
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
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of PPAs implemented in accordance to the policy</td>
                            <td><?php echo (int)$ppa9_total_pps; ?></td>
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
                        <?php if (!empty($ppa9_details)): ?>
                            <?php foreach ($ppa9_details as $ppa): ?>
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
                </div> <!-- End 14.4.2-ppas -->
            </div> <!-- End parent 14.4.2 -->
            
            <!-- Sub-indicator 14.4.3 Container (Parent) -->
            <div class="sub-indicator-container" data-indicator="14.4.3">
                <div class="sub-indicator-title">
                    14.4.3 Reducing Marine Pollution (Policy)
                </div>

                <!-- Nested container for main question -->
                <div class="sub-indicator-container" data-sub-indicator="14.4.3-main">
                    <div class="sub-indicator-title">
                        Reducing Marine Pollution (Policy)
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
                            <td colspan="2">Reducing Marine Pollution (Policy)</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Details</th>
                        </tr>
                        <tr>
                            <td>Does your campus have a policy on reducing marine pollution from land-based activities?</td>
                            <td><?php echo htmlspecialchars($ppa10_marine_pollution_policy); ?></td>
                        </tr>
                    </table>
                </div> <!-- End 14.4.3-main -->

                <!-- Nested container for total PPAs and PPA details -->
                <div class="sub-indicator-container" data-sub-indicator="14.4.3-ppas">
                    <div class="sub-indicator-title">
                        Total PPAs and PPA Details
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
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of PPAs implemented in accordance to the policy</td>
                            <td><?php echo (int)$ppa10_total_policy; ?></td>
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
                        <?php if (!empty($ppa10_details)): ?>
                            <?php foreach ($ppa10_details as $ppa): ?>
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
                </div> <!-- End 14.4.3-ppas -->
            </div>
        </div>

        <!-- Main Indicator 14.5 Container -->
        <div class="main-indicator-container" data-indicator="14.5">
            <div class="main-indicator-title">
                14.5 Maintaining a local system
            </div>
            
            <!-- Sub-indicator 14.5.1 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.5.1">
                <div class="sub-indicator-title">
                    14.5.1 Minimizing Alteration of Aquatic Ecosystems (Plan)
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
                
                <!-- 14.5.1 Minimizing Alteration of Aquatic Ecosystems (Plan) -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Minimizing Alteration of Aquatic Ecosystems (Plan)</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                    <tr>
                        <td>Does your campus have a plan to minimize physical, chemical and biological alterations of related aquatic ecosystems?</td>
                        <td><?php echo htmlspecialchars($alteration_plan); ?></td>
                    </tr>
                </table>
            </div>
            
            <!-- Sub-indicator 14.5.2 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.5.2">
                <div class="sub-indicator-title">
                    14.5.2 Monitoring the Health of Aquatic Ecosystems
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
                
                <!-- ======================== 14.5.2 Monitoring the Health of Aquatic Ecosystems ======================== -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Monitoring the Health of Aquatic Ecosystems</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                    <tr>
                        <td>Total number of monitoring PPAs for the health of nearby aquatic ecosystems</td>
                        <td><?php echo (int)$total_monitoring_ppas; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Monitoring PPAs Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA or Name of Technology</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg14_ppa11_details)): ?>
                        <?php foreach ($sdg14_ppa11_details as $ppa): ?>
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
            
            <!-- Sub-indicator 14.5.3 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.5.3">
                <div class="sub-indicator-title">
                    14.5.3 Programs Towards Good Aquatic Stewardship Practices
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
                
                <!-- ======================== 14.5.3 Programs Towards Good Aquatic Stewardship Practices ======================== -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Programs Towards Good Aquatic Stewardship Practices</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                    <tr>
                        <td>Total number of programs offered towards good aquatic stewardship practices</td>
                        <td><?php echo (int)$total_ppa12_projects; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="6">Program Details</td>
                    </tr>
                    <tr>
                        <th>Title of the Program</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Enrollees (Male)</th>
                        <th>Total Enrollees (Female)</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($ppa12_details)): ?>
                        <?php foreach ($ppa12_details as $prog): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($prog['project']); ?></td>
                                <td><?php echo htmlspecialchars($prog['description']); ?></td>
                                <td><?php echo (int)$prog['male']; ?></td>
                                <td><?php echo (int)$prog['female']; ?></td>
                                <td><?php echo htmlspecialchars($prog['cost']); ?></td>
                                <td><?php echo htmlspecialchars($prog['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">No program data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Sub-indicator 14.5.4 Container -->
            <div class="sub-indicator-container" data-sub-indicator="14.5.4">
                <div class="sub-indicator-title">
                    14.5.4 Collaboration for Shared Aquatic Ecosystems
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
                
                <!-- ======================== 14.5.4 Collaboration for Shared Aquatic Ecosystems ======================== -->
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Collaboration for Shared Aquatic Ecosystems</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                    <tr>
                        <td>Total number of collaborations with local community to maintain shared aquatic ecosystems</td>
                        <td><?php echo (int)$total_ppa13_collab; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Collaboration Details</td>
                    </tr>
                    <tr>
                        <th>Title of the Collaboration</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($ppa13_details)): ?>
                        <?php foreach ($ppa13_details as $collab): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($collab['title']); ?></td>
                                <td><?php echo htmlspecialchars($collab['description']); ?></td>
                                <td><?php echo htmlspecialchars($collab['cost']); ?></td>
                                <td><?php echo htmlspecialchars($collab['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No collaboration data available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Sub-indicator 14.5.5 Container (Parent) -->
            <div class="sub-indicator-container" data-indicator="14.5.5">
                <div class="sub-indicator-title">
                    14.5.5 Watershed Management Strategy
                </div>

                <!-- Nested container for main question -->
                <div class="sub-indicator-container" data-sub-indicator="14.5.5-main">
                    <div class="sub-indicator-title">
                        Watershed Management Strategy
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
                            <td colspan="2">Watershed Management Strategy</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Response</th>
                        </tr>
                        <tr>
                            <td>Does your campus have a watershed management strategy based on location-specific diversity of aquatic species?</td>
                            <td><?php echo ($aquatic_diversity !== "N/A" && $aquatic_diversity !== "") ? htmlspecialchars($aquatic_diversity) : "N/A"; ?></td>
                        </tr>
                    </table>
                </div> <!-- End 14.5.5-main -->

                <!-- Nested container for total strategies -->
                <div class="sub-indicator-container" data-sub-indicator="14.5.5-strategies">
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
                            <td colspan="2">Total number of strategies</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total number of strategies</td>
                            <td><?php echo (int)$total_water_strat; ?></td>
                        </tr>
                    </table>
                </div> <!-- End 14.5.5-strategies -->
            </div>
        </div>
    </div>

    <a href="../tabulation.php" class="sdg14-back-btn">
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
                    color: #0A97D9;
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
            // Get sub-indicator title
            const title = container.querySelector('.sub-indicator-title').textContent.trim();
            // Remove CSV and Excel words from chart title
            const cleanTitle = title.replace(/CSV|Excel/g, '').trim();
            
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
                            label: cleanTitle,
                            data: chartData.map(item => item.value),
                            backgroundColor: [
                                'rgba(10, 151, 217, 0.8)',   // SDG 14 Blue
                                'rgba(255, 193, 7, 0.8)',     // Gold
                                'rgba(220, 53, 69, 0.8)',     // Red
                                'rgba(40, 167, 69, 0.8)',     // Green
                                'rgba(111, 66, 193, 0.8)',    // Purple
                                'rgba(253, 126, 20, 0.8)',    // Orange
                                'rgba(23, 162, 184, 0.8)',    // Cyan
                                'rgba(108, 117, 125, 0.8)'    // Gray
                            ],
                            borderColor: [
                                'rgba(10, 151, 217, 1)',      // SDG 14 Blue
                                'rgba(255, 193, 7, 1)',       // Gold
                                'rgba(220, 53, 69, 1)',       // Red
                                'rgba(40, 167, 69, 1)',       // Green
                                'rgba(111, 66, 193, 1)',      // Purple
                                'rgba(253, 126, 20, 1)',      // Orange
                                'rgba(23, 162, 184, 1)',      // Cyan
                                'rgba(108, 117, 125, 1)'      // Gray
                            ],
                            borderWidth: 2
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: cleanTitle,
                                font: {
                                    size: 16,
                                    weight: 'bold'
                                },
                                color: '#0A97D9'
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
                                    color: '#0A97D9'
                                }
                            },
                            x: {
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                ticks: {
                                    color: '#0A97D9',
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
                const exportUrl = `../sdg_export/sdg14export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                
                // Trigger download
                window.open(exportUrl, '_blank');
            }
        });
    });
    </script>
</body>
</html> 