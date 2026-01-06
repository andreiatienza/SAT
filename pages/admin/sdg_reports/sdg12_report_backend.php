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

$sqlCountConsumption = "SELECT
        SUM(research_on_responsible_consumption) AS total_research_on_consumption,
        LEAST(total_points, 25) AS total_research_points
    FROM tb_research_content
    WHERE sdg_ID = 12 AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlCountConsumption .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountConsumption);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultConsumption = $stmt->get_result();

$total_research_on_consumption = $total_research_points = 0;
if ($countResultConsumption && $countResultConsumption->num_rows > 0) {
    $countRow = $countResultConsumption->fetch_assoc();
    $total_research_on_consumption = $countRow['total_research_on_consumption'] ?? 0;
    $total_research_points = $countRow['total_research_points'] ?? 0;
}
$stmt->close();
//=====================research content
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg12_research = "SELECT rc.research_on_responsible_consumption,
    rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 12 AND $researchCampusCondition";

if (!empty($selectedYear)) {
    $sql_sdg12_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg12_research = [];
if ($sdg12_research_result && $sdg12_research_result->num_rows > 0) {
    while ($row = $sdg12_research_result->fetch_assoc()) {
        $sdg12_research[] = [
            'id' => $row['research_id'],
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//=============================== 12.1 total points ==========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_first_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 72
        AND sdg_ID = 12 AND $campusCondition
    ";
} else {
    $sql_first_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 72
        AND sdg_ID = 12 AND $campusCondition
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

//==============================  12.2.1 Ethical sourcing policy======================================= 
// Avoid duplication: aggregate per campus/year first for group views
$is_group_campus_ppa1 = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa1) {
    $sql_sdg12_ppa1 = "SELECT 
                            SUM(t.total_sources) AS total_sources,
                            SUM(t.total_ppas) AS total_ppas,
                            SUM(t.total_points) AS total_points_ppa1
                        FROM (
                            SELECT campus, created_year,
                                   MAX(total_source) AS total_sources,
                                   MAX(total_ppas) AS total_ppas,
                                   MAX(total_points) AS total_points
                            FROM tb_ethical_source
                            WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_sdg12_ppa1 .= " AND created_year = ?";
    }
    $sql_sdg12_ppa1 .= " GROUP BY campus, created_year
                        ) t";
    $stmt = $conn->prepare($sql_sdg12_ppa1);
    if (!empty($selectedYear)) {
        $stmt->bind_param("i", $selectedYear);
    }
    $stmt->execute();
    $count_sdg12_ppa1 = $stmt->get_result();
} else {
    $sql_sdg12_ppa1 = "SELECT 
                            COALESCE(MAX(total_source),0) AS total_sources,
                            COALESCE(MAX(total_ppas),0) AS total_ppas,
                            COALESCE(MAX(total_points),0) AS total_points_ppa1 
                        FROM tb_ethical_source WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_sdg12_ppa1 .= " AND created_year = ?";
    }
    $stmt = $conn->prepare($sql_sdg12_ppa1);
    if (!empty($selectedYear)) {
        $stmt->bind_param("i", $selectedYear);
    }
    $stmt->execute();
    $count_sdg12_ppa1 = $stmt->get_result();
}

$total_sources = $total_ppas = $total_points_ppa1 = 0;
if ($count_sdg12_ppa1 && $count_sdg12_ppa1->num_rows > 0) {
    $countRow = $count_sdg12_ppa1->fetch_assoc();
    $total_sources = $countRow['total_sources'] ?? 0;
    $total_ppas = $countRow['total_ppas'] ?? 0;
    $total_points_ppa1 = $countRow['total_points_ppa1'] ?? 0;
}
$stmt->close();

// Recompute 12.2.1 PPAs implemented from content rows
if ($is_group_campus_ppa1) {
    $sql_cnt_ppa1 = "SELECT SUM(cnt) AS total_ppas
                     FROM (
                        SELECT campus, created_year, COUNT(*) AS cnt
                        FROM tb_ethical_src_content
                        WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_cnt_ppa1 .= " AND created_year = ?";
    }
    $sql_cnt_ppa1 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_cnt_ppa1);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
} else {
    $sql_cnt_ppa1 = "SELECT COUNT(*) AS total_ppas FROM tb_ethical_src_content WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa1 .= " AND created_year = ?"; }
    $stmt = $conn->prepare($sql_cnt_ppa1);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
}


//===================== ppa1 contents ==================

$sql_sdg12_ppa1_details = "
SELECT ethical_content_id, title_ppa, short_description, total_cost, fund_source
FROM tb_ethical_src_content  WHERE sdg_ID = 12 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa1_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa1_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_ppa1_details_result = $stmt->get_result();

// Initialize an array to hold PPA details
$sdg12_ppa1_details = [];
if ($sdg12_ppa1_details_result && $sdg12_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg12_ppa1_details_result->fetch_assoc()) {
        $sdg12_ppa1_details[] = [
            'id' => $row['ethical_content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//==============================  12.2.2 Policy waste disposal -hazardous materials======================================= 
// Avoid duplication for 12.2.2 totals: aggregate per campus/year first for group views
$is_group_campus_ppa2_totals = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa2_totals) {
    $sql_sdg12_ppa2 = "SELECT 
                            SUM(t.total_policies_ppa2) AS total_policies_ppa2,
                            SUM(t.total_ppas_ppa2) AS total_ppas_ppa2,
                            SUM(t.total_points_ppa2) AS total_points_ppa2
                        FROM (
                            SELECT campus, created_year,
                                   MAX(total_policy) AS total_policies_ppa2,
                                   MAX(total_ppa) AS total_ppas_ppa2,
                                   MAX(total_points) AS total_points_ppa2
                            FROM tb_hazardous_policy
                            WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_sdg12_ppa2 .= " AND created_year = ?";
    }
    $sql_sdg12_ppa2 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_sdg12_ppa2);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $count_sdg12_ppa2 = $stmt->get_result();
} else {
    $sql_sdg12_ppa2 = "SELECT 
                            COALESCE(MAX(total_policy),0) AS total_policies_ppa2,
                            COALESCE(MAX(total_ppa),0) AS total_ppas_ppa2,
                            COALESCE(MAX(total_points),0) AS total_points_ppa2 
                        FROM tb_hazardous_policy WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_sdg12_ppa2 .= " AND created_year = ?"; }
    $stmt = $conn->prepare($sql_sdg12_ppa2);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $count_sdg12_ppa2 = $stmt->get_result();
}

$total_policies_ppa2 = $total_ppas_ppa2 = $total_points_ppa2 = 0;
if ($count_sdg12_ppa2 && $count_sdg12_ppa2->num_rows > 0) {
    $countRow = $count_sdg12_ppa2->fetch_assoc();
    $total_policies_ppa2 = $countRow['total_policies_ppa2'] ?? 0;
    $total_ppas_ppa2 = $countRow['total_ppas_ppa2'] ?? 0;
    $total_points_ppa2 = $countRow['total_points_ppa2'] ?? 0;
}
$stmt->close();

// Recompute 12.2.2 PPAs implemented from content rows
$is_group_campus_ppa2 = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa2) {
    $sql_cnt_ppa2 = "SELECT SUM(cnt) AS total_ppas
                     FROM (
                        SELECT campus, created_year, COUNT(*) AS cnt
                        FROM tb_hazardous_policy_content
                        WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa2 .= " AND created_year = ?"; }
    $sql_cnt_ppa2 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_cnt_ppa2);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa2 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
} else {
    $sql_cnt_ppa2 = "SELECT COUNT(*) AS total_ppas FROM tb_hazardous_policy_content WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa2 .= " AND created_year = ?"; }
    $stmt = $conn->prepare($sql_cnt_ppa2);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa2 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
}

//===================== PPA2 Contents ==================

$sql_sdg12_ppa2_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_hazardous_policy_content WHERE sdg_ID = 12 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa2_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa2_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_ppa2_details_result = $stmt->get_result();

// Initialize an array to hold PPA2 details
$sdg12_ppa2_details = [];
if ($sdg12_ppa2_details_result && $sdg12_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg12_ppa2_details_result->fetch_assoc()) {
        $sdg12_ppa2_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//==============================  12.2.3 Policy waste disposal -landfill policy ======================================= 
// Avoid duplication for 12.2.3 totals: aggregate per campus/year first for group views
$is_group_campus_ppa3_totals = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa3_totals) {
    $sql_sdg12_ppa3 = "SELECT 
                            SUM(t.total_policies_ppa3) AS total_policies_ppa3,
                            SUM(t.total_ppas_ppa3) AS total_ppas_ppa3,
                            SUM(t.total_points_ppa3) AS total_points_ppa3
                        FROM (
                            SELECT campus, created_year,
                                   MAX(total_policy) AS total_policies_ppa3,
                                   MAX(total_ppa) AS total_ppas_ppa3,
                                   MAX(total_points) AS total_points_ppa3
                            FROM tb_landfill_policy
                            WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_sdg12_ppa3 .= " AND created_year = ?"; }
    $sql_sdg12_ppa3 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_sdg12_ppa3);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $count_sdg12_ppa3 = $stmt->get_result();
} else {
    $sql_sdg12_ppa3 = "SELECT 
                            COALESCE(MAX(total_policy),0) AS total_policies_ppa3,
                            COALESCE(MAX(total_ppa),0) AS total_ppas_ppa3,
                            COALESCE(MAX(total_points),0) AS total_points_ppa3 
                        FROM tb_landfill_policy WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_sdg12_ppa3 .= " AND created_year = ?"; }
    $stmt = $conn->prepare($sql_sdg12_ppa3);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $count_sdg12_ppa3 = $stmt->get_result();
}

$total_policies_ppa3 = $total_ppas_ppa3 = $total_points_ppa3 = 0;
if ($count_sdg12_ppa3 && $count_sdg12_ppa3->num_rows > 0) {
    $countRow = $count_sdg12_ppa3->fetch_assoc();
    $total_policies_ppa3 = $countRow['total_policies_ppa3'] ?? 0;
    $total_ppas_ppa3 = $countRow['total_ppas_ppa3'] ?? 0;
    $total_points_ppa3 = $countRow['total_points_ppa3'] ?? 0;
}
$stmt->close();

// Recompute 12.2.3 PPAs implemented from content rows
$is_group_campus_ppa3 = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa3) {
    $sql_cnt_ppa3 = "SELECT SUM(cnt) AS total_ppas
                     FROM (
                        SELECT campus, created_year, COUNT(*) AS cnt
                        FROM tb_landfill_policy_content
                        WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa3 .= " AND created_year = ?"; }
    $sql_cnt_ppa3 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_cnt_ppa3);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa3 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
} else {
    $sql_cnt_ppa3 = "SELECT COUNT(*) AS total_ppas FROM tb_landfill_policy_content WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa3 .= " AND created_year = ?"; }
    $stmt = $conn->prepare($sql_cnt_ppa3);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa3 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
}

//===================== PPA3 Contents ==================

$sql_sdg12_ppa3_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_landfill_policy_content WHERE sdg_ID = 12 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa3_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa3_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_ppa3_details_result = $stmt->get_result();

// Initialize an array to hold PPA3 details
$sdg12_ppa3_details = [];
if ($sdg12_ppa3_details_result && $sdg12_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg12_ppa3_details_result->fetch_assoc()) {
        $sdg12_ppa3_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==============================  12.2.4 Policy on Minimizing Plastic Use ======================================= 
$sql_sdg12_ppa4 = "SELECT 
                        SUM(total_use) AS total_use_ppa4,
                        SUM(total_ppa) AS total_ppas_ppa4,
                        SUM(total_points) AS total_points_ppa4 
                    FROM tb_min_plastics WHERE sdg_ID = 12 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa4 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa4);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg12_ppa4 = $stmt->get_result();

$total_use_ppa4 = $total_ppas_ppa4 = $total_points_ppa4 = 0;
if ($count_sdg12_ppa4 && $count_sdg12_ppa4->num_rows > 0) {
    $countRow = $count_sdg12_ppa4->fetch_assoc();
    $total_use_ppa4 = $countRow['total_use_ppa4'] ?? 0;
    $total_ppas_ppa4 = $countRow['total_ppas_ppa4'] ?? 0;
    $total_points_ppa4 = $countRow['total_points_ppa4'] ?? 0;
}
$stmt->close();

// Recompute 12.2.4 PPAs implemented from content rows
$is_group_campus_ppa4 = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa4) {
    $sql_cnt_ppa4 = "SELECT SUM(cnt) AS total_ppas
                     FROM (
                        SELECT campus, created_year, COUNT(*) AS cnt
                        FROM tb_min_plastics_content
                        WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa4 .= " AND created_year = ?"; }
    $sql_cnt_ppa4 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_cnt_ppa4);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa4 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
} else {
    $sql_cnt_ppa4 = "SELECT COUNT(*) AS total_ppas FROM tb_min_plastics_content WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa4 .= " AND created_year = ?"; }
    $stmt = $conn->prepare($sql_cnt_ppa4);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa4 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
}

//===================== PPA4 Contents ==================

$sql_sdg12_ppa4_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_min_plastics_content WHERE sdg_ID = 12 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa4_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa4_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_ppa4_details_result = $stmt->get_result();

// Initialize an array to hold PPA4 details
$sdg12_ppa4_details = [];
if ($sdg12_ppa4_details_result && $sdg12_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg12_ppa4_details_result->fetch_assoc()) {
        $sdg12_ppa4_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==============================  12.2.5 Policy on Minimizing Disposable Use ======================================= 
$sql_sdg12_ppa5 = "SELECT 
                        SUM(total_policy) AS total_policies_ppa5,
                        SUM(total_ppa) AS total_ppas_ppa5,
                        SUM(total_points) AS total_points_ppa5 
                    FROM tb_min_disposables WHERE sdg_ID = 12 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa5 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa5);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg12_ppa5 = $stmt->get_result();

$total_policies_ppa5 = $total_ppas_ppa5 = $total_points_ppa5 = 0;
if ($count_sdg12_ppa5 && $count_sdg12_ppa5->num_rows > 0) {
    $countRow = $count_sdg12_ppa5->fetch_assoc();
    $total_policies_ppa5 = $countRow['total_policies_ppa5'] ?? 0;
    $total_ppas_ppa5 = $countRow['total_ppas_ppa5'] ?? 0;
    $total_points_ppa5 = $countRow['total_points_ppa5'] ?? 0;
}
$stmt->close();

// Recompute 12.2.5 PPAs implemented from content rows
$is_group_campus_ppa5 = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa5) {
    $sql_cnt_ppa5 = "SELECT SUM(cnt) AS total_ppas
                     FROM (
                        SELECT campus, created_year, COUNT(*) AS cnt
                        FROM tb_min_disposables_content
                        WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa5 .= " AND created_year = ?"; }
    $sql_cnt_ppa5 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_cnt_ppa5);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa5 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
} else {
    $sql_cnt_ppa5 = "SELECT COUNT(*) AS total_ppas FROM tb_min_disposables_content WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa5 .= " AND created_year = ?"; }
    $stmt = $conn->prepare($sql_cnt_ppa5);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa5 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
}

//===================== PPA5 Contents ==================

$sql_sdg12_ppa5_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_min_disposables_content WHERE sdg_ID = 12 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa5_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa5_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_ppa5_details_result = $stmt->get_result();

// Initialize an array to hold PPA5 details
$sdg12_ppa5_details = [];
if ($sdg12_ppa5_details_result && $sdg12_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg12_ppa5_details_result->fetch_assoc()) {
        $sdg12_ppa5_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//==============================  12.2.6 Policy on Service-Related Sustainability ======================================= 
// Avoid double/triple counting for campus groups by aggregating per campus/year first
$is_group_campus_ppa6 = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa6) {
    $sql_sdg12_ppa6 = "SELECT 
                            SUM(t.total_disposable_ppa6) AS total_disposable_ppa6,
                            SUM(t.total_policies_ppa6) AS total_policies_ppa6,
                            SUM(t.total_points_ppa6) AS total_points_ppa6
                        FROM (
                            SELECT campus, created_year,
                                   MAX(disposable) AS total_disposable_ppa6,
                                   MAX(total_policy) AS total_policies_ppa6,
                                   MAX(total_points) AS total_points_ppa6
                            FROM tb_service_policies
                            WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_sdg12_ppa6 .= " AND created_year = ?";
    }
    $sql_sdg12_ppa6 .= " GROUP BY campus, created_year
                        ) t";
    $stmt = $conn->prepare($sql_sdg12_ppa6);
    if (!empty($selectedYear)) {
        $stmt->bind_param("i", $selectedYear);
    }
    $stmt->execute();
    $count_sdg12_ppa6 = $stmt->get_result();
} else {
    // For a single campus, take the latest/unique row values rather than summing duplicates
    $sql_sdg12_ppa6 = "SELECT 
                            COALESCE(MAX(disposable), 0) AS total_disposable_ppa6,
                            COALESCE(MAX(total_policy), 0) AS total_policies_ppa6,
                            COALESCE(MAX(total_points), 0) AS total_points_ppa6 
                        FROM tb_service_policies WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_sdg12_ppa6 .= " AND created_year = ?";
    }
    $stmt = $conn->prepare($sql_sdg12_ppa6);
    if (!empty($selectedYear)) {
        $stmt->bind_param("i", $selectedYear);
    }
    $stmt->execute();
    $count_sdg12_ppa6 = $stmt->get_result();
}

$total_disposable_ppa6 = $total_policies_ppa6 = $total_points_ppa6 = 0;
if ($count_sdg12_ppa6 && $count_sdg12_ppa6->num_rows > 0) {
    $countRow = $count_sdg12_ppa6->fetch_assoc();
    $total_disposable_ppa6 = $countRow['total_disposable_ppa6'] ?? 0;
    $total_policies_ppa6 = $countRow['total_policies_ppa6'] ?? 0;
    $total_points_ppa6 = $countRow['total_points_ppa6'] ?? 0;
}
$stmt->close();

// Recompute "Total number of PPAs implemented" from content rows to avoid duplication
if ($is_group_campus_ppa6) {
    $sql_cnt_ppa6 = "SELECT SUM(cnt) AS total_ppas
                     FROM (
                        SELECT campus, created_year, COUNT(*) AS cnt
                        FROM tb_service_policies_content
                        WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_cnt_ppa6 .= " AND created_year = ?";
    }
    $sql_cnt_ppa6 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_cnt_ppa6);
    if (!empty($selectedYear)) {
        $stmt->bind_param("i", $selectedYear);
    }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) {
        $row_cnt = $res_cnt->fetch_assoc();
        $total_policies_ppa6 = (int)($row_cnt['total_ppas'] ?? 0);
    }
    $stmt->close();
} else {
    $sql_cnt_ppa6 = "SELECT COUNT(*) AS total_ppas
                     FROM tb_service_policies_content
                     WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) {
        $sql_cnt_ppa6 .= " AND created_year = ?";
    }
    $stmt = $conn->prepare($sql_cnt_ppa6);
    if (!empty($selectedYear)) {
        $stmt->bind_param("i", $selectedYear);
    }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) {
        $row_cnt = $res_cnt->fetch_assoc();
        $total_policies_ppa6 = (int)($row_cnt['total_ppas'] ?? 0);
    }
    $stmt->close();
}

//===================== PPA6 Contents ==================

$sql_sdg12_ppa6_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_service_policies_content WHERE sdg_ID = 12 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa6_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa6_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_ppa6_details_result = $stmt->get_result();

// Initialize an array to hold PPA6 details
$sdg12_ppa6_details = [];
if ($sdg12_ppa6_details_result && $sdg12_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg12_ppa6_details_result->fetch_assoc()) {
        $sdg12_ppa6_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==============================  12.2.7 Policy on Supplier Sustainability ======================================= 
$sql_sdg12_ppa7 = "SELECT 
                        SUM(total_policy) AS total_policies_ppa7,
                        SUM(total_ppa) AS total_ppas_ppa7,
                        SUM(total_points) AS total_points_ppa7 
                    FROM tb_supplier_policies WHERE sdg_ID = 12 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa7 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa7);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg12_ppa7 = $stmt->get_result();

$total_policies_ppa7 = $total_ppas_ppa7 = $total_points_ppa7 = 0;
if ($count_sdg12_ppa7 && $count_sdg12_ppa7->num_rows > 0) {
    $countRow = $count_sdg12_ppa7->fetch_assoc();
    $total_policies_ppa7 = $countRow['total_policies_ppa7'] ?? 0;
    $total_ppas_ppa7 = $countRow['total_ppas_ppa7'] ?? 0;
    $total_points_ppa7 = $countRow['total_points_ppa7'] ?? 0;
}
$stmt->close();

// Recompute 12.2.7 PPAs implemented from content rows
$is_group_campus_ppa7 = in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES']);
if ($is_group_campus_ppa7) {
    $sql_cnt_ppa7 = "SELECT SUM(cnt) AS total_ppas
                     FROM (
                        SELECT campus, created_year, COUNT(*) AS cnt
                        FROM tb_supplier_policies_content
                        WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa7 .= " AND created_year = ?"; }
    $sql_cnt_ppa7 .= " GROUP BY campus, created_year) t";
    $stmt = $conn->prepare($sql_cnt_ppa7);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa7 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
} else {
    $sql_cnt_ppa7 = "SELECT COUNT(*) AS total_ppas FROM tb_supplier_policies_content WHERE sdg_ID = 12 AND $campusCondition";
    if (!empty($selectedYear)) { $sql_cnt_ppa7 .= " AND created_year = ?"; }
    $stmt = $conn->prepare($sql_cnt_ppa7);
    if (!empty($selectedYear)) { $stmt->bind_param("i", $selectedYear); }
    $stmt->execute();
    $res_cnt = $stmt->get_result();
    if ($res_cnt && $res_cnt->num_rows > 0) { $row_cnt = $res_cnt->fetch_assoc(); $total_ppas_ppa7 = (int)($row_cnt['total_ppas'] ?? 0); }
    $stmt->close();
}

//===================== PPA7 Contents ==================

$sql_sdg12_ppa7_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_supplier_policies_content WHERE sdg_ID = 12 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa7_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa7_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_ppa7_details_result = $stmt->get_result();

// Initialize an array to hold PPA7 details
$sdg12_ppa7_details = [];
if ($sdg12_ppa7_details_result && $sdg12_ppa7_details_result->num_rows > 0) {
    while ($row = $sdg12_ppa7_details_result->fetch_assoc()) {
        $sdg12_ppa7_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//============================================================= 12.2 total points ======================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 73
        AND sdg_ID = 12 AND $campusCondition
    ";
} else {
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 40), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 73
        AND sdg_ID = 12 AND $campusCondition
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




//============================== 12.3.1 Waste tracking ======================================= 
// Determine if we need to calculate average percentages manually for campus groups
$is_campus_group = ($campus === 'PABLO_BORBON_CAMPUSES' || $campus === 'ALANGILAN_CAMPUSES' || $campus === 'CSD');

$sql_campus_waste = "SELECT 
                        SUM(total_campus_waste) AS total_waste,
                        SUM(municipal_solid_waste) AS total_municipal_solid,
                        SUM(biodegradable) AS total_biodegradable,
                        SUM(recyclable) AS total_recyclable,
                        SUM(agricultural_waste) AS total_agricultural,
                        SUM(special_waste) AS total_special,
                        SUM(industrial_waste) AS total_industrial,
                        SUM(residual_waste) AS total_residual,";

if ($is_campus_group) {
    $sql_campus_waste .= "
                        SUM(biodegradable_percentage) AS sum_biodegradable_percentage,
                        SUM(recyclable_percentage) AS sum_recyclable_percentage,
                        SUM(residual_percentage) AS sum_residual_percentage,";
} else {
    $sql_campus_waste .= "
                        AVG(biodegradable_percentage) AS avg_biodegradable_percentage,
                        AVG(recyclable_percentage) AS avg_recyclable_percentage,
                        AVG(residual_percentage) AS avg_residual_percentage,";
}

$sql_campus_waste .= "
                        SUM(total_recycled) AS total_recycled,
                        SUM(jan_recycled) AS jan_recycled,
                        SUM(feb_recycled) AS feb_recycled,
                        SUM(mar_recycled) AS mar_recycled,
                        SUM(apr_recycled) AS apr_recycled,
                        SUM(may_recycled) AS may_recycled,
                        SUM(jun_recycled) AS jun_recycled,
                        SUM(jul_recycled) AS jul_recycled,
                        SUM(aug_recycled) AS aug_recycled,
                        SUM(sep_recycled) AS sep_recycled,
                        SUM(oct_recycled) AS oct_recycled,
                        SUM(nov_recycled) AS nov_recycled,
                        SUM(dec_recycled) AS dec_recycled,
                        SUM(total_landfill) AS total_landfill,
                        SUM(jan_landfill) AS jan_landfill,
                        SUM(feb_landfill) AS feb_landfill,
                        SUM(mar_landfill) AS mar_landfill,
                        SUM(apr_landfill) AS apr_landfill,
                        SUM(may_landfill) AS may_landfill,
                        SUM(jun_landfill) AS jun_landfill,
                        SUM(jul_landfill) AS jul_landfill,
                        SUM(aug_landfill) AS aug_landfill,
                        SUM(sep_landfill) AS sep_landfill,
                        SUM(oct_landfill) AS oct_landfill,
                        SUM(nov_landfill) AS nov_landfill,
                        SUM(dec_landfill) AS dec_landfill,
                        SUM(jan_income) AS jan_income,
                        SUM(feb_income) AS feb_income,
                        SUM(mar_income) AS mar_income,
                        SUM(apr_income) AS apr_income,
                        SUM(may_income) AS may_income,
                        SUM(jun_income) AS jun_income,
                        SUM(jul_income) AS jul_income,
                        SUM(aug_income) AS aug_income,
                        SUM(sep_income) AS sep_income,
                        SUM(oct_income) AS oct_income,
                        SUM(nov_income) AS nov_income,
                        SUM(dec_income) AS dec_income,
                        SUM(total_recyclable_income) AS total_income,";

if ($is_campus_group) {
    $sql_campus_waste .= "
                        SUM(recycled_percentage_total) AS sum_recycled_percentage,
                        SUM(landfill_percentage_total) AS sum_landfill_percentage,
                        COUNT(*) AS campus_count,";
} else {
    $sql_campus_waste .= "
                        AVG(recycled_percentage_total) AS avg_recycled_percentage,
                        AVG(landfill_percentage_total) AS avg_landfill_percentage,";
}

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_campus_waste .= "
                        ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS total_points
                    FROM tb_campus_waste_management WHERE sdg_ID = 12 
                       AND $campusCondition";
} else {
    $sql_campus_waste .= "
                        COALESCE(LEAST(SUM(total_points), 25), 0) AS total_points
                    FROM tb_campus_waste_management WHERE sdg_ID = 12 
                       AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sql_campus_waste .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_campus_waste);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_campus_waste = $stmt->get_result();

// Initialize variables
$total_waste = $total_municipal_solid = $total_biodegradable = $total_recyclable = 0;
$total_agricultural = $total_special = $total_industrial = $total_residual = 0;
$avg_biodegradable_percentage = $avg_recyclable_percentage = $avg_residual_percentage = 0;
$total_recycled = $total_landfill = $total_income = 0;
$avg_recycled_percentage = $avg_landfill_percentage = $waste_total_points = 0;
$jan_recycled = $feb_recycled = $mar_recycled = $apr_recycled = $may_recycled = $jun_recycled = 0;
$jul_recycled = $aug_recycled = $sep_recycled = $oct_recycled = $nov_recycled = $dec_recycled = 0;
$jan_landfill = $feb_landfill = $mar_landfill = $apr_landfill = $may_landfill = $jun_landfill = 0;
$jul_landfill = $aug_landfill = $sep_landfill = $oct_landfill = $nov_landfill = $dec_landfill = 0;
$jan_income = $feb_income = $mar_income = $apr_income = $may_income = $jun_income = 0;
$jul_income = $aug_income = $sep_income = $oct_income = $nov_income = $dec_income = 0;

if ($count_campus_waste && $count_campus_waste->num_rows > 0) {
    $countRow = $count_campus_waste->fetch_assoc();
    $total_waste = $countRow['total_waste'] ?? 0;
    $total_municipal_solid = $countRow['total_municipal_solid'] ?? 0;
    $total_biodegradable = $countRow['total_biodegradable'] ?? 0;
    $total_recyclable = $countRow['total_recyclable'] ?? 0;
    $total_agricultural = $countRow['total_agricultural'] ?? 0;
    $total_special = $countRow['total_special'] ?? 0;
    $total_industrial = $countRow['total_industrial'] ?? 0;
    $total_residual = $countRow['total_residual'] ?? 0;
    
    // Handle percentage calculations based on whether it's a campus group
    if ($is_campus_group) {
        $campus_count = $countRow['campus_count'] ?? 1;
        $avg_biodegradable_percentage = $campus_count > 0 ? ($countRow['sum_biodegradable_percentage'] ?? 0) / $campus_count : 0;
        $avg_recyclable_percentage = $campus_count > 0 ? ($countRow['sum_recyclable_percentage'] ?? 0) / $campus_count : 0;
        $avg_residual_percentage = $campus_count > 0 ? ($countRow['sum_residual_percentage'] ?? 0) / $campus_count : 0;
        $avg_recycled_percentage = $campus_count > 0 ? ($countRow['sum_recycled_percentage'] ?? 0) / $campus_count : 0;
        $avg_landfill_percentage = $campus_count > 0 ? ($countRow['sum_landfill_percentage'] ?? 0) / $campus_count : 0;
    } else {
        $avg_biodegradable_percentage = $countRow['avg_biodegradable_percentage'] ?? 0;
        $avg_recyclable_percentage = $countRow['avg_recyclable_percentage'] ?? 0;
        $avg_residual_percentage = $countRow['avg_residual_percentage'] ?? 0;
        $avg_recycled_percentage = $countRow['avg_recycled_percentage'] ?? 0;
        $avg_landfill_percentage = $countRow['avg_landfill_percentage'] ?? 0;
    }
    
    $total_recycled = $countRow['total_recycled'] ?? 0;
    $total_landfill = $countRow['total_landfill'] ?? 0;
    $total_income = $countRow['total_income'] ?? 0;
    $waste_total_points = $countRow['total_points'] ?? 0;

    // Assign monthly values explicitly
    $jan_recycled = $countRow['jan_recycled'] ?? 0;
    $feb_recycled = $countRow['feb_recycled'] ?? 0;
    $mar_recycled = $countRow['mar_recycled'] ?? 0;
    $apr_recycled = $countRow['apr_recycled'] ?? 0;
    $may_recycled = $countRow['may_recycled'] ?? 0;
    $jun_recycled = $countRow['jun_recycled'] ?? 0;
    $jul_recycled = $countRow['jul_recycled'] ?? 0;
    $aug_recycled = $countRow['aug_recycled'] ?? 0;
    $sep_recycled = $countRow['sep_recycled'] ?? 0;
    $oct_recycled = $countRow['oct_recycled'] ?? 0;
    $nov_recycled = $countRow['nov_recycled'] ?? 0;
    $dec_recycled = $countRow['dec_recycled'] ?? 0;

    $jan_landfill = $countRow['jan_landfill'] ?? 0;
    $feb_landfill = $countRow['feb_landfill'] ?? 0;
    $mar_landfill = $countRow['mar_landfill'] ?? 0;
    $apr_landfill = $countRow['apr_landfill'] ?? 0;
    $may_landfill = $countRow['may_landfill'] ?? 0;
    $jun_landfill = $countRow['jun_landfill'] ?? 0;
    $jul_landfill = $countRow['jul_landfill'] ?? 0;
    $aug_landfill = $countRow['aug_landfill'] ?? 0;
    $sep_landfill = $countRow['sep_landfill'] ?? 0;
    $oct_landfill = $countRow['oct_landfill'] ?? 0;
    $nov_landfill = $countRow['nov_landfill'] ?? 0;
    $dec_landfill = $countRow['dec_landfill'] ?? 0;

    $jan_income = (float)($countRow['jan_income'] ?? 0);
    $feb_income = (float)($countRow['feb_income'] ?? 0);
    $mar_income = (float)($countRow['mar_income'] ?? 0);
    $apr_income = (float)($countRow['apr_income'] ?? 0);
    $may_income = (float)($countRow['may_income'] ?? 0);
    $jun_income = (float)($countRow['jun_income'] ?? 0);
    $jul_income = (float)($countRow['jul_income'] ?? 0);
    $aug_income = (float)($countRow['aug_income'] ?? 0);
    $sep_income = (float)($countRow['sep_income'] ?? 0);
    $oct_income = (float)($countRow['oct_income'] ?? 0);
    $nov_income = (float)($countRow['nov_income'] ?? 0);
    $dec_income = (float)($countRow['dec_income'] ?? 0);

    // Derive total income from monthly values to ensure consistency with displayed breakdown
    $total_income = $jan_income + $feb_income + $mar_income + $apr_income + $may_income + $jun_income +
                    $jul_income + $aug_income + $sep_income + $oct_income + $nov_income + $dec_income;
}
$stmt->close();


//======================================================= 12.4.1 Publication of a campus sustainability report =================================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_evidence_points = "SELECT ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS total_points_evidence FROM tb_sus_report_evidence WHERE sdg_ID = 12 
                           AND $campusCondition";
} else {
    $sql_evidence_points = "SELECT COALESCE(LEAST(SUM(total_points), 25), 0) AS total_points_evidence FROM tb_sus_report_evidence WHERE sdg_ID = 12 
                           AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sql_evidence_points .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_evidence_points);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_evidence_points = $stmt->get_result();

$total_points_evidence = 0;
if ($result_evidence_points && $result_evidence_points->num_rows > 0) {
    $row = $result_evidence_points->fetch_assoc();
    $total_points_evidence = $row['total_points_evidence'] ?? 0;
}

$stmt->close();

//======================================================= 12.5.1 Campus Procurement =================================================

$sql_procurement = "SELECT 
    SUM(total_cse) AS total_cse, 
    SUM(total_non_cse) AS total_non_cse, 
    SUM(total_infrac_proj) AS total_infrac_proj, 
    SUM(total_service) AS total_service 
FROM tb_campus_procurement WHERE sdg_ID = 12 
                       AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_procurement .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_procurement);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_procurement = $stmt->get_result();

$total_cse = $total_non_cse = $total_infrac_proj = $total_service = 0;
if ($result_procurement && $result_procurement->num_rows > 0) {
    $row = $result_procurement->fetch_assoc();
    $total_cse = $row['total_cse'] ?? 0;
    $total_non_cse = $row['total_non_cse'] ?? 0;
    $total_infrac_proj = $row['total_infrac_proj'] ?? 0;
    $total_service = $row['total_service'] ?? 0;
}

$stmt->close();

//======================================================= 12.5.2 Food concessionaires =================================================

// Fetch total concessionaires amount
$sql_concessionaires = "SELECT SUM(total_amount) AS total_amount FROM tb_concessionaires WHERE sdg_ID = 12 
                       AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_concessionaires .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_concessionaires);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_concessionaires = $stmt->get_result();

$total_amount = 0;
if ($result_concessionaires && $result_concessionaires->num_rows > 0) {
    $row = $result_concessionaires->fetch_assoc();
    $total_amount = $row['total_amount'] ?? 0;
}

$stmt->close();

//======================================================= 12.6.1 Responsible consumption and production in the community =================================================
$sql_sdg12_ppa8 = "SELECT 
    SUM(total_extension_ppas_responsible_consumption) AS total_extension_ppas_responsible_consumption
    FROM tb_ppa_contents
    WHERE sdg_ID = 12 AND subindicator_no = '12.6.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa8 .= " AND created_year = ?";
}

$stmt_sdg12_ppa8 = $conn->prepare($sql_sdg12_ppa8);

if (!empty($selectedYear)) {
    $stmt_sdg12_ppa8->bind_param("i", $selectedYear);
}
$stmt_sdg12_ppa8->execute();

$count_sdg12_ppa8 = $stmt_sdg12_ppa8->get_result();

$total_extension_ppas_responsible_consumption = 0;
if ($count_sdg12_ppa8 && $count_sdg12_ppa8->num_rows > 0) {
    $countRow = $count_sdg12_ppa8->fetch_assoc();
    $total_extension_ppas_responsible_consumption = $countRow['total_extension_ppas_responsible_consumption'] ?? 0;
    $ppa8_total_points = $countRow['ppa8_total_points'] ?? 0;
}
$stmt_sdg12_ppa8->close();


//======================= PPA8 content ==========================

$sql_sdg12_ppa8_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '12.6.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg12_ppa8_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg12_ppa8_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg12_ppa8_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg12_ppa8_details = [];
if ($sdg12_ppa8_details_result && $sdg12_ppa8_details_result->num_rows > 0) {
    while ($row = $sdg12_ppa8_details_result->fetch_assoc()) {
        $sdg12_ppa8_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//============================================ 12.6 total points =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 77
        AND sdg_ID = 12 AND $campusCondition
    ";
} else {
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 10), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 77
        AND sdg_ID = 12 AND $campusCondition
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