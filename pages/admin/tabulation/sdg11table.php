<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg11_report_backend.php");

// Ensure all student commuting variables are defined
if (!isset($stud_walk_male)) $stud_walk_male = 0;
if (!isset($stud_walk_female)) $stud_walk_female = 0;
if (!isset($stud_walk_to_work)) $stud_walk_to_work = 0;
if (!isset($stud_walk_percentage)) $stud_walk_percentage = 0;
if (!isset($stud_bicycle_male)) $stud_bicycle_male = 0;
if (!isset($stud_bicycle_female)) $stud_bicycle_female = 0;
if (!isset($stud_bicycle_total)) $stud_bicycle_total = 0;
if (!isset($stud_bicycle_percentage)) $stud_bicycle_percentage = 0;
if (!isset($stud_commute_male)) $stud_commute_male = 0;
if (!isset($stud_commute_female)) $stud_commute_female = 0;
if (!isset($stud_commute_total)) $stud_commute_total = 0;
if (!isset($stud_commute_percentage)) $stud_commute_percentage = 0;
if (!isset($stud_own_vehicle_male)) $stud_own_vehicle_male = 0;
if (!isset($stud_own_vehicle_female)) $stud_own_vehicle_female = 0;
if (!isset($stud_own_vehicle_total)) $stud_own_vehicle_total = 0;
if (!isset($stud_own_vehicle_percentage)) $stud_own_vehicle_percentage = 0;
if (!isset($stud_carpool_male)) $stud_carpool_male = 0;
if (!isset($stud_carpool_female)) $stud_carpool_female = 0;
if (!isset($stud_carpool_total)) $stud_carpool_total = 0;
if (!isset($stud_carpool_percentage)) $stud_carpool_percentage = 0;

// Fetch points per indicator and total points for SDG 11
function get_sdg11_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 11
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
                WHERE i.sdg_ID = 11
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
                WHERE i.sdg_ID = 11
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s" . str_repeat("s", count($campuses)), $year, ...$campuses);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 11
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
list($indicatorPoints, $totalPoints) = get_sdg11_points($selectedYear, $selectedCampus, $sessionCampus);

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
    <title>SDG 11 Tabulation</title>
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
            background: #FD9D24;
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
            border: 2px solid #FD9D24;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #d98a1f;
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
            background: #FD9D24;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(253, 157, 36, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg11-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #FD9D24;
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
        .sdg11-back-btn:hover {
            background: #d98a1f;
            color: #fff;
            text-decoration: none;
        }
        .sdg11-back-btn i {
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
            background-color: #FD9D24;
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
            color: #FD9D24;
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
            border-color: #FD9D24;
        }
        
        .view-toggle-icon:hover {
            border-color: #FD9D24;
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
            background: #FD9D24;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #FD9D24;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #FD9D24;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #FD9D24;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #FD9D24;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #FD9D24;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #FD9D24;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #FD9D24;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #FD9D24;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #FD9D24;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(253, 157, 36, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #FD9D24;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #FD9D24;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #FD9D24;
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
            color: #FD9D24;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #FD9D24;
            background: #f8f9fa;
            color: #FD9D24;
        }
        .export-btn .icon {
            font-size: 1.1em;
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
        
        /* Enhanced CSS Effects for SDG 11 */
        .filter-container {
            transition: all 0.3s ease;
        }
        
        /* Hover effects for select elements */
        .filter-container select:hover {
            border-color: #fd9d24;
        }
        
        .filter-container select:focus {
            border-color: #fd9d24;
            box-shadow: 0 0 0 2px rgba(253, 157, 36, 0.2);
        }
        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(253, 157, 36, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #fd9d24;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #fd9d24;
            box-shadow: 0 0 0 2px rgba(253, 157, 36, 0.2);
        }
        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(253, 157, 36, 0.2);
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
            border: 2px solid #fd9d24;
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
            border-top: 5px solid #fd9d24;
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
        <div class="sdg-header">SDG 11 Sustainable Cities and Communities</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #fd9d24; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #fd9d24; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #fd9d24; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #fd9d24; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(253, 157, 36, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.1" style="margin-right: 8px;">
                            <label for="indicator-11.1" style="margin: 0; cursor: pointer; font-weight: 500;">11.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.1.1" style="margin-right: 8px;">
                            <label for="indicator-11.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">11.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.2" style="margin-right: 8px;">
                            <label for="indicator-11.2" style="margin: 0; cursor: pointer; font-weight: 500;">11.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.2.1" style="margin-right: 8px;">
                            <label for="indicator-11.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">11.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.3" style="margin-right: 8px;">
                            <label for="indicator-11.3" style="margin: 0; cursor: pointer; font-weight: 500;">11.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.3.1" style="margin-right: 8px;">
                            <label for="indicator-11.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">11.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.3.2" style="margin-right: 8px;">
                            <label for="indicator-11.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">11.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.3.3" style="margin-right: 8px;">
                            <label for="indicator-11.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">11.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.3.4" style="margin-right: 8px;">
                            <label for="indicator-11.3.4" style="margin: 0; cursor: pointer; font-weight: 500;">11.3.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.3.5" style="margin-right: 8px;">
                            <label for="indicator-11.3.5" style="margin: 0; cursor: pointer; font-weight: 500;">11.3.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.3.6" style="margin-right: 8px;">
                            <label for="indicator-11.3.6" style="margin: 0; cursor: pointer; font-weight: 500;">11.3.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.3.7" style="margin-right: 8px;">
                            <label for="indicator-11.3.7" style="margin: 0; cursor: pointer; font-weight: 500;">11.3.7</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.4" style="margin-right: 8px;">
                            <label for="indicator-11.4" style="margin: 0; cursor: pointer; font-weight: 500;">11.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.4.1" style="margin-right: 8px;">
                            <label for="indicator-11.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">11.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5" style="margin-right: 8px;">
                            <label for="indicator-11.5" style="margin: 0; cursor: pointer; font-weight: 500;">11.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.1" style="margin-right: 8px;">
                            <label for="indicator-11.5.1" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.2" style="margin-right: 8px;">
                            <label for="indicator-11.5.2" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.3" style="margin-right: 8px;">
                            <label for="indicator-11.5.3" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.4" style="margin-right: 8px;">
                            <label for="indicator-11.5.4" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.5" style="margin-right: 8px;">
                            <label for="indicator-11.5.5" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.5</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.6" style="margin-right: 8px;">
                            <label for="indicator-11.5.6" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.6</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.7" style="margin-right: 8px;">
                            <label for="indicator-11.5.7" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.7</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.8" style="margin-right: 8px;">
                            <label for="indicator-11.5.8" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.8</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-11.5.9" style="margin-right: 8px;">
                            <label for="indicator-11.5.9" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.9</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-11.5.10" style="margin-right: 8px;">
                            <label for="indicator-11.5.10" style="margin: 0; cursor: pointer; font-weight: 500;">11.5.10</label>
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
                        // This is a sub-indicator (e.g., 11.1.1)
                        // Don't automatically check parent indicators - let users select only specific sub-indicators
                        // This allows showing only the selected sub-indicators
                    } else {
                        // This is a main indicator (e.g., 11.1)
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
                                    // This is a main sub-indicator with number (e.g., "11.1.1 Research on Sustainable Cities and Communities")
                                    const subIndicatorValue = subIndicatorTitle.split(' ')[0]; // Extract "11.1.1" from "11.1.1 Research on Sustainable Cities and Communities"
                                    
                                    // Show sub-indicator only if:
                                    // 1. The main indicator is selected (show all its sub-indicators)
                                    // 2. This specific sub-indicator is selected (show only this one)
                                    // 3. Any selected sub-indicator is a parent of this one (prefix match), e.g., selecting 11.5.1 shows 11.5.1.x blocks
                                    if (isMainSelected) {
                                        // If main indicator is selected, show all its sub-indicators
                                        subContainer.style.display = 'block';
                                    } else if (selectedValues.includes(subIndicatorValue) || selectedValues.some(val => subIndicatorValue.startsWith(val + '.'))) {
                                        // If only this specific sub-indicator is selected, show only this one
                                        subContainer.style.display = 'block';
                                    } else {
                                        // Hide this sub-indicator
                                        subContainer.style.display = 'none';
                                    }
                                } else {
                                    // This is a nested sub-indicator without number (e.g., "Student Housing Situation")
                                    // For nested sub-indicators, we need to check if their parent sub-indicator is selected
                                    // Find the parent sub-indicator container
                                    const parentSubContainer = subContainer.parentElement.closest('.sub-indicator-container');
                                    if (parentSubContainer) {
                                        const parentTitle = parentSubContainer.querySelector('.sub-indicator-title').textContent.trim();
                                        const parentSubIndicatorValue = parentTitle.split(' ')[0]; // Extract "11.5.5" from "11.5.5 Affordable Housing for Employees"
                                        
                                        // Show nested sub-indicator if:
                                        // 1. The main indicator is selected (show all its sub-indicators)
                                        // 2. The parent sub-indicator is selected (show all its nested sub-indicators)
                                        // 3. Any selected sub-indicator is a parent of the parent (prefix match), e.g., selecting 11.5.1 shows nested under 11.5.1
                                        if (
                                            isMainSelected ||
                                            selectedValues.includes(parentSubIndicatorValue) ||
                                            selectedValues.some(val => parentSubIndicatorValue.startsWith(val + '.'))
                                        ) {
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
        <h2>Total SDG 11 Points: <span style="color:#FD9D24;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- 11.1 Research on sustainable cities and communities -->
        <div class="main-indicator-container" data-indicator="11.1">
            <div class="main-indicator-title">11.1 Research on sustainable cities and communities</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.1.1 Research on Sustainable Cities and Communities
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
                            <button class="export-btn export-csv" data-indicator="11.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Research on Sustainable Cities and Communities</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of research on sustainable cities and communities</td>
                        <td><?php echo count($sdg11_research); ?></td>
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
                    <?php if (!empty($sdg11_research)): ?>
                        <?php foreach ($sdg11_research as $research): ?>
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


        <!-- 11.2 Campus land use -->
        <div class="main-indicator-container" data-indicator="11.2">
            <div class="main-indicator-title">11.2 Campus land use</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.2.1 Campus Land Use
                </div>
                
                <!-- Nested: 11.2.1.1 Campus Land Use Details -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD9D24;">Campus Land Use</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.2.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.2.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Campus Land Use</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Total campus land area (sqm)</td>
                            <td><?php echo number_format((float)$campus_land_area, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Total campus building area (sqm)</td>
                            <td><?php echo number_format((float)$building_area, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Total area covered in forest vegetation (sqm)</td>
                            <td><?php echo number_format((float)$forest_area, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Total area covered in planted vegetation/green spaces (sqm)</td>
                            <td><?php echo number_format((float)$green_spaces, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Total ground parking area (sqm)</td>
                            <td><?php echo number_format((float)$parking_area, 2); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Nested: 11.2.1.2 Pedestrian Paths -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD9D24;">Pedestrian Paths on Campus</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.2.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.2.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Pedestrian Paths on Campus</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Total number of pedestrian paths on campus</td>
                            <td><?php echo number_format((float)$pedestrian_paths); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Nested: 11.2.1.3 Campus Setting -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD9D24;">Campus Setting</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.2.1.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.2.1.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Campus Setting</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr>
                            <td>Campus setting</td>
                            <td><?php echo htmlspecialchars($campus_setting); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>


        <!-- 11.3 Support of arts and heritage -->
        <div class="main-indicator-container" data-indicator="11.3">
            <div class="main-indicator-title">11.3 Support of arts and heritage</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.3.1 Public Access to Buildings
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
                            <button class="export-btn export-csv" data-indicator="11.3.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.3.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                <tr class="highlight-row">
                        <td colspan="2">Public Access to Buildings</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of buildings, monuments, or heritage landscapes of cultural significance</td>
                        <td><?php echo (int)$total_build_monument; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of visitors/guests</td>
                        <td><?php echo (int)$total_visitor; ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.3.2 Public Access to Libraries
                </div>
                
                <!-- ================== 11.3.2.1 Library Visitors ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Library Visitors</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.3.2.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.3.2.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="4">Library Visitors (Per Month)</td>
                        </tr>
                        <tr>
                            <th>Visitor Type</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Internal Stakeholders</td>
                            <td><?php echo (int)$male_internal; ?></td>
                            <td><?php echo (int)$female_internal; ?></td>
                            <td><?php echo (int)$male_internal + (int)$female_internal; ?></td>
                        </tr>
                        <tr>
                            <td>Visitors/Guests</td>
                            <td><?php echo (int)$male_guests; ?></td>
                            <td><?php echo (int)$female_guests; ?></td>
                            <td><?php echo (int)$male_guests + (int)$female_guests; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.3.2.2 Books/Publications Borrowed ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Books/Publications Borrowed</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.3.2.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.3.2.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Books/Publications Borrowed (Per Month)</td>
                        </tr>
                        <tr>
                            <th>Borrower Type</th>
                            <th>Total Books/Publications Borrowed</th>
                        </tr>
                        <tr>
                            <td>Internal Stakeholders</td>
                            <td><?php echo (int)$borrowed_by_internal; ?></td>
                        </tr>
                        <tr>
                            <td>Visitors/Guests</td>
                            <td><?php echo (int)$borrowed_by_guests; ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.3.3 Public Access to Museums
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
                            <button class="export-btn export-csv" data-indicator="11.3.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.3.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Museum Visitors (Per Year)</td>
                    </tr>
                    <tr>
                        <th>Visitor Type</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Internal Stakeholders</td>
                        <td><?php echo (int)$meseum_int_male; ?></td>
                        <td><?php echo (int)$meseum_int_female; ?></td>
                        <td><?php echo (int)($meseum_int_male + $meseum_int_female); ?></td>
                    </tr>
                    <tr>
                        <td>Visitors/Guests</td>
                        <td><?php echo (int)$meseum_male_guest; ?></td>
                        <td><?php echo (int)$meseum_female_guest; ?></td>
                        <td><?php echo (int)($meseum_male_guest + $meseum_female_guest); ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.3.4 Public Access to Green Spaces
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
                            <button class="export-btn export-csv" data-indicator="11.3.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.3.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">    Public Access to Green Spaces - Summary</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Data</th>
                    </tr>
                    <tr>
                        <td>Total number of school activities</td>
                        <td><?php echo (int)$total_activities; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of public events</td>
                        <td><?php echo (int)$total_public_events; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">School Activities and Participants</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Data</th>
                    </tr>
                    <tr>
                        <td>List of school activities</td>
                        <td><?php echo htmlspecialchars($activities_list); ?></td>
                    </tr>
                    <tr>
                        <td>List of Participants</td>
                        <td><?php echo htmlspecialchars($activities_participants); ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Public Events and Participants</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Data</th>
                    </tr>
                    <tr>
                        <td>List of public events</td>
                        <td><?php echo htmlspecialchars($public_events_list); ?></td>
                    </tr>
                    <tr>
                        <td>List of Participants</td>
                        <td><?php echo htmlspecialchars($public_events_participants); ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.3.5 Arts and Heritage Contribution
                </div>
                
                <!-- ================== 11.3.5.1 General Summary ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">General Summary</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.3.5.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.3.5.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">General Summary</td>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <th>Data</th>
                        </tr>
                        <tr>
                            <td>Total number of performances</td>
                            <td><?php echo (int)$total_performances; ?></td>
                        </tr>
                        <tr>
                            <td>Total number of performers</td>
                            <td><?php echo (int)$total_performers; ?></td>
                        </tr>
                        <tr>
                            <td>Total donated paintings/sculptures</td>
                            <td><?php echo (int)$donated_paint_scupt; ?></td>
                        </tr>
                        <tr>
                            <td>Total value of donated artworks</td>
                            <td><?php echo number_format((float)$amount_donated_paint_sculp); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.3.5.2 Campus Choir Performances ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Campus Choir Performances</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.3.5.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.3.5.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="3">Campus Choir Performances</td>
                        </tr>
                        <tr>
                            <th>Type</th>
                            <th>Number of Performances</th>
                            <th>List of Events</th>
                        </tr>
                        <tr>
                            <td>Internal</td>
                            <td><?php echo (int)$total_internal_choir; ?></td>
                            <td rowspan="2"><?php echo htmlspecialchars($choir_events_lists); ?></td>
                        </tr>
                        <tr>
                            <td>External</td>
                            <td><?php echo (int)$total_external_choir; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.3.5.3 Campus Theater Group Performances ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Campus Theater Group Performances</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.3.5.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.3.5.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="3">Campus Theater Group Performances</td>
                        </tr>
                        <tr>
                            <th>Type</th>
                            <th>Number of Performances</th>
                            <th>List of Events</th>
                        </tr>
                        <tr>
                            <td>Internal</td>
                            <td><?php echo (int)$total_internal_theater; ?></td>
                            <td rowspan="2"><?php echo htmlspecialchars($theater_events_lists); ?></td>
                        </tr>
                        <tr>
                            <td>External</td>
                            <td><?php echo (int)$total_external_theater; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.3.5.4 Campus Dance Group Performances ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Campus Dance Group Performances</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.3.5.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.3.5.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="3">Campus Dance Group Performances</td>
                        </tr>
                        <tr>
                            <th>Type</th>
                            <th>Number of Performances</th>
                            <th>List of Events</th>
                        </tr>
                        <tr>
                            <td>Internal</td>
                            <td><?php echo (int)$total_internal_dance; ?></td>
                            <td rowspan="2"><?php echo htmlspecialchars($dance_events_lists); ?></td>
                        </tr>
                        <tr>
                            <td>External</td>
                            <td><?php echo (int)$total_external_dance; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.3.5.5 Campus Band Group Performances ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Campus Band Group Performances</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.3.5.5" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.3.5.5" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="3">Campus Band Group Performances</td>
                        </tr>
                        <tr>
                            <th>Type</th>
                            <th>Number of Performances</th>
                            <th>List of Events</th>
                        </tr>
                        <tr>
                            <td>Internal</td>
                            <td><?php echo (int)$total_internal_band; ?></td>
                            <td rowspan="2"><?php echo htmlspecialchars($band_events_lists); ?></td>
                        </tr>
                        <tr>
                            <td>External</td>
                            <td><?php echo (int)$total_external_band; ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.3.6 Record and Preserve Cultural Heritage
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
                            <button class="export-btn export-csv" data-indicator="11.3.6" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.3.6" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                <tr class="highlight-row">
                        <td colspan="2">Record and Preserve Cultural Heritage</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of projects intended to preserve cultural heritage</td>
                        <td><?php echo (int)$total_proj_culture; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Project Details – Cultural Heritage</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg11_ppa1_details)): ?>
                        <?php foreach ($sdg11_ppa1_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_description']); ?></td>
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

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.3.7 Other Campus' Support for Arts and Heritage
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
                            <button class="export-btn export-csv" data-indicator="11.3.7" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.3.7" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Other Campus' Support for Arts and Heritage</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of other support for arts and heritage</td>
                        <td><?php echo count($sdg11_ppa2_details); ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Project Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg11_ppa2_details)): ?>
                        <?php foreach ($sdg11_ppa2_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_description']); ?></td>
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

        <!-- 11.4 Expenditure on arts and heritage -->
        <div class="main-indicator-container" data-indicator="11.4">
            <div class="main-indicator-title">11.4 Expenditure on arts and heritage</div>
            
                <div class="sub-indicator-container">
                    <div class="sub-indicator-title">
                    11.4.1 Arts and Heritage Expenditure
                </div>
                
                <!-- ================== 11.4.1.1 Total Campus Expenditure on Arts and Heritage ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Campus Expenditure on Arts and Heritage</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.4.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.4.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Campus Expenditure on Arts and Heritage (Per Annum)</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Amount</th>
                        </tr>
                        <tr>
                            <td>Total campus expenditure on arts and heritage</td>
                            <td><?php echo number_format((float)$meseum_total_expenditure, 2); ?></td>
                        </tr>
                    </table>
                </div>
                
                <!-- ================== 11.4.1.2 Arts and Heritage Expenditure ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Arts and Heritage Expenditure</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.4.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.4.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Arts and Heritage Expenditure</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Percentage</th>
                        </tr>
                        <tr>
                            <td>Percentage of the total allocated budget for arts and heritage utilized</td>
                            <td><?php echo number_format((float)$budget_utilized_percentage, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Percentage of total campus expenditure allotted to arts and heritage</td>
                            <td><?php echo number_format((float)$expenditure_allotted_percentage, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- 11.5 Sustainable practices -->
        <div class="main-indicator-container" data-indicator="11.5">
            <div class="main-indicator-title">11.5 Sustainable practices</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.1 Sustainable practices targets
                </div>
                
                <!-- ================== 11.5.1.1 Student Commuting Practices ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">11.5.1.1 Student Commuting Practices</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                        </div>
                    </div>
                    
                    <!-- ================== 11.5.1.1.1 Student Commuting Population Data ================== -->
                    <div class="sub-indicator-container">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Student Commuting Population Data</h4>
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
                                    <button class="export-btn export-csv" data-indicator="11.5.1.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" data-indicator="11.5.1.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                                </div>
                            </div>
                        </div>
                        
                        <table class="indicator-table">
                            <tr class="highlight-row">
                                <td colspan="4">Student Commuting Practices - Population Data</td>
                            </tr>
                            <tr>
                                <th>Mode of Transportation</th>
                                <th>Male</th>
                                <th>Female</th>
                                <th>Total</th>
                            </tr>
                            <tr>
                                <td>Total number of students who walk to school</td>
                                <td><?php echo (int)$stud_walk_male; ?></td>
                                <td><?php echo (int)$stud_walk_female; ?></td>
                                <td><?php echo (int)$stud_walk_to_work; ?></td>
                            </tr>
                            <tr>
                                <td>Total number of students who use bicycle</td>
                                <td><?php echo (int)$stud_bicycle_male; ?></td>
                                <td><?php echo (int)$stud_bicycle_female; ?></td>
                                <td><?php echo (int)$stud_bicycle_total; ?></td>
                            </tr>
                            <tr>
                                <td>Total number of students who commute</td>
                                <td><?php echo (int)$stud_commute_male; ?></td>
                                <td><?php echo (int)$stud_commute_female; ?></td>
                                <td><?php echo (int)$stud_commute_total; ?></td>
                            </tr>
                            <tr>
                                <td>Total number of students who use their own vehicle</td>
                                <td><?php echo (int)$stud_own_vehicle_male; ?></td>
                                <td><?php echo (int)$stud_own_vehicle_female; ?></td>
                                <td><?php echo (int)$stud_own_vehicle_total; ?></td>
                            </tr>
                            <tr>
                                <td>Total number of students who carpools</td>
                                <td><?php echo (int)$stud_carpool_male; ?></td>
                                <td><?php echo (int)$stud_carpool_female; ?></td>
                                <td><?php echo (int)$stud_carpool_total; ?></td>
                            </tr>
                        </table>
                    </div>

                    <!-- ================== 11.5.1.1.2 Student Commuting Percentage Distribution ================== -->
                    <div class="sub-indicator-container">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Student Commuting Percentage Distribution</h4>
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
                                    <button class="export-btn export-csv" data-indicator="11.5.1.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" data-indicator="11.5.1.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                                </div>
                            </div>
                        </div>
                        
                        <table class="indicator-table">
                            <tr class="highlight-row">
                                <td colspan="2">Student Commuting Practices - Percentage Distribution</td>
                            </tr>
                            <tr>
                                <th>Mode of Transportation</th>
                                <th>Percentage</th>
                            </tr>
                            <tr>
                                <td>Total student population walks to school</td>
                                <td><?php echo number_format((float)$stud_walk_percentage, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Total student population use bicycle to go to school</td>
                                <td><?php echo number_format((float)$stud_bicycle_percentage, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Total student population commute to school</td>
                                <td><?php echo number_format((float)$stud_commute_percentage, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Total student population use their own vehicle to go to school</td>
                                <td><?php echo number_format((float)$stud_own_vehicle_percentage, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Total student population carpools with relatives/friends to go to school</td>
                                <td><?php echo number_format((float)$stud_carpool_percentage, 2); ?>%</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- ================== 11.5.1.2 Employee Commuting Practices ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">11.5.1.2 Employee Commuting Practices</h4>
                        <div style="display: flex; gap: 10px; align-items: center;">
                        </div>
                    </div>
                    
                    <!-- ================== 11.5.1.2.1 Employee Commuting Population Data ================== -->
                    <div class="sub-indicator-container">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Employee Commuting Population Data</h4>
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
                                    <button class="export-btn export-csv" data-indicator="11.5.1.2.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" data-indicator="11.5.1.2.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                                <td colspan="4">Employee Commuting Practices - Population Data</td>
                            </tr>
                            <tr>
                                <th>Mode of Transportation</th>
                                <th>Male</th>
                                <th>Female</th>
                                <th>Total</th>
                            </tr>
                            <tr>
                                <td>Total number of employees who walk to work</td>
                                <td><?php echo (int)$walk_male; ?></td>
                                <td><?php echo (int)$walk_female; ?></td>
                                <td><?php echo (int)$walk_to_work; ?></td>
                            </tr>
                            <tr>
                                <td>Total number of employees who use bicycle</td>
                                <td><?php echo (int)$bicycle_male; ?></td>
                                <td><?php echo (int)$bicycle_female; ?></td>
                                <td><?php echo (int)$bicycle_total; ?></td>
                            </tr>
                            <tr>
                                <td>Total number of employees who commute</td>
                                <td><?php echo (int)$commute_male; ?></td>
                                <td><?php echo (int)$commute_female; ?></td>
                                <td><?php echo (int)$commute_total; ?></td>
                            </tr>
                            <tr>
                                <td>Total number of employees who use their own vehicle</td>
                                <td><?php echo (int)$own_vehicle_male; ?></td>
                                <td><?php echo (int)$own_vehicle_female; ?></td>
                                <td><?php echo (int)$own_vehicle_total; ?></td>
                            </tr>
                            <tr>
                                <td>Total number of employees who carpools</td>
                                <td><?php echo (int)$carpool_male; ?></td>
                                <td><?php echo (int)$carpool_female; ?></td>
                                <td><?php echo (int)$carpool_total; ?></td>
                            </tr>
                        </table>
                    </div>

                    <!-- ================== 11.5.1.2.2 Employee Commuting Percentage Distribution ================== -->
                    <div class="sub-indicator-container">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Employee Commuting Percentage Distribution</h4>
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
                                    <button class="export-btn export-csv" data-indicator="11.5.1.2.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" data-indicator="11.5.1.2.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                                </div>
                            </div>
                        </div>
                        
                        <table class="indicator-table">
                            <tr class="highlight-row">
                                <td colspan="2">Employee Commuting Practices - Percentage Distribution</td>
                            </tr>
                            <tr>
                                <th>Mode of Transportation</th>
                                <th>Percentage</th>
                            </tr>
                            <tr>
                                <td>Total employee population walks to work</td>
                                <td><?php echo number_format((float)$walk_percentage, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Total employee population use bicycle to go to work</td>
                                <td><?php echo number_format((float)$bicycle_percentage, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Total employee population commute to work</td>
                                <td><?php echo number_format((float)$commute_percentage, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Total employee population use their own vehicle to go to work</td>
                                <td><?php echo number_format((float)$own_vehicle_percentage, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td>Total employee population carpools with relatives/friends to go to work</td>
                                <td><?php echo number_format((float)$carpool_percentage, 2); ?>%</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- ================== 11.5.1.3 Campus population commuting practices ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">11.5.1.3 Campus population commuting practices</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.1.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.1.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Campus Population Commuting Practices - Percentages</td>
                        </tr>
                        <tr>
                            <th>Mode of Transportation</th>
                            <th>% of Total Campus Population</th>
                        </tr>
                        <tr>
                            <td>Total campus population walks to school</td>
                            <td><?php echo number_format((float)$percent_campus_walk, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Total campus population use bicycle to go to school</td>
                            <td><?php echo number_format((float)$percent_campus_bike, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Total campus population commute to school</td>
                            <td><?php echo number_format((float)$percent_campus_commute, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Total campus population use their own vehicle to go to school</td>
                            <td><?php echo number_format((float)$percent_campus_vehicle, 2); ?>%</td>
                        </tr>
                        <tr>
                            <td>Total campus population carpools with relatives/friends to go to school</td>
                            <td><?php echo number_format((float)$percent_campus_carpool, 2); ?>%</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.2 Promote Sustainable Commuting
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
                            <button class="export-btn export-csv" data-indicator="11.5.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.5.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Promote Sustainable Commuting</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs that promote sustainable commuting</td>
                        <td><?php echo (int)$total_ppas_promote_sustainable_commuting; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Sustainable Commuting PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg11_ppa3_details)): ?>
                        <?php foreach ($sdg11_ppa3_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_description']); ?></td>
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

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.3 Allow Remote Working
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
                            <button class="export-btn export-csv" data-indicator="11.5.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.5.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Allow Remote Working</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of PPAs that allow remote working</td>
                        <td><?php echo (int)$total_ppas_allow_remote_working; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Remote Working PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg11_ppa4_details)): ?>
                        <?php foreach ($sdg11_ppa4_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_description']); ?></td>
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

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.4 Proportion of Employees that Practice Remote Working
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
                            <button class="export-btn export-csv" data-indicator="11.5.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.5.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Proportion of Employees that Practice Remote Working</td>
                    </tr>
                    <tr>
                        <th>Category</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Employees practicing flexible work</td>
                        <td><?php echo (int)$male_flexible_employees; ?></td>
                        <td><?php echo (int)$female_flexible_employees; ?></td>
                        <td><?php echo (int)$male_flexible_employees + (int)$female_flexible_employees; ?></td>
                    </tr>
                    <tr>
                        <td>Employees working remotely</td>
                        <td><?php echo (int)$male_remote_employees; ?></td>
                        <td><?php echo (int)$female_remote_employees; ?></td>
                        <td><?php echo (int)$male_remote_employees + (int)$female_remote_employees; ?></td>
                    </tr>
                    <tr>
                        <td>Employees practicing condensed working week</td>
                        <td><?php echo (int)$male_condensed_week_employees; ?></td>
                        <td><?php echo (int)$female_condensed_week_employees; ?></td>
                        <td><?php echo (int)$male_condensed_week_employees + (int)$female_condensed_week_employees; ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.5 Affordable Housing for Employees
                </div>
                
                <!-- ================== 11.5.5.1 Employee Housing Situation ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Employee Housing Situation</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.5.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.5.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="4">Housing Situation of Employees</td>
                        </tr>
                        <tr>
                            <th>Housing Type</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Own House</td>
                            <td><?php echo (int)$male_emp_own_house; ?></td>
                            <td><?php echo (int)$female_emp_own_house; ?></td>
                            <td><?php echo (int)$total_emp_own_house; ?></td>
                        </tr>
                        <tr>
                            <td>Living with Relatives</td>
                            <td><?php echo (int)$male_emp_living_relatives; ?></td>
                            <td><?php echo (int)$female_emp_living_relatives; ?></td>
                            <td><?php echo (int)$total_emp_living_relatives; ?></td>
                        </tr>
                        <tr>
                            <td>Boarding House</td>
                            <td><?php echo (int)$male_emp_board_house; ?></td>
                            <td><?php echo (int)$female_emp_board_house; ?></td>
                            <td><?php echo (int)$total_emp_board_house; ?></td>
                        </tr>
                        <tr>
                            <td>Apartment Rental</td>
                            <td><?php echo (int)$male_emp_apartment; ?></td>
                            <td><?php echo (int)$female_emp_apartment; ?></td>
                            <td><?php echo (int)$total_emp_apartment; ?></td>
                        </tr>
                        <tr>
                            <td>Dormitory</td>
                            <td><?php echo (int)$male_emp_dormitory; ?></td>
                            <td><?php echo (int)$female_emp_dormitory; ?></td>
                            <td><?php echo (int)$total_emp_Dormitory; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.5.5.2 Employee Housing Percentage Distribution ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Employee Housing Percentage Distribution</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.5.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.5.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Percentage of Employee Population per Housing Type</td>
                        </tr>
                        <tr>
                            <th>Housing Type</th>
                            <th>Percentage</th>
                        </tr>
                        <tr><td>Own House</td><td><?php echo number_format($percent_emp_own_house, 2); ?>%</td></tr>
                        <tr><td>Living with Relatives</td><td><?php echo number_format($percent_emp_living_relatives, 2); ?>%</td></tr>
                        <tr><td>Boarding House</td><td><?php echo number_format($percent_emp_boarding, 2); ?>%</td></tr>
                        <tr><td>Apartment Rental</td><td><?php echo number_format($percent_emp_apartment, 2); ?>%</td></tr>
                        <tr><td>Dormitory</td><td><?php echo number_format($percent_emp_dormitory, 2); ?>%</td></tr>
                    </table>
                </div>

                <!-- ================== 11.5.5.3 Employee PPA Summary and Details ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Employee PPA Summary and Details</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.5.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.5.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">PPA Summary for Employees</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr><td>Total number of PPAs</td><td><?php echo (int)$total_ppa5; ?></td></tr>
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
                        <?php if (!empty($sdg11_ppa5_details)): ?>
                            <?php foreach ($sdg11_ppa5_details as $ppa): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                    <td><?php echo htmlspecialchars($ppa['short_description']); ?></td>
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

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.6 Affordable Housing for Students
                </div>
                
                <!-- ================== 11.5.6.1 Student Housing Situation ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Student Housing Situation</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.6.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.6.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="4">Housing Situation of Students</td>
                        </tr>
                        <tr>
                            <th>Housing Type</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Own House</td>
                            <td><?php echo (int)$male_stud_own_house; ?></td>
                            <td><?php echo (int)$female_stud_own_house; ?></td>
                            <td><?php echo (int)$total_stud_own_house; ?></td>
                        </tr>
                        <tr>
                            <td>Living with Relatives</td>
                            <td><?php echo (int)$male_stud_living_relatives; ?></td>
                            <td><?php echo (int)$female_stud_living_relatives; ?></td>
                            <td><?php echo (int)$total_stud_living_relatives; ?></td>
                        </tr>
                        <tr>
                            <td>Boarding House</td>
                            <td><?php echo (int)$male_stud_board_house; ?></td>
                            <td><?php echo (int)$female_stud_board_house; ?></td>
                            <td><?php echo (int)$total_stud_board_house; ?></td>
                        </tr>
                        <tr>
                            <td>Apartment Rental</td>
                            <td><?php echo (int)$male_stud_apartment; ?></td>
                            <td><?php echo (int)$female_stud_apartment; ?></td>
                            <td><?php echo (int)$total_stud_apartment; ?></td>
                        </tr>
                        <tr>
                            <td>Dormitory</td>
                            <td><?php echo (int)$male_stud_dormitory; ?></td>
                            <td><?php echo (int)$female_stud_dormitory; ?></td>
                            <td><?php echo (int)$total_stud_Dormitory; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.5.6.2 Student Housing Percentage Distribution ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Student Housing Percentage Distribution</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.6.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.6.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Percentage of Student Population per Housing Type</td>
                        </tr>
                        <tr>
                            <th>Housing Type</th>
                            <th>Percentage</th>
                        </tr>
                        <tr><td>Own House</td><td><?php echo number_format($percent_stud_own_house, 2); ?>%</td></tr>
                        <tr><td>Living with Relatives</td><td><?php echo number_format($percent_stud_living_relatives, 2); ?>%</td></tr>
                        <tr><td>Boarding House</td><td><?php echo number_format($percent_stud_boarding, 2); ?>%</td></tr>
                        <tr><td>Apartment Rental</td><td><?php echo number_format($percent_stud_apartment, 2); ?>%</td></tr>
                        <tr><td>Dormitory</td><td><?php echo number_format($percent_stud_dormitory, 2); ?>%</td></tr>
                    </table>
                </div>

                <!-- ================== 11.5.6.3 Student PPA Summary and Details ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Student PPA Summary and Details</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.6.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.6.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">PPA Summary for Students</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Value</th>
                        </tr>
                        <tr><td>Total number of PPAs</td><td><?php echo (int)$total_ppa6; ?></td></tr>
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
                        <?php if (!empty($sdg11_ppa6_details)): ?>
                            <?php foreach ($sdg11_ppa6_details as $ppa): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                    <td><?php echo htmlspecialchars($ppa['short_description']); ?></td>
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

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.7 Pedestrian Priority on Campus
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
                            <button class="export-btn export-csv" data-indicator="11.5.7" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.5.7" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Pedestrian Priority on Campus</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of pedestrian access in campus</td>
                        <td><?php echo (int)$total_pedestrian_access; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of PPAs prioritizing pedestrian access in the campus</td>
                        <td><?php echo (int)$total_ppas_pedestrian; ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Pedestrian Access PPA Details</td>
                    </tr>
                    <tr>
                        <th>Title of the PPA</th>
                        <th>Short Description of the PPA</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg11_ppa7_details)): ?>
                        <?php foreach ($sdg11_ppa7_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['short_description']); ?></td>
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

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.8 Local Authority Collaboration Regarding Planning and Development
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
                            <button class="export-btn export-csv" data-indicator="11.5.8" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.5.8" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Local Authority Collaboration Regarding Planning and Development</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of collaborations with local authority for affordable housing for employees and students</td>
                        <td><?php echo (int)$collab_count; ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.9 Planning Development–New Build Standards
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
                            <button class="export-btn export-csv" data-indicator="11.5.9" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="11.5.9" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Planning Development–New Build Standards</td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of policies and/or plans adhering to sustainable standards of new builds</td>
                        <td><?php echo (int)$total_policy; ?></td>
                    </tr>
                    <tr>
                        <td>Total number of campus practices for sustainable standards of new builds</td>
                        <td><?php echo (int)$total_campus_prac; ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    11.5.10 Build on Brownfield Sites
                </div>
                
                <!-- ================== 11.5.10.1 Build on Brownfield Sites Summary ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Build on Brownfield Sites Summary</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.10.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.10.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Build on Brownfield Sites Summary</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Total</th>
                        </tr>
                        <tr>
                            <td>Total number of policies and/or plans in building infrastructure on brownfield sites</td>
                            <td><?php echo (int)$brwn_field_policy; ?></td>
                        </tr>
                        <tr>
                            <td>Total number of campus infrastructure built on brownfield sites</td>
                            <td><?php echo (int)$campus_infrastruct; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.5.10.2 Total Cost ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Total Cost</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.10.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.10.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Total Cost</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Amount</th>
                        </tr>
                        <tr>
                            <td>Total cost of building infrastructure on brownfield sites</td>
                            <td><?php echo number_format((float)$brwn_field_cost, 2); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- ================== 11.5.10.3 Fund Source ================== -->
                <div class="sub-indicator-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 class="sub-indicator-title" style="margin: 0; color: #FD6925;">Fund Source</h4>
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
                                <button class="export-btn export-csv" data-indicator="11.5.10.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="11.5.10.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                    
                    <table class="indicator-table">
                        <tr class="highlight-row">
                            <td colspan="2">Fund Source</td>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>Source</th>
                        </tr>
                        <tr>
                            <td>Fund source for building infrastructure on brownfield sites</td>
                            <td><?php echo !empty($brwn_field_source) ? htmlspecialchars($brwn_field_source) : 'N/A'; ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <a href="../tabulation.php" class="sdg11-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle export buttons
            document.addEventListener('click', function(e) {
                if (e.target.closest('.export-btn')) {
                    const exportBtn = e.target.closest('.export-btn');
                    const format = exportBtn.classList.contains('export-csv') ? 'csv' : 'excel';
                    const indicator = exportBtn.dataset.indicator;
                    
                    if (indicator) {
                        const currentYear = document.getElementById('yearFilter')?.value || new Date().getFullYear();
                        const currentCampus = document.getElementById('campusFilter')?.value || '<?php echo $selectedCampus; ?>';
                        
                        const exportUrl = `../sdg_export/sdg11export.php?sub_indicator=${indicator}&format=${format}&year=${currentYear}&campus=${currentCampus}`;
                        window.open(exportUrl, '_blank');
                    }
                }
            });
            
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
                        color: #FD6925;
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
                
                // Check if this is a table that should have stacked charts
                const isStackedChart = title.includes('Library Visitors') || 
                                     title.includes('Public Access to Museums') || 
                                     title.includes('Student Commuting Population Data') ||
                                     title.includes('Employee Commuting Population Data') ||
                                     title.includes('Proportion of Employees that Practice Remote Working') ||
                                     title.includes('Employee Housing Situation') ||
                                     title.includes('Student Housing Situation');
                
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
                                
                                // Skip header rows and totals
                                if (label && !label.includes('Month') && !label.includes('Year') && 
                                    !label.includes('Category') && !label.includes('Description') && 
                                    !label.includes('11.') && 
                                    !(label.includes('Total') && !label.includes('Total number of'))) {
                                    
                                    let maleValue, femaleValue;
                                    
                                    // Extract Male and Female values based on table structure
                                    if (cells.length >= 4) {
                                        // Most tables have structure: Category/Item | Male | Female | Total
                                        maleValue = parseFloat(cells[1].textContent.replace(/[^\d.-]/g, '')) || 0;
                                        femaleValue = parseFloat(cells[2].textContent.replace(/[^\d.-]/g, '')) || 0;
                                        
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
                                        backgroundColor: 'rgba(253, 105, 37, 0.8)', // SDG 11 Orange for Male
                                        borderColor: 'rgba(253, 105, 37, 1)',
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
                                                color: 'rgba(0, 0, 0, 0.1)'
                                            },
                                            ticks: {
                                                color: '#FD6925'
                                            }
                                        },
                                        y: {
                                            stacked: true,
                                            grid: {
                                                color: 'rgba(0, 0, 0, 0.1)'
                                            },
                                            ticks: {
                                                color: '#FD6925'
                                            }
                                        }
                                    },
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'top',
                                            labels: {
                                                color: '#FD6925',
                                                font: {
                                                    weight: 'bold'
                                                }
                                            }
                                        },
                                        title: {
                                            display: true,
                                            text: title,
                                            color: '#FD6925',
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
                                
                                // Skip "Total number of pedestrian paths" for chart visualization
                                if (label === 'Total number of pedestrian paths') {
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
                                        'rgba(253, 105, 37, 0.8)',   // SDG 11 Orange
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
                                        'rgba(253, 105, 37, 1)',     // SDG 11 Orange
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
                                    color: '#FD6925'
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
                                        color: '#FD6925'
                                    }
                                },
                                y: {
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#FD6925'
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
        });
    </script>
</body>
</html> 