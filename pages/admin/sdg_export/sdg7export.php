<?php
session_start();
require_once '../../../process/server/conn.php';

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? $_SESSION['campus'] ?? '';

// Handle campus filtering
$campusFilter = [];
$showAllCampuses = false;

if ($campus === 'CSD') {
    $showAllCampuses = true;
} elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilter = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilter = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
} else {
    $campusFilter = [$campus];
}

// Get data based on sub-indicator
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses);

if (empty($data)) {
    die("No data available for export.");
}

// Get headers
$headers = getHeaders($sub_indicator);

// Get filename
$filename = getFilename($sub_indicator, $year, $campus);
if ($campus === 'CSD') {
    $filename = preg_replace('/_' . preg_quote($campus, '/') . '$/', '_ALL CAMPUSES', $filename);
}

// Export based on format
if ($format === 'csv') {
    exportCSV($data, $headers, $filename);
} else {
    exportExcel($data, $headers, $filename);
}

function getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses) {
    $data = [];
    
    switch ($sub_indicator) {
        case '7.1.1':
            // Research on Clean Energy
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title_of_research as title,
                            author as author,
                            year_of_publication as year,
                            total_citations as citations
                        FROM tb_researches r
                        JOIN tb_research_content rc ON r.content_id = rc.content_id
                        WHERE rc.sdg_ID = 7 AND rc.created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            title_of_research as title,
                            author as author,
                            year_of_publication as year,
                            total_citations as citations
                        FROM tb_researches r
                        JOIN tb_research_content rc ON r.content_id = rc.content_id
                        WHERE rc.sdg_ID = 7 AND rc.campus IN ($placeholders) AND rc.created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'author' => $row['author'],
                    'year' => $row['year'],
                    'citations' => $row['citations']
                ];
            }
            break;
            
        case '7.2.1':
            // Energy-efficient Renovation and Building
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_renovation_content 
                        WHERE sdg_ID = '7' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_renovation_content 
                        WHERE sdg_ID = '7' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.2.2':
            // Upgrade Buildings to Higher Energy Efficiency
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_efficiency_upgrade_content 
                        WHERE sdg_ID = '7' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_efficiency_upgrade_content 
                        WHERE sdg_ID = '7' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.2.3':
            // Carbon Reduction and Emission Process
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '7.2.3' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            title as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '7.2.3' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.2.4.1':
            // Energy Consumption Comparison
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total energy consumption last year' as metric,
                            ROUND(SUM(last_year_consumption), 2) as value
                        FROM tb_plan_reduce_energy 
                        WHERE sdg_ID = '7' AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Total energy consumption this year' as metric,
                            ROUND(SUM(current_year_consumption), 2) as value
                        FROM tb_plan_reduce_energy 
                        WHERE sdg_ID = '7' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $year, $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Total energy consumption last year' as metric,
                            ROUND(SUM(last_year_consumption), 2) as value
                        FROM tb_plan_reduce_energy 
                        WHERE sdg_ID = '7' AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Total energy consumption this year' as metric,
                            ROUND(SUM(current_year_consumption), 2) as value
                        FROM tb_plan_reduce_energy 
                        WHERE sdg_ID = '7' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'metric' => $row['metric'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '7.2.4.2':
            // Energy Reduction Plan
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Change in energy consumption' as metric,
                            ROUND(AVG(percentage_change), 2) as value
                        FROM tb_plan_reduce_energy 
                        WHERE sdg_ID = '7' AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Target reduction in the following year' as metric,
                            ROUND(SUM(target_reduction), 2) as value
                        FROM tb_plan_reduce_energy 
                        WHERE sdg_ID = '7' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $year, $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Change in energy consumption' as metric,
                            ROUND(AVG(percentage_change), 2) as value
                        FROM tb_plan_reduce_energy 
                        WHERE sdg_ID = '7' AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Target reduction in the following year' as metric,
                            ROUND(SUM(target_reduction), 2) as value
                        FROM tb_plan_reduce_energy 
                        WHERE sdg_ID = '7' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'metric' => $row['metric'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '7.2.5':
            // Energy Wasted Identification
            if ($showAllCampuses) {
                $sql = "SELECT 
                            COUNT(CASE WHEN energy_audit = 'Yes' OR energy_audit = 'yes' OR energy_audit = 'YES' THEN 1 END) as yes_count,
                            COUNT(CASE WHEN energy_audit = 'No' OR energy_audit = 'no' OR energy_audit = 'NO' THEN 1 END) as no_count
                        FROM tb_energy_waste_indetification 
                        WHERE sdg_ID = '7' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            COUNT(CASE WHEN energy_audit = 'Yes' OR energy_audit = 'yes' OR energy_audit = 'YES' THEN 1 END) as yes_count,
                            COUNT(CASE WHEN energy_audit = 'No' OR energy_audit = 'no' OR energy_audit = 'NO' THEN 1 END) as no_count
                        FROM tb_energy_waste_indetification 
                        WHERE sdg_ID = '7' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $yes_count = $row['yes_count'] ?? 0;
                $no_count = $row['no_count'] ?? 0;
                
                // Determine majority based on rules: majority wins, tie = Yes, but if 3 No and 2 Yes = No
                if ($yes_count > $no_count) {
                    $majority_response = "Yes";
                } elseif ($no_count > $yes_count) {
                    $majority_response = "No";
                } else {
                    // Tie case
                    if ($no_count == 3 && $yes_count == 2) {
                        $majority_response = "No";
                    } else {
                        $majority_response = "Yes";
                    }
                }
                
                $data[] = [
                    'question' => 'Undergo energy reviews to identify areas where energy waste is highest?',
                    'answer' => $majority_response
                ];
            }
            break;
            
        case '7.2.6':
            // Divestment Policy
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_divestment_content 
                        WHERE sdg_ID = '7' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_divestment_content 
                        WHERE sdg_ID = '7' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.3.1':
            // Total Energy Used
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total Energy Used' as metric,
                            CONCAT(ROUND(SUM(energy_used), 2), ' kWh') as value
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Total Energy Used' as metric,
                            CONCAT(ROUND(SUM(energy_used), 2), ' kWh') as value
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'metric' => $row['metric'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '7.3.1.1':
            // Total Energy Used Summary
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Monthly Average Usage of Energy in the Campus' as description,
                            ROUND(AVG(energy_ay_mth), 2) as amount
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Monthly Average Usage of Energy in the Campus' as description,
                            ROUND(AVG(energy_ay_mth), 2) as amount
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'amount' => $row['amount']
                ];
            }
            break;
            
        case '7.3.1.2':
            // Monthly Energy Consumption
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'January' as month,
                            ROUND(SUM(en_jan), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'February' as month,
                            ROUND(SUM(en_feb), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'March' as month,
                            ROUND(SUM(en_mar), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'April' as month,
                            ROUND(SUM(en_apr), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'May' as month,
                            ROUND(SUM(en_may), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'June' as month,
                            ROUND(SUM(en_jun), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'July' as month,
                            ROUND(SUM(en_jul), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'August' as month,
                            ROUND(SUM(en_aug), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'September' as month,
                            ROUND(SUM(en_sep), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'October' as month,
                            ROUND(SUM(en_oct), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'November' as month,
                            ROUND(SUM(en_nov), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'December' as month,
                            ROUND(SUM(en_dec), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssssss", $year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'January' as month,
                            ROUND(SUM(en_jan), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'February' as month,
                            ROUND(SUM(en_feb), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'March' as month,
                            ROUND(SUM(en_mar), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'April' as month,
                            ROUND(SUM(en_apr), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'May' as month,
                            ROUND(SUM(en_may), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'June' as month,
                            ROUND(SUM(en_jun), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'July' as month,
                            ROUND(SUM(en_jul), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'August' as month,
                            ROUND(SUM(en_aug), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'September' as month,
                            ROUND(SUM(en_sep), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'October' as month,
                            ROUND(SUM(en_oct), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'November' as month,
                            ROUND(SUM(en_nov), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'December' as month,
                            ROUND(SUM(en_dec), 2) as energy_used
                        FROM tb_energy_used 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'month' => $row['month'],
                    'energy_used' => $row['energy_used']
                ];
            }
            break;
            
        case '7.3.2':
            // Energy from non-renewable sources
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total Electricity Consumption' as metric,
                            CONCAT(ROUND(SUM(electricity_consumption), 2), ' kWh') as value
                        FROM tb_electricity_consumption 
                        WHERE created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Total Electricity Consumption' as metric,
                            CONCAT(ROUND(SUM(electricity_consumption), 2), ' kWh') as value
                        FROM tb_electricity_consumption 
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'metric' => $row['metric'],
                    'value' => $row['value']
                ];
            }
            break;
            
            
        case '7.3.2.1.2':
            // Electricity Energy Percentage
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Percentage of total campus energy from electricity (billed)' as description,
                            ROUND(AVG(electricity_percentage), 2) as value
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Percentage of total campus energy from electricity (billed)' as description,
                            ROUND(AVG(electricity_percentage), 2) as value
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '7.3.2.1.3':
            // Campus Population
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Campus population (students + employees)' as description,
                            ROUND(SUM(campus_population), 0) as value
                        FROM tb_water_consumption_tracking 
                        WHERE sdg_ID = 6 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Campus population (students + employees)' as description,
                            ROUND(SUM(campus_population), 0) as value
                        FROM tb_water_consumption_tracking 
                        WHERE sdg_ID = 6 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '7.3.2.1.4':
            // Electricity Consumption Per Capita
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Electricity consumption per capita (monthly)' as description,
                            ROUND(AVG(electricity_consumption_per_capita_month), 2) as value
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Electricity consumption per capita (annually)' as description,
                            ROUND(AVG(electricity_consumption_per_capita_annum), 2) as value
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $year, $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Electricity consumption per capita (monthly)' as description,
                            ROUND(AVG(electricity_consumption_per_capita_month), 2) as value
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Electricity consumption per capita (annually)' as description,
                            ROUND(AVG(electricity_consumption_per_capita_annum), 2) as value
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '7.3.2.1.5':
            // Monthly Electricity Consumption
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'January' as month,
                            ROUND(SUM(january_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'February' as month,
                            ROUND(SUM(february_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'March' as month,
                            ROUND(SUM(march_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'April' as month,
                            ROUND(SUM(april_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'May' as month,
                            ROUND(SUM(may_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'June' as month,
                            ROUND(SUM(june_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'July' as month,
                            ROUND(SUM(july_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'August' as month,
                            ROUND(SUM(august_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'September' as month,
                            ROUND(SUM(september_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'October' as month,
                            ROUND(SUM(october_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'November' as month,
                            ROUND(SUM(november_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'December' as month,
                            ROUND(SUM(december_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssssss", $year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'January' as month,
                            ROUND(SUM(january_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'February' as month,
                            ROUND(SUM(february_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'March' as month,
                            ROUND(SUM(march_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'April' as month,
                            ROUND(SUM(april_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'May' as month,
                            ROUND(SUM(may_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'June' as month,
                            ROUND(SUM(june_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'July' as month,
                            ROUND(SUM(july_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'August' as month,
                            ROUND(SUM(august_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'September' as month,
                            ROUND(SUM(september_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'October' as month,
                            ROUND(SUM(october_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'November' as month,
                            ROUND(SUM(november_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'December' as month,
                            ROUND(SUM(december_electricity), 2) as electricity_used
                        FROM tb_electricity_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'month' => $row['month'],
                    'electricity_used' => $row['electricity_used']
                ];
            }
            break;
            
        case '7.3.2.2.1':
            // Total Number of Campus-Owned Vehicles
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total number of campus-owned vehicles' as description,
                            ROUND(SUM(total_vehicles), 0) as total_vehicles
                        FROM tb_campus_owned_vehicle_count 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Total number of campus-owned vehicles' as description,
                            ROUND(SUM(total_vehicles), 0) as total_vehicles
                        FROM tb_campus_owned_vehicle_count 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'total_vehicles' => $row['total_vehicles']
                ];
            }
            break;
            
        case '7.3.2.2.2':
            // Approved & Served Vehicle Requests
            if ($showAllCampuses) {
                $sql = "SELECT 
                            vehicle_category as vehicle_type,
                            vehicle_desc as vehicle_description,
                            SUM(january) as january,
                            SUM(february) as february,
                            SUM(march) as march,
                            SUM(april) as april,
                            SUM(may) as may,
                            SUM(june) as june,
                            SUM(july) as july,
                            SUM(august) as august,
                            SUM(september) as september,
                            SUM(october) as october,
                            SUM(november) as november,
                            SUM(december) as december
                        FROM tb_campus_owned_vehicle 
                        WHERE sdg_ID = 7 AND created_year = ?
                        GROUP BY vehicle_category, vehicle_desc 
                        ORDER BY vehicle_category, vehicle_desc";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            vehicle_category as vehicle_type,
                            vehicle_desc as vehicle_description,
                            SUM(january) as january,
                            SUM(february) as february,
                            SUM(march) as march,
                            SUM(april) as april,
                            SUM(may) as may,
                            SUM(june) as june,
                            SUM(july) as july,
                            SUM(august) as august,
                            SUM(september) as september,
                            SUM(october) as october,
                            SUM(november) as november,
                            SUM(december) as december
                        FROM tb_campus_owned_vehicle 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        GROUP BY vehicle_category, vehicle_desc 
                        ORDER BY vehicle_category, vehicle_desc";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'vehicle_type' => ucfirst($row['vehicle_type']),
                    'vehicle_description' => $row['vehicle_description'],
                    'january' => $row['january'],
                    'february' => $row['february'],
                    'march' => $row['march'],
                    'april' => $row['april'],
                    'may' => $row['may'],
                    'june' => $row['june'],
                    'july' => $row['july'],
                    'august' => $row['august'],
                    'september' => $row['september'],
                    'october' => $row['october'],
                    'november' => $row['november'],
                    'december' => $row['december']
                ];
            }
            break;
            
        case '7.3.2.2.3':
            // Fuel Consumption of Campus-Owned Vehicles
            if ($showAllCampuses) {
                $sql = "SELECT 
                            vehicle_category as vehicle_type,
                            vehicle_desc as vehicle_description,
                            SUM(january) as january,
                            SUM(february) as february,
                            SUM(march) as march,
                            SUM(april) as april,
                            SUM(may) as may,
                            SUM(june) as june,
                            SUM(july) as july,
                            SUM(august) as august,
                            SUM(september) as september,
                            SUM(october) as october,
                            SUM(november) as november,
                            SUM(december) as december
                        FROM tb_fuel_consumption 
                        WHERE sdg_ID = 7 AND created_year = ?
                        GROUP BY vehicle_category, vehicle_desc 
                        ORDER BY vehicle_category, vehicle_desc";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            vehicle_category as vehicle_type,
                            vehicle_desc as vehicle_description,
                            SUM(january) as january,
                            SUM(february) as february,
                            SUM(march) as march,
                            SUM(april) as april,
                            SUM(may) as may,
                            SUM(june) as june,
                            SUM(july) as july,
                            SUM(august) as august,
                            SUM(september) as september,
                            SUM(october) as october,
                            SUM(november) as november,
                            SUM(december) as december
                        FROM tb_fuel_consumption 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        GROUP BY vehicle_category, vehicle_desc 
                        ORDER BY vehicle_category, vehicle_desc";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'vehicle_type' => ucfirst($row['vehicle_type']),
                    'vehicle_description' => $row['vehicle_description'],
                    'january' => $row['january'],
                    'february' => $row['february'],
                    'march' => $row['march'],
                    'april' => $row['april'],
                    'may' => $row['may'],
                    'june' => $row['june'],
                    'july' => $row['july'],
                    'august' => $row['august'],
                    'september' => $row['september'],
                    'october' => $row['october'],
                    'november' => $row['november'],
                    'december' => $row['december']
                ];
            }
            break;
            
        case '7.3.2.2.4':
            // Fuel Energy Percentage
            if ($showAllCampuses) {
                // Calculate total energy consumption
                $sql_energy = "SELECT SUM(en_jan + en_feb + en_mar + en_apr + en_may + en_jun + en_jul + en_aug + en_sep + en_oct + en_nov + en_dec) as total_energy FROM tb_energy_used WHERE sdg_ID = 7 AND created_year = ?";
                $stmt_energy = $conn->prepare($sql_energy);
                $stmt_energy->bind_param("s", $year);
                $stmt_energy->execute();
                $result_energy = $stmt_energy->get_result();
                $total_energy_consumption = 0;
                if ($result_energy && $result_energy->num_rows > 0) {
                    $energy_row = $result_energy->fetch_assoc();
                    $total_energy_consumption = $energy_row['total_energy'] ?? 0;
                }
                $stmt_energy->close();
                
                // Calculate total fuel consumption
                $sql_fuel = "SELECT SUM(january + february + march + april + may + june + july + august + september + october + november + december) as total_fuel FROM tb_fuel_consumption WHERE sdg_ID = 7 AND created_year = ?";
                $stmt_fuel = $conn->prepare($sql_fuel);
                $stmt_fuel->bind_param("s", $year);
                $stmt_fuel->execute();
                $result_fuel = $stmt_fuel->get_result();
                $total_fuel_consumption = 0;
                if ($result_fuel && $result_fuel->num_rows > 0) {
                    $fuel_row = $result_fuel->fetch_assoc();
                    $total_fuel_consumption = $fuel_row['total_fuel'] ?? 0;
                }
                $stmt_fuel->close();
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                
                // Calculate total energy consumption
                $sql_energy = "SELECT SUM(en_jan + en_feb + en_mar + en_apr + en_may + en_jun + en_jul + en_aug + en_sep + en_oct + en_nov + en_dec) as total_energy FROM tb_energy_used WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                $stmt_energy = $conn->prepare($sql_energy);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt_energy->bind_param($types, ...$params);
                $stmt_energy->execute();
                $result_energy = $stmt_energy->get_result();
                $total_energy_consumption = 0;
                if ($result_energy && $result_energy->num_rows > 0) {
                    $energy_row = $result_energy->fetch_assoc();
                    $total_energy_consumption = $energy_row['total_energy'] ?? 0;
                }
                $stmt_energy->close();
                
                // Calculate total fuel consumption
                $sql_fuel = "SELECT SUM(january + february + march + april + may + june + july + august + september + october + november + december) as total_fuel FROM tb_fuel_consumption WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                $stmt_fuel = $conn->prepare($sql_fuel);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt_fuel->bind_param($types, ...$params);
                $stmt_fuel->execute();
                $result_fuel = $stmt_fuel->get_result();
                $total_fuel_consumption = 0;
                if ($result_fuel && $result_fuel->num_rows > 0) {
                    $fuel_row = $result_fuel->fetch_assoc();
                    $total_fuel_consumption = $fuel_row['total_fuel'] ?? 0;
                }
                $stmt_fuel->close();
            }
            
            // Calculate percentage
            $fuel_percentage = ($total_energy_consumption > 0) ? round(($total_fuel_consumption / $total_energy_consumption) * 100, 2) : 0;
            
            $data[] = [
                'description' => 'Percentage of the campus total energy consumption was used as fuel for campus-owned vehicles',
                'percentage' => $fuel_percentage
            ];
            break;
            
        case '7.3.2.2.5':
            // Total Number of Private Vehicles Entering Campus
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'January' as month,
                            SUM(january) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'February' as month,
                            SUM(february) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'March' as month,
                            SUM(march) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'April' as month,
                            SUM(april) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'May' as month,
                            SUM(may) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'June' as month,
                            SUM(june) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'July' as month,
                            SUM(july) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'August' as month,
                            SUM(august) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'September' as month,
                            SUM(september) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'October' as month,
                            SUM(october) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'November' as month,
                            SUM(november) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'December' as month,
                            SUM(december) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssssss", $year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'January' as month,
                            SUM(january) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'February' as month,
                            SUM(february) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'March' as month,
                            SUM(march) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'April' as month,
                            SUM(april) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'May' as month,
                            SUM(may) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'June' as month,
                            SUM(june) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'July' as month,
                            SUM(july) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'August' as month,
                            SUM(august) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'September' as month,
                            SUM(september) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'October' as month,
                            SUM(october) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'November' as month,
                            SUM(november) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'December' as month,
                            SUM(december) as private_vehicles_entering
                        FROM tb_private_vehicles 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'month' => $row['month'],
                    'private_vehicles_entering' => $row['private_vehicles_entering']
                ];
            }
            break;
            
        case '7.3.3.2':
            // Energy Source Contribution
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(energy_use_renew) as renewable_value,
                            SUM(energy_use_non_renew) as non_renewable_value
                        FROM tb_solar_energy_data 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(energy_use_renew) as renewable_value,
                            SUM(energy_use_non_renew) as non_renewable_value
                        FROM tb_solar_energy_data 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $renewable_value = $row['renewable_value'] ?? 0;
                $non_renewable_value = $row['non_renewable_value'] ?? 0;
                
                // Calculate percentages
                $total_energy = $renewable_value + $non_renewable_value;
                if ($total_energy > 0) {
                    $renewable_percentage = ($renewable_value / $total_energy) * 100;
                    $non_renewable_percentage = ($non_renewable_value / $total_energy) * 100;
                } else {
                    $renewable_percentage = 0;
                    $non_renewable_percentage = 0;
                }
                
                $data[] = [
                    'energy_source' => 'Percentage from Renewable Sources',
                    'percentage' => number_format($renewable_percentage, 2)
                ];
                $data[] = [
                    'energy_source' => 'Percentage from Non-Renewable Sources',
                    'percentage' => number_format($non_renewable_percentage, 2)
                ];
            }
            break;
            
            
        case '7.3.3.1.1':
            // Solar Energy Generation
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(january_solar_generation) as january,
                            SUM(february_solar_generation) as february,
                            SUM(march_solar_generation) as march,
                            SUM(april_solar_generation) as april,
                            SUM(may_solar_generation) as may,
                            SUM(june_solar_generation) as june,
                            SUM(july_solar_generation) as july,
                            SUM(august_solar_generation) as august,
                            SUM(september_solar_generation) as september,
                            SUM(october_solar_generation) as october,
                            SUM(november_solar_generation) as november,
                            SUM(december_solar_generation) as december
                        FROM tb_solar_energy_data 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(january_solar_generation) as january,
                            SUM(february_solar_generation) as february,
                            SUM(march_solar_generation) as march,
                            SUM(april_solar_generation) as april,
                            SUM(may_solar_generation) as may,
                            SUM(june_solar_generation) as june,
                            SUM(july_solar_generation) as july,
                            SUM(august_solar_generation) as august,
                            SUM(september_solar_generation) as september,
                            SUM(october_solar_generation) as october,
                            SUM(november_solar_generation) as november,
                            SUM(december_solar_generation) as december
                        FROM tb_solar_energy_data 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $months = [
                    'January' => $row['january'] ?? 0,
                    'February' => $row['february'] ?? 0,
                    'March' => $row['march'] ?? 0,
                    'April' => $row['april'] ?? 0,
                    'May' => $row['may'] ?? 0,
                    'June' => $row['june'] ?? 0,
                    'July' => $row['july'] ?? 0,
                    'August' => $row['august'] ?? 0,
                    'September' => $row['september'] ?? 0,
                    'October' => $row['october'] ?? 0,
                    'November' => $row['november'] ?? 0,
                    'December' => $row['december'] ?? 0
                ];
                
                foreach ($months as $month => $value) {
                    $data[] = [
                        'month' => $month,
                        'solar_energy_generated' => $value
                    ];
                }
            }
            break;
            
        case '7.3.3.1.2':
            // Solar Energy Usage
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(january_solar_usage) as january,
                            SUM(february_solar_usage) as february,
                            SUM(march_solar_usage) as march,
                            SUM(april_solar_usage) as april,
                            SUM(may_solar_usage) as may,
                            SUM(june_solar_usage) as june,
                            SUM(july_solar_usage) as july,
                            SUM(august_solar_usage) as august,
                            SUM(september_solar_usage) as september,
                            SUM(october_solar_usage) as october,
                            SUM(november_solar_usage) as november,
                            SUM(december_solar_usage) as december
                        FROM tb_solar_energy_data 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(january_solar_usage) as january,
                            SUM(february_solar_usage) as february,
                            SUM(march_solar_usage) as march,
                            SUM(april_solar_usage) as april,
                            SUM(may_solar_usage) as may,
                            SUM(june_solar_usage) as june,
                            SUM(july_solar_usage) as july,
                            SUM(august_solar_usage) as august,
                            SUM(september_solar_usage) as september,
                            SUM(october_solar_usage) as october,
                            SUM(november_solar_usage) as november,
                            SUM(december_solar_usage) as december
                        FROM tb_solar_energy_data 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $months = [
                    'January' => $row['january'] ?? 0,
                    'February' => $row['february'] ?? 0,
                    'March' => $row['march'] ?? 0,
                    'April' => $row['april'] ?? 0,
                    'May' => $row['may'] ?? 0,
                    'June' => $row['june'] ?? 0,
                    'July' => $row['july'] ?? 0,
                    'August' => $row['august'] ?? 0,
                    'September' => $row['september'] ?? 0,
                    'October' => $row['october'] ?? 0,
                    'November' => $row['november'] ?? 0,
                    'December' => $row['december'] ?? 0
                ];
                
                foreach ($months as $month => $value) {
                    $data[] = [
                        'month' => $month,
                        'solar_energy_used' => $value
                    ];
                }
            }
            break;
            
        case '7.4.1':
            // Local Community Outreach for Energy Efficiency
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '7.4.1' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '7.4.1' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'short_description' => $row['short_description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.4.2.1':
            // Campus Engagement Activities
            if ($showAllCampuses) {
                $sql = "SELECT 
                            COUNT(CASE WHEN engagement_activities = 'Yes' OR engagement_activities = 'yes' OR engagement_activities = 'YES' THEN 1 END) as yes_count,
                            COUNT(CASE WHEN engagement_activities = 'No' OR engagement_activities = 'no' OR engagement_activities = 'NO' THEN 1 END) as no_count
                        FROM tb_renewable_pledge 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            COUNT(CASE WHEN engagement_activities = 'Yes' OR engagement_activities = 'yes' OR engagement_activities = 'YES' THEN 1 END) as yes_count,
                            COUNT(CASE WHEN engagement_activities = 'No' OR engagement_activities = 'no' OR engagement_activities = 'NO' THEN 1 END) as no_count
                        FROM tb_renewable_pledge 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $yes_count = $row['yes_count'] ?? 0;
                $no_count = $row['no_count'] ?? 0;
                
                // Determine majority based on rules: majority wins, tie = Yes, but if 3 No and 2 Yes = No
                if ($yes_count > $no_count) {
                    $majority_response = "Yes";
                } elseif ($no_count > $yes_count) {
                    $majority_response = "No";
                } else {
                    // Tie case
                    if ($no_count == 3 && $yes_count == 2) {
                        $majority_response = "No";
                    } else {
                        $majority_response = "Yes";
                    }
                }
                
                $data[] = [
                    'description' => 'Does your campus promote this promise/agreement by gathering petitions, meetings, or events?',
                    'response' => $majority_response
                ];
            }
            break;
            
        case '7.4.2.2':
            // PPA Summary and Implementation
            // Add PPA Implemented details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title,
                            short_decsription,
                            total_cost,
                            fund_source
                        FROM tb_renewable_pledge_content 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title,
                            short_decsription,
                            total_cost,
                            fund_source
                        FROM tb_renewable_pledge_content 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['ppa_title'],
                    'short_description' => $row['short_decsription'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.4.3':
            // Energy Efficiency Services for Industry
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '7.4.3' AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '7.4.3' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'short_description' => $row['short_description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.4.4':
            // Policy Development for Clean Energy Technology
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_clean_tech_details 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_clean_tech_details 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'short_description' => $row['short_description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.4.5':
            // Assistance to Low-Carbon Innovation
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_lowcarb_inno_details 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_lowcarb_inno_details 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'short_description' => $row['short_description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '7.5.1':
            // Number of Students with Access to Electricity
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(total_students) as total_students
                        FROM tb_student_access_electricity 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(total_students) as total_students
                        FROM tb_student_access_electricity 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Total number of students with access to electricity',
                    'response' => $row['total_students']
                ];
            }
            break;
            
        case '7.5.1.1':
            // Number of Students with Access to Electricity
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(total_students) as total_students
                        FROM tb_student_access_electricity 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(total_students) as total_students
                        FROM tb_student_access_electricity 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Total number of students with access to electricity',
                    'response' => $row['total_students']
                ];
            }
            break;
            
        case '7.5.1.2':
            // Percentage of Students with Access to Electricity
            if ($showAllCampuses) {
                $sql = "SELECT 
                            AVG(percentage_access) as percentage_access
                        FROM tb_student_access_electricity 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            AVG(percentage_access) as percentage_access
                        FROM tb_student_access_electricity 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Percentage of student population with access to electricity',
                    'response' => number_format($row['percentage_access'], 2)
                ];
            }
            break;
            
        case '7.5.2':
            // Number of Employees with Access to Electricity
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(total_employees) as total_employees
                        FROM tb_employee_access_electricity 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(total_employees) as total_employees
                        FROM tb_employee_access_electricity 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Total number of employees with access to electricity',
                    'response' => $row['total_employees']
                ];
            }
            break;
            
        case '7.5.2.1':
            // Number of Employees with Access to Electricity
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(total_employees) as total_employees
                        FROM tb_employee_access_electricity 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(total_employees) as total_employees
                        FROM tb_employee_access_electricity 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Total number of employees with access to electricity',
                    'response' => $row['total_employees']
                ];
            }
            break;
            
        case '7.5.2.2':
            // Percentage of Employees with Access to Electricity
            if ($showAllCampuses) {
                $sql = "SELECT 
                            AVG(percentage_access) as percentage_access
                        FROM tb_employee_access_electricity 
                        WHERE sdg_ID = 7 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            AVG(percentage_access) as percentage_access
                        FROM tb_employee_access_electricity 
                        WHERE sdg_ID = 7 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Percentage of employee population with access to electricity',
                    'response' => number_format($row['percentage_access'], 2)
                ];
            }
            break;
            
        default:
            $data[] = ['Data' => 'No data available for this sub-indicator'];
            break;
    }
    
    return $data;
}

function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '7.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
        case '7.2.1':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.2.2':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.2.3':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.2.4.1':
            return ['Description', 'Consumption(kWh)'];
        case '7.2.4.2':
            return ['Description', 'Percentage(%)'];
        case '7.2.5':
            return ['Question', 'Answer'];
        case '7.2.6':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.3.1':
            return ['Metric', 'Value'];
        case '7.3.1.1':
            return ['Description', 'Average usage (kWh)'];
        case '7.3.1.2':
            return ['Month', 'Energy Used'];
        case '7.3.2':
            return ['Metric', 'Value'];
        case '7.3.2.1.2':
            return ['Description', 'Percentage (%)'];
        case '7.3.2.1.3':
            return ['Description', 'Population'];
        case '7.3.2.1.4':
            return ['Description', 'Consumption Per Capita'];
        case '7.3.2.1.5':
            return ['Month', 'Electricity Used (kWh)'];
        case '7.3.2.2.1':
            return ['Description', 'Total Vehicles'];
        case '7.3.2.2.2':
            return ['Vehicle Type', 'Vehicle Description', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        case '7.3.2.2.3':
            return ['Vehicle Type', 'Vehicle Description', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        case '7.3.2.2.4':
            return ['Description', 'Percentage (%)'];
        case '7.3.2.2.5':
            return ['Month', 'Private Vehicles Entering'];
        case '7.3.3.2':
            return ['Energy Source', 'Percentage'];
        case '7.3.3.1.1':
            return ['Month', 'Solar Energy Generated (kWh)'];
        case '7.3.3.1.2':
            return ['Month', 'Solar Energy Used (kWh)'];
        case '7.4.1':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.4.2.1':
            return ['Question', 'Answer'];
        case '7.4.2.2':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.4.3':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.4.4':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.4.5':
            return ['Title', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '7.5.1':
            return ['Description', 'Response'];
        case '7.5.1.1':
            return ['Description', 'Response'];
        case '7.5.1.2':
            return ['Description', 'Response'];
        case '7.5.2':
            return ['Description', 'Response'];
        case '7.5.2.1':
            return ['Description', 'Response'];
        case '7.5.2.2':
            return ['Description', 'Response'];
        default:
            return ['Data'];
    }
}

function getFilename($sub_indicator, $year, $campus) {
    // Handle the new 7.2.4 sub-indicators with descriptive names
    if ($sub_indicator === '7.2.4.1') {
        return "SDG7_7.2.4_EnergyConsumptionComparison_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.2.4.2') {
        return "SDG7_7.2.4_EnergyReductionPlan_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.2.5') {
        return "SDG7_7.2.5_EnergyWastedIdentification_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.1.1') {
        return "SDG7_7.3.1_TotalEnergyUsedSummary_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.1.2') {
        return "SDG7_7.3.1_MonthlyEnergyConsumption_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.1.1') {
        return "SDG7_7.3.2_7.3.2.1_ElectricityConsumptionSummary_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.1.2') {
        return "SDG7_7.3.2_7.3.2.1_ElectricityEnergyPercentage_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.1.3') {
        return "SDG7_7.3.2_7.3.2.1_CampusPopulation_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.1.4') {
        return "SDG7_7.3.2_7.3.2.1_ElectricityConsumptionPerCapita_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.1.5') {
        return "SDG7_7.3.2_7.3.2.1_MonthlyElectricityConsumption_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.2.1') {
        return "SDG7_7.3.2_7.3.2.2_TotalCampusOwnedVehicles_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.2.2') {
        return "SDG7_7.3.2_7.3.2.2_ApprovedServedVehicleRequests_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.2.3') {
        return "SDG7_7.3.2_7.3.2.2_FuelConsumptionCampusOwnedVehicles_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.2.4') {
        return "SDG7_7.3.2_7.3.2.2_FuelEnergyPercentage_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.2.2.5') {
        return "SDG7_7.3.2_7.3.2.2_PrivateVehiclesEnteringCampus_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.3.1.1') {
        return "SDG7_7.3.3_SolarEnergyGenerationData_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.3.1.2') {
        return "SDG7_7.3.3_SolarEnergyUsageData_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.3.3.2') {
        return "SDG7_7.3.3_EnergySourceContribution_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.4.2.1') {
        return "SDG7_7.4.2_CampusEngagementActivities_{$year}_{$campus}";
    } elseif ($sub_indicator === '7.4.2.2') {
        return "SDG7_7.4.2_PPASummaryAndImplementation_{$year}_{$campus}";
    } else {
    return "SDG7_{$sub_indicator}_{$year}_{$campus}";
    }
}

function exportCSV($data, $headers, $filename) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
}

function exportExcel($data, $headers, $filename) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    
    echo '<table border="1">';
    
    // Write headers
    echo '<tr>';
    foreach ($headers as $header) {
        echo '<th style="background-color: #f0f0f0; font-weight: bold;">' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>';
    
    // Write data
    foreach ($data as $row) {
        $isTotalRow = false;
        if (isset($row['month']) && $row['month'] === 'Total') {
            $isTotalRow = true;
        }
        
        echo '<tr>';
        foreach ($row as $cell) {
            $style = $isTotalRow ? 'font-weight: bold;' : '';
            echo '<td style="' . $style . '">' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
}
?>
