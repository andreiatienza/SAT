<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once '../../../process/server/conn.php';

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? 'CSD';

// Set default campus if not provided
if (empty($campus)) {
    $campus = $_SESSION['campus'] ?? 'CSD';
}

// Determine if showing all campuses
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

// Function to get sub-indicator data
function getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses) {
    $data = [];
    
    switch ($sub_indicator) {
        case '8.1.1':
            // Research on Economic Growth and Employment
            $campusWhere = "1=1";
            if (!$showAllCampuses && !empty($campusFilter)) {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $campusWhere = "rc.campus IN ($placeholders)";
            }
                
                $sql = "SELECT 
                        r.title_of_research as title,
                        r.author as author,
                        r.year_of_publication as year,
                        r.total_citations as citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 8 AND $campusWhere AND rc.created_year = ?";
            
            if ($showAllCampuses) {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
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
                    'citations' => number_format((float)$row['citations'], 0)
                ];
            }
            break;
            
        case '8.2.1':
            // Employment Rate
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Employment rate' as description,
                            CONCAT(ROUND(AVG(employment_rate), 2), '%') as value
                        FROM tb_employment_rate 
                        WHERE created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Employment rate' as description,
                            CONCAT(ROUND(AVG(employment_rate), 2), '%') as value
                        FROM tb_employment_rate 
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
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '8.2.2':
            $section = $_GET['section'] ?? '';
            
            if ($section === 'percentage') {
                // Employee Benefits Percentage
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'GSIS' as benefit_program,
                                CONCAT(ROUND(AVG(gsis_percentage), 2)) as percentage
                            FROM tb_emp_benefits 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'SSS' as benefit_program,
                                CONCAT(ROUND(AVG(sss_percentage), 2)) as percentage
                            FROM tb_emp_benefits 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'PhilHealth' as benefit_program,
                                CONCAT(ROUND(AVG(philhealth_percentage), 2)) as percentage
                            FROM tb_emp_benefits 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'Pag-Ibig' as benefit_program,
                                CONCAT(ROUND(AVG(pagibig_percentage), 2)) as percentage
                            FROM tb_emp_benefits 
                            WHERE created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssss", $year, $year, $year, $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'GSIS' as benefit_program,
                                CONCAT(ROUND(AVG(gsis_percentage), 2)) as percentage
                            FROM tb_emp_benefits 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'SSS' as benefit_program,
                                CONCAT(ROUND(AVG(sss_percentage), 2)) as percentage
                            FROM tb_emp_benefits 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'PhilHealth' as benefit_program,
                                CONCAT(ROUND(AVG(philhealth_percentage), 2)) as percentage
                            FROM tb_emp_benefits 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Pag-Ibig' as benefit_program,
                                CONCAT(ROUND(AVG(pagibig_percentage), 2)) as percentage
                            FROM tb_emp_benefits 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                    $stmt->execute();
                    $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'benefit_program' => $row['benefit_program'],
                        'percentage' => $row['percentage']
                    ];
                }
            } else {
                // Employee Benefits Data
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'GSIS' as benefit_program,
                                SUM(gsis_male) as male,
                                SUM(gsis_female) as female,
                                SUM(gsis_members) as total_members
                            FROM tb_emp_benefits 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'SSS' as benefit_program,
                                SUM(sss_male) as male,
                                SUM(sss_female) as female,
                                SUM(sss_members) as total_members
                            FROM tb_emp_benefits 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'PhilHealth' as benefit_program,
                                SUM(philhealth_male) as male,
                                SUM(philhealth_female) as female,
                                SUM(philhealth_members) as total_members
                            FROM tb_emp_benefits 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'Pag-Ibig' as benefit_program,
                                SUM(pagibig_male) as male,
                                SUM(pagibig_female) as female,
                                SUM(pagibig_members) as total_members
                            FROM tb_emp_benefits 
                            WHERE created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssss", $year, $year, $year, $year);
                } else {
    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'GSIS' as benefit_program,
                                SUM(gsis_male) as male,
                                SUM(gsis_female) as female,
                                SUM(gsis_members) as total_members
                            FROM tb_emp_benefits 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'SSS' as benefit_program,
                                SUM(sss_male) as male,
                                SUM(sss_female) as female,
                                SUM(sss_members) as total_members
                            FROM tb_emp_benefits 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'PhilHealth' as benefit_program,
                                SUM(philhealth_male) as male,
                                SUM(philhealth_female) as female,
                                SUM(philhealth_members) as total_members
                            FROM tb_emp_benefits 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Pag-Ibig' as benefit_program,
                                SUM(pagibig_male) as male,
                                SUM(pagibig_female) as female,
                                SUM(pagibig_members) as total_members
                            FROM tb_emp_benefits 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                    $stmt->execute();
                    $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'benefit_program' => $row['benefit_program'],
                        'male' => number_format((float)$row['male'], 0),
                        'female' => number_format((float)$row['female'], 0),
                        'total_members' => number_format((float)$row['total_members'], 0)
                    ];
                }
                
            }
            break;
            
        case '8.2.3':
            $section = $_GET['section'] ?? '';
            
            if ($section === 'summary') {
                // Employee Organizations Summary
            if ($showAllCampuses) {
                $sql = "SELECT 
                                'Total number of existing employee organizations' as metric,
                                SUM(campus_existing_orgs) as value
                            FROM (
                                SELECT MAX(existing_orgs) AS campus_existing_orgs
                            FROM tb_employment_union 
                                WHERE created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Total number of existing employee organizations' as metric,
                                SUM(campus_existing_orgs) as value
                            FROM (
                                SELECT MAX(existing_orgs) AS campus_existing_orgs
                            FROM tb_employment_union 
                                WHERE campus IN ($placeholders) AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated";
                    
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
                        'value' => number_format((float)$row['value'], 0)
                    ];
                }
            } elseif ($section === 'membership_data') {
                // Membership Data
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Internal Recognized Organizations' as category,
                                SUM(internal_org_male) as male,
                                SUM(internal_org_female) as female,
                                SUM(member_internal_org) as total_members
                            FROM tb_employ_union 
                        WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'External Organizations' as category,
                                SUM(external_org_male) as male,
                                SUM(external_org_female) as female,
                                SUM(member_external_org) as total_members
                            FROM tb_employ_union 
                            WHERE created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ss", $year, $year);
            } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Internal Recognized Organizations' as category,
                                SUM(internal_org_male) as male,
                                SUM(internal_org_female) as female,
                                SUM(member_internal_org) as total_members
                            FROM tb_employ_union 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'External Organizations' as category,
                                SUM(external_org_male) as male,
                                SUM(external_org_female) as female,
                                SUM(member_external_org) as total_members
                            FROM tb_employ_union 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                    $stmt->execute();
                    $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'category' => $row['category'],
                        'male' => number_format((float)$row['male'], 0),
                        'female' => number_format((float)$row['female'], 0),
                        'total_members' => number_format((float)$row['total_members'], 0)
                    ];
                }
                
            } elseif ($section === 'membership_percentage') {
                // Membership Percentage
                if ($showAllCampuses) {
                $sql = "SELECT 
                                'Internal Recognized Organizations' as category,
                                CONCAT(ROUND(AVG(percent_member_internal), 2)) as percentage
                            FROM tb_employ_union 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'External Organizations' as category,
                                CONCAT(ROUND(AVG(percent_member_external), 2)) as percentage
                            FROM tb_employ_union 
                            WHERE created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ss", $year, $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Internal Recognized Organizations' as category,
                                CONCAT(ROUND(AVG(percent_member_internal), 2)) as percentage
                            FROM tb_employ_union 
                        WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'External Organizations' as category,
                                CONCAT(ROUND(AVG(percent_member_external), 2)) as percentage
                            FROM tb_employ_union 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                    $stmt->execute();
                    $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'category' => $row['category'],
                        'percentage' => $row['percentage']
                    ];
                }
            }
            break;
            
        case '8.2.4':
            // Employment Policy on Discrimination - PPA Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_discrimination_content 
                        WHERE sdg_ID = 8 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_discrimination_content 
                        WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?";
                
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
            
        case '8.2.5':
            // Employment Policy on Modern Slavery - PPA Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_slavery_content 
                        WHERE sdg_ID = 8 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
                } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_slavery_content 
                        WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?";
                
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
            
        case '8.2.6':
            // Employment Practice: Equivalent Rights for Outsourced Workers - PPA Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_rights_content 
                        WHERE sdg_ID = 8 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_rights_content 
                        WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?";
                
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
            
        case '8.2.7':
            // Employment Policy: Pay Scale Equity - PPA Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_policy_content 
                        WHERE sdg_ID = 8 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_emp_policy_content 
                        WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?";
                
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
            
        case '8.2.8':
            // Tracking Pay Scale for Gender Equity
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(CAST(campus_male_grade1 AS DECIMAL(10,2))) AS male_grade1, 
                            SUM(CAST(campus_female_grade1 AS DECIMAL(10,2))) AS female_grade1, 
                            SUM(CAST(campus_total_grade1 AS DECIMAL(10,2))) AS total_grade1,
                            SUM(CAST(campus_male_grade2 AS DECIMAL(10,2))) AS male_grade2, 
                            SUM(CAST(campus_female_grade2 AS DECIMAL(10,2))) AS female_grade2, 
                            SUM(CAST(campus_total_grade2 AS DECIMAL(10,2))) AS total_grade2,
                            SUM(CAST(campus_male_grade3 AS DECIMAL(10,2))) AS male_grade3, 
                            SUM(CAST(campus_female_grade3 AS DECIMAL(10,2))) AS female_grade3, 
                            SUM(CAST(campus_total_grade3 AS DECIMAL(10,2))) AS total_grade3, 
                            SUM(CAST(campus_male_grade4 AS DECIMAL(10,2))) AS male_grade4, 
                            SUM(CAST(campus_female_grade4 AS DECIMAL(10,2))) AS female_grade4, 
                            SUM(CAST(campus_total_grade4 AS DECIMAL(10,2))) AS total_grade4, 
                            SUM(CAST(campus_male_grade5 AS DECIMAL(10,2))) AS male_grade5, 
                            SUM(CAST(campus_female_grade5 AS DECIMAL(10,2))) AS female_grade5, 
                            SUM(CAST(campus_total_grade5 AS DECIMAL(10,2))) AS total_grade5, 
                            SUM(CAST(campus_male_grade6 AS DECIMAL(10,2))) AS male_grade6, 
                            SUM(CAST(campus_female_grade6 AS DECIMAL(10,2))) AS female_grade6, 
                            SUM(CAST(campus_total_grade6 AS DECIMAL(10,2))) AS total_grade6, 
                            SUM(CAST(campus_male_grade7 AS DECIMAL(10,2))) AS male_grade7, 
                            SUM(CAST(campus_female_grade7 AS DECIMAL(10,2))) AS female_grade7, 
                            SUM(CAST(campus_total_grade7 AS DECIMAL(10,2))) AS total_grade7, 
                            SUM(CAST(campus_male_grade8 AS DECIMAL(10,2))) AS male_grade8, 
                            SUM(CAST(campus_female_grade8 AS DECIMAL(10,2))) AS female_grade8, 
                            SUM(CAST(campus_total_grade8 AS DECIMAL(10,2))) AS total_grade8, 
                            SUM(CAST(campus_male_grade9 AS DECIMAL(10,2))) AS male_grade9, 
                            SUM(CAST(campus_female_grade9 AS DECIMAL(10,2))) AS female_grade9, 
                            SUM(CAST(campus_total_grade9 AS DECIMAL(10,2))) AS total_grade9, 
                            SUM(CAST(campus_male_grade10 AS DECIMAL(10,2))) AS male_grade10, 
                            SUM(CAST(campus_female_grade10 AS DECIMAL(10,2))) AS female_grade10, 
                            SUM(CAST(campus_total_grade10 AS DECIMAL(10,2))) AS total_grade10,
                            SUM(CAST(campus_male_grade11 AS DECIMAL(10,2))) AS male_grade11, 
                            SUM(CAST(campus_female_grade11 AS DECIMAL(10,2))) AS female_grade11, 
                            SUM(CAST(campus_total_grade11 AS DECIMAL(10,2))) AS total_grade11,
                            SUM(CAST(campus_male_grade12 AS DECIMAL(10,2))) AS male_grade12, 
                            SUM(CAST(campus_female_grade12 AS DECIMAL(10,2))) AS female_grade12, 
                            SUM(CAST(campus_total_grade12 AS DECIMAL(10,2))) AS total_grade12,
                            SUM(CAST(campus_male_grade13 AS DECIMAL(10,2))) AS male_grade13, 
                            SUM(CAST(campus_female_grade13 AS DECIMAL(10,2))) AS female_grade13, 
                            SUM(CAST(campus_total_grade13 AS DECIMAL(10,2))) AS total_grade13, 
                            SUM(CAST(campus_male_grade14 AS DECIMAL(10,2))) AS male_grade14, 
                            SUM(CAST(campus_female_grade14 AS DECIMAL(10,2))) AS female_grade14, 
                            SUM(CAST(campus_total_grade14 AS DECIMAL(10,2))) AS total_grade14, 
                            SUM(CAST(campus_male_grade15 AS DECIMAL(10,2))) AS male_grade15, 
                            SUM(CAST(campus_female_grade15 AS DECIMAL(10,2))) AS female_grade15, 
                            SUM(CAST(campus_total_grade15 AS DECIMAL(10,2))) AS total_grade15, 
                            SUM(CAST(campus_male_grade16 AS DECIMAL(10,2))) AS male_grade16, 
                            SUM(CAST(campus_female_grade16 AS DECIMAL(10,2))) AS female_grade16, 
                            SUM(CAST(campus_total_grade16 AS DECIMAL(10,2))) AS total_grade16, 
                            SUM(CAST(campus_male_grade17 AS DECIMAL(10,2))) AS male_grade17, 
                            SUM(CAST(campus_female_grade17 AS DECIMAL(10,2))) AS female_grade17, 
                            SUM(CAST(campus_total_grade17 AS DECIMAL(10,2))) AS total_grade17, 
                            SUM(CAST(campus_male_grade18 AS DECIMAL(10,2))) AS male_grade18, 
                            SUM(CAST(campus_female_grade18 AS DECIMAL(10,2))) AS female_grade18, 
                            SUM(CAST(campus_total_grade18 AS DECIMAL(10,2))) AS total_grade18, 
                            SUM(CAST(campus_male_grade19 AS DECIMAL(10,2))) AS male_grade19, 
                            SUM(CAST(campus_female_grade19 AS DECIMAL(10,2))) AS female_grade19, 
                            SUM(CAST(campus_total_grade19 AS DECIMAL(10,2))) AS total_grade19, 
                            SUM(CAST(campus_male_grade20 AS DECIMAL(10,2))) AS male_grade20, 
                            SUM(CAST(campus_female_grade20 AS DECIMAL(10,2))) AS female_grade20, 
                            SUM(CAST(campus_total_grade20 AS DECIMAL(10,2))) AS total_grade20,
                            SUM(CAST(campus_male_grade21 AS DECIMAL(10,2))) AS male_grade21, 
                            SUM(CAST(campus_female_grade21 AS DECIMAL(10,2))) AS female_grade21, 
                            SUM(CAST(campus_total_grade21 AS DECIMAL(10,2))) AS total_grade21,
                            SUM(CAST(campus_male_grade22 AS DECIMAL(10,2))) AS male_grade22, 
                            SUM(CAST(campus_female_grade22 AS DECIMAL(10,2))) AS female_grade22, 
                            SUM(CAST(campus_total_grade22 AS DECIMAL(10,2))) AS total_grade22,
                            SUM(CAST(campus_male_grade23 AS DECIMAL(10,2))) AS male_grade23, 
                            SUM(CAST(campus_female_grade23 AS DECIMAL(10,2))) AS female_grade23, 
                            SUM(CAST(campus_total_grade23 AS DECIMAL(10,2))) AS total_grade23,
                            SUM(CAST(campus_male_grade24 AS DECIMAL(10,2))) AS male_grade24, 
                            SUM(CAST(campus_female_grade24 AS DECIMAL(10,2))) AS female_grade24, 
                            SUM(CAST(campus_total_grade24 AS DECIMAL(10,2))) AS total_grade24,
                            SUM(CAST(campus_male_grade25 AS DECIMAL(10,2))) AS male_grade25, 
                            SUM(CAST(campus_female_grade25 AS DECIMAL(10,2))) AS female_grade25, 
                            SUM(CAST(campus_total_grade25 AS DECIMAL(10,2))) AS total_grade25,
                            SUM(CAST(campus_male_grade26 AS DECIMAL(10,2))) AS male_grade26, 
                            SUM(CAST(campus_female_grade26 AS DECIMAL(10,2))) AS female_grade26, 
                            SUM(CAST(campus_total_grade26 AS DECIMAL(10,2))) AS total_grade26,
                            SUM(CAST(campus_male_grade27 AS DECIMAL(10,2))) AS male_grade27, 
                            SUM(CAST(campus_female_grade27 AS DECIMAL(10,2))) AS female_grade27, 
                            SUM(CAST(campus_total_grade27 AS DECIMAL(10,2))) AS total_grade27,
                            SUM(CAST(campus_male_grade28 AS DECIMAL(10,2))) AS male_grade28, 
                            SUM(CAST(campus_female_grade28 AS DECIMAL(10,2))) AS female_grade28, 
                            SUM(CAST(campus_total_grade28 AS DECIMAL(10,2))) AS total_grade28,
                            SUM(CAST(campus_male_grade29 AS DECIMAL(10,2))) AS male_grade29, 
                            SUM(CAST(campus_female_grade29 AS DECIMAL(10,2))) AS female_grade29, 
                            SUM(CAST(campus_total_grade29 AS DECIMAL(10,2))) AS total_grade29,
                            SUM(CAST(campus_male_grade30 AS DECIMAL(10,2))) AS male_grade30, 
                            SUM(CAST(campus_female_grade30 AS DECIMAL(10,2))) AS female_grade30, 
                            SUM(CAST(campus_total_grade30 AS DECIMAL(10,2))) AS total_grade30,
                            SUM(CAST(campus_male_grade31 AS DECIMAL(10,2))) AS male_grade31, 
                            SUM(CAST(campus_female_grade31 AS DECIMAL(10,2))) AS female_grade31, 
                            SUM(CAST(campus_total_grade31 AS DECIMAL(10,2))) AS total_grade31,
                            SUM(CAST(campus_male_grade32 AS DECIMAL(10,2))) AS male_grade32, 
                            SUM(CAST(campus_female_grade32 AS DECIMAL(10,2))) AS female_grade32, 
                            SUM(CAST(campus_total_grade32 AS DECIMAL(10,2))) AS total_grade32,
                            SUM(CAST(campus_male_grade33 AS DECIMAL(10,2))) AS male_grade33, 
                            SUM(CAST(campus_female_grade33 AS DECIMAL(10,2))) AS female_grade33, 
                            SUM(CAST(campus_total_grade33 AS DECIMAL(10,2))) AS total_grade33
                        FROM (
                            SELECT 
                                MAX(CAST(male_grade1 AS DECIMAL(10,2))) AS campus_male_grade1,
                                MAX(CAST(female_grade1 AS DECIMAL(10,2))) AS campus_female_grade1,
                                MAX(CAST(total_grade1 AS DECIMAL(10,2))) AS campus_total_grade1,
                                MAX(CAST(male_grade2 AS DECIMAL(10,2))) AS campus_male_grade2,
                                MAX(CAST(female_grade2 AS DECIMAL(10,2))) AS campus_female_grade2,
                                MAX(CAST(total_grade2 AS DECIMAL(10,2))) AS campus_total_grade2,
                                MAX(CAST(male_grade3 AS DECIMAL(10,2))) AS campus_male_grade3,
                                MAX(CAST(female_grade3 AS DECIMAL(10,2))) AS campus_female_grade3,
                                MAX(CAST(total_grade3 AS DECIMAL(10,2))) AS campus_total_grade3,
                                MAX(CAST(male_grade4 AS DECIMAL(10,2))) AS campus_male_grade4,
                                MAX(CAST(female_grade4 AS DECIMAL(10,2))) AS campus_female_grade4,
                                MAX(CAST(total_grade4 AS DECIMAL(10,2))) AS campus_total_grade4,
                                MAX(CAST(male_grade5 AS DECIMAL(10,2))) AS campus_male_grade5,
                                MAX(CAST(female_grade5 AS DECIMAL(10,2))) AS campus_female_grade5,
                                MAX(CAST(total_grade5 AS DECIMAL(10,2))) AS campus_total_grade5,
                                MAX(CAST(male_grade6 AS DECIMAL(10,2))) AS campus_male_grade6,
                                MAX(CAST(female_grade6 AS DECIMAL(10,2))) AS campus_female_grade6,
                                MAX(CAST(total_grade6 AS DECIMAL(10,2))) AS campus_total_grade6,
                                MAX(CAST(male_grade7 AS DECIMAL(10,2))) AS campus_male_grade7,
                                MAX(CAST(female_grade7 AS DECIMAL(10,2))) AS campus_female_grade7,
                                MAX(CAST(total_grade7 AS DECIMAL(10,2))) AS campus_total_grade7,
                                MAX(CAST(male_grade8 AS DECIMAL(10,2))) AS campus_male_grade8,
                                MAX(CAST(female_grade8 AS DECIMAL(10,2))) AS campus_female_grade8,
                                MAX(CAST(total_grade8 AS DECIMAL(10,2))) AS campus_total_grade8,
                                MAX(CAST(male_grade9 AS DECIMAL(10,2))) AS campus_male_grade9,
                                MAX(CAST(female_grade9 AS DECIMAL(10,2))) AS campus_female_grade9,
                                MAX(CAST(total_grade9 AS DECIMAL(10,2))) AS campus_total_grade9,
                                MAX(CAST(male_grade10 AS DECIMAL(10,2))) AS campus_male_grade10,
                                MAX(CAST(female_grade10 AS DECIMAL(10,2))) AS campus_female_grade10,
                                MAX(CAST(total_grade10 AS DECIMAL(10,2))) AS campus_total_grade10,
                                MAX(CAST(male_grade11 AS DECIMAL(10,2))) AS campus_male_grade11,
                                MAX(CAST(female_grade11 AS DECIMAL(10,2))) AS campus_female_grade11,
                                MAX(CAST(total_grade11 AS DECIMAL(10,2))) AS campus_total_grade11,
                                MAX(CAST(male_grade12 AS DECIMAL(10,2))) AS campus_male_grade12,
                                MAX(CAST(female_grade12 AS DECIMAL(10,2))) AS campus_female_grade12,
                                MAX(CAST(total_grade12 AS DECIMAL(10,2))) AS campus_total_grade12,
                                MAX(CAST(male_grade13 AS DECIMAL(10,2))) AS campus_male_grade13,
                                MAX(CAST(female_grade13 AS DECIMAL(10,2))) AS campus_female_grade13,
                                MAX(CAST(total_grade13 AS DECIMAL(10,2))) AS campus_total_grade13,
                                MAX(CAST(male_grade14 AS DECIMAL(10,2))) AS campus_male_grade14,
                                MAX(CAST(female_grade14 AS DECIMAL(10,2))) AS campus_female_grade14,
                                MAX(CAST(total_grade14 AS DECIMAL(10,2))) AS campus_total_grade14,
                                MAX(CAST(male_grade15 AS DECIMAL(10,2))) AS campus_male_grade15,
                                MAX(CAST(female_grade15 AS DECIMAL(10,2))) AS campus_female_grade15,
                                MAX(CAST(total_grade15 AS DECIMAL(10,2))) AS campus_total_grade15,
                                MAX(CAST(male_grade16 AS DECIMAL(10,2))) AS campus_male_grade16,
                                MAX(CAST(female_grade16 AS DECIMAL(10,2))) AS campus_female_grade16,
                                MAX(CAST(total_grade16 AS DECIMAL(10,2))) AS campus_total_grade16,
                                MAX(CAST(male_grade17 AS DECIMAL(10,2))) AS campus_male_grade17,
                                MAX(CAST(female_grade17 AS DECIMAL(10,2))) AS campus_female_grade17,
                                MAX(CAST(total_grade17 AS DECIMAL(10,2))) AS campus_total_grade17,
                                MAX(CAST(male_grade18 AS DECIMAL(10,2))) AS campus_male_grade18,
                                MAX(CAST(female_grade18 AS DECIMAL(10,2))) AS campus_female_grade18,
                                MAX(CAST(total_grade18 AS DECIMAL(10,2))) AS campus_total_grade18,
                                MAX(CAST(male_grade19 AS DECIMAL(10,2))) AS campus_male_grade19,
                                MAX(CAST(female_grade19 AS DECIMAL(10,2))) AS campus_female_grade19,
                                MAX(CAST(total_grade19 AS DECIMAL(10,2))) AS campus_total_grade19,
                                MAX(CAST(male_grade20 AS DECIMAL(10,2))) AS campus_male_grade20,
                                MAX(CAST(female_grade20 AS DECIMAL(10,2))) AS campus_female_grade20,
                                MAX(CAST(total_grade20 AS DECIMAL(10,2))) AS campus_total_grade20,
                                MAX(CAST(male_grade21 AS DECIMAL(10,2))) AS campus_male_grade21,
                                MAX(CAST(female_grade21 AS DECIMAL(10,2))) AS campus_female_grade21,
                                MAX(CAST(total_grade21 AS DECIMAL(10,2))) AS campus_total_grade21,
                                MAX(CAST(male_grade22 AS DECIMAL(10,2))) AS campus_male_grade22,
                                MAX(CAST(female_grade22 AS DECIMAL(10,2))) AS campus_female_grade22,
                                MAX(CAST(total_grade22 AS DECIMAL(10,2))) AS campus_total_grade22,
                                MAX(CAST(male_grade23 AS DECIMAL(10,2))) AS campus_male_grade23,
                                MAX(CAST(female_grade23 AS DECIMAL(10,2))) AS campus_female_grade23,
                                MAX(CAST(total_grade23 AS DECIMAL(10,2))) AS campus_total_grade23,
                                MAX(CAST(male_grade24 AS DECIMAL(10,2))) AS campus_male_grade24,
                                MAX(CAST(female_grade24 AS DECIMAL(10,2))) AS campus_female_grade24,
                                MAX(CAST(total_grade24 AS DECIMAL(10,2))) AS campus_total_grade24,
                                MAX(CAST(male_grade25 AS DECIMAL(10,2))) AS campus_male_grade25,
                                MAX(CAST(female_grade25 AS DECIMAL(10,2))) AS campus_female_grade25,
                                MAX(CAST(total_grade25 AS DECIMAL(10,2))) AS campus_total_grade25,
                                MAX(CAST(male_grade26 AS DECIMAL(10,2))) AS campus_male_grade26,
                                MAX(CAST(female_grade26 AS DECIMAL(10,2))) AS campus_female_grade26,
                                MAX(CAST(total_grade26 AS DECIMAL(10,2))) AS campus_total_grade26,
                                MAX(CAST(male_grade27 AS DECIMAL(10,2))) AS campus_male_grade27,
                                MAX(CAST(female_grade27 AS DECIMAL(10,2))) AS campus_female_grade27,
                                MAX(CAST(total_grade27 AS DECIMAL(10,2))) AS campus_total_grade27,
                                MAX(CAST(male_grade28 AS DECIMAL(10,2))) AS campus_male_grade28,
                                MAX(CAST(female_grade28 AS DECIMAL(10,2))) AS campus_female_grade28,
                                MAX(CAST(total_grade28 AS DECIMAL(10,2))) AS campus_total_grade28,
                                MAX(CAST(male_grade29 AS DECIMAL(10,2))) AS campus_male_grade29,
                                MAX(CAST(female_grade29 AS DECIMAL(10,2))) AS campus_female_grade29,
                                MAX(CAST(total_grade29 AS DECIMAL(10,2))) AS campus_total_grade29,
                                MAX(CAST(male_grade30 AS DECIMAL(10,2))) AS campus_male_grade30,
                                MAX(CAST(female_grade30 AS DECIMAL(10,2))) AS campus_female_grade30,
                                MAX(CAST(total_grade30 AS DECIMAL(10,2))) AS campus_total_grade30,
                                MAX(CAST(male_grade31 AS DECIMAL(10,2))) AS campus_male_grade31,
                                MAX(CAST(female_grade31 AS DECIMAL(10,2))) AS campus_female_grade31,
                                MAX(CAST(total_grade31 AS DECIMAL(10,2))) AS campus_total_grade31,
                                MAX(CAST(male_grade32 AS DECIMAL(10,2))) AS campus_male_grade32,
                                MAX(CAST(female_grade32 AS DECIMAL(10,2))) AS campus_female_grade32,
                                MAX(CAST(total_grade32 AS DECIMAL(10,2))) AS campus_total_grade32,
                                MAX(CAST(male_grade33 AS DECIMAL(10,2))) AS campus_male_grade33,
                                MAX(CAST(female_grade33 AS DECIMAL(10,2))) AS campus_female_grade33,
                                MAX(CAST(total_grade33 AS DECIMAL(10,2))) AS campus_total_grade33
                        FROM tb_track_pay_gender 
                            WHERE sdg_ID = 8 AND created_year = ?
                            GROUP BY campus, created_year
                        ) AS campus_aggregated";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(CAST(campus_male_grade1 AS DECIMAL(10,2))) AS male_grade1, 
                            SUM(CAST(campus_female_grade1 AS DECIMAL(10,2))) AS female_grade1, 
                            SUM(CAST(campus_total_grade1 AS DECIMAL(10,2))) AS total_grade1,
                            SUM(CAST(campus_male_grade2 AS DECIMAL(10,2))) AS male_grade2, 
                            SUM(CAST(campus_female_grade2 AS DECIMAL(10,2))) AS female_grade2, 
                            SUM(CAST(campus_total_grade2 AS DECIMAL(10,2))) AS total_grade2,
                            SUM(CAST(campus_male_grade3 AS DECIMAL(10,2))) AS male_grade3, 
                            SUM(CAST(campus_female_grade3 AS DECIMAL(10,2))) AS female_grade3, 
                            SUM(CAST(campus_total_grade3 AS DECIMAL(10,2))) AS total_grade3, 
                            SUM(CAST(campus_male_grade4 AS DECIMAL(10,2))) AS male_grade4, 
                            SUM(CAST(campus_female_grade4 AS DECIMAL(10,2))) AS female_grade4, 
                            SUM(CAST(campus_total_grade4 AS DECIMAL(10,2))) AS total_grade4, 
                            SUM(CAST(campus_male_grade5 AS DECIMAL(10,2))) AS male_grade5, 
                            SUM(CAST(campus_female_grade5 AS DECIMAL(10,2))) AS female_grade5, 
                            SUM(CAST(campus_total_grade5 AS DECIMAL(10,2))) AS total_grade5, 
                            SUM(CAST(campus_male_grade6 AS DECIMAL(10,2))) AS male_grade6, 
                            SUM(CAST(campus_female_grade6 AS DECIMAL(10,2))) AS female_grade6, 
                            SUM(CAST(campus_total_grade6 AS DECIMAL(10,2))) AS total_grade6, 
                            SUM(CAST(campus_male_grade7 AS DECIMAL(10,2))) AS male_grade7, 
                            SUM(CAST(campus_female_grade7 AS DECIMAL(10,2))) AS female_grade7, 
                            SUM(CAST(campus_total_grade7 AS DECIMAL(10,2))) AS total_grade7, 
                            SUM(CAST(campus_male_grade8 AS DECIMAL(10,2))) AS male_grade8, 
                            SUM(CAST(campus_female_grade8 AS DECIMAL(10,2))) AS female_grade8, 
                            SUM(CAST(campus_total_grade8 AS DECIMAL(10,2))) AS total_grade8, 
                            SUM(CAST(campus_male_grade9 AS DECIMAL(10,2))) AS male_grade9, 
                            SUM(CAST(campus_female_grade9 AS DECIMAL(10,2))) AS female_grade9, 
                            SUM(CAST(campus_total_grade9 AS DECIMAL(10,2))) AS total_grade9, 
                            SUM(CAST(campus_male_grade10 AS DECIMAL(10,2))) AS male_grade10, 
                            SUM(CAST(campus_female_grade10 AS DECIMAL(10,2))) AS female_grade10, 
                            SUM(CAST(campus_total_grade10 AS DECIMAL(10,2))) AS total_grade10,
                            SUM(CAST(campus_male_grade11 AS DECIMAL(10,2))) AS male_grade11, 
                            SUM(CAST(campus_female_grade11 AS DECIMAL(10,2))) AS female_grade11, 
                            SUM(CAST(campus_total_grade11 AS DECIMAL(10,2))) AS total_grade11,
                            SUM(CAST(campus_male_grade12 AS DECIMAL(10,2))) AS male_grade12, 
                            SUM(CAST(campus_female_grade12 AS DECIMAL(10,2))) AS female_grade12, 
                            SUM(CAST(campus_total_grade12 AS DECIMAL(10,2))) AS total_grade12,
                            SUM(CAST(campus_male_grade13 AS DECIMAL(10,2))) AS male_grade13, 
                            SUM(CAST(campus_female_grade13 AS DECIMAL(10,2))) AS female_grade13, 
                            SUM(CAST(campus_total_grade13 AS DECIMAL(10,2))) AS total_grade13, 
                            SUM(CAST(campus_male_grade14 AS DECIMAL(10,2))) AS male_grade14, 
                            SUM(CAST(campus_female_grade14 AS DECIMAL(10,2))) AS female_grade14, 
                            SUM(CAST(campus_total_grade14 AS DECIMAL(10,2))) AS total_grade14, 
                            SUM(CAST(campus_male_grade15 AS DECIMAL(10,2))) AS male_grade15, 
                            SUM(CAST(campus_female_grade15 AS DECIMAL(10,2))) AS female_grade15, 
                            SUM(CAST(campus_total_grade15 AS DECIMAL(10,2))) AS total_grade15, 
                            SUM(CAST(campus_male_grade16 AS DECIMAL(10,2))) AS male_grade16, 
                            SUM(CAST(campus_female_grade16 AS DECIMAL(10,2))) AS female_grade16, 
                            SUM(CAST(campus_total_grade16 AS DECIMAL(10,2))) AS total_grade16, 
                            SUM(CAST(campus_male_grade17 AS DECIMAL(10,2))) AS male_grade17, 
                            SUM(CAST(campus_female_grade17 AS DECIMAL(10,2))) AS female_grade17, 
                            SUM(CAST(campus_total_grade17 AS DECIMAL(10,2))) AS total_grade17, 
                            SUM(CAST(campus_male_grade18 AS DECIMAL(10,2))) AS male_grade18, 
                            SUM(CAST(campus_female_grade18 AS DECIMAL(10,2))) AS female_grade18, 
                            SUM(CAST(campus_total_grade18 AS DECIMAL(10,2))) AS total_grade18, 
                            SUM(CAST(campus_male_grade19 AS DECIMAL(10,2))) AS male_grade19, 
                            SUM(CAST(campus_female_grade19 AS DECIMAL(10,2))) AS female_grade19, 
                            SUM(CAST(campus_total_grade19 AS DECIMAL(10,2))) AS total_grade19, 
                            SUM(CAST(campus_male_grade20 AS DECIMAL(10,2))) AS male_grade20, 
                            SUM(CAST(campus_female_grade20 AS DECIMAL(10,2))) AS female_grade20, 
                            SUM(CAST(campus_total_grade20 AS DECIMAL(10,2))) AS total_grade20,
                            SUM(CAST(campus_male_grade21 AS DECIMAL(10,2))) AS male_grade21, 
                            SUM(CAST(campus_female_grade21 AS DECIMAL(10,2))) AS female_grade21, 
                            SUM(CAST(campus_total_grade21 AS DECIMAL(10,2))) AS total_grade21,
                            SUM(CAST(campus_male_grade22 AS DECIMAL(10,2))) AS male_grade22, 
                            SUM(CAST(campus_female_grade22 AS DECIMAL(10,2))) AS female_grade22, 
                            SUM(CAST(campus_total_grade22 AS DECIMAL(10,2))) AS total_grade22,
                            SUM(CAST(campus_male_grade23 AS DECIMAL(10,2))) AS male_grade23, 
                            SUM(CAST(campus_female_grade23 AS DECIMAL(10,2))) AS female_grade23, 
                            SUM(CAST(campus_total_grade23 AS DECIMAL(10,2))) AS total_grade23,
                            SUM(CAST(campus_male_grade24 AS DECIMAL(10,2))) AS male_grade24, 
                            SUM(CAST(campus_female_grade24 AS DECIMAL(10,2))) AS female_grade24, 
                            SUM(CAST(campus_total_grade24 AS DECIMAL(10,2))) AS total_grade24,
                            SUM(CAST(campus_male_grade25 AS DECIMAL(10,2))) AS male_grade25, 
                            SUM(CAST(campus_female_grade25 AS DECIMAL(10,2))) AS female_grade25, 
                            SUM(CAST(campus_total_grade25 AS DECIMAL(10,2))) AS total_grade25,
                            SUM(CAST(campus_male_grade26 AS DECIMAL(10,2))) AS male_grade26, 
                            SUM(CAST(campus_female_grade26 AS DECIMAL(10,2))) AS female_grade26, 
                            SUM(CAST(campus_total_grade26 AS DECIMAL(10,2))) AS total_grade26,
                            SUM(CAST(campus_male_grade27 AS DECIMAL(10,2))) AS male_grade27, 
                            SUM(CAST(campus_female_grade27 AS DECIMAL(10,2))) AS female_grade27, 
                            SUM(CAST(campus_total_grade27 AS DECIMAL(10,2))) AS total_grade27,
                            SUM(CAST(campus_male_grade28 AS DECIMAL(10,2))) AS male_grade28, 
                            SUM(CAST(campus_female_grade28 AS DECIMAL(10,2))) AS female_grade28, 
                            SUM(CAST(campus_total_grade28 AS DECIMAL(10,2))) AS total_grade28,
                            SUM(CAST(campus_male_grade29 AS DECIMAL(10,2))) AS male_grade29, 
                            SUM(CAST(campus_female_grade29 AS DECIMAL(10,2))) AS female_grade29, 
                            SUM(CAST(campus_total_grade29 AS DECIMAL(10,2))) AS total_grade29,
                            SUM(CAST(campus_male_grade30 AS DECIMAL(10,2))) AS male_grade30, 
                            SUM(CAST(campus_female_grade30 AS DECIMAL(10,2))) AS female_grade30, 
                            SUM(CAST(campus_total_grade30 AS DECIMAL(10,2))) AS total_grade30,
                            SUM(CAST(campus_male_grade31 AS DECIMAL(10,2))) AS male_grade31, 
                            SUM(CAST(campus_female_grade31 AS DECIMAL(10,2))) AS female_grade31, 
                            SUM(CAST(campus_total_grade31 AS DECIMAL(10,2))) AS total_grade31,
                            SUM(CAST(campus_male_grade32 AS DECIMAL(10,2))) AS male_grade32, 
                            SUM(CAST(campus_female_grade32 AS DECIMAL(10,2))) AS female_grade32, 
                            SUM(CAST(campus_total_grade32 AS DECIMAL(10,2))) AS total_grade32,
                            SUM(CAST(campus_male_grade33 AS DECIMAL(10,2))) AS male_grade33, 
                            SUM(CAST(campus_female_grade33 AS DECIMAL(10,2))) AS female_grade33, 
                            SUM(CAST(campus_total_grade33 AS DECIMAL(10,2))) AS total_grade33
                        FROM (
                            SELECT 
                                MAX(CAST(male_grade1 AS DECIMAL(10,2))) AS campus_male_grade1,
                                MAX(CAST(female_grade1 AS DECIMAL(10,2))) AS campus_female_grade1,
                                MAX(CAST(total_grade1 AS DECIMAL(10,2))) AS campus_total_grade1,
                                MAX(CAST(male_grade2 AS DECIMAL(10,2))) AS campus_male_grade2,
                                MAX(CAST(female_grade2 AS DECIMAL(10,2))) AS campus_female_grade2,
                                MAX(CAST(total_grade2 AS DECIMAL(10,2))) AS campus_total_grade2,
                                MAX(CAST(male_grade3 AS DECIMAL(10,2))) AS campus_male_grade3,
                                MAX(CAST(female_grade3 AS DECIMAL(10,2))) AS campus_female_grade3,
                                MAX(CAST(total_grade3 AS DECIMAL(10,2))) AS campus_total_grade3,
                                MAX(CAST(male_grade4 AS DECIMAL(10,2))) AS campus_male_grade4,
                                MAX(CAST(female_grade4 AS DECIMAL(10,2))) AS campus_female_grade4,
                                MAX(CAST(total_grade4 AS DECIMAL(10,2))) AS campus_total_grade4,
                                MAX(CAST(male_grade5 AS DECIMAL(10,2))) AS campus_male_grade5,
                                MAX(CAST(female_grade5 AS DECIMAL(10,2))) AS campus_female_grade5,
                                MAX(CAST(total_grade5 AS DECIMAL(10,2))) AS campus_total_grade5,
                                MAX(CAST(male_grade6 AS DECIMAL(10,2))) AS campus_male_grade6,
                                MAX(CAST(female_grade6 AS DECIMAL(10,2))) AS campus_female_grade6,
                                MAX(CAST(total_grade6 AS DECIMAL(10,2))) AS campus_total_grade6,
                                MAX(CAST(male_grade7 AS DECIMAL(10,2))) AS campus_male_grade7,
                                MAX(CAST(female_grade7 AS DECIMAL(10,2))) AS campus_female_grade7,
                                MAX(CAST(total_grade7 AS DECIMAL(10,2))) AS campus_total_grade7,
                                MAX(CAST(male_grade8 AS DECIMAL(10,2))) AS campus_male_grade8,
                                MAX(CAST(female_grade8 AS DECIMAL(10,2))) AS campus_female_grade8,
                                MAX(CAST(total_grade8 AS DECIMAL(10,2))) AS campus_total_grade8,
                                MAX(CAST(male_grade9 AS DECIMAL(10,2))) AS campus_male_grade9,
                                MAX(CAST(female_grade9 AS DECIMAL(10,2))) AS campus_female_grade9,
                                MAX(CAST(total_grade9 AS DECIMAL(10,2))) AS campus_total_grade9,
                                MAX(CAST(male_grade10 AS DECIMAL(10,2))) AS campus_male_grade10,
                                MAX(CAST(female_grade10 AS DECIMAL(10,2))) AS campus_female_grade10,
                                MAX(CAST(total_grade10 AS DECIMAL(10,2))) AS campus_total_grade10,
                                MAX(CAST(male_grade11 AS DECIMAL(10,2))) AS campus_male_grade11,
                                MAX(CAST(female_grade11 AS DECIMAL(10,2))) AS campus_female_grade11,
                                MAX(CAST(total_grade11 AS DECIMAL(10,2))) AS campus_total_grade11,
                                MAX(CAST(male_grade12 AS DECIMAL(10,2))) AS campus_male_grade12,
                                MAX(CAST(female_grade12 AS DECIMAL(10,2))) AS campus_female_grade12,
                                MAX(CAST(total_grade12 AS DECIMAL(10,2))) AS campus_total_grade12,
                                MAX(CAST(male_grade13 AS DECIMAL(10,2))) AS campus_male_grade13,
                                MAX(CAST(female_grade13 AS DECIMAL(10,2))) AS campus_female_grade13,
                                MAX(CAST(total_grade13 AS DECIMAL(10,2))) AS campus_total_grade13,
                                MAX(CAST(male_grade14 AS DECIMAL(10,2))) AS campus_male_grade14,
                                MAX(CAST(female_grade14 AS DECIMAL(10,2))) AS campus_female_grade14,
                                MAX(CAST(total_grade14 AS DECIMAL(10,2))) AS campus_total_grade14,
                                MAX(CAST(male_grade15 AS DECIMAL(10,2))) AS campus_male_grade15,
                                MAX(CAST(female_grade15 AS DECIMAL(10,2))) AS campus_female_grade15,
                                MAX(CAST(total_grade15 AS DECIMAL(10,2))) AS campus_total_grade15,
                                MAX(CAST(male_grade16 AS DECIMAL(10,2))) AS campus_male_grade16,
                                MAX(CAST(female_grade16 AS DECIMAL(10,2))) AS campus_female_grade16,
                                MAX(CAST(total_grade16 AS DECIMAL(10,2))) AS campus_total_grade16,
                                MAX(CAST(male_grade17 AS DECIMAL(10,2))) AS campus_male_grade17,
                                MAX(CAST(female_grade17 AS DECIMAL(10,2))) AS campus_female_grade17,
                                MAX(CAST(total_grade17 AS DECIMAL(10,2))) AS campus_total_grade17,
                                MAX(CAST(male_grade18 AS DECIMAL(10,2))) AS campus_male_grade18,
                                MAX(CAST(female_grade18 AS DECIMAL(10,2))) AS campus_female_grade18,
                                MAX(CAST(total_grade18 AS DECIMAL(10,2))) AS campus_total_grade18,
                                MAX(CAST(male_grade19 AS DECIMAL(10,2))) AS campus_male_grade19,
                                MAX(CAST(female_grade19 AS DECIMAL(10,2))) AS campus_female_grade19,
                                MAX(CAST(total_grade19 AS DECIMAL(10,2))) AS campus_total_grade19,
                                MAX(CAST(male_grade20 AS DECIMAL(10,2))) AS campus_male_grade20,
                                MAX(CAST(female_grade20 AS DECIMAL(10,2))) AS campus_female_grade20,
                                MAX(CAST(total_grade20 AS DECIMAL(10,2))) AS campus_total_grade20,
                                MAX(CAST(male_grade21 AS DECIMAL(10,2))) AS campus_male_grade21,
                                MAX(CAST(female_grade21 AS DECIMAL(10,2))) AS campus_female_grade21,
                                MAX(CAST(total_grade21 AS DECIMAL(10,2))) AS campus_total_grade21,
                                MAX(CAST(male_grade22 AS DECIMAL(10,2))) AS campus_male_grade22,
                                MAX(CAST(female_grade22 AS DECIMAL(10,2))) AS campus_female_grade22,
                                MAX(CAST(total_grade22 AS DECIMAL(10,2))) AS campus_total_grade22,
                                MAX(CAST(male_grade23 AS DECIMAL(10,2))) AS campus_male_grade23,
                                MAX(CAST(female_grade23 AS DECIMAL(10,2))) AS campus_female_grade23,
                                MAX(CAST(total_grade23 AS DECIMAL(10,2))) AS campus_total_grade23,
                                MAX(CAST(male_grade24 AS DECIMAL(10,2))) AS campus_male_grade24,
                                MAX(CAST(female_grade24 AS DECIMAL(10,2))) AS campus_female_grade24,
                                MAX(CAST(total_grade24 AS DECIMAL(10,2))) AS campus_total_grade24,
                                MAX(CAST(male_grade25 AS DECIMAL(10,2))) AS campus_male_grade25,
                                MAX(CAST(female_grade25 AS DECIMAL(10,2))) AS campus_female_grade25,
                                MAX(CAST(total_grade25 AS DECIMAL(10,2))) AS campus_total_grade25,
                                MAX(CAST(male_grade26 AS DECIMAL(10,2))) AS campus_male_grade26,
                                MAX(CAST(female_grade26 AS DECIMAL(10,2))) AS campus_female_grade26,
                                MAX(CAST(total_grade26 AS DECIMAL(10,2))) AS campus_total_grade26,
                                MAX(CAST(male_grade27 AS DECIMAL(10,2))) AS campus_male_grade27,
                                MAX(CAST(female_grade27 AS DECIMAL(10,2))) AS campus_female_grade27,
                                MAX(CAST(total_grade27 AS DECIMAL(10,2))) AS campus_total_grade27,
                                MAX(CAST(male_grade28 AS DECIMAL(10,2))) AS campus_male_grade28,
                                MAX(CAST(female_grade28 AS DECIMAL(10,2))) AS campus_female_grade28,
                                MAX(CAST(total_grade28 AS DECIMAL(10,2))) AS campus_total_grade28,
                                MAX(CAST(male_grade29 AS DECIMAL(10,2))) AS campus_male_grade29,
                                MAX(CAST(female_grade29 AS DECIMAL(10,2))) AS campus_female_grade29,
                                MAX(CAST(total_grade29 AS DECIMAL(10,2))) AS campus_total_grade29,
                                MAX(CAST(male_grade30 AS DECIMAL(10,2))) AS campus_male_grade30,
                                MAX(CAST(female_grade30 AS DECIMAL(10,2))) AS campus_female_grade30,
                                MAX(CAST(total_grade30 AS DECIMAL(10,2))) AS campus_total_grade30,
                                MAX(CAST(male_grade31 AS DECIMAL(10,2))) AS campus_male_grade31,
                                MAX(CAST(female_grade31 AS DECIMAL(10,2))) AS campus_female_grade31,
                                MAX(CAST(total_grade31 AS DECIMAL(10,2))) AS campus_total_grade31,
                                MAX(CAST(male_grade32 AS DECIMAL(10,2))) AS campus_male_grade32,
                                MAX(CAST(female_grade32 AS DECIMAL(10,2))) AS campus_female_grade32,
                                MAX(CAST(total_grade32 AS DECIMAL(10,2))) AS campus_total_grade32,
                                MAX(CAST(male_grade33 AS DECIMAL(10,2))) AS campus_male_grade33,
                                MAX(CAST(female_grade33 AS DECIMAL(10,2))) AS campus_female_grade33,
                                MAX(CAST(total_grade33 AS DECIMAL(10,2))) AS campus_total_grade33
                        FROM tb_track_pay_gender 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            GROUP BY campus, created_year
                        ) AS campus_aggregated";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                
                // Add data for each salary grade (1-33)
                for ($i = 1; $i <= 33; $i++) {
                    $male_var = "male_grade" . $i;
                    $female_var = "female_grade" . $i;
                    $total_var = "total_grade" . $i;
                    
                    $data[] = [
                        'salary_grade' => 'SG ' . $i,
                        'male' => $row[$male_var] ?? 0,
                        'female' => $row[$female_var] ?? 0,
                        'total' => $row[$total_var] ?? 0
                    ];
                }
                
            }
            break;
            
        case '8.2.9':
            // Employment Practice Appeal Process - PPA Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_appeal_content 
                        WHERE sdg_ID = 8 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            ppa_title as title,
                            short_decsription as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_appeal_content 
                        WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?";
                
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
            
        case '8.3.1':
            // Employee Population
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total number of employees' as category,
                            SUM(male_employee) as male,
                            SUM(female_employee) as female,
                            SUM(total_employee) as total
                        FROM tb_employee_population 
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Total number of teaching staff' as category,
                            SUM(male_teach_staff) as male,
                            SUM(female_teach_staff) as female,
                            SUM(total_teach_staff) as total
                        FROM tb_employee_population 
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Total number of non-teaching staff' as category,
                            SUM(male_non_teach) as male,
                            SUM(female_non_teach) as female,
                            SUM(total_non_teach) as total
                        FROM tb_employee_population 
                        WHERE created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $year, $year, $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Total number of employees' as category,
                            SUM(male_employee) as male,
                            SUM(female_employee) as female,
                            SUM(total_employee) as total
                        FROM tb_employee_population 
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Total number of teaching staff' as category,
                            SUM(male_teach_staff) as male,
                            SUM(female_teach_staff) as female,
                            SUM(total_teach_staff) as total
                        FROM tb_employee_population 
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Total number of non-teaching staff' as category,
                            SUM(male_non_teach) as male,
                            SUM(female_non_teach) as female,
                            SUM(total_non_teach) as total
                        FROM tb_employee_population 
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
                $stmt->execute();
                $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'male' => $row['male'],
                    'female' => $row['female'],
                    'total' => $row['total']
                ];
            }
            
            break;
            
        case '8.3.2':
            // Campus Expenditure - Summary and Breakdown
            $section = $_GET['section'] ?? '';
            
            if ($section === 'summary') {
                // Campus Expenditure Summary
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Approved campus total budget' as category,
                                SUM(campus_approved_budget) as amount
                            FROM (
                                SELECT MAX(approved_budget) AS campus_approved_budget
                            FROM tb_campus_expenditure 
                            WHERE sdg_ID = 8 AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated
                            UNION ALL
                            SELECT 
                                'Total campus expenditure' as category,
                                SUM(campus_total_expenditure) as amount
                            FROM (
                                SELECT MAX(total_expenditure) AS campus_total_expenditure
                            FROM tb_campus_expenditure 
                                WHERE sdg_ID = 8 AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ss", $year, $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Approved campus total budget' as category,
                                SUM(campus_approved_budget) as amount
                            FROM (
                                SELECT MAX(approved_budget) AS campus_approved_budget
                            FROM tb_campus_expenditure 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated
                            UNION ALL
                            SELECT 
                                'Total campus expenditure' as category,
                                SUM(campus_total_expenditure) as amount
                            FROM (
                                SELECT MAX(total_expenditure) AS campus_total_expenditure
                            FROM tb_campus_expenditure 
                                WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                $stmt->execute();
                $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                        'category' => $row['category'],
                        'amount' => number_format($row['amount'], 2)
                    ];
                }
            } else {
                // Breakdown of Expenditure (default)
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Personnel Services' as expenditure_type,
                                SUM(campus_personnel_services) as amount
                            FROM (
                                SELECT MAX(personnel_services) AS campus_personnel_services
                            FROM tb_campus_expenditure 
                            WHERE sdg_ID = 8 AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated
                            UNION ALL
                            SELECT 
                                'MOOE' as expenditure_type,
                                SUM(campus_mooe) as amount
                            FROM (
                                SELECT MAX(mooe) AS campus_mooe
                            FROM tb_campus_expenditure 
                            WHERE sdg_ID = 8 AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated
                            UNION ALL
                            SELECT 
                                'Capital Expenditure' as expenditure_type,
                                SUM(campus_capital_expenditure) as amount
                            FROM (
                                SELECT MAX(capital_expenditure) AS campus_capital_expenditure
                            FROM tb_campus_expenditure 
                                WHERE sdg_ID = 8 AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sss", $year, $year, $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Personnel Services' as expenditure_type,
                                SUM(campus_personnel_services) as amount
                            FROM (
                                SELECT MAX(personnel_services) AS campus_personnel_services
                            FROM tb_campus_expenditure 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated
                            UNION ALL
                            SELECT 
                                'MOOE' as expenditure_type,
                                SUM(campus_mooe) as amount
                            FROM (
                                SELECT MAX(mooe) AS campus_mooe
                            FROM tb_campus_expenditure 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated
                            UNION ALL
                            SELECT 
                                'Capital Expenditure' as expenditure_type,
                                SUM(campus_capital_expenditure) as amount
                            FROM (
                                SELECT MAX(capital_expenditure) AS campus_capital_expenditure
                            FROM tb_campus_expenditure 
                                WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                                GROUP BY campus, created_year
                            ) AS campus_aggregated";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                $stmt->execute();
                $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'expenditure_type' => $row['expenditure_type'],
                        'amount' => number_format($row['amount'], 2)
                    ];
                }
            }
            break;
            
        case '8.3.3':
            // Campus Expenditure per Employee
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Campus expenditure per capita (month)' as category,
                            SUM(campus_expenditure_monthly_agg) as amount
                        FROM (
                            SELECT MAX(campus_expenditure_monthly) AS campus_expenditure_monthly_agg
                        FROM tb_campus_expenditure_employee 
                        WHERE sdg_ID = 8 AND created_year = ?
                            GROUP BY campus, created_year
                        ) AS campus_aggregated
                        UNION ALL
                        SELECT 
                            'Campus expenditure per capita (annum)' as category,
                            SUM(campus_expenditure_annually_agg) as amount
                        FROM (
                            SELECT MAX(campus_expenditure_annually) AS campus_expenditure_annually_agg
                        FROM tb_campus_expenditure_employee 
                            WHERE sdg_ID = 8 AND created_year = ?
                            GROUP BY campus, created_year
                        ) AS campus_aggregated";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $year, $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            'Campus expenditure per capita (month)' as category,
                            SUM(campus_expenditure_monthly_agg) as amount
                        FROM (
                            SELECT MAX(campus_expenditure_monthly) AS campus_expenditure_monthly_agg
                        FROM tb_campus_expenditure_employee 
                        WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            GROUP BY campus, created_year
                        ) AS campus_aggregated
                        UNION ALL
                        SELECT 
                            'Campus expenditure per capita (annum)' as category,
                            SUM(campus_expenditure_annually_agg) as amount
                        FROM (
                            SELECT MAX(campus_expenditure_annually) AS campus_expenditure_annually_agg
                        FROM tb_campus_expenditure_employee 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            GROUP BY campus, created_year
                        ) AS campus_aggregated";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'amount' => number_format($row['amount'], 2)
                ];
            }
            break;
            
        case '8.4.1':
            // Proportion of OJT Students - Breakdown and Percentage
            $section = $_GET['section'] ?? '';
            
            if ($section === 'percentage') {
                // Percentage of Students with Work Placements
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Students with work placements over a month (OJT)' as description,
                                CONCAT(ROUND(AVG(percentage_with_work_placements), 2)) as percentage
                            FROM tb_ojt_incampus 
                            WHERE created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Students with work placements over a month (OJT)' as description,
                                CONCAT(ROUND(AVG(percentage_with_work_placements), 2)) as percentage
                            FROM tb_ojt_incampus 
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
                        'description' => $row['description'],
                        'percentage' => $row['percentage']
                    ];
                }
            } else {
                // OJT Students Breakdown (default)
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'OJTs working inside the campus' as category,
                                SUM(male_ojts_inside_campus) as male,
                                SUM(female_ojts_inside_campus) as female,
                                SUM(ojts_inside_campus) as total
                            FROM tb_ojt_incampus 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'OJTs working in outside organizations' as category,
                                SUM(male_ojts_outside_orgs) as male,
                                SUM(female_ojts_outside_orgs) as female,
                                SUM(ojts_outside_orgs) as total
                            FROM tb_ojt_incampus 
                            WHERE created_year = ?
                            UNION ALL
                            SELECT 
                                'OJTs working in both inside and outside orgs' as category,
                                SUM(male_ojts_both_orgs) as male,
                                SUM(female_ojts_both_orgs) as female,
                                SUM(ojts_both_orgs) as total
                            FROM tb_ojt_incampus 
                            WHERE created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sss", $year, $year, $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'OJTs working inside the campus' as category,
                                SUM(male_ojts_inside_campus) as male,
                                SUM(female_ojts_inside_campus) as female,
                                SUM(ojts_inside_campus) as total
                            FROM tb_ojt_incampus 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'OJTs working in outside organizations' as category,
                                SUM(male_ojts_outside_orgs) as male,
                                SUM(female_ojts_outside_orgs) as female,
                                SUM(ojts_outside_orgs) as total
                            FROM tb_ojt_incampus 
                            WHERE campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'OJTs working in both inside and outside orgs' as category,
                                SUM(male_ojts_both_orgs) as male,
                                SUM(female_ojts_both_orgs) as female,
                                SUM(ojts_both_orgs) as total
                            FROM tb_ojt_incampus 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                    $stmt->execute();
                    $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'category' => $row['category'],
                        'male' => $row['male'],
                        'female' => $row['female'],
                        'total' => $row['total']
                    ];
                }
                
            }
            break;
            
        case '8.5.1':
            // Employee Contract Type Summary - Contract Types and Non-Permanent Data
            $section = $_GET['section'] ?? '';
            
            if ($section === 'non_permanent') {
                // Non-Permanent Employees Data
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Non-permanent employees' as category,
                                SUM(male_non_perm) as male,
                                SUM(female_non_perm) as female,
                                SUM(total_non_perm) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Teaching staff' as category,
                                SUM(male_teach_staff) as male,
                                SUM(female_teach_staff) as female,
                                SUM(total_teach_staff) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Non-teaching staff' as category,
                                SUM(male_non_teach) as male,
                                SUM(female_non_teach) as female,
                                SUM(total_non_teach) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sss", $year, $year, $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Non-permanent employees' as category,
                                SUM(male_non_perm) as male,
                                SUM(female_non_perm) as female,
                                SUM(total_non_perm) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Teaching staff' as category,
                                SUM(male_teach_staff) as male,
                                SUM(female_teach_staff) as female,
                                SUM(total_teach_staff) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Non-teaching staff' as category,
                                SUM(male_non_teach) as male,
                                SUM(female_non_teach) as female,
                                SUM(total_non_teach) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                $stmt->execute();
                $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'category' => $row['category'],
                        'male' => $row['male'],
                        'female' => $row['female'],
                        'total' => $row['total']
                    ];
                }
                
            } elseif ($section === 'non_permanent_percentage') {
                // Non-Permanent Employees Percentage
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Non-permanent employees' as category,
                                CONCAT(ROUND(AVG(percent_non_perm), 2)) as percentage
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Teaching staff' as category,
                                CONCAT(ROUND(AVG(percent_teach_staff), 2)) as percentage
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Non-teaching staff' as category,
                                CONCAT(ROUND(AVG(percent_non_teach), 2)) as percentage
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sss", $year, $year, $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Non-permanent employees' as category,
                                CONCAT(ROUND(AVG(percent_non_perm), 2), '%') as percentage
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Teaching staff' as category,
                                CONCAT(ROUND(AVG(percent_teach_staff), 2), '%') as percentage
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Non-teaching staff' as category,
                                CONCAT(ROUND(AVG(percent_non_teach), 2), '%') as percentage
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                    $stmt->execute();
                    $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'category' => $row['category'],
                        'percentage' => $row['percentage']
                    ];
                }
            } else {
                // Employee Contract Type Summary (default)
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Permanent' as contract_type,
                                SUM(male_perm_emp) as male,
                                SUM(female_perm_emp) as female,
                                SUM(total_perm_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Temporary' as contract_type,
                                SUM(male_temp_emp) as male,
                                SUM(female_temp_emp) as female,
                                SUM(total_temp_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Casual' as contract_type,
                                SUM(male_casual_emp) as male,
                                SUM(female_casual_emp) as female,
                                SUM(total_casual_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Job Order' as contract_type,
                                SUM(male_job_emp) as male,
                                SUM(female_job_emp) as female,
                                SUM(total_job_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Contract of Service' as contract_type,
                                SUM(male_contr_emp) as male,
                                SUM(female_contr_emp) as female,
                                SUM(total_contr_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssss", $year, $year, $year, $year, $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                'Permanent' as contract_type,
                                SUM(male_perm_emp) as male,
                                SUM(female_perm_emp) as female,
                                SUM(total_perm_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Temporary' as contract_type,
                                SUM(male_temp_emp) as male,
                                SUM(female_temp_emp) as female,
                                SUM(total_temp_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Casual' as contract_type,
                                SUM(male_casual_emp) as male,
                                SUM(female_casual_emp) as female,
                                SUM(total_casual_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Job Order' as contract_type,
                                SUM(male_job_emp) as male,
                                SUM(female_job_emp) as female,
                                SUM(total_job_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Contract of Service' as contract_type,
                                SUM(male_contr_emp) as male,
                                SUM(female_contr_emp) as female,
                                SUM(total_contr_emp) as total
                            FROM tb_portion_employee_secure_contracts 
                            WHERE sdg_ID = 8 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                    $stmt->execute();
                    $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                    $data[] = [
                        'contract_type' => $row['contract_type'],
                        'male' => $row['male'],
                        'female' => $row['female'],
                        'total' => $row['total']
                    ];
                }
                
            }
            break;
            
        case '8.6.1':
            // Community Employment - PPA Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund_source
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '8.6.1' AND created_year = ?";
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
                        WHERE subindicator_no = '8.6.1' AND campus IN ($placeholders) AND created_year = ?";
                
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
    }
    
    return $data;
}

// Function to get headers based on sub-indicator
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '8.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
        case '8.2.1':
            return ['Description', 'Value'];
        case '8.2.2':
            $section = $_GET['section'] ?? '';
            if ($section === 'percentage') {
                return ['Benefit Program', '% of Employee Population'];
            } else {
                return ['Benefit Program', 'Male', 'Female', 'Total Members'];
            }
        case '8.2.3':
            $section = $_GET['section'] ?? '';
            if ($section === 'summary') {
                return ['Metric', 'Value'];
            } elseif ($section === 'membership_data') {
                return ['Category', 'Male', 'Female', 'Total Members'];
            } elseif ($section === 'membership_percentage') {
                return ['Category', '% of Employee Population'];
            } else {
                return ['Description', 'Value'];
            }
        case '8.2.4':
            return ['Title of the PPA', 'Short Description', 'Total Cost (₱)', 'Fund Source'];
        case '8.2.5':
            return ['Title of the PPA', 'Short Description', 'Total Cost (₱)', 'Fund Source'];
        case '8.2.6':
            return ['Title of the PPA', 'Short Description', 'Total Cost (₱)', 'Fund Source'];
        case '8.2.7':
            return ['Title of the PPA', 'Short Description', 'Total Cost (₱)', 'Fund Source'];
        case '8.2.8':
            return ['Salary Grade', 'Male', 'Female', 'Total'];
        case '8.2.9':
            return ['Title of the PPA', 'Short Description', 'Total Cost (₱)', 'Fund Source'];
        case '8.3.1':
            return ['Category', 'Male', 'Female', 'Total'];
        case '8.3.2':
            $section = $_GET['section'] ?? '';
            if ($section === 'summary') {
                return ['Category', 'Amount'];
            } else {
                return ['Expenditure Type', 'Amount'];
            }
        case '8.3.3':
            return ['Category', 'Amount'];
        case '8.4.1':
            $section = $_GET['section'] ?? '';
            if ($section === 'percentage') {
                return ['Description', 'Value'];
            } else {
                return ['Category', 'Male', 'Female', 'Total'];
            }
        case '8.5.1':
            $section = $_GET['section'] ?? '';
            if ($section === 'non_permanent') {
                return ['Category', 'Male', 'Female', 'Total'];
            } elseif ($section === 'non_permanent_percentage') {
                return ['Category', 'Percentage'];
            } else {
                return ['Contract Type', 'Male', 'Female', 'Total'];
            }
        case '8.6.1':
            return ['Title', 'Short Description', 'Total Cost (₱)', 'Fund Source'];
        default:
            return ['Data'];
    }
}

// Function to get filename
function getFilename($sub_indicator, $year, $campus) {
    $descriptiveNames = [
        '8.1.1' => 'Research on Economic Growth and Employment',
        '8.2.1' => 'Employment Rate',
        '8.2.2' => 'Employee Benefits',
        '8.2.3' => 'Employment Practice Union',
        '8.2.4' => 'Employment Policy on Discrimination',
        '8.2.5' => 'Employment Policy on Modern Slavery',
        '8.2.6' => 'Employment Practice: Equivalent Rights for Outsourced Workers',
        '8.2.7' => 'Employment Policy: Pay Scale Equity',
        '8.2.8' => 'Tracking Pay Scale for Gender Equity',
        '8.2.9' => 'Employment Practice Appeal Process',
        '8.3.1' => 'Employee Population',
        '8.3.2' => 'Campus Expenditure',
        '8.3.3' => 'Campus Expenditure per Employee',
        '8.4.1' => 'Proportion of OJT Students',
        '8.5.1' => 'Employee Contract Type Summary',
        '8.6.1' => 'Community Employment'
    ];
    
    $name = $descriptiveNames[$sub_indicator] ?? $sub_indicator;
    
    // Handle special cases for 8.2.2
    if ($sub_indicator === '8.2.2') {
    $section = $_GET['section'] ?? '';
        if ($section === 'percentage') {
            return 'SDG8_Employee Benefits Percentage_' . $year . '_' . $campus;
        } else {
            return 'SDG8_Employee Benefits_' . $year . '_' . $campus;
        }
    }
    
    // Handle special cases for 8.2.3
    if ($sub_indicator === '8.2.3') {
        $section = $_GET['section'] ?? '';
        if ($section === 'summary') {
            return 'SDG8_Employee Organizations Summary_' . $year . '_' . $campus;
        } elseif ($section === 'membership_data') {
            return 'SDG8_Membership Data_' . $year . '_' . $campus;
        } elseif ($section === 'membership_percentage') {
            return 'SDG8_Membership Percentage_' . $year . '_' . $campus;
        } else {
            return 'SDG8_Employment Practice Union_' . $year . '_' . $campus;
        }
    }

    // Handle special cases for 8.3.2
    if ($sub_indicator === '8.3.2') {
        $section = $_GET['section'] ?? '';
        if ($section === 'summary') {
            return 'SDG8_Campus Expenditure Summary_' . $year . '_' . $campus;
        } else {
            return 'SDG8_Campus Expenditure Breakdown_' . $year . '_' . $campus;
        }
    }
    
    // Handle special cases for 8.4.1
    if ($sub_indicator === '8.4.1') {
        $section = $_GET['section'] ?? '';
        if ($section === 'percentage') {
            return 'SDG8_Percentage of Students with Work Placements_' . $year . '_' . $campus;
        } else {
            return 'SDG8_OJT Students Breakdown_' . $year . '_' . $campus;
        }
    }

    // Handle special cases for 8.5.1
    if ($sub_indicator === '8.5.1') {
        $section = $_GET['section'] ?? '';
        if ($section === 'non_permanent') {
            return 'SDG8_Non-Permanent Employees_' . $year . '_' . $campus;
        } elseif ($section === 'non_permanent_percentage') {
            return 'SDG8_Non-Permanent Employees Percentage_' . $year . '_' . $campus;
        } else {
            return 'SDG8_Employee Contract Type Summary_' . $year . '_' . $campus;
        }
    }
    
    return 'SDG8_' . $sub_indicator . '_' . $year . '_' . $campus;
}

// Get data
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses);
$headers = getHeaders($sub_indicator);
$filename = getFilename($sub_indicator, $year, $campus);
if ($campus === 'CSD') {
    $filename = preg_replace('/_' . preg_quote($campus, '/') . '$/', '_ALL CAMPUSES', $filename);
}

// Export based on format
if ($format === 'csv') {
    // CSV Export
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        fputcsv($output, array_values($row));
    }
    
    fclose($output);
} else {
    // Excel Export
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8"></head>';
    echo '<body>';
    echo '<table border="1">';
    
    // Write headers
    echo '<thead><tr>';
    foreach ($headers as $header) {
        echo '<th style="background-color: #f0f0f0; font-weight: bold;">' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr></thead>';
    
    // Write data
    echo '<tbody>';
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $value) {
            // Check if this is the total row (for 8.2.2 and 8.2.3)
            if (($sub_indicator === '8.2.2' && $row['benefit_program'] === 'Total') ||
                ($sub_indicator === '8.2.3' && isset($row['category']) && $row['category'] === 'Total') ||
                ($sub_indicator === '8.2.5' && $row['title'] === 'Total') ||
                ($sub_indicator === '8.2.6' && $row['title'] === 'Total') ||
                ($sub_indicator === '8.2.7' && $row['title'] === 'Total') ||
                ($sub_indicator === '8.2.8' && $row['salary_grade'] === 'Total') ||
                ($sub_indicator === '8.2.9' && $row['title'] === 'Total') ||
                ($sub_indicator === '8.3.1' && $row['category'] === 'Total') ||
                ($sub_indicator === '8.3.2' && isset($row['category']) && $row['category'] === 'Total') ||
                ($sub_indicator === '8.3.2' && isset($row['expenditure_type']) && $row['expenditure_type'] === 'Total') ||
                ($sub_indicator === '8.4.1' && isset($row['category']) && $row['category'] === 'Total') ||
                ($sub_indicator === '8.5.1' && isset($row['contract_type']) && $row['contract_type'] === 'Total') ||
                ($sub_indicator === '8.5.1' && isset($row['category']) && $row['category'] === 'Total')) {
                echo '<td style="font-weight: bold;">' . htmlspecialchars($value) . '</td>';
            } else {
                echo '<td>' . htmlspecialchars($value) . '</td>';
            }
        }
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
    echo '</body>';
    echo '</html>';
}
?>
