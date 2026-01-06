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

// Function to get majority corruption and bribery status
function getMajorityCorruptionBriberyStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT principles_on_crime_corruption 
            FROM tb_corruption 
            WHERE sdg_ID = 16 AND created_year = ? 
            AND principles_on_crime_corruption IS NOT NULL 
            AND principles_on_crime_corruption != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['principles_on_crime_corruption']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

// Function to get majority academic freedom policy status
function getMajorityAcademicFreedomPolicyStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT has_policy 
            FROM tb_academic_policy 
            WHERE sdg_ID = 16 AND created_year = ? 
            AND has_policy IS NOT NULL 
            AND has_policy != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['has_policy']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

// Function to get majority financial data publication status
function getMajorityFinancialDataPublicationStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT publication_data 
            FROM tb_financial_data 
            WHERE sdg_ID = 16 AND created_year = ? 
            AND publication_data IS NOT NULL 
            AND publication_data != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['publication_data']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

// Function to get majority stakeholder participation status
function getMajorityStakeholderParticipationStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT stakeholder_participation 
            FROM tb_stakeholder_participation 
            WHERE sdg_ID = 16 AND created_year = ? 
            AND stakeholder_participation IS NOT NULL 
            AND stakeholder_participation != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['stakeholder_participation']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

// Function to get sub-indicator full name
function getSubIndicatorFullName($sub_indicator) {
    $sdgName = 'Peace, Justice and Strong Institutions';
    $subIndicatorNames = [
        '16.1.1' => 'Research on Peace and Justice',
        '16.2.1' => 'Elected Representation',
        '16.2.2' => 'Students\' Organizations',
        '16.2.2.1' => 'Students\' Organizations - Number',
        '16.2.2.2' => 'Students\' Organizations - Percentages',
        '16.2.3' => 'Stakeholder Engagement',
        '16.2.4' => 'Stakeholder Participation',
        '16.2.5' => 'Corruption and Bribery',
        '16.2.6' => 'Academic Freedom Policy',
        '16.2.7' => 'Financial Data Publication',
        '16.3.1' => 'Expert Advice to Government',
        '16.3.2' => 'Policy and Lawmakers Outreach',
        '16.3.3' => 'Government Research Participation',
        '16.3.4' => 'Neutral Platform',
        '16.4.1' => 'Students Legal Assistance',
        '16.4.2' => 'Employees Legal Assistance'
    ];
    
    return 'SDG 16: ' . $sdgName . ' ' . $sub_indicator . ' - ' . ($subIndicatorNames[$sub_indicator] ?? $sub_indicator);
}

// Function to get data for specific sub-indicator
function getSubIndicatorData($conn, $sub_indicator, $year, $campus, $sessionCampus) {
    $data = [];
    
    // Handle campus filtering - convert campus groups to individual campuses
    $campusFilter = [];
    $showAllCampuses = false;
    
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        $campusFilter = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campusFilter = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    } elseif ($campus === 'CSD') {
        $showAllCampuses = true; // No campus filter for CSD (show all campuses)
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
    
    // Helper function to execute query with proper parameter binding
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
        case '16.1.1':
            // Research data
            $campusWhere = $createCampusWhere($campusFilter, 'rc');
            $sql = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication,
                        r.total_citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 16 AND $campusWhere AND rc.research_on_peace_justice > 0";
            
            if (!empty($year)) {
                $sql .= " AND rc.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Research: ' . $row['title'],
                    'value' => $row['total_citations'],
                    'details' => 'Author: ' . $row['author'] . ', Year: ' . $row['year_of_publication']
                ];
            }
            break;
            
        case '16.2.1':
            // Elected representation data
            $campusWhere = $createCampusWhere($campusFilter, 'r');
            $sql = "SELECT 
                        'Does your campus have elected representation on the campus highest governing body from students, faculty and staff' as description,
                        COALESCE(gov_reps, 'N/A') as value
                    FROM tb_representation r
                    WHERE r.sdg_ID = 16 AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND r.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
            $data[] = $row;
            }
            break;
            
                 case '16.2.2':
            // Students' organizations data
            $campusWhere = $createCampusWhere($campusFilter, 'sop');
             $sql = "SELECT 
                         'Total number of recognized campus student organizations' as description,
                        SUM(sop.total_organization) as value,
                         '-' as male,
                         '-' as female,
                        SUM(sop.total_organization) as total,
                         '-' as percentage
                    FROM tb_stud_orgs_points sop
                    WHERE sop.sdg_ID = 16 AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND sop.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
             $data[] = $row;
            }
             
             // Student organization membership data
            $campusWhere = $createCampusWhere($campusFilter, 'su');
             $sql2 = "SELECT 
                         'Students who are members of internal recognized student organizations' as description,
                        SUM(su.member_internal_org) as value,
                        SUM(su.internal_org_male) as male,
                        SUM(su.internal_org_female) as female,
                        SUM(su.member_internal_org) as total,
                        SUM(su.percent_member_internal) as percentage
                    FROM tb_stud_union su
                    WHERE $campusWhere";
            
            if (!empty($year)) {
                $sql2 .= " AND su.created_year = ?";
            }
            
            $result2 = $executeQuery($conn, $sql2, $year ? [$year] : []);
            
            while ($row = $result2->fetch_assoc()) {
                $data[] = $row;
            }
             
             $sql3 = "SELECT 
                         'Students who are members of external organizations' as description,
                        SUM(su.member_external_org) as value,
                        SUM(su.external_org_male) as male,
                        SUM(su.external_org_female) as female,
                        SUM(su.member_external_org) as total,
                        SUM(su.percent_member_external) as percentage
                    FROM tb_stud_union su
                    WHERE $campusWhere";
            
            if (!empty($year)) {
                $sql3 .= " AND su.created_year = ?";
            }
            
            $result3 = $executeQuery($conn, $sql3, $year ? [$year] : []);
            
            while ($row = $result3->fetch_assoc()) {
                $data[] = $row;
            }
            break;
            
        case '16.2.2.1':
            // Students' Organizations - Number only
            // Student organization membership data - numbers only
            $campusWhere = $createCampusWhere($campusFilter, 'su');
             $sql2 = "SELECT 
                         'Students who are members of internal recognized student organizations' as description,
                        SUM(su.member_internal_org) as value,
                        SUM(su.internal_org_male) as male,
                        SUM(su.internal_org_female) as female,
                        SUM(su.member_internal_org) as total
                    FROM tb_stud_union su
                    WHERE $campusWhere";
            
            if (!empty($year)) {
                $sql2 .= " AND su.created_year = ?";
            }
            
            $result2 = $executeQuery($conn, $sql2, $year ? [$year] : []);
            
            while ($row = $result2->fetch_assoc()) {
                $data[] = $row;
            }
             
             $sql3 = "SELECT 
                         'Students who are members of external organizations' as description,
                        SUM(su.member_external_org) as value,
                        SUM(su.external_org_male) as male,
                        SUM(su.external_org_female) as female,
                        SUM(su.member_external_org) as total
                    FROM tb_stud_union su
                    WHERE $campusWhere";
            
            if (!empty($year)) {
                $sql3 .= " AND su.created_year = ?";
            }
            
            $result3 = $executeQuery($conn, $sql3, $year ? [$year] : []);
            
            while ($row = $result3->fetch_assoc()) {
                $data[] = $row;
            }
             break;
            
        case '16.2.2.2':
            // Students' Organizations - Percentages only
            $campusWhere = $createCampusWhere($campusFilter, 'su');
            $sql = "SELECT 
                        'Students who are members of internal recognized student organizations' as description,
                        AVG(su.percent_member_internal) as percentage
                    FROM tb_stud_union su
                    WHERE $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND su.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
            $data[] = $row;
            }
            
            $sql2 = "SELECT 
                        'Students who are members of external organizations' as description,
                        AVG(su.percent_member_external) as percentage
                    FROM tb_stud_union su
                    WHERE $campusWhere";
            
            if (!empty($year)) {
                $sql2 .= " AND su.created_year = ?";
            }
            
            $result2 = $executeQuery($conn, $sql2, $year ? [$year] : []);
            
            while ($row = $result2->fetch_assoc()) {
                $data[] = $row;
            }
             break;
            
                case '16.2.3':
            // Stakeholder engagement data - PPA Details only
            $campusWhere = $createCampusWhere($campusFilter, 'sc');
            $sql = "SELECT 
                        sc.title_ppa as title,
                        sc.description,
                        sc.total_cost as cost,
                        sc.fund_source
                    FROM tb_stakeholders_content sc
                    WHERE sc.sdg_ID = 16 AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND sc.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '16.2.4':
            // Stakeholder participation data (main table using majority voting)
            $majorityStatus = getMajorityStakeholderParticipationStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus ensure that local stakeholders in the campus can participate or has a meaningful mechanism in campus decision making',
                'value' => $majorityStatus
            ];
            break;
            
        case '16.2.4-main':
            // Stakeholder participation data (main table using majority voting)
            $majorityStatus = getMajorityStakeholderParticipationStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus ensure that local stakeholders in the campus can participate or has a meaningful mechanism in campus decision making',
                'value' => $majorityStatus
            ];
            break;
            
        case '16.2.4-strategies':
            // Total number of strategies data
            $campusWhere = $createCampusWhere($campusFilter, 'sp');
            $sql = "SELECT 
                        'Total number of strategies to ensure that local stakeholders participate in the campus decision making' as description,
                        SUM(sp.total_strategies) as value
                    FROM tb_stakeholder_participation sp
                    WHERE sp.sdg_ID = 16 AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND sp.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
            
        case '16.2.5':
            // Corruption and bribery data (main table using majority voting)
            $majorityStatus = getMajorityCorruptionBriberyStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus publish any campus principles and commitments on organized crime, corruption and bribery',
                'value' => $majorityStatus
            ];
            break;
            
        case '16.2.5-main':
            // Corruption and bribery data (main table using majority voting)
            $majorityStatus = getMajorityCorruptionBriberyStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus publish any campus principles and commitments on organized crime, corruption and bribery',
                'value' => $majorityStatus
            ];
            break;
            
        case '16.2.5-commitments':
            // Number of published campus principles and commitments data
            $campusWhere = $createCampusWhere($campusFilter, 'c');
            $sql = "SELECT 
                        'Number of published campus principles and commitments on organized crime, corruption and bribery' as description,
                        SUM(c.total_commitments) as value
                    FROM tb_corruption c
                    WHERE c.sdg_ID = 16 AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND c.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
            
        case '16.2.6':
            // Academic freedom policy data (main table using majority voting)
            $majorityStatus = getMajorityAcademicFreedomPolicyStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus have a policy on supporting academic freedom (freedom to choose areas of research and to speak and teach publicly about the area of their research)',
                'value' => $majorityStatus
            ];
            break;
            
        case '16.2.6-main':
            // Academic freedom policy data (main table using majority voting)
            $majorityStatus = getMajorityAcademicFreedomPolicyStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus have a policy on supporting academic freedom (freedom to choose areas of research and to speak and teach publicly about the area of their research)',
                'value' => $majorityStatus
            ];
            break;
            
        case '16.2.6-ppas':
            // PPA Details only (removed total count)
            $campusWhere = $createCampusWhere($campusFilter, 'apc');
            
            // PPA details only
            $sql = "SELECT 
                        apc.ppa_title as title,
                        apc.short_decsription as description,
                        apc.total_cost as cost,
                        apc.fund_source
                    FROM tb_academic_policy_content apc
                    WHERE apc.sdg_ID = 16 AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND apc.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '16.2.7':
            // Financial data publication (using majority voting)
            $majorityStatus = getMajorityFinancialDataPublicationStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus have a publication of campus financial data',
                'value' => $majorityStatus
            ];
            break;
            
        case '16.3.1':
            // Expert advice to government
            $campusWhere = $createCampusWhere($campusFilter, 'ea');
            $sql = "SELECT 
                        'Total number of campus stakeholders participation in giving expert advice to local, regional or national government' as description,
                        SUM(ea.total_participation) as value
                    FROM tb_expert_advice ea
                    WHERE ea.sdg_ID = 16 AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND ea.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
            $data[] = $row;
            }
            break;
            
        case '16.3.2':
            // Policy and lawmakers outreach - PPA Details only
            $campusWhere = $createCampusWhere($campusFilter, 'pd');
            $sql = "SELECT 
                        pd.title,
                        pd.short_description as description,
                        pd.total_cost as cost,
                        pd.fund_source
                    FROM tb_ppa_details pd
                    WHERE pd.subindicator_no = '16.3.2' AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND pd.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '16.3.3':
            // Government research participation - PPA Details only
            $campusWhere = $createCampusWhere($campusFilter, 'pc');
            $sql = "SELECT 
                        pc.title_ppa as title,
                        pc.description,
                        pc.total_cost as cost,
                        pc.fund_source
                    FROM tb_participation_content pc
                    WHERE pc.sdg_ID = 16 AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND pc.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '16.3.4':
            // Neutral platform - PPA Details only
            $campusWhere = $createCampusWhere($campusFilter, 'pd');
            $sql = "SELECT 
                        pd.title,
                        pd.short_description as description,
                        pd.total_cost as cost,
                        pd.fund_source
                    FROM tb_ppa_details pd
                    WHERE pd.subindicator_no = '16.3.4' AND $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND pd.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
                 case '16.4.1':
            // Students legal assistance
            $campusWhere = $createCampusWhere($campusFilter, 'sla');
             $sql = "SELECT 
                         'Total number of students in need of legal assistance' as description,
                        SUM(sla.students_total) as value,
                        SUM(sla.students_male) as male,
                        SUM(sla.students_female) as female,
                        SUM(sla.students_total) as total
                    FROM tb_student_legal_ass sla
                    WHERE $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND sla.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
             $data[] = $row;
            }
             break;
             
         case '16.4.2':
            // Employees legal assistance
            $campusWhere = $createCampusWhere($campusFilter, 'ela');
             $sql = "SELECT 
                         'Total number of employees in need of legal assistance' as description,
                        SUM(ela.employees_total) as value,
                        SUM(ela.employees_male) as male,
                        SUM(ela.employees_female) as female,
                        SUM(ela.employees_total) as total
                    FROM tb_employee_legal_ass ela
                    WHERE $campusWhere";
            
            if (!empty($year)) {
                $sql .= " AND ela.created_year = ?";
            }
            
            $result = $executeQuery($conn, $sql, $year ? [$year] : []);
            
            while ($row = $result->fetch_assoc()) {
             $data[] = $row;
            }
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
    // Custom filename for specific sub-indicators
    if ($sub_indicator === '16.2.2.1') {
        $filename = 'sdg16_16.2.2_Students\' Organizations - Number_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '16.2.2.2') {
        $filename = 'sdg16_16.2.2_Students\' Organizations - Percentages_' . $year . '_' . $campus . '.csv';
    } else {
        // Remove -main, -strategies, -commitments, and -ppas suffixes from filename
        $displaySubIndicator = str_replace(['-main', '-strategies', '-commitments', '-ppas'], '', $sub_indicator);
        $filename = 'SDG16_' . $displaySubIndicator . '_' . $year . '_' . $campus . '.csv';
    }
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus . '.csv', '_ALL CAMPUSES.csv', $filename);
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    
    // Determine the appropriate header based on sub-indicator
    $detailsHeader = ['Description', 'Value'];
     if ($sub_indicator === '16.2.2') {
        $detailsHeader = ['Description', 'Male', 'Female', 'Total', 'Percentage'];
    } elseif ($sub_indicator === '16.2.2.1') {
        $detailsHeader = ['Description', 'Male', 'Female', 'Total'];
    } elseif ($sub_indicator === '16.2.2.2') {
        $detailsHeader = ['Description', 'Percentage'];
     } elseif ($sub_indicator === '16.4.1' || $sub_indicator === '16.4.2') {
        $detailsHeader = ['Description', 'Male', 'Female', 'Total'];
    } elseif ($sub_indicator === '16.1.1') {
            $detailsHeader = ['Title', 'Author', 'Year of Publication', 'Total Citations'];
    } elseif (in_array($sub_indicator, ['16.2.3', '16.2.6-ppas', '16.3.1', '16.3.2', '16.3.3', '16.3.4'])) {
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
        } elseif (in_array($sub_indicator, ['16.2.4', '16.2.4-strategies', '16.2.5', '16.2.5-main', '16.2.5-commitments', '16.2.6', '16.2.6-main', '16.2.7'])) {
        $detailsHeader = ['Description', 'Response'];
        }
    
    // Write header row
        fputcsv($output, $detailsHeader);
        
    // Write data rows
    $hasData = false;
        foreach ($data as $row) {
        if ($sub_indicator === '16.2.2' && isset($row['male']) && isset($row['female']) && isset($row['total']) && isset($row['percentage'])) {
            fputcsv($output, [$row['description'], $row['male'], $row['female'], $row['total'], $row['percentage']]);
            $hasData = true;
        } elseif ($sub_indicator === '16.2.2.1' && isset($row['male']) && isset($row['female']) && isset($row['total'])) {
            fputcsv($output, [$row['description'], $row['male'], $row['female'], $row['total']]);
            $hasData = true;
        } elseif ($sub_indicator === '16.2.2.2' && isset($row['percentage'])) {
            fputcsv($output, [$row['description'], $row['percentage']]);
            $hasData = true;
        } elseif (($sub_indicator === '16.4.1' || $sub_indicator === '16.4.2') && isset($row['male']) && isset($row['female']) && isset($row['total'])) {
            fputcsv($output, [$row['description'], $row['male'], $row['female'], $row['total']]);
            $hasData = true;
        } elseif ($sub_indicator === '16.1.1' && isset($row['description']) && strpos($row['description'], 'Research: ') === 0) {
                $title = str_replace('Research: ', '', $row['description']);
                $details = $row['details'];
                preg_match('/Author: (.+?), Year: (.+)/', $details, $matches);
                $author = $matches[1] ?? '';
                $yearPub = $matches[2] ?? '';
                fputcsv($output, [$title, $author, $yearPub, $row['value']]);
            $hasData = true;
                } elseif (in_array($sub_indicator, ['16.2.3', '16.2.6-ppas', '16.3.2', '16.3.3', '16.3.4']) && isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
                $title = str_replace('PPA: ', '', $row['description']);
                fputcsv($output, [$title, $row['details'], $row['value'], $row['fund_source']]);
            $hasData = true;
        } elseif (in_array($sub_indicator, ['16.2.4', '16.2.4-strategies', '16.2.5', '16.2.5-main', '16.2.5-commitments', '16.2.6', '16.2.6-main', '16.2.7']) && isset($row['description']) && isset($row['value'])) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (isset($row['description']) && isset($row['value'])) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        }
    }
    
    // If no data available, add a single row indicating this
    if (!$hasData) {
        if ($sub_indicator === '16.2.2') {
            fputcsv($output, ['No student organization data available', '', '', '', '']);
        } elseif ($sub_indicator === '16.2.2.1') {
            fputcsv($output, ['No student organization data available', '', '', '']);
        } elseif ($sub_indicator === '16.2.2.2') {
            fputcsv($output, ['No student organization data available', '']);
        } elseif ($sub_indicator === '16.4.1' || $sub_indicator === '16.4.2') {
            fputcsv($output, ['No legal assistance data available', '', '', '']);
        } elseif (in_array($sub_indicator, ['16.1.1', '16.2.3', '16.2.4', '16.2.5', '16.2.6', '16.2.7', '16.3.1', '16.3.2', '16.3.3', '16.3.4'])) {
            fputcsv($output, ['No PPA data available', '', '', '']);
        } elseif (in_array($sub_indicator, ['16.2.4-strategies'])) {
            fputcsv($output, ['No strategies data available', '']);
        } elseif (in_array($sub_indicator, ['16.2.5-commitments'])) {
            fputcsv($output, ['No commitments data available', '']);
        } elseif (in_array($sub_indicator, ['16.2.6-ppas'])) {
            fputcsv($output, ['No PPAs data available', '', '', '']);
        } else {
            fputcsv($output, ['No data available', '']);
        }
    }
    
    fclose($output);

} elseif ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    // Custom filename for specific sub-indicators
    if ($sub_indicator === '16.2.2.1') {
        $filename = 'sdg16_16.2.2_Students\' Organizations - Number_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '16.2.2.2') {
        $filename = 'sdg16_16.2.2_Students\' Organizations - Percentages_' . $year . '_' . $campus . '.xls';
    } else {
        // Remove -main, -strategies, -commitments, and -ppas suffixes from filename
        $displaySubIndicator = str_replace(['-main', '-strategies', '-commitments', '-ppas'], '', $sub_indicator);
        $filename = 'SDG16_' . $displaySubIndicator . '_' . $year . '_' . $campus . '.xls';
    }
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus . '.xls', '_ALL CAMPUSES.xls', $filename);
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
         echo '<table border="1">';
    
    // Determine the appropriate header based on sub-indicator
    $detailsHeader = ['Description', 'Value'];
     if ($sub_indicator === '16.2.2') {
        $detailsHeader = ['Description', 'Male', 'Female', 'Total', 'Percentage'];
    } elseif ($sub_indicator === '16.2.2.1') {
        $detailsHeader = ['Description', 'Male', 'Female', 'Total'];
    } elseif ($sub_indicator === '16.2.2.2') {
        $detailsHeader = ['Description', 'Percentage'];
     } elseif ($sub_indicator === '16.4.1' || $sub_indicator === '16.4.2') {
        $detailsHeader = ['Description', 'Male', 'Female', 'Total'];
    } elseif ($sub_indicator === '16.1.1') {
        $detailsHeader = ['Title', 'Author', 'Year of Publication', 'Total Citations'];
    } elseif (in_array($sub_indicator, ['16.2.3', '16.2.6-ppas', '16.3.2', '16.3.3', '16.3.4'])) {
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    } elseif (in_array($sub_indicator, ['16.2.4', '16.2.4-strategies', '16.2.5', '16.2.5-main', '16.2.5-commitments', '16.2.6', '16.2.6-main', '16.2.7'])) {
        $detailsHeader = ['Description', 'Response'];
    } elseif ($sub_indicator === '16.3.1') {
        $detailsHeader = ['Description', 'Value'];
    }
    
    // Write header row
    echo '<tr>';
    foreach ($detailsHeader as $h) {
        echo '<th>' . htmlspecialchars($h) . '</th>';
    }
    echo '</tr>';
    
    // Write data rows
    $hasData = false;
     foreach ($data as $row) {
        if ($sub_indicator === '16.2.2' && isset($row['male']) && isset($row['female']) && isset($row['total']) && isset($row['percentage'])) {
                 echo '<tr>';
                 echo '<td>' . htmlspecialchars($row['description']) . '</td>';
                 echo '<td>' . htmlspecialchars($row['male']) . '</td>';
                 echo '<td>' . htmlspecialchars($row['female']) . '</td>';
                 echo '<td>' . htmlspecialchars($row['total']) . '</td>';
                 echo '<td>' . htmlspecialchars($row['percentage']) . '</td>';
                 echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '16.2.2.1' && isset($row['male']) && isset($row['female']) && isset($row['total'])) {
                 echo '<tr>';
                 echo '<td>' . htmlspecialchars($row['description']) . '</td>';
                 echo '<td>' . htmlspecialchars($row['male']) . '</td>';
                 echo '<td>' . htmlspecialchars($row['female']) . '</td>';
                 echo '<td>' . htmlspecialchars($row['total']) . '</td>';
                 echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '16.2.2.2' && isset($row['percentage'])) {
                 echo '<tr>';
                 echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['percentage']) . '</td>';
                 echo '</tr>';
            $hasData = true;
        } elseif (($sub_indicator === '16.4.1' || $sub_indicator === '16.4.2') && isset($row['male']) && isset($row['female']) && isset($row['total'])) {
        echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['male']) . '</td>';
            echo '<td>' . htmlspecialchars($row['female']) . '</td>';
            echo '<td>' . htmlspecialchars($row['total']) . '</td>';
        echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '16.1.1' && isset($row['description']) && strpos($row['description'], 'Research: ') === 0) {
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
                } elseif (in_array($sub_indicator, ['16.2.3', '16.2.6-ppas', '16.3.2', '16.3.3', '16.3.4']) && isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
                $title = str_replace('PPA: ', '', $row['description']);
                echo '<tr>';
                echo '<td>' . htmlspecialchars($title) . '</td>';
                echo '<td>' . htmlspecialchars($row['details']) . '</td>';
                echo '<td>' . htmlspecialchars($row['value']) . '</td>';
                echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
                echo '</tr>';
            $hasData = true;
        } elseif (in_array($sub_indicator, ['16.2.4', '16.2.4-strategies', '16.2.5', '16.2.5-main', '16.2.5-commitments', '16.2.6', '16.2.6-main', '16.2.7']) && isset($row['description']) && isset($row['value'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (isset($row['description']) && isset($row['value'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        }
    }
    
    // If no data available, add a single row indicating this
    if (!$hasData) {
        if ($sub_indicator === '16.2.2') {
            echo '<tr><td colspan="5">No student organization data available</td></tr>';
        } elseif ($sub_indicator === '16.4.1' || $sub_indicator === '16.4.2') {
            echo '<tr><td colspan="4">No legal assistance data available</td></tr>';
        } elseif (in_array($sub_indicator, ['16.1.1', '16.2.3', '16.2.4', '16.2.5', '16.2.6', '16.2.7', '16.3.1', '16.3.2', '16.3.3', '16.3.4'])) {
            echo '<tr><td colspan="4">No PPA data available</td></tr>';
        } elseif (in_array($sub_indicator, ['16.2.4-strategies'])) {
            echo '<tr><td colspan="2">No strategies data available</td></tr>';
        } elseif (in_array($sub_indicator, ['16.2.5-commitments'])) {
            echo '<tr><td colspan="2">No commitments data available</td></tr>';
        } elseif (in_array($sub_indicator, ['16.2.6-ppas'])) {
            echo '<tr><td colspan="4">No PPAs data available</td></tr>';
        } else {
            echo '<tr><td colspan="2">No data available</td></tr>';
        }
    }
    
    echo '</table>';
}

$conn->close();
?>
