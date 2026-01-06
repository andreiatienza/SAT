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

// Set up campus filtering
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
        // For campus filtering, we need to pass the campus parameters first, then additional params
        $params = array_merge($campusFilter, $additionalParams);
    }
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
};

// Helper function to execute queries with campus parameters
$executeQueryWithCampus = function($conn, $sql, $campusParams, $additionalParams = []) {
    $stmt = $conn->prepare($sql);
    $params = array_merge($campusParams, $additionalParams);
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
};

// Helper function to execute queries with dynamic campus filtering
$executeQueryWithDynamicCampus = function($conn, $campusFilter, $showAllCampuses, $baseSql, $yearParams) {
    if ($showAllCampuses) {
        $stmt = $conn->prepare($baseSql);
        $stmt->bind_param(str_repeat('s', count($yearParams)), ...$yearParams);
        $stmt->execute();
        return $stmt->get_result();
    } else {
        $campusCount = count($campusFilter);
        $placeholders = str_repeat('?,', $campusCount - 1) . '?';
        $sql = str_replace('1=1', "campus IN ($placeholders)", $baseSql);
        
        $stmt = $conn->prepare($sql);
        $params = [];
        foreach ($yearParams as $yearParam) {
            $params = array_merge($params, $campusFilter, [$yearParam]);
        }
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result();
    }
};

// Function to get sub-indicator data
function getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses, $createCampusWhere, $executeQuery, $executeQueryWithCampus, $executeQueryWithDynamicCampus, $campus) {
    $data = [];
    
    switch ($sub_indicator) {
        case '10.1.1':
            // Research on Reduced Inequalities
            $campusWhere = $createCampusWhere($campusFilter, 'rc');
            $sql = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication as year,
                        r.total_citations as citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 10 AND $campusWhere AND rc.created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'author' => $row['author'],
                    'year' => $row['year'],
                    'citations' => number_format((float)$row['citations'], 2)
                ];
            }
            break;
            
        case '10.3.1.1.1':
            // Student Disability Overview - Numbers
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total number of PWD students' as category,
                            SUM(total_students_with_disabilities) as count
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'With PWD ID' as category,
                            SUM(total_pwd_students_with_id) as count
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year]);
            } else {
                // For campus filtering, we need to handle the parameters correctly
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Total number of PWD students' as category,
                            SUM(total_students_with_disabilities) as count
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'With PWD ID' as category,
                            SUM(total_pwd_students_with_id) as count
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            $totals = [];
            while ($row = $result->fetch_assoc()) {
                $category = $row['category'];
                $countVal = (int)$row['count'];
                if (!isset($totals[$category])) {
                    $totals[$category] = 0;
                }
                $totals[$category] += $countVal;
            }
            foreach ($totals as $category => $sumVal) {
                $data[] = [
                    'category' => $category,
                    'count' => $sumVal
                ];
            }
            break;
            
        case '10.3.1.1.2':
            // Student Disability Overview - Percentages
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total number of PWD students' as category,
                            AVG(percentage_pwds) as percentage
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'With PWD ID' as category,
                            AVG(percentage_pwds_with_id) as percentage
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Total number of PWD students' as category,
                            AVG(percentage_pwds) as percentage
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'With PWD ID' as category,
                            AVG(percentage_pwds_with_id) as percentage
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            $accumulator = [];
            $counts = [];
            while ($row = $result->fetch_assoc()) {
                $category = $row['category'];
                $pctVal = (float)$row['percentage'];
                if (!isset($accumulator[$category])) {
                    $accumulator[$category] = 0.0;
                    $counts[$category] = 0;
                }
                $accumulator[$category] += $pctVal;
                $counts[$category] += 1;
            }
            foreach ($accumulator as $category => $sumPct) {
                $avg = $counts[$category] > 0 ? $sumPct / $counts[$category] : 0;
                $data[] = [
                    'category' => $category,
                    'percentage' => number_format((float)$avg, 2)
                ];
            }
            break;
            
        case '10.3.1.2':
            // Types of Disabilities - Students
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Psychosocial disability (e.g., anxiety, depression)' as type,
                            SUM(psychosocial_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability caused by chronic illness' as type,
                            SUM(chronic_illness_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Learning disability' as type,
                            SUM(learning_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Visual disability' as type,
                            SUM(visual_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Orthopedic/Locomotor disability' as type,
                            SUM(orthopedic_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Communication disability' as type,
                            SUM(communication_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year, $year, $year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Psychosocial disability (e.g., anxiety, depression)' as type,
                            SUM(psychosocial_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability caused by chronic illness' as type,
                            SUM(chronic_illness_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Learning disability' as type,
                            SUM(learning_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Visual disability' as type,
                            SUM(visual_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Orthopedic/Locomotor disability' as type,
                            SUM(orthopedic_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Communication disability' as type,
                            SUM(communication_disability) as count
                        FROM tb_students_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = [];
                for ($i = 0; $i < 6; $i++) {
                    $params = array_merge($params, $campusFilter, [$year]);
                }
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            $typeTotals = [];
            while ($row = $result->fetch_assoc()) {
                $type = $row['type'];
                $cnt = (int)$row['count'];
                if (!isset($typeTotals[$type])) {
                    $typeTotals[$type] = 0;
                }
                $typeTotals[$type] += $cnt;
            }
            foreach ($typeTotals as $type => $sumCount) {
                $data[] = [
                    'type' => $type,
                    'count' => $sumCount
                ];
            }
            break;
            
        case '10.3.2.1.1':
            // Employee Disability Overview - Numbers
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total number of PWD employees' as category,
                            SUM(total_employees_with_disabilities) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'With PWD ID' as category,
                            SUM(total_pwd_employees_with_id) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Total number of PWD employees' as category,
                            SUM(total_employees_with_disabilities) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'With PWD ID' as category,
                            SUM(total_pwd_employees_with_id) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            $totals = [];
            while ($row = $result->fetch_assoc()) {
                $category = $row['category'];
                $cnt = (int)$row['count'];
                if (!isset($totals[$category])) {
                    $totals[$category] = 0;
                }
                $totals[$category] += $cnt;
            }
            foreach ($totals as $category => $sumCount) {
                $data[] = [
                    'category' => $category,
                    'count' => $sumCount
                ];
            }
            break;
            
        case '10.3.2.1.2':
            // Employee Disability Overview - Percentages
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total number of PWD employees' as category,
                            AVG(percentage_pwds) as percentage
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'With PWD ID' as category,
                            AVG(percentage_pwd_employees_with_id) as percentage
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Total number of PWD employees' as category,
                            AVG(percentage_pwds) as percentage
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'With PWD ID' as category,
                            AVG(percentage_pwd_employees_with_id) as percentage
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            $accumulator = [];
            $counts = [];
            while ($row = $result->fetch_assoc()) {
                $category = $row['category'];
                $pctVal = (float)$row['percentage'];
                if (!isset($accumulator[$category])) {
                    $accumulator[$category] = 0.0;
                    $counts[$category] = 0;
                }
                $accumulator[$category] += $pctVal;
                $counts[$category] += 1;
            }
            foreach ($accumulator as $category => $sumPct) {
                $avg = $counts[$category] > 0 ? $sumPct / $counts[$category] : 0;
                $data[] = [
                    'category' => $category,
                    'percentage' => number_format((float)$avg, 2)
                ];
            }
            break;
            
        case '10.3.2.2':
            // Employee Types of Disabilities
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Psychiatric disorder' as type,
                            SUM(psychiatric_disorder) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Chronic illness disability' as type,
                            SUM(chronic_illness_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Learning disability' as type,
                            SUM(learning_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Visual disability' as type,
                            SUM(visual_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Orthopedic disability' as type,
                            SUM(orthopedic_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Communication disability' as type,
                            SUM(communication_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Congenital disability' as type,
                            SUM(congenital_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year, $year, $year, $year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Psychiatric disorder' as type,
                            SUM(psychiatric_disorder) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Chronic illness disability' as type,
                            SUM(chronic_illness_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Learning disability' as type,
                            SUM(learning_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Visual disability' as type,
                            SUM(visual_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Orthopedic disability' as type,
                            SUM(orthopedic_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Communication disability' as type,
                            SUM(communication_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Congenital disability' as type,
                            SUM(congenital_disability) as count
                        FROM tb_employees_with_disabilities
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }

            $typeTotals = [];
            while ($row = $result->fetch_assoc()) {
                $type = $row['type'];
                $cnt = (int)$row['count'];
                if (!isset($typeTotals[$type])) {
                    $typeTotals[$type] = 0;
                }
                $typeTotals[$type] += $cnt;
            }
            foreach ($typeTotals as $type => $sumCount) {
                $data[] = [
                    'type' => $type,
                    'count' => $sumCount
                ];
            }
            break;
            
        case '10.4.1.1':
            // IP Students - Numbers (combine across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'IP Students' as category,
                            SUM(male_ip_students) as male,
                            SUM(female_ip_students) as female,
                            SUM(total_ip_students) as total
                        FROM tb_ip_students
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'IP Students' as category,
                            SUM(male_ip_students) as male,
                            SUM(female_ip_students) as female,
                            SUM(total_ip_students) as total
                        FROM tb_ip_students
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'male' => (int)$row['male'],
                    'female' => (int)$row['female'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.4.1.2':
            // IP Students - Percentages (average across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'IP Students' as category,
                            AVG(percentage_ips) as percentage
                        FROM tb_ip_students
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'IP Students' as category,
                            AVG(percentage_ips) as percentage
                        FROM tb_ip_students
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            break;
            
        case '10.4.2.1':
            // IP Employees - Numbers (combine across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'IP Employees' as category,
                            SUM(male_ip_employees) as male,
                            SUM(female_ip_employees) as female,
                            SUM(total_ip_employees) as total
                        FROM tb_ip_employees
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'IP Employees' as category,
                            SUM(male_ip_employees) as male,
                            SUM(female_ip_employees) as female,
                            SUM(total_ip_employees) as total
                        FROM tb_ip_employees
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'male' => (int)$row['male'],
                    'female' => (int)$row['female'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.4.2.2':
            // IP Employees - Percentages (average across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'IP Employees' as category,
                            AVG(percentage_ips) as percentage
                        FROM tb_ip_employees
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'IP Employees' as category,
                            AVG(percentage_ips) as percentage
                        FROM tb_ip_employees
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            break;
            
        case '10.5.1.1':
            // LGBTQIA+ Students - Numbers (combine across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'LGBTQIA+ Students' as category,
                            SUM(total_lgbtqia_students) as total
                        FROM tb_lgbtqia_students
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'LGBTQIA+ Students' as category,
                            SUM(total_lgbtqia_students) as total
                        FROM tb_lgbtqia_students
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.5.1.2':
            // LGBTQIA+ Students - Percentages (average across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'LGBTQIA+ Students' as category,
                            AVG(percentage_lgbtqia) as percentage
                        FROM tb_lgbtqia_students
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'LGBTQIA+ Students' as category,
                            AVG(percentage_lgbtqia) as percentage
                        FROM tb_lgbtqia_students
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            break;
            
        case '10.5.2.1':
            // LGBTQIA+ Employees - Numbers (combine across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'LGBTQIA+ Employees' as category,
                            SUM(total_lgbtqia_employees) as total
                        FROM tb_lgbtqia_employees
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'LGBTQIA+ Employees' as category,
                            SUM(total_lgbtqia_employees) as total
                        FROM tb_lgbtqia_employees
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.5.2.2':
            // LGBTQIA+ Employees - Percentages (average across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'LGBTQIA+ Employees' as category,
                            AVG(percentage_lgbtqia_employees) as percentage
                        FROM tb_lgbtqia_employees
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'LGBTQIA+ Employees' as category,
                            AVG(percentage_lgbtqia_employees) as percentage
                        FROM tb_lgbtqia_employees
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            break;
            
        case '10.6.1.1':
            // Religious Groups Distribution - Students (combine across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Aglipayan' as religion,
                            SUM(aglipayan_male) as male,
                            SUM(aglipayan_female) as female,
                            SUM(aglipayan) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Born Again' as religion,
                            SUM(born_again_male) as male,
                            SUM(born_again_female) as female,
                            SUM(born_again) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Buddhism' as religion,
                            SUM(buddhism_male) as male,
                            SUM(buddhism_female) as female,
                            SUM(buddhism) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Hinduism' as religion,
                            SUM(hinduism_male) as male,
                            SUM(hinduism_female) as female,
                            SUM(hinduism) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Iglesia ni Cristo' as religion,
                            SUM(iglesia_ni_cristo_male) as male,
                            SUM(iglesia_ni_cristo_female) as female,
                            SUM(iglesia_ni_cristo) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Islam' as religion,
                            SUM(islam_male) as male,
                            SUM(islam_female) as female,
                            SUM(islam) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Jehovah\'s Witnesses' as religion,
                            SUM(jehovahs_witnesses_male) as male,
                            SUM(jehovahs_witnesses_female) as female,
                            SUM(jehovahs_witnesses) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Latter-Day Saints' as religion,
                            SUM(latter_day_saints_male) as male,
                            SUM(latter_day_saints_female) as female,
                            SUM(latter_day_saints) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Protestant' as religion,
                            SUM(protestant_male) as male,
                            SUM(protestant_female) as female,
                            SUM(protestant) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Roman Catholic' as religion,
                            SUM(roman_catholic_male) as male,
                            SUM(roman_catholic_female) as female,
                            SUM(roman_catholic) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Seventh-day Adventists' as religion,
                            SUM(seventh_day_adventists_male) as male,
                            SUM(seventh_day_adventists_female) as female,
                            SUM(seventh_day_adventists) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Others' as religion,
                            SUM(others_male) as male,
                            SUM(others_female) as female,
                            SUM(others) as total
                        FROM tb_student_religions
                        WHERE created_year = ?
                        ";
                $result = $executeQuery($conn, $sql, [$year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Aglipayan' as religion,
                            SUM(aglipayan_male) as male,
                            SUM(aglipayan_female) as female,
                            SUM(aglipayan) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Born Again' as religion,
                            SUM(born_again_male) as male,
                            SUM(born_again_female) as female,
                            SUM(born_again) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Buddhism' as religion,
                            SUM(buddhism_male) as male,
                            SUM(buddhism_female) as female,
                            SUM(buddhism) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Hinduism' as religion,
                            SUM(hinduism_male) as male,
                            SUM(hinduism_female) as female,
                            SUM(hinduism) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Iglesia ni Cristo' as religion,
                            SUM(iglesia_ni_cristo_male) as male,
                            SUM(iglesia_ni_cristo_female) as female,
                            SUM(iglesia_ni_cristo) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Islam' as religion,
                            SUM(islam_male) as male,
                            SUM(islam_female) as female,
                            SUM(islam) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Jehovah\'s Witnesses' as religion,
                            SUM(jehovahs_witnesses_male) as male,
                            SUM(jehovahs_witnesses_female) as female,
                            SUM(jehovahs_witnesses) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Latter-Day Saints' as religion,
                            SUM(latter_day_saints_male) as male,
                            SUM(latter_day_saints_female) as female,
                            SUM(latter_day_saints) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Protestant' as religion,
                            SUM(protestant_male) as male,
                            SUM(protestant_female) as female,
                            SUM(protestant) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Roman Catholic' as religion,
                            SUM(roman_catholic_male) as male,
                            SUM(roman_catholic_female) as female,
                            SUM(roman_catholic) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Seventh-day Adventists' as religion,
                            SUM(seventh_day_adventists_male) as male,
                            SUM(seventh_day_adventists_female) as female,
                            SUM(seventh_day_adventists) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Others' as religion,
                            SUM(others_male) as male,
                            SUM(others_female) as female,
                            SUM(others) as total
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        ";
                
                $stmt = $conn->prepare($sql);
                $params = [];
                for ($i = 0; $i < 12; $i++) {
                    $params = array_merge($params, $campusFilter, [$year]);
                }
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'religion' => $row['religion'],
                    'male' => (int)$row['male'],
                    'female' => (int)$row['female'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.6.1.3':
            // Not Affiliated (No Religion) - Total Numbers - Students
            $campusWhere = $createCampusWhere($campusFilter, '');
            $sql = "SELECT 
                        'Total number of students who are not affiliated with any religious denomination' as description,
                        SUM(total_no_religion) as total
                    FROM tb_student_religions
                    WHERE $campusWhere";
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            $stmt = $conn->prepare($sql);
            if ($year) {
                if ($showAllCampuses) {
                    $stmt->bind_param("i", $year);
                } else {
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
            } else {
                if (!$showAllCampuses) {
                    $types = str_repeat('s', count($campusFilter));
                    $stmt->bind_param($types, ...$campusFilter);
                }
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Description' => $row['description'],
                    'Total' => (int)$row['total']
                ];
            }
            $stmt->close();
            return [
                'data' => $data,
                'headers' => ['Description', 'Total']
            ];
            
        case '10.6.1.4':
            // Not Affiliated (No Religion) - Percentage - Students
            $campusWhere = $createCampusWhere($campusFilter, '');
            $sql = "SELECT 
                        'Percentage of students who are not affiliated with any religious denomination' as description,
                        AVG(percent_no_religion) as percentage
                    FROM tb_student_religions
                    WHERE $campusWhere";
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            $stmt = $conn->prepare($sql);
            if ($year) {
                if ($showAllCampuses) {
                    $stmt->bind_param("i", $year);
                } else {
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
            } else {
                if (!$showAllCampuses) {
                    $types = str_repeat('s', count($campusFilter));
                    $stmt->bind_param($types, ...$campusFilter);
                }
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Description' => $row['description'],
                    'Percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            $stmt->close();
            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage']
            ];
            
        case '10.6.1.2':
            // Top 3 Religious Affiliations - Students (combine religion names with /)
            if ($showAllCampuses) {
                // For all campuses, get all religion names and combine them
                $sql = "SELECT 
                            1 as position,
                            GROUP_CONCAT(DISTINCT first_religion ORDER BY first_religion SEPARATOR '/') as religion,
                            AVG(percent_first) as percentage
                        FROM tb_student_religions
                        WHERE created_year = ? AND first_religion IS NOT NULL AND first_religion != ''
                        UNION ALL
                        SELECT 
                            2 as position,
                            GROUP_CONCAT(DISTINCT second_religion ORDER BY second_religion SEPARATOR '/') as religion,
                            AVG(percent_second) as percentage
                        FROM tb_student_religions
                        WHERE created_year = ? AND second_religion IS NOT NULL AND second_religion != ''
                        UNION ALL
                        SELECT 
                            3 as position,
                            GROUP_CONCAT(DISTINCT third_religion ORDER BY third_religion SEPARATOR '/') as religion,
                            AVG(percent_third) as percentage
                        FROM tb_student_religions
                        WHERE created_year = ? AND third_religion IS NOT NULL AND third_religion != ''
                        ORDER BY position";
                
                $result = $executeQuery($conn, $sql, [$year, $year, $year]);
            } else {
                // For single campus or campus group, use the existing logic
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            1 as position,
                            first_religion as religion,
                            AVG(percent_first) as percentage
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            2 as position,
                            second_religion as religion,
                            AVG(percent_second) as percentage
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            3 as position,
                            third_religion as religion,
                            AVG(percent_third) as percentage
                        FROM tb_student_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        ORDER BY position";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                if (!empty($row['religion'])) {
                    $data[] = [
                        'religion' => $row['position'] . '. ' . $row['religion'],
                        'percentage' => number_format((float)$row['percentage'], 2)
                    ];
                }
            }
            break;
            
        case '10.6.2.1':
            // Religious Groups Distribution - Employees (combine across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Aglipayan' as religion,
                            SUM(aglipayan_male) as male,
                            SUM(aglipayan_female) as female,
                            SUM(aglipayan) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Born Again' as religion,
                            SUM(born_again_male) as male,
                            SUM(born_again_female) as female,
                            SUM(born_again) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Buddhism' as religion,
                            SUM(buddhism_male) as male,
                            SUM(buddhism_female) as female,
                            SUM(buddhism) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Hinduism' as religion,
                            SUM(hinduism_male) as male,
                            SUM(hinduism_female) as female,
                            SUM(hinduism) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Iglesia ni Cristo' as religion,
                            SUM(iglesia_ni_cristo_male) as male,
                            SUM(iglesia_ni_cristo_female) as female,
                            SUM(iglesia_ni_cristo) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Islam' as religion,
                            SUM(islam_male) as male,
                            SUM(islam_female) as female,
                            SUM(islam) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Jehovah\'s Witnesses' as religion,
                            SUM(jehovahs_witnesses_male) as male,
                            SUM(jehovahs_witnesses_female) as female,
                            SUM(jehovahs_witnesses) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Latter-Day Saints' as religion,
                            SUM(latter_day_saints_male) as male,
                            SUM(latter_day_saints_female) as female,
                            SUM(latter_day_saints) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Protestant' as religion,
                            SUM(protestant_male) as male,
                            SUM(protestant_female) as female,
                            SUM(protestant) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Roman Catholic' as religion,
                            SUM(roman_catholic_male) as male,
                            SUM(roman_catholic_female) as female,
                            SUM(roman_catholic) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Seventh-day Adventists' as religion,
                            SUM(seventh_day_adventists_male) as male,
                            SUM(seventh_day_adventists_female) as female,
                            SUM(seventh_day_adventists) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        UNION ALL
                        SELECT 
                            'Others' as religion,
                            SUM(others_male) as male,
                            SUM(others_female) as female,
                            SUM(others) as total
                        FROM tb_employee_religions
                        WHERE created_year = ?
                        ";
                $result = $executeQuery($conn, $sql, [$year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Aglipayan' as religion,
                            SUM(aglipayan_male) as male,
                            SUM(aglipayan_female) as female,
                            SUM(aglipayan) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Born Again' as religion,
                            SUM(born_again_male) as male,
                            SUM(born_again_female) as female,
                            SUM(born_again) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Buddhism' as religion,
                            SUM(buddhism_male) as male,
                            SUM(buddhism_female) as female,
                            SUM(buddhism) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Hinduism' as religion,
                            SUM(hinduism_male) as male,
                            SUM(hinduism_female) as female,
                            SUM(hinduism) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Iglesia ni Cristo' as religion,
                            SUM(iglesia_ni_cristo_male) as male,
                            SUM(iglesia_ni_cristo_female) as female,
                            SUM(iglesia_ni_cristo) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Islam' as religion,
                            SUM(islam_male) as male,
                            SUM(islam_female) as female,
                            SUM(islam) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Jehovah\'s Witnesses' as religion,
                            SUM(jehovahs_witnesses_male) as male,
                            SUM(jehovahs_witnesses_female) as female,
                            SUM(jehovahs_witnesses) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Latter-Day Saints' as religion,
                            SUM(latter_day_saints_male) as male,
                            SUM(latter_day_saints_female) as female,
                            SUM(latter_day_saints) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Protestant' as religion,
                            SUM(protestant_male) as male,
                            SUM(protestant_female) as female,
                            SUM(protestant) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Roman Catholic' as religion,
                            SUM(roman_catholic_male) as male,
                            SUM(roman_catholic_female) as female,
                            SUM(roman_catholic) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Seventh-day Adventists' as religion,
                            SUM(seventh_day_adventists_male) as male,
                            SUM(seventh_day_adventists_female) as female,
                            SUM(seventh_day_adventists) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Others' as religion,
                            SUM(others_male) as male,
                            SUM(others_female) as female,
                            SUM(others) as total
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        ";
                
                $stmt = $conn->prepare($sql);
                $params = [];
                for ($i = 0; $i < 12; $i++) {
                    $params = array_merge($params, $campusFilter, [$year]);
                }
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'religion' => $row['religion'],
                    'male' => (int)$row['male'],
                    'female' => (int)$row['female'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.6.2.2':
            // Top 3 Religious Affiliations - Employees (combine religion names with /)
            if ($showAllCampuses) {
                // For all campuses, get all religion names and combine them
                $sql = "SELECT 
                            1 as position,
                            GROUP_CONCAT(DISTINCT first_religion ORDER BY first_religion SEPARATOR '/') as religion,
                            AVG(percent_first) as percentage
                        FROM tb_employee_religions
                        WHERE created_year = ? AND first_religion IS NOT NULL AND first_religion != ''
                        UNION ALL
                        SELECT 
                            2 as position,
                            GROUP_CONCAT(DISTINCT second_religion ORDER BY second_religion SEPARATOR '/') as religion,
                            AVG(percent_second) as percentage
                        FROM tb_employee_religions
                        WHERE created_year = ? AND second_religion IS NOT NULL AND second_religion != ''
                        UNION ALL
                        SELECT 
                            3 as position,
                            GROUP_CONCAT(DISTINCT third_religion ORDER BY third_religion SEPARATOR '/') as religion,
                            AVG(percent_third) as percentage
                        FROM tb_employee_religions
                        WHERE created_year = ? AND third_religion IS NOT NULL AND third_religion != ''
                        ORDER BY position";
                
                $result = $executeQuery($conn, $sql, [$year, $year, $year]);
            } else {
                // For single campus or campus group, use the existing logic
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            1 as position,
                            first_religion as religion,
                            AVG(percent_first) as percentage
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            2 as position,
                            second_religion as religion,
                            AVG(percent_second) as percentage
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            3 as position,
                            third_religion as religion,
                            AVG(percent_third) as percentage
                        FROM tb_employee_religions
                        WHERE campus IN ($placeholders) AND created_year = ?
                        ORDER BY position";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                if (!empty($row['religion'])) {
                    $data[] = [
                        'religion' => $row['position'] . '. ' . $row['religion'],
                        'percentage' => number_format((float)$row['percentage'], 2)
                    ];
                }
            }
            break;
            
        case '10.6.2.3':
            // Not Affiliated (No Religion) - Total Numbers - Employees
            $campusWhere = $createCampusWhere($campusFilter, '');
            $sql = "SELECT 
                        'Total number of employees who are not affiliated with any religious denomination' as description,
                        SUM(total_no_religion) as total
                    FROM tb_employee_religions
                    WHERE $campusWhere";
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            $stmt = $conn->prepare($sql);
            if ($year) {
                if ($showAllCampuses) {
                    $stmt->bind_param("i", $year);
                } else {
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
            } else {
                if (!$showAllCampuses) {
                    $types = str_repeat('s', count($campusFilter));
                    $stmt->bind_param($types, ...$campusFilter);
                }
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Description' => $row['description'],
                    'Total' => (int)$row['total']
                ];
            }
            $stmt->close();
            return [
                'data' => $data,
                'headers' => ['Description', 'Total']
            ];
            
        case '10.6.2.4':
            // Not Affiliated (No Religion) - Percentage - Employees
            $campusWhere = $createCampusWhere($campusFilter, '');
            $sql = "SELECT 
                        'Percentage of employees who are not affiliated with any religious denomination' as description,
                        AVG(percent_no_religion) as percentage
                    FROM tb_employee_religions
                    WHERE $campusWhere";
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            $stmt = $conn->prepare($sql);
            if ($year) {
                if ($showAllCampuses) {
                    $stmt->bind_param("i", $year);
                } else {
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
            } else {
                if (!$showAllCampuses) {
                    $types = str_repeat('s', count($campusFilter));
                    $stmt->bind_param($types, ...$campusFilter);
                }
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Description' => $row['description'],
                    'Percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            $stmt->close();
            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage']
            ];
            
        case '10.7.1.1':
            // Refugee Students - Numbers (combine across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Refugee Students' as category,
                            SUM(male_students) as male,
                            SUM(female_students) as female,
                            SUM(total_refugee_students) as total
                        FROM tb_refugee_students
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Refugee Students' as category,
                            SUM(male_students) as male,
                            SUM(female_students) as female,
                            SUM(total_refugee_students) as total
                        FROM tb_refugee_students
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'male' => (int)$row['male'],
                    'female' => (int)$row['female'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.7.1.2':
            // Refugee Students - Percentages (average across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Refugee Students' as category,
                            AVG(percentage_refugees) as percentage
                        FROM tb_refugee_students
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Refugee Students' as category,
                            AVG(percentage_refugees) as percentage
                        FROM tb_refugee_students
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            break;
            
        case '10.7.2.1':
            // Refugee Employees - Numbers (combine across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Refugee Employees' as category,
                            SUM(male_employees) as male,
                            SUM(female_employees) as female,
                            SUM(total_refugee_employees) as total
                        FROM tb_refugee_employees
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Refugee Employees' as category,
                            SUM(male_employees) as male,
                            SUM(female_employees) as female,
                            SUM(total_refugee_employees) as total
                        FROM tb_refugee_employees
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'male' => (int)$row['male'],
                    'female' => (int)$row['female'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.7.2.2':
            // Refugee Employees - Percentages (average across campuses)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Refugee Employees' as category,
                            AVG(percentage_refugees) as percentage
                        FROM tb_refugee_employees
                        WHERE created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Refugee Employees' as category,
                            AVG(percentage_refugees) as percentage
                        FROM tb_refugee_employees
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            break;
            
        case '10.8.1':
            // Non-discriminatory Admissions Policy - PPA Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title_ppa as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_non_discriminatory_content 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            title_ppa as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_non_discriminatory_content 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund' => $row['fund']
                ];
            }
            break;
            
        case '10.8.2.1.1':
            // Student Applicants Tracking - Numbers
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Low Income' as category,
                            SUM(low_income_male) as male,
                            SUM(low_income_female) as female,
                            SUM(total_low_income) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'LGBTQIA+' as category,
                            SUM(lgbtqia_male) as male,
                            SUM(lgbtqia_female) as female,
                            SUM(total_lgbtqia) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Refugee' as category,
                            SUM(male_refugee) as male,
                            SUM(female_refugee) as female,
                            SUM(total_refugee) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability' as category,
                            SUM(male_disability) as male,
                            SUM(female_disability) as female,
                            SUM(total_disability) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Solo Parent' as category,
                            SUM(male_solo_parent) as male,
                            SUM(female_solo_parent) as female,
                            SUM(total_solo_parent) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Indigenous Peoples' as category,
                            SUM(male_indigenous) as male,
                            SUM(female_indigenous) as female,
                            SUM(total_indigenous) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year, $year, $year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Low Income' as category,
                            SUM(low_income_male) as male,
                            SUM(low_income_female) as female,
                            SUM(total_low_income) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'LGBTQIA+' as category,
                            SUM(lgbtqia_male) as male,
                            SUM(lgbtqia_female) as female,
                            SUM(total_lgbtqia) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Refugee' as category,
                            SUM(male_refugee) as male,
                            SUM(female_refugee) as female,
                            SUM(total_refugee) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability' as category,
                            SUM(male_disability) as male,
                            SUM(female_disability) as female,
                            SUM(total_disability) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Solo Parent' as category,
                            SUM(male_solo_parent) as male,
                            SUM(female_solo_parent) as female,
                            SUM(total_solo_parent) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Indigenous Peoples' as category,
                            SUM(male_indigenous) as male,
                            SUM(female_indigenous) as female,
                            SUM(total_indigenous) as total
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = [];
                for ($i = 0; $i < 6; $i++) {
                    $params = array_merge($params, $campusFilter, [$year]);
                }
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'male' => (int)$row['male'],
                    'female' => (int)$row['female'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.8.2.1.2':
            // Student Applicants Tracking - Percentages
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Low Income' as category,
                            AVG(percent_low_income) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'LGBTQIA+' as category,
                            AVG(percent_lgbtqia) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Refugee' as category,
                            AVG(percent_refugee) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability' as category,
                            AVG(percent_disabled) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Solo Parent' as category,
                            AVG(percent_child_solo_parent) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Indigenous Peoples' as category,
                            AVG(percent_ips) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year, $year, $year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Low Income' as category,
                            AVG(percent_low_income) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'LGBTQIA+' as category,
                            AVG(percent_lgbtqia) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Refugee' as category,
                            AVG(percent_refugee) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability' as category,
                            AVG(percent_disabled) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Solo Parent' as category,
                            AVG(percent_child_solo_parent) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Indigenous Peoples' as category,
                            AVG(percent_ips) as percentage
                        FROM tb_student_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = [];
                for ($i = 0; $i < 6; $i++) {
                    $params = array_merge($params, $campusFilter, [$year]);
                }
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            break;
            
        case '10.8.2.2.1':
            // Job Applicants Tracking - Numbers
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Low Income' as category,
                            SUM(low_income_male) as male,
                            SUM(low_income_female) as female,
                            SUM(total_low_income) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'LGBTQIA+' as category,
                            SUM(lgbtqia_male) as male,
                            SUM(lgbtqia_female) as female,
                            SUM(total_lgbtqia) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Refugee' as category,
                            SUM(male_refugee) as male,
                            SUM(female_refugee) as female,
                            SUM(total_refugee) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability' as category,
                            SUM(male_disability) as male,
                            SUM(female_disability) as female,
                            SUM(total_disability) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Solo Parent' as category,
                            SUM(male_solo_parent) as male,
                            SUM(female_solo_parent) as female,
                            SUM(total_solo_parent) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Indigenous Peoples' as category,
                            SUM(male_indigenous) as male,
                            SUM(female_indigenous) as female,
                            SUM(total_indigenous) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year, $year, $year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Low Income' as category,
                            SUM(low_income_male) as male,
                            SUM(low_income_female) as female,
                            SUM(total_low_income) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'LGBTQIA+' as category,
                            SUM(lgbtqia_male) as male,
                            SUM(lgbtqia_female) as female,
                            SUM(total_lgbtqia) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Refugee' as category,
                            SUM(male_refugee) as male,
                            SUM(female_refugee) as female,
                            SUM(total_refugee) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability' as category,
                            SUM(male_disability) as male,
                            SUM(female_disability) as female,
                            SUM(total_disability) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Solo Parent' as category,
                            SUM(male_solo_parent) as male,
                            SUM(female_solo_parent) as female,
                            SUM(total_solo_parent) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Indigenous Peoples' as category,
                            SUM(male_indigenous) as male,
                            SUM(female_indigenous) as female,
                            SUM(total_indigenous) as total
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = [];
                for ($i = 0; $i < 6; $i++) {
                    $params = array_merge($params, $campusFilter, [$year]);
                }
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'male' => (int)$row['male'],
                    'female' => (int)$row['female'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.8.2.2.2':
            // Job Applicants Tracking - Percentages
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Low Income' as category,
                            AVG(percent_low_income) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'LGBTQIA+' as category,
                            AVG(percent_lgbtqia) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Refugee' as category,
                            AVG(percent_refugee) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability' as category,
                            AVG(percent_disabled) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Solo Parent' as category,
                            AVG(percent_child_solo_parent) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Indigenous Peoples' as category,
                            AVG(percent_ips) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year, $year, $year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Low Income' as category,
                            AVG(percent_low_income) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'LGBTQIA+' as category,
                            AVG(percent_lgbtqia) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Refugee' as category,
                            AVG(percent_refugee) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Disability' as category,
                            AVG(percent_disabled) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Solo Parent' as category,
                            AVG(percent_child_solo_parent) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Indigenous Peoples' as category,
                            AVG(percent_ips) as percentage
                        FROM tb_job_applicant 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = [];
                for ($i = 0; $i < 6; $i++) {
                    $params = array_merge($params, $campusFilter, [$year]);
                }
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'category' => $row['category'],
                    'percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            break;
            
        case '10.8.3':
            // Access to University Underrepresented Groups Recruit - Recruitment Program Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            program_title as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_rec_group_program 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            program_title as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_rec_group_program 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund' => $row['fund']
                ];
            }
            break;
            
        case '10.8.4':
            // Anti-Discrimination Policies - Policy-Aligned PPA Details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title_ppa as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_anti_content 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            title_ppa as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_anti_content 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund' => $row['fund']
                ];
            }
            break;
            
        case '10.8.5':
            // Campus diversity officer - Majority voting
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
            $sql = "SELECT committee_existence FROM tb_committee_existence WHERE sdg_ID = 10";

            if (!empty($campusList)) {
                $placeholders = implode(',', array_fill(0, count($campusList), '?'));
                $sql .= " AND campus IN ($placeholders)";
                $params = array_merge($params, $campusList);
                $types .= str_repeat('s', count($campusList));
            }

            if ($year) {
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

            $yes = 0; $no = 0;
            while ($row = $result->fetch_assoc()) {
                $v = strtoupper(trim((string)$row['committee_existence']));
                if ($v === 'YES' || $v === 'Y') $yes++;
                elseif ($v === 'NO' || $v === 'N') $no++;
            }
            $stmt->close();

            $response = 'N/A';
            if ($yes + $no > 0) {
                // Tie-breaking rule: if 3 no and 2 yes, then no
                if ($no === 3 && $yes === 2) {
                    $response = 'No';
                } else {
                    // Otherwise, majority wins (if equal, return Yes as default)
                    $response = ($yes >= $no) ? 'Yes' : 'No';
                }
            }

            $data[] = [
                'Description' => 'Existence of committee and/or offices',
                'Response' => $response
            ];
            break;
            
        case '10.8.6':
            // Support for Underrepresented Groups (exclude PWDs) - PPAs Implemented
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '10.8.6' AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_ppa_details 
                        WHERE subindicator_no = '10.8.6' AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund' => $row['fund']
                ];
            }
            break;
            
        case '10.8.7':
            // Accessible Facilities - Summary
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'Total number of facilities available in the campus for PWDs' as description,
                            SUM(total_facility) as total
                        FROM tb_facilities 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'Total number of facilities available in the campus for PWDs' as description,
                            SUM(total_facility) as total
                        FROM tb_facilities 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'total' => (int)$row['total']
                ];
            }
            break;
            
        case '10.8.8':
            // Disability Support Services for Students and Employees - Support Services Implemented
            if ($showAllCampuses) {
                $sql = "SELECT 
                            service_title as title,
                            description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_support_services_dets 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            service_title as title,
                            description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_support_services_dets 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund' => $row['fund']
                ];
            }
            break;
            
        case '10.8.9':
            // Disability Access Scheme - Access Schemes Implemented
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title_scheme as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_disabilit_access_shcemes 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            title_scheme as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_disabilit_access_shcemes 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund' => $row['fund']
                ];
            }
            break;
            
        case '10.8.10':
            // Disability Accommodation Policy - PPAs Implemented
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title_ppa as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_disability_content 
                        WHERE sdg_ID = 10 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            title_ppa as title,
                            short_description as description,
                            total_cost as cost,
                            fund_source as fund
                        FROM tb_disability_content 
                        WHERE sdg_ID = 10 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund' => $row['fund']
                ];
            }
            break;
            
        default:
            die('Invalid sub-indicator');
    }
    
    return $data;
}

// Function to get headers based on sub-indicator (matching sdg10table.php exactly)
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '10.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Number of Citations'];
        case '10.3.1.1.1':
        case '10.3.2.1.1':
            return ['Category', 'Number of Students'];
        case '10.3.1.1.2':
        case '10.3.2.1.2':
            return ['Category', 'Percentage'];
        case '10.3.1.2':
        case '10.3.2.2':
            return ['Type of Disability', 'Number of Students'];
        case '10.4.1.1':
        case '10.4.2.1':
        case '10.7.1.1':
        case '10.7.2.1':
            return ['Category', 'Male', 'Female', 'Total'];
        case '10.4.1.2':
        case '10.4.2.2':
        case '10.5.1.2':
        case '10.5.2.2':
        case '10.7.1.2':
        case '10.7.2.2':
            return ['Category', 'Percentage'];
        case '10.5.1.1':
        case '10.5.2.1':
            return ['Category', 'Total'];
        case '10.6.1.1':
        case '10.6.2.1':
            return ['Religion', 'Male', 'Female', 'Total'];
        case '10.6.1.2':
        case '10.6.2.2':
            return ['Religion', 'Percentage'];
        case '10.6.1.3':
        case '10.6.2.3':
            return ['Description', 'Total'];
        case '10.6.1.4':
        case '10.6.2.4':
            return ['Description', 'Percentage'];
        case '10.8.1':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '10.8.2.1.1':
        case '10.8.2.2.1':
            return ['Category', 'Male', 'Female', 'Total'];
        case '10.8.2.1.2':
        case '10.8.2.2.2':
            return ['Category', 'Percentage'];
        case '10.8.3':
            return ['Title of Recruitment Program', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '10.8.4':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '10.8.5':
            return ['Description', 'Response'];
        case '10.8.6':
        case '10.8.8':
        case '10.8.9':
        case '10.8.10':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '10.8.7':
            return ['Description', 'Total'];
        default:
            return ['Data'];
    }
}

// Function to get filename
function getFilename($sub_indicator, $year, $campus) {
    $descriptiveNames = [
        '10.1.1' => 'Research on Reduced Inequalities',
        '10.3.1.1.1' => 'Student Disability Overview - Numbers',
        '10.3.1.1.2' => 'Student Disability Overview - Percentages',
        '10.3.1.2' => 'Types of Disabilities - Students',
        '10.3.2.1.1' => 'Employee Disability Overview - Numbers',
        '10.3.2.1.2' => 'Employee Disability Overview - Percentages',
        '10.3.2.2' => 'Types of Disabilities - Employees',
        '10.4.1.1' => 'IP Students - Numbers',
        '10.4.1.2' => 'IP Students - Percentages',
        '10.4.2.1' => 'IP Employees - Numbers',
        '10.4.2.2' => 'IP Employees - Percentages',
        '10.5.1.1' => 'LGBTQIA+ Students - Numbers',
        '10.5.1.2' => 'LGBTQIA+ Students - Percentages',
        '10.5.2.1' => 'LGBTQIA+ Employees - Numbers',
        '10.5.2.2' => 'LGBTQIA+ Employees - Percentages',
        '10.6.1.1' => 'Religious Groups Distribution - Students',
        '10.6.1.2' => 'Top 3 Religious Affiliations - Students',
        '10.6.1.3' => 'Not Affiliated (No Religion) - Total Numbers - Students',
        '10.6.1.4' => 'Not Affiliated (No Religion) - Percentage - Students',
        '10.6.2.1' => 'Religious Groups Distribution - Employees',
        '10.6.2.2' => 'Top 3 Religious Affiliations - Employees',
        '10.6.2.3' => 'Not Affiliated (No Religion) - Total Numbers - Employees',
        '10.6.2.4' => 'Not Affiliated (No Religion) - Percentage - Employees',
        '10.7.1.1' => 'Refugee Students - Numbers',
        '10.7.1.2' => 'Refugee Students - Percentages',
        '10.7.2.1' => 'Refugee Employees - Numbers',
        '10.7.2.2' => 'Refugee Employees - Percentages',
        '10.8.1' => 'Non-discriminatory Admissions Policy',
        '10.8.2.1.1' => 'Student Applicants Tracking - Numbers',
        '10.8.2.1.2' => 'Student Applicants Tracking - Percentages',
        '10.8.2.2.1' => 'Job Applicants Tracking - Numbers',
        '10.8.2.2.2' => 'Job Applicants Tracking - Percentages',
        '10.8.3' => 'Access to University Underrepresented Groups Recruit',
        '10.8.4' => 'Anti-Discrimination Policies',
        '10.8.5' => 'Campus diversity officer',
        '10.8.6' => 'Support for Underrepresented Groups (exclude PWDs)',
        '10.8.7' => 'Accessible Facilities',
        '10.8.8' => 'Disability Support Services for Students and Employees',
        '10.8.9' => 'Disability Access Scheme',
        '10.8.10' => 'Disability Accommodation Policy'
    ];
    
    $name = $descriptiveNames[$sub_indicator] ?? $sub_indicator;
    return 'SDG10_' . $name . '_' . $year . '_' . $campus;
}

// Get data
$result = getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses, $createCampusWhere, $executeQuery, $executeQueryWithCampus, $executeQueryWithDynamicCampus, $campus);

// Handle both old format (just data array) and new format (array with data and headers keys)
if (is_array($result) && isset($result['data']) && isset($result['headers'])) {
    $data = $result['data'];
    $headers = $result['headers'];
} else {
    $data = $result;
    $headers = getHeaders($sub_indicator);
}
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
        $firstColumn = true;
        foreach ($row as $key => $value) {
            $style = '';
            // Convert value to string if it's an array or other type
            if (is_array($value)) {
                $value = implode(', ', $value);
            } elseif (!is_string($value)) {
                $value = (string)$value;
            }
            
            if ($firstColumn && is_string($value) && (strpos($value, 'Total') === 0 || $value === 'Total') && $value !== 'Total number of PWD students' && $value !== 'Total number of PWD employees' && $value !== 'Total number of students who are not affiliated with any religious denomination' && $value !== 'Total number of employees who are not affiliated with any religious denomination' && $value !== 'Total number of facilities available in the campus for PWDs') {
                $style = 'font-weight: bold;';
            }
            echo '<td style="' . $style . '">' . htmlspecialchars($value) . '</td>';
            $firstColumn = false;
        }
        echo '</tr>';
    }
    echo '</tbody>';
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
}
?>
