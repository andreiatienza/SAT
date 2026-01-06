<?php
session_start();
require_once '../../../process/server/conn.php';

// Check if user is logged in
if (!isset($_SESSION['campus'])) {
    die('Access denied');
}

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? $_SESSION['campus'];

// Validate format
if (!in_array($format, ['csv', 'excel'])) {
    die('Invalid format');
}

// Validate sub-indicator
if (empty($sub_indicator)) {
    die('Sub-indicator is required');
}

// Function to get sub-indicator full name
function getSubIndicatorFullName($sub_indicator) {
    $sdgName = 'Climate Action';
    $subIndicatorNames = [
        '13.1.1' => 'Research on Climate Action',
        '13.2.1' => 'Low Carbon Energy Tracking and Usage',
        '13.2.1.2' => 'Monthly Energy Generated',
        '13.2.1.3' => 'Monthly Energy Utilized',
        '13.3.1' => 'Local Education Programme on Climate',
        '13.3.3' => 'Co-operative Planning for Climate Change Disasters',
        '13.3.4' => 'Inform and Support Government',
        '13.3.5' => 'Environmental Education Collaborate with NGO',
        '13.4.1' => 'Programs Relative to DRRM',
        '13.4.2' => 'Available Technology for DRRM',
        '13.4.3' => 'Proportion of Students Living in Disaster-Prone Areas',
        '13.4.3.1' => 'Total Students in Disaster-Prone Areas',
        '13.4.3.2' => 'Percentage of Students in Disaster-Prone Areas',
        '13.4.4' => 'Proportion of Employees Living in Disaster-Prone Areas',
        '13.4.4.1' => 'Total Employees in Disaster-Prone Areas',
        '13.4.4.2' => 'Percentage of Employees in Disaster-Prone Areas',
        '13.2.1.4' => 'Total Equivalent Amount of Consumption',
        '13.2.1.5' => 'Percentage of Campus Total Energy from Low Carbon Sources',
        '13.5.1' => 'Commitment to Carbon Neutral Campus'
    ];
    
    return 'SDG 13: ' . $sdgName . ' ' . $sub_indicator . ' - ' . ($subIndicatorNames[$sub_indicator] ?? $sub_indicator);
}

// Function to get data for specific sub-indicator
function getSubIndicatorData($conn, $sub_indicator, $year, $campus, $sessionCampus) {
    $data = [];
    
    // Debug: Log input parameters
    error_log("SDG13 Export Debug - Input campus: " . $campus);
    error_log("SDG13 Export Debug - Input year: " . $year);
    error_log("SDG13 Export Debug - Sub-indicator: " . $sub_indicator);
    
    // Debug: Test basic connectivity and check campus values
    $testQuery = "SELECT COUNT(*) as count FROM tb_research_content WHERE sdg_ID = 13";
    $testResult = $conn->query($testQuery);
    if ($testResult) {
        $testRow = $testResult->fetch_assoc();
        error_log("SDG13 Export Debug - Total research records for SDG13: " . $testRow['count']);
    } else {
        error_log("SDG13 Export Debug - ERROR: Could not query tb_research_content");
    }
    
    // Debug: Check what campus values actually exist in the database
    $campusQuery = "SELECT DISTINCT campus FROM tb_research_content WHERE sdg_ID = 13 LIMIT 10";
    $campusResult = $conn->query($campusQuery);
    if ($campusResult) {
        $campusValues = [];
        while ($row = $campusResult->fetch_assoc()) {
            $campusValues[] = "'" . $row['campus'] . "'";
        }
        error_log("SDG13 Export Debug - Campus values in research table: " . implode(', ', $campusValues));
    }
    
    // Debug: Check PPA table campus values too
    $ppaQuery = "SELECT DISTINCT campus FROM tb_ppa_details LIMIT 10";
    $ppaResult = $conn->query($ppaQuery);
    if ($ppaResult) {
        $ppaCampusValues = [];
        while ($row = $ppaResult->fetch_assoc()) {
            $ppaCampusValues[] = "'" . $row['campus'] . "'";
        }
        error_log("SDG13 Export Debug - Campus values in PPA table: " . implode(', ', $ppaCampusValues));
    }
    
    // Handle campus filtering - convert campus groups to individual campuses
    $showAllCampuses = ($campus === 'CSD');
    $campusFilter = [];
    
    if (!$showAllCampuses) {
        if ($campus === 'PABLO_BORBON_CAMPUSES') {
            $campusFilter = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        } elseif ($campus === 'ALANGILAN_CAMPUSES') {
            $campusFilter = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        } else {
            $campusFilter = [$campus];
        }
    }
    
    // Helper function to create campus WHERE clause
    $createCampusWhere = function($campuses, $tableAlias = '') use ($showAllCampuses) {
        if ($showAllCampuses) {
            return "1=1"; // No campus filter
        }
        
        $campusColumn = $tableAlias ? "$tableAlias.campus" : "campus";
        
        if (count($campuses) > 1) {
            $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
            return "$campusColumn IN ($placeholders)";
        } else {
            return "$campusColumn = ?";
        }
    };
    
    // Helper function to execute queries with proper parameter binding
    $executeQuery = function($conn, $sql, $additionalParams = []) use ($showAllCampuses, $campusFilter) {
        $stmt = $conn->prepare($sql);
        if ($showAllCampuses) {
            $params = $additionalParams;
        } else {
            $params = array_merge($campusFilter, $additionalParams);
        }
        
        // Debug logging (comment out in production)
        error_log("SDG13 Export Debug - SQL: " . $sql);
        error_log("SDG13 Export Debug - Show All Campuses: " . ($showAllCampuses ? 'true' : 'false'));
        error_log("SDG13 Export Debug - Campus Filter: " . print_r($campusFilter, true));
        error_log("SDG13 Export Debug - Additional Params: " . print_r($additionalParams, true));
        error_log("SDG13 Export Debug - Final Params: " . print_r($params, true));
        
        if (!empty($params)) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Debug: Log row count
        error_log("SDG13 Export Debug - Rows returned: " . $result->num_rows);
        
        return $result;
    };
    
    switch ($sub_indicator) {
        case '13.1.1':
            // Research on Climate Action
            $campusWhere = $createCampusWhere($campusFilter, 'rc');
            $sql = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication,
                        r.total_citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 13 AND {$campusWhere} AND rc.created_year = ? 
                    AND rc.research_on_climate_action > 0";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'author' => $row['author'],
                    'year' => $row['year_of_publication'],
                    'citations' => $row['total_citations']
                ];
            }
            break;
            
        case '13.2.1':
            // Low Carbon Energy Tracking and Usage - Summary
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total Energy Generated (kWh)' as description,
                        SUM(gen_jan + gen_feb + gen_mar + gen_apr + gen_may + gen_jun + 
                            gen_jul + gen_aug + gen_sep + gen_oct + gen_nov + gen_dec) as value
                    FROM tb_low_carbon
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Total Energy Utilized (kWh)' as description,
                        SUM(uti_jan + uti_feb + uti_mar + uti_apr + uti_may + uti_jun + 
                            uti_jul + uti_aug + uti_sep + uti_oct + uti_nov + uti_dec) as value
                    FROM tb_low_carbon
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            
            if ($showAllCampuses) {
                $params = [$year, $year];
            } else {
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
            }
            $stmt = $conn->prepare($sql);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '13.2.1.2':
            // Monthly Energy Generated - Simplified approach
            $months = [
                'January' => 'gen_jan', 'February' => 'gen_feb', 'March' => 'gen_mar',
                'April' => 'gen_apr', 'May' => 'gen_may', 'June' => 'gen_jun',
                'July' => 'gen_jul', 'August' => 'gen_aug', 'September' => 'gen_sep',
                'October' => 'gen_oct', 'November' => 'gen_nov', 'December' => 'gen_dec'
            ];
            
            $totalGenerated = 0;
            
            foreach ($months as $monthName => $columnName) {
                $campusWhere = $createCampusWhere($campusFilter);
                $sql = "SELECT SUM($columnName) as energy_generated 
                        FROM tb_low_carbon 
                        WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
                
                $result = $executeQuery($conn, $sql, [$year]);
                $row = $result->fetch_assoc();
                
                $monthlyValue = $row['energy_generated'] ?? 0;
                $totalGenerated += $monthlyValue;
                
                $data[] = [
                    'month' => $monthName,
                    'energy_generated' => $monthlyValue
                ];
            }
            break;
            
        case '13.2.1.3':
            // Monthly Energy Utilized - Simplified approach
            $months = [
                'January' => 'uti_jan', 'February' => 'uti_feb', 'March' => 'uti_mar',
                'April' => 'uti_apr', 'May' => 'uti_may', 'June' => 'uti_jun',
                'July' => 'uti_jul', 'August' => 'uti_aug', 'September' => 'uti_sep',
                'October' => 'uti_oct', 'November' => 'uti_nov', 'December' => 'uti_dec'
            ];
            
            $totalUtilized = 0;
            
            foreach ($months as $monthName => $columnName) {
                $campusWhere = $createCampusWhere($campusFilter);
                $sql = "SELECT SUM($columnName) as energy_utilized 
                        FROM tb_low_carbon 
                        WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
                
                $result = $executeQuery($conn, $sql, [$year]);
                $row = $result->fetch_assoc();
                
                $monthlyValue = $row['energy_utilized'] ?? 0;
                $totalUtilized += $monthlyValue;
                
                $data[] = [
                    'month' => $monthName,
                    'energy_utilized' => $monthlyValue
                ];
            }
            break;
            
        case '13.3.1':
            // Local Education Programme on Climate - PPA
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '13.3.1'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '13.3.3':
            // Co-operative Planning for Climate Change Disasters - PPA
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '13.3.3'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '13.3.4':
            // Inform and Support Government - PPA
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '13.3.4'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '13.3.5':
            // Environmental Education Collaborate with NGO - PPA
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '13.3.5'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '13.4.1':
            // Programs Relative to DRRM - PPA
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '13.4.1'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '13.4.2':
            // Available Technology for DRRM
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title_techno as title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_avail_techno_content
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '13.4.3':
        case '13.4.3.1':
            // Total Students in Disaster-Prone Areas - Combined Sum like SDG15
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total Students in Disaster-Prone Areas' as description,
                        SUM(total_students) as value
                    FROM tb_disaster_prone_data
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '13.4.3.2':
            // Percentage of Students in Disaster-Prone Areas - Average like SDG15
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Percentage of Students in Disaster-Prone Areas' as description,
                        AVG(percentage_in_disaster_prone) as value
                    FROM tb_disaster_prone_data
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => round($row['value'], 2)
                ];
            }
            break;
            
        case '13.4.4':
        case '13.4.4.1':
            // Total Employees in Disaster-Prone Areas - Combined Sum like SDG15
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total Employees in Disaster-Prone Areas' as description,
                        SUM(total_employees) as value
                    FROM tb_employee_disaster_prone_data
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '13.4.4.2':
            // Percentage of Employees in Disaster-Prone Areas - Average like SDG15
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Percentage of Employees in Disaster-Prone Areas' as description,
                        AVG(percentage_in_disaster_prone) as value
                    FROM tb_employee_disaster_prone_data
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => round($row['value'], 2)
                ];
            }
            break;
            
        case '13.2.1.4':
            // Total Equivalent Amount of Consumption (2-column)
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total equivalent amount of consumption (in Php)' as description,
                        SUM(total_consump) as value
                    FROM tb_low_carbon
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => number_format((float)$row['value'], 2)
                ];
            }
            break;
            
        case '13.2.1.5':
            // Percentage of Campus Total Energy from Low Carbon Sources (2-column)
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Percentage of campus total energy used was from low carbon sources' as description,
                        AVG(precent_energy) as value
                    FROM tb_low_carbon
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => number_format((float)$row['value'], 2)
                ];
            }
            break;
            
        case '13.5.1':
            // Backward-compat: treat as main
        case '13.5.1-main':
            // Main question (2-column) using majority voting across campus filter
            $campusList = [];
            if ($campus === 'PABLO_BORBON_CAMPUSES') {
                $campusList = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
            } elseif ($campus === 'ALANGILAN_CAMPUSES') {
                $campusList = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
            } elseif ($campus !== 'CSD' && !empty($campus)) {
                $campusList = [$campus];
            }

            $params = [];
            $types = '';
            $sql = "SELECT is_carbon_neutral FROM tb_carbon_neutral WHERE sdg_ID = 13";
            if (!empty($campusList)) {
                $placeholders = implode(',', array_fill(0, count($campusList), '?'));
                $sql .= " AND campus IN ($placeholders)";
                $params = array_merge($params, $campusList);
                $types .= str_repeat('s', count($campusList));
            }
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = (string)$year;
                $types .= 's';
            }
            $stmt = $conn->prepare($sql);
            if (!empty($params)) { $stmt->bind_param($types, ...$params); }
            $stmt->execute();
            $result = $stmt->get_result();
            $yesCount = 0; $noCount = 0;
            while ($row = $result->fetch_assoc()) {
                $val = strtoupper(trim((string)$row['is_carbon_neutral']));
                if ($val === 'YES') { $yesCount++; }
                elseif ($val === 'NO') { $noCount++; }
            }
            $stmt->close();
            $value = ($yesCount + $noCount === 0) ? 'N/A' : (($yesCount >= $noCount) ? 'Yes' : 'No');
            $data[] = [
                'description' => 'Does your campus have a commitment to be a carbon neutral campus?',
                'value' => $value
            ];
            break;

        case '13.5.1-ppas':
            // Implemented PPAs details only (no total row)
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_carbon_neutral_content
                    WHERE sdg_ID = 13 AND {$campusWhere} AND created_year = ?";
            $result = $executeQuery($conn, $sql, [$year]);
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        default:
            die('Invalid sub-indicator');
    }
    
    return $data;
}

// Get data
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campus, $_SESSION['campus']);

// Generate headers based on sub-indicator
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '13.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
            
        case '13.2.1':
            return ['Description', 'Value'];
            
        case '13.2.1.2':
            return ['Month', 'Energy Generated (kWh)'];
            
        case '13.2.1.3':
            return ['Month', 'Energy Utilized (kWh)'];
            
        case '13.2.1.4':
            return ['Description', 'Value'];
            
        case '13.2.1.5':
            return ['Description', 'Value'];
            
        case '13.3.1':
        case '13.3.3':
        case '13.3.4':
        case '13.3.5':
        case '13.4.1':
        case '13.4.2':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '13.5.1':
        case '13.5.1-main':
            return ['Description', 'Response'];
        case '13.5.1-ppas':
            return ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source'];
            
        case '13.4.3':
        case '13.4.3.1':
        case '13.4.3.2':
        case '13.4.4':
        case '13.4.4.1':
        case '13.4.4.2':
            return ['Description', 'Value'];
            
        default:
            return ['Data'];
    }
}

$headers = getHeaders($sub_indicator);

// Set filename with descriptive names for monthly energy breakdowns
function getFilename($sub_indicator, $year, $campus) {
    switch ($sub_indicator) {
        case '13.2.1.2':
            return 'SDG13_' . 'Monthly Breakdown – Energy Generated (kWh)_' . $year . '_' . $campus;
        case '13.2.1.3':
            return 'SDG13_' . 'Monthly Breakdown – Energy Utilized (kWh)_' . $year . '_' . $campus;
        case '13.4.3.1':
            return 'SDG13_' . 'Students in Disaster-Prone Areas_' . $year . '_' . $campus;
        case '13.4.3.2':
            return 'SDG13_' . 'Percentage of Students in Disaster-Prone Areas_' . $year . '_' . $campus;
        case '13.4.4.1':
            return 'SDG13_' . 'Employees in Disaster-Prone Areas_' . $year . '_' . $campus;
        case '13.4.4.2':
            return 'SDG13_' . 'Percentage of Employees in Disaster-Prone Areas_' . $year . '_' . $campus;
        case '13.2.1.4':
            return 'SDG13_13.2.1_Total Equivalent Amount of Consumption_' . $year . '_' . $campus;
        case '13.2.1.5':
            return 'SDG13_13.2.1_Percentage of Campus Total Energy from Low Carbon Sources_' . $year . '_' . $campus;
        default:
            $displaySub = str_replace(['-main','-ppas'], '', $sub_indicator);
            return 'SDG13_' . $displaySub . '_' . $year . '_' . $campus;
    }
}

$filename = getFilename($sub_indicator, $year, $campus);
if ($campus === 'CSD') {
    $filename = preg_replace('/_' . preg_quote($campus, '/') . '$/', '_ALL CAMPUSES', $filename);
}

if ($format === 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    // Create file pointer
    $output = fopen('php://output', 'w');
    
    // Add column headers
    fputcsv($output, $headers);
    
    // Add data rows
    if (!empty($data)) {
        foreach ($data as $row) {
            fputcsv($output, array_values($row));
        }
    } else {
        fputcsv($output, ['No data available']);
    }
    
    fclose($output);
    
} else { // Excel format
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    
    // Start table
    echo '<table border="1">';
    
    // Add headers
    echo '<tr>';
    foreach ($headers as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>';
    
    // Add data rows
    if (!empty($data)) {
        foreach ($data as $row) {
            $rowValues = array_values($row);
            // Check if this is a total row (first column contains "Total")
            $isTotal = isset($rowValues[0]) && $rowValues[0] === 'Total';
            
            echo '<tr>';
            foreach ($rowValues as $cell) {
                if ($isTotal) {
                    echo '<td style="font-weight: bold;">' . htmlspecialchars($cell) . '</td>';
                } else {
                    echo '<td>' . htmlspecialchars($cell) . '</td>';
                }
            }
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="' . count($headers) . '">No data available</td></tr>';
    }
    
    echo '</table>';
}

$conn->close();
exit();
?>
