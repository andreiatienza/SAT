<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg5_report_backend.php");

// Pass the selected campus to the backend
$GLOBALS['selectedCampus'] = $selectedCampus;

// Fetch points per indicator and total points for SDG 5
function get_sdg5_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 5
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')
                WHERE i.sdg_ID = 5
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')
                WHERE i.sdg_ID = 5
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 5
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
        } elseif ($campus === 'PABLO_BORBON_CAMPUSES' || $campus === 'ALANGILAN_CAMPUSES') {
            $pt = round($pt / 4, 2);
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
    if ($sessionCampus === 'ALANGILAN') {
        $selectedCampus = 'ALANGILAN_CAMPUSES';
    } elseif ($sessionCampus === 'PABLO BORBON') {
        $selectedCampus = 'PABLO_BORBON_CAMPUSES';
    } else {
        $selectedCampus = $sessionCampus;
    }
}
list($indicatorPoints, $totalPoints) = get_sdg5_points($selectedYear, $selectedCampus, $sessionCampus);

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
    <title>SDG 5 Tabulation</title>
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
             background: #FF3A21;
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
            border: 2px solid #FF3A21;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #e62e1a;
        }
        .indicator-table { margin-bottom: 20px; width: 100%; border-collapse: collapse; }
        .indicator-table th, .indicator-table td { border: 1px solid #ddd; padding: 8px; }
        .indicator-table th { background: #f8f9fa; color: #333; }
        .indicator-title {
             background: #FF3A21;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
         .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
             background: rgba(255, 58, 33, 0.1);
             color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg5-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
             background: #FF3A21;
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
        .sdg5-back-btn:hover {
             background: #e62e1a;
            color: #fff;
            text-decoration: none;
        }
        .sdg5-back-btn i {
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
             border-color: #FF3A21;
        }
        
        .indicator-container h3 {
             color: #FF3A21;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #FF3A21;
        }
        
        .main-indicator-container {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .main-indicator-title {
            background-color: #FF3A21;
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
        
        /* Nested sub-indicator containers remain invisible and without margins */
        .sub-indicator-container .sub-indicator-container {
            border: 1px solid transparent;
            margin: 0;
            padding: 10px;
        }
        
        .sub-indicator-title {
             color: #FF3A21;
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
             border-color: #FF3A21;
        }
        
        .view-toggle-icon:hover {
             border-color: #FF3A21;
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
             background: #FF3A21;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
             background: #FF3A21;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
             background: #FF3A21;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
             background: #FF3A21;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
             background: #FF3A21;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
             background: #FF3A21;
            border-radius: 50%;
        }
        
        /* Chart container styles */
        .chart-container {
            padding: 20px;
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin: 10px 0;
            text-align: center;
            color: #FF3A21;
            height: 200px;
            min-height: 300px;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #FF3A21;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
             background: #FF3A21;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
             background: #FF3A21;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #FF3A21;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(255, 58, 33, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
             color: #FF3A21;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #fff5f7;
             color: #FF3A21;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #FF3A21;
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
             color: #FF3A21;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
             border-color: #FF3A21;
            background: #f8f9fa;
             color: #FF3A21;
        }
        .export-btn .icon {
            font-size: 1.1em;
        }
        /* Enhanced CSS Effects for SDG 5 */
        .filter-container {
            transition: all 0.3s ease;
        }
        
        /* Hover effects for select elements */
        .filter-container select:hover {
            border-color: #ff3a21;
        }
        
        .filter-container select:focus {
            border-color: #ff3a21;
            box-shadow: 0 0 0 2px rgba(255, 58, 33, 0.2);
        }
        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(255, 58, 33, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #ff3a21;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #ff3a21;
            box-shadow: 0 0 0 2px rgba(255, 58, 33, 0.2);
        }
        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(255, 58, 33, 0.2);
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
            border: 2px solid #ff3a21;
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
            border-top: 5px solid #ff3a21;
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
        <div class="sdg-header">SDG 5 Gender Equality</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                <?php 
            // Only show campus dropdown for CSD and main campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:8px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #ff3a21; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
                    <?php if ($current_main === 'CSD'): ?>
                        <option value="CSD" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'CSD') echo 'selected'; ?>>All Campuses</option>
                        <optgroup label="Pablo Borbon Campuses">
                            <option value="PABLO_BORBON_CAMPUSES" <?php if($selectedCampus == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                            <?php foreach (['PABLO BORBON','LEMERY','ROSARIO','SAN JUAN'] as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Alangilan Campuses">
                            <option value="ALANGILAN_CAMPUSES" <?php if($selectedCampus == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                            <?php foreach (['ALANGILAN','LOBO','MABINI','BALAYAN'] as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Other Constituent Campuses">
                            <option value="ABOITIZ-LIMA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ABOITIZ-LIMA') echo 'selected'; ?>>ABOITIZ-LIMA</option>
                            <option value="LIPA" <?php if($selectedCampus == 'LIPA') echo 'selected'; ?>>LIPA</option>
                            <option value="JPLPC-MALVAR" <?php if($selectedCampus == 'JPLPC-MALVAR') echo 'selected'; ?>>JPLPC-MALVAR</option>
                            <option value="ARASOF-NASUGBU" <?php if($selectedCampus == 'ARASOF-NASUGBU') echo 'selected'; ?>>ARASOF-NASUGBU</option>
                        </optgroup>
                    <?php elseif ($current_main === 'PABLO BORBON'): ?>
                        <option value="PABLO_BORBON_CAMPUSES" <?php if($selectedCampus == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                        <?php foreach (['PABLO BORBON','LEMERY','ROSARIO','SAN JUAN'] as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($current_main === 'ALANGILAN'): ?>
                        <option value="ALANGILAN_CAMPUSES" <?php if($selectedCampus == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach (['ALANGILAN','LOBO','MABINI','BALAYAN'] as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($selectedCampus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <?php endif; ?>
    <div class="year-filter">
        <label for="yearFilter" style="font-weight:600; margin-right:8px;">Filter by Year:</label>
        <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #ff3a21; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #FF3A21; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #FF3A21; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(255, 58, 33, 0.15);">
                        <!-- Dynamically populated -->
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

    // Indicator Filter Functionality (dynamic like SDG15)
    const indicatorFilterBtn = document.getElementById('indicatorFilterBtn');
    const indicatorFilterDropdown = document.getElementById('indicatorFilterDropdown');

    function getIndicatorGroups() {
        const mainSet = new Set();
        const childMap = {};
        const addChild = function(main, code) {
            if (!childMap[main]) childMap[main] = new Set();
            childMap[main].add(code);
        };
        // Main from titles
        document.querySelectorAll('.main-indicator-title').forEach(function(titleEl){
            const text = titleEl.textContent.trim();
            const m = text.match(/^\d+\.\d+/);
            if (m) mainSet.add(m[0]);
        });
        // From data-indicator attributes
        document.querySelectorAll('.sub-indicator-container').forEach(function(containerEl){
            const code = containerEl.getAttribute('data-indicator');
            if (code && /^\d+\.\d+(?:\.\d+){0,3}$/.test(code)) {
                const parts = code.split('.');
                if (parts.length >= 2) {
                    const main = parts[0] + '.' + parts[1];
                    mainSet.add(main);
                    if (code !== main) addChild(main, code);
                }
            }
        });
        // From numeric titles
        document.querySelectorAll('.sub-indicator-title').forEach(function(titleEl){
            const text = titleEl.textContent.trim();
            const m = text.match(/^\d+\.\d+(?:\.\d+){0,3}/);
            if (m) {
                const code = m[0];
                const parts = code.split('.');
                if (parts.length >= 2) {
                    const main = parts[0] + '.' + parts[1];
                    mainSet.add(main);
                    if (code !== main) addChild(main, code);
                }
            }
        });
        const mainCodes = Array.from(mainSet).sort(function(a,b){ return a.localeCompare(b, undefined, {numeric:true}); });
        const grouped = mainCodes.map(function(main){
            const children = childMap[main] ? Array.from(childMap[main]).sort(function(a,b){ return a.localeCompare(b, undefined, {numeric:true}); }) : [];
            return { main: main, children: children };
        });
        return grouped;
    }

    function buildIndicatorDropdown() {
        if (!indicatorFilterDropdown) return;
        indicatorFilterDropdown.innerHTML = '';
        // All checkbox
        const allWrap = document.createElement('div');
        allWrap.style.padding = '8px 12px';
        allWrap.style.borderBottom = '1px solid #e0e0e0';
        const allCb = document.createElement('input');
        allCb.type = 'checkbox';
        allCb.id = 'all-indicators';
        allCb.checked = true;
        allCb.style.marginRight = '8px';
        const allLbl = document.createElement('label');
        allLbl.htmlFor = 'all-indicators';
        allLbl.style.margin = '0';
        allLbl.style.cursor = 'pointer';
        allLbl.style.fontWeight = '500';
        allLbl.textContent = 'All';
        allWrap.appendChild(allCb);
        allWrap.appendChild(allLbl);
        indicatorFilterDropdown.appendChild(allWrap);

        // Grouped items: list each main then its children directly under it
        const groups = getIndicatorGroups();
        // Excluded specific deep sub-indicators from showing in dropdown
        const excludedCodes = new Set([
            '5.2.1.1','5.2.1.2',
            '5.3.1.1','5.3.1.2','5.3.1.3',
            '5.3.4.1','5.3.4.2',
            '5.3.5.1','5.3.5.2','5.3.5.3','5.3.5.4','5.3.5.5',
            '5.4.1.1','5.4.1.2',
            '5.5.1.1','5.5.1.2',
            '5.5.2.1','5.5.2.2',
            '5.6.5.1','5.6.5.2',
            '5.6.6.1','5.6.6.2','5.6.6.3',
            '5.6.7.1','5.6.7.2','5.6.7.3',
            '5.6.8.1','5.6.8.2','5.6.8.3','5.6.8.4',
            '5.6.10.1','5.6.10.2',
            '5.7.3.1','5.7.3.2',
            '5.7.5.1','5.7.5.2',
            '5.7.6.1','5.7.6.1.1','5.7.6.1.2','5.7.6.2','5.7.6.2.1','5.7.6.2.2',
            '5.8.1.1','5.8.1.2','5.8.2.1','5.8.2.2',
            '5.9.3.1','5.9.3.2',
            '5.9.4.1','5.9.4.2','5.9.4.3'
        ]);
        groups.forEach(function(group){
            // main row
            const wrapMain = document.createElement('div');
            wrapMain.style.padding = '8px 12px';
            wrapMain.style.borderBottom = '1px solid #e0e0e0';
            const cbMain = document.createElement('input');
            cbMain.type = 'checkbox';
            cbMain.id = 'indicator-' + group.main;
            cbMain.style.marginRight = '8px';
            const lblMain = document.createElement('label');
            lblMain.htmlFor = cbMain.id;
            lblMain.style.margin = '0';
            lblMain.style.cursor = 'pointer';
            lblMain.style.fontWeight = '500';
            lblMain.textContent = group.main;
            wrapMain.appendChild(cbMain);
            wrapMain.appendChild(lblMain);
            indicatorFilterDropdown.appendChild(wrapMain);
            // children rows
            group.children.filter(function(code){ return !excludedCodes.has(code); }).forEach(function(code){
                const wrap = document.createElement('div');
                wrap.style.padding = '8px 12px';
                wrap.style.paddingLeft = '32px';
                wrap.style.borderBottom = '1px solid #e0e0e0';
                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.id = 'indicator-' + code;
                cb.style.marginRight = '8px';
                const lbl = document.createElement('label');
                lbl.htmlFor = cb.id;
                lbl.style.margin = '0';
                lbl.style.cursor = 'pointer';
                lbl.style.fontWeight = '500';
                lbl.textContent = code;
                wrap.appendChild(cb);
                wrap.appendChild(lbl);
                indicatorFilterDropdown.appendChild(wrap);
            });
        });

        attachIndicatorEvents();
        updateVisibleIndicators();
        updateButtonText();
    }

    function attachIndicatorEvents() {
        const checkboxes = indicatorFilterDropdown.querySelectorAll('input[type="checkbox"]');
        const allCheckbox = document.getElementById('all-indicators');
        checkboxes.forEach(function(checkbox){
            checkbox.addEventListener('change', function(){
                if (this.id === 'all-indicators') {
                    if (this.checked) {
                        checkboxes.forEach(function(cb){ if (cb.id !== 'all-indicators') cb.checked = false; });
                    }
                } else if (this.checked) {
                    if (allCheckbox) allCheckbox.checked = false;
                }
                const checkedSpecific = indicatorFilterDropdown.querySelectorAll('input[type="checkbox"]:checked:not(#all-indicators)');
                if (checkedSpecific.length === 0) {
                    if (allCheckbox) { allCheckbox.checked = true; allCheckbox.disabled = true; }
                } else {
                    if (allCheckbox) { allCheckbox.disabled = false; }
                }
                updateVisibleIndicators();
                updateButtonText();
            });
        });
        if (allCheckbox) { allCheckbox.checked = true; allCheckbox.disabled = true; }
    }

    function updateVisibleIndicators() {
        const checked = indicatorFilterDropdown ? indicatorFilterDropdown.querySelectorAll('input[type="checkbox"]:checked') : [];
        const allCheckbox = document.getElementById('all-indicators');
        if (!checked || checked.length === 0 || (allCheckbox && allCheckbox.checked)) {
            document.querySelectorAll('.main-indicator-container').forEach(function(c){ c.style.display = 'block'; });
            document.querySelectorAll('.sub-indicator-container').forEach(function(c){ c.style.display = 'block'; });
            return;
        }
        const selectedValues = Array.from(checked).map(function(cb){ return cb.id.replace('indicator-',''); });
        document.querySelectorAll('.main-indicator-container').forEach(function(container){
            // Derive main indicator code from its title text (e.g., "5.3 Student Access Measures")
            const titleEl = container.querySelector('.main-indicator-title');
            const t = titleEl ? titleEl.textContent.trim() : '';
            const m = t.match(/^\d+\.\d+/);
            const mainCode = m ? m[0] : '';
            const isMainSelected = mainCode && selectedValues.includes(mainCode);
            const hasSelectedSub = selectedValues.some(function(val){ return mainCode && val.startsWith(mainCode + '.'); });
            if (isMainSelected || hasSelectedSub) {
                container.style.display = 'block';
                container.querySelectorAll('.sub-indicator-container').forEach(function(sub){
                    // Prefer data-indicator attribute if present
                    const attrCode = sub.getAttribute('data-indicator');
                    let subCode = attrCode && /^\d+\.\d+(?:\.\d+){0,3}$/.test(attrCode) ? attrCode : '';
                    if (!subCode) {
                        const subTitleEl = sub.querySelector('.sub-indicator-title');
                        const st = subTitleEl ? subTitleEl.textContent.trim() : '';
                        const sm = st.match(/^\d+\.\d+(?:\.\d+){0,3}/);
                        subCode = sm ? sm[0] : '';
                    }

                    // For nested sub-indicators without numeric code, inherit from nearest ancestor that has a numeric code
                    let effectiveCode = subCode;
                    if (!effectiveCode) {
                        const parentWithCode = sub.parentElement ? sub.parentElement.closest('.sub-indicator-container') : null;
                        if (parentWithCode) {
                            const pAttr = parentWithCode.getAttribute('data-indicator');
                            if (pAttr && /^\d+\.\d+(?:\.\d+){0,3}$/.test(pAttr)) {
                                effectiveCode = pAttr;
                            } else {
                                const ptEl = parentWithCode.querySelector('.sub-indicator-title');
                                const pt = ptEl ? ptEl.textContent.trim() : '';
                                const pm = pt.match(/^\d+\.\d+(?:\.\d+){0,3}/);
                                if (pm) effectiveCode = pm[0];
                            }
                        }
                    }

                    if (isMainSelected) {
                        sub.style.display = 'block';
                    } else if (effectiveCode && selectedValues.includes(effectiveCode)) {
                        sub.style.display = 'block';
                    } else if (effectiveCode && selectedValues.some(function(val){ return effectiveCode.startsWith(val + '.'); })) {
                        sub.style.display = 'block';
                    } else {
                        sub.style.display = 'none';
                    }
                });
            } else {
                container.style.display = 'none';
            }
        });
    }

    function updateButtonText() {
        const button = document.getElementById('indicatorFilterBtn');
        if (!indicatorFilterDropdown || !button) return;
        const checked = indicatorFilterDropdown.querySelectorAll('input[type="checkbox"]:checked');
        const allCheckbox = document.getElementById('all-indicators');
        if (checked.length === 0 || (allCheckbox && allCheckbox.checked)) {
            button.textContent = 'All';
        } else if (checked.length === 1) {
            const label = checked[0].nextElementSibling ? checked[0].nextElementSibling.textContent : '1 Selected';
            button.textContent = label;
        } else {
            button.textContent = `${checked.length} Selected`;
        }
    }

    if (indicatorFilterBtn && indicatorFilterDropdown) {
        indicatorFilterBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const isVisible = indicatorFilterDropdown.style.display === 'block';
            indicatorFilterDropdown.style.display = isVisible ? 'none' : 'block';
        });
        document.addEventListener('click', function(e) {
            if (!indicatorFilterBtn.contains(e.target) && !indicatorFilterDropdown.contains(e.target)) {
                indicatorFilterDropdown.style.display = 'none';
            }
        });
        // Build after DOM is ready
        buildIndicatorDropdown();
    }
});
</script>
    </div>
    <div>
        <h2>Total SDG 5 Points: <span style="color:#FF3A21;"><?php echo $totalPoints; ?></span></h2>
        
        <div class="main-indicator-container">
            <div class="main-indicator-title">5.1 Research on gender equality</div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.1.1 Research on Gender Equality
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
                            <button class="export-btn export-csv" data-indicator="5.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Research on Gender Equality</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of research on gender equality</td>
                        <td><?php echo $total_research_on_gender_equality; ?></td>
                    </tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="5">Detailed Information</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of Research</th>
                        <th>Author</th>
                        <th>Total No. of Female Authors</th>
                        <th>Year of Publication</th>
                        <th>Total No. of Citations</th>
                    </tr>
                    <?php if (!empty($sdg5_research)): ?>
                        <?php foreach ($sdg5_research as $research): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($research['title']); ?></td>
                                <td><?php echo htmlspecialchars($research['author']); ?></td>
                                <td><?php echo htmlspecialchars($research['fem_author']); ?></td>
                                <td><?php echo htmlspecialchars($research['year']); ?></td>
                                <td><?php echo htmlspecialchars($research['citations']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;">No research data available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.2 First-generation female students</div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.2.1 Proportion of First-Generation Female Students
                </div>
                
                <!-- 5.2.1.1 Proportion of First-Generation Female Students -->
                <div class="sub-indicator-container" data-indicator="5.2.1.1">
                    <div class="sub-indicator-title">
                        Proportion of First-Generation Female Students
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
                            <button class="export-btn export-csv" data-indicator="5.2.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.2.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Proportion of First-Generation Female Students</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Category</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Students starting a degree</td>
                        <td><?php echo $total_male_first_students; ?></td>
                        <td><?php echo $total_female_first_students; ?></td>
                        <td><?php echo $total_first_stud; ?></td>
                    </tr>
                    <tr>
                        <td>First-generation students</td>
                        <td><?php echo $total_man_first_students; ?></td>
                        <td><?php echo $total_fem_first_students; ?></td>
                        <td><?php echo $total_first_gen_degree; ?></td>
                    </tr>
                </table>
            </div>

                <!-- 5.2.1.2 Students Starting a Degree and First-Generation Students - Percentages -->
                <div class="sub-indicator-container" data-indicator="5.2.1.2">
                <div class="sub-indicator-title">
                    Students Starting a Degree and First-Generation Students - Percentages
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
                            <button class="export-btn export-csv" data-indicator="5.2.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.2.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="3">Students Starting a Degree and First-Generation Students - Percentages</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Category</th>
                        <th>Male (%)</th>
                        <th>Female (%)</th>
                    </tr>
                    <tr>
                        <td>Students Starting a Degree</td>
                        <td><?php echo $percent_male_degree; ?>%</td>
                        <td><?php echo $percent_fem_degree; ?>%</td>
                    </tr>
                    <tr>
                        <td>First-Generation Students</td>
                        <td><?php echo $percent_man_first_gen; ?>%</td>
                        <td><?php echo $percent_female_first_gen; ?>%</td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.3 Student Access Measures</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.3.1 Tracking Access Measures for Students
                </div>
                
                <!-- 5.3.1.1 Tracking Access Measures for Students -->
                <div class="sub-indicator-container" data-indicator="5.3.1.1">
                    <div class="sub-indicator-title">
                        Tracking Access Measures for Students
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
                            <button class="export-btn export-csv" data-indicator="5.3.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.3.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Tracking Access Measures for Students</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>College Applicants</td>
                <td><?php echo $total_collage_male; ?></td>
                <td><?php echo $total_collage_female; ?></td>
                <td><?php echo $total_collage_applicants; ?></td>
            </tr>
            <tr>
                <td>Admitted College Applicants</td>
                <td><?php echo $total_admitted_male; ?></td>
                <td><?php echo $total_admitted_female; ?></td>
                <td><?php echo $total_admitted_collage; ?></td>
            </tr>
            <!-- <tr>
                <td>Enrollees in Programs</td>
                <td><?php echo $male_enrollees; ?></td>
                <td><?php echo $female_enrollees; ?></td>
                <td><?php echo $total_enrollees; ?></td>
            </tr> -->
        </table>
                </div>

                <!-- 5.3.1.2 Percentage Breakdown -->
                <div class="sub-indicator-container" data-indicator="5.3.1.2">
                    <div class="sub-indicator-title">
                        Percentage Breakdown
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
                                <button class="export-btn export-csv" data-indicator="5.3.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.3.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="3">Percentage Breakdown</td>
            </tr>
            <tr class="highlight-row">
                <th>Metric</th>
                <th>Male (%)</th>
                <th>Female (%)</th>
            </tr>
            <tr>
                <td>Percentage of college applicants</td>
                <td><?php echo number_format($percent_collage_male, 2); ?>%</td>
                <td><?php echo number_format($percent_collage_female, 2); ?>%</td>
            </tr>
            <tr>
                <td>Percentage of admitted college Applicants</td>
                <td><?php echo number_format($percent_admitted_male, 2); ?>%</td>
                <td><?php echo number_format($percent_admitted_female, 2); ?>%</td>
            </tr>
            <tr>
                <td>Percentage of admitted students who enrolled</td>
                <td><?php 
                    $percent_enrolled_male = ($total_enrollees > 0) ? round(($male_enrollees / $total_enrollees) * 100, 2) : 0;
                    echo number_format($percent_enrolled_male, 2); 
                ?>%</td>
                <td><?php 
                    $percent_enrolled_female = ($total_enrollees > 0) ? round(($female_enrollees / $total_enrollees) * 100, 2) : 0;
                    echo number_format($percent_enrolled_female, 2); 
                ?>%</td>
            </tr>
        </table>
                </div>

                <!-- 5.3.1.3 Number of Enrollees by Program -->
                <div class="sub-indicator-container" data-indicator="5.3.1.3">
                    <div class="sub-indicator-title">
                        Number of Enrollees by Program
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
                                <button class="export-btn export-csv" data-indicator="5.3.1.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.3.1.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Number of Enrollees by Program</td>
            </tr>
            <tr class="highlight-row">
                <th>Degree Program</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>

            <?php
            // Display enrollment data from database
            $enrollment_data = [
                ["Bachelor of Public Administration", $bpa_male_enrollees, $bpa_female_enrollees, $bpa_total_enrollees],
                ["BSBA major in Human Resource Management", $bamrm_male_enrollees, $bamrm_female_enrollees, $bamrm_total_enrollees],
                ["BSBA major in Marketing Management", $bsmm_male_enrollees, $bsmm_female_enrollees, $bsmm_total_enrollees],
                ["BSBA major in Operations Management", $baom_male_enrollees, $baom_female_enrollees, $baom_total_enrollees],
                ["BS in Management Accounting", $bsma_male_enrollees, $bsma_female_enrollees, $bsma_total_enrollees],
                ["BS in Psychology", $bsp_male_enrollees, $bsp_female_enrollees, $bsp_total_enrollees],
                ["BA in Communication", $bac_male_enrollees, $bac_female_enrollees, $bac_total_enrollees],
                ["BS in Industrial Technology", $bit_male_enrollees, $bit_female_enrollees, $bit_total_enrollees],
                ["BS in Industrial Engineering", $bsie_male_enrollees, $bsie_female_enrollees, $bsie_total_enrollees],
                ["BIT - Electrical Technology", $bsit_et_male_enrollees, $bsit_et_female_enrollees, $bsit_et_total_enrollees],
                ["BIT - Electronics Technology", $bit_et_male_enrollees, $bit_et_female_enrollees, $bit_et_total_enrollees],
                ["BIT - Instrumental & Control Technology", $bit_ict_male_enrollees, $bit_ict_female_enrollees, $bit_ict_total_enrollees],
                ["BS in Computer Science", $bscs_male_enrollees, $bscs_female_enrollees, $bscs_total_enrollees],
                ["BS in Information Technology", $bsit_male_enrollees, $bsit_female_enrollees, $bsit_total_enrollees],
                ["BSE Major in English", $bseme_male_enrollees, $bseme_female_enrollees, $bseme_total_enrollees],
                ["BSE Major in Mathematics", $bsemm_male_enrollees, $bsemm_female_enrollees, $bsemm_total_enrollees],
                ["BSE Major in Sciences", $bsems_male_enrollees, $bsems_female_enrollees, $bsems_total_enrollees]
            ];

            
            foreach ($enrollment_data as $data) {
                $program = $data[0];
                $male = $data[1] ?? 0;
                $female = $data[2] ?? 0;
                $total = $data[3] ?? 0;
                
                echo "<tr>
                        <td>{$program}</td>
                         <td>" . number_format($male) . "</td>
                         <td>" . number_format($female) . "</td>
                         <td>" . number_format($total) . "</td>
                    </tr>";
            }
            ?>
        </table>
                </div>
            </div>


            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.3.2 Tracking Access Measures for Employees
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
                            <button class="export-btn export-csv" data-indicator="5.3.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.3.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="3">Job Applicants and Hired from Applicants - Percentages</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Male (%)</th>
                <th>Female (%)</th>
            </tr>
            <tr>
                <td>Job Applicants (per month)</td>
                <td><?php echo isset($percent_male_applicants) ? $percent_male_applicants : '0'; ?>%</td>
                <td><?php echo isset($percent_female_applicants) ? $percent_female_applicants : '0'; ?>%</td>
            </tr>
            <tr>
                <td>Hired from Applicants</td>
                <td><?php echo isset($percent_male_hired) ? $percent_male_hired : '0'; ?>%</td>
                <td><?php echo isset($percent_female_hired) ? $percent_female_hired : '0'; ?>%</td>
            </tr>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.3.3 Policy for Women Applications and Entry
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
                            <button class="export-btn export-csv" data-indicator="5.3.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.3.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Policy for Women Applications and Entry</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Women Applications and Entry Policies</td>
                <td><?php echo $total_total_women_entry_policy; ?></td>
            </tr>
            <tr>
                <td>PPAs Implemented Under This Policy</td>
                <td><?php echo $total_ppa_accordance_policy; ?></td>
            </tr>
        </table>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Details of Implemented PPAs</td>
            </tr>
            <tr class="highlight-row">
                <th>Title</th>
                <th>Description</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg5_ppa1_details)): ?>
                <?php foreach ($sdg5_ppa1_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
            <?php endif; ?>
        </table>
            </div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.3.4 Women's Access Schemes (Internal/External)
                </div>
                
                <!-- 5.3.4.1 Scholarship Statistics -->
                <div class="sub-indicator-container" data-indicator="5.3.4.1">
                    <div class="sub-indicator-title">
                        Scholarship Statistics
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
                            <button class="export-btn export-csv" data-indicator="5.3.4.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.3.4.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Scholarship Statistics</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Percentage</th>
            </tr>
            <tr><td>Female scholarship recipients (overall)</td><td><?php echo isset($percent_scholar_female) ? $percent_scholar_female : '0'; ?>%</td></tr>
            <tr><td>Male scholarship recipients (overall)</td><td><?php echo isset($percent_scholar_male) ? $percent_scholar_male : '0'; ?>%</td></tr>
            <tr><td>Female recipients of private-funded scholarships (based on total student pop.)</td><td><?php echo isset($percent_private_female) ? $percent_private_female : '0'; ?>%</td></tr>
            <tr><td>Female recipients of government-funded scholarships (based on total female pop.)</td><td><?php echo isset($percent_govern_female) ? $percent_govern_female : '0'; ?>%</td></tr>
            <tr><td>Female recipients of both private and government-funded scholarships</td><td><?php echo isset($percent_priv_gov_female) ? $percent_priv_gov_female : '0'; ?>%</td></tr>
            <tr><td>Female recipients of other available scholarships</td><td><?php echo isset($percent_rec_other_female) ? $percent_rec_other_female : '0'; ?>%</td></tr>
        </table>
                </div>

                <!-- 5.3.4.2 Other Provisions for Women and Details of the Internal PPA -->
                <div class="sub-indicator-container" data-indicator="5.3.4.2">
                    <div class="sub-indicator-title">
                        Other Provisions for Women and Details of the Internal PPA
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
                                <button class="export-btn export-csv" data-indicator="5.3.4.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.3.4.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Other Provisions for Women</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Number</th>
            </tr>
            <tr><td>Total other PPAs exclusively for women</td><td><?php echo isset($totals_exclusive_women) ? $totals_exclusive_women : '0'; ?></td></tr>
            <tr><td>Internal PPAs</td><td><?php echo isset($number_internal_ppa) ? $number_internal_ppa : '0'; ?></td></tr>
            <tr><td>External PPAs</td><td><?php echo isset($number_external_ppa) ? $number_external_ppa : '0'; ?></td></tr>
        </table>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Details of the Internal PPA</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg5_ppa2_details)): ?>
                <?php foreach ($sdg5_ppa2_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No internal PPA details available.</td></tr>
            <?php endif; ?>
        </table>
                </div>
            </div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.3.5 Women's Application in Underrepresented Subjects
                </div>
                
                <!-- 5.3.5.1 Top 5 Male-Dominated Courses -->
                <div class="sub-indicator-container" data-indicator="5.3.5.1">
                    <div class="sub-indicator-title">
                        Top 5 Male-Dominated Courses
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
                            <button class="export-btn export-csv" data-indicator="5.3.5.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.3.5.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="3">Top 5 Male-Dominated Courses</td>
            </tr>
            <tr class="highlight-row">
                <th>Rank</th>
                <th>College</th>
                <th>Male Students</th>
            </tr>
            <?php if (!empty($top5_male_courses)): ?>
                <?php foreach ($top5_male_courses as $i => $course): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($course['college']); ?></td>
                        <td><?php echo htmlspecialchars($course['male_students']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3" style="text-align:center;">No data available.</td></tr>
            <?php endif; ?>
        </table>
                </div>

                <!-- 5.3.5.2 Top 5 Female-Dominated Courses -->
                <div class="sub-indicator-container" data-indicator="5.3.5.2">
                    <div class="sub-indicator-title">
                        Top 5 Female-Dominated Courses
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
                                <button class="export-btn export-csv" data-indicator="5.3.5.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.3.5.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="3">Top 5 Female-Dominated Courses</td>
            </tr>
            <tr class="highlight-row">
                <th>Rank</th>
                <th>College</th>
                <th>Female Students</th>
            </tr>
            <?php if (!empty($top5_female_courses)): ?>
                <?php foreach ($top5_female_courses as $i => $course): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($course['college']); ?></td>
                        <td><?php echo htmlspecialchars($course['female_students']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3" style="text-align:center;">No data available.</td></tr>
            <?php endif; ?>
        </table>
                </div>

                <!-- 5.3.5.3 Courses with Least Male Representation -->
                <div class="sub-indicator-container" data-indicator="5.3.5.3">
                    <div class="sub-indicator-title">
                        Courses with Least Male Representation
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
                                <button class="export-btn export-csv" data-indicator="5.3.5.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.3.5.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="3">Courses with Least Male Representation</td>
            </tr>
            <tr class="highlight-row">
                <th>Rank</th>
                <th>College</th>
                <th>Male Students</th>
            </tr>
            <?php if (!empty($least_male_courses)): ?>
                <?php foreach ($least_male_courses as $i => $course): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($course['college']); ?></td>
                        <td><?php echo htmlspecialchars($course['male_students']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3" style="text-align:center;">No data available.</td></tr>
            <?php endif; ?>
        </table>
                </div>

                <!-- 5.3.5.4 Courses with Least Female Representation -->
                <div class="sub-indicator-container" data-indicator="5.3.5.4">
                    <div class="sub-indicator-title">
                        Courses with Least Female Representation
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
                                <button class="export-btn export-csv" data-indicator="5.3.5.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.3.5.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="3">Courses with Least Female Representation</td>
            </tr>
            <tr class="highlight-row">
                <th>Rank</th>
                <th>College</th>
                <th>Female Students</th>
            </tr>
            <?php if (!empty($least_female_courses)): ?>
                <?php foreach ($least_female_courses as $i => $course): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($course['college']); ?></td>
                        <td><?php echo htmlspecialchars($course['female_students']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3" style="text-align:center;">No data available.</td></tr>
            <?php endif; ?>
        </table>
                </div>

                <!-- 5.3.5.5 Women's Application Details and List of PPAs -->
                <div class="sub-indicator-container" data-indicator="5.3.5.5">
                    <div class="sub-indicator-title">
                        Women's Application Details and List of PPAs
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
                                <button class="export-btn export-csv" data-indicator="5.3.5.5" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.3.5.5" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Women's Application Details</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total Number of PPAs to Encourage Women's Application:</td>
                <td><?php echo isset($total_ppas_women_underrep) ? $total_ppas_women_underrep : '0'; ?></td>
            </tr>
        </table>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">List of PPAs</td>
            </tr>
            <tr class="highlight-row">
                <th>Title</th>
                <th>Short Description</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg5_ppa3_details)): ?>
                <?php foreach ($sdg5_ppa3_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
            <?php endif; ?>
        </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.4 Gender Equality in Student Enrollment</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.4.1 Proportion of Senior Female Academics
                </div>
                
                <!-- 5.4.1.1 Proportion of Senior Female Academics -->
                <div class="sub-indicator-container" data-indicator="5.4.1.1">
                    <div class="sub-indicator-title">
                        Proportion of Senior Female Academics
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
                            <button class="export-btn export-csv" data-indicator="5.4.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.4.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                        <td colspan="4">Proportion of Senior Female Academics</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Employees</td>
                <td><?php echo isset($total_male_employees) ? $total_male_employees : '0'; ?></td>
                <td><?php echo isset($total_female_employees) ? $total_female_employees : '0'; ?></td>
                <td><?php echo isset($total_employees) ? $total_employees : '0'; ?></td>
            </tr>
            <tr>
                <td>Academic/Teaching Staff</td>
                <td><?php echo isset($total_male_academic_staff) ? $total_male_academic_staff : '0'; ?></td>
                <td><?php echo isset($total_female_academic_staff) ? $total_female_academic_staff : '0'; ?></td>
                <td><?php echo isset($total_academic_staff) ? $total_academic_staff : '0'; ?></td>
            </tr>
            <tr>
                <td>Senior Academic Staff</td>
                <td><?php echo isset($total_male_senior_academic) ? $total_male_senior_academic : '0'; ?></td>
                <td><?php echo isset($total_female_senior_academic) ? $total_female_senior_academic : '0'; ?></td>
                <td><?php echo isset($total_senior_academic) ? $total_senior_academic : '0'; ?></td>
            </tr>
        </table>
                </div>

                <!-- 5.4.1.2 Percentage Breakdown -->
                <div class="sub-indicator-container" data-indicator="5.4.1.2">
                    <div class="sub-indicator-title">
                        Percentage Breakdown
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
                                <button class="export-btn export-csv" data-indicator="5.4.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.4.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Percentage Breakdown</td>
            </tr>
            <tr class="highlight-row">
                <th>Metric</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Percentage of women in total employee population</td>
                <td><?php echo isset($percent_women_total_employees) ? $percent_women_total_employees : '0'; ?>%</td>
            </tr>
            <tr>
                <td>Percentage of academic staff in senior roles (out of <?php echo isset($total_academic_staff) ? $total_academic_staff : '0'; ?> total)</td>
                <td><?php echo isset($percent_academic_staff_senior) ? $percent_academic_staff_senior : '0'; ?>%</td>
            </tr>
            <tr>
                <td>Percentage of senior academic staff who are women (<?php echo isset($total_female_senior_academic) ? $total_female_senior_academic : '0'; ?> out of <?php echo isset($total_senior_academic) ? $total_senior_academic : '0'; ?>)</td>
                <td><?php echo isset($percent_senior_academic_women) ? $percent_senior_academic_women : '0'; ?>%</td>
            </tr>
        </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.5 Gender Equality in Research</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.5.1 Proportion of Women Receiving Degrees
                </div>
                
                <!-- 5.5.1.1 Proportion of Women Receiving Degrees -->
                <div class="sub-indicator-container" data-indicator="5.5.1.1">
                    <div class="sub-indicator-title">
                        Proportion of Women Receiving Degrees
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
                            <button class="export-btn export-csv" data-indicator="5.5.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.5.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                        <td colspan="4">Proportion of Women Receiving Degrees</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Graduates</td>
                <td><?php echo isset($total_grads_male) ? $total_grads_male : '0'; ?></td>
                <td><?php echo isset($total_grads_female) ? $total_grads_female : '0'; ?></td>
                <td><?php echo isset($total_graduates) ? $total_graduates : '0'; ?></td>
            </tr>
        </table>
                </div>

                <!-- 5.5.1.2 Percentage Breakdown -->
                <div class="sub-indicator-container" data-indicator="5.5.1.2">
                    <div class="sub-indicator-title">
                        Percentage Breakdown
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
                                <button class="export-btn export-csv" data-indicator="5.5.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.5.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="3">Percentage Breakdown</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Male</th>
                <th>Female</th>
            </tr>
            <tr>
                <td>Graduates</td>
                <td><?php echo isset($percentage_male_grads) ? $percentage_male_grads : '0'; ?>%</td>
                <td><?php echo isset($percentage_female_grads) ? $percentage_female_grads : '0'; ?>%</td>
            </tr>
        </table>
                </div>
            </div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.5.2 Proportion of Applicants for Graduation to Total Number of Graduates
                </div>
                
                <!-- 5.5.2.1 Proportion of Applicants for Graduation to Total Number of Graduates -->
                <div class="sub-indicator-container" data-indicator="5.5.2.1">
                    <div class="sub-indicator-title">
                        Proportion of Applicants for Graduation to Total Number of Graduates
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
                            <button class="export-btn export-csv" data-indicator="5.5.2.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.5.2.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                        <td colspan="4">Proportion of Applicants for Graduation to Total Number of Graduates</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Applicants for Graduation</td>
                <td><?php echo isset($total_male) ? $total_male : '0'; ?></td>
                <td><?php echo isset($total_female) ? $total_female : '0'; ?></td>
                <td><?php echo isset($total_applicants) ? $total_applicants : '0'; ?></td>
            </tr>
        </table>
                </div>

                <!-- 5.5.2.2 Percentage Breakdown -->
                <div class="sub-indicator-container" data-indicator="5.5.2.2">
                    <div class="sub-indicator-title">
                        Percentage Breakdown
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
                                <button class="export-btn export-csv" data-indicator="5.5.2.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.5.2.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Percentage Breakdown</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Percentage</th>
            </tr>
            <tr>
                <td>Applicants who graduated</td>
                <td><?php echo isset($percentage_grads_graduate) ? $percentage_grads_graduate : '0'; ?>%</td>
            </tr>
        </table>
                </div>
            </div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.5.3 Number of Graduates by Broad Subject Areas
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
                            <button class="export-btn export-csv" data-indicator="5.5.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.5.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                        <td colspan="4">Number of Graduates by Broad Subject Areas</td>
            </tr>
            <tr class="highlight-row">
                <th>Subject Area</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>STEM</td>
                <td><?php echo isset($male_stem) ? $male_stem : '0'; ?></td>
                <td><?php echo isset($female_stem) ? $female_stem : '0'; ?></td>
                <td><?php echo isset($total_stem) ? $total_stem : '0'; ?></td>
            </tr>
            <tr>
                <td>Medicine</td>
                <td><?php echo isset($male_med) ? $male_med : '0'; ?></td>
                <td><?php echo isset($female_med) ? $female_med : '0'; ?></td>
                <td><?php echo isset($total_med) ? $total_med : '0'; ?></td>
            </tr>
            <tr>
                <td>Arts and Humanities / Social Sciences</td>
                <td><?php echo isset($male_arts) ? $male_arts : '0'; ?></td>
                <td><?php echo isset($female_arts) ? $female_arts : '0'; ?></td>
                <td><?php echo isset($total_arts) ? $total_arts : '0'; ?></td>
            </tr>
        </table>
            </div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.5.4 Proportion of Female Graduates by Broad Subject Areas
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
                            <button class="export-btn export-csv" data-indicator="5.5.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.5.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                        <td colspan="2">Proportion of Female Graduates by Broad Subject Areas</td>
            </tr>
            <tr class="highlight-row">
                <th>Subject Area</th>
                <th>% Female Graduates</th>
            </tr>
            <tr>
                <td>STEM</td>
                <td><?php echo isset($fem_stem) ? $fem_stem : '0'; ?>%</td>
            </tr>
            <tr>
                <td>Medicine</td>
                <td><?php echo isset($fem_meds) ? $fem_meds : '0'; ?>%</td>
            </tr>
            <tr>
                <td>Arts and Humanities / Social Sciences</td>
                <td><?php echo isset($fem_arts) ? $fem_arts : '0'; ?>%</td>
            </tr>
        </table>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.6 Women's Progress Measures for Students and Employees</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.6.1 Policy of Non-Discrimination Against Women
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
                            <button class="export-btn export-csv" data-indicator="5.6.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Policy of Non-Discrimination Against Women</td>
            </tr>
            <tr>
                <td>Total number of non-discrimination against women policies:</td>
                <td><?php echo isset($total_total_non_discrimination_women) ? $total_total_non_discrimination_women : '0'; ?></td>
            </tr>
            <tr>
                <td>Total number of PPAs implemented under the policy:</td>
                <td><?php echo isset($total_ppas) ? $total_ppas : '0'; ?></td>
            </tr>
        </table>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Implemented PPAs (Programs, Projects, or Activities)</td>
            </tr>
            <tr class="highlight-row">
                <th>Title</th>
                <th>Short Description</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg5_ppa4_details)): ?>
                <?php foreach ($sdg5_ppa4_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.6.2 Non-Discrimination Policies for Transgender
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
                            <button class="export-btn export-csv" data-indicator="5.6.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Non-Discrimination Policies for Transgender</td>
            </tr>
            <tr>
                <td>Total number of non-discrimination policies for transgender individuals:</td>
                <td><?php echo isset($total_total_transgender_policies) ? $total_total_transgender_policies : '0'; ?></td>
            </tr>
            <tr>
                <td>Total number of PPAs implemented under the policy:</td>
                <td><?php echo isset($total_transgender_ppas) ? $total_transgender_ppas : '0'; ?></td>
            </tr>
        </table>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Implemented PPA (Program, Project, or Activity)</td>
            </tr>
            <tr class="highlight-row">
                <th>Title</th>
                <th>Short Description</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg5_ppa5_details)): ?>
                <?php foreach ($sdg5_ppa5_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.6.3 Maternity and Paternity Policies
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
                            <button class="export-btn export-csv" data-indicator="5.6.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Maternity and Paternity Policies</td>
            </tr>
            <tr>
                <td>Total number of maternity and paternity policies:</td>
                <td><?php echo isset($total_total_maternity_paternity_policies) ? $total_total_maternity_paternity_policies : '0'; ?></td>
            </tr>
            <tr>
                <td>Total number of PPAs implemented in accordance with the policy:</td>
                <td><?php echo isset($total_ppas_implemented) ? $total_ppas_implemented : '0'; ?></td>
            </tr>
        </table>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Implemented PPAs (Programs, Projects, or Activities)</td>
            </tr>
            <tr class="highlight-row">
                <th>Title</th>
                <th>Short Description</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>
            <?php if (!empty($sdg5_ppa6_details)): ?>
                <?php foreach ($sdg5_ppa6_details as $ppa): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                        <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
            <?php endif; ?>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.6.4 Leave Privileges of Employees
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
                            <button class="export-btn export-csv" data-indicator="5.6.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="3">Leave Privileges of Employees</td>
            </tr>
            <tr class="highlight-row">
                <th>Type of Leave</th>
                <th>Number Availed</th>
                <th>Equivalent Amount</th>
            </tr>
            <tr>
                <td>Paternity Leave</td>
                <td><?php echo isset($total_paternity_leave) ? $total_paternity_leave : '0'; ?></td>
                <td><?php echo isset($total_amount_paternity_leave) ? $total_amount_paternity_leave : '0'; ?></td>
            </tr>
            <tr>
                <td>Maternity Leave</td>
                <td><?php echo isset($total_maternity_leave) ? $total_maternity_leave : '0'; ?></td>
                <td><?php echo isset($total_amount_maternity_leave) ? $total_amount_maternity_leave : '0'; ?></td>
            </tr>
            <tr>
                <td>Solo Parent Leave</td>
                <td><?php echo isset($total_solo_parent_leave) ? $total_solo_parent_leave : '0'; ?></td>
                <td><?php echo isset($total_amount_solo_parent_leave) ? $total_amount_solo_parent_leave : '0'; ?></td>
            </tr>
            <tr>
                <td>10-Day VAWC (Violence Against Women and Children) Leave</td>
                <td><?php echo isset($total_ten_day_leave_vawc) ? $total_ten_day_leave_vawc : '0'; ?></td>
                <td><?php echo isset($total_amount_ten_day_leave_vawc) ? $total_amount_ten_day_leave_vawc : '0'; ?></td>
            </tr>
            <tr>
                <td>Special Leave Benefits for Women</td>
                <td><?php echo isset($total_special_leave) ? $total_special_leave : '0'; ?></td>
                <td><?php echo isset($total_amount_special_leave) ? $total_amount_special_leave : '0'; ?></td>
            </tr>
        </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.6.5 Solo Parent
                </div>
                
                <!-- 5.6.5.1 Solo Parent -->
                <div class="sub-indicator-container" data-indicator="5.6.5.1">
                    <div class="sub-indicator-title">
                        Solo Parent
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
                            <button class="export-btn export-csv" data-indicator="5.6.5.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.5.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Solo Parent</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Solo parent employees</td>
                <td><?php echo isset($solo_parent_emp_male) ? $solo_parent_emp_male : '0'; ?></td>
                <td><?php echo isset($solo_parent_emp_female) ? $solo_parent_emp_female : '0'; ?></td>
                <td><?php echo isset($solo_parent_emp) ? $solo_parent_emp : '0'; ?></td>
            </tr>
            <tr>
                <td>Solo parent employees with solo parent ID</td>
                <td><?php echo isset($solo_emp_id_male) ? $solo_emp_id_male : '0'; ?></td>
                <td><?php echo isset($solo_emp_id_female) ? $solo_emp_id_female : '0'; ?></td>
                <td><?php echo isset($solo_emp_id) ? $solo_emp_id : '0'; ?></td>
            </tr>
            <tr>
                <td>Solo parent students</td>
                <td><?php echo isset($solo_parent_stud_male) ? $solo_parent_stud_male : '0'; ?></td>
                <td><?php echo isset($solo_parent_stud_female) ? $solo_parent_stud_female : '0'; ?></td>
                <td><?php echo isset($solo_parent_stud) ? $solo_parent_stud : '0'; ?></td>
            </tr>
            <tr>
                <td>Solo parent students with solo parent ID</td>
                <td><?php echo isset($solo_stud_id_male) ? $solo_stud_id_male : '0'; ?></td>
                <td><?php echo isset($solo_stud_id_female) ? $solo_stud_id_female : '0'; ?></td>
                <td><?php echo isset($solo_stud_id) ? $solo_stud_id : '0'; ?></td>
            </tr>
        </table>
                </div>

                <!-- 5.6.5.2 Children of Solo Parents -->
                <div class="sub-indicator-container" data-indicator="5.6.5.2">
                    <div class="sub-indicator-title">
                        Children of Solo Parents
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
                                <button class="export-btn export-csv" data-indicator="5.6.5.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.5.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Children of Solo Parents</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Employees who are children of solo parents</td>
                <td><?php echo isset($child_solo_emp) ? $child_solo_emp : '0'; ?></td>
            </tr>
            <tr>
                <td>Students who are children of solo parents</td>
                <td><?php echo isset($child_solo_stud) ? $child_solo_stud : '0'; ?></td>
            </tr>
        </table>
                </div>
            </div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.6.6 Childcare Facilities for Students
                </div>
                
                <!-- 5.6.6.1 Childcare Facilities for Students -->
                <div class="sub-indicator-container" data-indicator="5.6.6.1">
                    <div class="sub-indicator-title">
                        Childcare Facilities for Students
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
                            <button class="export-btn export-csv" data-indicator="5.6.6.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.6.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Childcare Facilities for Students</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total number of students who use the childcare facility (monthly)</td>
                <td><?php echo isset($total_studs_childcare_facility) ? $total_studs_childcare_facility : '0'; ?></td>
            </tr>
        </table>
                </div>

                <!-- 5.6.6.2 Childcare Compensation (Students) -->
                <div class="sub-indicator-container" data-indicator="5.6.6.2">
                    <div class="sub-indicator-title">
                        Childcare Compensation (Students)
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
                                <button class="export-btn export-csv" data-indicator="5.6.6.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.6.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Childcare Compensation (Students)</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Compensation</td>
                <td><?php echo isset($compensated) ? htmlspecialchars($compensated) : 'N/A'; ?></td>
            </tr>
        </table>
                </div>

                <!-- 5.6.6.3 Childcare Income from Paid Usage (Students) -->
                <div class="sub-indicator-container" data-indicator="5.6.6.3">
                    <div class="sub-indicator-title">
                        Childcare Income from Paid Usage (Students)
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
                                <button class="export-btn export-csv" data-indicator="5.6.6.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.6.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Childcare Income from Paid Usage (Students)</td>
            </tr>
            <tr class="highlight-row">
                <th>Category</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total amount of income from paid usage</td>
                <td>₱<?php echo isset($total_amount_income) ? $total_amount_income : '0'; ?></td>
            </tr>
        </table>
                </div>
            </div>

                     <div class="sub-indicator-container">
                 <div class="sub-indicator-title">
                     5.6.7 Childcare Facilities for Staff and Faculty
                </div>
                
                <!-- 5.6.7.1 Childcare Facilities for Staff and Faculty -->
                <div class="sub-indicator-container" data-indicator="5.6.7.1">
                    <div class="sub-indicator-title">
                        Childcare Facilities for Staff and Faculty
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
                            <button class="export-btn export-csv" data-indicator="5.6.7.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.7.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                 <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Childcare Facilities for Staff and Faculty</td>
                    </tr>
                     <tr class="highlight-row">
                         <th>Category</th>
                         <th>Value</th>
                     </tr>
                     <tr>
                         <td>Total number of staff and faculty who use the childcare facility (monthly)</td>
                         <td><?php echo isset($total_staff_faculty_childcare_facility_staff) ? $total_staff_faculty_childcare_facility_staff : '0'; ?></td>
                     </tr>
                 </table>
                </div>

                <!-- 5.6.7.2 Childcare Compensation -->
                <div class="sub-indicator-container" data-indicator="5.6.7.2">
                    <div class="sub-indicator-title">
                        Childcare Compensation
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
                                <button class="export-btn export-csv" data-indicator="5.6.7.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.7.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                 <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Childcare Compensation</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Category</th>
                        <th>Value</th>
                     </tr>
                     <tr>
                         <td>Compensation</td>
                         <td><?php echo isset($emp_compensated) ? htmlspecialchars($emp_compensated) : 'N/A'; ?></td>
                     </tr>
                </table>
                </div>

                <!-- 5.6.7.3 Childcare Income from Paid Usage -->
                <div class="sub-indicator-container" data-indicator="5.6.7.3">
                    <div class="sub-indicator-title">
                        Childcare Income from Paid Usage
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
                                <button class="export-btn export-csv" data-indicator="5.6.7.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.7.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Childcare Income from Paid Usage</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Category</th>
                        <th>Value</th>
                    </tr>
                     <tr>
                         <td>Total amount of income from paid usage</td>
                         <td>₱<?php echo isset($emp_total_amount_income) ? $emp_total_amount_income : '0'; ?></td>
                     </tr>
                 </table>
                </div>
             </div>

                     <div class="sub-indicator-container">
                 <div class="sub-indicator-title">
                     5.6.8 Women's Mentoring Schemes
                </div>
                
                <!-- 5.6.8.1 For Female Students and List of PPAs for Female Students -->
                <div class="sub-indicator-container" data-indicator="5.6.8.1">
                    <div class="sub-indicator-title">
                        For Female Students and List of PPAs for Female Students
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
                            <button class="export-btn export-csv" data-indicator="5.6.8.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.8.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                         </div>
                     </div>
                 </div>
                 <table class="indicator-table">
                     <tr class="highlight-row">
                         <td colspan="2">For Female Students</td>
                     </tr>
                     <tr class="highlight-row"><th>Details</th><th>Value</th></tr>
                     <tr><td>Total number of mentoring schemes</td><td><?php echo isset($total_mentor_scheme_count) ? $total_mentor_scheme_count : '0'; ?></td></tr>
                     <tr><td>Total female student participants</td><td><?php echo isset($total_female_studs_participate) ? $total_female_studs_participate : '0'; ?></td></tr>
                 </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">List of PPAs for Female Students:</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg5_ppa7_details)): ?>
                        <?php foreach ($sdg5_ppa7_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
                    <?php endif; ?>
                </table>
                </div>

                <!-- 5.6.8.2 Female Students Participation Percentage -->
                <div class="sub-indicator-container" data-indicator="5.6.8.2">
                    <div class="sub-indicator-title">
                        Female Students Participation Percentage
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
                                <button class="export-btn export-csv" data-indicator="5.6.8.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.8.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Female Students Participation Percentage</td>
                    </tr>
                    <tr class="highlight-row"><th>Description</th><th>Percentage (%)</th></tr>
                    <tr><td>Percentage of total female students</td><td><?php echo isset($percent_number_female_participate) ? number_format($percent_number_female_participate, 2) : '0.00'; ?>%</td></tr>
                </table>
                </div>

                <!-- 5.6.8.3 For Female Employees and List of PPAs for Female Employees -->
                <div class="sub-indicator-container" data-indicator="5.6.8.3">
                    <div class="sub-indicator-title">
                        For Female Employees and List of PPAs for Female Employees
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
                                <button class="export-btn export-csv" data-indicator="5.6.8.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.8.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">For Female Employees</td>
                    </tr>
                    <tr class="highlight-row"><th>Details</th><th>Value</th></tr>
                    <tr><td>Total number of mentoring schemes</td><td><?php echo isset($total_mentor_scheme_count) ? $total_mentor_scheme_count : '0'; ?></td></tr>
                    <tr><td>Total female employee participants</td><td><?php echo isset($total_emp_female_studs_participate) ? $total_emp_female_studs_participate : '0'; ?></td></tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">List of PPAs for Female Employees:</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg5_ppa8_details)): ?>
                        <?php foreach ($sdg5_ppa8_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
                    <?php endif; ?>
                </table>
                </div>

                <!-- 5.6.8.4 Female Employees Participation Percentage -->
                <div class="sub-indicator-container" data-indicator="5.6.8.4">
                    <div class="sub-indicator-title">
                        Female Employees Participation Percentage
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
                                <button class="export-btn export-csv" data-indicator="5.6.8.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.8.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Female Employees Participation Percentage</td>
                    </tr>
                    <tr class="highlight-row"><th>Description</th><th>Percentage (%)</th></tr>
                    <tr><td>Percentage of total female employees</td><td><?php echo isset($percent_emp_number_female_participate) ? number_format($percent_emp_number_female_participate, 2) : '0.00'; ?>%</td></tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.6.9 Policies Protecting Those Reporting Discrimination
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
                            <button class="export-btn export-csv" data-indicator="5.6.9" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.9" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Policies Protecting Those Reporting Discrimination</td>
                    </tr>
                    <tr class="highlight-row"><th>Details</th><th>Value</th></tr>
                    <tr><td>Total number of policies protecting those reporting discrimination</td><td><?php echo isset($total_total_policy_report) ? $total_total_policy_report : '0'; ?></td></tr>
                    <tr><td>Total number of PPAs implemented in accordance to the policy</td><td><?php echo isset($total_ppas_accordance) ? $total_ppas_accordance : '0'; ?></td></tr>
                </table>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">Implemented PPAs</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>
                    <?php if (!empty($sdg5_ppa9_details)): ?>
                        <?php foreach ($sdg5_ppa9_details as $ppa): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['cost']); ?></td>
                                <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No PPAs available.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.6.10 Reports Against Discrimination
                </div>
                
                <!-- 5.6.10.1 Reports Against Discrimination -->
                <div class="sub-indicator-container" data-indicator="5.6.10.1">
                    <div class="sub-indicator-title">
                        Reports Against Discrimination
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
                            <button class="export-btn export-csv" data-indicator="5.6.10.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.6.10.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Reports Against Discrimination</td>
                    </tr>
                    <tr class="highlight-row"><th>Description</th><th>Value</th></tr>
                    <tr><td>Total number of filed reports against discrimination</td><td><?php echo isset($total_filed_reports) ? $total_filed_reports : '0'; ?></td></tr>
                    <tr><td>Total number of resolved discrimination cases</td><td><?php echo isset($total_resolved_discrimination) ? $total_resolved_discrimination : '0'; ?></td></tr>
                </table>
                </div>

                <!-- 5.6.10.2 Discrimination Cases Resolution Percentage -->
                <div class="sub-indicator-container" data-indicator="5.6.10.2">
                    <div class="sub-indicator-title">
                        Discrimination Cases Resolution Percentage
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
                                <button class="export-btn export-csv" data-indicator="5.6.10.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.6.10.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Discrimination Cases Resolution Percentage</td>
                    </tr>
                    <tr class="highlight-row"><th>Description</th><th>Percentage (%)</th></tr>
                    <tr><td>% of filed discrimination cases resolved</td><td><?php echo isset($percent_discrimination_resolved) ? number_format($percent_discrimination_resolved, 2) : '0'; ?>%</td></tr>
                </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.7 Function GAD Mechanisms</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.7.1 GAD Focal Point System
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
                            <button class="export-btn export-csv" data-indicator="5.7.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.7.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">GAD Focal Point System</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Level of Functionality based on the FAT</td>
                        <td><?php echo isset($level_function_fat) ? $level_function_fat : '0'; ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.7.2 Committee on Decorum and Investigation (CODI)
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
                            <button class="export-btn export-csv" data-indicator="5.7.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.7.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Committee on Decorum and Investigation (CODI)</td>
                    </tr>
                    <tr>
                        <th>Criteria</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of activities conducted by CODI</td>
                        <td><?= $total_total_activities_campus_codi ?></td>
                    </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="4">List of PPAs for CODI:</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Title of the PPA</th>
                        <th>Short Description</th>
                        <th>Total Cost</th>
                        <th>Fund Source</th>
                    </tr>

                    <?php if (!empty($sdg5_ppa10_details)): ?>
                        <?php foreach ($sdg5_ppa10_details as $ppa): ?>
                            <tr>
                                <td><?= htmlspecialchars($ppa['title']) ?></td>
                                <td><?= htmlspecialchars($ppa['description']) ?></td>
                                <td><?= is_numeric($ppa['cost']) ? number_format($ppa['cost'], 2) : htmlspecialchars($ppa['cost']) ?></td>
                                <td><?= htmlspecialchars($ppa['fund']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center;">No PPA details available.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.7.3 Reports Against Sexual Harassment
                </div>
                
                <!-- 5.7.3.1 Reports Against Sexual Harassment -->
                <div class="sub-indicator-container" data-indicator="5.7.3.1">
                    <div class="sub-indicator-title">
                        Reports Against Sexual Harassment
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
                            <button class="export-btn export-csv" data-indicator="5.7.3.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.7.3.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Reports Against Sexual Harassment</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Indicator</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of filed sexual harassment cases</td>
                        <td><?= number_format($total_files_sa_cases) ?></td>
                    </tr>
                    <tr>
                        <td>Total number of resolved sexual harassment cases</td>
                        <td><?= number_format($total_resolved_sa_cases) ?></td>
                    </tr>
                </table>
                </div>

                <!-- 5.7.3.2 Sexual Harassment Cases Resolution Percentage -->
                <div class="sub-indicator-container" data-indicator="5.7.3.2">
                    <div class="sub-indicator-title">
                        Sexual Harassment Cases Resolution Percentage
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
                                <button class="export-btn export-csv" data-indicator="5.7.3.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.7.3.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Sexual Harassment Cases Resolution Percentage</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Percentage (%)</th>
                    </tr>
                    <tr>
                        <td>Percentage of resolved cases</td>
                        <td><?= number_format($percent_sa_cases_filed_resolved, 2) ?>%</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.7.4 VAW Desk and Officer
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
                            <button class="export-btn export-csv" data-indicator="5.7.4" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.7.4" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">VAW Desk and Officer</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                    <tr>
                        <td>VAW Desk Officer</td>
                        <td><?= htmlspecialchars($vawc_officer) ?></td>
                    </tr>
                </table>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.7.5 Reports on VAWC Cases
                </div>
                
                <!-- 5.7.5.1 Reports on VAWC Cases -->
                <div class="sub-indicator-container" data-indicator="5.7.5.1">
                    <div class="sub-indicator-title">
                        Reports on VAWC Cases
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
                            <button class="export-btn export-csv" data-indicator="5.7.5.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.7.5.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Reports on VAWC Cases</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Total</th>
                    </tr>
                    <tr>
                        <td>Total number of filed VAWC cases</td>
                        <td><?= number_format($total_files_vawc_cases) ?></td>
                    </tr>
                    <tr>
                        <td>Total number of resolved VAWC cases</td>
                        <td><?= number_format($total_resolved_vawc_cases) ?></td>
                    </tr>
                </table>
                </div>

                <!-- 5.7.5.2 VAWC Cases Resolution Percentage -->
                <div class="sub-indicator-container" data-indicator="5.7.5.2">
                    <div class="sub-indicator-title">
                        VAWC Cases Resolution Percentage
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
                                <button class="export-btn export-csv" data-indicator="5.7.5.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.7.5.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">VAWC Cases Resolution Percentage</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Percentage (%)</th>
                    </tr>
                    <tr>
                        <td>Percentage of VAWC cases filed in the campus resolved</td>
                        <td><?= number_format($percent_vawc_filed_resolve, 2) ?>%</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.7.6 Statistics on Abuse
                </div>
                
                <!-- 5.7.6.1 Students -->
                <div class="sub-indicator-container" data-indicator="5.7.6.1">
                    <div class="sub-indicator-title">
                        5.7.6.1 Students
                    </div>
                    
                    <!-- 5.7.6.1.1 Students -->
                    <div class="sub-indicator-container" data-indicator="5.7.6.1.1">
                        <div class="sub-indicator-title">
                            Student Population Who Experienced Abuse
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
                            <button class="export-btn export-csv" data-indicator="5.7.6.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.7.6.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
            <tr class="highlight-row">
                                <td colspan="4">Student Population Who Experienced Abuse</td>
            </tr>
            <tr class="highlight-row">
                <th>Type of Abuse</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Experienced abuse from family members</td>
                <td><?= $abuse_fam_stud_male ?></td>
                <td><?= $abuse_fam_stud_female ?></td>
                <td><?= $abuse_fam_stud ?></td>
            </tr>
            <tr>
                <td>Experienced abuse from former or current partner</td>
                <td><?= $abuse_former_stud_male ?></td>
                <td><?= $abuse_former_stud_female ?></td>
                <td><?= $abuse_former_stud ?></td>
            </tr>
            <tr>
                <td>Experienced abuse from other people</td>
                <td><?= $abuse_other_stud_male ?></td>
                <td><?= $abuse_other_stud_female ?></td>
                <td><?= $abuse_other_stud ?></td>
            </tr>
            <tr>
                <td>Reported the abuse to the authorities</td>
                <td><?= $report_stud_male ?></td>
                <td><?= $report_stud_female ?></td>
                <td><?= $report_stud ?></td>
            </tr>
            <tr>
                <td>Confided the abuse to a trusted person</td>
                <td><?= $confide_stud_male ?></td>
                <td><?= $confide_stud_female ?></td>
                <td><?= $confide_stud ?></td>
            </tr>
        </table>
                    </div>

                    <!-- 5.7.6.1.2 Percentage of Student Population Who Experienced Abuse -->
                    <div class="sub-indicator-container" data-indicator="5.7.6.1.2">
                        <div class="sub-indicator-title">
                            Percentage of Student Population Who Experienced Abuse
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
                                    <button class="export-btn export-csv" data-indicator="5.7.6.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" data-indicator="5.7.6.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                                </div>
                            </div>
                        </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Percentage of Student Population Who Experienced Abuse</td>
            </tr>
            <tr class="highlight-row">
                <th>Type of Abuse</th>
                <th>Percentage (%)</th>
            </tr>
            <tr>
                <td>From family members</td>
                <td><?= number_format($percent_fam_stud, 2) ?>%</td>
            </tr>
            <tr>
                <td>From former or current partners</td>
                <td><?= number_format($percent_former_stud, 2) ?>%</td>
            </tr>
            <tr>
                <td>From other people</td>
                <td><?= number_format($percent_other_stud, 2) ?>%</td>
            </tr>
        </table>
                    </div>
                </div>

                <!-- 5.7.6.2 Employees -->
                <div class="sub-indicator-container" data-indicator="5.7.6.2">
                    <div class="sub-indicator-title">
                        5.7.6.2 Employees
                    </div>
                    
                    <!-- 5.7.6.2.1 Employees -->
                    <div class="sub-indicator-container" data-indicator="5.7.6.2.1">
                        <div class="sub-indicator-title">
                            Employee Population Who Experienced Abuse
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
                                    <button class="export-btn export-csv" data-indicator="5.7.6.2.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" data-indicator="5.7.6.2.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                                </div>
                            </div>
                        </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                                <td colspan="4">Employee Population Who Experienced Abuse</td>
            </tr>
            <tr class="highlight-row">
                <th>Type of Abuse</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Experienced abuse from family members</td>
                <td><?= $abuse_fam_emp_male ?></td>
                <td><?= $abuse_fam_emp_female ?></td>
                <td><?= $abuse_fam_emp ?></td>
            </tr>
            <tr>
                <td>Experienced abuse from former or current partner</td>
                <td><?= $abuse_former_emp_male ?></td>
                <td><?= $abuse_former_emp_female ?></td>
                <td><?= $abuse_former_emp ?></td>
            </tr>
            <tr>
                <td>Experienced abuse from other people</td>
                <td><?= $abuse_other_emp_male ?></td>
                <td><?= $abuse_other_emp_female ?></td>
                <td><?= $abuse_other_emp ?></td>
            </tr>
            <tr>
                <td>Reported the abuse to the authorities</td>
                <td><?= $report_emp_male ?></td>
                <td><?= $report_emp_female ?></td>
                <td><?= $report_emp ?></td>
            </tr>
            <tr>
                <td>Confided the abuse to a trusted person</td>
                <td><?= $confide_emp_male ?></td>
                <td><?= $confide_emp_female ?></td>
                <td><?= $confide_emp ?></td>
            </tr>
        </table>
                    </div>

                    <!-- 5.7.6.2.2 Percentage of Employee Population Who Experienced Abuse -->
                    <div class="sub-indicator-container" data-indicator="5.7.6.2.2">
                        <div class="sub-indicator-title">
                            Percentage of Employee Population Who Experienced Abuse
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
                                    <button class="export-btn export-csv" data-indicator="5.7.6.2.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                    <button class="export-btn export-excel" data-indicator="5.7.6.2.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                                </div>
                            </div>
                        </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Percentage of Employee Population Who Experienced Abuse</td>
            </tr>
            <tr class="highlight-row">
                <th>Type of Abuse</th>
                <th>Percentage (%)</th>
            </tr>
            <tr>
                <td>From family members</td>
                <td><?= number_format($percent_fam_emp, 2) ?>%</td>
            </tr>
            <tr>
                <td>From former or current partners</td>
                <td><?= number_format($percent_former_emp, 2) ?>%</td>
            </tr>
            <tr>
                <td>From other people</td>
                <td><?= number_format($percent_other_emp, 2) ?>%</td>
            </tr>
                </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.8 GAD Budget Allocation and Utilization</div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.8.1 GAD Plan and Budget
                </div>
                
                <!-- 5.8.1.1 GAD Plan and Budget -->
                <div class="sub-indicator-container" data-indicator="5.8.1.1">
                    <div class="sub-indicator-title">
                        GAD Plan and Budget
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
                            <button class="export-btn export-csv" data-indicator="5.8.1.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.8.1.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">GAD Plan and Budget</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total campus GAA</td>
                        <td><?= $total_gaa ?></td>
                    </tr>
                    <tr>
                        <td>5% of total GAA</td>
                        <td><?= $percent_gaa ?></td>
                    </tr>
                    <tr>
                        <td>Total GAD fund allotted in the GPB</td>
                        <td><?= $total_gad ?></td>
                    </tr>
                </table>
                </div>

                <!-- 5.8.1.2 Percentage of GAD Fund Allotted -->
                <div class="sub-indicator-container" data-indicator="5.8.1.2">
                    <div class="sub-indicator-title">
                        Percentage of GAD Fund Allotted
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
                                <button class="export-btn export-csv" data-indicator="5.8.1.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.8.1.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Percentage of GAD Fund Allotted</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Percentage (%)</th>
                    </tr>
                    <tr>
                        <td>Percentage of GAD fund allotted in the GPB for gender mainstreaming</td>
                        <td><?= $percent_gad ?>%</td>
                    </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.8.2 GAD Accomplishment Report
                </div>
                
                <!-- 5.8.2.1 GAD Accomplishment Report -->
                <div class="sub-indicator-container" data-indicator="5.8.2.1">
                    <div class="sub-indicator-title">
                        GAD Accomplishment Report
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
                            <button class="export-btn export-csv" data-indicator="5.8.2.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.8.2.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">GAD Accomplishment Report</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total GAD fund utilized</td>
                        <td><?php echo number_format($total_gad_utilized, 2); ?></td>
                    </tr>
                </table>
                </div>

                <!-- 5.8.2.2 Percentage of GAA Utilized for Gender Mainstreaming -->
                <div class="sub-indicator-container" data-indicator="5.8.2.2">
                    <div class="sub-indicator-title">
                        Percentage of GAA Utilized for Gender Mainstreaming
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
                                <button class="export-btn export-csv" data-indicator="5.8.2.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.8.2.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Percentage of GAA Utilized for Gender Mainstreaming</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Percentage (%)</th>
                    </tr>
                    <tr>
                        <td>Percentage of total campus GAA utilized for gender mainstreaming of the campus</td>
                        <td><?php echo number_format($percentage_gaa_utilized, 2); ?>%</td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.9 GAD Advocacies</div>
            
            <div class="sub-indicator-container" data-indicator="5.9.1">
                <div class="sub-indicator-title">
                    5.9.1 Capacity Development Sessions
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
                            <button class="export-btn export-csv" data-indicator="5.9.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.9.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Capacity Development Sessions</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total number of implemented CapDev sessions</td>
                <td><?php echo $total_capdev_sessions; ?></td>
            </tr>
            <tr>
                <td>Total number of beneficiaries</td>
                <td><?php echo $total_beneficiaries; ?></td>
            </tr>
        </table>

        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Details of Capacity Development Sessions</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg5_ppa11_details)): ?>
                <?php foreach ($sdg5_ppa11_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo is_numeric($item['cost']) ? number_format($item['cost'], 2) : htmlspecialchars($item['cost']); ?></td>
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

            <div class="sub-indicator-container" data-indicator="5.9.2">
                <div class="sub-indicator-title">
                    5.9.2 GAD Observances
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
                            <button class="export-btn export-csv" data-indicator="5.9.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.9.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">GAD Observances</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Count</th>
            </tr>
            <tr>
                <td>Total number of conducted GAD observances</td>
                <td><?php echo $total_total_conducted_gad; ?></td>
            </tr>
        </table>

        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="4">Details of GAD Observances</td>
            </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description of the PPA</th>
                <th>Total Cost</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg5_ppa12_details)): ?>
                <?php foreach ($sdg5_ppa12_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo is_numeric($item['cost']) ? number_format($item['cost'], 2) : htmlspecialchars($item['cost']);?></td>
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
                    5.9.3 GAD IEC Materials
                </div>
                
                <!-- 5.9.3.1 GAD IEC Materials -->
                <div class="sub-indicator-container" data-indicator="5.9.3.1">
                    <div class="sub-indicator-title">
                        GAD IEC Materials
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
                            <button class="export-btn export-csv" data-indicator="5.9.3.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.9.3.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">GAD IEC Materials</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total number of GAD IEC materials produced and disseminated</td>
                <td><?php echo $total_materials_prod; ?></td>
            </tr>
            <tr>
                <td>Total number of other IEC materials reviewed for gender-fair language/images</td>
                <td><?php echo $total_materials_rev; ?></td>
            </tr>
        </table>
                </div>

                <!-- 5.9.3.2 GAD IEC Materials Cost -->
                <div class="sub-indicator-container" data-indicator="5.9.3.2">
                    <div class="sub-indicator-title">
                        GAD IEC Materials Cost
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
                                <button class="export-btn export-csv" data-indicator="5.9.3.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.9.3.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
        <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">GAD IEC Materials Cost</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Amount</th>
            </tr>
            <tr>
                <td>Total cost</td>
                <td>₱<?php echo number_format($total_cost, 2); ?></td>
            </tr>
                </table>
                </div>
            </div>

            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.9.4 Library Resources
                </div>
                
                <!-- 5.9.4.1 Library Resources -->
                <div class="sub-indicator-container" data-indicator="5.9.4.1">
                    <div class="sub-indicator-title">
                        Library Resources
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
                            <button class="export-btn export-csv" data-indicator="5.9.4.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.9.4.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Library Resources</td>
                    </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Total number of purchased GAD-related printed books (per title)</td>
                <td><?php echo $total_purchase_gad_printed_books; ?></td>
            </tr>
            <tr>
                <td>Total number of purchased GAD-related e-source books (per title)</td>
                <td><?php echo $total_purchase_gad_resources; ?></td>
            </tr>
                </table>
                </div>

                <!-- 5.9.4.2 Library Resources Utilization -->
                <div class="sub-indicator-container" data-indicator="5.9.4.2">
                    <div class="sub-indicator-title">
                        Library Resources Utilization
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
                                <button class="export-btn export-csv" data-indicator="5.9.4.2" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.9.4.2" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Library Resources Utilization</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Amount</th>
            </tr>
            <tr>
                <td>Total amount utilized</td>
                <td>₱<?php echo number_format($total_amount, 2); ?></td>
            </tr>
                </table>
                </div>

                <!-- 5.9.4.3 GAD-related Resources Percentage -->
                <div class="sub-indicator-container" data-indicator="5.9.4.3">
                    <div class="sub-indicator-title">
                        GAD-related Resources Percentage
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
                                <button class="export-btn export-csv" data-indicator="5.9.4.3" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                                <button class="export-btn export-excel" data-indicator="5.9.4.3" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                            </div>
                        </div>
                    </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">GAD-related Resources Percentage</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Percentage (%)</th>
                    </tr>
            <tr>
                <td>Percentage of GAD-related resources in the library</td>
                <td><?php echo $percent_gad_related_library; ?>%</td>
            </tr>
                </table>
                </div>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.10 Gender Equality in Instruction</div>
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.10.1 Courses Integrated with Gender Perspective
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
                            <button class="export-btn export-csv" data-indicator="5.10.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.10.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="2">Courses Integrated with Gender Perspective</td>
                    </tr>
                    <tr class="highlight-row">
                        <th>Description</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Total number of courses integrated with gender perspective</td>
                        <td><?php echo $total_courses; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="main-indicator-container">
            <div class="main-indicator-title">5.11 Gender Equality in Extension</div>
            
            <div class="sub-indicator-container">
                <div class="sub-indicator-title">
                    5.11.1 Extension PPAs Integrated with Gender Perspective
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
                            <button class="export-btn export-csv" data-indicator="5.11.1" title="Export as CSV"><i class="bi bi-filetype-csv icon"></i>CSV</button>
                            <button class="export-btn export-excel" data-indicator="5.11.1" title="Export as Excel"><i class="bi bi-file-earmark-excel icon"></i>Excel</button>
                        </div>
                    </div>
                </div>
                <table class="indicator-table">
            <tr class="highlight-row">
                <td colspan="2">Extension PPAs Integrated with Gender Perspective</td>
            </tr>
            <tr class="highlight-row">
                <th>Description</th>
                <th>Total</th>
            </tr>
            <tr>
                <td>Total number of extension PPAs integrated with gender perspective</td>
                <td><?php echo $total_total_extension_ppas_gender_perspective; ?></td>
            </tr>
                </table>

                <table class="indicator-table">
                    <tr class="highlight-row">
                        <td colspan="6">Detailed PPAs</td>
                    </tr>
            <tr class="highlight-row">
                <th>Title of the PPA</th>
                <th>Short Description</th>
                <th>Male Beneficiaries</th>
                <th>Female Beneficiaries</th>
                <th>Total Cost (₱)</th>
                <th>Fund Source</th>
            </tr>

            <?php if (!empty($sdg5_ppa13_details)): ?>
                <?php foreach ($sdg5_ppa13_details as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo is_numeric($item['male_bene']) ? number_format($item['male_bene']) : htmlspecialchars($item['male_bene']); ?></td>
                        <td><?php echo is_numeric($item['female_bene']) ? number_format($item['female_bene']) : htmlspecialchars($item['female_bene']); ?></td>
                        <td><?php echo is_numeric($item['cost']) ? number_format($item['cost'], 2) : htmlspecialchars($item['cost']); ?></td>
                        <td><?php echo htmlspecialchars($item['fund']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center;">No data available</td>
                </tr>
            <?php endif; ?>
                </table>
            </div>
        </div>


    </div>

    <a href="../tabulation.php" class="sdg5-back-btn">
        <i class="bi bi-arrow-left"></i>
    </a>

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
                
                // Determine view type based on the icon type
                const isChartIcon = toggleIcon.querySelector('.chart-icon');
                const isGridIcon = toggleIcon.querySelector('.grid-icon');
                
                // Remove active class from all icons in this sub-indicator
                subIndicatorContainer.querySelectorAll('.view-toggle-icon').forEach(icon => {
                    icon.classList.remove('active');
                });
                
                // Add active class to clicked icon
                toggleIcon.classList.add('active');
                
                // Handle view switching
                if (isChartIcon) {
                    showChartView(subIndicatorContainer);
                } else if (isGridIcon) {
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
                    color: #FF3A21;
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
            const title = titleElement.childNodes[0].textContent.trim();
            const indicatorId = container.getAttribute('data-indicator') || '';
            
            // Extract data from tables
            const tables = container.querySelectorAll('.indicator-table');
            const chartData = [];
            let stackedLabels = null;
            let stackedDatasets = null;
            
            // Special handling for Research on Gender Equality (5.1.1)
            if (title.includes('Research on Gender Equality')) {
                // Use the summary data from first table (Total number of research on gender equality)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows but include the total row for research
                            if (label.toLowerCase().includes('description') ||
                                row.classList.contains('highlight-row')) {
                                return;
                            }
                            
                            // Try to parse numeric values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Scholarship Statistics')) {
                // Special handling for Scholarship Statistics
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows
                            if (label.toLowerCase().includes('category') ||
                                label.toLowerCase().includes('scholarship statistics') ||
                                row.classList.contains('highlight-row')) {
                                return;
                            }
                            
                            // Parse percentage values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            
                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Other Provisions for Women')) {
                // Special handling for Other Provisions for Women
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows
                            if (label.toLowerCase().includes('category') ||
                                label.toLowerCase().includes('other provisions for women') ||
                                row.classList.contains('highlight-row')) {
                                return;
                            }
                            
                            // Parse numeric values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            
                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Proportion of First-Generation Female Students')) {
                // Build stacked datasets: Male vs Female across categories
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.3.1.1') {
                // 5.3.1.1 Tracking Access Measures for Students (Male/Female stacked)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.3.1.2') {
                // 5.3.1.2 Percentage Breakdown (Male/Female percentages stacked)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 3) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male (%)', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female (%)', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.3.1.3') {
                // 5.3.1.3 Number of Enrollees by Program (Male/Female stacked per program)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const programs = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const program = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (program && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                programs.push(program);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (programs.length > 0) {
                        stackedLabels = programs;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (title.includes('Students Starting a Degree and First-Generation Students - Percentages')) {
                // Build stacked datasets (percentages) Male vs Female across categories
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 3) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male (%)', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female (%)', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (title.includes('Top 5 Male-Dominated Courses')) {
                // Special handling for Top 5 Male-Dominated Courses
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        
                        if (cells.length >= 3) {
                            const rank = cells[0].textContent.trim(); // Rank (1st column)
                            const college = cells[1].textContent.trim(); // College name (2nd column)
                            const studentCount = cells[2].textContent.trim(); // Student count (3rd column)
                            
                            // Skip header rows - be more specific
                            if (row.classList.contains('highlight-row') ||
                                college.toLowerCase() === 'college' ||
                                college.toLowerCase() === 'rank' ||
                                college.toLowerCase().includes('top 5') ||
                                college.toLowerCase().includes('male-dominated')) {
                                return;
                            }
                            
                            // Skip if no data (empty cells or "No data available")
                            if (college === '' || college.toLowerCase().includes('no data') || 
                                studentCount === '' || studentCount.toLowerCase().includes('no data')) {
                                return;
                            }
                            
                            // Parse student count as numeric value (third column)
                            let numericValue = parseFloat(studentCount.replace(/[^\d.-]/g, ''));
                            
                            // Include all valid values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: rank + '. ' + college, // Use "Rank. College" as label
                                    value: numericValue // Use student count as value
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Top 5 Female-Dominated Courses')) {
                // Special handling for Top 5 Female-Dominated Courses
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        
                        if (cells.length >= 3) {
                            const rank = cells[0].textContent.trim(); // Rank (1st column)
                            const college = cells[1].textContent.trim(); // College name (2nd column)
                            const studentCount = cells[2].textContent.trim(); // Student count (3rd column)
                            
                            // Skip header rows - be more specific
                            if (row.classList.contains('highlight-row') ||
                                college.toLowerCase() === 'college' ||
                                college.toLowerCase() === 'rank' ||
                                college.toLowerCase().includes('top 5') ||
                                college.toLowerCase().includes('female-dominated')) {
                                return;
                            }
                            
                            // Skip if no data (empty cells or "No data available")
                            if (college === '' || college.toLowerCase().includes('no data') || 
                                studentCount === '' || studentCount.toLowerCase().includes('no data')) {
                                return;
                            }
                            
                            // Parse student count as numeric value (third column)
                            let numericValue = parseFloat(studentCount.replace(/[^\d.-]/g, ''));
                            
                            // Include all valid values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: rank + '. ' + college, // Use "Rank. College" as label
                                    value: numericValue // Use student count as value
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Courses with Least Male Representation')) {
                // Special handling for Courses with Least Male Representation
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        
                        if (cells.length >= 3) {
                            const rank = cells[0].textContent.trim(); // Rank (1st column)
                            const college = cells[1].textContent.trim(); // College name (2nd column)
                            const studentCount = cells[2].textContent.trim(); // Student count (3rd column)
                            
                            // Skip header rows - be more specific
                            if (row.classList.contains('highlight-row') ||
                                college.toLowerCase() === 'college' ||
                                college.toLowerCase() === 'rank' ||
                                college.toLowerCase().includes('least male') ||
                                college.toLowerCase().includes('representation')) {
                                return;
                            }
                            
                            // Skip if no data (empty cells or "No data available")
                            if (college === '' || college.toLowerCase().includes('no data') || 
                                studentCount === '' || studentCount.toLowerCase().includes('no data')) {
                                return;
                            }
                            
                            // Parse student count as numeric value (third column)
                            let numericValue = parseFloat(studentCount.replace(/[^\d.-]/g, ''));
                            
                            // Include all valid values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: rank + '. ' + college, // Use "Rank. College" as label
                                    value: numericValue // Use student count as value
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Courses with Least Female Representation')) {
                // Special handling for Courses with Least Female Representation
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        
                        if (cells.length >= 3) {
                            const rank = cells[0].textContent.trim(); // Rank (1st column)
                            const college = cells[1].textContent.trim(); // College name (2nd column)
                            const studentCount = cells[2].textContent.trim(); // Student count (3rd column)
                            
                            // Skip header rows - be more specific
                            if (row.classList.contains('highlight-row') ||
                                college.toLowerCase() === 'college' ||
                                college.toLowerCase() === 'rank' ||
                                college.toLowerCase().includes('least female') ||
                                college.toLowerCase().includes('representation')) {
                                return;
                            }
                            
                            // Skip if no data (empty cells or "No data available")
                            if (college === '' || college.toLowerCase().includes('no data') || 
                                studentCount === '' || studentCount.toLowerCase().includes('no data')) {
                                return;
                            }
                            
                            // Parse student count as numeric value (third column)
                            let numericValue = parseFloat(studentCount.replace(/[^\d.-]/g, ''));
                            
                            // Include all valid values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: rank + '. ' + college, // Use "Rank. College" as label
                                    value: numericValue // Use student count as value
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Policy of Non-Discrimination Against Women')) {
                // Special handling for Policy of Non-Discrimination Against Women
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows
                            if (label.toLowerCase().includes('policy of non-discrimination') ||
                                row.classList.contains('highlight-row')) {
                                return;
                            }
                            
                            // Parse numeric values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            
                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Non-Discrimination Policies for Transgender')) {
                // Special handling for Non-Discrimination Policies for Transgender
                if (tables.length > 0) {
                    const mainTable = tables[0]; // First table contains the main data
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows - be more specific
                            if (label.toLowerCase() === 'non-discrimination policies for transgender' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }
                            
                            // Parse numeric values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            
                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Maternity and Paternity Policies')) {
                // Special handling for Maternity and Paternity Policies
                if (tables.length > 0) {
                    const mainTable = tables[0]; // First table contains the main data
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows - be more specific
                            if (label.toLowerCase() === 'maternity and paternity policies' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }
                            
                            // Parse numeric values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            
                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Childcare Facilities for Students')) {
                // Special handling for Childcare Facilities for Students
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            // Skip header rows
                            if (label.toLowerCase() === 'childcare facilities for students' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            // Parse numeric values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));

                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Childcare Income from Paid Usage (Students)')) {
                // Special handling for Childcare Income from Paid Usage (Students)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            // Skip header rows
                            if (label.toLowerCase() === 'childcare income from paid usage (students)' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            // Parse numeric values, strip currency symbols
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));

                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Percentage Breakdown') && indicatorId !== '5.5.1.2' && indicatorId !== '5.3.1.2' && indicatorId !== '5.5.2.2') {
                // Special handling for Percentage Breakdown in Proportion of Senior Female Academics
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows
                            if (label.toLowerCase().includes('metric') ||
                                label.toLowerCase().includes('percentage breakdown') ||
                                row.classList.contains('highlight-row')) {
                                return;
                            }
                            
                            // Parse percentage values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            
                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                             }
                         }
                     });
                 }
             } else if (title.includes('For Female Students and List of PPAs for Female Students')) {
                // Special handling for For Female Students
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'for female students' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Female Students Participation Percentage')) {
                // Special handling for Female Students Participation Percentage
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'female students participation percentage' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('For Female Employees and List of PPAs for Female Employees')) {
                // Special handling for For Female Employees
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'for female employees' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Female Employees Participation Percentage')) {
                // Special handling for Female Employees Participation Percentage
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'female employees participation percentage' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Women\'s Application Details')) {
                // Special handling for Women's Application Details
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows
                            if (label.toLowerCase().includes('description') ||
                                label.toLowerCase().includes('women\'s application details') ||
                                row.classList.contains('highlight-row')) {
                                return;
                            }
                            
                            // Parse numeric values
                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            
                            // Include all values, including 0
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                            }
                        }
                    });
                }
            } else if (title.includes('Childcare Facilities for Staff and Faculty')) {
                // Special handling for Childcare Facilities for Staff and Faculty
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            // Skip header rows
                            if (label.toLowerCase() === 'childcare facilities for staff and faculty' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Childcare Income from Paid Usage')) {
                // Special handling for Childcare Income from Paid Usage (staff/faculty)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            // Skip header rows
                            if (label.toLowerCase() === 'childcare income from paid usage' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Policies Protecting Those Reporting Discrimination')) {
                // Special handling for 5.6.9 Policies Protecting Those Reporting Discrimination
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'policies protecting those reporting discrimination' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Reports Against Discrimination')) {
                // Special handling for 5.6.10.1 Reports Against Discrimination
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'reports against discrimination' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Discrimination Cases Resolution Percentage')) {
                // Special handling for 5.6.10.2 Discrimination Cases Resolution Percentage
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'discrimination cases resolution percentage' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Committee on Decorum and Investigation (CODI)')) {
                // Special handling for 5.7.2 CODI
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'committee on decorum and investigation (codi)' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Reports Against Sexual Harassment')) {
                // Special handling for 5.7.3.1 Reports Against Sexual Harassment
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'reports against sexual harassment' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Sexual Harassment Cases Resolution Percentage')) {
                // Special handling for 5.7.3.2 Sexual Harassment Cases Resolution Percentage
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'sexual harassment cases resolution percentage' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Reports on VAWC Cases')) {
                // Special handling for 5.7.4.x Reports on VAWC Cases (if present later)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'reports on vawc cases' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('VAWC Cases Resolution Percentage')) {
                // Special handling for VAWC Cases Resolution Percentage (if present later)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'vawc cases resolution percentage' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('GAD Plan and Budget')) {
                // Special handling for 5.8.1.1 GAD Plan and Budget
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'gad plan and budget' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('GAD Accomplishment Report')) {
                // Special handling for 5.8.2.1 GAD Accomplishment Report
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'gad accomplishment report' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Percentage of GAA Utilized for Gender Mainstreaming')) {
                // Special handling for 5.8.2.2 Percentage of GAA Utilized for Gender Mainstreaming
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'percentage of gaa utilized for gender mainstreaming' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Capacity Development Sessions')) {
                // Special handling for 5.9.1 Capacity Development Sessions
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'capacity development sessions' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('GAD Observances')) {
                // Special handling for 5.9.2 GAD Observances
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'gad observances' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('GAD IEC Materials Cost')) {
                // Special handling for 5.9.3.2 GAD IEC Materials Cost
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'gad iec materials cost' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('GAD IEC Materials')) {
                // Special handling for 5.9.3.1 GAD IEC Materials (counts)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'gad iec materials' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Library Resources Utilization')) {
                // Special handling for 5.9.4.2 Library Resources Utilization (currency)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'library resources utilization' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Library Resources')) {
                // Special handling for 5.9.4.1 Library Resources (counts)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'library resources' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('GAD-related Resources Percentage')) {
                // Special handling for 5.9.4.3 GAD-related Resources Percentage
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'gad-related resources percentage' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Courses Integrated with Gender Perspective')) {
                // Special handling for 5.10.1 Courses Integrated with Gender Perspective
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'courses integrated with gender perspective' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Extension PPAs Integrated with Gender Perspective')) {
                // Special handling for 5.11.1 Extension PPAs Integrated with Gender Perspective
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();

                            if (label.toLowerCase() === 'extension ppas integrated with gender perspective' ||
                                row.classList.contains('highlight-row') ||
                                label === '') {
                                return;
                            }

                            let numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({ label, value: numericValue });
                            }
                        }
                    });
                }
            } else if (title.includes('Job Applicants and Hired from Applicants - Percentages')) {
                // 5.3.2 employees percentages stacked chart (Male/Female)
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 3) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male (%)', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female (%)', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (title.includes('5.3.2 Tracking Access Measures for Employees')) {
                // Detect specific percentages table by its heading text inside the first row
                if (tables.length > 0) {
                    let targetTable = null;
                    tables.forEach(tbl => {
                        const firstRowCell = tbl.querySelector('tr td');
                        if (firstRowCell) {
                            const headerText = firstRowCell.textContent.trim();
                            if (headerText.includes('Job Applicants and Hired from Applicants - Percentages')) {
                                targetTable = tbl;
                            }
                        }
                    });
                    if (targetTable) {
                        const rows = targetTable.querySelectorAll('tr');
                        const categories = [];
                        const male = [];
                        const female = [];
                        rows.forEach(row => {
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 3) {
                                const category = cells[0].textContent.trim();
                                const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                                const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                                if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                    categories.push(category);
                                    male.push(maleVal);
                                    female.push(femaleVal);
                                }
                            }
                        });
                        if (categories.length > 0) {
                            stackedLabels = categories;
                            stackedDatasets = [
                                { label: 'Male (%)', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                                { label: 'Female (%)', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                            ];
                        }
                    }
                }
            } else if (title.includes('Students Starting a Degree and First-Generation Students - Percentages')) {
                // Build stacked datasets (percentages) Male vs Female across categories
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 3) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male (%)', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female (%)', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.4.1.1') {
                // 5.4.1.1 Proportion of Senior Female Academics — stacked Male/Female across categories
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.5.1.1') {
                // 5.5.1.1 Proportion of Women Receiving Degrees — stacked Male/Female across categories
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.5.1.2') {
                // 5.5.1.2 Percentage Breakdown — stacked Male%/Female%
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 3) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male (%)', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female (%)', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (title.includes('Students Starting a Degree and First-Generation Students - Percentages')) {
                // Build stacked datasets (percentages) Male vs Female across categories
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 3) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male (%)', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female (%)', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.5.2.2') {
                // 5.5.2.2 Percentage Breakdown — stacked Male%/Female%
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male (%)', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female (%)', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.5.2.1') {
                // 5.5.2.1 Proportion of Applicants for Graduation — stacked Male/Female counts
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (title.includes('Number of Graduates by Broad Subject Areas')) {
                // 5.5.3 Number of Graduates by Broad Subject Areas — stacked Male/Female per subject area
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const subjects = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const subject = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (subject && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                subjects.push(subject);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (subjects.length > 0) {
                        stackedLabels = subjects;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.6.5.1') {
                // 5.6.5.1 Solo Parent — stacked Male/Female per category
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const categories = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const category = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (category && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                categories.push(category);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (categories.length > 0) {
                        stackedLabels = categories;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.7.6.1.1') {
                // 5.7.6.1.1 Student Population Who Experienced Abuse — stacked Male/Female per abuse type
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const types = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const type = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (type && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                types.push(type);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (types.length > 0) {
                        stackedLabels = types;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else if (indicatorId === '5.7.6.2.1') {
                // 5.7.6.2.1 Employee Population Who Experienced Abuse — stacked Male/Female per abuse type
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    const types = [];
                    const male = [];
                    const female = [];
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) {
                            const type = cells[0].textContent.trim();
                            const maleVal = parseFloat(cells[1].textContent.trim().replace(/[^\d.-]/g, ''));
                            const femaleVal = parseFloat(cells[2].textContent.trim().replace(/[^\d.-]/g, ''));
                            if (type && !row.classList.contains('highlight-row') && !isNaN(maleVal) && !isNaN(femaleVal)) {
                                types.push(type);
                                male.push(maleVal);
                                female.push(femaleVal);
                            }
                        }
                    });
                    if (types.length > 0) {
                        stackedLabels = types;
                        stackedDatasets = [
                            { label: 'Male', data: male, backgroundColor: '#FF3A21', stack: 'gender' },
                            { label: 'Female', data: female, backgroundColor: '#2ECC71', stack: 'gender' }
                        ];
                    }
                }
            } else {
                // Regular processing for other indicators
                if (tables.length > 0) {
                    const mainTable = tables[0];
                    const rows = mainTable.querySelectorAll('tr');
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Skip header rows and total rows
                            if (label.toLowerCase().includes('total') || 
                                label.toLowerCase().includes('description') ||
                                label.toLowerCase().includes('category') ||
                                row.classList.contains('highlight-row')) {
                                return;
                            }
                            
                            // Try to parse numeric values (including percentages)
                            let numericValue;
                            
                            // Special handling for percentage values
                            if (value.includes('%')) {
                                numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            } else {
                                numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            }
                            
                            // Include all valid numeric values, including 0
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
            
            // Debug: Log the chart data
            console.log('Chart data for', title, ':', chartData);
            console.log('Number of tables found:', tables.length);
            if (tables.length > 0) {
                console.log('First table rows:', tables[0].querySelectorAll('tr').length);
                const rows = tables[0].querySelectorAll('tr');
                rows.forEach((row, index) => {
                    const cells = row.querySelectorAll('td');
                    if (cells.length >= 2) {
                        const label = cells[0].textContent.trim();
                        const value = cells[1].textContent.trim();
                        console.log(`Row ${index}: "${label}" = "${value}"`);
                    }
                });
            }
             
            const isStacked = !!(stackedLabels && stackedDatasets);
            if (isStacked || chartData.length > 0) {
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
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                         labels: isStacked ? stackedLabels : chartData.map(item => item.label),
                         datasets: isStacked ? stackedDatasets : [{
                            label: title,
                            data: chartData.map(item => item.value),
                            backgroundColor: function(context) {
                                 // Palette: SDG color first (red for SDG 5), then green, blue, red, yellow cycling
                                 const colors = ['#FF3A21', '#2ECC71', '#3498DB', '#E74C3C', '#F1C40F'];
                                return colors[context.dataIndex % colors.length];
                            },
                             borderColor: function(context) {
                                 const colors = ['#C0392B', '#27AE60', '#2980B9', '#C0392B', '#D4AC0D'];
                                 return colors[context.dataIndex % colors.length];
                             },
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                         scales: isStacked ? { x: { stacked: true }, y: { stacked: true, beginAtZero: true } } : { x: { stacked: false }, y: { beginAtZero: true } },
                        indexAxis: 'y', // This makes the bars horizontal
                        plugins: {
                            title: {
                                display: true,
                                text: title,
                                font: {
                                    size: 16,
                                    weight: 'bold'
                                },
                                color: '#FF3A21'
                            },
                             legend: { display: isStacked ? true : false }
                         },
                    }
                });
            } else {
                // Show message if no data available
                chartContainer.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;">No data available for chart</div>';
            }
        }

        // Handle export button clicks
        document.addEventListener('click', function(e) {
            if (e.target.closest('.export-btn')) {
                const exportBtn = e.target.closest('.export-btn');
                const subIndicatorContainer = exportBtn.closest('.sub-indicator-container');
                const subIndicatorTitle = subIndicatorContainer.querySelector('.sub-indicator-title').textContent.trim();
                
                // Extract sub-indicator number (e.g., "5.1.1" from "5.1.1 Gender Equality Research")
                let subIndicatorMatch = subIndicatorTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                let subIndicator;
                
                // If no sub-indicator number found in current title, look for parent container
                if (!subIndicatorMatch) {
                    const parentContainer = subIndicatorContainer.parentElement.closest('.sub-indicator-container');
                    if (parentContainer) {
                        const parentTitle = parentContainer.querySelector('.sub-indicator-title').textContent.trim();
                        subIndicatorMatch = parentTitle.match(/^(\d+\.\d+(?:\.\d+)?)/);
                    }
                }
                
                if (!subIndicatorMatch) {
                    alert('Could not identify sub-indicator');
                    return;
                }
                
                subIndicator = subIndicatorMatch[1];
                const format = exportBtn.classList.contains('export-csv') ? 'csv' : 'excel';
                
                // Get current year and campus from the page
                const yearFilter = document.getElementById('yearFilter');
                const campusFilter = document.getElementById('campusFilter');
                const year = yearFilter ? yearFilter.value : new Date().getFullYear();
                const campus = campusFilter ? campusFilter.value : '<?php echo $_SESSION['campus']; ?>';
                
                // Create export URL
                let exportUrl = `../sdg_export/sdg5export.php?format=${format}&sub_indicator=${subIndicator}&year=${year}&campus=${encodeURIComponent(campus)}`;
                
                // Trigger download
                window.open(exportUrl, '_blank');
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

    // Export functionality
    document.addEventListener('click', function(e) {
        if (e.target.closest('.export-btn')) {
            const exportBtn = e.target.closest('.export-btn');
            const format = exportBtn.classList.contains('export-csv') ? 'csv' : 'excel';
            const indicator = exportBtn.dataset.indicator;

            if (indicator) {
                const currentYear = document.getElementById('yearFilter')?.value || new Date().getFullYear();
                const currentCampus = document.getElementById('campusFilter')?.value || '<?php echo $selectedCampus; ?>';

                const exportUrl = `../sdg_export/sdg5export.php?sub_indicator=${indicator}&format=${format}&year=${currentYear}&campus=${currentCampus}`;
                window.open(exportUrl, '_blank');
            }
        }
    });
    </script>
</body>
</html> 