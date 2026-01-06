<?php
session_start();
require_once '../../../process/server/conn.php';

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$section = $_GET['section'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? $_SESSION['campus'] ?? '';

// Raw export flag (per-campus raw rows)
$GLOBALS['export_raw'] = (isset($_GET['raw']) && $_GET['raw'] === '1');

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

// Get data based on sub-indicator and section
$data = getSubIndicatorData($conn, $sub_indicator, $section, $year, $campusFilter, $showAllCampuses);

if (empty($data)) {
    die("No data available for export.");
}

// Get headers
$headers = getHeaders($sub_indicator, $section);

// Get filename
$filename = getFilename($sub_indicator, $section, $year, $campus);
// CSD → ALL CAMPUSES in filename
if ($campus === 'CSD') {
    $filename = preg_replace('/_' . preg_quote($campus, '/') . '$/', '_ALL CAMPUSES', $filename);
}

// Export based on format
if ($format === 'csv') {
    exportCSV($data, $headers, $filename);
} else {
    exportExcel($data, $headers, $filename);
}

function getSubIndicatorData($conn, $sub_indicator, $section, $year, $campusFilter, $showAllCampuses) {
    $data = [];
    $exportRaw = $GLOBALS['export_raw'] ?? false;
    
    switch ($sub_indicator) {
        case '1.1.1':
            // Research on Poverty
            $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses, 'rc');
            $sql = "SELECT 
                        r.title_of_research as title,
                        r.author as author,
                        r.year_of_publication as year,
                        r.total_citations as citations
                    FROM tb_researches r
                    JOIN tb_research_content rc ON r.content_id = rc.content_id
                    WHERE rc.sdg_ID = 1 AND rc.research_on_poverty > 0 AND $campusCondition";
            
            if (!empty($year)) {
                $sql .= " AND rc.created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
            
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
            
        case '1.2.1':
            switch ($section) {
                case 'student_population':
                    // Student Overall Population
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    if ($exportRaw) {
                        // Per-campus raw rows (one row per campus per year level)
                        $sql = "SELECT campus,
                                       SUM(overall_first_year) AS overall_first_year,
                                       SUM(overall_second_year) AS overall_second_year,
                                       SUM(overall_third_year) AS overall_third_year,
                                       SUM(overall_fourth_year) AS overall_fourth_year,
                                       SUM(overall_fifth_year) AS overall_fifth_year
                                FROM tb_tuition_ass
                                WHERE $campusCondition";
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        $sql .= " GROUP BY campus";
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        while ($row = $res->fetch_assoc()) {
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'First Year', 'total' => $row['overall_first_year']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Second Year', 'total' => $row['overall_second_year']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Third Year', 'total' => $row['overall_third_year']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Fourth Year', 'total' => $row['overall_fourth_year']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Fifth Year', 'total' => $row['overall_fifth_year']];
                        }
                    } else {
                        // Aggregated totals across campuses
                        $sql = "SELECT 
                                    SUM(overall_first_year) AS overall_first_year,
                                    SUM(overall_second_year) AS overall_second_year,
                                    SUM(overall_third_year) AS overall_third_year,
                                    SUM(overall_fourth_year) AS overall_fourth_year,
                                    SUM(overall_fifth_year) AS overall_fifth_year
                                FROM tb_tuition_ass 
                                WHERE $campusCondition";
                        
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($row = $result->fetch_assoc()) {
                            $data[] = ['year_level' => 'First Year', 'total' => $row['overall_first_year']];
                            $data[] = ['year_level' => 'Second Year', 'total' => $row['overall_second_year']];
                            $data[] = ['year_level' => 'Third Year', 'total' => $row['overall_third_year']];
                            $data[] = ['year_level' => 'Fourth Year', 'total' => $row['overall_fourth_year']];
                            $data[] = ['year_level' => 'Fifth Year', 'total' => $row['overall_fifth_year']];
                        }
                    }
                    break;
                    
                case 'tuition_assistance':
                    // Tuition Assistance Distribution (match table layout: Description, Percentage rows)
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    if ($exportRaw) {
                        $sql = "SELECT campus,
                                       private_funded_scholarship,
                                       government_funded_scholarship,
                                       both_scholarships,
                                       other_scholarships
                                FROM tb_tuition_ass
                                WHERE $campusCondition";
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        while ($row = $res->fetch_assoc()) {
                            $data[] = [
                                'campus' => $row['campus'],
                                'private_funded' => $row['private_funded_scholarship'],
                                'government_funded' => $row['government_funded_scholarship'],
                                'both_scholarships' => $row['both_scholarships'],
                                'other_scholarships' => $row['other_scholarships']
                            ];
                        }
                    } else {
                        $sql = "SELECT 
                                    AVG(private_funded_scholarship) AS private_funded_scholarship,
                                    AVG(government_funded_scholarship) AS government_funded_scholarship,
                                    AVG(both_scholarships) AS both_scholarships,
                                    AVG(other_scholarships) AS other_scholarships
                                FROM tb_tuition_ass 
                                WHERE $campusCondition";
                        
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($row = $result->fetch_assoc()) {
                            $data[] = ['Received private-funded scholarship', number_format((float)$row['private_funded_scholarship'], 2)];
                            $data[] = ['Received government-funded scholarship', number_format((float)$row['government_funded_scholarship'], 2)];
                            $data[] = ['Received both private and government-funded scholarships', number_format((float)$row['both_scholarships'], 2)];
                            $data[] = ['Received other available scholarships', number_format((float)$row['other_scholarships'], 2)];
                        }
                    }
                    break;
                    
                case 'tuition_assistance_proportions_general':
                    // Proportion of students who received tuition assistance (general campus population)
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    if ($exportRaw) {
                        $sql = "SELECT campus,
                                       private_funded_scholarship,
                                       government_funded_scholarship,
                                       both_scholarships,
                                       other_scholarships
                                FROM tb_tuition_ass
                                WHERE $campusCondition";
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        while ($row = $res->fetch_assoc()) {
                            $data[] = [
                                'campus' => $row['campus'],
                                'private_funded' => $row['private_funded_scholarship'],
                                'government_funded' => $row['government_funded_scholarship'],
                                'both_scholarships' => $row['both_scholarships'],
                                'other_scholarships' => $row['other_scholarships']
                            ];
                        }
                    } else {
                        $sql = "SELECT 
                                    AVG(private_funded_scholarship) AS private_funded_scholarship,
                                    AVG(government_funded_scholarship) AS government_funded_scholarship,
                                    AVG(both_scholarships) AS both_scholarships,
                                    AVG(other_scholarships) AS other_scholarships
                                FROM tb_tuition_ass 
                                WHERE $campusCondition";
                        
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($row = $result->fetch_assoc()) {
                            $data[] = ['Campus students\' population received private-funded scholarship', number_format((float)$row['private_funded_scholarship'], 2)];
                            $data[] = ['Campus students\' population received government-funded scholarship', number_format((float)$row['government_funded_scholarship'], 2)];
                            $data[] = ['Campus students\' population received both private and government-funded scholarships', number_format((float)$row['both_scholarships'], 2)];
                            $data[] = ['Campus students\' population received other available scholarships', number_format((float)$row['other_scholarships'], 2)];
                        }
                    }
                    break;
                    
                case 'tuition_assistance_proportions':
                    // Tuition Assistance Proportions (Low-Income) and Scholarship Percentages
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    if ($exportRaw) {
                        $sql = "SELECT campus,
                                       low_income_private_scholarship,
                                       low_income_government_scholarship,
                                       low_income_both_scholarships,
                                       low_income_other_scholarships
                                FROM tb_tuition_ass
                                WHERE $campusCondition";
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        while ($row = $res->fetch_assoc()) {
                            $data[] = [
                                'campus' => $row['campus'],
                                'private_funded' => $row['low_income_private_scholarship'],
                                'government_funded' => $row['low_income_government_scholarship'],
                                'both_scholarships' => $row['low_income_both_scholarships'],
                                'other_scholarships' => $row['low_income_other_scholarships']
                            ];
                        }
                    } else {
                        $sql = "SELECT 
                                    AVG(low_income_private_scholarship) AS low_income_private_scholarship,
                                    AVG(low_income_government_scholarship) AS low_income_government_scholarship,
                                    AVG(low_income_both_scholarships) AS low_income_both_scholarships,
                                    AVG(low_income_other_scholarships) AS low_income_other_scholarships
                                FROM tb_tuition_ass 
                                WHERE $campusCondition";
                        
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($row = $result->fetch_assoc()) {
                            $data[] = ['Campus low income students\' population received private-funded scholarship', number_format((float)$row['low_income_private_scholarship'], 2)];
                            $data[] = ['Campus low income students\' population received government-funded scholarship', number_format((float)$row['low_income_government_scholarship'], 2)];
                            $data[] = ['Campus low income students\' population received both private and government-funded scholarships', number_format((float)$row['low_income_both_scholarships'], 2)];
                            $data[] = ['Campus low income students\' population received other available scholarship', number_format((float)$row['low_income_other_scholarships'], 2)];
                        }
                    }
                    break;
                    
                case 'low_income_families':
                    // Students from Low-Income Families
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    if ($exportRaw) {
                        $sql = "SELECT campus,
                                       SUM(first_low_income_students_male) AS first_low_income_students_male,
                                       SUM(first_low_income_students_female) AS first_low_income_students_female,
                                       SUM(tot_first_low_income_students) AS tot_first_low_income_students,
                                       SUM(second_low_income_students_male) AS second_low_income_students_male,
                                       SUM(second_low_income_students_female) AS second_low_income_students_female,
                                       SUM(tot_second_low_income_students) AS tot_second_low_income_students,
                                       SUM(third_low_income_students_male) AS third_low_income_students_male,
                                       SUM(third_low_income_students_female) AS third_low_income_students_female,
                                       SUM(tot_third_low_income_students) AS tot_third_low_income_students,
                                       SUM(fourth_low_income_students_male) AS fourth_low_income_students_male,
                                       SUM(fourth_low_income_students_female) AS fourth_low_income_students_female,
                                       SUM(tot_fourth_low_income_students) AS tot_fourth_low_income_students,
                                       SUM(fifth_low_income_students_male) AS fifth_low_income_students_male,
                                       SUM(fifth_low_income_students_female) AS fifth_low_income_students_female,
                                       SUM(tot_fifth_low_income_students) AS tot_fifth_low_income_students
                                FROM tb_tuition_ass
                                WHERE $campusCondition";
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        $sql .= " GROUP BY campus";
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        while ($row = $res->fetch_assoc()) {
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'First Year', 'male' => $row['first_low_income_students_male'], 'female' => $row['first_low_income_students_female'], 'total' => $row['tot_first_low_income_students']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Second Year', 'male' => $row['second_low_income_students_male'], 'female' => $row['second_low_income_students_female'], 'total' => $row['tot_second_low_income_students']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Third Year', 'male' => $row['third_low_income_students_male'], 'female' => $row['third_low_income_students_female'], 'total' => $row['tot_third_low_income_students']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Fourth Year', 'male' => $row['fourth_low_income_students_male'], 'female' => $row['fourth_low_income_students_female'], 'total' => $row['tot_fourth_low_income_students']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Fifth Year', 'male' => $row['fifth_low_income_students_male'], 'female' => $row['fifth_low_income_students_female'], 'total' => $row['tot_fifth_low_income_students']];
                        }
                    } else {
                        $sql = "SELECT 
                                    SUM(first_low_income_students_male) AS first_low_income_students_male,
                                    SUM(first_low_income_students_female) AS first_low_income_students_female,
                                    SUM(tot_first_low_income_students) AS tot_first_low_income_students,
                                    SUM(second_low_income_students_male) AS second_low_income_students_male,
                                    SUM(second_low_income_students_female) AS second_low_income_students_female,
                                    SUM(tot_second_low_income_students) AS tot_second_low_income_students,
                                    SUM(third_low_income_students_male) AS third_low_income_students_male,
                                    SUM(third_low_income_students_female) AS third_low_income_students_female,
                                    SUM(tot_third_low_income_students) AS tot_third_low_income_students,
                                    SUM(fourth_low_income_students_male) AS fourth_low_income_students_male,
                                    SUM(fourth_low_income_students_female) AS fourth_low_income_students_female,
                                    SUM(tot_fourth_low_income_students) AS tot_fourth_low_income_students,
                                    SUM(fifth_low_income_students_male) AS fifth_low_income_students_male,
                                    SUM(fifth_low_income_students_female) AS fifth_low_income_students_female,
                                    SUM(tot_fifth_low_income_students) AS tot_fifth_low_income_students
                                FROM tb_tuition_ass 
                                WHERE $campusCondition";
                        
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($row = $result->fetch_assoc()) {
                            $data[] = ['year_level' => 'First Year', 'male' => $row['first_low_income_students_male'], 'female' => $row['first_low_income_students_female'], 'total' => $row['tot_first_low_income_students']];
                            $data[] = ['year_level' => 'Second Year', 'male' => $row['second_low_income_students_male'], 'female' => $row['second_low_income_students_female'], 'total' => $row['tot_second_low_income_students']];
                            $data[] = ['year_level' => 'Third Year', 'male' => $row['third_low_income_students_male'], 'female' => $row['third_low_income_students_female'], 'total' => $row['tot_third_low_income_students']];
                            $data[] = ['year_level' => 'Fourth Year', 'male' => $row['fourth_low_income_students_male'], 'female' => $row['fourth_low_income_students_female'], 'total' => $row['tot_fourth_low_income_students']];
                            $data[] = ['year_level' => 'Fifth Year', 'male' => $row['fifth_low_income_students_male'], 'female' => $row['fifth_low_income_students_female'], 'total' => $row['tot_fifth_low_income_students']];
                        }
                    }
                    break;
                    
                case '4ps_beneficiaries':
                    // 4Ps Beneficiaries
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    if ($exportRaw) {
                        $sql = "SELECT campus,
                                       SUM(first_mem_4ps_students_male) AS first_mem_4ps_students_male,
                                       SUM(first_mem_4ps_students_female) AS first_mem_4ps_students_female,
                                       SUM(tot_first_mem_4ps_students) AS tot_first_mem_4ps_students,
                                       SUM(second_mem_4ps_students_male) AS second_mem_4ps_students_male,
                                       SUM(second_mem_4ps_students_female) AS second_mem_4ps_students_female,
                                       SUM(tot_second_mem_4ps_students) AS tot_second_mem_4ps_students,
                                       SUM(third_mem_4ps_students_male) AS third_mem_4ps_students_male,
                                       SUM(third_mem_4ps_students_female) AS third_mem_4ps_students_female,
                                       SUM(tot_third_mem_4ps_students) AS tot_third_mem_4ps_students,
                                       SUM(fourth_mem_4ps_students_male) AS fourth_mem_4ps_students_male,
                                       SUM(fourth_mem_4ps_students_female) AS fourth_mem_4ps_students_female,
                                       SUM(tot_fourth_mem_4ps_students) AS tot_fourth_mem_4ps_students,
                                       SUM(fifth_mem_4ps_students_male) AS fifth_mem_4ps_students_male,
                                       SUM(fifth_mem_4ps_students_female) AS fifth_mem_4ps_students_female,
                                       SUM(tot_fifth_mem_4ps_students) AS tot_fifth_mem_4ps_students
                                FROM tb_tuition_ass
                                WHERE $campusCondition";
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        $sql .= " GROUP BY campus";
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        while ($row = $res->fetch_assoc()) {
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'First Year', 'male' => $row['first_mem_4ps_students_male'], 'female' => $row['first_mem_4ps_students_female'], 'total' => $row['tot_first_mem_4ps_students']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Second Year', 'male' => $row['second_mem_4ps_students_male'], 'female' => $row['second_mem_4ps_students_female'], 'total' => $row['tot_second_mem_4ps_students']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Third Year', 'male' => $row['third_mem_4ps_students_male'], 'female' => $row['third_mem_4ps_students_female'], 'total' => $row['tot_third_mem_4ps_students']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Fourth Year', 'male' => $row['fourth_mem_4ps_students_male'], 'female' => $row['fourth_mem_4ps_students_female'], 'total' => $row['tot_fourth_mem_4ps_students']];
                            $data[] = ['campus' => $row['campus'], 'year_level' => 'Fifth Year', 'male' => $row['fifth_mem_4ps_students_male'], 'female' => $row['fifth_mem_4ps_students_female'], 'total' => $row['tot_fifth_mem_4ps_students']];
                        }
                    } else {
                        $sql = "SELECT 
                                    SUM(first_mem_4ps_students_male) AS first_mem_4ps_students_male,
                                    SUM(first_mem_4ps_students_female) AS first_mem_4ps_students_female,
                                    SUM(tot_first_mem_4ps_students) AS tot_first_mem_4ps_students,
                                    SUM(second_mem_4ps_students_male) AS second_mem_4ps_students_male,
                                    SUM(second_mem_4ps_students_female) AS second_mem_4ps_students_female,
                                    SUM(tot_second_mem_4ps_students) AS tot_second_mem_4ps_students,
                                    SUM(third_mem_4ps_students_male) AS third_mem_4ps_students_male,
                                    SUM(third_mem_4ps_students_female) AS third_mem_4ps_students_female,
                                    SUM(tot_third_mem_4ps_students) AS tot_third_mem_4ps_students,
                                    SUM(fourth_mem_4ps_students_male) AS fourth_mem_4ps_students_male,
                                    SUM(fourth_mem_4ps_students_female) AS fourth_mem_4ps_students_female,
                                    SUM(tot_fourth_mem_4ps_students) AS tot_fourth_mem_4ps_students,
                                    SUM(fifth_mem_4ps_students_male) AS fifth_mem_4ps_students_male,
                                    SUM(fifth_mem_4ps_students_female) AS fifth_mem_4ps_students_female,
                                    SUM(tot_fifth_mem_4ps_students) AS tot_fifth_mem_4ps_students
                                FROM tb_tuition_ass 
                                WHERE $campusCondition";
                        
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($row = $result->fetch_assoc()) {
                            $data[] = ['year_level' => 'First Year', 'male' => $row['first_mem_4ps_students_male'], 'female' => $row['first_mem_4ps_students_female'], 'total' => $row['tot_first_mem_4ps_students']];
                            $data[] = ['year_level' => 'Second Year', 'male' => $row['second_mem_4ps_students_male'], 'female' => $row['second_mem_4ps_students_female'], 'total' => $row['tot_second_mem_4ps_students']];
                            $data[] = ['year_level' => 'Third Year', 'male' => $row['third_mem_4ps_students_male'], 'female' => $row['third_mem_4ps_students_female'], 'total' => $row['tot_third_mem_4ps_students']];
                            $data[] = ['year_level' => 'Fourth Year', 'male' => $row['fourth_mem_4ps_students_male'], 'female' => $row['fourth_mem_4ps_students_female'], 'total' => $row['tot_fourth_mem_4ps_students']];
                            $data[] = ['year_level' => 'Fifth Year', 'male' => $row['fifth_mem_4ps_students_male'], 'female' => $row['fifth_mem_4ps_students_female'], 'total' => $row['tot_fifth_mem_4ps_students']];
                        }
                    }
                    break;
            }
            break;
            
        case '1.2.2':
            switch ($section) {
                case 'voucher_types':
                    // Voucher Types - match table format exactly
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    if ($exportRaw) {
                        // Per-campus raw rows matching table format
                        $sql = "SELECT campus,
                                       SUM(student_book_vouchers) AS student_book_vouchers,
                                       SUM(total_amount_provided_books) AS total_amount_provided_books,
                                       SUM(student_computer_vouchers) AS student_computer_vouchers,
                                       SUM(total_amount_provided_computers) AS total_amount_provided_computers,
                                       SUM(student_school_supplies_vouchers) AS student_school_supplies_vouchers,
                                       SUM(total_amount_provided_supplies) AS total_amount_provided_supplies
                                FROM tb_vouchers_study_expenses 
                                WHERE sdg_ID = 1 AND $campusCondition";
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        $sql .= " GROUP BY campus";
                        
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        
                        $stmt->execute();
                        $res = $stmt->get_result();
                        while ($row = $res->fetch_assoc()) {
                            $data[] = ['campus' => $row['campus'], 'Type of Voucher' => 'Vouchers for Books', 'No. of Recipients' => (int)$row['student_book_vouchers'], 'Total Amount Provided' => number_format((float)$row['total_amount_provided_books'], 2)];
                            $data[] = ['campus' => $row['campus'], 'Type of Voucher' => 'Vouchers for Computers', 'No. of Recipients' => (int)$row['student_computer_vouchers'], 'Total Amount Provided' => number_format((float)$row['total_amount_provided_computers'], 2)];
                            $data[] = ['campus' => $row['campus'], 'Type of Voucher' => 'Vouchers for School Supplies', 'No. of Recipients' => (int)$row['student_school_supplies_vouchers'], 'Total Amount Provided' => number_format((float)$row['total_amount_provided_supplies'], 2)];
                        }
                    } else {
                        // Aggregated totals matching table format
                        $sql = "SELECT 
                                    SUM(student_book_vouchers) AS student_book_vouchers,
                                    SUM(total_amount_provided_books) AS total_amount_provided_books,
                                    SUM(student_computer_vouchers) AS student_computer_vouchers,
                                    SUM(total_amount_provided_computers) AS total_amount_provided_computers,
                                    SUM(student_school_supplies_vouchers) AS student_school_supplies_vouchers,
                                    SUM(total_amount_provided_supplies) AS total_amount_provided_supplies
                                FROM tb_vouchers_study_expenses 
                                WHERE sdg_ID = 1 AND $campusCondition";
                        
                        if (!empty($year)) {
                            $sql .= " AND created_year = ?";
                        }
                        
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($row = $result->fetch_assoc()) {
                            $data[] = ['Type of Voucher' => 'Vouchers for Books', 'No. of Recipients' => (int)$row['student_book_vouchers'], 'Total Amount Provided' => number_format((float)$row['total_amount_provided_books'], 2)];
                            $data[] = ['Type of Voucher' => 'Vouchers for Computers', 'No. of Recipients' => (int)$row['student_computer_vouchers'], 'Total Amount Provided' => number_format((float)$row['total_amount_provided_computers'], 2)];
                            $data[] = ['Type of Voucher' => 'Vouchers for School Supplies', 'No. of Recipients' => (int)$row['student_school_supplies_vouchers'], 'Total Amount Provided' => number_format((float)$row['total_amount_provided_supplies'], 2)];
                        }
                    }
                    break;
                    
                case 'percentage_vouchers':
                    // Percentage of Student Population Who Received Any Voucher - match table format
                    $exportRaw = $GLOBALS['export_raw'] ?? false;
                    if ($exportRaw) {
                        // Per-campus raw percent matching table format
                        $campusConditionV = buildCampusCondition($campusFilter, $showAllCampuses, 'v');
                        $sql = "SELECT v.campus,
                                       v.student_vouchers_study_expenses AS percent,
                                       (t.overall_first_year + t.overall_second_year + t.overall_third_year + t.overall_fourth_year + t.overall_fifth_year) AS population
                                FROM tb_vouchers_study_expenses v
                                JOIN tb_tuition_ass t
                                  ON t.campus = v.campus AND t.created_year = v.created_year
                                WHERE v.sdg_ID = 1 AND $campusConditionV";
                        if (!empty($year)) {
                            $sql .= " AND v.created_year = ?";
                        }
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            $data[] = [
                                'campus' => $row['campus'],
                                'Description' => '% of the student population receives vouchers for study related expenses',
                                'Value' => number_format((float)$row['percent'], 2)
                            ];
                        }
                    } else {
                        // Weighted percent across campuses matching table format
                        $campusConditionV = buildCampusCondition($campusFilter, $showAllCampuses, 'v');
                        $sql = "SELECT CASE WHEN SUM(t.overall_first_year + t.overall_second_year + t.overall_third_year + t.overall_fourth_year + t.overall_fifth_year) > 0
                                    THEN SUM(v.student_vouchers_study_expenses * (t.overall_first_year + t.overall_second_year + t.overall_third_year + t.overall_fourth_year + t.overall_fifth_year))
                                         / SUM(t.overall_first_year + t.overall_second_year + t.overall_third_year + t.overall_fourth_year + t.overall_fifth_year)
                                    ELSE 0 END AS percentage
                                FROM tb_vouchers_study_expenses v
                                JOIN tb_tuition_ass t
                                  ON t.campus = v.campus AND t.created_year = v.created_year
                                WHERE v.sdg_ID = 1 AND $campusConditionV";
                        if (!empty($year)) {
                            $sql .= " AND v.created_year = ?";
                        }
                        $stmt = $conn->prepare($sql);
                        bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            $data[] = ['Description' => '% of the student population receives vouchers for study related expenses', 'Value' => number_format((float)$row['percentage'], 2)];
                        }
                    }
                    break;
            }
            break;
            
        case '1.2.3':
            // Other Low-Income Support for Students
            $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses, 'pc');
            $sql = "SELECT 
                        pd.title,
                        pd.short_description as description,
                        pd.total_cost as cost,
                        pd.fund_source
                    FROM tb_ppa_contents pc
                    JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID 
                    WHERE pc.sdg_ID = 1 AND pd.subindicator_no = '1.2.3' AND $campusCondition";
            
            if (!empty($year)) {
                $sql .= " AND pc.created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
            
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
            
        case '1.3.1':
            switch ($section) {
                case 'admission_targets':
                    // Admission Targets of Low-Income Students (match table order/labels)
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                SUM(campus_admission_low_income_studs) as campus_target,
                                AVG(campus_percent_low) as percentage_low_income
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($row = $result->fetch_assoc()) {
                        // Table shows two rows: labels + values (percentage has % sign in UI, not in export)
                        $data[] = ['Percentage of Campus target for admission of low-income students', number_format((float)$row['campus_target'], 2)];
                        $data[] = ['Percentage of admitted students from low-income families', number_format((float)$row['percentage_low_income'], 2)];
                    }
                    break;
                    
                case 'program_breakdown':
                    // Breakdown of Total Admitted Students per Program
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $yearCondition = !empty($year) ? " AND created_year = ?" : "";
                    $sql = "SELECT 
                                'Bachelor of Public Administration' as program,
                                SUM(total_bpa) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Science in Business Administration - Human Resource Management' as program,
                                SUM(total_hrm) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Science in Business Administration - Marketing Resource Management' as program,
                                SUM(total_mrm) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Science in Business Administration - Operations Management' as program,
                                SUM(total_baop) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Science in Management Accounting' as program,
                                SUM(total_bsma) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Science in Psychology' as program,
                                SUM(total_bsp) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Arts in Communication' as program,
                                SUM(total_bac) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Science in Industrial Engineering' as program,
                                SUM(total_bsei) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Industrial Technology - Electrical Technology' as program,
                                SUM(total_bit_et) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Industrial Technology - Electronics Technology' as program,
                                SUM(total_bit_est) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Industrial Technology - Instrumental and Control Technology' as program,
                                SUM(total_bit_ict) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Industrial Technology - Computer Technology' as program,
                                SUM(total_bit_ct) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Science in Computer Science' as program,
                                SUM(total_bscs) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Science in Information Technology' as program,
                                SUM(total_bsit) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Secondary Education - Major in English' as program,
                                SUM(total_bsee) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Secondary Education - Major in Mathematics' as program,
                                SUM(total_bsem) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition
                            UNION ALL
                            SELECT 
                                'Bachelor of Secondary Education - Major in Sciences' as program,
                                SUM(total_bses) as admitted_students
                            FROM tb_admit_low_studs 
                            WHERE $campusCondition$yearCondition";
                    
                    $stmt = $conn->prepare($sql);
                    
                    // Special handling for UNION ALL queries with multiple parameter sets
                    if (!empty($campusFilter) && !$showAllCampuses) {
                        if (!empty($year)) {
                            // For UNION ALL: 17 parts × (campus params + year param)
                            $types = str_repeat('s', count($campusFilter) * 17 + 17); // 17 campus sets + 17 year params
                            $params = [];
                            for ($i = 0; $i < 17; $i++) {
                                $params = array_merge($params, $campusFilter, [$year]);
                            }
                            $stmt->bind_param($types, ...$params);
                        } else {
                            // For UNION ALL: 17 parts × campus params
                            $types = str_repeat('s', count($campusFilter) * 17);
                            $params = [];
                            for ($i = 0; $i < 17; $i++) {
                                $params = array_merge($params, $campusFilter);
                            }
                            $stmt->bind_param($types, ...$params);
                        }
                    } else {
                        if (!empty($year)) {
                            // For UNION ALL: 17 parts × year param
                            $types = str_repeat('s', 17);
                            $params = array_fill(0, 17, $year);
                            $stmt->bind_param($types, ...$params);
                        }
                    }
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    while ($row = $result->fetch_assoc()) {
                        $data[] = [
                            'program' => $row['program'],
                            'admitted_students' => $row['admitted_students']
                        ];
                    }
                    break;
            }
            break;
            
        case '1.3.2':
            switch ($section) {
                case 'graduation_targets':
                    // Graduation Percentages (match table rows)
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    
                    // 1) Campus target for graduation of low-income students (%)
                    $sql_target = "SELECT SUM(campus_admission_low_income_studs) as campus_target FROM tb_admission_target_stud WHERE sdg_ID = 1 AND $campusCondition";
                    if (!empty($year)) {
                        $sql_target .= " AND created_year = ?";
                    }
                    
                    $stmt_target = $conn->prepare($sql_target);
                    bindParameters($stmt_target, $campusFilter, $showAllCampuses, $year);
                    $stmt_target->execute();
                    $res_target = $stmt_target->get_result();
                    $row_target = $res_target->fetch_assoc();
                    $campus_target = (float)($row_target['campus_target'] ?? 0);
                    
                    // 2) % of graduated students are from low-income families
                    // 2a) Total low-income graduates
                    $sql_low_income_grads = "SELECT SUM(total_low_income_stud) as total_low_income FROM tb_admission_target_stud WHERE sdg_ID = 1 AND $campusCondition";
                    if (!empty($year)) {
                        $sql_low_income_grads .= " AND created_year = ?";
                    }
                    
                    $stmt_low = $conn->prepare($sql_low_income_grads);
                    bindParameters($stmt_low, $campusFilter, $showAllCampuses, $year);
                    $stmt_low->execute();
                    $res_low = $stmt_low->get_result();
                    $row_low = $res_low->fetch_assoc();
                    $total_low_income_grads = (float)($row_low['total_low_income'] ?? 0);

                    // 2b) Total graduates overall
                    $sql_total_grads = "SELECT SUM(total_graduates) as total_graduates FROM tb_admission_program WHERE sdg_ID = 1 AND $campusCondition";
                    if (!empty($year)) {
                        $sql_total_grads .= " AND created_year = ?";
                    }
                    $stmt_tot = $conn->prepare($sql_total_grads);
                    bindParameters($stmt_tot, $campusFilter, $showAllCampuses, $year);
                    $stmt_tot->execute();
                    $res_tot = $stmt_tot->get_result();
                    $row_tot = $res_tot->fetch_assoc();
                    $total_graduates_overall = (float)($row_tot['total_graduates'] ?? 0);

                    $percent_low_income = 0.0;
                    if ($total_graduates_overall > 0) {
                        $percent_low_income = round(($total_low_income_grads / $total_graduates_overall) * 100, 2);
                    }
                    
                    // Output as table-like rows (no % symbols)
                    $data[] = ['Campus target for graduation of low-income students (%)', number_format($campus_target, 2)];
                    $data[] = ['% of graduated students are from low-income families', number_format($percent_low_income, 2)];
                    break;
                    
                case 'graduates_by_program':
                    // Graduates by Program - Always show all programs with 0 if no data
                    $programs = [
                        'Bachelor of Public Administration',
                        'Bachelor of Science in Business Administration Major in Human Resource Management',
                        'Bachelor of Science Business Administration Major in Marketing Resource Management',
                        'Bachelor of Science in Business Administration Major in Operations Management',
                        'Bachelor of Science in Management Accounting',
                        'Bachelor of Science in Psychology',
                        'Bachelor of Arts in Communication',
                        'Bachelor of Science in Industrial Engineering',
                        'Bachelor of Industrial Technology - Electrical Technology',
                        'Bachelor of Industrial Technology - Electronics Technology',
                        'Bachelor of Industrial Technology - Instrumental and Control Technology',
                        'Bachelor of Industrial Technology - Computer Technology',
                        'Bachelor of Science in Computer Science',
                        'Bachelor of Science in Information Technology',
                        'Bachelor of Secondary Education Major in English',
                        'Bachelor of Secondary Education Major in Mathematics',
                        'Bachelor of Secondary Education Major in Sciences'
                    ];
                    
                    // Get data from database
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $yearCondition = !empty($year) ? " AND created_year = ?" : "";
                    $sql = "SELECT program, SUM(total_graduates) as graduates
                            FROM tb_admission_program 
                            WHERE sdg_ID = 1 AND $campusCondition$yearCondition
                            GROUP BY program";
                    
                    $stmt = $conn->prepare($sql);
                    
                    if (!empty($campusFilter) && !$showAllCampuses) {
                        if (!empty($year)) {
                            $types = str_repeat('s', count($campusFilter)) . 's';
                            $params = array_merge($campusFilter, [$year]);
                            $stmt->bind_param($types, ...$params);
                        } else {
                            $types = str_repeat('s', count($campusFilter));
                            $stmt->bind_param($types, ...$campusFilter);
                        }
                    } else {
                        if (!empty($year)) {
                            $stmt->bind_param("s", $year);
                        }
                    }
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    // Create associative array of program => graduates
                    $programData = [];
                    while ($row = $result->fetch_assoc()) {
                        $programData[$row['program']] = (int)$row['graduates'];
                    }
                    
                    // Always output all programs, with 0 if no data
                    foreach ($programs as $program) {
                        $graduates = isset($programData[$program]) ? $programData[$program] : 0;
                        $data[] = [
                            'program' => $program,
                            'graduates' => $graduates
                        ];
                    }
                    break;
            }
            break;
            
        case '1.3.3':
            switch ($section) {
                case 'support_categories':
                    // Low-Income Student Support Categories
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                SUM(low_income_students_cut_meals) AS low_income_students_cut_meals,
                                SUM(low_income_students_cut_meals_male) AS low_income_students_cut_meals_male,
                                SUM(low_income_students_cut_meals_female) AS low_income_students_cut_meals_female,
                                SUM(low_income_students_eat_less) AS low_income_students_eat_less,
                                SUM(low_income_students_eat_less_male) AS low_income_students_eat_less_male,
                                SUM(low_income_students_eat_less_female) AS low_income_students_eat_less_female,
                                SUM(low_income_students_boarding_house) AS low_income_students_boarding_house,
                                SUM(low_income_students_boarding_house_male) AS low_income_students_boarding_house_male,
                                SUM(low_income_students_boarding_house_female) AS low_income_students_boarding_house_female,
                                SUM(low_income_students_commuting) AS low_income_students_commuting,
                                SUM(low_income_students_commuting_male) AS low_income_students_commuting_male,
                                SUM(low_income_students_commuting_female) AS low_income_students_commuting_female,
                                SUM(low_income_students_legal_ass) AS low_income_students_legal_ass,
                                SUM(low_income_students_legal_male) AS low_income_students_legal_male,
                                SUM(low_income_students_legal_female) AS low_income_students_legal_female
                            FROM tb_low_income_student_support WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result && $row = $result->fetch_assoc()) {
                        $data[] = [
                            'category' => 'Low-income students that cut size of meals due to poverty',
                            'male' => $row['low_income_students_cut_meals_male'] ?? 0,
                            'female' => $row['low_income_students_cut_meals_female'] ?? 0,
                            'total' => $row['low_income_students_cut_meals'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Low-income students that eat less due to poverty',
                            'male' => $row['low_income_students_eat_less_male'] ?? 0,
                            'female' => $row['low_income_students_eat_less_female'] ?? 0,
                            'total' => $row['low_income_students_eat_less'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Low-income students that stay in boarding house/dormitory',
                            'male' => $row['low_income_students_boarding_house_male'] ?? 0,
                            'female' => $row['low_income_students_boarding_house_female'] ?? 0,
                            'total' => $row['low_income_students_boarding_house'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Low-income students who spend Php 101 and above in commuting',
                            'male' => $row['low_income_students_commuting_male'] ?? 0,
                            'female' => $row['low_income_students_commuting_female'] ?? 0,
                            'total' => $row['low_income_students_commuting'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Low-income students in need of legal assistance',
                            'male' => $row['low_income_students_legal_male'] ?? 0,
                            'female' => $row['low_income_students_legal_female'] ?? 0,
                            'total' => $row['low_income_students_legal_ass'] ?? 0
                        ];
                    }
                    break;
                    
                case 'ppa_details':
                    // PPA Summary and Support Program Details
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                ppa_title as title,
                                ppa_desc as description,
                                total_cost as cost,
                                fund_source
                            FROM tb_ppa_details_stud_support 
                            WHERE sdg_ID = 1 AND $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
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
                    
                default:
                    // Default to support categories if no section specified
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                SUM(low_income_students_cut_meals) AS low_income_students_cut_meals,
                                SUM(low_income_students_cut_meals_male) AS low_income_students_cut_meals_male,
                                SUM(low_income_students_cut_meals_female) AS low_income_students_cut_meals_female,
                                SUM(low_income_students_eat_less) AS low_income_students_eat_less,
                                SUM(low_income_students_eat_less_male) AS low_income_students_eat_less_male,
                                SUM(low_income_students_eat_less_female) AS low_income_students_eat_less_female,
                                SUM(low_income_students_boarding_house) AS low_income_students_boarding_house,
                                SUM(low_income_students_boarding_house_male) AS low_income_students_boarding_house_male,
                                SUM(low_income_students_boarding_house_female) AS low_income_students_boarding_house_female,
                                SUM(low_income_students_commuting) AS low_income_students_commuting,
                                SUM(low_income_students_commuting_male) AS low_income_students_commuting_male,
                                SUM(low_income_students_commuting_female) AS low_income_students_commuting_female,
                                SUM(low_income_students_legal_ass) AS low_income_students_legal_ass,
                                SUM(low_income_students_legal_male) AS low_income_students_legal_male,
                                SUM(low_income_students_legal_female) AS low_income_students_legal_female
                            FROM tb_low_income_student_support WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result && $row = $result->fetch_assoc()) {
                        $data[] = [
                            'category' => 'Low-income students that cut size of meals due to poverty',
                            'male' => $row['low_income_students_cut_meals_male'] ?? 0,
                            'female' => $row['low_income_students_cut_meals_female'] ?? 0,
                            'total' => $row['low_income_students_cut_meals'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Low-income students that eat less due to poverty',
                            'male' => $row['low_income_students_eat_less_male'] ?? 0,
                            'female' => $row['low_income_students_eat_less_female'] ?? 0,
                            'total' => $row['low_income_students_eat_less'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Low-income students that stay in boarding house/dormitory',
                            'male' => $row['low_income_students_boarding_house_male'] ?? 0,
                            'female' => $row['low_income_students_boarding_house_female'] ?? 0,
                            'total' => $row['low_income_students_boarding_house'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Low-income students who spend Php 101 and above in commuting',
                            'male' => $row['low_income_students_commuting_male'] ?? 0,
                            'female' => $row['low_income_students_commuting_female'] ?? 0,
                            'total' => $row['low_income_students_commuting'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Low-income students in need of legal assistance',
                            'male' => $row['low_income_students_legal_male'] ?? 0,
                            'female' => $row['low_income_students_legal_female'] ?? 0,
                            'total' => $row['low_income_students_legal_ass'] ?? 0
                        ];
                    }
                    break;
            }
            break;
            
        case '1.3.4':
            switch ($section) {
                case 'student_employment':
                    // Student Employment Statistics
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                SUM(total_working_stud) AS total_working_stud,
                                SUM(low_income_working) AS low_income_working,
                                SUM(total_stud_assist) AS total_stud_assist,
                                SUM(low_stud_assist) AS low_stud_assist
                            FROM tb_stud_employment WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result && $row = $result->fetch_assoc()) {
                        $data[] = [
                            'category' => 'Total number of working students',
                            'total' => $row['total_working_stud'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Total number of working students from low-income families',
                            'total' => $row['low_income_working'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Total number of student assistants (SAs)',
                            'total' => $row['total_stud_assist'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Total number of SAs from low-income families',
                            'total' => $row['low_stud_assist'] ?? 0
                        ];
                    }
                    break;
                    
                case 'percentage_low_income':
                    // Percentage of Low-Income Students
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                AVG(percent_low_income_working) AS percent_low_income_working,
                                AVG(percent_low_stud_assist) AS percent_low_stud_assist
                            FROM tb_stud_employment WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result && $row = $result->fetch_assoc()) {
                        $data[] = [
                            'category' => 'Percentage of working students from low-income families',
                            'percentage' => number_format($row['percent_low_income_working'] ?? 0, 2)
                        ];
                        $data[] = [
                            'category' => 'Percentage of SAs from low-income families',
                            'percentage' => number_format($row['percent_low_stud_assist'] ?? 0, 2)
                        ];
                    }
                    break;
                    
                default:
                    // Default to student employment statistics if no section specified
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                SUM(total_working_stud) AS total_working_stud,
                                SUM(low_income_working) AS low_income_working,
                                SUM(total_stud_assist) AS total_stud_assist,
                                SUM(low_stud_assist) AS low_stud_assist
                            FROM tb_stud_employment WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result && $row = $result->fetch_assoc()) {
                        $data[] = [
                            'category' => 'Total number of working students',
                            'total' => $row['total_working_stud'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Total number of working students from low-income families',
                            'total' => $row['low_income_working'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Total number of student assistants (SAs)',
                            'total' => $row['total_stud_assist'] ?? 0
                        ];
                        $data[] = [
                            'category' => 'Total number of SAs from low-income families',
                            'total' => $row['low_stud_assist'] ?? 0
                        ];
                    }
                    break;
            }
            break;
            
        case '1.3.5':
            switch ($section) {
                case 'foreign_student_statistics':
                    // Foreign Student Statistics
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                SUM(foreign_male) AS foreign_male,
                                SUM(foreign_female) AS foreign_female,
                                SUM(total_foreign) AS total_foreign,
                                SUM(total_foreign_low_male) AS total_foreign_low_male,
                                SUM(total_foreign_low_female) AS total_foreign_low_female,
                                SUM(total_foreign_low) AS total_foreign_low,
                                SUM(total_foreign_finance_male) AS total_foreign_finance_male,
                                SUM(total_foreign_finance_female) AS total_foreign_finance_female,
                                SUM(total_foreign_finance) AS total_foreign_finance
                            FROM tb_stud_support WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result && $row = $result->fetch_assoc()) {
                        $data[] = [
                            'category' => 'Total number of foreign students',
                            'male' => number_format($row['foreign_male'] ?? 0, 2),
                            'female' => number_format($row['foreign_female'] ?? 0, 2),
                            'total' => number_format($row['total_foreign'] ?? 0, 2)
                        ];
                        $data[] = [
                            'category' => 'Total number of foreign students from low-income countries',
                            'male' => number_format($row['total_foreign_low_male'] ?? 0, 2),
                            'female' => number_format($row['total_foreign_low_female'] ?? 0, 2),
                            'total' => number_format($row['total_foreign_low'] ?? 0, 2)
                        ];
                        $data[] = [
                            'category' => 'Foreign students from low-income countries who received financial support',
                            'male' => number_format($row['total_foreign_finance_male'] ?? 0, 2),
                            'female' => number_format($row['total_foreign_finance_female'] ?? 0, 2),
                            'total' => number_format($row['total_foreign_finance'] ?? 0, 2)
                        ];
                    }
                    break;
                case 'grants':
                    // Total grants
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT SUM(total_grants) AS total_grants
                            FROM tb_stud_support WHERE sdg_ID = 1 AND $campusCondition";
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($row = $result->fetch_assoc()) {
                        $data[] = ['Total amount of grants provided to foreign students from low-income countries', (int)($row['total_grants'] ?? 0)];
                    }
                    break;
                case 'scholarships':
                    // Scholarships list
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT GROUP_CONCAT(DISTINCT NULLIF(list_scholarship, '') SEPARATOR ', ') AS list_scholarship
                            FROM tb_stud_support WHERE sdg_ID = 1 AND $campusCondition";
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($row = $result->fetch_assoc()) {
                        $data[] = ['List of scholarships provided', ($row['list_scholarship'] ?? '') !== '' ? $row['list_scholarship'] : '—'];
                    }
                    break;
                    
                case 'percentage_breakdown':
                    // Percentage Breakdown
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                AVG(percent_study) AS percent_study,
                                AVG(percent_finance) AS percent_finance
                            FROM tb_stud_support WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result && $row = $result->fetch_assoc()) {
                        $data[] = [
                            'category' => '% of foreign students from low-income countries',
                            'percentage' => number_format($row['percent_study'] ?? 0, 2)
                        ];
                        $data[] = [
                            'category' => '% of foreign low-income students who received financial support',
                            'percentage' => number_format($row['percent_finance'] ?? 0, 2)
                        ];
                    }
                    break;
                    
                default:
                    // Default to foreign student statistics if no section specified
                    $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
                    $sql = "SELECT 
                                SUM(foreign_male) AS foreign_male,
                                SUM(foreign_female) AS foreign_female,
                                SUM(total_foreign) AS total_foreign,
                                SUM(total_foreign_low_male) AS total_foreign_low_male,
                                SUM(total_foreign_low_female) AS total_foreign_low_female,
                                SUM(total_foreign_low) AS total_foreign_low,
                                SUM(total_foreign_finance_male) AS total_foreign_finance_male,
                                SUM(total_foreign_finance_female) AS total_foreign_finance_female,
                                SUM(total_foreign_finance) AS total_foreign_finance
                            FROM tb_stud_support WHERE $campusCondition";
                    
                    if (!empty($year)) {
                        $sql .= " AND created_year = ?";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result && $row = $result->fetch_assoc()) {
                        $data[] = [
                            'category' => 'Total number of foreign students',
                            'male' => number_format($row['foreign_male'] ?? 0, 2),
                            'female' => number_format($row['foreign_female'] ?? 0, 2),
                            'total' => number_format($row['total_foreign'] ?? 0, 2)
                        ];
                        $data[] = [
                            'category' => 'Total number of foreign students from low-income countries',
                            'male' => number_format($row['total_foreign_low_male'] ?? 0, 2),
                            'female' => number_format($row['total_foreign_low_female'] ?? 0, 2),
                            'total' => number_format($row['total_foreign_low'] ?? 0, 2)
                        ];
                        $data[] = [
                            'category' => 'Foreign students from low-income countries who received financial support',
                            'male' => number_format($row['total_foreign_finance_male'] ?? 0, 2),
                            'female' => number_format($row['total_foreign_finance_female'] ?? 0, 2),
                            'total' => number_format($row['total_foreign_finance'] ?? 0, 2)
                        ];
                    }
                    break;
            }
            break;
            
        case '1.4.1':
            // Local Start-Up Assistance - using PPA data
            $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses, 'pc');
            $sql = "SELECT 
                        pd.title,
                        pd.short_description as description,
                        pd.total_cost as cost,
                        pd.fund_source
                    FROM tb_ppa_contents pc
                    JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID 
                    WHERE pc.sdg_ID = 1 AND pd.subindicator_no = '1.4.1' AND $campusCondition";
            
            if (!empty($year)) {
                $sql .= " AND pc.created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
            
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
            
        case '1.4.2':
            // Local Start-Up Financial Assistance - match table rows
            $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
            $sql = "SELECT 
                        SUM(total_startups) as total_startups,
                        SUM(total_amount) as total_amount,
                        GROUP_CONCAT(DISTINCT NULLIF(fund_source, '') SEPARATOR ', ') AS fund_source,
                        GROUP_CONCAT(DISTINCT NULLIF(list_startups, '') SEPARATOR ', ') AS list_startups
                    FROM tb_local_startup_financial 
                    WHERE sdg_ID = 1 AND $campusCondition";
            if (!empty($year)) {
                $sql .= " AND created_year = ?";
            }
            $stmt = $conn->prepare($sql);
            if ($stmt === false) { break; }
            bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $data[] = ['Total number of start-ups assisted financially', (int)($row['total_startups'] ?? 0)];
                $data[] = ['Total amount provided', (int)($row['total_amount'] ?? 0)];
                $data[] = ['Fund source', ($row['fund_source'] ?? '') !== '' ? $row['fund_source'] : '—'];
                $data[] = ['List of start-up assisted financially', ($row['list_startups'] ?? '') !== '' ? $row['list_startups'] : '—'];
            }
            break;
            
        case '1.4.3':
            // Programmes for Services Access (Extension Services) - using PPA data
            $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses, 'pc');
            $sql = "SELECT 
                        pd.title,
                        pd.short_description as description,
                        pd.total_cost as cost,
                        pd.fund_source
                    FROM tb_ppa_contents pc
                    JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID 
                    WHERE pc.sdg_ID = 1 AND pd.subindicator_no = '1.4.3' AND $campusCondition";
            
            if (!empty($year)) {
                $sql .= " AND pc.created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
            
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
            
        case '1.5.1':
            $campusCondition = buildCampusCondition($campusFilter, $showAllCampuses);
            if ($section === 'level_of_participation') {
                // Export only the level row
                $sql = "SELECT GROUP_CONCAT(DISTINCT NULLIF(level_participation, '') SEPARATOR ', ') AS level_participation
                        FROM tb_participation_policy WHERE sdg_ID = 1 AND $campusCondition";
                if (!empty($year)) { $sql .= " AND created_year = ?"; }
                $stmt = $conn->prepare($sql);
                if ($stmt === false) { break; }
                bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $data[] = ['Level of participation', ($row['level_participation'] ?? '') !== '' ? $row['level_participation'] : '—'];
                }
            } else {
                // Export only the total participation row
                $sql = "SELECT SUM(number_participation) AS total_participation
                        FROM tb_participation_policy WHERE sdg_ID = 1 AND $campusCondition";
                if (!empty($year)) { $sql .= " AND created_year = ?"; }
                $stmt = $conn->prepare($sql);
                if ($stmt === false) { break; }
                bindParameters($stmt, $campusFilter, $showAllCampuses, $year);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $data[] = ['Total number of participations in policy addressing poverty', (int)($row['total_participation'] ?? 0)];
                }
            }
            break;
    }
    
    return $data;
}

function buildCampusCondition($campusFilter, $showAllCampuses, $tableAlias = '') {
    if ($showAllCampuses) {
        return "1=1"; // No campus filter
    } else {
        if (empty($campusFilter)) {
            return "1=1"; // No campus filter if empty
        }
        $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $campusColumn = $tableAlias ? "$tableAlias.campus" : "campus";
        return "$campusColumn IN ($placeholders)";
    }
}

function bindParameters($stmt, $campusFilter, $showAllCampuses, $year) {
    // Bind parameters based on what we have
    if (!empty($campusFilter) && !$showAllCampuses) {
        if (!empty($year)) {
            // Bind both campus and year parameters
            $types = str_repeat('s', count($campusFilter)) . 's';
            $params = array_merge($campusFilter, [$year]);
            $stmt->bind_param($types, ...$params);
        } else {
            // Bind only campus parameters
            $types = str_repeat('s', count($campusFilter));
            $stmt->bind_param($types, ...$campusFilter);
        }
    } else {
        if (!empty($year)) {
            // Bind only year parameter
            $stmt->bind_param("s", $year);
        }
    }
}

function getHeaders($sub_indicator, $section) {
    switch ($sub_indicator) {
        case '1.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
            
        case '1.2.1':
            switch ($section) {
                case 'student_population':
                    return ['Year Level', 'Total'];
                case 'tuition_assistance':
                    // Match table layout: Description, Percentage
                    return ['Description', 'Percentage'];
                case 'tuition_assistance_proportions_general':
                    // Match table layout: Description, Percentage
                    return ['Description', 'Percentage'];
                case 'tuition_assistance_proportions':
                    // Match table layout: Description, Percentage
                    return ['Description', 'Percentage'];
                case 'low_income_families':
                    return ['Year Level', 'Male', 'Female', 'Total'];
                case '4ps_beneficiaries':
                    return ['Year Level', 'Male', 'Female', 'Total'];
                default:
                    return ['Data'];
            }
            
        case '1.2.2':
            switch ($section) {
                case 'voucher_types':
                    return ['Voucher Type', 'Number of Recipients', 'Total Amount'];
                case 'percentage_vouchers':
                    return ['Description', 'Percentage'];
                default:
                    return ['Data'];
            }
            
        case '1.2.3':
            return ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source'];
            
        case '1.3.1':
            switch ($section) {
                case 'admission_targets':
                    // Match table: Description, Percentage
                    return ['Description', 'Percentage'];
                case 'program_breakdown':
                    return ['Program', 'Admitted Students'];
                default:
                    return ['Data'];
            }
            
        case '1.3.2':
            switch ($section) {
                case 'graduation_targets':
                    // Match table: Description, Percentage
                    return ['Description', 'Percentage'];
                case 'graduates_by_program':
                    return ['Program', 'Graduates'];
                default:
                    return ['Data'];
            }
            
        case '1.3.3':
            switch ($section) {
                case 'support_categories':
                    return ['Support Category', 'Male', 'Female', 'Total'];
                case 'ppa_details':
                    return ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source'];
                default:
                    return ['Data'];
            }
            
        case '1.3.4':
            switch ($section) {
                case 'student_employment':
                    return ['Category', 'Total (Male/Female)'];
                case 'percentage_low_income':
                    return ['Category', 'Percentage'];
                default:
                    return ['Category', 'Total (Male/Female)'];
            }
            
        case '1.3.5':
            switch ($section) {
                case 'foreign_student_statistics':
                    return ['Student Category', 'Male', 'Female', 'Total'];
                case 'percentage_breakdown':
                    return ['Category', 'Percentage'];
                case 'grants':
                    return ['Category', 'Value'];
                case 'scholarships':
                    return ['Category', 'List'];
                default:
                    return ['Student Category', 'Male', 'Female', 'Total'];
            }
            
        case '1.4.1':
            return ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source'];
            
        case '1.4.2':
            return ['Category', 'Value'];
            
        case '1.4.3':
            return ['Title of PPA', 'Short Description', 'Total Cost', 'Fund Source'];
            
        case '1.5.1':
            switch ($section) {
                case 'policy_addressing_poverty':
                    return ['Category', 'Value'];
                case 'level_of_participation':
                    return ['Category', 'Level'];
                default:
                    return ['Category', 'Value'];
            }
            
        default:
            return ['Data'];
    }
}

function getFilename($sub_indicator, $section, $year, $campus) {
    $section_suffix = $section ? "_$section" : "";
    return "SDG1_{$sub_indicator}{$section_suffix}_{$year}_{$campus}";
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
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
}
?>