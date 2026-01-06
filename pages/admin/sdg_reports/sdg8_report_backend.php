<?php
require_once '../../../process/server/conn.php';

error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && ! empty($_GET['year']) ? (int) $_GET['year'] : date("Y");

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

// Function to build campus filter for SQL queries - simplified approach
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

// Get the campus condition string
$campusCondition = getCampusCondition($campus);

$sql_research_content = "
SELECT SUM(research_on_economic_growth) AS research_on_economic_growth
FROM tb_research_content
WHERE sdg_ID = 8 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_research_content .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_research_content);
if (! empty($selectedYear)) {
$stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_result_clean_water = $stmt->get_result();

$total_research_on_clean_water = 0;
if ($count_result_clean_water && $count_result_clean_water->num_rows > 0) {
$countRow  = $count_result_clean_water->fetch_assoc();
$total_research_on_clean_water = $countRow['research_on_economic_growth'] ?? 0;

}
$stmt->close();

//================================== research content =================================

// SQL query to fetch detailed research data
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg8_research = "
SELECT
rc.sdg_ID, rc.created_year, r.title_of_research,
r.author, r.year_of_publication, r.total_citations
FROM tb_research_content rc
JOIN tb_researches r ON rc.content_id = r.content_id
WHERE rc.sdg_ID = 8 AND $researchCampusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg8_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg8_research);
if (! empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg8_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg8_research = [];
if ($sdg8_research_result && $sdg8_research_result->num_rows > 0) {
    while ($row = $sdg8_research_result->fetch_assoc()) {
        $sdg8_research[] = [
            'title'     => $row['title_of_research'],
            'author'    => $row['author'],
            'year'      => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//============================== 8.1 points =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_first_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 49
        AND sdg_ID = 8 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_first_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 49
        AND sdg_ID = 8 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_first_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_first_points = $conn->prepare($sql_first_points);

if (!empty($selectedYear)) {
    $stmt_first_points->bind_param("i", $selectedYear);
}

$stmt_first_points->execute();
$count_first_points = $stmt_first_points->get_result();

// Fetch result
$first_points = 0;
if ($count_first_points && $count_first_points->num_rows > 0) {
    $countRow = $count_first_points->fetch_assoc();
    $first_points = $countRow['first_points'] ?? 0;
}

$stmt_first_points->close();


//===================================== 8.2.2 Employee benefits =================

$sql_emp_benefits = "SELECT 
    SUM(gsis_male) AS gsis_male,
    SUM(gsis_female) AS gsis_female,
    SUM(gsis_members) AS gsis_members,
    SUM(sss_male) AS sss_male,
    SUM(sss_female) AS sss_female,
    SUM(sss_members) AS sss_members,
    SUM(philhealth_male) AS philhealth_male,
    SUM(philhealth_female) AS philhealth_female,
    SUM(philhealth_members) AS philhealth_members,
    SUM(pagibig_male) AS pagibig_male,
    SUM(pagibig_female) AS pagibig_female,
    SUM(pagibig_members) AS pagibig_members,
    AVG(gsis_percentage) AS gsis_percentage,
    AVG(sss_percentage) AS sss_percentage,
    AVG(philhealth_percentage) AS philhealth_percentage,
    AVG(pagibig_percentage) AS pagibig_percentage
FROM tb_emp_benefits WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_emp_benefits .= " AND created_year = ?";
}

$stmt_emp_benefits = $conn->prepare($sql_emp_benefits);

if (!empty($selectedYear)) {
    $stmt_emp_benefits->bind_param("i", $selectedYear);
}

$stmt_emp_benefits->execute();
$result_emp_benefits = $stmt_emp_benefits->get_result();

$emp_gsis_male = $emp_gsis_female = $emp_gsis_members = 0;
$emp_sss_male = $emp_sss_female = $emp_sss_members = 0;
$emp_philhealth_male = $emp_philhealth_female = $emp_philhealth_members = 0;
$emp_pagibig_male = $emp_pagibig_female = $emp_pagibig_members = 0;
$emp_gsis_percentage = $emp_sss_percentage = $emp_philhealth_percentage = $emp_pagibig_percentage = 0;

if ($result_emp_benefits && $row = $result_emp_benefits->fetch_assoc()) {
    $emp_gsis_male = $row['gsis_male'] ?? 0;
    $emp_gsis_female = $row['gsis_female'] ?? 0;
    $emp_gsis_members = $row['gsis_members'] ?? 0;
    $emp_sss_male = $row['sss_male'] ?? 0;
    $emp_sss_female = $row['sss_female'] ?? 0;
    $emp_sss_members = $row['sss_members'] ?? 0;
    $emp_philhealth_male = $row['philhealth_male'] ?? 0;
    $emp_philhealth_female = $row['philhealth_female'] ?? 0;
    $emp_philhealth_members = $row['philhealth_members'] ?? 0;
    $emp_pagibig_male = $row['pagibig_male'] ?? 0;
    $emp_pagibig_female = $row['pagibig_female'] ?? 0;
    $emp_pagibig_members = $row['pagibig_members'] ?? 0;
    $emp_gsis_percentage = $row['gsis_percentage'] ?? 0;
    $emp_sss_percentage = $row['sss_percentage'] ?? 0;
    $emp_philhealth_percentage = $row['philhealth_percentage'] ?? 0;
    $emp_pagibig_percentage = $row['pagibig_percentage'] ?? 0;
}

$stmt_emp_benefits->close();


// ======================================== 8.2.3 Employment practice union  ============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - use subquery to aggregate per campus first, then sum
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
$sql_employment_union = "
    SELECT 
        SUM(campus_existing_orgs) AS existing_orgs
    FROM (
        SELECT 
            MAX(existing_orgs) AS campus_existing_orgs
        FROM tb_employment_union 
        WHERE sdg_ID = 8 AND $campusCondition$yearCondition
        GROUP BY campus, created_year
    ) AS campus_aggregated
    ";
} else {
    // Single campus view - use MAX to prevent multiplication from multiple rows
    $sql_employment_union = "SELECT 
                        COALESCE(MAX(existing_orgs), 0) AS existing_orgs
                    FROM tb_employment_union WHERE sdg_ID = 8 AND $campusCondition";
}

if (!empty($selectedYear) && !in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
$sql_employment_union .= " AND created_year = ?";
}

$stmt_employment_union = $conn->prepare($sql_employment_union);

if (! empty($selectedYear)) {
$stmt_employment_union->bind_param("i", $selectedYear);
}
$stmt_employment_union->execute();

$count_employment_union  = $stmt_employment_union->get_result();

$existing_orgs = 0;
if ($count_employment_union && $count_employment_union->num_rows > 0) {
$countRow  = $count_employment_union->fetch_assoc();
$existing_orgs = $countRow['existing_orgs'] ?? 0;
}
$stmt_employment_union->close();

//====================================================================

$sql_emp_union = "SELECT 
    SUM(internal_org_male) AS internal_org_male,
    SUM(internal_org_female) AS internal_org_female,
    SUM(member_internal_org) AS member_internal_org,
    SUM(external_org_male) AS external_org_male,
    SUM(external_org_female) AS external_org_female,
    SUM(member_external_org) AS member_external_org,
    AVG(percent_member_internal) AS percent_member_internal,
    AVG(percent_member_external) AS percent_member_external
FROM tb_employ_union WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_emp_union .= " AND created_year = ?";
}

$stmt_emp_union = $conn->prepare($sql_emp_union);

if (!empty($selectedYear)) {
    $stmt_emp_union->bind_param("i", $selectedYear);
}

$stmt_emp_union->execute();
$result_emp_union = $stmt_emp_union->get_result();

$emp_internal_org_male = $emp_internal_org_female = $emp_member_internal_org = 0;
$emp_external_org_male = $emp_external_org_female = $emp_member_external_org = 0;
$emp_percent_member_internal = $emp_percent_member_external = 0;

if ($result_emp_union && $row = $result_emp_union->fetch_assoc()) {
    $emp_internal_org_male = $row['internal_org_male'] ?? 0;
    $emp_internal_org_female = $row['internal_org_female'] ?? 0;
    $emp_member_internal_org = $row['member_internal_org'] ?? 0;
    $emp_external_org_male = $row['external_org_male'] ?? 0;
    $emp_external_org_female = $row['external_org_female'] ?? 0;
    $emp_member_external_org = $row['member_external_org'] ?? 0;
    $emp_percent_member_internal = $row['percent_member_internal'] ?? 0;
    $emp_percent_member_external = $row['percent_member_external'] ?? 0;
}

$stmt_emp_union->close();

    
//================================ 8.2.4 Employment policy on discrimination  =====================

$sql_sdg8_ppa1 = "
SELECT SUM(num_policy) AS num_policy,
SUM(total_ppa) AS total_ppa, SUM(total_points) AS ppa1_points
FROM tb_emp_discrimination WHERE sdg_ID = 8 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg8_ppa1 .= " AND created_year = ?";
}

$stmt_sdg8_ppa1 = $conn->prepare($sql_sdg8_ppa1);

if (! empty($selectedYear)) {
$stmt_sdg8_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa1->execute();

$count_sdg8_ppa1  = $stmt_sdg8_ppa1->get_result();

$num_policy = $total_ppa = $ppa1_points = 0;
if ($count_sdg8_ppa1 && $count_sdg8_ppa1->num_rows > 0) {
$countRow  = $count_sdg8_ppa1->fetch_assoc();
$num_policy = $countRow['num_policy'] ?? 0;
$total_ppa = $countRow['total_ppa'] ?? 0;
$ppa1_points = $countRow['ppa1_points'] ?? 0;
}
$stmt_sdg8_ppa1->close();

//============================ ppa content =====================

$sql_sdg8_ppa1_details = "
SELECT ppa_title, short_decsription, total_cost, fund_source
FROM tb_emp_discrimination_content WHERE sdg_ID = 8 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg8_ppa1_details .= " AND created_year = ?";
}

$stmt_sdg8_ppa1_details = $conn->prepare($sql_sdg8_ppa1_details);
if (!empty($selectedYear)) {
    $stmt_sdg8_ppa1_details->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa1_details->execute();
$sdg8_ppa1_details_result = $stmt_sdg8_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg8_ppa1_details = [];
if ($sdg8_ppa1_details_result && $sdg8_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg8_ppa1_details_result->fetch_assoc()) {
        $sdg8_ppa1_details[] = [
            'title' => $row['ppa_title'],
            'short_decsription' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg8_ppa1_details->close();

//============================ 8.2.5 Employment policy modern slavery =============================

$sql_sdg8_ppa2 = "
SELECT SUM(total_slavery) AS total_slavery,
SUM(total_ppa) AS total_ppa2, SUM(total_points) AS ppa2_points
FROM tb_emp_slavery WHERE sdg_ID = 8 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg8_ppa2 .= " AND created_year = ?";
}

$stmt_sdg8_ppa2 = $conn->prepare($sql_sdg8_ppa2);

if (! empty($selectedYear)) {
$stmt_sdg8_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa2->execute();

$count_sdg8_ppa2  = $stmt_sdg8_ppa2->get_result();

$total_slavery = $total_ppa2 = $ppa2_points = 0;
if ($count_sdg8_ppa2 && $count_sdg8_ppa2->num_rows > 0) {
$countRow  = $count_sdg8_ppa2->fetch_assoc();
$total_slavery = $countRow['total_slavery'] ?? 0;
$total_ppa2 = $countRow['total_ppa2'] ?? 0;
$ppa2_points = $countRow['ppa2_points'] ?? 0;
}
$stmt_sdg8_ppa2->close();



$sql_sdg8_ppa2_details = "
SELECT ppa_title, short_decsription, total_cost, fund_source
FROM tb_emp_slavery_content WHERE sdg_ID = 8 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg8_ppa2_details .= " AND created_year = ?";
}

$stmt_sdg8_ppa2_details = $conn->prepare($sql_sdg8_ppa2_details);
if (!empty($selectedYear)) {
    $stmt_sdg8_ppa2_details->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa2_details->execute();
$sdg8_ppa2_details_result = $stmt_sdg8_ppa2_details->get_result();

// Initialize an array to hold research details
$sdg8_ppa2_details = [];
if ($sdg8_ppa2_details_result && $sdg8_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg8_ppa2_details_result->fetch_assoc()) {
        $sdg8_ppa2_details[] = [
            'title' => $row['ppa_title'],
            'short_decsription' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg8_ppa2_details->close();

//========================== 8.2.6 Employment practice equivalent rights outsourcing =======================

$sql_sdg8_ppa3 = "
SELECT SUM(total_right) AS total_right,
SUM(total_ppa) AS total_ppa3, SUM(total_points) AS ppa3_points
FROM tb_emp_rights WHERE sdg_ID = 8 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg8_ppa3 .= " AND created_year = ?";
}

$stmt_sdg8_ppa3 = $conn->prepare($sql_sdg8_ppa3);

if (! empty($selectedYear)) {
$stmt_sdg8_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa3->execute();

$count_sdg8_ppa3  = $stmt_sdg8_ppa3->get_result();

$total_right = $total_ppa3 = $ppa3_points = 0;
if ($count_sdg8_ppa3 && $count_sdg8_ppa3->num_rows > 0) {
$countRow  = $count_sdg8_ppa3->fetch_assoc();
$total_right = $countRow['total_right'] ?? 0;
$total_ppa3 = $countRow['total_ppa3'] ?? 0;
$ppa3_points = $countRow['ppa3_points'] ?? 0;
}
$stmt_sdg8_ppa3->close();


$sql_sdg8_ppa3_details = "
SELECT ppa_title, short_decsription, total_cost, fund_source
FROM tb_emp_rights_content WHERE sdg_ID = 8 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg8_ppa3_details .= " AND created_year = ?";
}

$stmt_sdg8_ppa3_details = $conn->prepare($sql_sdg8_ppa3_details);
if (!empty($selectedYear)) {
    $stmt_sdg8_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa3_details->execute();
$sdg8_ppa3_details_result = $stmt_sdg8_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg8_ppa3_details = [];
if ($sdg8_ppa3_details_result && $sdg8_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg8_ppa3_details_result->fetch_assoc()) {
        $sdg8_ppa3_details[] = [
            'title' => $row['ppa_title'],
            'short_decsription' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg8_ppa3_details->close();

//============================== 8.2.7 Employment policy pay scale equity ======================= 

$sql_sdg8_ppa4 = "
SELECT SUM(total_policy) AS total_policy,
SUM(total_ppa) AS total_ppa4, SUM(total_points) AS ppa4_points
FROM tb_emp_policy WHERE sdg_ID = 8 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg8_ppa4 .= " AND created_year = ?";
}

$stmt_sdg8_ppa4 = $conn->prepare($sql_sdg8_ppa4);

if (! empty($selectedYear)) {
$stmt_sdg8_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa4->execute();

$count_sdg8_ppa4  = $stmt_sdg8_ppa4->get_result();

$total_policy = $total_ppa4 = $ppa4_points = 0;
if ($count_sdg8_ppa4 && $count_sdg8_ppa4->num_rows > 0) {
$countRow  = $count_sdg8_ppa4->fetch_assoc();
$total_policy = $countRow['total_policy'] ?? 0;
$total_ppa4 = $countRow['total_ppa4'] ?? 0;
$ppa4_points = $countRow['ppa4_points'] ?? 0;
}
$stmt_sdg8_ppa4->close();


$sql_sdg8_ppa4_details = "
SELECT ppa_title, short_decsription, total_cost, fund_source
FROM tb_emp_policy_content WHERE sdg_ID = 8 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg8_ppa4_details .= " AND created_year = ?";
}

$stmt_sdg8_ppa4_details = $conn->prepare($sql_sdg8_ppa4_details);
if (!empty($selectedYear)) {
    $stmt_sdg8_ppa4_details->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa4_details->execute();
$sdg8_ppa4_details_result = $stmt_sdg8_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg8_ppa4_details = [];
if ($sdg8_ppa4_details_result && $sdg8_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg8_ppa4_details_result->fetch_assoc()) {
        $sdg8_ppa4_details[] = [
            'title' => $row['ppa_title'],
            'short_decsription' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg8_ppa4_details->close();

//====================================== 8.2.8 Tracking pay scale for gender equity ==========================

$sql_track_pay_gender = "
SELECT 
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
    WHERE sdg_ID = 8 AND $campusCondition";

    if (! empty($selectedYear)) {
        $sql_track_pay_gender .= " AND created_year = ?";
    }

$sql_track_pay_gender .= "
    GROUP BY campus, created_year
) AS campus_aggregated
";

    $stmt_track_pay_gender = $conn->prepare($sql_track_pay_gender);
    if (! empty($selectedYear)) {
        $stmt_track_pay_gender->bind_param("i", $selectedYear);
    }
    $stmt_track_pay_gender->execute();
    $result_track_pay_gender = $stmt_track_pay_gender->get_result();

    $male_grade1 = $female_grade1 =  $total_grade1 = $male_grade2 =
    $female_grade2 = $total_grade2 = $male_grade3 = $female_grade3 = 
    $total_grade3 = $male_grade4 = $female_grade4 = $total_grade4 =  
    $male_grade5 = $female_grade5 = $total_grade5 = $male_grade6 = 
    $female_grade6 = $total_grade6 = $male_grade7 = $female_grade7 = 
    $total_grade7 = $male_grade8 =  $female_grade8 = $total_grade8 =
    $male_grade9 = $female_grade9 = $total_grade9 = $male_grade10 = 
    $female_grade10 = $total_grade10 = $male_grade11 = $female_grade11 =  
    $total_grade11 = $male_grade12 = $female_grade12 = $total_grade12 = 
    $male_grade13 = $female_grade13 = $total_grade13 = $male_grade14 = 
    $female_grade14 = $total_grade14 =  $male_grade15 = $female_grade15 = 
    $total_grade15 = $male_grade16 =  $female_grade16 = $total_grade16 = 
    $male_grade17 = $female_grade17 = $total_grade17 = $male_grade18 =  
    $female_grade18 = $total_grade18 = $male_grade19 = $female_grade19 = 
    $total_grade19 = $male_grade20 = $female_grade20 = $total_grade20 = 
    $male_grade21 = $female_grade21 =  $total_grade21 = $male_grade22 =
    $female_grade22 = $total_grade22 = $male_grade23 = $female_grade23 = 
    $total_grade23 = $male_grade24 = $female_grade24 = $total_grade24 =  
    $male_grade25 = $female_grade25 = $total_grade25 = $male_grade26 = 
    $female_grade26 = $total_grade26 = $male_grade27 = $female_grade27 = 
    $total_grade27 = $male_grade28 =  $female_grade28 = $total_grade28 =
    $male_grade29 = $female_grade29 = $total_grade29 = $male_grade30 = 
    $female_grade30 = $total_grade30 = $male_grade31 = $female_grade31 =  
    $total_grade31 = $male_grade32 = $female_grade32 = $total_grade32 = 
    $male_grade33 = $female_grade33 = $total_grade33 = 0;

    if ($result_track_pay_gender && $result_track_pay_gender->num_rows > 0) {
        $countRow = $result_track_pay_gender->fetch_assoc();
        $male_grade1 = $countRow['male_grade1'] ?? 0;
        $female_grade1 = $countRow['female_grade1'] ?? 0;
        $total_grade1 = $countRow['total_grade1'] ?? 0;
        $male_grade2 = $countRow['male_grade2'] ?? 0;
        $female_grade2 = $countRow['female_grade2'] ?? 0;
        $total_grade2 = $countRow['total_grade2'] ?? 0;
        $male_grade3 = $countRow['male_grade3'] ?? 0;
        $female_grade3 = $countRow['female_grade3'] ?? 0;
        $total_grade3 = $countRow['total_grade3'] ?? 0;
        $male_grade4 = $countRow['male_grade4'] ?? 0;
        $female_grade4 = $countRow['female_grade4'] ?? 0;
        $total_grade4 = $countRow['total_grade4'] ?? 0;
        $male_grade5 = $countRow['male_grade5'] ?? 0;
        $female_grade5 = $countRow['female_grade5'] ?? 0;
        $total_grade5 = $countRow['total_grade5'] ?? 0;
        $male_grade6 = $countRow['male_grade6'] ?? 0;
        $female_grade6 = $countRow['female_grade6'] ?? 0;
        $total_grade6 = $countRow['total_grade6'] ?? 0;
        $male_grade7 = $countRow['male_grade7'] ?? 0;
        $female_grade7 = $countRow['female_grade7'] ?? 0;
        $total_grade7 = $countRow['total_grade7'] ?? 0;
        $male_grade8 = $countRow['male_grade8'] ?? 0;
        $female_grade8 = $countRow['female_grade8'] ?? 0;
        $total_grade8 = $countRow['total_grade8'] ?? 0;
        $male_grade9 = $countRow['male_grade9'] ?? 0;
        $female_grade9 = $countRow['female_grade9'] ?? 0;
        $total_grade9 = $countRow['total_grade9'] ?? 0;
        $male_grade10 = $countRow['male_grade10'] ?? 0;
        $female_grade10 = $countRow['female_grade10'] ?? 0;
        $total_grade10 = $countRow['total_grade10'] ?? 0;
        $male_grade11 = $countRow['male_grade11'] ?? 0;
        $female_grade11 = $countRow['female_grade11'] ?? 0;
        $total_grade11 = $countRow['total_grade11'] ?? 0;
        $male_grade12 = $countRow['male_grade12'] ?? 0;
        $female_grade12 = $countRow['female_grade12'] ?? 0;
        $total_grade12 = $countRow['total_grade12'] ?? 0;
        $male_grade13 = $countRow['male_grade13'] ?? 0;
        $female_grade13 = $countRow['female_grade13'] ?? 0;
        $total_grade13 = $countRow['total_grade13'] ?? 0;
        $male_grade14 = $countRow['male_grade14'] ?? 0;
        $female_grade14 = $countRow['female_grade14'] ?? 0;
        $total_grade14 = $countRow['total_grade14'] ?? 0;
        $male_grade15 = $countRow['male_grade15'] ?? 0;
        $female_grade15 = $countRow['female_grade15'] ?? 0;
        $total_grade15 = $countRow['total_grade15'] ?? 0;
        $male_grade16 = $countRow['male_grade16'] ?? 0;
        $female_grade16 = $countRow['female_grade16'] ?? 0;
        $total_grade16 = $countRow['total_grade16'] ?? 0;
        $male_grade17 = $countRow['male_grade17'] ?? 0;
        $female_grade17 = $countRow['female_grade17'] ?? 0;
        $total_grade17 = $countRow['total_grade17'] ?? 0;
        $male_grade18 = $countRow['male_grade18'] ?? 0;
        $female_grade18 = $countRow['female_grade18'] ?? 0;
        $total_grade18 = $countRow['total_grade18'] ?? 0;
        $male_grade19 = $countRow['male_grade19'] ?? 0;
        $female_grade19 = $countRow['female_grade19'] ?? 0;
        $total_grade19 = $countRow['total_grade19'] ?? 0;
        $male_grade20 = $countRow['male_grade20'] ?? 0;
        $female_grade20 = $countRow['female_grade20'] ?? 0;
        $total_grade20 = $countRow['total_grade20'] ?? 0;
        $male_grade21 = $countRow['male_grade21'] ?? 0;
        $female_grade21 = $countRow['female_grade21'] ?? 0;
        $total_grade21 = $countRow['total_grade21'] ?? 0;
        $male_grade22 = $countRow['male_grade22'] ?? 0;
        $female_grade22 = $countRow['female_grade22'] ?? 0;
        $total_grade22 = $countRow['total_grade22'] ?? 0;
        $male_grade23 = $countRow['male_grade23'] ?? 0;
        $female_grade23 = $countRow['female_grade23'] ?? 0;
        $total_grade23 = $countRow['total_grade23'] ?? 0;
        $male_grade24 = $countRow['male_grade24'] ?? 0;
        $female_grade24 = $countRow['female_grade24'] ?? 0;
        $total_grade24 = $countRow['total_grade24'] ?? 0;
        $male_grade25 = $countRow['male_grade25'] ?? 0;
        $female_grade25 = $countRow['female_grade25'] ?? 0;
        $total_grade25 = $countRow['total_grade25'] ?? 0;
        $male_grade26 = $countRow['male_grade26'] ?? 0;
        $female_grade26 = $countRow['female_grade26'] ?? 0;
        $total_grade26 = $countRow['total_grade26'] ?? 0;
        $male_grade27 = $countRow['male_grade27'] ?? 0;
        $female_grade27 = $countRow['female_grade27'] ?? 0;
        $total_grade27 = $countRow['total_grade27'] ?? 0;
        $male_grade28 = $countRow['male_grade28'] ?? 0;
        $female_grade28 = $countRow['female_grade28'] ?? 0;
        $total_grade28 = $countRow['total_grade28'] ?? 0;
        $male_grade29 = $countRow['male_grade29'] ?? 0;
        $female_grade29 = $countRow['female_grade29'] ?? 0;
        $total_grade29 = $countRow['total_grade29'] ?? 0;
        $male_grade30 = $countRow['male_grade30'] ?? 0;
        $female_grade30 = $countRow['female_grade30'] ?? 0;
        $total_grade30 = $countRow['total_grade30'] ?? 0;
        $male_grade31 = $countRow['male_grade31'] ?? 0;
        $female_grade31 = $countRow['female_grade31'] ?? 0;
        $total_grade31 = $countRow['total_grade31'] ?? 0;
        $male_grade32 = $countRow['male_grade32'] ?? 0;
        $female_grade32 = $countRow['female_grade32'] ?? 0;
        $total_grade32 = $countRow['total_grade32'] ?? 0;
        $male_grade33 = $countRow['male_grade33'] ?? 0;
        $female_grade33 = $countRow['female_grade33'] ?? 0;
        $total_grade33 = $countRow['total_grade33'] ?? 0;

    }
    $stmt_track_pay_gender->close();

//========================================== 8.2.9 Employment practice appeal process ===================    
    
$sql_sdg8_ppa5 = "SELECT SUM(total_emp_appeal) AS total_emp_appeal,
SUM(total_ppa) AS total_ppa5, SUM(total_points) AS ppa5_points
FROM tb_appeal
WHERE sdg_ID = 8 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg8_ppa5 .= " AND created_year = ?";
}

$stmt_sdg8_ppa5 = $conn->prepare($sql_sdg8_ppa5);

if (! empty($selectedYear)) {
$stmt_sdg8_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa5->execute();

$count_sdg8_ppa5 = $stmt_sdg8_ppa5->get_result();

$total_emp_appeal = $total_ppa5 = $ppa5_points = 0;
if ($count_sdg8_ppa5 && $count_sdg8_ppa5->num_rows > 0) {
$countRow = $count_sdg8_ppa5->fetch_assoc();
$total_emp_appeal = $countRow['total_emp_appeal'] ?? 0;
$total_ppa5 = $countRow['total_ppa5'] ?? 0;
$ppa5_points = $countRow['ppa5_points'] ?? 0;
}
$stmt_sdg8_ppa5->close();


$sql_sdg8_ppa5_details = "
SELECT ppa_title, short_decsription, total_cost, fund_source
FROM tb_appeal_content WHERE sdg_ID = 8 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg8_ppa5_details .= " AND created_year = ?";
}

$stmt_sdg8_ppa5_details = $conn->prepare($sql_sdg8_ppa5_details);
if (!empty($selectedYear)) {
    $stmt_sdg8_ppa5_details->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa5_details->execute();
$sdg8_ppa5_details_result = $stmt_sdg8_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg8_ppa5_details = [];
if ($sdg8_ppa5_details_result && $sdg8_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg8_ppa5_details_result->fetch_assoc()) {
        $sdg8_ppa5_details[] = [
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg8_ppa5_details->close();

//===================== Employment Practice Points ===========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 50
        AND sdg_ID = 8 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 50
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 50), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 50
        AND sdg_ID = 8 AND $campusCondition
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

//================================ 8.3.1 Employee population ==================

$male_employee = $female_employee = $total_employee = $male_teach_staffs = 
$female_teach_staffs =  $total_teach_staffs = $male_non_teach_staffs = $female_non_teach_staffs = 
$total_non_teach_staffs = 0;

// Query the tb_employee_population table to get the manually entered/updated data
$sql_employee_population = "SELECT 
    SUM(male_employee) AS male_employee,
    SUM(female_employee) AS female_employee,
    SUM(total_employee) AS total_employee,
    SUM(male_teach_staff) AS male_teach_staff,
    SUM(female_teach_staff) AS female_teach_staff,
    SUM(total_teach_staff) AS total_teach_staff,
    SUM(male_non_teach) AS male_non_teach,
    SUM(female_non_teach) AS female_non_teach,
    SUM(total_non_teach) AS total_non_teach
FROM tb_employee_population WHERE created_year = ? AND $campusCondition";
$stmt_employee_population = $conn->prepare($sql_employee_population);
$stmt_employee_population->bind_param("i", $selectedYear);
$stmt_employee_population->execute();
$result_employee_population = $stmt_employee_population->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_employee_population && $result_employee_population->num_rows > 0) {
    $employee_population_data = $result_employee_population->fetch_assoc();
    

    // Override the values with those from the tb_employee_population table
    $male_employee = $employee_population_data['male_employee'];
    $female_employee = $employee_population_data['female_employee'];
    $total_employee = $employee_population_data['total_employee'];
    $male_teach_staffs = $employee_population_data['male_teach_staff'];
    $female_teach_staffs = $employee_population_data['female_teach_staff'];
    $total_teach_staffs = $employee_population_data['total_teach_staff'];
    $male_non_teach_staffs = $employee_population_data['male_non_teach'];
    $female_non_teach_staffs = $employee_population_data['female_non_teach'];
    $total_non_teach_staffs = $employee_population_data['total_non_teach'];

}

// Close the statement
if (isset($stmt_employee_population)) {
    $stmt_employee_population->close();
}

//============================ 8.3.2 Campus expenditure ==========================

$sql_campus_expenditure = "
    SELECT 
        SUM(campus_approved_budget) AS approved_budget, 
        SUM(campus_total_expenditure) AS total_expenditure, 
        SUM(campus_personnel_services) AS personnel_services,
        SUM(campus_mooe) AS mooe, 
        SUM(campus_capital_expenditure) AS capital_expenditure
    FROM (
        SELECT 
            MAX(approved_budget) AS campus_approved_budget,
            MAX(total_expenditure) AS campus_total_expenditure,
            MAX(personnel_services) AS campus_personnel_services,
            MAX(mooe) AS campus_mooe,
            MAX(capital_expenditure) AS campus_capital_expenditure
        FROM tb_campus_expenditure 
        WHERE sdg_ID = 8 AND $campusCondition";
    
        if (! empty($selectedYear)) {
            $sql_campus_expenditure .= " AND created_year = ?";
        }

        $sql_campus_expenditure .= "
        GROUP BY campus, created_year
    ) AS campus_aggregated
    ";
    
        $stmt_campus_expenditure = $conn->prepare($sql_campus_expenditure);
        if (! empty($selectedYear)) {
            $stmt_campus_expenditure->bind_param("i", $selectedYear);
        }
        $stmt_campus_expenditure->execute();
        $result_campus_expenditure = $stmt_campus_expenditure->get_result();
    
        $approved_budget = $total_expenditure = $personnel_services =
        $mooe = $capital_expenditure = 0;
    
        if ($result_campus_expenditure && $result_campus_expenditure->num_rows > 0) {
            $countRow = $result_campus_expenditure->fetch_assoc();
            $approved_budget = $countRow['approved_budget'] ?? 0;
            $total_expenditure = $countRow['total_expenditure'] ?? 0;
            $personnel_services = $countRow['personnel_services'] ?? 0;
            $mooe = $countRow['mooe'] ?? 0;
            $capital_expenditure = $countRow['capital_expenditure'] ?? 0;
 
    
        }
        $stmt_campus_expenditure->close();
        
//============================ 8.3.3 Campus expenditure per employee ==========================

$sql_expenditure_employee = "
SELECT 
    SUM(campus_expenditure_monthly_agg) AS campus_expenditure_monthly,
    SUM(campus_expenditure_annually_agg) AS campus_expenditure_annually
FROM (
    SELECT 
        MAX(campus_expenditure_monthly) AS campus_expenditure_monthly_agg,
        MAX(campus_expenditure_annually) AS campus_expenditure_annually_agg
    FROM tb_campus_expenditure_employee 
    WHERE sdg_ID = 8 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_expenditure_employee .= " AND created_year = ?";
}

$sql_expenditure_employee .= "
    GROUP BY campus, created_year
) AS campus_aggregated
";

$stmt_expenditure_employee = $conn->prepare($sql_expenditure_employee);

if (! empty($selectedYear)) {
$stmt_expenditure_employee->bind_param("i", $selectedYear);
}
$stmt_expenditure_employee->execute();

$count_expenditure_employee  = $stmt_expenditure_employee->get_result();

$campus_expenditure_monthly = $campus_expenditure_annually = 0;
if ($count_expenditure_employee && $count_expenditure_employee->num_rows > 0) {
$countRow  = $count_expenditure_employee->fetch_assoc();
$campus_expenditure_monthly = $countRow['campus_expenditure_monthly'] ?? 0;
$campus_expenditure_annually = $countRow['campus_expenditure_annually'] ?? 0;
}
$stmt_expenditure_employee->close();


//=============================== 8.4.1 Proportion of OJT students =========================

$sql_ojt_incampus = "SELECT 
    SUM(male_ojts_inside_campus) AS male_ojts_inside_campus,
    SUM(female_ojts_inside_campus) AS female_ojts_inside_campus,
    SUM(ojts_inside_campus) AS ojts_inside_campus,
    SUM(male_ojts_outside_orgs) AS male_ojts_outside_orgs,
    SUM(female_ojts_outside_orgs) AS female_ojts_outside_orgs,
    SUM(ojts_outside_orgs) AS ojts_outside_orgs,
    SUM(male_ojts_both_orgs) AS male_ojts_both_orgs,
    SUM(female_ojts_both_orgs) AS female_ojts_both_orgs,
    SUM(ojts_both_orgs) AS ojts_both_orgs,
    AVG(percentage_with_work_placements) AS percentage_with_work_placements
FROM tb_ojt_incampus WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_ojt_incampus .= " AND created_year = ?";
}

$stmt_ojt_incampus = $conn->prepare($sql_ojt_incampus);

if (!empty($selectedYear)) {
    $stmt_ojt_incampus->bind_param("i", $selectedYear);
}

$stmt_ojt_incampus->execute();
$result_ojt_incampus = $stmt_ojt_incampus->get_result();

$male_ojts_inside_campus = $female_ojts_inside_campus = $ojts_inside_campus = 0;
$male_ojts_outside_orgs = $female_ojts_outside_orgs = $ojts_outside_orgs = 0;
$male_ojts_both_orgs = $female_ojts_both_orgs = $ojts_both_orgs = 0;
$percentage_with_work_placements = 0;

if ($result_ojt_incampus && $row = $result_ojt_incampus->fetch_assoc()) {
    $male_ojts_inside_campus = $row['male_ojts_inside_campus'] ?? 0;
    $female_ojts_inside_campus = $row['female_ojts_inside_campus'] ?? 0;
    $ojts_inside_campus = $row['ojts_inside_campus'] ?? 0;
    $male_ojts_outside_orgs = $row['male_ojts_outside_orgs'] ?? 0;
    $female_ojts_outside_orgs = $row['female_ojts_outside_orgs'] ?? 0;
    $ojts_outside_orgs = $row['ojts_outside_orgs'] ?? 0;
    $male_ojts_both_orgs = $row['male_ojts_both_orgs'] ?? 0;
    $female_ojts_both_orgs = $row['female_ojts_both_orgs'] ?? 0;
    $ojts_both_orgs = $row['ojts_both_orgs'] ?? 0;
    $percentage_with_work_placements = $row['percentage_with_work_placements'] ?? 0;
}

$stmt_ojt_incampus->close();
    
//=========================== 8.5.1 Proportion of employees with secure contracts ============

$sql_portion_employee_secure_contracts = "SELECT 
    SUM(total_perm_emp) AS total_perm_emp,
    SUM(male_perm_emp) AS male_perm_emp,
    SUM(female_perm_emp) AS female_perm_emp,
    SUM(total_temp_emp) AS total_temp_emp,
    SUM(male_temp_emp) AS male_temp_emp,
    SUM(female_temp_emp) AS female_temp_emp,
    SUM(total_casual_emp) AS total_casual_emp,
    SUM(male_casual_emp) AS male_casual_emp,
    SUM(female_casual_emp) AS female_casual_emp,
    SUM(total_job_emp) AS total_job_emp,
    SUM(male_job_emp) AS male_job_emp,
    SUM(female_job_emp) AS female_job_emp,
    SUM(total_contr_emp) AS total_contr_emp,
    SUM(male_contr_emp) AS male_contr_emp,
    SUM(female_contr_emp) AS female_contr_emp,
    SUM(total_non_perm) AS total_non_perm,
    SUM(male_non_perm) AS male_non_perm,
    SUM(female_non_perm) AS female_non_perm,
    AVG(percent_non_perm) AS percent_non_perm,
    SUM(total_teach_staff) AS total_teach_staff,
    SUM(male_teach_staff) AS male_teach_staff,
    SUM(female_teach_staff) AS female_teach_staff,
    AVG(percent_teach_staff) AS percent_teach_staff,
    SUM(total_non_teach) AS total_non_teach,
    SUM(male_non_teach) AS male_non_teach,
    SUM(female_non_teach) AS female_non_teach,
    AVG(percent_non_teach) AS percent_non_teach
FROM tb_portion_employee_secure_contracts 
WHERE sdg_ID = 8 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_portion_employee_secure_contracts .= " AND created_year = ?";
}

$stmt_portion_employee_secure_contracts = $conn->prepare($sql_portion_employee_secure_contracts);

if (!empty($selectedYear)) {
    $stmt_portion_employee_secure_contracts->bind_param("i", $selectedYear);
}

$stmt_portion_employee_secure_contracts->execute();
$result_portion_employee_secure_contracts = $stmt_portion_employee_secure_contracts->get_result();

$total_permanent_emp = $male_permanent_emp = $female_permanent_emp = 0;
$total_temporary_emp = $male_temporary_emp = $female_temporary_emp = 0;
$total_casual_emp = $male_casual_emp = $female_casual_emp = 0;
$total_job_order_emp = $male_job_order_emp = $female_job_order_emp = $total_contract_service_emp = 0;
$male_contract_service_emp = $female_contract_service_emp = $total_non_perm = 0;
$male_non_perm = $female_non_perm = 0 ;
$percent_non_perm = $total_teach_staff = $male_teach_staff = 0;
$female_teach_staff = $percent_teach_staff = $total_non_teach = 0;
$male_non_teach = $female_non_teach =  $percent_non_teach = 0;

if ($result_portion_employee_secure_contracts && $row = $result_portion_employee_secure_contracts->fetch_assoc()) {
    $total_permanent_emp = $row['total_perm_emp'] ?? 0;
    $male_permanent_emp = $row['male_perm_emp'] ?? 0;
    $female_permanent_emp = $row['female_perm_emp'] ?? 0;
    $total_temporary_emp = $row['total_temp_emp'] ?? 0;
    $male_temporary_emp = $row['male_temp_emp'] ?? 0;
    $female_temporary_emp = $row['female_temp_emp'] ?? 0;
    $total_casual_emp = $row['total_casual_emp'] ?? 0;
    $male_casual_emp = $row['male_casual_emp'] ?? 0;
    $female_casual_emp = $row['female_casual_emp'] ?? 0;
    $total_job_order_emp = $row['total_job_emp'] ?? 0;
    $male_job_order_emp = $row['male_job_emp'] ?? 0;
    $female_job_order_emp = $row['female_job_emp'] ?? 0;
    $total_contract_service_emp = $row['total_contr_emp'] ?? 0;
    $male_contract_service_emp = $row['male_contr_emp'] ?? 0;
    $female_contract_service_emp = $row['female_contr_emp'] ?? 0;
    $total_non_perm = $row['total_non_perm'] ?? 0;
    $male_non_perm = $row['male_non_perm'] ?? 0;
    $female_non_perm = $row['female_non_perm'] ?? 0;
    
    $percent_non_perm = $row['percent_non_perm'] ?? 0;
    $total_teach_staff = $row['total_teach_staff'] ?? 0;
    $male_teach_staff = $row['male_teach_staff'] ?? 0;
    $female_teach_staff = $row['female_teach_staff'] ?? 0;
    $percent_teach_staff = $row['percent_teach_staff'] ?? 0;
    $total_non_teach = $row['total_non_teach'] ?? 0;
    $male_non_teach = $row['male_non_teach'] ?? 0;
    $female_non_teach = $row['female_non_teach'] ?? 0;
    $percent_non_teach = $row['percent_non_teach'] ?? 0;
    
}

$stmt_portion_employee_secure_contracts->close();

//=======================  8.6.1 Community employment ==========================
$sql_sdg8_ppa6 = "
SELECT SUM(total_extension_ppas_community_employment) AS total_extension_ppas_community_employment,
SUM(total_points) AS ppa6_points
FROM tb_ppa_contents WHERE subindicator_no = '8.6.1' AND sdg_ID = 8 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg8_ppa6 .= " AND created_year = ?";
}

$stmt_sdg8_ppa6 = $conn->prepare($sql_sdg8_ppa6);

if (! empty($selectedYear)) {
$stmt_sdg8_ppa6->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa6->execute();

$count_sdg8_ppa6  = $stmt_sdg8_ppa6->get_result();

$total_extension_ppas_community_employment = $ppa6_points = 0;
if ($count_sdg8_ppa6 && $count_sdg8_ppa6->num_rows > 0) {
$countRow  = $count_sdg8_ppa6->fetch_assoc();
$total_extension_ppas_community_employment = $countRow['total_extension_ppas_community_employment'] ?? 0;
$ppa6_points = $countRow['ppa6_points'] ?? 0;
}
$stmt_sdg8_ppa6->close();

// Count actual PPA entries from content table
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - count per campus/year then sum
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_ppa6_count = "
    SELECT SUM(campus_ppa_count) AS total_ppa_count
    FROM (
        SELECT COUNT(*) AS campus_ppa_count
        FROM tb_ppa_details 
        WHERE subindicator_no = '8.6.1' AND $campusCondition$yearCondition
        GROUP BY campus, created_year
    ) AS campus_counts
    ";
} else {
    // Single campus view - direct count
    $sql_ppa6_count = "SELECT COUNT(*) AS total_ppa_count 
                      FROM tb_ppa_details 
                      WHERE subindicator_no = '8.6.1' AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_ppa6_count .= " AND created_year = ?";
    }
}

$stmt_ppa6_count = $conn->prepare($sql_ppa6_count);
if (!empty($selectedYear)) {
    $stmt_ppa6_count->bind_param("i", $selectedYear);
}
$stmt_ppa6_count->execute();
$result_ppa6_count = $stmt_ppa6_count->get_result();
$total_ppa6 = 0;
if ($result_ppa6_count && $result_ppa6_count->num_rows > 0) {
    $countRow = $result_ppa6_count->fetch_assoc();
    $total_ppa6 = $countRow['total_ppa_count'] ?? 0;
}
$stmt_ppa6_count->close();

$sql_sdg8_ppa6_details = "
SELECT title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '8.6.1' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg8_ppa6_details .= " AND created_year = ?";
}

$stmt_sdg8_ppa6_details = $conn->prepare($sql_sdg8_ppa6_details);
if (!empty($selectedYear)) {
    $stmt_sdg8_ppa6_details->bind_param("i", $selectedYear);
}
$stmt_sdg8_ppa6_details->execute();
$sdg8_ppa6_details_result = $stmt_sdg8_ppa6_details->get_result();

// Initialize an array to hold research details
$sdg8_ppa6_details = [];
if ($sdg8_ppa6_details_result && $sdg8_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg8_ppa6_details_result->fetch_assoc()) {
        $sdg8_ppa6_details[] = [
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg8_ppa6_details->close();

//================================== 8.6 points ======================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 54
        AND sdg_ID = 8 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 50
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 50), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 54
        AND sdg_ID = 8 AND $campusCondition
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