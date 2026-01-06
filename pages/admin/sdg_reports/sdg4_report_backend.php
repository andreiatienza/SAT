<?php
require_once '../../../process/server/conn.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");

// Handle campus filtering
$userCampus = $_SESSION['campus'] ?? null;

// Set default campus selection based on user's campus (same logic as frontend)
if (isset($_GET['campus']) && !empty($_GET['campus'])) {
    $selectedCampus = $_GET['campus'];
} else {
    // Default to campus group for Alangilan and Pablo Borbon users
    if ($userCampus === 'ALANGILAN') {
        $selectedCampus = 'ALANGILAN_CAMPUSES';
    } elseif ($userCampus === 'PABLO BORBON') {
        $selectedCampus = 'PABLO_BORBON_CAMPUSES';
    } else {
        $selectedCampus = $userCampus;
    }
}
$campus = $selectedCampus;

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

$campusCondition = getCampusCondition($campus);


$sqlCountEducation = "SELECT SUM(research_on_education) AS research_on_education 
                    FROM tb_research_content 
                    WHERE sdg_ID = 4 AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlCountEducation .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountEducation);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultEducation = $stmt->get_result();
$total_research_on_education = 0;
if ($countResultEducation && $countResultEducation->num_rows > 0) {
    $countRow = $countResultEducation->fetch_assoc();
    $total_research_on_education = $countRow['research_on_education'] ?? 0;
}
$stmt->close();

// SQL query to fetch detailed research data
$sql_sdg4_research = "SELECT rc.research_on_education,
    rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 4 AND " . getCampusCondition($campus, 'rc') . "";

if (!empty($selectedYear)) {
    $sql_sdg4_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg4_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg4_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg4_research = [];
if ($sdg4_research_result && $sdg4_research_result->num_rows > 0) {
    while ($row = $sdg4_research_result->fetch_assoc()) {
        $sdg4_research[] = [
            'id' => $row['research_id'],
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_research_education_pts = "SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS total_points 
                                 FROM tb_indicator_points 
                                 WHERE indicator_id  = '24' AND sdg_ID = 4 AND $campusCondition";
} else {
    // Single campus: cap combined points at 25
    $sql_research_education_pts = "SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS total_points 
                                 FROM tb_indicator_points 
                                 WHERE indicator_id  = '24' AND sdg_ID = 4 AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sql_research_education_pts .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_research_education_pts);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$research_education_pts_result = $stmt->get_result();

$total_research_education_pts = 0;
if ($research_education_pts_result && $research_education_pts_result->num_rows > 0) {
    $row = $research_education_pts_result->fetch_assoc();
    $total_research_education_pts = $row['total_points'] ?? 0;
}
$stmt->close();

//====================== 4.2.1 Proportion of graduates with relevant qualifications in each respective field ===============

$sql_grad_pts = "
SELECT SUM(total_points) AS grad_total_points, AVG(percent_eligible) AS percent_eligible, AVG(percent_took_exam) AS percent_took_exam,
AVG(percent_acquire_exam) AS percent_acquire_exam, AVG(percent_failed_exam) AS percent_failed_exam
FROM tb_grad_pts WHERE $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_grad_pts .= " AND created_year = ?";
    }

    $stmt_grad_pts = $conn->prepare($sql_grad_pts);
    if (! empty($selectedYear)) {
        $stmt_grad_pts->bind_param("i", $selectedYear);
    }
    $stmt_grad_pts->execute();
    $result_grad_pts = $stmt_grad_pts->get_result();

    $grad_total_points = $percent_eligible = $percent_took_exam = $percent_acquire_exam = $percent_failed_exam = 0;

    if ($result_grad_pts && $result_grad_pts->num_rows > 0) {
        $countRow = $result_grad_pts->fetch_assoc();
        $grad_total_points = $countRow['grad_total_points'] ?? 0;
        $percent_eligible = $countRow['percent_eligible'] ?? 0;
        $percent_took_exam = $countRow['percent_took_exam'] ?? 0;
        $percent_acquire_exam = $countRow['percent_acquire_exam'] ?? 0;
        $percent_failed_exam = $countRow['percent_failed_exam'] ?? 0;
        
    }
    $stmt_grad_pts->close();
    
//====================== Combined Licensure Data by Program ===================

// Combined query for all licensure data grouped by program
$sql_combined_licensure_details = "
SELECT 
    program,
    SUM(CASE WHEN source = 'eligible' THEN male_grads ELSE 0 END) AS eligible_male_grads,
    SUM(CASE WHEN source = 'eligible' THEN female_grads ELSE 0 END) AS eligible_female_grads,
    SUM(CASE WHEN source = 'eligible' THEN total_grads ELSE 0 END) AS eligible_total_grads,
    SUM(CASE WHEN source = 'took' THEN male_grads ELSE 0 END) AS took_male_grads,
    SUM(CASE WHEN source = 'took' THEN female_grads ELSE 0 END) AS took_female_grads,
    SUM(CASE WHEN source = 'took' THEN total_grads ELSE 0 END) AS took_total_grads,
    SUM(CASE WHEN source = 'acquired' THEN male_grads ELSE 0 END) AS acquired_male_grads,
    SUM(CASE WHEN source = 'acquired' THEN female_grads ELSE 0 END) AS acquired_female_grads,
    SUM(CASE WHEN source = 'acquired' THEN total_grads ELSE 0 END) AS acquired_total_grads,
    SUM(CASE WHEN source = 'failed' THEN male_grads ELSE 0 END) AS failed_male_grads,
    SUM(CASE WHEN source = 'failed' THEN female_grads ELSE 0 END) AS failed_female_grads,
    SUM(CASE WHEN source = 'failed' THEN total_grads ELSE 0 END) AS failed_total_grads
FROM (
    SELECT male_grads, female_grads, total_grads, program, 'eligible' as source
    FROM tb_eligible_grads_programs 
    WHERE $campusCondition" . (!empty($selectedYear) ? " AND created_year = ?" : "") . "
    UNION ALL
    SELECT male_grads, female_grads, total_grads, program, 'took' as source
    FROM tb_take_grads_programs 
    WHERE $campusCondition" . (!empty($selectedYear) ? " AND created_year = ?" : "") . "
    UNION ALL
    SELECT male_grads, female_grads, total_grads, program, 'acquired' as source
    FROM tb_acquire_grads_programs 
    WHERE $campusCondition" . (!empty($selectedYear) ? " AND created_year = ?" : "") . "
    UNION ALL
    SELECT male_grads, female_grads, total_grads, program, 'failed' as source
    FROM tb_failed_grads_programs 
    WHERE $campusCondition" . (!empty($selectedYear) ? " AND created_year = ?" : "") . "
) combined_data
GROUP BY program
ORDER BY program";

$stmt_combined_licensure = $conn->prepare($sql_combined_licensure_details);

// Bind parameters for year if needed
if (!empty($selectedYear)) {
    $stmt_combined_licensure->bind_param("iiii", $selectedYear, $selectedYear, $selectedYear, $selectedYear);
}

$stmt_combined_licensure->execute();
$combined_licensure_result = $stmt_combined_licensure->get_result();

// Initialize arrays to hold combined licensure details
$eligible_licensure_details = [];
$take_grad_details = [];
$acquire_grads_details = [];
$failed_grads_details = [];

if ($combined_licensure_result && $combined_licensure_result->num_rows > 0) {
    while ($row = $combined_licensure_result->fetch_assoc()) {
        // Only add to arrays if the respective data exists
        if ($row['eligible_total_grads'] > 0) {
            $eligible_licensure_details[] = [
                'male_grads' => $row['eligible_male_grads'],
                'female_grads' => $row['eligible_female_grads'],
                'total_grads' => $row['eligible_total_grads'],
                'program' => $row['program'],
            ];
        }
        
        if ($row['took_total_grads'] > 0) {
            $take_grad_details[] = [
                'male_grads' => $row['took_male_grads'],
                'female_grads' => $row['took_female_grads'],
                'total_grads' => $row['took_total_grads'],
                'program' => $row['program'],
            ];
        }
        
        if ($row['acquired_total_grads'] > 0) {
            $acquire_grads_details[] = [
                'male_grads' => $row['acquired_male_grads'],
                'female_grads' => $row['acquired_female_grads'],
                'total_grads' => $row['acquired_total_grads'],
                'program' => $row['program'],
            ];
        }
        
        if ($row['failed_total_grads'] > 0) {
            $failed_grads_details[] = [
                'male_grads' => $row['failed_male_grads'],
                'female_grads' => $row['failed_female_grads'],
                'total_grads' => $row['failed_total_grads'],
                'program' => $row['program'],
            ];
        }
    }
}
$stmt_combined_licensure->close();

//======================4.2.2 Proportion of graduates with teaching qualifications to teach at primary level =========================

$sql_graduates_primary = "SELECT 
    SUM(total_let_passers) AS total_let_passers,
    SUM(total_bsed_passers) AS total_bsed_passers,
    SUM(total_beed_passers) AS total_beed_passers,
    SUM(total_bped_passers) AS total_bped_passers,
    SUM(total_btled_passers) AS total_btled_passers,
    AVG(percent_grads_license) AS percent_grads_license
FROM tb_proportion_graduates_primary WHERE $campusCondition
";

if (!empty($selectedYear)) {
    $sql_graduates_primary .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_graduates_primary = $conn->prepare($sql_graduates_primary);

if (!empty($selectedYear)) {
    $stmt_graduates_primary->bind_param("i", $selectedYear);
}

$stmt_graduates_primary->execute();
$graduates_primary_result = $stmt_graduates_primary->get_result();

// Fetch results
$total_let_passers = $total_bsed_passers = $total_beed_passers = $total_bped_passers =
$total_btled_passers = $percent_grads_license = 0;

if ($graduates_primary_result && $graduates_primary_result->num_rows > 0) {
    $row = $graduates_primary_result->fetch_assoc();
    $total_let_passers = $row['total_let_passers'] ?? 0;
    $total_bsed_passers = $row['total_bsed_passers'] ?? 0;
    $total_beed_passers = $row['total_beed_passers'] ?? 0;
    $total_bped_passers = $row['total_bped_passers'] ?? 0;
    $total_btled_passers = $row['total_btled_passers'] ?? 0;
    $percent_grads_license = $row['percent_grads_license'] ?? 0;
}

// Free result and close statement
$stmt_graduates_primary->close();

//=================================== 4.2 Graduates Points ==================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 25
        AND sdg_ID = 4 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 25
        AND sdg_ID = 4 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_second_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_second_points = $conn->prepare($sql_second_points);

if (!empty($selectedYear)) {
    $stmt_second_points->bind_param("i", $selectedYear);
}

$stmt_second_points->execute();
$count_second_points = $stmt_second_points->get_result();

// Fetch result
$second_points = 0;
if ($count_second_points && $count_second_points->num_rows > 0) {
    $countRow = $count_second_points->fetch_assoc();
    $second_points = $countRow['second_points'] ?? 0;
}

$stmt_second_points->close();

//====================================== 4.3.1 Public resources (lifelong learning) ============================

$sql_sdg4_ppa1 = "
SELECT SUM(total_free_access_public) AS total_free_access_public
FROM tb_ppa_contents 
WHERE sdg_ID = 4 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa1 .= " AND created_year = ?";
}

$stmt_sdg4_ppa1 = $conn->prepare($sql_sdg4_ppa1);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa1->execute();
$result_sdg2_ppa = $stmt_sdg4_ppa1->get_result();

$total_sdg4_ppa1 = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) { 
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg4_ppa1 = $countRow['total_free_access_public'] ?? 0;
}
$stmt_sdg4_ppa1->close();

$sql_sdg4_ppa1_details = "
SELECT pc1.total_free_access_public,
pc1.sdg_ID, pc1.created_year, pd1.ppa_details_ID, pd1.title,
pd1.short_description, pd1.total_cost, pd1.fund_source, pd1.subindicator_no
FROM tb_ppa_contents pc1
JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID  = pd1.ppa_contents_ID 
WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.1' AND " . getCampusCondition($campus, 'pd1') . "
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa1_details .= " AND pc1.created_year = ?";
}

$stmt_sdg4_ppa1_details = $conn->prepare($sql_sdg4_ppa1_details);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa1_details->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa1_details->execute();
$sdg4_ppa1_details_result = $stmt_sdg4_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg4_ppa1_details = [];
if ($sdg4_ppa1_details_result && $sdg4_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg4_ppa1_details_result->fetch_assoc()) {
        $sdg4_ppa1_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg4_ppa1_details->close();


//====================================== 4.3.2 Public events (lifelong learning) ============================

$sql_sdg4_ppa2 = "
SELECT SUM(total_educational_events_open_public) AS total_educational_events_open_public 
FROM tb_ppa_contents 
WHERE sdg_ID = 4 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa2 .= " AND created_year = ?";
}

$stmt_sdg4_ppa2 = $conn->prepare($sql_sdg4_ppa2);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa2->execute();
$result_sdg2_ppa = $stmt_sdg4_ppa2->get_result();

$total_sdg4_ppa2 = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg4_ppa2 = $countRow['total_educational_events_open_public'] ?? 0;
}
$stmt_sdg4_ppa2->close();

$sql_sdg4_ppa2_details = "
SELECT pc1.total_educational_events_open_public,
pc1.sdg_ID, pc1.created_year, pd1.ppa_details_ID, pd1.title,
pd1.short_description, pd1.total_cost, pd1.fund_source, pd1.subindicator_no
FROM tb_ppa_contents pc1
JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID  = pd1.ppa_contents_ID 
WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.2' AND " . getCampusCondition($campus, 'pd1') . "
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa2_details .= " AND pc1.created_year = ?";
}

$stmt_sdg4_ppa2_details = $conn->prepare($sql_sdg4_ppa2_details);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa2_details->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa2_details->execute();
$sdg4_ppa2_details_result = $stmt_sdg4_ppa2_details->get_result();

// Initialize an array to hold research details
$sdg4_ppa2_details = [];
if ($sdg4_ppa2_details_result && $sdg4_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg4_ppa2_details_result->fetch_assoc()) {
        $sdg4_ppa2_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg4_ppa2_details->close();

//====================================== 4.3.3 Vocational training events  ============================

$sql_sdg4_ppa3 = "
SELECT SUM(total_voc_train) AS total_voc_train 
FROM tb_ppa_contents 
WHERE sdg_ID = 4 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa3 .= " AND created_year = ?";
}

$stmt_sdg4_ppa3 = $conn->prepare($sql_sdg4_ppa3);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa3->execute();
$result_sdg2_ppa = $stmt_sdg4_ppa3->get_result();

$total_sdg4_ppa3 = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg4_ppa3 = $countRow['total_voc_train'] ?? 0;
}
$stmt_sdg4_ppa3->close();

$sql_sdg4_ppa3_details = "
SELECT pc1.total_voc_train,
pc1.sdg_ID, pc1.created_year, pd1.ppa_details_ID, pd1.title,
pd1.short_description, pd1.total_cost, pd1.fund_source, pd1.subindicator_no
FROM tb_ppa_contents pc1
JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID  = pd1.ppa_contents_ID 
WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.3' AND " . getCampusCondition($campus, 'pd1') . "
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa3_details .= " AND pc1.created_year = ?";
}

$stmt_sdg4_ppa3_details = $conn->prepare($sql_sdg4_ppa3_details);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa3_details->execute();
$sdg4_ppa3_details_result = $stmt_sdg4_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg4_ppa3_details = [];
if ($sdg4_ppa3_details_result && $sdg4_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg4_ppa3_details_result->fetch_assoc()) {
        $sdg4_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg4_ppa3_details->close();


//====================================== 4.3.4 Education outreach activities beyond campus (extension activities)  ============================

$sql_old_student = "
SELECT SUM(total_old_stud) AS total_old_stud, AVG(percent_old_stud) AS percent_old_stud
FROM tb_old_student WHERE $campusCondition
";

if (!empty($selectedYear)) {
    $sql_old_student .= " AND created_year = ?";
}

$stmt_old_student = $conn->prepare($sql_old_student);
if (!empty($selectedYear)) {
    $stmt_old_student->bind_param("i", $selectedYear);
}
$stmt_old_student->execute();
$result_sdg2_ppa = $stmt_old_student->get_result();

$total_old_student = $percent_old_stud = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_old_student = $countRow['total_old_stud'] ?? 0;
    $percent_old_stud = $countRow['percent_old_stud'] ?? 0;

}
$stmt_old_student->close();



//============================== 4.3.4 PPA Content =======================

$sql_sdg4_ppa5 = "
SELECT SUM(total_number_policy) AS total_number_policy,
SUM(total_ppas_accordance_policy) AS total_ppas_accordance_policy
FROM tb_ppa_contents 
WHERE sdg_ID = 4 AND subindicator_no = '4.3.5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa5 .= " AND created_year = ?";
}

$stmt_sdg4_ppa5 = $conn->prepare($sql_sdg4_ppa5);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa5->execute();
$result_sdg2_ppa = $stmt_sdg4_ppa5->get_result();

$total_sdg4_ppa5 = $total_sdg4_policy = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg4_ppa5 = $countRow['total_number_policy'] ?? 0;
    $total_sdg4_policy = $countRow['total_ppas_accordance_policy'] ?? 0;
}
$stmt_sdg4_ppa5->close();


$sql_sdg4_ppa5_details = "
SELECT pc1.sdg_ID, pc1.created_year, pd1.title,
pd1.short_description, pd1.total_cost, pd1.fund_source, pd1.subindicator_no
FROM tb_ppa_contents pc1
JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID  = pd1.ppa_contents_ID 
WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.5' AND " . getCampusCondition($campus, 'pd1') . "
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa5_details .= " AND pc1.created_year = ?";
}

$stmt_sdg4_ppa5_details = $conn->prepare($sql_sdg4_ppa5_details);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa5_details->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa5_details->execute();
$sdg4_ppa5_details_result = $stmt_sdg4_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg4_ppa5_details = [];
if ($sdg4_ppa5_details_result && $sdg4_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg4_ppa5_details_result->fetch_assoc()) {
        $sdg4_ppa5_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg4_ppa5_details->close();

//====================================== 4.3.5 Lifelong learning access policy ============================

$sql_sdg4_ppa4 = "
SELECT SUM(total_education_outreach_activities) AS total_education_outreach_activities 
FROM tb_ppa_contents 
WHERE sdg_ID = 4 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa4 .= " AND created_year = ?";
}

$stmt_sdg4_ppa4 = $conn->prepare($sql_sdg4_ppa4);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa4->execute();
$result_sdg2_ppa = $stmt_sdg4_ppa4->get_result();

$total_sdg4_ppa4 = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg4_ppa4 = $countRow['total_education_outreach_activities'] ?? 0;
}
$stmt_sdg4_ppa4->close();

$sql_sdg4_ppa4_details = "
SELECT pc1.total_education_outreach_activities,
pc1.sdg_ID, pc1.created_year, pd1.ppa_details_ID, pd1.title,
pd1.short_description, pd1.total_cost, pd1.fund_source, pd1.subindicator_no
FROM tb_ppa_contents pc1
JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID  = pd1.ppa_contents_ID 
WHERE pc1.sdg_ID = 4 AND pd1.subindicator_no = '4.3.4' AND " . getCampusCondition($campus, 'pd1') . "
";

if (!empty($selectedYear)) {
    $sql_sdg4_ppa4_details .= " AND pc1.created_year = ?";
}

$stmt_sdg4_ppa4_details = $conn->prepare($sql_sdg4_ppa4_details);
if (!empty($selectedYear)) {
    $stmt_sdg4_ppa4_details->bind_param("i", $selectedYear);
}
$stmt_sdg4_ppa4_details->execute();
$sdg4_ppa4_details_result = $stmt_sdg4_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg4_ppa4_details = [];
if ($sdg4_ppa4_details_result && $sdg4_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg4_ppa4_details_result->fetch_assoc()) {
        $sdg4_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg4_ppa4_details->close();


//================================================= Lifelong Learning Measures points =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 26
        AND sdg_ID = 4 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 26
        AND sdg_ID = 4 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_third_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_third_points = $conn->prepare($sql_third_points);

if (!empty($selectedYear)) {
    $stmt_third_points->bind_param("i", $selectedYear);
}

$stmt_third_points->execute();
$count_third_points = $stmt_third_points->get_result();

// Fetch result
$third_points = 0;
if ($count_third_points && $count_third_points->num_rows > 0) {
    $countRow = $count_third_points->fetch_assoc();
    $third_points = $countRow['third_points'] ?? 0;
}

$stmt_third_points->close();


//================================================= 4.4.1 Proportion of first-generation students  =============================

$sql_proportion_first_gen = " SELECT 
    SUM(total_first_gen_studs) AS total_first_gen_studs,
    SUM(total_first_year_studs) AS total_first_year_studs,
    SUM(total_first_gen_first_year) AS total_first_gen_first_year,
    AVG(percent_studs_first_gen) AS percent_studs_first_gen,
    AVG(percent_first_year_first_gen) AS percent_first_year_first_gen
FROM tb_proportion_first_gen_studs WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_proportion_first_gen .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_proportion_first_gen = $conn->prepare($sql_proportion_first_gen);

if (!empty($selectedYear)) {
    $stmt_proportion_first_gen->bind_param("i", $selectedYear);
}

$stmt_proportion_first_gen->execute();
$count_proportion_first_gen = $stmt_proportion_first_gen->get_result();

// Fetch result
$total_first_gen = $total_first_stud = $total_first_gen_first_year = $percent_first_gen = $percent_first_year_first_gen = 0;
if ($count_proportion_first_gen && $count_proportion_first_gen->num_rows > 0) {
    $countRow = $count_proportion_first_gen->fetch_assoc();
    $total_first_gen = $countRow['total_first_gen_studs'];
    $total_first_stud = $countRow['total_first_year_studs'];
    $total_first_gen_first_year = $countRow['total_first_gen_first_year'];
    $percent_first_gen = $countRow['percent_studs_first_gen'];
    $percent_first_year_first_gen = $countRow['percent_first_year_first_gen'];
}

$stmt_proportion_first_gen->close();

//================================== 4.4 Proportion of first generation students points =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 27
        AND sdg_ID = 4 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 27
        AND sdg_ID = 4 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_last_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_last_points = $conn->prepare($sql_last_points);

if (!empty($selectedYear)) {
    $stmt_last_points->bind_param("i", $selectedYear);
}

$stmt_last_points->execute();
$count_last_points = $stmt_last_points->get_result();

// Fetch result
$last_points = 0;
if ($count_last_points && $count_last_points->num_rows > 0) {
    $countRow = $count_last_points->fetch_assoc();
    $last_points = $countRow['last_points'] ?? 0;
}

$stmt_last_points->close();

?>


