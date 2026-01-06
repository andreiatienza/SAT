<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once '../../../process/server/conn.php';

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? '';

// Store globally for use in functions
$GLOBALS['selectedCampus'] = $campus;

// Function to get campus condition for SQL queries
function getCampusCondition($campus, $tableAlias = '') {
    global $conn;
    $campusColumn = $tableAlias ? "$tableAlias.campus" : "campus";
    
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        return "$campusColumn IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')";
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        return "$campusColumn IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')";
    } elseif ($campus === 'CSD') {
        return "1=1"; // No campus filter for CSD (all campuses)
    } else {
        return "$campusColumn = '" . mysqli_real_escape_string($conn, $campus) . "'";
    }
}

// Function to get sub-indicator data based on the sub-indicator
function getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $isNumeric = false) {
    global $selectedCampus;
    $campus = $selectedCampus;
    
    switch ($sub_indicator) {
        case '6.1.1':
            // Research on Clean Water and Sanitation
            $campusCondition = getCampusCondition($campus, 'rc');
            
            $sql = "SELECT 
                        r.title_of_research,
                        r.author,
                        r.year_of_publication,
                        r.total_citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND rc.created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['title_of_research'] ?? '',
                    $row['author'] ?? '',
                    $row['year_of_publication'] ?? '',
                    $row['total_citations'] ?? 0
                ];
            }
            
            return $data;
            
        case '6.2.1.1.1':
            // Campus Population
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);

            $sql = "SELECT 
                        SUM(campus_population) AS campus_population
                    FROM tb_water_consumption_tracking
                    WHERE sdg_ID = 6 AND $campusCondition";

            $params = [];
            $types = "";

            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }

            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();

            $data = [];
            if ($row = $result->fetch_assoc()) {
                $data[] = ['Total Campus Population (students + employees)', (int)($row['campus_population'] ?? 0)];
            }

            return $data;
            
        case '6.2.1.1.2':
            // Annual Water Consumption Total - Annual totals + population
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        SUM(january_water + february_water + march_water + april_water + may_water + june_water +
                            july_water + august_water + september_water + october_water + november_water + december_water) AS annual_total_water,
                        SUM(january_drinking + february_drinking + march_drinking + april_drinking + may_drinking + june_drinking +
                            july_drinking + august_drinking + september_drinking + october_drinking + november_drinking + december_drinking) AS annual_total_drinking,
                        SUM(campus_population) AS campus_population
                    FROM tb_water_consumption_tracking
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $data[] = ['Water Consumption', 'Cubic meters', $row['annual_total_water'] ?? 0];
                $data[] = ['Drinking Water Consumption', 'Liters', $row['annual_total_drinking'] ?? 0];
                $data[] = ['Campus Population', 'People', $row['campus_population'] ?? 0];
            }
            
            return $data;
            
        case '6.2.1.2.1':
            // Monthly Water Consumption - Water only with total
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        SUM(january_water) AS january_water, SUM(february_water) AS february_water, SUM(march_water) AS march_water,
                        SUM(april_water) AS april_water, SUM(may_water) AS may_water, SUM(june_water) AS june_water,
                        SUM(july_water) AS july_water, SUM(august_water) AS august_water, SUM(september_water) AS september_water,
                        SUM(october_water) AS october_water, SUM(november_water) AS november_water, SUM(december_water) AS december_water
                    FROM tb_water_consumption_tracking
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $months = ['January', 'February', 'March', 'April', 'May', 'June', 
                          'July', 'August', 'September', 'October', 'November', 'December'];
                
                $waterCols = ['january_water', 'february_water', 'march_water', 'april_water', 'may_water', 'june_water',
                             'july_water', 'august_water', 'september_water', 'october_water', 'november_water', 'december_water'];
                
                $totalWater = 0;
                for ($i = 0; $i < 12; $i++) {
                    $waterValue = floatval($row[$waterCols[$i]] ?? 0);
                    $data[] = [$months[$i], $waterValue];
                    $totalWater += $waterValue;
                }
            }
            
            return $data;
            
        case '6.2.1.2.2':
            // Monthly Drinking Water Consumption - Drinking water only with total
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        SUM(january_drinking) AS january_drinking, SUM(february_drinking) AS february_drinking, SUM(march_drinking) AS march_drinking,
                        SUM(april_drinking) AS april_drinking, SUM(may_drinking) AS may_drinking, SUM(june_drinking) AS june_drinking,
                        SUM(july_drinking) AS july_drinking, SUM(august_drinking) AS august_drinking, SUM(september_drinking) AS september_drinking,
                        SUM(october_drinking) AS october_drinking, SUM(november_drinking) AS november_drinking, SUM(december_drinking) AS december_drinking
                    FROM tb_water_consumption_tracking
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $months = ['January', 'February', 'March', 'April', 'May', 'June', 
                          'July', 'August', 'September', 'October', 'November', 'December'];
                
                $drinkingCols = ['january_drinking', 'february_drinking', 'march_drinking', 'april_drinking', 'may_drinking', 'june_drinking',
                                'july_drinking', 'august_drinking', 'september_drinking', 'october_drinking', 'november_drinking', 'december_drinking'];
                
                $totalDrinking = 0;
                for ($i = 0; $i < 12; $i++) {
                    $drinkingValue = floatval($row[$drinkingCols[$i]] ?? 0);
                    $data[] = [$months[$i], $drinkingValue];
                    $totalDrinking += $drinkingValue;
                }
            }
            
            return $data;
            
        case '6.2.2':
            // Water Consumption Per Capita - matches exact table structure
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        SUM(water_consumpt_capita_month) AS water_consumpt_capita_month,
                        SUM(water_consumpt_capita_annum) AS water_consumpt_capita_annum,
                        SUM(water_consumpt_capita_day) AS water_consumpt_capita_day
                    FROM tb_water_consumption_capita
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $data[] = ['Water consumption per capita (month)', $row['water_consumpt_capita_month'] ?? 0];
                $data[] = ['Water consumption per capita (annum)', $row['water_consumpt_capita_annum'] ?? 0];
                $data[] = ['Water consumption per capita (day)', $row['water_consumpt_capita_day'] ?? 0];
            }
            
            return $data;
            
        case '6.3.1.1':
            // Wastewater/Sewage Treatment Plant - Yes/No
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);

            $sql = "SELECT CASE WHEN SUM(wastewater_treatment_plant) > 0 THEN 'Yes' ELSE 'No' END AS has_plant
                    FROM tb_wastewater_treatment
                    WHERE sdg_ID = 6 AND $campusCondition";

            $params = [];
            $types = "";

            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }

            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();

            $data = [];
            if ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Does your campus have a wastewater/sewage treatment plant?',
                    $row['has_plant'] ?? 'No'
                ];
            }

            return $data;

        case '6.3.1.2':
            // Monthly Volume of Treated Wastewater
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        SUM(january_treated_wastewater) AS january_treated_wastewater,
                        SUM(february_treated_wastewater) AS february_treated_wastewater,
                        SUM(march_treated_wastewater) AS march_treated_wastewater,
                        SUM(april_treated_wastewater) AS april_treated_wastewater,
                        SUM(may_treated_wastewater) AS may_treated_wastewater,
                        SUM(june_treated_wastewater) AS june_treated_wastewater,
                        SUM(july_treated_wastewater) AS july_treated_wastewater,
                        SUM(august_treated_wastewater) AS august_treated_wastewater,
                        SUM(september_treated_wastewater) AS september_treated_wastewater,
                        SUM(october_treated_wastewater) AS october_treated_wastewater,
                        SUM(november_treated_wastewater) AS november_treated_wastewater,
                        SUM(december_treated_wastewater) AS december_treated_wastewater
                    FROM tb_wastewater_treatment
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $months = ['January', 'February', 'March', 'April', 'May', 'June', 
                          'July', 'August', 'September', 'October', 'November', 'December'];
                
                $wasteColumns = ['january_treated_wastewater', 'february_treated_wastewater', 'march_treated_wastewater',
                                'april_treated_wastewater', 'may_treated_wastewater', 'june_treated_wastewater',
                                'july_treated_wastewater', 'august_treated_wastewater', 'september_treated_wastewater',
                                'october_treated_wastewater', 'november_treated_wastewater', 'december_treated_wastewater'];
                
                $total = 0;
                for ($i = 0; $i < 12; $i++) {
                    $value = floatval($row[$wasteColumns[$i]] ?? 0);
                    $data[] = [$months[$i], $value];
                    $total += $value;
                }
                // Per request, do not include Monthly Average or Annual Total rows in export
            }
            
            return $data;
            
        case '6.3.2':
            // Preventing Water System Pollution - Process details only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT processes, short_description, total_cost, fund_source
                    FROM tb_prevent_water_pollution_process 
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['processes'] ?? '',
                    $row['short_description'] ?? '',
                    $row['total_cost'] ?? '',
                    $row['fund_source'] ?? ''
                ];
            }
            
            return $data;
            
        case '6.3.3':
            // Free Drinking Water Provided
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT SUM(total_drinking_water_fountains) AS total_drinking_water_fountains
                    FROM tb_free_drinking_water
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $data[] = ['Total number of drinking water fountains, bottle refilling stations, and water dispensers on campus', $row['total_drinking_water_fountains'] ?? 0];
            }
            
            return $data;
            
        case '6.3.4':
            // Water-Conscious Building Standards - PPA details only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT title, short_description, total_cost, fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '6.3.4' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['title'] ?? '',
                    $row['short_description'] ?? '',
                    $row['total_cost'] ?? '',
                    $row['fund_source'] ?? ''
                ];
            }
            
            return $data;
            
        case '6.3.5.1':
            // Tree Data
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT SUM(total_trees_campus) AS total_trees_campus, 
                           SUM(total_native_trees_campus) AS total_native_trees_campus
                    FROM tb_water_conscious_planting 
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $data[] = ['Total number of trees in the campus', $row['total_trees_campus'] ?? 0];
                $data[] = ['Total number of native trees in the campus', $row['total_native_trees_campus'] ?? 0];
            }
            
            return $data;
            
        case '6.3.5.2':
            // Plant Data
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT SUM(total_plants_campus) AS total_plants_campus, 
                           SUM(total_native_plants_campus) AS total_native_plants_campus
                    FROM tb_plants_campus 
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $data[] = ['Total number of plants in the campus', $row['total_plants_campus'] ?? 0];
                $data[] = ['Total number of native plants in the campus', $row['total_native_plants_campus'] ?? 0];
            }
            
            return $data;
            
        case '6.3.5.3':
            // Native Species Proportion
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Get trees proportion
            $sql1 = "SELECT AVG(proportion_native_trees_campus) AS proportion_native_trees_campus
                     FROM tb_water_conscious_planting 
                     WHERE sdg_ID = 6 AND $campusCondition";
            
            // Get plants proportion  
            $sql2 = "SELECT AVG(proportion_native_plants_campus) AS proportion_native_plants_campus
                     FROM tb_plants_campus 
                     WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql1 .= " AND created_year = ?";
                $sql2 .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            // Execute first query for trees
            $stmt1 = $conn->prepare($sql1);
            if (!empty($params)) {
                $stmt1->bind_param($types, ...$params);
            }
            $stmt1->execute();
            $result1 = $stmt1->get_result();
            $treesData = $result1->fetch_assoc();
            
            // Execute second query for plants
            $stmt2 = $conn->prepare($sql2);
            if (!empty($params)) {
                $stmt2->bind_param($types, ...$params);
            }
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            $plantsData = $result2->fetch_assoc();
            
            $data = [];
            $data[] = ['Proportion of native trees in the campus', $treesData['proportion_native_trees_campus'] ?? 0];
            $data[] = ['Proportion of native plants in the campus', $plantsData['proportion_native_plants_campus'] ?? 0];
            
            return $data;
            
        case '6.3.5.4':
            // Campus Soil Conservation Practices - PPA details only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Get soil conservation PPA details only
            $sql = "SELECT title_ppa, short_description, total_cost, fund_source
                    FROM tb_ppas_campus_soil_conservation 
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            
            // Campus Soil Conservation Practices section only
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['title_ppa'] ?? '',
                    $row['short_description'] ?? '',
                    $row['total_cost'] ?? '',
                    $row['fund_source'] ?? ''
                ];
            }
            
            return $data;
            
        case '6.4.1':
            // Water Reuse Policy - Summary only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT SUM(total_water_reuse_policies) AS total_water_reuse_policies
                    FROM tb_water_reuse_policy
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $data[] = ['Total number of water reuse policy', $row['total_water_reuse_policies'] ?? 0];
            }
            
            return $data;
            
            
        case '6.4.2.2':
            // Monthly Volume of Treated Wastewater Reused
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT SUM(jan_wastewater) AS jan_wastewater, SUM(feb_wastewater) AS feb_wastewater,
                           SUM(mar_wastewater) AS mar_wastewater, SUM(apr_wastewater) AS apr_wastewater,
                           SUM(may_wastewater) AS may_wastewater, SUM(jun_wastewater) AS jun_wastewater,
                           SUM(jul_wastewater) AS jul_wastewater, SUM(aug_wastewater) AS aug_wastewater,
                           SUM(sep_wastewater) AS sep_wastewater, SUM(oct_wastewater) AS oct_wastewater,
                           SUM(nov_wastewater) AS nov_wastewater, SUM(dec_wastewater) AS dec_wastewater
                    FROM tb_treated_wastewater
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            if ($row = $result->fetch_assoc()) {
                $months = ['January', 'February', 'March', 'April', 'May', 'June', 
                          'July', 'August', 'September', 'October', 'November', 'December'];
                
                $wasteColumns = ['jan_wastewater', 'feb_wastewater', 'mar_wastewater', 'apr_wastewater',
                                'may_wastewater', 'jun_wastewater', 'jul_wastewater', 'aug_wastewater',
                                'sep_wastewater', 'oct_wastewater', 'nov_wastewater', 'dec_wastewater'];
                
                $total = 0;
                for ($i = 0; $i < 12; $i++) {
                    $value = floatval($row[$wasteColumns[$i]] ?? 0);
                    $data[] = [$months[$i], $value];
                    $total += $value;
                }
                // Per request, do not include Total row in export
            }
            
            return $data;
            
        case '6.5.1':
            // Water Management Educational Opportunities - PPA details only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT title, short_description, total_cost, fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '6.5.1' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['title'] ?? '',
                    $row['short_description'] ?? '',
                    $row['total_cost'] ?? '',
                    $row['fund_source'] ?? ''
                ];
            }
            
            return $data;
            
        case '6.5.2':
            // Promoting Conscious Water Usage - PPA details only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT title, short_description, total_cost, fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '6.5.2' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['title'] ?? '',
                    $row['short_description'] ?? '',
                    $row['total_cost'] ?? '',
                    $row['fund_source'] ?? ''
                ];
            }
            
            return $data;
            
        case '6.5.3':
            // Off-Campus Water Conservation Support - PPA details only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT title, short_description, total_cost, fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '6.5.3' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['title'] ?? '',
                    $row['short_description'] ?? '',
                    $row['total_cost'] ?? '',
                    $row['fund_source'] ?? ''
                ];
            }
            
            return $data;
            
        case '6.5.4':
            // Sustainable Water Extraction on Campus - PPA details only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT title, description, total_cost, fund_source
                    FROM tb_water_content
                    WHERE sdg_ID = 6 AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['title'] ?? '',
                    $row['description'] ?? '',
                    $row['total_cost'] ?? '',
                    $row['fund_source'] ?? ''
                ];
            }
            
            return $data;
            
        case '6.5.5':
            // Cooperation on Water Security - PPA details only
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT title, short_description, total_cost, fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '6.5.5' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
                $params[] = $year;
                $types .= "i";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['title'] ?? '',
                    $row['short_description'] ?? '',
                    $row['total_cost'] ?? '',
                    $row['fund_source'] ?? ''
                ];
            }
            
            return $data;

        // Add more cases for other sub-indicators
        default:
            return [['No data available for this sub-indicator']];
    }
}

// Function to get headers for each sub-indicator
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '6.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
        case '6.2.1.1.1':
            return ['Description', 'Population'];
        case '6.2.1.2.1':
            return ['Month', 'Water (m3)'];
        case '6.2.1.2.2':
            return ['Month', 'Drinking Water (L)'];
        case '6.2.2':
            return ['Metric', 'Value (in liters)'];
        case '6.3.1.1':
            return ['Question', 'Answer'];
        case '6.3.1.2':
            return ['Month', 'Volume (m3)'];
        case '6.3.2':
            return ['Process Name', 'Description', 'Total Cost', 'Fund Source'];
        case '6.3.3':
            return ['Facility Type', 'Quantity'];
        case '6.3.4':
            return ['Process', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '6.3.5.1':
            return ['Description', 'Value'];
        case '6.3.5.2':
            return ['Description', 'Value'];
        case '6.3.5.3':
            return ['Description', 'Percentage (%)'];
        case '6.3.5.4':
            return ['Process', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '6.4.1':
            return ['Description', 'Value'];
        case '6.4.2.2':
            return ['Month', 'Volume (m3)'];
        case '6.5.1':
            return ['Process', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '6.5.2':
            return ['Process', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '6.5.3':
            return ['Process', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '6.5.4':
            return ['Process', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '6.5.5':
            return ['Process', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        default:
            return ['Data'];
    }
}

// Function to get filename for each sub-indicator
function getFilename($sub_indicator, $year, $campus) {
    $campusName = str_replace('_', ' ', $campus);
    
    // Custom filenames for specific sub-indicators
    switch ($sub_indicator) {
        case '6.2.1.1.1':
            return "sdg6_6.2.1_Campus Population_{$year}_{$campusName}";
        case '6.2.1.1.2':
            return "sdg6_6.2.1_Annual Water Consumption Total_{$year}_{$campusName}";
        case '6.2.1.2.1':
            return "sdg6_6.2.1_Monthly Water Consumption_{$year}_{$campusName}";
        case '6.2.1.2.2':
            return "sdg6_6.2.1_Monthly Drinking Water Consumption_{$year}_{$campusName}";
        case '6.3.1.1':
            return "sdg6_6.3.1_Wastewater Sewage Treatment Plant_{$year}_{$campusName}";
        case '6.3.1.2':
            return "sdg6_6.3.1_Monthly Volume of Treated Wastewater_{$year}_{$campusName}";
        case '6.3.5.1':
            return "sdg6_6.3.5_Tree Data_{$year}_{$campusName}";
        case '6.3.5.2':
            return "sdg6_6.3.5_Plant Data_{$year}_{$campusName}";
        case '6.3.5.3':
            return "sdg6_6.3.5_Native Species Proportion_{$year}_{$campusName}";
        case '6.3.5.4':
            return "sdg6_6.3.5_Irrigation & Conservation_{$year}_{$campusName}";
        case '6.4.2.2':
            return "sdg6_6.4.2_Monthly Volume of Treated Wastewater Reused_{$year}_{$campusName}";
        default:
            return "sdg6_{$sub_indicator}_{$year}_{$campusName}";
    }
}

// Get the data
$data = getSubIndicatorData($conn, $sub_indicator, $year, [], false);
$headers = getHeaders($sub_indicator);
$filename = getFilename($sub_indicator, $year, $campus);
if ($campus === 'CSD') {
    $filename = preg_replace('/_' . preg_quote(str_replace('_', ' ', $campus), '/') . '$/', '_ALL CAMPUSES', $filename);
}

if (empty($data) || (count($data) == 1 && count($data[0]) == 1 && $data[0][0] === 'No data available for this sub-indicator')) {
    die('No data available for export.');
}

// Export based on format
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
} else {
    // Excel export
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    
    echo '<table border="1">';
    
    // Write headers
    echo '<tr>';
    foreach ($headers as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>';
    
    // Write data
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
}

$conn->close();
?>
