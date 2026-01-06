<?php
session_start();
require_once '../../../process/server/conn.php';

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? '';

// Handle campus filtering
$userCampus = $_SESSION['campus'] ?? null;
$selectedCampus = $campus ?: $userCampus;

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

$campusCondition = getCampusCondition($selectedCampus);
$showAllCampuses = ($selectedCampus === 'CSD');
$campusFilter = [];

if (!$showAllCampuses) {
    if ($selectedCampus === 'PABLO_BORBON_CAMPUSES') {
        $campusFilter = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    } elseif ($selectedCampus === 'ALANGILAN_CAMPUSES') {
        $campusFilter = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    } else {
        $campusFilter = [$selectedCampus];
    }
}

// Function to get data for each sub-indicator
function getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses) {
    $data = [];
    
    switch ($sub_indicator) {
        case '3.1.1':
            // Research on health and wellbeing - Match SDG 2.1.1 format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            r.title_of_research as title, 
                            r.author, 
                            r.year_of_publication as year, 
                            r.total_citations as citations
                        FROM tb_research_content rc
                        JOIN tb_researches r ON rc.content_id = r.content_id
                        WHERE rc.sdg_ID = 3 AND rc.created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            r.title_of_research as title, 
                            r.author, 
                            r.year_of_publication as year, 
                            r.total_citations as citations
                        FROM tb_research_content rc
                        JOIN tb_researches r ON rc.content_id = r.content_id
                        WHERE rc.sdg_ID = 3 AND rc.campus IN ($placeholders) AND rc.created_year = ?";
                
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
            
        case '3.2.1':
            // Collaborations with Health Institutions - Only Details of Collaborations
            // Get collaboration details - same order as table
            if ($showAllCampuses) {
                $sql = "SELECT 
                            health_institutions,
                            category,
                            number_years_collab,
                            project_title,
                            total_cost,
                            fund_source
                        FROM tb_list_collabs_health
                        WHERE sdg_ID = 3 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            health_institutions,
                            category,
                            number_years_collab,
                            project_title,
                            total_cost,
                            fund_source
                        FROM tb_list_collabs_health
                        WHERE sdg_ID = 3 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'name' => $row['health_institutions'],
                    'category' => $row['category'],
                    'years' => $row['number_years_collab'],
                    'project' => $row['project_title'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            break;
            
        case '3.2.2':
            // Health Outreach Programmes - Only Details of Health Outreach PPAs
            // Get PPA details
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_ppa_details
                        WHERE subindicator_no = '3.2.2' AND created_year = ?";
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
                        WHERE subindicator_no = '3.2.2' AND campus IN ($placeholders) AND created_year = ?";
                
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
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            break;
            
        case '3.2.3':
            // Shared Sport Facilities
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(total_approved_request) as total_approved_request,
                            SUM(male_guest + female_guest) as total_guest_free_access,
                            SUM(amount_generated) as amount_generated
                        FROM tb_shared_sport_facility
                        WHERE sdg_ID = 3 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(total_approved_request) as total_approved_request,
                            SUM(male_guest + female_guest) as total_guest_free_access,
                            SUM(amount_generated) as amount_generated
                        FROM tb_shared_sport_facility
                        WHERE sdg_ID = 3 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $data[] = [
                    'description' => 'Total number of approved requests from the community',
                    'value' => $row['total_approved_request']
                ];
                $data[] = [
                    'description' => 'Total number of guests who benefited from free access',
                    'value' => $row['total_guest_free_access']
                ];
                $data[] = [
                    'description' => 'Total amount generated from paid access to sport facilities (PHP)',
                    'value' => $row['amount_generated']
                ];
            }
            break;

        case '3.2.3.1':
            // Campus Sharing of Sports Facilities - Majority across grouped campus selections
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(has_yes) AS yes_campuses,
                            SUM(has_no) AS no_campuses
                        FROM (
                            SELECT campus,
                                   CASE WHEN SUM(CASE WHEN campus_share_school_facility > 0 THEN 1 ELSE 0 END) > 0 THEN 1 ELSE 0 END AS has_yes,
                                   CASE WHEN SUM(CASE WHEN campus_share_school_facility > 0 THEN 1 ELSE 0 END) = 0 THEN 1 ELSE 0 END AS has_no
                            FROM tb_shared_sport_facility
                            WHERE sdg_ID = 3 AND created_year = ?
                            GROUP BY campus
                        ) per_campus";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(has_yes) AS yes_campuses,
                            SUM(has_no) AS no_campuses
                        FROM (
                            SELECT campus,
                                   CASE WHEN SUM(CASE WHEN campus_share_school_facility > 0 THEN 1 ELSE 0 END) > 0 THEN 1 ELSE 0 END AS has_yes,
                                   CASE WHEN SUM(CASE WHEN campus_share_school_facility > 0 THEN 1 ELSE 0 END) = 0 THEN 1 ELSE 0 END AS has_no
                            FROM tb_shared_sport_facility
                            WHERE sdg_ID = 3 AND campus IN ($placeholders) AND created_year = ?
                            GROUP BY campus
                        ) per_campus";
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }

            $stmt->execute();
            $result = $stmt->get_result();
            $yes_campuses = 0; $no_campuses = 0;
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $yes_campuses = (int)($row['yes_campuses'] ?? 0);
                $no_campuses = (int)($row['no_campuses'] ?? 0);
            }
            $value = ($yes_campuses >= $no_campuses) ? 'Yes' : 'No';
            $data[] = [
                'description' => 'Does your campus share sports facilities to the general public?',
                'value' => $value
            ];
            break;

        case '3.2.3.2':
            // Shared Sport Facilities Totals
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(total_approved_request) as total_approved_request,
                            SUM(male_guest + female_guest) as total_guest_free_access,
                            SUM(amount_generated) as amount_generated
                        FROM tb_shared_sport_facility
                        WHERE sdg_ID = 3 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(total_approved_request) as total_approved_request,
                            SUM(male_guest + female_guest) as total_guest_free_access,
                            SUM(amount_generated) as amount_generated
                        FROM tb_shared_sport_facility
                        WHERE sdg_ID = 3 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $data[] = [
                    'description' => 'Total number of approved requests from the community',
                    'value' => $row['total_approved_request']
                ];
                $data[] = [
                    'description' => 'Total number of guests who benefited from free access',
                    'value' => $row['total_guest_free_access']
                ];
                $data[] = [
                    'description' => 'Total amount generated from paid access to sport facilities (PHP)',
                    'value' => $row['amount_generated']
                ];
            }
            break;
            
        case '3.2.4.1':
            // Student Statistics - Match backend query exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            $sql = "SELECT 
                        SUM(total_sexually_active) AS total_sexually_active,
                        SUM(preg_stud) AS preg_stud,
                        SUM(given_birth_stud) AS given_birth_stud,
                        SUM(preg_loss_stud) AS preg_loss_stud,
                        SUM(impreg_stud) AS impreg_stud,
                        SUM(tested_hiv_stud) AS tested_hiv_stud
                    FROM tb_health_services_students WHERE $campusCondition";
            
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
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $data[] = [
                    'indicator' => 'Total number of sexually active students (male/female)',
                    'count' => $row['total_sexually_active']
                ];
                $data[] = [
                    'indicator' => 'Total number of pregnant students',
                    'count' => $row['preg_stud']
                ];
                $data[] = [
                    'indicator' => 'Total number of students who have already given birth',
                    'count' => $row['given_birth_stud']
                ];
                $data[] = [
                    'indicator' => 'Total number of students with pregnancy loss',
                    'count' => $row['preg_loss_stud']
                ];
                $data[] = [
                    'indicator' => 'Total number of students who have impregnated someone',
                    'count' => $row['impreg_stud']
                ];
                $data[] = [
                    'indicator' => 'Total number of students tested for HIV/AIDS',
                    'count' => $row['tested_hiv_stud']
                ];
            }
            break;
            
        case '3.2.4.2':
            // Percentage Breakdown
            if ($showAllCampuses) {
                $sql = "SELECT 
                            AVG(percent_sexually_act_stud) as percent_sexually_act_stud,
                            AVG(percent_pregnant_stud) as percent_pregnant_stud,
                            AVG(percent_birth_stud) as percent_birth_stud,
                            AVG(percent_loss_stud) as percent_loss_stud,
                            AVG(percent_impreg_stud) as percent_impreg_stud,
                            AVG(percent_hiv_stud) as percent_hiv_stud
                        FROM tb_health_services_students
                        WHERE created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            AVG(percent_sexually_act_stud) as percent_sexually_act_stud,
                            AVG(percent_pregnant_stud) as percent_pregnant_stud,
                            AVG(percent_birth_stud) as percent_birth_stud,
                            AVG(percent_loss_stud) as percent_loss_stud,
                            AVG(percent_impreg_stud) as percent_impreg_stud,
                            AVG(percent_hiv_stud) as percent_hiv_stud
                        FROM tb_health_services_students
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $data[] = [
                    'description' => 'Percentage of total student population who are sexually active',
                    'percentage' => number_format($row['percent_sexually_act_stud'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of female students currently pregnant',
                    'percentage' => number_format($row['percent_pregnant_stud'], 2) 
                ];
                $data[] = [
                    'description' => 'Percentage of female students who have already given birth',
                    'percentage' => number_format($row['percent_birth_stud'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of female students who experienced pregnancy loss',
                    'percentage' => number_format($row['percent_loss_stud'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of male students who have impregnated someone',
                    'percentage' => number_format($row['percent_impreg_stud'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of students (male/female) tested for HIV/AIDS',
                    'percentage' => number_format($row['percent_hiv_stud'], 2)
                ];
            }
            break;
            
        case '3.2.4.3':
            // List of Sexual and Reproductive Health-Care Services (PPAs)
            if ($showAllCampuses) {
                $sql = "SELECT 
                            title,
                            short_description,
                            total_cost,
                            fund_source
                        FROM tb_ppa_details
                        WHERE subindicator_no = '3.2.4' AND created_year = ?";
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
                        WHERE subindicator_no = '3.2.4' AND campus IN ($placeholders) AND created_year = ?";
                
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
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            break;
            
        case '3.2.5.1':
            // Employee Statistics - Match backend query exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            $sql = "SELECT 
                        SUM(total_sexually_active) AS total_sexually_active,
                        SUM(preg_emp) AS preg_emp,
                        SUM(given_birth_emp) AS given_birth_emp,
                        SUM(preg_loss_emp) AS preg_loss_emp,
                        SUM(impreg_emp) AS impreg_emp,
                        SUM(tested_hiv_emp) AS tested_hiv_emp
                    FROM tb_health_services_employee WHERE $campusCondition";
            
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
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $data[] = [
                    'indicator' => 'Total number of sexually active employees',
                    'count' => $row['total_sexually_active']
                ];
                $data[] = [
                    'indicator' => 'Total number of pregnant employees',
                    'count' => $row['preg_emp']
                ];
                $data[] = [
                    'indicator' => 'Total number of employees who have already given birth',
                    'count' => $row['given_birth_emp']
                ];
                $data[] = [
                    'indicator' => 'Total number of employees with pregnancy loss',
                    'count' => $row['preg_loss_emp']
                ];
                $data[] = [
                    'indicator' => 'Total number of employees who have impregnated someone',
                    'count' => $row['impreg_emp']
                ];
                $data[] = [
                    'indicator' => 'Total number of employees tested for HIV/AIDS',
                    'count' => $row['tested_hiv_emp']
                ];
            }
            break;
            
        case '3.2.5.2':
            // Percentage Breakdown - Match backend query exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            $sql = "SELECT 
                        AVG(percent_sexually_act_emp) AS percent_sexually_act_emp,
                        AVG(percent_pregnant_emp) AS percent_pregnant_emp,
                        AVG(percent_birth_emp) AS percent_birth_emp,
                        AVG(percent_loss_emp) AS percent_loss_emp,
                        AVG(percent_impreg_emp) AS percent_impreg_emp,
                        AVG(percent_hiv_emp) AS percent_hiv_emp
                    FROM tb_health_services_employee WHERE $campusCondition";
            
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
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $data[] = [
                    'description' => 'Percentage of employees who are sexually active',
                    'percentage' => number_format($row['percent_sexually_act_emp'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of female employees currently pregnant',
                    'percentage' => number_format($row['percent_pregnant_emp'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of female employees who have already given birth',
                    'percentage' => number_format($row['percent_birth_emp'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of female employees who experienced pregnancy loss',
                    'percentage' => number_format($row['percent_loss_emp'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of male employees who have impregnated someone',
                    'percentage' => number_format($row['percent_impreg_emp'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of employees (male and female) who have been tested for HIV/AIDS',
                    'percentage' => number_format($row['percent_hiv_emp'], 2)
                ];
            }
            break;
            
        case '3.2.5.3':
            // Sexual and Reproductive Health-Care Services - Only PPA Details
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Get PPA details
            $sql = "SELECT 
                        title,
                        short_description,
                        total_cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '3.2.5' AND $campusCondition";
            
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
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            break;
            
        case '3.2.6.1':
            // Mental Health Statistics - Match backend query exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            $sql = "SELECT 
                        SUM(total_stud_psychiatric) AS total_stud_psychiatric,
                        SUM(total_emp_psychiatric) AS total_emp_psychiatric
                    FROM tb_mental_health_support WHERE $campusCondition";
            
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
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $data[] = [
                    'indicator' => 'Total number of students with psychiatric disorders',
                    'count' => $row['total_stud_psychiatric']
                ];
                $data[] = [
                    'indicator' => 'Total number of employees with psychiatric disorders',
                    'count' => $row['total_emp_psychiatric']
                ];
            }
            break;
            
        case '3.2.6.2':
            // Mental Health Programs and Activities - Only PPA Details
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Get PPA details
            $sql = "SELECT 
                        title,
                        short_description,
                        total_cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '3.2.6' AND $campusCondition";
            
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
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            break;
            
        case '3.2.7':
            // Smoke/Vape-Free Policy - Only PPA Details
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Get PPA details
            $sql = "SELECT 
                        title,
                        short_description,
                        total_cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '3.2.7' AND $campusCondition";
            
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
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            break;
    }
    
    return $data;
}

// Function to get headers for each sub-indicator
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '3.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
        case '3.2.1':
            return ['Name of Health Institution', 'Category', 'Years in Collaboration', 'Project Title/Description', 'Total Cost (PHP)', 'Fund Source'];
        case '3.2.2':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '3.2.3':
            return ['Description', 'Value'];
        case '3.2.3.1':
            return ['Description', 'Value'];
        case '3.2.3.2':
            return ['Description', 'Value'];
        case '3.2.4.1':
            return ['Indicator', 'Count'];
        case '3.2.4.2':
            return ['Description', 'Percentage'];
        case '3.2.4.3':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '3.2.5.1':
            return ['Indicator', 'Count'];
        case '3.2.5.2':
            return ['Description', 'Percentage'];
        case '3.2.5.3':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '3.2.6.1':
            return ['Indicator', 'Count'];
        case '3.2.6.2':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '3.2.7':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        default:
            return ['Data'];
    }
}

// Function to get filename for each sub-indicator
function getFilename($sub_indicator, $year, $campus) {
    $campusName = str_replace('_', ' ', $campus);
    
    // Special naming for 3.2.4 and 3.2.5 sub-indicators
    switch ($sub_indicator) {
        case '3.2.4.1':
            return "sdg3_3.2.4_Student_Statistics_{$year}_{$campusName}";
        case '3.2.4.2':
            return "sdg3_3.2.4_Percentage_Breakdown_{$year}_{$campusName}";
        case '3.2.4.3':
            return "sdg3_3.2.4_List_of_Sexual_and_Reproductive_Health_Care_Services_PPAs_{$year}_{$campusName}";
        case '3.2.5.1':
            return "sdg3_3.2.5_Employee_Statistics_{$year}_{$campusName}";
        case '3.2.5.2':
            return "sdg3_3.2.5_Percentage_Breakdown_{$year}_{$campusName}";
        case '3.2.5.3':
            return "sdg3_3.2.5_Sexual_and_Reproductive_Health_Care_Services_{$year}_{$campusName}";
        case '3.2.6.1':
            return "sdg3_3.2.6_Mental_Health_Statistics_{$year}_{$campusName}";
        case '3.2.6.2':
            return "sdg3_3.2.6_Mental_Health_Programs_and_Activities_{$year}_{$campusName}";
        case '3.2.3.1':
            return "sdg3_3.2.3_Campus_Sharing_of_Sports_Facilities_{$year}_{$campusName}";
        case '3.2.3.2':
            return "sdg3_3.2.3_Shared_Sport_Facilities_Totals_{$year}_{$campusName}";
        default:
            return "sdg3_{$sub_indicator}_{$year}_{$campusName}";
    }
}

// Get data
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses);

if (empty($data)) {
    echo "No data available for this sub-indicator";
    exit;
}

// Export based on format
if ($format === 'csv') {
    $campusNameForFile = ($selectedCampus === 'CSD') ? 'ALL CAMPUSES' : str_replace('_', ' ', $selectedCampus);
    $filename = preg_replace('/_'.preg_quote(str_replace('_', ' ', $selectedCampus), '/').'$/', '_'.$campusNameForFile, getFilename($sub_indicator, $year, $selectedCampus));
    if ($selectedCampus === 'CSD') { $filename = preg_replace('/_ALL CAMPUSES$/', '_ALL CAMPUSES', $filename); }
    $filename .= '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    $headers = getHeaders($sub_indicator);
    fputcsv($output, $headers);
    
    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
} else {
    // Excel format
    $campusNameForFile = ($selectedCampus === 'CSD') ? 'ALL CAMPUSES' : str_replace('_', ' ', $selectedCampus);
    $filename = preg_replace('/_'.preg_quote(str_replace('_', ' ', $selectedCampus), '/').'$/', '_'.$campusNameForFile, getFilename($sub_indicator, $year, $selectedCampus));
    if ($selectedCampus === 'CSD') { $filename = preg_replace('/_ALL CAMPUSES$/', '_ALL CAMPUSES', $filename); }
    $filename .= '.xls';
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $headers = getHeaders($sub_indicator);
    
    echo '<table border="1">';
    echo '<tr>';
    foreach ($headers as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>';
    
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $value) {
            echo '<td>' . htmlspecialchars($value) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table>';
}
?>
