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
    $sdgName = 'Life on Land';
    $subIndicatorNames = [
        '15.1.1' => 'Research on Land Ecosystems',
        '15.2.1' => 'Measures that promote sustainable land practices',
        '15.3.1' => 'Endangered Flora and Fauna on Campus',
        '15.3.2' => 'Measures to Conserve the Endangered Species',
        '15.4.1' => 'Events about Sustainable Use of Land',
        '15.4.2' => 'Sustainably Farmed Food on Campus',
        '15.4.3' => 'Maintain and Extend Current Ecosystems Biodiversity',
        '15.5.1' => 'Biodiversity in the Community'
    ];
    
    return 'SDG 15: ' . $sdgName . ' ' . $sub_indicator . ' - ' . ($subIndicatorNames[$sub_indicator] ?? $sub_indicator);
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
        case '15.1.1':
            // Research data
            $campusWhere = $createCampusWhere($campusFilter, 'rc');
            $sql = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication,
                        r.total_citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 15 AND {$campusWhere} AND rc.created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Research: ' . $row['title'],
                    'value' => $row['total_citations'],
                    'details' => 'Author: ' . $row['author'] . ', Year: ' . $row['year_of_publication'],
                    'fund_source' => ''
                ];
            }
            break;
            
        case '15.2.1.students.amounts':
            // Students gardening amounts data
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Available space at home for gardening' as description,
                        SUM(male_gardening) as male,
                        SUM(female_gardening) as female,
                        SUM(total_gardening_space) as total
                    FROM tb_gardening_data
                    WHERE {$campusWhere} AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Available space at home for vertical gardening' as description,
                        SUM(male_vertical_gardening) as male,
                        SUM(female_vertical_gardening) as female,
                        SUM(total_vertical_gardening_space) as total
                    FROM tb_gardening_data
                    WHERE {$campusWhere} AND created_year = ?";
            
            // For UNION queries, we need to duplicate parameters
            if ($showAllCampuses) {
                $params = [$year, $year];
            } else {
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
            }
            $stmt = $conn->prepare($sql);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'male' => $row['male'],
                    'female' => $row['female'],
                    'total' => $row['total']
                ];
            }
            break;
            
        case '15.2.1.students.percentages':
            // Students gardening percentages data
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Available space at home for gardening' as description,
                        AVG(percentage_gardening) as percentage
                    FROM tb_gardening_data
                    WHERE {$campusWhere} AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Available space at home for vertical gardening' as description,
                        AVG(percentage_vertical_gardening) as percentage
                    FROM tb_gardening_data
                    WHERE {$campusWhere} AND created_year = ?";
            
            // For UNION queries, we need to duplicate parameters
            if ($showAllCampuses) {
                $params = [$year, $year];
            } else {
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
            }
            $stmt = $conn->prepare($sql);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'percentage' => number_format($row['percentage'], 2)
                ];
            }
            break;
            
        case '15.2.1.employees.amounts':
            // Employees gardening amounts data
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Available space at home for gardening' as description,
                        SUM(male_gardening) as male,
                        SUM(female_gardening) as female,
                        SUM(total_gardening_space) as total
                    FROM tb_gardening_data_emp
                    WHERE {$campusWhere} AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Available space at home for vertical gardening' as description,
                        SUM(male_vertical_gardening) as male,
                        SUM(female_vertical_gardening) as female,
                        SUM(total_vertical_gardening_space) as total
                    FROM tb_gardening_data_emp
                    WHERE {$campusWhere} AND created_year = ?";
            
            // For UNION queries, we need to duplicate parameters
            if ($showAllCampuses) {
                $params = [$year, $year];
            } else {
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
            }
            $stmt = $conn->prepare($sql);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'male' => $row['male'],
                    'female' => $row['female'],
                    'total' => $row['total']
                ];
            }
            break;
            
        case '15.2.1.employees.percentages':
            // Employees gardening percentages data
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Available space at home for gardening' as description,
                        AVG(percentage_gardening) as percentage
                    FROM tb_gardening_data_emp
                    WHERE {$campusWhere} AND created_year = ?
                    UNION ALL
                    SELECT 
                        'Available space at home for vertical gardening' as description,
                        AVG(percentage_vertical_gardening) as percentage
                    FROM tb_gardening_data_emp
                    WHERE {$campusWhere} AND created_year = ?";
            
            // For UNION queries, we need to duplicate parameters
            if ($showAllCampuses) {
                $params = [$year, $year];
            } else {
                $params = array_merge($campusFilter, [$year], $campusFilter, [$year]);
            }
            $stmt = $conn->prepare($sql);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => $row['description'],
                    'percentage' => number_format($row['percentage'], 2)
                ];
            }
            break;
            
        case '15.2.1.ppa':
            // PPA Details for sustainable land practices
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '15.2.1'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '15.3.1':
            // Endangered flora and fauna data  
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of endangered flora/fauna identified on campus' as description,
                        SUM(total_fauna) as value
                    FROM tb_flora_fauna
                    WHERE sdg_ID = 15 AND {$campusWhere} AND created_year = ?";
            
            $stmt = $conn->prepare($sql);
            $params = array_merge($campusFilter, [$year]);
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            if ($row) {
                $data[] = $row;
            }
            break;
            
        case '15.3.2':
            // Conservation measures PPA data
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '15.3.2'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '15.4.1':
            // Events about sustainable use of land PPA data
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '15.4.1'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '15.4.2':
            // Sustainably farmed food PPA data - using the specific table from backend
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        ppa_title as title,
                        short_decsription as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_sustainable_food_content
                    WHERE sdg_ID = 15 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '15.4.3':
            // Ecosystem biodiversity PPA data
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '15.4.3'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '15.5.1':
            // Community biodiversity PPA data
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '15.5.1'";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => $row['description'],
                    'fund_source' => $row['fund_source']
                ];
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
    $filename = 'SDG15_' . $sub_indicator . '_' . $year . '_' . $campus . '.csv';
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus . '.csv', '_ALL CAMPUSES.csv', $filename);
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    
    // Determine the appropriate header based on sub-indicator
    $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    if ($sub_indicator === '15.1.1') {
        $detailsHeader = ['Title', 'Author', 'Year of Publication', 'Total Citations'];
    } elseif (strpos($sub_indicator, '15.2.1.') === 0 && strpos($sub_indicator, '.amounts') !== false) {
        $detailsHeader = ['Gardening Type', 'Male', 'Female', 'Total'];
    } elseif (strpos($sub_indicator, '15.2.1.') === 0 && strpos($sub_indicator, '.percentages') !== false) {
        $detailsHeader = ['Gardening Type', 'Percentage'];
    } elseif ($sub_indicator === '15.2.1.ppa') {
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    } elseif ($sub_indicator === '15.3.1') {
        $detailsHeader = ['Description', 'Value'];
    }
    
    // Write header row
    fputcsv($output, $detailsHeader);
    
    // Write data rows
    $hasData = false;
    foreach ($data as $row) {
        if ($sub_indicator === '15.1.1' && isset($row['description']) && strpos($row['description'], 'Research: ') === 0) {
            $title = str_replace('Research: ', '', $row['description']);
            $details = $row['details'];
            preg_match('/Author: (.+?), Year: (.+)/', $details, $matches);
            $author = $matches[1] ?? '';
            $yearPub = $matches[2] ?? '';
            fputcsv($output, [$title, $author, $yearPub, $row['value']]);
            $hasData = true;
        } elseif (strpos($sub_indicator, '15.2.1.') === 0 && strpos($sub_indicator, '.amounts') !== false && isset($row['total'])) {
            // Gardening amounts data format: Gardening Type, Male, Female, Total
            fputcsv($output, [$row['description'], $row['male'], $row['female'], $row['total']]);
            $hasData = true;
        } elseif (strpos($sub_indicator, '15.2.1.') === 0 && strpos($sub_indicator, '.percentages') !== false && isset($row['percentage'])) {
            // Gardening percentages data format: Gardening Type, Percentage
            fputcsv($output, [$row['description'], $row['percentage']]);
            $hasData = true;
        } elseif ($sub_indicator === '15.2.1.ppa' && isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
            $title = str_replace('PPA: ', '', $row['description']);
            fputcsv($output, [$title, $row['details'], $row['value'], $row['fund_source']]);
            $hasData = true;
        } elseif ($sub_indicator === '15.3.1' && isset($row['description']) && strpos($row['description'], 'Total number') === 0) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
            $title = str_replace('PPA: ', '', $row['description']);
            fputcsv($output, [$title, $row['details'], $row['value'], $row['fund_source']]);
            $hasData = true;
        }
    }
    
    // If no data available, add a single row indicating this
    if (!$hasData) {
        if ($sub_indicator === '15.1.1') {
            fputcsv($output, ['No research data available', '', '', '']);
        } elseif ($sub_indicator === '15.2.1') {
            fputcsv($output, ['No gardening/PPA data available', '', '', '', '', '']);
        } elseif ($sub_indicator === '15.3.1') {
            fputcsv($output, ['No fauna data available', '']);
        } else {
            fputcsv($output, ['No PPA data available', '', '', '']);
        }
    }
    
    fclose($output);

} elseif ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    $filename = 'SDG15_' . $sub_indicator . '_' . $year . '_' . $campus . '.xls';
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus . '.xls', '_ALL CAMPUSES.xls', $filename);
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo '<table border="1">';
    
    // Determine the appropriate header based on sub-indicator
    $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    if ($sub_indicator === '15.1.1') {
        $detailsHeader = ['Title', 'Author', 'Year of Publication', 'Total Citations'];
    } elseif (strpos($sub_indicator, '15.2.1.') === 0 && strpos($sub_indicator, '.amounts') !== false) {
        $detailsHeader = ['Gardening Type', 'Male', 'Female', 'Total'];
    } elseif (strpos($sub_indicator, '15.2.1.') === 0 && strpos($sub_indicator, '.percentages') !== false) {
        $detailsHeader = ['Gardening Type', 'Percentage'];
    } elseif ($sub_indicator === '15.2.1.ppa') {
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    } elseif ($sub_indicator === '15.3.1') {
        $detailsHeader = ['Description', 'Value'];
    }
    
    // Write header row
    echo '<tr>';
    foreach ($detailsHeader as $h) echo '<th>' . htmlspecialchars($h) . '</th>';
    echo '</tr>';
    
    // Write data rows
    $hasData = false;
    foreach ($data as $row) {
        if ($sub_indicator === '15.1.1' && isset($row['description']) && strpos($row['description'], 'Research: ') === 0) {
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
        } elseif (strpos($sub_indicator, '15.2.1.') === 0 && strpos($sub_indicator, '.amounts') !== false && isset($row['total'])) {
            // Gardening amounts data format: Gardening Type, Male, Female, Total
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['male']) . '</td>';
            echo '<td>' . htmlspecialchars($row['female']) . '</td>';
            echo '<td>' . htmlspecialchars($row['total']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (strpos($sub_indicator, '15.2.1.') === 0 && strpos($sub_indicator, '.percentages') !== false && isset($row['percentage'])) {
            // Gardening percentages data format: Gardening Type, Percentage
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['percentage']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '15.2.1.ppa' && isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
            $title = str_replace('PPA: ', '', $row['description']);
            echo '<tr>';
            echo '<td>' . htmlspecialchars($title) . '</td>';
            echo '<td>' . htmlspecialchars($row['details']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '15.3.1' && isset($row['description']) && strpos($row['description'], 'Total number') === 0) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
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
        }
    }
    
    // If no data available, add a single row indicating this
    if (!$hasData) {
        echo '<tr>';
        if ($sub_indicator === '15.1.1') {
            echo '<td colspan="4" style="text-align: center;">No research data available</td>';
        } elseif ($sub_indicator === '15.2.1') {
            echo '<td colspan="6" style="text-align: center;">No gardening/PPA data available</td>';
        } elseif ($sub_indicator === '15.3.1') {
            echo '<td colspan="2" style="text-align: center;">No fauna data available</td>';
        } else {
            echo '<td colspan="4" style="text-align: center;">No PPA data available</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
}

$conn->close();
?>
