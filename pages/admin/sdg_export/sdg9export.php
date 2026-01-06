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
function getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses, $createCampusWhere, $executeQuery, $executeQueryWithCampus, $executeQueryWithDynamicCampus) {
    $data = [];
    
    switch ($sub_indicator) {
        case '9.1.1':
            // Research on Industry, Innovation and Infrastructure
            $campusWhere = $createCampusWhere($campusFilter, 'rc');
            $sql = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication,
                        r.total_citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 9 AND $campusWhere AND rc.created_year = ? 
                    AND rc.research_on_industry_innovation > 0";
            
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
            
        case '9.2.1':
            // Check if there's a section parameter to determine which part to export
            $section = $_GET['section'] ?? '';
            
            if ($section === 'income') {
                // Export only Annual Net Income from Spin-Offs
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Annual net income from spin-offs (partially owned)' as description,
                                SUM(partial_owned) as value
                            FROM tb_number_campus_spinoff 
                            WHERE sdg_ID = 9 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Annual net income from spin-offs (not owned by campus)' as description,
                                SUM(not_owned) as value
                            FROM tb_number_campus_spinoff 
                            WHERE sdg_ID = 9 AND created_year = ?";
                    $result = $executeQuery($conn, $sql, [$year, $year]);
                } else {
                    $campusCount = count($campusFilter);
                    $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                    
                    $sql = "SELECT 
                                'Annual net income from spin-offs (partially owned)' as description,
                                SUM(partial_owned) as value
                            FROM tb_number_campus_spinoff 
                            WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Annual net income from spin-offs (not owned by campus)' as description,
                                SUM(not_owned) as value
                            FROM tb_number_campus_spinoff 
                            WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                }
            } else {
                // Export only Number of Campus Spin-Offs (default)
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Total number of spin-offs with some campus ownership' as description,
                                SUM(total_campus_ownership) as value
                            FROM tb_number_campus_spinoff 
                            WHERE sdg_ID = 9 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Total number of spin-offs not owned by the campus' as description,
                                SUM(total_campus_not_owned) as value
                            FROM tb_number_campus_spinoff 
                            WHERE sdg_ID = 9 AND created_year = ?";
                    $result = $executeQuery($conn, $sql, [$year, $year]);
                } else {
                    $campusCount = count($campusFilter);
                    $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                    
                    $sql = "SELECT 
                                'Total number of spin-offs with some campus ownership' as description,
                                SUM(total_campus_ownership) as value
                            FROM tb_number_campus_spinoff 
                            WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Total number of spin-offs not owned by the campus' as description,
                                SUM(total_campus_not_owned) as value
                            FROM tb_number_campus_spinoff 
                            WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                }
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => number_format((float)$row['value'], 2)
                ];
            }
            break;
            
        case '9.3.1':
            // Check if there's a section parameter to determine which part to export
            $section = $_GET['section'] ?? '';
            
            if ($section === 'subject_area') {
                // Export only Research Income by Subject Area
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'STEM' as description,
                                SUM(research_stem) as value
                            FROM tb_research_industry_commerce
                            WHERE sdg_ID = 9 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Medicine' as description,
                                SUM(research_medicine) as value
                            FROM tb_research_industry_commerce
                            WHERE sdg_ID = 9 AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Arts and Humanities / Social Sciences' as description,
                                SUM(research_humanities) as value
                            FROM tb_research_industry_commerce
                            WHERE sdg_ID = 9 AND created_year = ?";
                    $result = $executeQuery($conn, $sql, [$year, $year, $year]);
                } else {
                    $campusCount = count($campusFilter);
                    $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                    
                    $sql = "SELECT 
                                'STEM' as description,
                                SUM(research_stem) as value
                            FROM tb_research_industry_commerce
                            WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Medicine' as description,
                                SUM(research_medicine) as value
                            FROM tb_research_industry_commerce
                            WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?
                            UNION ALL
                            SELECT 
                                'Arts and Humanities / Social Sciences' as description,
                                SUM(research_humanities) as value
                            FROM tb_research_industry_commerce
                            WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                }
            } else {
                // Export only Total Research Income (default)
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Total research income from industry and commerce' as description,
                                SUM(total_research_income) as value
                            FROM tb_research_industry_commerce
                            WHERE sdg_ID = 9 AND created_year = ?";
                    $result = $executeQuery($conn, $sql, [$year]);
                } else {
                    $campusCount = count($campusFilter);
                    $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                    
                    $sql = "SELECT 
                                'Total research income from industry and commerce' as description,
                                SUM(total_research_income) as value
                            FROM tb_research_industry_commerce
                            WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                }
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => number_format((float)$row['value'], 2)
                ];
            }
            break;
            
        case '9.3.2':
            // Number of Academic Staff by Subject Area - Combine all data
            if ($showAllCampuses) {
                $sql = "SELECT 
                            'STEM' as description,
                            SUM(acads_stem) as value
                        FROM tb_num_acad_staff
                        WHERE sdg_ID = 9 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Medicine' as description,
                            SUM(acads_medic) as value
                        FROM tb_num_acad_staff
                        WHERE sdg_ID = 9 AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Arts and Humanities / Social Sciences' as description,
                            SUM(acads_arts) as value
                        FROM tb_num_acad_staff
                        WHERE sdg_ID = 9 AND created_year = ?";
                $result = $executeQuery($conn, $sql, [$year, $year, $year]);
            } else {
                $campusCount = count($campusFilter);
                $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                
                $sql = "SELECT 
                            'STEM' as description,
                            SUM(acads_stem) as value
                        FROM tb_num_acad_staff
                        WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Medicine' as description,
                            SUM(acads_medic) as value
                        FROM tb_num_acad_staff
                        WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?
                        UNION ALL
                        SELECT 
                            'Arts and Humanities / Social Sciences' as description,
                            SUM(acads_arts) as value
                        FROM tb_num_acad_staff
                        WHERE sdg_ID = 9 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year], $campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => number_format((float)$row['value'], 0)
                ];
            }
            break;
            
        case '9.4.1':
            // Check if there's a section parameter to determine which part to export
            $section = $_GET['section'] ?? '';
            
            if ($section === 'percentage') {
                // Export only Percentage of Total Student Population
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Percentage of total student population' as description,
                                CONCAT(ROUND(AVG(percentage_with_internet), 2)) as value
                            FROM tb_student_internet_access 
                            WHERE created_year = ?";
                    $result = $executeQuery($conn, $sql, [$year]);
                } else {
                    $campusCount = count($campusFilter);
                    $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                    
                    $sql = "SELECT 
                                'Percentage of total student population' as description,
                                CONCAT(ROUND(AVG(percentage_with_internet), 2)) as value
                            FROM tb_student_internet_access 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                }
            } else {
                // Export only Total number of students with Internet access (default)
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Total number of students with Internet access' as description,
                                SUM(total_students_with_internet) as value
                            FROM tb_student_internet_access 
                            WHERE created_year = ?";
                    $result = $executeQuery($conn, $sql, [$year]);
                } else {
                    $campusCount = count($campusFilter);
                    $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                    
                    $sql = "SELECT 
                                'Total number of students with Internet access' as description,
                                SUM(total_students_with_internet) as value
                            FROM tb_student_internet_access 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                }
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '9.4.2':
            // Check if there's a section parameter to determine which part to export
            $section = $_GET['section'] ?? '';
            
            if ($section === 'percentage') {
                // Export only Percentage of Total Employee Population
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Percentage of total employee population' as description,
                                CONCAT(ROUND(AVG(percentage_with_internet), 2)) as value
                            FROM tb_emp_internet_access 
                            WHERE created_year = ?";
                    $result = $executeQuery($conn, $sql, [$year]);
                } else {
                    $campusCount = count($campusFilter);
                    $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                    
                    $sql = "SELECT 
                                'Percentage of total employee population' as description,
                                CONCAT(ROUND(AVG(percentage_with_internet), 2)) as value
                            FROM tb_emp_internet_access 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                }
            } else {
                // Export only Total number of employees with Internet access (default)
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                'Total number of employees with Internet access' as description,
                                SUM(total_employees_with_internet) as value
                            FROM tb_emp_internet_access 
                            WHERE created_year = ?";
                    $result = $executeQuery($conn, $sql, [$year]);
                } else {
                    $campusCount = count($campusFilter);
                    $placeholders = str_repeat('?,', $campusCount - 1) . '?';
                    
                    $sql = "SELECT 
                                'Total number of employees with Internet access' as description,
                                SUM(total_employees_with_internet) as value
                            FROM tb_emp_internet_access 
                            WHERE campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                }
            }
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'value' => $row['value']
                ];
            }
            break;
            
        case '9.5.1':
            // Industry, Innovation, and Infrastructure in the Community
            $campusWhere = $createCampusWhere($campusFilter, 'cc');
            $sql = "SELECT 
                        cc.title_ppa as title,
                        cc.short_description as description,
                        cc.total_cost as cost,
                        cc.fund_source as fund
                    FROM tb_community c
                    JOIN tb_community_content cc ON cc.com_id = c.com_id
                    WHERE c.sdg_ID = 9 AND $campusWhere AND c.created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund' => $row['fund']
                ];
            }
            break;
    }
    
    return $data;
}

// Function to get headers based on sub-indicator
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '9.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
        case '9.2.1':
        case '9.4.1':
        case '9.4.2':
            return ['Description', 'Value'];
        case '9.3.1':
            $section = $_GET['section'] ?? '';
            if ($section === 'subject_area') {
                return ['Subject Area', 'Research Income (Php)'];
            } else {
                return ['Description', 'Value'];
            }
        case '9.3.2':
            return ['Subject Area', 'Number of Academic Staff'];
        case '9.5.1':
            return ['Title of the PPA', 'Short Description', 'Total Cost', 'Fund Source'];
        default:
            return ['Data'];
    }
}

// Function to get filename
function getFilename($sub_indicator, $year, $campus) {
    // Check if there's a section parameter
    $section = $_GET['section'] ?? '';
    
    if ($sub_indicator === '9.2.1') {
        if ($section === 'income') {
            return 'SDG9_Annual Net Income from Spin-Offs_' . $year . '_' . $campus;
        } else {
            return 'SDG9_Number of Campus Spin-Offs_' . $year . '_' . $campus;
        }
    } else if ($sub_indicator === '9.3.1') {
        if ($section === 'subject_area') {
            return 'SDG9_Research Income by Subject Area_' . $year . '_' . $campus;
        } else {
            return 'SDG9_Total Research Income_' . $year . '_' . $campus;
        }
    } else if ($sub_indicator === '9.4.1') {
        if ($section === 'percentage') {
            return 'SDG9_Percentage of Total Student Population_' . $year . '_' . $campus;
        } else {
            return 'SDG9_Proportion of Students with Access to the Internet_' . $year . '_' . $campus;
        }
    } else if ($sub_indicator === '9.4.2') {
        if ($section === 'percentage') {
            return 'SDG9_Percentage of Total Employee Population_' . $year . '_' . $campus;
        } else {
            return 'SDG9_Proportion of Employees with Access to the Internet_' . $year . '_' . $campus;
        }
    }
    
    $descriptiveNames = [
        '9.1.1' => 'Research on Industry Innovation and Infrastructure',
        '9.2.1' => 'Number of Campus Spin-Offs',
        '9.3.1' => 'Research Income from Industry and Commerce per Academic Staff',
        '9.3.2' => 'Number of Academic Staff by Subject Area',
        '9.4.1' => 'Proportion of Students with Access to the Internet',
        '9.4.2' => 'Proportion of Employees with Access to the Internet',
        '9.5.1' => 'Industry Innovation and Infrastructure in the Community'
    ];
    
    $name = $descriptiveNames[$sub_indicator] ?? $sub_indicator;
    return 'SDG9_' . $sub_indicator . '_' . $year . '_' . $campus;
}

// Get data
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses, $createCampusWhere, $executeQuery, $executeQueryWithCampus, $executeQueryWithDynamicCampus);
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
        $firstColumn = true;
        foreach ($row as $key => $value) {
            $style = '';
            if ($firstColumn && is_string($value) && (strpos($value, 'Total') === 0 || $value === 'Total')) {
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
