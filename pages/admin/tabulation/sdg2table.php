<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include_once("../sdg_reports/sdg2_report_backend.php");

// Handle export requests
if (isset($_GET['export']) && isset($_GET['table'])) {
    $exportType = $_GET['export'];
    $tableId = $_GET['table'];
    $year = $_GET['year'] ?? date('Y');
    $campus = $_GET['campus'] ?? $_SESSION['campus'];
    
    // Get the table data based on table ID
    $tableData = getTableData($tableId, $year, $campus);
    
    if ($exportType === 'csv') {
        exportToCSV($tableData, $tableId, $year, $campus);
    } elseif ($exportType === 'excel') {
        exportToExcel($tableData, $tableId, $year, $campus);
    }
    exit;
}

// Function to get table data based on table ID
function getTableData($tableId, $year, $campus) {
    global $total_research_on_hunger, $sdg2_research, $indicatorPoints;
    global $jan_waste, $feb_waste, $mar_waste, $apr_waste, $may_waste, $jun_waste;
    global $jul_waste, $aug_waste, $sep_waste, $oct_waste, $nov_waste, $dec_waste, $total_food_waste;
    global $total_students_pop, $total_employee_pop, $total_population;
    global $capita_per_month, $capita_per_annum;
    global $total_male_hunger, $total_female_hunger, $total_students_exp_hunger, $percent_exp_hunger;
    global $total_male_lose_weight, $total_female_lose_weight, $total_students_lose_weight, $percent_losing_weight;
    global $total_sdg2_ppa1, $sdg2_ppa1_details;
    global $total_employees_hunger, $male_employees_hunger, $female_employees_hunger, $hunger_percentage;
    global $total_employees_weight_loss, $male_employees_weight_loss, $female_employees_weight_loss, $poverty_percentage;
    global $total_sdg2_ppa2, $sdg2_ppa2_details;
    global $total_sdg2_ppa3, $sdg2_ppa3_details;
    global $total_sdg2_ppa4, $sdg2_ppa4_details;
    global $total_sdg2_ppa5, $sdg2_ppa5_details;
    global $male_farmer, $female_farmer, $total_farmers;
    global $total_locally_purchase_food, $number_local_producers_farmer;
    
    $data = [];
    
    switch ($tableId) {
        case '2.1.1':
            $data = [
                ['Title of Research', 'Author', 'Year of Publication', 'Total Citations']
            ];
            if (!empty($sdg2_research)) {
                foreach ($sdg2_research as $research) {
                    $data[] = [
                        isset($research['title']) ? $research['title'] : '',
                        isset($research['author']) ? $research['author'] : '',
                        isset($research['year']) ? $research['year'] : '',
                        isset($research['citations']) ? $research['citations'] : ''
                    ];
                }
            } else {
                $data[] = ['No research data found.', '', '', ''];
            }
            break;
        case '2.2.1':
            $data = [
                ['Month', 'Food Waste (kg)'],
                ['January', $jan_waste],
                ['February', $feb_waste],
                ['March', $mar_waste],
                ['April', $apr_waste],
                ['May', $may_waste],
                ['June', $jun_waste],
                ['July', $jul_waste],
                ['August', $aug_waste],
                ['September', $sep_waste],
                ['October', $oct_waste],
                ['November', $nov_waste],
                ['December', $dec_waste],
                ['Total (Yearly)', $total_food_waste]
            ];
            break;
        case '2.2.1_population':
            $data = [
                ['Description', 'Value'],
                ['Students', $total_students_pop],
                ['Employees', $total_employee_pop],
                ['Total campus population (students + employees)', $total_population]
            ];
            break;
        case '2.2.2':
            $data = [
                ['Measurement Period', 'Food Waste Per Capita (kg)'],
                ['Monthly', $capita_per_month],
                ['Annually', $capita_per_annum]
            ];
            break;
        case '2.3.1':
            $data = [
                ['Category', 'Male', 'Female', 'Total'],
                ['Students who experienced hunger in the last 12 months', $total_male_hunger, $total_female_hunger, $total_students_exp_hunger],
                ['Students who lost weight due to poverty in the last 12 months', $total_male_lose_weight, $total_female_lose_weight, $total_students_lose_weight],
                [], // Empty row for separation
                ['Percentage of Student Population', ''],
                ['Category', '% of Student Population'],
                ['Students who experienced hunger in the last 12 months', $percent_exp_hunger . '%'],
                ['Students who lost weight due to poverty in the last 12 months', $percent_losing_weight . '%']
            ];
            break;
        case '2.3.2':
            $data = [
                ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            if (!empty($sdg2_ppa1_details)) {
                foreach ($sdg2_ppa1_details as $ppa) {
                    $data[] = [
                        isset($ppa['title']) ? $ppa['title'] : '',
                        isset($ppa['description']) ? $ppa['description'] : '',
                        isset($ppa['cost']) ? $ppa['cost'] : '',
                        isset($ppa['fund']) ? $ppa['fund'] : ''
                    ];
                }
            } else {
                $data[] = ['No PPA data found.', '', '', ''];
            }
            break;
        case '2.3.3':
            $data = [
                ['Category', 'Total', 'Male', 'Female'],
                ['Employees who experienced hunger in the last 12 months', $total_employees_hunger, $male_employees_hunger, $female_employees_hunger],
                ['Employees who lost weight due to poverty in the last 12 months', $total_employees_weight_loss, $male_employees_weight_loss, $female_employees_weight_loss],
                [], // Empty row for separation
                ['Percentage of Employee Population', ''],
                ['Category', '% of Employee Population'],
                ['Employees who experienced hunger in the last 12 months', number_format($hunger_percentage, 2) . '%'],
                ['Employees who lost weight due to poverty in the last 12 months', number_format($poverty_percentage, 2) . '%']
            ];
            break;
        case '2.3.4':
            $data = [
                ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            if (!empty($sdg2_ppa2_details)) {
                foreach ($sdg2_ppa2_details as $ppa) {
                    $data[] = [
                        isset($ppa['title']) ? $ppa['title'] : '',
                        isset($ppa['description']) ? $ppa['description'] : '',
                        isset($ppa['cost']) ? $ppa['cost'] : '',
                        isset($ppa['fund']) ? $ppa['fund'] : ''
                    ];
                }
            } else {
                $data[] = ['No PPA data found.', '', '', ''];
            }
            break;
        case '2.3.5':
            $data = [
                ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            if (!empty($sdg2_ppa3_details)) {
                foreach ($sdg2_ppa3_details as $ppa) {
                    $data[] = [
                        isset($ppa['title']) ? $ppa['title'] : '',
                        isset($ppa['description']) ? $ppa['description'] : '',
                        isset($ppa['cost']) ? $ppa['cost'] : '',
                        isset($ppa['fund']) ? $ppa['fund'] : ''
                    ];
                }
            } else {
                $data[] = ['No PPA data found.', '', '', ''];
            }
            break;
        case '2.4.1':
            $data = [
                ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            if (!empty($sdg2_ppa4_details)) {
                foreach ($sdg2_ppa4_details as $ppa) {
                    $data[] = [
                        isset($ppa['title']) ? $ppa['title'] : '',
                        isset($ppa['description']) ? $ppa['description'] : '',
                        isset($ppa['cost']) ? $ppa['cost'] : '',
                        isset($ppa['fund']) ? $ppa['fund'] : ''
                    ];
                }
            } else {
                $data[] = ['No PPA data found.', '', '', ''];
            }
            break;
        case '2.4.2':
            $data = [
                ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            if (!empty($sdg2_ppa5_details)) {
                foreach ($sdg2_ppa5_details as $ppa) {
                    $data[] = [
                        isset($ppa['title']) ? $ppa['title'] : '',
                        isset($ppa['description']) ? $ppa['description'] : '',
                        isset($ppa['cost']) ? $ppa['cost'] : '',
                        isset($ppa['fund']) ? $ppa['fund'] : ''
                    ];
                }
            } else {
                $data[] = ['No PPA data found.', '', '', ''];
            }
            break;
        case '2.4.3':
            $data = [
                ['Description', 'Male', 'Female', 'Total'],
                ['Local farmers and food producers given access to university facilities', $male_farmer, $female_farmer, $total_farmers]
            ];
            break;
        case '2.4.4':
            $data = [
                ['Description', 'Value'],
                ['Total amount of locally purchased food (monthly)', $total_locally_purchase_food],
                ['Number of local producers the university purchased from', $number_local_producers_farmer]
            ];
            break;
    }
    
    return $data;
}

// Function to export to CSV
function exportToCSV($data, $tableId, $year, $campus) {
    $filename = "SDG2_{$tableId}_{$year}_{$campus}.csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add header information
    fputcsv($output, ['SDG 2 Zero Hunger - ' . $tableId]);
    fputcsv($output, ['Year: ' . $year]);
    fputcsv($output, ['Campus: ' . $campus]);
    fputcsv($output, []); // Empty row
    
    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
}

// Function to export to Excel (using HTML table format)
function exportToExcel($data, $tableId, $year, $campus) {
    $filename = "SDG2_{$tableId}_{$year}_{$campus}.xls";
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo '<table border="1">';
    echo '<tr><td colspan="2"><strong>SDG 2 Zero Hunger - ' . $tableId . '</strong></td></tr>';
    echo '<tr><td colspan="2">Year: ' . $year . '</td></tr>';
    echo '<tr><td colspan="2">Campus: ' . $campus . '</td></tr>';
    echo '<tr><td></td><td></td></tr>'; // Empty row
    
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table>';
}

// Fetch points per indicator and total points for SDG 2
function get_sdg2_points($year, $campus, $sessionCampus) {
    require __DIR__ . '/../../../process/server/conn.php';
    $campusCount = 11;
    $points = [];
    $totalPoints = 0;
    
    if ($sessionCampus === 'CSD' && $campus === 'CSD') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                WHERE i.sdg_ID = 2
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')
                WHERE i.sdg_ID = 2
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')
                WHERE i.sdg_ID = 2
                GROUP BY i.indicator_ID
                ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $year);
    } else {
        $sql = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                FROM tb_indicators i
                LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                WHERE i.sdg_ID = 2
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
$selectedCampus = isset($_GET['campus']) ? $_GET['campus'] : $sessionCampus;
list($indicatorPoints, $totalPoints) = get_sdg2_points($selectedYear, $selectedCampus, $sessionCampus);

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
    <title>SDG 2 Tabulation</title>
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
            background: #DDA63A;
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
            border: 2px solid #DDA63A;
            border-radius: 7px;
            padding: 7px 18px;
            font-size: 1em;
            font-weight: 500;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }
        .filter-container select:focus {
            border: 2.5px solid #b8942e;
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
            border-color: #DDA63A;
        }
        
        .filter-container select:focus {
            border-color: #DDA63A;
            box-shadow: 0 0 0 2px rgba(221, 166, 58, 0.2);
        }
        
        /* Smooth transitions for all interactive elements */
        .campus-filter, .year-filter, .indicator-filter {
            transition: all 0.3s ease;
        }
        

        
        /* Focus effects for better accessibility */
        .filter-container:focus-within {
            box-shadow: 0 0 0 3px rgba(221, 166, 58, 0.2);
        }
        
        /* Enhanced button effects */
        #indicatorFilterBtn:hover {
            border-color: #DDA63A;
        }
        
        #indicatorFilterBtn:focus {
            border-color: #DDA63A;
            box-shadow: 0 0 0 2px rgba(221, 166, 58, 0.2);
        }
        

        
        /* Smooth transitions for dropdown */
        #indicatorFilterDropdown {
            transition: all 0.3s ease;
        }
        
        /* Enhanced dropdown hover effects */
        #indicatorFilterDropdown:hover {
            box-shadow: 0 6px 16px rgba(221, 166, 58, 0.2);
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
            background: #DDA63A;
            color: #fff;
            font-size: 1.2em;
            font-weight: bold;
            padding: 10px;
        }
        .tp-row { background: #f8f9fa; font-weight: bold; }
        .highlight-row {
            background: rgba(221, 166, 58, 0.1);
            color: #333;
            font-weight: bold;
            font-size: 1.08em;
            text-align: left;
        }
        .sdg2-back-btn {
            position: fixed;
            left: 32px;
            bottom: 32px;
            width: 35px;
            height: 35px;
            background: #DDA63A;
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
        .sdg2-back-btn:hover {
            background: #b8942e;
            color: #fff;
            text-decoration: none;
        }
        .sdg2-back-btn i {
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
            background-color: #DDA63A;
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
            color: #DDA63A;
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
            border-color: #DDA63A;
        }
        
        .view-toggle-icon:hover {
            border-color: #DDA63A;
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
            background: #DDA63A;
            border-radius: 1px;
        }
        
        .chart-icon::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 8px;
            width: 4px;
            height: 12px;
            background: #DDA63A;
            border-radius: 1px;
        }
        
        .chart-icon .bar3 {
            position: absolute;
            bottom: 0;
            right: 2px;
            width: 4px;
            height: 16px;
            background: #DDA63A;
            border-radius: 1px;
        }
        
        .chart-icon .line {
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            height: 2px;
            background: #DDA63A;
            border-radius: 1px;
        }
        
        .chart-icon .line::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            width: 2px;
            height: 2px;
            background: #DDA63A;
            border-radius: 50%;
        }
        
        .chart-icon .line::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 4px;
            width: 2px;
            height: 2px;
            background: #DDA63A;
            border-radius: 50%;
        }
        
        .grid-icon {
            width: 16px;
            height: 16px;
            border: 2px solid #DDA63A;
            position: relative;
        }
        
        .grid-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #DDA63A;
            transform: translateY(-50%);
        }
        
        .grid-icon::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #DDA63A;
            transform: translateX(-50%);
        }
        
        /* Dropdown styling */
        .dropdown-menu {
            border: 2px solid #DDA63A;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(221, 166, 58, 0.15);
        }
        
        .dropdown-item {
            padding: 8px 15px;
            color: #DDA63A;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #DDA63A;
        }
        
        .dropdown-item input[type="checkbox"] {
            margin-right: 8px;
            accent-color: #DDA63A;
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
            border-top: 5px solid #DDA63A;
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
            color: #DDA63A;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }
        .export-btn:hover {
            border-color: #DDA63A;
            background: #f8f9fa;
            color: #DDA63A;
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
    </style>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add event listeners for view toggle icons
        document.querySelectorAll('.view-toggle-icon').forEach(icon => {
            icon.addEventListener('click', function() {
                const container = this.closest('.sub-indicator-container');
                const view = this.getAttribute('data-view');
                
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
                chartContainer.style.cssText = `
                    width: 100%;
                    box-sizing: border-box;
                    background: #f8f9fa;
                    border: 1px solid #e0e0e0;
                    border-radius: 8px;
                    padding: 20px;
                    margin-top: 10px;
                    text-align: center;
                    color: #DDA63A;
                    height: 200px;
                    min-height: 320px;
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
            let isGenderChart = false;
            let genderData = {};
            
            // Check if this is a gender-based chart
            const isStudentHunger = title.includes('Student Hunger');
            const isEmployeeHunger = title.includes('Employee Hunger');
            const isLocalFarmers = title.includes('local farmers') || title.includes('Local Farmers') || title.includes('University facilities');
            const isCampusPopulation = title.includes('Campus Population');
            
            if (isStudentHunger || isEmployeeHunger || isLocalFarmers) {
                isGenderChart = true;
            }
            
            // Only process the first table (main indicator data)
            if (tables.length > 0) {
                const mainTable = tables[0];
                const rows = mainTable.querySelectorAll('tr');
                
                if (isGenderChart) {
                    // For gender charts, extract Male and Female data
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 4) { // Category, Male, Female, Total (or similar structure)
                            const category = cells[0].textContent.trim();
                            
                            // Skip header rows and totals
                            if (category.toLowerCase().includes('category') || 
                                category.toLowerCase().includes('total') ||
                                category.toLowerCase().includes('description')) {
                                return;
                            }
                            
                            let maleValue, femaleValue;
                            
                            if (isLocalFarmers) {
                                // For local farmers: Description, Male, Female, Total
                                maleValue = parseFloat(cells[1].textContent.replace(/[^\d.-]/g, ''));
                                femaleValue = parseFloat(cells[2].textContent.replace(/[^\d.-]/g, ''));
                            } else if (isStudentHunger) {
                                // Student: Category, Male, Female, Total
                                maleValue = parseFloat(cells[1].textContent.replace(/[^\d.-]/g, ''));
                                femaleValue = parseFloat(cells[2].textContent.replace(/[^\d.-]/g, ''));
                            } else {
                                // Employee: Category, Total, Male, Female
                                maleValue = parseFloat(cells[2].textContent.replace(/[^\d.-]/g, ''));
                                femaleValue = parseFloat(cells[3].textContent.replace(/[^\d.-]/g, ''));
                            }
                            
                            if (!isNaN(maleValue) && !isNaN(femaleValue)) {
                                if (!genderData[category]) {
                                    genderData[category] = {};
                                }
                                genderData[category].male = maleValue;
                                genderData[category].female = femaleValue;
                            }
                        }
                    });
                } else {
                    // Regular chart processing
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        if (cells.length >= 2) {
                            const label = cells[0].textContent.trim();
                            const value = cells[1].textContent.trim();
                            
                            // Include all "Total number of" entries as they represent countable data
                            // Skip only summary totals that are not countable data
                            const isCountableTotal = label.toLowerCase().includes('total number of');
                            let isSummaryTotal = label.toLowerCase().includes('total') && 
                                                 !isCountableTotal &&
                                                 (label.toLowerCase().includes('students') || 
                                                  label.toLowerCase().includes('employees') ||
                                                  label.toLowerCase().includes('population'));
                            // Allow Campus Population totals to be charted
                            if (isCampusPopulation) {
                                isSummaryTotal = false;
                            }
                            
                            // Special handling for 2.4.2 and similar sub-indicators
                            const isSpecialCase = title.includes('2.4.2') || 
                                                title.includes('2.3.5') || 
                                                title.includes('2.4.1') ||
                                                label.toLowerCase().includes('events provided') ||
                                                label.toLowerCase().includes('extension activities') ||
                                                label.toLowerCase().includes('sustainable food choice');
                            
                            // Skip "Total" row for Monthly Food Waste Data
                            const isMonthlyFoodWaste = title.includes('Monthly Food Waste Data') || title.includes('Total Campus Food Waste');
                            if (isMonthlyFoodWaste && label.toLowerCase().includes('total')) {
                                return;
                            }
                            
                            if (isSummaryTotal && !isSpecialCase) {
                                return;
                            }
                            
                            // Try to parse numeric values
                            const numericValue = parseFloat(value.replace(/[^\d.-]/g, ''));
                            if (!isNaN(numericValue)) {
                                chartData.push({
                                    label: label,
                                    value: numericValue
                                });
                                console.log('Added to chart data:', label, '=', numericValue);
                            } else {
                                console.log('Skipped non-numeric value:', label, '=', value);
                            }
                            
                            // Additional debugging for 2.4.2
                            if (title.includes('2.4.2') || title.includes('Events for Local Farmers')) {
                                console.log('Processing 2.4.2 data - Label:', label, 'Value:', value, 'Numeric:', numericValue);
                            }
                        }
                    });
                }
            }
            
            // Clear previous chart
            chartContainer.innerHTML = '';
            
            // Debug: Log the data being processed
            console.log('Chart data for:', title, 'chartData:', chartData, 'genderData:', genderData);
            console.log('Number of tables found:', tables.length);
            if (tables.length > 0) {
                console.log('First table rows:', tables[0].querySelectorAll('tr').length);
            }
            
            if (isGenderChart && Object.keys(genderData).length > 0) {
                // Create stacked gender comparison chart
                const canvas = document.createElement('canvas');
                canvas.id = 'chart-' + Math.random().toString(36).substr(2, 9);
                canvas.style.cssText = `
                    width: 100% !important;
                    height: 400px !important;
                    max-width: 100%;
                    box-sizing: border-box;
                `;
                chartContainer.appendChild(canvas);
                
                const categories = Object.keys(genderData);
                const maleData = categories.map(cat => genderData[cat].male);
                const femaleData = categories.map(cat => genderData[cat].female);
                
                // Create stacked chart
                const ctx = canvas.getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: categories,
                        datasets: [
                            {
                                label: 'Male',
                                data: maleData,
                                backgroundColor: 'rgba(221, 166, 58, 0.8)',  // SDG 2 Yellow for Male
                                borderColor: 'rgba(221, 166, 58, 1)',
                                borderWidth: 2
                            },
                            {
                                label: 'Female',
                                data: femaleData,
                                backgroundColor: 'rgba(76, 175, 80, 0.8)',  // Green for Female
                                borderColor: 'rgba(76, 175, 80, 1)',
                                borderWidth: 2
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',  // This makes the bars horizontal
                        scales: {
                            x: {
                                stacked: true,
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                ticks: {
                                    color: '#DDA63A'
                                }
                            },
                            y: {
                                stacked: true,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                ticks: {
                                    color: '#DDA63A',
                                    maxRotation: 0,
                                    minRotation: 0
                                }
                            }
                        },
                        plugins: {
                            title: {
                                display: true,
                                text: title,
                                font: {
                                    size: 16,
                                    weight: 'bold'
                                },
                                color: '#DDA63A'
                            },
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    color: '#DDA63A'
                                }
                            }
                        }
                    }
                });
            } else if (chartData.length > 0) {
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
                        labels: chartData.map(item => item.label),
                        datasets: [{
                            label: title,
                            data: chartData.map(item => item.value),
                            backgroundColor: chartData.map((item, index) => {
                                const colors = [
                                    'rgba(221, 166, 58, 0.8)',   // SDG 2 Yellow
                                    'rgba(76, 175, 80, 0.8)',    // Green
                                    'rgba(33, 150, 243, 0.8)',   // Blue
                                    'rgba(156, 39, 176, 0.8)',   // Purple
                                    'rgba(255, 87, 34, 0.8)',    // Deep Orange
                                    'rgba(0, 188, 212, 0.8)',    // Cyan
                                    'rgba(255, 193, 7, 0.8)',    // Amber
                                    'rgba(233, 30, 99, 0.8)',    // Pink
                                    'rgba(103, 58, 183, 0.8)',   // Deep Purple
                                    'rgba(139, 195, 74, 0.8)',   // Light Green
                                    'rgba(255, 152, 0, 0.8)',    // Orange
                                    'rgba(96, 125, 139, 0.8)'    // Blue Grey
                                ];
                                return colors[index % colors.length];
                            }),
                            borderColor: chartData.map((item, index) => {
                                const colors = [
                                    'rgba(221, 166, 58, 1)',     // SDG 2 Yellow
                                    'rgba(76, 175, 80, 1)',      // Green
                                    'rgba(33, 150, 243, 1)',     // Blue
                                    'rgba(156, 39, 176, 1)',     // Purple
                                    'rgba(255, 87, 34, 1)',      // Deep Orange
                                    'rgba(0, 188, 212, 1)',      // Cyan
                                    'rgba(255, 193, 7, 1)',      // Amber
                                    'rgba(233, 30, 99, 1)',      // Pink
                                    'rgba(103, 58, 183, 1)',     // Deep Purple
                                    'rgba(139, 195, 74, 1)',     // Light Green
                                    'rgba(255, 152, 0, 1)',      // Orange
                                    'rgba(96, 125, 139, 1)'      // Blue Grey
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
                                color: '#DDA63A'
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
                                    color: '#DDA63A'
                                }
                            },
                            x: {
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                ticks: {
                                    color: '#DDA63A',
                                    maxRotation: 90,
                                    minRotation: 0
                                }
                            }
                        }
                    }
                });
        } else {
                // Try to create a fallback chart for specific sub-indicators
                if (title.includes('2.3.5') || title.includes('2.4.1') || title.includes('2.4.2')) {
                    // Extract the actual data value from the table
                    let fallbackValue = 0;
                    const allCells = container.querySelectorAll('td');
                    
                    for (let cell of allCells) {
                        const cellText = cell.textContent.trim();
                        if (cellText.includes('Total number of')) {
                            const valueCell = cell.nextElementSibling;
                            if (valueCell) {
                                const extractedValue = parseFloat(valueCell.textContent.replace(/[^\d.-]/g, ''));
                                if (!isNaN(extractedValue)) {
                                    fallbackValue = extractedValue;
                                    console.log('Extracted fallback value:', fallbackValue, 'from:', cellText);
                                    break;
                                }
                            }
                        }
                    }
                    
                    // Create a fallback chart with extracted value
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
                    // Get the specific label for the chart
                    let chartLabel = title;
                    if (title.includes('2.4.2') || title.includes('Events for Local Farmers')) {
                        chartLabel = 'Total number of events provided for local farmers and food producers';
                    } else if (title.includes('2.4.1') || title.includes('Access to Food Security Knowledge')) {
                        chartLabel = 'Total number of extension activities for food security';
                    } else if (title.includes('2.3.5') || title.includes('Sustainable, Healthy and Affordable Food Choices')) {
                        chartLabel = 'Total number of sustainable food choice PPAs';
                    }
                    
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: [chartLabel],
                            datasets: [{
                                label: chartLabel,
                                data: [fallbackValue],
                                backgroundColor: 'rgba(221, 166, 58, 0.8)',
                                borderColor: 'rgba(221, 166, 58, 1)',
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
                                    text: chartLabel,
                                    font: {
                                        size: 16,
                                        weight: 'bold'
                                    },
                                    color: '#DDA63A'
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
                                        color: '#DDA63A'
                                    }
                                },
                                x: {
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    },
                                    ticks: {
                                        color: '#DDA63A',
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
        }
        
        // Export functionality
        document.querySelectorAll('.export-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                
                const exportType = this.classList.contains('export-csv') ? 'csv' : 'excel';
                const subIndicatorContainer = this.closest('.sub-indicator-container');
                
                if (!subIndicatorContainer) {
                    console.error('Could not find sub-indicator container');
                    return;
                }
                
                // Extract sub-indicator number from data-indicator attribute
                let subIndicatorNumber = subIndicatorContainer.getAttribute('data-indicator');
                
                if (!subIndicatorNumber) {
                    // Fallback: try to extract from title text
                    const titleElement = subIndicatorContainer.querySelector('.sub-indicator-title');
                    if (titleElement) {
                        const titleText = titleElement.textContent.trim();
                        const match = titleText.match(/^(\d+\.\d+(?:\.\d+)?)/);
                        if (match) {
                            subIndicatorNumber = match[1];
                        }
                    }
                }
                
                if (!subIndicatorNumber) {
                    console.error('Could not determine sub-indicator number');
                    return;
                }
                
                // Get current filters
                const campusFilter = document.getElementById('campusFilter');
                const yearFilter = document.getElementById('yearFilter');
                const campus = campusFilter ? campusFilter.value : 'CSD';
                const year = yearFilter ? yearFilter.value : new Date().getFullYear().toString();
                
                // Construct export URL
                const exportUrl = `../sdg_export/sdg2export.php?sub_indicator=${subIndicatorNumber}&export=${exportType}&year=${year}&campus=${campus}`;
                
                // Trigger download
                window.open(exportUrl, '_blank');
            });
        });
    });
    </script>
</head>
<body>
    <div class="top-bar">
        <div class="sdg-header">SDG 2 Zero Hunger</div>
        <div class="filter-container" style="position: absolute; top: 2%; right: 20px; display: flex; align-items: center; gap: 10px; background-color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <?php 
            // Define campus arrays
            $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
            $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
            
            // Only show campus dropdown for CSD and main campuses with sub-campuses
            $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
            
            if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #DDA63A; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                        <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                        <?php foreach ($pablo_borbon_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($current_main === 'ALANGILAN'): ?>
                        <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach ($alangilan_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="year-filter">
                <label for="yearFilter" style="font-weight:600; margin-left:20px; color: #444; font-size: 14px;">Filter by Year:</label>
                <select name="year" id="yearFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #DDA63A; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;">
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
                    <button id="indicatorFilterBtn" style="padding: 8px 12px; border: 2px solid #DDA63A; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px; text-align: left;">
                        All
                    </button>
                    <div id="indicatorFilterDropdown" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 2px solid #DDA63A; border-radius: 7px; margin-top: 2px; max-height: 300px; overflow-y: auto; display: none; z-index: 1000; box-shadow: 0 4px 12px rgba(221, 166, 58, 0.15);">
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="all-indicators" checked style="margin-right: 8px;">
                            <label for="all-indicators" style="margin: 0; cursor: pointer; font-weight: 500;">All</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.1" style="margin-right: 8px;">
                            <label for="indicator-2.1" style="margin: 0; cursor: pointer; font-weight: 500;">2.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.1.1" style="margin-right: 8px;">
                            <label for="indicator-2.1.1" style="margin: 0; cursor: pointer; font-weight: 500;">2.1.1</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.2" style="margin-right: 8px;">
                            <label for="indicator-2.2" style="margin: 0; cursor: pointer; font-weight: 500;">2.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.2.1" style="margin-right: 8px;">
                            <label for="indicator-2.2.1" style="margin: 0; cursor: pointer; font-weight: 500;">2.2.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.2.2" style="margin-right: 8px;">
                            <label for="indicator-2.2.2" style="margin: 0; cursor: pointer; font-weight: 500;">2.2.2</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.3" style="margin-right: 8px;">
                            <label for="indicator-2.3" style="margin: 0; cursor: pointer; font-weight: 500;">2.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.3.1" style="margin-right: 8px;">
                            <label for="indicator-2.3.1" style="margin: 0; cursor: pointer; font-weight: 500;">2.3.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.3.2" style="margin-right: 8px;">
                            <label for="indicator-2.3.2" style="margin: 0; cursor: pointer; font-weight: 500;">2.3.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.3.3" style="margin-right: 8px;">
                            <label for="indicator-2.3.3" style="margin: 0; cursor: pointer; font-weight: 500;">2.3.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.3.4" style="margin-right: 8px;">
                            <label for="indicator-2.3.4" style="margin: 0; cursor: pointer; font-weight: 500;">2.3.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.3.5" style="margin-right: 8px;">
                            <label for="indicator-2.3.5" style="margin: 0; cursor: pointer; font-weight: 500;">2.3.5</label>
                        </div>
                        <div style="padding: 8px 12px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.4" style="margin-right: 8px;">
                            <label for="indicator-2.4" style="margin: 0; cursor: pointer; font-weight: 500;">2.4</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.4.1" style="margin-right: 8px;">
                            <label for="indicator-2.4.1" style="margin: 0; cursor: pointer; font-weight: 500;">2.4.1</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.4.2" style="margin-right: 8px;">
                            <label for="indicator-2.4.2" style="margin: 0; cursor: pointer; font-weight: 500;">2.4.2</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px; border-bottom: 1px solid #e0e0e0;">
                            <input type="checkbox" id="indicator-2.4.3" style="margin-right: 8px;">
                            <label for="indicator-2.4.3" style="margin: 0; cursor: pointer; font-weight: 500;">2.4.3</label>
                        </div>
                        <div style="padding: 8px 12px; padding-left: 32px;">
                            <input type="checkbox" id="indicator-2.4.4" style="margin-right: 8px;">
                            <label for="indicator-2.4.4" style="margin: 0; cursor: pointer; font-weight: 500;">2.4.4</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div>
        <h2>Total SDG 2 Points: <span style="color:#DDA63A;"><?php echo $totalPoints; ?></span></h2>
        
        <!-- Main Indicator 2.1 Container -->
        <div class="main-indicator-container" data-indicator="2.1">
            <div class="main-indicator-title">
                2.1 Research on hunger
            </div>
            
            <!-- Sub-indicator 2.1.1 Container -->
            <div class="sub-indicator-container" data-indicator="2.1.1">
                <div class="sub-indicator-title">
                2.1.1 Research on Hunger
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
            
            <!-- 2.1.1 Research on hunger -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="2">Research on Hunger</td>
                </tr>
                <tr>
                    <th>Category</th>
                    <th>Value</th>
                </tr>
                <tr>
                    <td>Total number of published research</td>
                    <td><?php echo count($sdg2_research); ?></td>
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
                    <th>Total Citations</th>
                </tr>
                <?php if (!empty($sdg2_research)): ?>
                    <?php foreach ($sdg2_research as $research): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($research['title']); ?></td>
                            <td><?php echo htmlspecialchars($research['author']); ?></td>
                            <td><?php echo (int)$research['year']; ?></td>
                            <td><?php echo (int)$research['citations']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No research data available.</td>
                    </tr>
                <?php endif; ?>
            </table>
            </div> <!-- End of sub-indicator 2.1.1 -->
        </div> <!-- End of main indicator 2.1 container -->


        <!-- Main Indicator 2.2 Container -->
        <div class="main-indicator-container" data-indicator="2.2">
            <div class="main-indicator-title">
                2.2 Campus food waste
            </div>
            
            <!-- Sub-indicator 2.2.1 Container -->
            <div class="sub-indicator-container" data-indicator="2.2.1">
                <div class="sub-indicator-title">
                2.2.1 Total Campus Food Waste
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
                    <td colspan="2">Total Campus Food Waste</td>
                </tr>
                <tr>
                    <th>Month</th>
                    <th>Food Waste (kg)</th>
                </tr>
                <tr><td>January</td><td><?php echo number_format((float)$jan_waste, 2); ?></td></tr>
                <tr><td>February</td><td><?php echo number_format((float)$feb_waste, 2); ?></td></tr>
                <tr><td>March</td><td><?php echo number_format((float)$mar_waste, 2); ?></td></tr>
                <tr><td>April</td><td><?php echo number_format((float)$apr_waste, 2); ?></td></tr>
                <tr><td>May</td><td><?php echo number_format((float)$may_waste, 2); ?></td></tr>
                <tr><td>June</td><td><?php echo number_format((float)$jun_waste, 2); ?></td></tr>
                <tr><td>July</td><td><?php echo number_format((float)$jul_waste, 2); ?></td></tr>
                <tr><td>August</td><td><?php echo number_format((float)$aug_waste, 2); ?></td></tr>
                <tr><td>September</td><td><?php echo number_format((float)$sep_waste, 2); ?></td></tr>
                <tr><td>October</td><td><?php echo number_format((float)$oct_waste, 2); ?></td></tr>
                <tr><td>November</td><td><?php echo number_format((float)$nov_waste, 2); ?></td></tr>
                <tr><td>December</td><td><?php echo number_format((float)$dec_waste, 2); ?></td></tr>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong><?php echo number_format((float)$total_food_waste, 2); ?> kg</strong></td>
                </tr>
            </table>
            </div> <!-- End of sub-indicator 2.2.1 -->

            
            <!-- Campus Population Sub-container (re-added with export) -->
            <!-- <div class="sub-indicator-container" data-indicator="2.2.1_population">
                <div class="sub-indicator-title">
                Campus Population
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
                    <td colspan="2">Campus Population</td>
                </tr>
                <tr>
                    <th>Category</th>
                    <th>Count</th>
                </tr>
                <tr>
                    <td>Total Population</td>
                    <td><?php echo number_format((int)$total_population); ?></td>
                </tr>
            </table>

            </div> <!-- End of campus population table sub-container (removed) -->
            
            <div class="sub-indicator-container" data-indicator="2.2.2">
                <div class="sub-indicator-title">
                2.2.2 Food Waste Per Capita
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
            
            <!-- 2.2.2 Food waste per capita -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="2">Food Waste Per Capita</td>
                </tr>
                <tr>
                    <th>Metric</th>
                    <th>Value (kg)</th>
                </tr>
                <tr>
                    <td>Food Waste Per Capita (Month)</td>
                    <td><?php echo number_format((float)$capita_per_month, 2); ?></td>
                </tr>
                <tr>
                    <td>Food Waste Per Capita (Year)</td>
                    <td><?php echo number_format((float)$capita_per_annum, 2); ?></td>
                </tr>
            </table>
            </div> <!-- End of sub-indicator 2.2.2 -->
        </div> <!-- End of main indicator 2.2 container -->
        
        
        </div> <!-- End of sub-indicator 2.2.1 -->
            
            <!-- Sub-indicator 2.2.2 Container -->

        <!-- Main Indicator 2.3 Container -->
        <div class="main-indicator-container" data-indicator="2.3">
            <div class="main-indicator-title">
                2.3 Student and employee hunger
            </div>
            
            <!-- Sub-indicator 2.3.1 Container -->
            <div class="sub-indicator-container" data-indicator="2.3.1">
                <div class="sub-indicator-title">
                2.3.1 Proportion of Students Who Experience Hunger
                <div class="view-toggle-icons">
                </div>
            </div>
            
            <!-- Main Table Sub-container -->
            <div class="sub-indicator-container" data-indicator="2.3.1">
                <div class="sub-indicator-title">
                Student Hunger Data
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
                    <td colspan="4">Student Hunger Statistics</td>
                </tr>
                <tr>
                    <th>Category</th>
                    <th>Male</th>
                    <th>Female</th>
                    <th>Total</th>
                </tr>
                <tr>
                    <td>Students who experienced hunger in the last 12 months</td>
                    <td><?php echo (int)$total_male_hunger; ?></td>
                    <td><?php echo (int)$total_female_hunger; ?></td>
                    <td><?php echo (int)$total_students_exp_hunger; ?></td>
                </tr>
                <tr>
                    <td>Students who lost weight due to poverty in the last 12 months</td>
                    <td><?php echo (int)$total_male_lose_weight; ?></td>
                    <td><?php echo (int)$total_female_lose_weight; ?></td>
                    <td><?php echo (int)$total_students_lose_weight; ?></td>
                </tr>
            </table>
            </div> <!-- End of main table sub-container -->

            <!-- Percentage Table Sub-container -->
            <div class="sub-indicator-container" data-indicator="2.3.1.percentage">
                <div class="sub-indicator-title">
                Percentage of Student Population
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
                    <td colspan="2">Percentage of Student Population</td>
                </tr>
                <tr>
                    <th>Category</th>
                    <th>% of Student Population</th>
                </tr>
                <tr>
                    <td>Students who experienced hunger in the last 12 months</td>
                    <td><?php echo number_format((float)$percent_exp_hunger, 2); ?>%</td>
                </tr>
                <tr>
                    <td>Students who lost weight due to poverty in the last 12 months</td>
                    <td><?php echo number_format((float)$percent_losing_weight, 2); ?>%</td>
                </tr>
            </table>
            </div> <!-- End of percentage table sub-container -->
            </div> <!-- End of sub-indicator 2.3.1 -->
            
            <!-- Sub-indicator 2.3.2 Container -->
            <div class="sub-indicator-container" data-indicator="2.3.2">
                <div class="sub-indicator-title">
                2.3.2 Student Food Insecurity and Hunger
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
            
            <!-- 2.3.2 Student food insecurity and hunger -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="2">Student Food Insecurity and Hunger</td>
                </tr>
                <tr>
                    <th>Category</th>
                    <th>Value</th>
                </tr>
                <tr>
                    <td>Total number of long-term programs for student food security</td>
                    <td><?php echo (int)$total_sdg2_ppa1; ?></td>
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
                <?php if (!empty($sdg2_ppa1_details)): ?>
                    <?php foreach ($sdg2_ppa1_details as $ppa): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                            <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                            <td><?php echo $ppa['cost']; ?></td>
                            <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No PPA data available.</td>
                    </tr>
                <?php endif; ?>
            </table>
            </div> <!-- End of sub-indicator 2.3.2 -->
            
            <!-- Sub-indicator 2.3.3 Container -->
            <div class="sub-indicator-container" data-indicator="2.3.3">
                <div class="sub-indicator-title">
                2.3.3 Proportion of Employees Who Experience Hunger
                <div class="view-toggle-icons">
                </div>
            </div>
            
            <!-- Main Table Sub-container -->
            <div class="sub-indicator-container" data-indicator="2.3.3">
                <div class="sub-indicator-title">
                Employee Hunger Data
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
                    <td colspan="4">Employee Hunger Statistics</td>
                </tr>
                <tr>
                    <th>Category</th>
                    <th>Male</th>
                    <th>Female</th>
                    <th>Total</th>
                </tr>
                <tr>
                    <td>Employees who experienced hunger in the last 12 months</td>
                    <td><?php echo (int)$male_employees_hunger; ?></td>
                    <td><?php echo (int)$female_employees_hunger; ?></td>
                    <td><?php echo (int)$total_employees_hunger; ?></td>
                </tr>
                <tr>
                    <td>Employees who lost weight due to poverty in the last 12 months</td>
                    <td><?php echo (int)$male_employees_weight_loss; ?></td>
                    <td><?php echo (int)$female_employees_weight_loss; ?></td>
                    <td><?php echo (int)$total_employees_weight_loss; ?></td>
                </tr>
            </table>
            </div> <!-- End of main table sub-container -->

            <!-- Percentage Table Sub-container -->
            <div class="sub-indicator-container" data-indicator="2.3.3.percentage">
                <div class="sub-indicator-title">
                Percentage of Employee Population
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
                    <td colspan="2">Percentage of Employee Population</td>
                </tr>
                <tr>
                    <th>Category</th>
                    <th>% of Employee Population</th>
                </tr>
                <tr>
                    <td>Employees who experienced hunger in the last 12 months</td>
                    <td><?php echo number_format((float)$hunger_percentage, 2); ?>%</td>
                </tr>
                <tr>
                    <td>Employees who lost weight due to poverty in the last 12 months</td>
                    <td><?php echo number_format((float)$poverty_percentage, 2); ?>%</td>
                </tr>
            </table>
            </div> <!-- End of percentage table sub-container -->
            </div> <!-- End of sub-indicator 2.3.3 -->
            
            <!-- Sub-indicator 2.3.4 Container -->
            <div class="sub-indicator-container" data-indicator="2.3.4">
                <div class="sub-indicator-title">
                2.3.4 Students and Staff Hunger Interventions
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
            
            <!-- 2.3.4 Students and Staff Hunger Interventions -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="2">Students and Staff Hunger Interventions</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <th>Response</th>
                </tr>
                <tr>
                    <td>Total number of hunger intervention PPAs</td>
                    <td><?php echo (int)$total_sdg2_ppa2; ?></td>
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
                <?php if (!empty($sdg2_ppa2_details)): ?>
                    <?php foreach ($sdg2_ppa2_details as $ppa): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                            <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                            <td><?php echo $ppa['cost']; ?></td>
                            <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No PPA data available.</td>
                    </tr>
                <?php endif; ?>
            </table>
            </div> <!-- End of sub-indicator 2.3.4 -->
            
            <!-- Sub-indicator 2.3.5 Container -->
            <div class="sub-indicator-container" data-indicator="2.3.5">
                <div class="sub-indicator-title">
                2.3.5 Sustainable, Healthy and Affordable Food Choices on Campus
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
            
            <!-- 2.3.5 Sustainable, healthy and affordable food choices on campus -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="2">Sustainable, Healthy and Affordable Food Choices on Campus</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <th>Response</th>
                </tr>
                <tr>
                    <td>Total number of sustainable food choice PPAs</td>
                    <td><?php echo (int)$total_sdg2_ppa3; ?></td>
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
                <?php if (!empty($sdg2_ppa3_details)): ?>
                    <?php foreach ($sdg2_ppa3_details as $ppa): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                            <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                            <td><?php echo $ppa['cost']; ?></td>
                            <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No PPA data available.</td>
                    </tr>
                <?php endif; ?>
            </table>
            </div> <!-- End of sub-indicator 2.3.5 -->
        </div> <!-- End of main indicator 2.3 container -->

        <!-- Main Indicator 2.4 Container -->
        <div class="main-indicator-container" data-indicator="2.4">
            <div class="main-indicator-title">
                2.4 National Hunger (Extension Service)
            </div>
            
            <!-- Sub-indicator 2.4.1 Container -->
            <div class="sub-indicator-container" data-indicator="2.4.1">
                <div class="sub-indicator-title">
                2.4.1 Access to Food Security Knowledge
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
            
            <!-- 2.4.1 Access to food security knowledge -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="2">Access to Food Security Knowledge</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <th>Response</th>
                </tr>
                <tr>
                    <td>Total number of extension activities for food security</td>
                    <td><?php echo (int)$total_sdg2_ppa4; ?></td>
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
                <?php if (!empty($sdg2_ppa4_details)): ?>
                    <?php foreach ($sdg2_ppa4_details as $ppa): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                            <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                            <td><?php echo $ppa['cost']; ?></td>
                            <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No PPA data available.</td>
                    </tr>
                <?php endif; ?>
            </table>
            </div> <!-- End of sub-indicator 2.4.1 -->
            
            <!-- Sub-indicator 2.4.2 Container -->
            <div class="sub-indicator-container" data-indicator="2.4.2">
                <div class="sub-indicator-title">
                2.4.2 Events for Local Farmers and Food Producers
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
            
            <!-- 2.4.2 Events for local farmers and food producers -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="2">Events for Local Farmers and Food Producers</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <th>Response</th>
                </tr>
                <tr>
                    <td>Total number of events provided for local farmers and food producers</td>
                    <td><?php echo (int)$total_sdg2_ppa5; ?></td>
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
                <?php if (!empty($sdg2_ppa5_details)): ?>
                    <?php foreach ($sdg2_ppa5_details as $ppa): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ppa['title']); ?></td>
                            <td><?php echo htmlspecialchars($ppa['description']); ?></td>
                            <td><?php echo $ppa['cost']; ?></td>
                            <td><?php echo htmlspecialchars($ppa['fund']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No PPA data available.</td>
                    </tr>
                <?php endif; ?>
            </table>
            </div> <!-- End of sub-indicator 2.4.2 -->
            
            <!-- Sub-indicator 2.4.3 Container -->
            <div class="sub-indicator-container" data-indicator="2.4.3">
                <div class="sub-indicator-title">
                2.4.3 Access of local farmers and food producers to University facilities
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
            
            <!-- 2.4.3 Access of local farmers and food producers to University facilities -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="4">Access of local farmers and food producers to University facilities</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <th>Male</th>
                    <th>Female</th>
                    <th>Total</th>
                </tr>
                <tr>
                    <td>Local farmers and food producers given access to university facilities</td>
                    <td><?php echo (int)$male_farmer; ?></td>
                    <td><?php echo (int)$female_farmer; ?></td>
                    <td><?php echo (int)$total_farmers; ?></td>
                </tr>
            </table>
            </div> <!-- End of sub-indicator 2.4.3 -->
            
            <!-- Sub-indicator 2.4.4 Container -->
            <div class="sub-indicator-container" data-indicator="2.4.4">
                <div class="sub-indicator-title">
                2.4.4 Sustainable Food Purchases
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
            
            <!-- 2.4.4 Sustainable food purchases -->
            <table class="indicator-table">
                <tr class="highlight-row">
                    <td colspan="2">Sustainable Food Purchases</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <th>Value</th>
                </tr>
                <tr>
                    <td>Total amount of locally purchased food (monthly)</td>
                    <td><?php echo (float)$total_locally_purchase_food; ?></td>
                </tr>
                <tr>
                    <td>No. of local producers whom the university purchased sustainable food</td>
                    <td><?php echo (int)$number_local_producers_farmer; ?></td>
                </tr>
            </table>
            </div> <!-- End of sub-indicator 2.4.4 -->
        </div> <!-- End of main indicator 2.4 container -->

    </div>
    <!-- Back Button -->
    <a href="../tabulation.php" class="sdg2-back-btn" title="Back">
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

        // Indicator Filter Functionality
        const indicatorFilterBtn = document.getElementById('indicatorFilterBtn');
        const indicatorFilterDropdown = document.getElementById('indicatorFilterDropdown');

        if (indicatorFilterBtn && indicatorFilterDropdown) {
            // Toggle dropdown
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

            // Handle checkbox changes
            const allIndicatorsCheckbox = document.getElementById('all-indicators');
            const individualCheckboxes = document.querySelectorAll('#indicatorFilterDropdown input[type="checkbox"]:not(#all-indicators)');

            // All indicators checkbox
            allIndicatorsCheckbox.addEventListener('change', function() {
                individualCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateAllCheckboxState();
                updateButtonText();
                filterIndicators();
            });

            // Individual checkboxes
            individualCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    updateAllCheckboxState();
                    updateButtonText();
                    filterIndicators();
                });
            });



            function filterIndicators() {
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
                                    // This is a main sub-indicator with number (e.g., "2.1.1 Research on Hunger")
                                    const subIndicatorValue = subIndicatorTitle.split(' ')[0]; // Extract "2.1.1" from "2.1.1 Research on Hunger"
                                    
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
                                    // This is a nested sub-indicator without number (e.g., "Monthly Food Waste Data")
                                    // For nested sub-indicators, we need to check if their parent sub-indicator is selected
                                    // Find the parent sub-indicator container
                                    const parentSubContainer = subContainer.parentElement.closest('.sub-indicator-container');
                                    if (parentSubContainer) {
                                        const parentTitle = parentSubContainer.querySelector('.sub-indicator-title').textContent.trim();
                                        const parentSubIndicatorValue = parentTitle.split(' ')[0]; // Extract "2.2.1" from "2.2.1 Total Campus Food Waste"
                                        
                                        // Show nested sub-indicator if:
                                        // 1. The main indicator is selected (show all its sub-indicators)
                                        // 2. The parent sub-indicator is selected (show all its nested sub-indicators)
                                        if (isMainSelected || selectedValues.includes(parentSubIndicatorValue)) {
                                            subContainer.style.display = 'block';
                                        } else {
                                            subContainer.style.display = 'none';
                                        }
                                    } else {
                                        // If no parent found, show by default
                                        subContainer.style.display = 'block';
                                    }
                                }
                            });
                        } else {
                            // Hide this main indicator
                            container.style.display = 'none';
                        }
                    });
                }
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
            
            // Initialize
            updateAllCheckboxState();
            updateButtonText();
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
    });
    </script>
</body>
</html> 