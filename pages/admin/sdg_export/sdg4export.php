<?php
require_once '../../../process/server/conn.php';
session_start();

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? $_SESSION['campus'] ?? '';

// Set global variables for use in functions
$selectedCampus = $campus;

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

// Function to get data for each sub-indicator
function getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses) {
    $data = [];
    
    switch ($sub_indicator) {
        case '4.1.1':
            // Research on Early Years and Lifelong Learning Education - Only Research List
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus, 'rc');
            
            // Get research details - match table order exactly
            $sql = "SELECT 
                        r.title_of_research,
                        r.author,
                        r.year_of_publication,
                        r.total_citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 4 AND $campusCondition";
            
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
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title_of_research'],
                    'author' => $row['author'],
                    'year' => $row['year_of_publication'],
                    'citations' => $row['total_citations']
                ];
            }
            break;
            
        case '4.2.1.1':
            // Eligible Graduates for Licensure - Match backend exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Use the same combined query as backend
            $sql = "SELECT 
                        program,
                        SUM(CASE WHEN source = 'eligible' THEN male_grads ELSE 0 END) AS male_grads,
                        SUM(CASE WHEN source = 'eligible' THEN female_grads ELSE 0 END) AS female_grads,
                        SUM(CASE WHEN source = 'eligible' THEN total_grads ELSE 0 END) AS total_grads
                    FROM (
                        SELECT male_grads, female_grads, total_grads, program, 'eligible' as source
                        FROM tb_eligible_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'took' as source
                        FROM tb_take_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'acquired' as source
                        FROM tb_acquire_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'failed' as source
                        FROM tb_failed_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                    ) combined_data
                    GROUP BY program
                    HAVING SUM(CASE WHEN source = 'eligible' THEN total_grads ELSE 0 END) > 0
                    ORDER BY program";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $params = [$year, $year, $year, $year];
                $types = "iiii";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'program' => $row['program'],
                    'male' => $row['male_grads'],
                    'female' => $row['female_grads'],
                    'total' => $row['total_grads']
                ];
            }
            break;
            
        case '4.2.1.2':
            // Graduates Who Acquired Licenses - Match backend exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Use the same combined query as backend
            $sql = "SELECT 
                        program,
                        SUM(CASE WHEN source = 'acquired' THEN male_grads ELSE 0 END) AS male_grads,
                        SUM(CASE WHEN source = 'acquired' THEN female_grads ELSE 0 END) AS female_grads,
                        SUM(CASE WHEN source = 'acquired' THEN total_grads ELSE 0 END) AS total_grads
                    FROM (
                        SELECT male_grads, female_grads, total_grads, program, 'eligible' as source
                        FROM tb_eligible_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'took' as source
                        FROM tb_take_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'acquired' as source
                        FROM tb_acquire_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'failed' as source
                        FROM tb_failed_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                    ) combined_data
                    GROUP BY program
                    HAVING SUM(CASE WHEN source = 'acquired' THEN total_grads ELSE 0 END) > 0
                    ORDER BY program";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $params = [$year, $year, $year, $year];
                $types = "iiii";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'program' => $row['program'],
                    'male' => $row['male_grads'],
                    'female' => $row['female_grads'],
                    'total' => $row['total_grads']
                ];
            }
            break;

        case '4.2.1.5':
            // Graduates Who Took the Licensure Examination - Match backend exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Use the same combined query as backend
            $sql = "SELECT 
                        program,
                        SUM(CASE WHEN source = 'took' THEN male_grads ELSE 0 END) AS male_grads,
                        SUM(CASE WHEN source = 'took' THEN female_grads ELSE 0 END) AS female_grads,
                        SUM(CASE WHEN source = 'took' THEN total_grads ELSE 0 END) AS total_grads
                    FROM (
                        SELECT male_grads, female_grads, total_grads, program, 'eligible' as source
                        FROM tb_eligible_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'took' as source
                        FROM tb_take_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'acquired' as source
                        FROM tb_acquire_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'failed' as source
                        FROM tb_failed_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                    ) combined_data
                    GROUP BY program
                    HAVING SUM(CASE WHEN source = 'took' THEN total_grads ELSE 0 END) > 0
                    ORDER BY program";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $params = [$year, $year, $year, $year];
                $types = "iiii";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'program' => $row['program'],
                    'male' => $row['male_grads'],
                    'female' => $row['female_grads'],
                    'total' => $row['total_grads']
                ];
            }
            break;
            
        case '4.2.1.3':
            // Graduates Who Failed Licensure Exam - Match backend exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            // Use the same combined query as backend
            $sql = "SELECT 
                        program,
                        SUM(CASE WHEN source = 'failed' THEN male_grads ELSE 0 END) AS male_grads,
                        SUM(CASE WHEN source = 'failed' THEN female_grads ELSE 0 END) AS female_grads,
                        SUM(CASE WHEN source = 'failed' THEN total_grads ELSE 0 END) AS total_grads
                    FROM (
                        SELECT male_grads, female_grads, total_grads, program, 'eligible' as source
                        FROM tb_eligible_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'took' as source
                        FROM tb_take_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'acquired' as source
                        FROM tb_acquire_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                        UNION ALL
                        SELECT male_grads, female_grads, total_grads, program, 'failed' as source
                        FROM tb_failed_grads_programs 
                        WHERE $campusCondition" . (!empty($year) ? " AND created_year = ?" : "") . "
                    ) combined_data
                    GROUP BY program
                    HAVING SUM(CASE WHEN source = 'failed' THEN total_grads ELSE 0 END) > 0
                    ORDER BY program";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $params = [$year, $year, $year, $year];
                $types = "iiii";
            }
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'program' => $row['program'],
                    'male' => $row['male_grads'],
                    'female' => $row['female_grads'],
                    'total' => $row['total_grads']
                ];
            }
            break;

        case '4.3.5.2':
            // Lifelong Learning Percentages
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT AVG(percent_old_stud) AS percent_old_stud
                    FROM tb_old_student
                    WHERE $campusCondition";
            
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
                    'description' => 'Percentage of the student population aged 50 years old and above',
                    'value' => number_format($row['percent_old_stud'], 2)
                ];
            }
            break;
            
        case '4.2.1.4':
            // Licensure Statistics Summary
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        AVG(percent_eligible) AS percent_eligible,
                        AVG(percent_took_exam) AS percent_took_exam,
                        AVG(percent_acquire_exam) AS percent_acquire_exam,
                        AVG(percent_failed_exam) AS percent_failed_exam
                    FROM tb_grad_pts
                    WHERE $campusCondition";
            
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
                    'description' => 'Percentage of total graduates eligible for licensure examination',
                    'value' => number_format($row['percent_eligible'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of eligible graduates who took the licensure examination',
                    'value' => number_format($row['percent_took_exam'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of examinees who successfully acquired their license',
                    'value' => number_format($row['percent_acquire_exam'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of examinees who failed to pass the licensure examination',
                    'value' => number_format($row['percent_failed_exam'], 2)
                ];
            }
            break;
            
        case '4.2.2.1':
            // LET Passers by Program - Match table order exactly
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        SUM(total_let_passers) AS total_let_passers,
                        SUM(total_bsed_passers) AS total_bsed_passers,
                        SUM(total_beed_passers) AS total_beed_passers,
                        SUM(total_bped_passers) AS total_bped_passers,
                        SUM(total_btled_passers) AS total_btled_passers
                    FROM tb_proportion_graduates_primary
                    WHERE $campusCondition";
            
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
                // Match exact table order
                $data[] = [
                    'let_passers' => 'Total LET Passers',
                    'number' => $row['total_let_passers']
                ];
                $data[] = [
                    'let_passers' => 'Total BSED LET passers',
                    'number' => $row['total_bsed_passers']
                ];
                $data[] = [
                    'let_passers' => 'Total BEED LET passers',
                    'number' => $row['total_beed_passers']
                ];
                $data[] = [
                    'let_passers' => 'Total BPED LET passers',
                    'number' => $row['total_bped_passers']
                ];
                $data[] = [
                    'let_passers' => 'Total BTLED LET passers',
                    'number' => $row['total_btled_passers']
                ];
            }
            break;
            
        case '4.2.2.2':
            // Teaching Qualifications Summary
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT AVG(percent_grads_license) AS percent_grads_license
                    FROM tb_proportion_graduates_primary
                    WHERE $campusCondition";
            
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
                    'description' => 'Percentage of graduates who acquired a license and are qualified to teach at primary level',
                    'value' => number_format($row['percent_grads_license'], 2)
                ];
            }
            break;
            
        case '4.3.1':
            // Public Resources for Lifelong Learning - Only PPA Details
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus, 'pd1');
            
            // Get PPA details - match table order exactly
            $sql = "SELECT 
                        pd1.title,
                        pd1.short_description,
                        pd1.total_cost,
                        pd1.fund_source
                    FROM tb_ppa_contents pc1
                    JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID = pd1.ppa_contents_ID
                    WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.1' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND pc1.created_year = ?";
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
            
        case '4.3.2':
            // Public Educational Events for Lifelong Learning - Only PPA Details
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus, 'pd1');
            
            // Get PPA details - match table order exactly
            $sql = "SELECT 
                        pd1.title,
                        pd1.short_description,
                        pd1.total_cost,
                        pd1.fund_source
                    FROM tb_ppa_contents pc1
                    JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID = pd1.ppa_contents_ID
                    WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.2' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND pc1.created_year = ?";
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
            
        case '4.3.3':
            // Vocational Training Events (Open to General Public) - Only PPA Details
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus, 'pd1');
            
            // Get PPA details - match table order exactly
            $sql = "SELECT 
                        pd1.title,
                        pd1.short_description,
                        pd1.total_cost,
                        pd1.fund_source
                    FROM tb_ppa_contents pc1
                    JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID = pd1.ppa_contents_ID
                    WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.3' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND pc1.created_year = ?";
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
            
        case '4.3.4':
            // Education Outreach Activities Beyond Campus (Extension Activities) - Only PPA Details
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus, 'pd1');
            
            // Get PPA details - match table order exactly
            $sql = "SELECT 
                        pd1.title,
                        pd1.short_description,
                        pd1.total_cost,
                        pd1.fund_source
                    FROM tb_ppa_contents pc1
                    JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID = pd1.ppa_contents_ID
                    WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.4' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND pc1.created_year = ?";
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
            
        case '4.3.5':
            // Lifelong Learning Access Policy - Only PPA Details
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus, 'pd1');
            
            // Get PPA details - match table order exactly
            $sql = "SELECT 
                        pd1.title,
                        pd1.short_description,
                        pd1.total_cost,
                        pd1.fund_source
                    FROM tb_ppa_contents pc1
                    JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID = pd1.ppa_contents_ID
                    WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.5' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND pc1.created_year = ?";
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

        case '4.3.5.1':
            // Lifelong Learning Access Policy (with Implemented PPA) - PPA Details export
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus, 'pd1');
            
            $sql = "SELECT 
                        pd1.title,
                        pd1.short_description,
                        pd1.total_cost,
                        pd1.fund_source
                    FROM tb_ppa_contents pc1
                    JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID = pd1.ppa_contents_ID
                    WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.5' AND $campusCondition";
            
            $params = [];
            $types = "";
            
            if (!empty($year)) {
                $sql .= " AND pc1.created_year = ?";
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
            
        case '4.4.1.1':
            // First-Generation Student Statistics
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        SUM(total_first_gen_studs) AS total_first_gen_studs,
                        SUM(total_first_year_studs) AS total_first_year_studs,
                        SUM(total_first_gen_first_year) AS total_first_gen_first_year
                    FROM tb_proportion_first_gen_studs
                    WHERE $campusCondition";
            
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
                    'description' => 'Total number of first-generation students',
                    'value' => $row['total_first_gen_studs']
                ];
                $data[] = [
                    'description' => 'Total number of first-year students',
                    'value' => $row['total_first_year_studs']
                ];
                $data[] = [
                    'description' => 'Total number of first-generation students in first year',
                    'value' => $row['total_first_gen_first_year']
                ];
            }
            break;
            
        case '4.4.1.2':
            // First-Generation Student Percentages
            global $selectedCampus;
            $campus = $selectedCampus;
            $campusCondition = getCampusCondition($campus);
            
            $sql = "SELECT 
                        AVG(percent_studs_first_gen) AS percent_studs_first_gen,
                        AVG(percent_first_year_first_gen) AS percent_first_year_first_gen
                    FROM tb_proportion_first_gen_studs
                    WHERE $campusCondition";
            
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
                    'description' => 'Percentage of total student population who are first-generation',
                    'value' => number_format($row['percent_studs_first_gen'], 2)
                ];
                $data[] = [
                    'description' => 'Percentage of first-year students who are first-generation',
                    'value' => number_format($row['percent_first_year_first_gen'], 2)
                ];
            }
            break;
    }
    
    return $data;
}

// Function to get headers for each sub-indicator
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '4.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
        case '4.2.1.1':
            return ['Program', 'Male', 'Female', 'Eligible Graduates'];
        case '4.2.1.2':
            return ['Program', 'Male', 'Female', 'Licensed Graduates'];
        case '4.2.1.3':
            return ['Program', 'Male', 'Female', 'Failed Graduates'];
        case '4.2.1.5':
            return ['Program', 'Male', 'Female', 'Took Graduates'];
        case '4.2.1.4':
            return ['Description', 'Value'];
        case '4.2.2.1':
            return ['LET Passers', 'Number of LET Passers'];
        case '4.2.2.2':
            return ['Description', 'Value'];
        case '4.3.1':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '4.3.2':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '4.3.3':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '4.3.4':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '4.3.5':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '4.3.5.1':
            return ['Title of the PPA', 'Short Description', 'Total Cost (PHP)', 'Fund Source'];
        case '4.3.5.2':
            return ['Description', 'Value'];
        case '4.4.1.1':
            return ['Description', 'Value'];
        case '4.4.1.2':
            return ['Description', 'Value'];
        default:
            return ['Data'];
    }
}

// Function to get filename for each sub-indicator
function getFilename($sub_indicator, $year, $campus) {
    $campusName = str_replace('_', ' ', $campus);
    
    // Special naming for 4.2.1, 4.2.2, and 4.4.1 sub-indicators
    switch ($sub_indicator) {
        case '4.2.1.1':
            return "sdg4_4.2.1_Eligible_Graduates_for_Licensure_{$year}_{$campusName}";
        case '4.2.1.2':
            return "sdg4_4.2.1_Graduates_Who_Acquired_Licenses_{$year}_{$campusName}";
        case '4.2.1.3':
            return "sdg4_4.2.1_Graduates_Who_Failed_Licensure_Exam_{$year}_{$campusName}";
        case '4.2.1.4':
            return "sdg4_4.2.1_Licensure_Statistics_Summary_{$year}_{$campusName}";
        case '4.2.1.5':
            return "sdg4_4.2.1_Graduates_Who_Took_Licensure_Exam_{$year}_{$campusName}";
        case '4.3.5.1':
            return "sdg4_4.3.5_Lifelong_Learning_Access_Policy_{$year}_{$campusName}";
        case '4.3.5.2':
            return "sdg4_4.3.5_Lifelong_Learning_Percentages_{$year}_{$campusName}";
        case '4.2.2.1':
            return "sdg4_4.2.2_LET_Passers_by_Program_{$year}_{$campusName}";
        case '4.2.2.2':
            return "sdg4_4.2.2_Teaching_Qualifications_Summary_{$year}_{$campusName}";
        case '4.4.1.1':
            return "sdg4_4.4.1_First_Generation_Student_Statistics_{$year}_{$campusName}";
        case '4.4.1.2':
            return "sdg4_4.4.1_First_Generation_Student_Percentages_{$year}_{$campusName}";
        default:
            return "sdg4_{$sub_indicator}_{$year}_{$campusName}";
    }
}

// Get data
$data = getSubIndicatorData($conn, $sub_indicator, $year, [], false);

if (empty($data)) {
    echo "No data available for this sub-indicator";
    exit;
}

// Export based on format
if ($format === 'csv') {
    $campusNameForFile = ($selectedCampus === 'CSD') ? 'ALL CAMPUSES' : str_replace('_', ' ', $selectedCampus);
    $filename = preg_replace('/_'.preg_quote(str_replace('_', ' ', $selectedCampus), '/').'$/', '_'.$campusNameForFile, getFilename($sub_indicator, $year, $selectedCampus)) . '.csv';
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
    $filename = preg_replace('/_'.preg_quote(str_replace('_', ' ', $selectedCampus), '/').'$/', '_'.$campusNameForFile, getFilename($sub_indicator, $year, $selectedCampus)) . '.xls';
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
