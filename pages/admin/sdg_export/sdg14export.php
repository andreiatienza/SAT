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
    $sdgName = 'Life Below Water';
    $subIndicatorNames = [
        '14.1.1' => 'Research on Life Below Water',
        '14.2.1' => 'Fresh-water Ecosystems (Community Outreach)',
        '14.2.2' => 'Sustainable Fisheries (Community Outreach)',
        '14.2.3' => 'Overfishing (Community Outreach)',
        '14.3.1' => 'Conservation and Sustainable Utilization of the Oceans (Events)',
        '14.3.2' => 'Food from Aquatic Ecosystems (Policy)',
        '14.3.3' => 'Maintain Ecosystems and Their Biodiversity (Direct Work)',
        '14.3.4' => 'Technologies Towards Aquatic Ecosystem Damage Prevention (Direct Work)',
        '14.4.1' => 'Water Discharge Guidelines and Standards',
        '14.4.2' => 'Action Plan to Reduce Plastic Waste',
        '14.4.3' => 'Reducing Marine Pollution (Policy)',
        '14.5.1' => 'Minimizing Alteration of Aquatic Ecosystems (Plan)',
        '14.5.2' => 'Monitoring the Health of Aquatic Ecosystems',
        '14.5.3' => 'Programs Towards Good Aquatic Stewardship Practices',
        '14.5.4' => 'Collaboration for Shared Aquatic Ecosystems',
        '14.5.5' => 'Watershed Management Strategy'
    ];
    
    return 'SDG 14: ' . $sdgName . ' ' . $sub_indicator . ' - ' . ($subIndicatorNames[$sub_indicator] ?? $sub_indicator);
}

// Function to get data for specific sub-indicator
function getSubIndicatorData($conn, $sub_indicator, $year, $campus, $sessionCampus) {
    $data = [];
    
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
        if (!empty($params)) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
            $stmt->execute();
        return $stmt->get_result();
    };
            
    switch ($sub_indicator) {
        case '14.1.1':
            // Detailed research data
            $campusWhere = $createCampusWhere($campusFilter, 'rc');
            $sql2 = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication,
                        r.total_citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 14 AND {$campusWhere} AND rc.created_year = ? 
                    AND rc.research_on_life_below_water > 0";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'Research: ' . $row2['title'],
                    'value' => $row2['total_citations'],
                    'details' => 'Author: ' . $row2['author'] . ', Year: ' . $row2['year_of_publication'],
                    'fund_source' => ''
                ];
            }
            break;
            
        case '14.2.1':
            // PPA Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '14.2.1'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.2.2':
            // PPA Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '14.2.2'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.2.3':
            // PPA Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '14.2.3'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.3.1':
            // PPA Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '14.3.1'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.3.2':
            // PPA Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql3 = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_aquafood_policy_content
                    WHERE sdg_ID = 14 AND {$campusWhere} AND created_year = ?";
            
            $stmt3 = $conn->prepare($sql3);
            $params = array_merge($campusFilter, [$year]);
            $types = str_repeat('s', count($params));
            $stmt3->bind_param($types, ...$params);
            $stmt3->execute();
            $result3 = $stmt3->get_result();
            
            while ($row3 = $result3->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row3['title'],
                    'value' => $row3['cost'],
                    'details' => $row3['description'],
                    'fund_source' => $row3['fund_source']
                ];
            }
            break;
            
        case '14.3.3':
            // PPA Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '14.3.3'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.3.4':
            // PPA Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        title_ppa as title,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_mini_damage_content
                    WHERE sdg_ID = 14 AND {$campusWhere} AND created_year = ?";
            
            $stmt2 = $conn->prepare($sql2);
            $params = array_merge($campusFilter, [$year]);
            $types = str_repeat('s', count($params));
            $stmt2->bind_param($types, ...$params);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.4.1':
        case '14.4.1-main':
            // Main question only (2-column export) with majority voting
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

            $yesCount = 0; $noCount = 0;
            $campusWhere = $createCampusWhere($campusFilter, 'wd');
            $sql = "SELECT wd.has_quality FROM tb_water_discharge wd WHERE wd.sdg_ID = 14 AND {$campusWhere}";
            if (!empty($year)) {
                $sql .= " AND wd.created_year = ?";
            }
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            while ($row = $result->fetch_assoc()) {
                $val = strtoupper(trim((string)$row['has_quality']));
                if ($val === 'YES') { $yesCount++; }
                elseif ($val === 'NO') { $noCount++; }
            }
            $status = ($yesCount + $noCount) === 0 ? 'N/A' : ($yesCount >= $noCount ? 'Yes' : 'No');

            $data[] = [
                'description' => 'Does your campus have water quality standards and guidelines for water discharges?',
                'value' => $status
            ];
            break;

        case '14.4.1-ppas':
            // PPA details only (remove total row)
            $campusWhereDetails = $createCampusWhere($campusFilter);
            $sql3 = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_water_discharge_content
                    WHERE sdg_ID = 14 AND {$campusWhereDetails} AND created_year = ?";
            $result3 = $executeQuery($conn, $sql3, [$year]);
            while ($row3 = $result3->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row3['title'],
                    'value' => $row3['cost'],
                    'details' => $row3['description'],
                    'fund_source' => $row3['fund_source']
                ];
            }
            break;
            
        case '14.4.2':
        case '14.4.2-main':
            // Main question (2-column) with majority voting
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
            $campusWhere = $createCampusWhere($campusFilter, 'pw');
            $sql = "SELECT pw.has_action FROM tb_plastic_waste pw WHERE pw.sdg_ID = 14 AND {$campusWhere}";
            if (!empty($year)) { $sql .= " AND pw.created_year = ?"; }
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            $yes = 0; $no = 0;
            while ($row = $result->fetch_assoc()) {
                $v = strtoupper(trim((string)$row['has_action']));
                if ($v === 'YES') $yes++; elseif ($v === 'NO') $no++;
            }
            $status = ($yes + $no) === 0 ? 'N/A' : ($yes >= $no ? 'Yes' : 'No');
            $data[] = [
                'description' => 'Does your campus have a plastic waste reduction policy?',
                'value' => $status
            ];
            break;

        case '14.4.2-ppas':
            // Total and PPA details
            $campusWhere = $createCampusWhere($campusFilter = ($campus==='CSD'?[]:($campus==='PABLO_BORBON_CAMPUSES'?['PABLO BORBON','LEMERY','ROSARIO','SAN JUAN']:($campus==='ALANGILAN_CAMPUSES'?['ALANGILAN','LOBO','MABINI','BALAYAN']:[$campus]))), 'pw');
            $sql = "SELECT SUM(pw.total_pps) AS total_pps FROM tb_plastic_waste pw WHERE pw.sdg_ID = 14 AND {$campusWhere}";
            if (!empty($year)) { $sql .= " AND pw.created_year = ?"; }
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            $total = 0; if ($row = $result->fetch_assoc()) { $total = (int)($row['total_pps'] ?? 0); }
            $data[] = ['description' => 'Total number of PPAs implemented in accordance to the policy', 'value' => (string)$total];

            // PPA details
            $campusWhereDetails = $createCampusWhere($campusFilter);
            $sql2 = "SELECT ppa_title AS title, short_decsription AS description, total_cost AS cost, fund_source FROM tb_plastic_waste_content WHERE sdg_ID = 14 AND {$campusWhereDetails} AND created_year = ?";
            $result2 = $executeQuery($conn, $sql2, [$year]);
            while ($r = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $r['title'],
                    'value' => $r['cost'],
                    'details' => $r['description'],
                    'fund_source' => $r['fund_source']
                ];
            }
            break;
            
        case '14.4.3':
        case '14.4.3-main':
            // Main question (2-column) with majority voting similar to 14.4.1/14.4.2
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
            $campusWhere = $createCampusWhere($campusFilter, 'mp');
            $sql = "SELECT mp.marine_policy FROM tb_marine_pollution mp WHERE mp.sdg_ID = 14 AND {$campusWhere}";
            if (!empty($year)) { $sql .= " AND mp.created_year = ?"; }
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            $yes = 0; $no = 0;
            while ($row = $result->fetch_assoc()) {
                $v = strtoupper(trim((string)$row['marine_policy']));
                if ($v === 'YES') $yes++; elseif ($v === 'NO') $no++;
            }
            $status = ($yes + $no) === 0 ? 'N/A' : ($yes >= $no ? 'Yes' : 'No');
            $data[] = [
                'description' => 'Does your campus have a policy on reducing marine pollution from land-based activities?',
                'value' => $status
            ];
            break;

        case '14.4.3-ppas':
            // PPA details only (total row removed to match 14.4.1 behavior)
            $campusWhereDetails = $createCampusWhere($campusFilter = ($campus==='CSD'?[]:($campus==='PABLO_BORBON_CAMPUSES'?['PABLO BORBON','LEMERY','ROSARIO','SAN JUAN']:($campus==='ALANGILAN_CAMPUSES'?['ALANGILAN','LOBO','MABINI','BALAYAN']:[$campus]))));
            $sql2 = "SELECT ppa_title AS title, short_decsription AS description, total_cost AS cost, fund_source FROM tb_marine_pollution_content WHERE sdg_ID = 14 AND {$campusWhereDetails} AND created_year = ?";
            $result2 = $executeQuery($conn, $sql2, [$year]);
            while ($r = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $r['title'],
                    'value' => $r['cost'],
                    'details' => $r['description'],
                    'fund_source' => $r['fund_source']
                ];
            }
            break;
            
        case '14.5.1':
            // Majority voting for Minimizing Alteration of Aquatic Ecosystems (Plan)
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
            $campusWhere = $createCampusWhere($campusFilter, 'aa');
            $sql = "SELECT aa.alteration_plan FROM tb_alt_aquatic aa WHERE aa.sdg_ID = 14 AND {$campusWhere}";
            if (!empty($year)) { $sql .= " AND aa.created_year = ?"; }
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            $yes = 0; $no = 0;
            while ($row = $result->fetch_assoc()) {
                $v = strtoupper(trim((string)$row['alteration_plan']));
                if ($v === 'YES') $yes++; elseif ($v === 'NO') $no++;
            }
            $status = ($yes + $no) === 0 ? 'N/A' : ($yes >= $no ? 'Yes' : 'No');
            $data[] = [
                'description' => 'Plan: Does your campus have a plan to minimize physical, chemical and biological alterations of related aquatic ecosystems?',
                'value' => $status,
                'details' => '',
                'fund_source' => ''
            ];
            break;
            
        case '14.5.2':
            // PPA Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '14.5.2'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.5.3':
            // Program Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        project as title,
                        short_decsription as description,
                        tol_male,
                        tol_female,
                        total_cost as cost,
                        fund_source
                    FROM tb_aquatic_prog_content
                    WHERE sdg_ID = 14 AND {$campusWhere} AND created_year = ?";
            
            $stmt2 = $conn->prepare($sql2);
            $params = array_merge($campusFilter, [$year]);
            $types = str_repeat('s', count($params));
            $stmt2->bind_param($types, ...$params);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'Program: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'male_enrollees' => $row2['tol_male'],
                    'female_enrollees' => $row2['tol_female'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.5.4':
            // Collaboration Details
            $campusWhere = $createCampusWhere($campusFilter);
            $sql2 = "SELECT 
                        title_collab as title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_aquatic_eco_content
                    WHERE sdg_ID = 14 AND {$campusWhere} AND created_year = ?";
            
            $stmt2 = $conn->prepare($sql2);
            $params = array_merge($campusFilter, [$year]);
            $types = str_repeat('s', count($params));
            $stmt2->bind_param($types, ...$params);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'Collaboration: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '14.5.5':
            // Backward-compat: treat as main
        case '14.5.5-main':
            // Main question (2-column) using majority voting
            // Reuse the majority function defined in the report backend by duplicating concise logic here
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
            $sql = "SELECT aquatic_diversity FROM tb_water_manage WHERE sdg_ID = 14";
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
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();

            $yesCount = 0;
            $noCount = 0;
            while ($row = $result->fetch_assoc()) {
                $val = strtoupper(trim((string)$row['aquatic_diversity']));
                if ($val === 'YES') { $yesCount++; }
                elseif ($val === 'NO') { $noCount++; }
            }
            $stmt->close();

            if ($yesCount + $noCount === 0) {
                $value = 'N/A';
            } else {
                $value = ($yesCount >= $noCount) ? 'Yes' : 'No';
            }
            $data[] = [
                'description' => 'Does your campus have a watershed management strategy based on location-specific diversity of aquatic species?',
                'value' => $value,
                'details' => '',
                'fund_source' => ''
            ];
            break;

        case '14.5.5-strategies':
            // Total number of strategies (2-column)
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT total_strat FROM tb_water_manage WHERE sdg_ID = 14 AND {$campusWhere} AND created_year = ?";
            $stmt = $conn->prepare($sql);
            $params = array_merge($campusFilter, [$year]);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $totalStrats = 0;
            while ($row = $result->fetch_assoc()) {
                $totalStrats += (int)($row['total_strat'] ?? 0);
            }
            $data[] = [
                'description' => 'Total number of strategies',
                'value' => (string)$totalStrats,
                'details' => '',
                'fund_source' => ''
            ];
            break;
            
        default:
            $data[] = ['description' => 'No data available for this sub-indicator', 'value' => 0];
    }
    
    return $data;
}

// Get data
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campus, $_SESSION['campus']);

// Set headers based on format
if ($format === 'csv') {
    header('Content-Type: text/csv');
    $displaySubIndicator = str_replace(['-main', '-ppas', '-strategies'], '', $sub_indicator);
    $filename = 'SDG14_' . $displaySubIndicator . '_' . $year . '_' . $campus . '.csv';
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus . '.csv', '_ALL CAMPUSES.csv', $filename);
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    
    // Determine the appropriate header based on sub-indicator
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
        if ($sub_indicator === '14.1.1') {
            $detailsHeader = ['Title', 'Author', 'Year of Publication', 'Total Citations'];
    } elseif ($sub_indicator === '14.5.1' || $sub_indicator === '14.5.5' || in_array($sub_indicator, ['14.4.1', '14.4.1-main', '14.4.2', '14.4.2-main', '14.4.3', '14.4.3-main', '14.5.5-main', '14.5.5-strategies'])) {
        $detailsHeader = ['Description', 'Response'];
        } elseif ($sub_indicator === '14.5.3') {
            $detailsHeader = ['Title', 'Description', 'Total Enrollees (Male)', 'Total Enrollees (Female)', 'Cost', 'Fund Source'];
        }
    
    // Write header row
        fputcsv($output, $detailsHeader);
        
    // Write data rows
    $hasData = false;
        foreach ($data as $row) {
            if ($sub_indicator === '14.1.1' && isset($row['description']) && strpos($row['description'], 'Research: ') === 0) {
                $title = str_replace('Research: ', '', $row['description']);
                $details = $row['details'];
                preg_match('/Author: (.+?), Year: (.+)/', $details, $matches);
                $author = $matches[1] ?? '';
                $yearPub = $matches[2] ?? '';
                fputcsv($output, [$title, $author, $yearPub, $row['value']]);
            $hasData = true;
        } elseif (in_array($sub_indicator, ['14.4.1', '14.4.1-main']) && isset($row['description'])) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (in_array($sub_indicator, ['14.4.2', '14.4.2-main']) && isset($row['description'])) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (in_array($sub_indicator, ['14.4.3', '14.4.3-main']) && isset($row['description'])) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (in_array($sub_indicator, ['14.5.5', '14.5.5-main', '14.5.5-strategies']) && isset($row['description'])) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (($sub_indicator === '14.5.1' || $sub_indicator === '14.5.5') && isset($row['description']) && (strpos($row['description'], 'Plan: ') === 0 || strpos($row['description'], 'Strategy: ') === 0)) {
            $description = str_replace(['Plan: ', 'Strategy: '], '', $row['description']);
            fputcsv($output, [$description, $row['value']]);
            $hasData = true;
            } elseif (isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
                $title = str_replace('PPA: ', '', $row['description']);
                fputcsv($output, [$title, $row['details'], $row['value'], $row['fund_source']]);
            $hasData = true;
            } elseif (isset($row['description']) && strpos($row['description'], 'Program: ') === 0) {
                $title = str_replace('Program: ', '', $row['description']);
                fputcsv($output, [$title, $row['details'], $row['male_enrollees'], $row['female_enrollees'], $row['value'], $row['fund_source']]);
            $hasData = true;
            } elseif (isset($row['description']) && strpos($row['description'], 'Collaboration: ') === 0) {
                $title = str_replace('Collaboration: ', '', $row['description']);
                fputcsv($output, [$title, $row['details'], $row['value'], $row['fund_source']]);
            $hasData = true;
            }
        }
        
    // If no data available, add a single row indicating this
    if (!$hasData) {
            if ($sub_indicator === '14.1.1') {
                fputcsv($output, ['No research data available', '', '', '']);
        } elseif (in_array($sub_indicator, ['14.4.1', '14.4.1-main'])) {
            fputcsv($output, ['No data available', '']);
        } elseif (in_array($sub_indicator, ['14.4.2', '14.4.2-main'])) {
            fputcsv($output, ['No data available', '']);
            } elseif (in_array($sub_indicator, ['14.4.3', '14.4.3-main'])) {
            fputcsv($output, ['No data available', '']);
            } elseif (in_array($sub_indicator, ['14.5.5', '14.5.5-main', '14.5.5-strategies'])) {
            fputcsv($output, ['No data available', '']);
            } elseif ($sub_indicator === '14.5.3') {
                fputcsv($output, ['No program data available', '', '', '', '', '']);
            } elseif ($sub_indicator === '14.5.4') {
                fputcsv($output, ['No collaboration data available', '', '', '']);
        } elseif ($sub_indicator === '14.5.5') {
            fputcsv($output, ['No strategy data available', '']);
            } else {
                fputcsv($output, ['No PPA data available', '', '', '']);
        }
    }
    
    fclose($output);

} elseif ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    $displaySubIndicator = str_replace(['-main', '-ppas', '-strategies'], '', $sub_indicator);
    $filename = 'SDG14_' . $displaySubIndicator . '_' . $year . '_' . $campus . '.xls';
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus . '.xls', '_ALL CAMPUSES.xls', $filename);
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo '<table border="1">';
    
    // Determine the appropriate header based on sub-indicator
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
        if ($sub_indicator === '14.1.1') {
            $detailsHeader = ['Title', 'Author', 'Year of Publication', 'Total Citations'];
    } elseif ($sub_indicator === '14.5.1' || $sub_indicator === '14.5.5' || in_array($sub_indicator, ['14.4.1', '14.4.1-main', '14.4.2', '14.4.2-main', '14.4.3', '14.4.3-main', '14.5.5-main', '14.5.5-strategies'])) {
        $detailsHeader = ['Description', 'Response'];
        } elseif ($sub_indicator === '14.5.3') {
            $detailsHeader = ['Title', 'Description', 'Total Enrollees (Male)', 'Total Enrollees (Female)', 'Cost', 'Fund Source'];
        }
    
    // Write header row
        echo '<tr>';
        foreach ($detailsHeader as $h) echo '<th>' . htmlspecialchars($h) . '</th>';
        echo '</tr>';
        
    // Write data rows
    $hasData = false;
        foreach ($data as $row) {
            if ($sub_indicator === '14.1.1' && isset($row['description']) && strpos($row['description'], 'Research: ') === 0) {
                $title = str_replace('Research: ', '', $row['description']);
                $details = $row['details'];
                preg_match('/Author: (.+?), Year: (.+)/', $details, $matches);
                $author = $matches[1] ?? '';
                $yearPub = $matches[2] ?? '';
                echo '<tr>';
                echo '<td>' . htmlspecialchars($title) . '</td>';
                echo '<td>' . htmlspecialchars($author) . '</td>';
                echo '<td>' . htmlspecialchars($yearPub) . '</td>';
                echo '<td>' . htmlspecialchars($row['value']) . '</td>';
                echo '</tr>';
            $hasData = true;
        } elseif (in_array($sub_indicator, ['14.4.1', '14.4.1-main']) && isset($row['description'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (in_array($sub_indicator, ['14.4.2', '14.4.2-main']) && isset($row['description'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (in_array($sub_indicator, ['14.4.3', '14.4.3-main']) && isset($row['description'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (in_array($sub_indicator, ['14.5.5', '14.5.5-main', '14.5.5-strategies']) && isset($row['description'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (($sub_indicator === '14.5.1' || $sub_indicator === '14.5.5') && isset($row['description']) && (strpos($row['description'], 'Plan: ') === 0 || strpos($row['description'], 'Strategy: ') === 0)) {
            $description = str_replace(['Plan: ', 'Strategy: '], '', $row['description']);
            echo '<tr>';
            echo '<td>' . htmlspecialchars($description) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
            } elseif (isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
                $title = str_replace('PPA: ', '', $row['description']);
                echo '<tr>';
                echo '<td>' . htmlspecialchars($title) . '</td>';
                echo '<td>' . htmlspecialchars($row['details']) . '</td>';
                echo '<td>' . htmlspecialchars($row['value']) . '</td>';
                echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
                echo '</tr>';
            $hasData = true;
            } elseif (isset($row['description']) && strpos($row['description'], 'Program: ') === 0) {
                $title = str_replace('Program: ', '', $row['description']);
                echo '<tr>';
                echo '<td>' . htmlspecialchars($title) . '</td>';
                echo '<td>' . htmlspecialchars($row['details']) . '</td>';
                echo '<td>' . htmlspecialchars($row['male_enrollees']) . '</td>';
                echo '<td>' . htmlspecialchars($row['female_enrollees']) . '</td>';
                echo '<td>' . htmlspecialchars($row['value']) . '</td>';
                echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
                echo '</tr>';
            $hasData = true;
            } elseif (isset($row['description']) && strpos($row['description'], 'Collaboration: ') === 0) {
                $title = str_replace('Collaboration: ', '', $row['description']);
                echo '<tr>';
                echo '<td>' . htmlspecialchars($title) . '</td>';
                echo '<td>' . htmlspecialchars($row['details']) . '</td>';
                echo '<td>' . htmlspecialchars($row['value']) . '</td>';
                echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
                echo '</tr>';
            $hasData = true;
            }
        }
        
    // If no data available, add a single row indicating this
    if (!$hasData) {
            echo '<tr>';
            if ($sub_indicator === '14.1.1') {
            echo '<td colspan="4" style="text-align: center;">No research data available</td>';
        } elseif (in_array($sub_indicator, ['14.4.1', '14.4.1-main'])) {
            echo '<td colspan="2" style="text-align: center;">No data available</td>';
        } elseif (in_array($sub_indicator, ['14.4.2', '14.4.2-main'])) {
            echo '<td colspan="2" style="text-align: center;">No data available</td>';
         } elseif (in_array($sub_indicator, ['14.4.3', '14.4.3-main'])) {
            echo '<td colspan="2" style="text-align: center;">No data available</td>';
            } elseif (in_array($sub_indicator, ['14.5.5', '14.5.5-main', '14.5.5-strategies'])) {
            echo '<td colspan="2" style="text-align: center;">No data available</td>';
            } elseif ($sub_indicator === '14.5.3') {
            echo '<td colspan="6" style="text-align: center;">No program data available</td>';
            } elseif ($sub_indicator === '14.5.4') {
            echo '<td colspan="4" style="text-align: center;">No collaboration data available</td>';
        } elseif ($sub_indicator === '14.5.5') {
            echo '<td colspan="2" style="text-align: center;">No strategy data available</td>';
            } else {
            echo '<td colspan="4" style="text-align: center;">No PPA data available</td>';
            }
            echo '</tr>';
    }
    
    echo '</table>';
}

$conn->close();
?>
