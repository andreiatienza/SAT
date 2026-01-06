<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once '../../../process/server/conn.php';

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? 'CSD';

// Validate parameters
if (empty($sub_indicator)) {
    die('Sub-indicator parameter is required');
}

// Campus filtering logic
$showAllCampuses = false;
$campusFilter = [];

if ($campus === 'CSD') {
    $showAllCampuses = true;
} elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilter = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilter = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
} else {
    $campusFilter = [$campus];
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
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
};

// Function to get sub-indicator data
function getSubIndicatorData($conn, $sub_indicator, $year, $campus, $showAllCampuses) {
    global $campusFilter, $createCampusWhere, $executeQuery;
    
    $data = [];
    
    switch ($sub_indicator) {
        case '12.1.1':
            // Research on Responsible Consumption and Production
            $campusWhere = $createCampusWhere($campusFilter, 'rc');
            $sql = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication as year,
                        r.total_citations as citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 12 AND $campusWhere AND rc.created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'author' => $row['author'],
                    'year' => $row['year'],
                    'citations' => $row['citations']
                ];
            }
            break;
            
        case '12.2.1':
            // Ethical Sourcing Policy
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title_ppa as title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ethical_src_content
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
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
            
        case '12.2.2':
            // Policy Waste Disposal – Hazardous Materials
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_hazardous_policy_content
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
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
            
        case '12.2.3':
            // Policy Waste Disposal – Landfill Policy
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_landfill_policy_content
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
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
            
        case '12.2.4':
            // Policy for Minimization of Plastic Use
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_min_plastics_content
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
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
            
        case '12.2.5':
            // Policy for Minimization of Disposable Items
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_min_disposables_content
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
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
            
        case '12.2.6':
            // Disposable Policy: Extensions to Services
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_service_policies_content
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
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
            
        case '12.2.7':
            // Minimization Policies Extended to Suppliers
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_supplier_policies_content
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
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
            
        case '12.3.1':
            // Waste Tracking - General Overview
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total Campus Waste' as description,
                        SUM(total_campus_waste) as value
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Municipal Solid Waste' as description,
                        SUM(municipal_solid_waste) as value
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Total Biodegradable' as description,
                        SUM(biodegradable) as value
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Total Recyclable' as description,
                        SUM(recyclable) as value
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Total Recycled' as description,
                        SUM(total_recycled) as value
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
            // For UNION queries, we need to duplicate parameters
            if ($showAllCampuses) {
                $params = [$year, $year, $year, $year, $year];
            } else {
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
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
            
        case '12.3.1.1':
            // Campus Waste Generation - Amounts
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Biodegradable' as waste_type,
                        SUM(biodegradable) as amount
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Recyclable' as waste_type,
                        SUM(recyclable) as amount
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Residual Waste' as waste_type,
                        SUM(residual_waste) as amount
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Agricultural Waste' as waste_type,
                        SUM(agricultural_waste) as amount
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Special Waste' as waste_type,
                        SUM(special_waste) as amount
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Industrial Waste' as waste_type,
                        SUM(industrial_waste) as amount
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
            // For UNION queries, we need to duplicate parameters
            if ($showAllCampuses) {
                $params = [$year, $year, $year, $year, $year, $year];
            } else {
                $params = array_merge(
                    $campusFilter, [$year], 
                    $campusFilter, [$year], 
                    $campusFilter, [$year], 
                    $campusFilter, [$year], 
                    $campusFilter, [$year], 
                    $campusFilter, [$year]
                );
            }
            $stmt = $conn->prepare($sql);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $total = 0;
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'waste_type' => $row['waste_type'],
                    'amount' => $row['amount']
                ];
                $total += $row['amount'];
            }
            break;
            
        case '12.3.1.2':
            // Campus Waste Generation - Percentages
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Biodegradable' as waste_type,
                        AVG(biodegradable_percentage) as percentage
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Recyclable' as waste_type,
                        AVG(recyclable_percentage) as percentage
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Residual Waste' as waste_type,
                        AVG(residual_percentage) as percentage
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            
            // For UNION queries, we need to duplicate parameters
            if ($showAllCampuses) {
                $params = [$year, $year, $year];
            } else {
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
            }
            $stmt = $conn->prepare($sql);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'waste_type' => $row['waste_type'],
                    'percentage' => number_format($row['percentage'], 2)
                ];
            }
            break;
            
        case '12.3.1.3':
            // Waste Recycled (per month) - Match table structure exactly
            $campusWhere = $createCampusWhere($campusFilter);
            
            // Get monthly recycled data
            $months = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            
            $monthColumns = [
                'jan_recycled', 'feb_recycled', 'mar_recycled', 'apr_recycled',
                'may_recycled', 'jun_recycled', 'jul_recycled', 'aug_recycled',
                'sep_recycled', 'oct_recycled', 'nov_recycled', 'dec_recycled'
            ];
            
            $total = 0;
            for ($i = 0; $i < count($months); $i++) {
                $sql = "SELECT SUM({$monthColumns[$i]}) as amount
                       FROM tb_campus_waste_management
                       WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
                
                $result = $executeQuery($conn, $sql, [$year]);
                $row = $result->fetch_assoc();
                $amount = $row['amount'] ?? 0;
                
                $data[] = [
                    'month' => $months[$i],
                    'recycled_kg' => number_format($amount, 2)
                ];
                $total += $amount;
            }
            break;
            
        case '12.3.1.4':
            // Waste Sent to Landfill (per month) - Match table structure exactly
            $campusWhere = $createCampusWhere($campusFilter);
            
            // Get monthly landfill data
            $months = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            
            $monthColumns = [
                'jan_landfill', 'feb_landfill', 'mar_landfill', 'apr_landfill',
                'may_landfill', 'jun_landfill', 'jul_landfill', 'aug_landfill',
                'sep_landfill', 'oct_landfill', 'nov_landfill', 'dec_landfill'
            ];
            
            $total = 0;
            for ($i = 0; $i < count($months); $i++) {
                $sql = "SELECT SUM({$monthColumns[$i]}) as amount
                       FROM tb_campus_waste_management
                       WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
                
                $result = $executeQuery($conn, $sql, [$year]);
                $row = $result->fetch_assoc();
                $amount = $row['amount'] ?? 0;
                
                $data[] = [
                    'month' => $months[$i],
                    'landfilled_kg' => number_format($amount, 2)
                ];
                $total += $amount;
            }
            break;
            
        case '12.3.1.5':
            // Income from Recyclables (per month) - Match table structure exactly
            $campusWhere = $createCampusWhere($campusFilter);
            
            // Get monthly income data
            $months = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            
            $monthColumns = [
                'jan_income', 'feb_income', 'mar_income', 'apr_income',
                'may_income', 'jun_income', 'jul_income', 'aug_income',
                'sep_income', 'oct_income', 'nov_income', 'dec_income'
            ];
            
            $total = 0;
            for ($i = 0; $i < count($months); $i++) {
                $sql = "SELECT SUM({$monthColumns[$i]}) as amount
                       FROM tb_campus_waste_management
                       WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
                
                $result = $executeQuery($conn, $sql, [$year]);
                $row = $result->fetch_assoc();
                $amount = $row['amount'] ?? 0;
                
                $data[] = [
                    'month' => $months[$i],
                    'income' => number_format($amount, 2)
                ];
                $total += $amount;
            }
            break;

        case '12.3.1.6':
            // Campus Waste Management Statistics - Match table structure exactly
            $campusWhere = $createCampusWhere($campusFilter);
            
            // Get recycled percentage
            $sql1 = "SELECT AVG(recycled_percentage_total) as percentage
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            $result1 = $executeQuery($conn, $sql1, [$year]);
            $recycledRow = $result1->fetch_assoc();
            $recycledPercentage = $recycledRow['percentage'] ?? 0;
            
            // Get landfill percentage  
            $sql2 = "SELECT AVG(landfill_percentage_total) as percentage
                    FROM tb_campus_waste_management
                    WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            $result2 = $executeQuery($conn, $sql2, [$year]);
            $landfillRow = $result2->fetch_assoc();
            $landfillPercentage = $landfillRow['percentage'] ?? 0;
            
            $data[] = [
                'category' => 'Total campus waste recycled',
                'percentage' => number_format($recycledPercentage, 2)
            ];
            
            $data[] = [
                'category' => 'Total campus waste to landfill',
                'percentage' => number_format($landfillPercentage, 2)
            ];
            break;
            
        case '12.5.1':
            // Campus Procurement - Match table structure exactly
            $campusWhere = $createCampusWhere($campusFilter);
            
            // Get CSE amount
            $sql1 = "SELECT SUM(total_cse) as amount FROM tb_campus_procurement WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            $result1 = $executeQuery($conn, $sql1, [$year]);
            $cseRow = $result1->fetch_assoc();
            $cseAmount = $cseRow['amount'] ?? 0;
            
            // Get Non-CSE amount
            $sql2 = "SELECT SUM(total_non_cse) as amount FROM tb_campus_procurement WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            $result2 = $executeQuery($conn, $sql2, [$year]);
            $nonCseRow = $result2->fetch_assoc();
            $nonCseAmount = $nonCseRow['amount'] ?? 0;
            
            // Get Infrastructure amount
            $sql3 = "SELECT SUM(total_infrac_proj) as amount FROM tb_campus_procurement WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            $result3 = $executeQuery($conn, $sql3, [$year]);
            $infracRow = $result3->fetch_assoc();
            $infracAmount = $infracRow['amount'] ?? 0;
            
            // Get Services amount
            $sql4 = "SELECT SUM(total_service) as amount FROM tb_campus_procurement WHERE sdg_ID = 12 AND $campusWhere AND created_year = ?";
            $result4 = $executeQuery($conn, $sql4, [$year]);
            $serviceRow = $result4->fetch_assoc();
            $serviceAmount = $serviceRow['amount'] ?? 0;
            
            $data[] = [
                'category' => 'Common-Use Supplies and Equipment (CSE)',
                'total_amount' => number_format($cseAmount, 2)
            ];
            
            $data[] = [
                'category' => 'Non-CSE Goods',
                'total_amount' => number_format($nonCseAmount, 2)
            ];
            
            $data[] = [
                'category' => 'Infrastructure Projects',
                'total_amount' => number_format($infracAmount, 2)
            ];
            
            $data[] = [
                'category' => 'Services',
                'total_amount' => number_format($serviceAmount, 2)
            ];
            break;
            
        case '12.6.1':
            // Responsible Consumption and Production in the Community
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '12.6.1' AND $campusWhere AND created_year = ?";
            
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

// Function to get headers based on sub-indicator
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '12.1.1':
            return ['Title', 'Author', 'Year', 'Citations'];
            
        case '12.2.1':
        case '12.2.2':
        case '12.2.3':
        case '12.2.4':
        case '12.2.5':
        case '12.2.6':
        case '12.2.7':
        case '12.6.1':
            return ['Title', 'Description', 'Cost', 'Fund Source'];
            
        case '12.3.1':
            return ['Description', 'Value'];
            
        case '12.3.1.1':
            return ['Waste Type', 'Amount'];
            
        case '12.3.1.2':
            return ['Waste Type', 'Percentage'];
            
        case '12.3.1.3':
            return ['Month', 'Recycled (kg)'];
            
        case '12.3.1.4':
            return ['Month', 'Landfilled (kg)'];
            
        case '12.3.1.5':
            return ['Month', 'Income'];
        case '12.3.1.6':
            return ['Category', 'Percentage (%)'];
            
        case '12.5.1':
            return ['Category', 'Total Amount Incurred'];
            
        default:
            return ['Data'];
    }
}

// Function to get filename with descriptive names for waste management sub-indicators
function getFilename($sub_indicator, $year, $campus) {
    switch ($sub_indicator) {
        case '12.3.1.1':
            return 'SDG12_Campus Waste Generation - Amounts_' . $year . '_' . $campus;
        case '12.3.1.2':
            return 'SDG12_Campus Waste Generation - Percentages_' . $year . '_' . $campus;
        case '12.3.1.3':
            return 'SDG12_Waste Recycled_' . $year . '_' . $campus;
        case '12.3.1.4':
            return 'SDG12_Waste Sent to Landfill_' . $year . '_' . $campus;
        case '12.3.1.5':
            return 'SDG12_Income from Recyclables_' . $year . '_' . $campus;
        case '12.3.1.6':
            return 'SDG12_Campus Waste Management Statistics_' . $year . '_' . $campus;
        default:
            return 'SDG12_' . $sub_indicator . '_' . $year . '_' . $campus;
    }
}

// Get data and headers
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campus, $showAllCampuses);
$headers = getHeaders($sub_indicator);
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
            // Check if this is a total row (for waste data)
            $isTotal = isset($rowValues[0]) && (
                strpos($rowValues[0], 'Total') === 0 || 
                strpos($rowValues[0], 'All') === 0 ||
                in_array($rowValues[0], ['Total Generation', 'Total Recycled', 'Total to Landfill'])
            ) && !in_array($rowValues[0], ['Total campus waste recycled', 'Total campus waste to landfill']);
            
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
?>
