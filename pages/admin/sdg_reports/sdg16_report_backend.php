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

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_research_content = "
    SELECT SUM(research_on_peace_justice) AS research_on_justice,
    ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS research_points
    FROM tb_research_content
    WHERE sdg_ID = 16 AND $campusCondition
    ";
} else {
    $sql_research_content = "
    SELECT SUM(research_on_peace_justice) AS research_on_justice,
    COALESCE(LEAST(SUM(total_points), 25), 0) AS research_points
    FROM tb_research_content
    WHERE sdg_ID = 16 AND $campusCondition
    ";
}

if (! empty($selectedYear)) {
$sql_research_content .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_research_content);
if (! empty($selectedYear)) {
$stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_result_clean_water = $stmt->get_result();

$research_on_justice = $research_points = 0;
if ($count_result_clean_water && $count_result_clean_water->num_rows > 0) {
$countRow  = $count_result_clean_water->fetch_assoc();
$research_on_justice = $countRow['research_on_justice'] ?? 0;
$research_points = $countRow['research_points'] ?? 0;
}
$stmt->close();

//================================== research content =================================

// SQL query to fetch detailed research data
$sql_sdg16_research = "
SELECT
rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
r.author, r.year_of_publication, r.total_citations
FROM tb_research_content rc
JOIN tb_researches r ON rc.content_id = r.content_id
WHERE rc.sdg_ID = 16 AND " . getCampusCondition($campus, 'rc') . "
";

if (! empty($selectedYear)) {
    $sql_sdg16_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg16_research);
if (! empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg16_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg16_research = [];
if ($sdg16_research_result && $sdg16_research_result->num_rows > 0) {
    while ($row = $sdg16_research_result->fetch_assoc()) {
        $sdg16_research[] = [
            'id'        => $row['research_id'] ?? null,
            'title'     => $row['title_of_research'],
            'author'    => $row['author'],
            'year'      => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();


//================================ 16.2.1 Elected representation ===================

$sql_representation = "
SELECT SUM(gov_reps) AS gov_reps,
SUM(total_points) AS representation_pts
FROM tb_representation WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_representation .= " AND created_year = ?";
}

$stmt_representation = $conn->prepare($sql_representation);
if (! empty($selectedYear)) {
$stmt_representation->bind_param("i", $selectedYear);
}
$stmt_representation->execute();
$count_representation = $stmt_representation->get_result();

$gov_reps = $representation_pts = 0;

if ($count_representation && $count_representation->num_rows > 0) {
$countRow  = $count_representation->fetch_assoc();
$gov_reps = $countRow['gov_reps'] ?? 0;
$representation_pts = $countRow['representation_pts'] ?? 0;

}

$stmt_representation->close();


//============================== 16.2.2 Students' organizations ==========================

$sql_stud_orgs_points = "
SELECT SUM(total_organization) AS total_organization
FROM tb_stud_orgs_points WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_stud_orgs_points .= " AND created_year = ?";
}

$stmt_stud_orgs_points = $conn->prepare($sql_stud_orgs_points);
if (! empty($selectedYear)) {
$stmt_stud_orgs_points->bind_param("i", $selectedYear);
}
$stmt_stud_orgs_points->execute();
$count_stud_orgs_points = $stmt_stud_orgs_points->get_result();

$total_organization = 0;
$stud_orgs_pts = 0; // Not used, but kept for compatibility

if ($count_stud_orgs_points && $count_stud_orgs_points->num_rows > 0) {
$countRow  = $count_stud_orgs_points->fetch_assoc();
$total_organization = $countRow['total_organization'] ?? 0;
}

$stmt_stud_orgs_points->close();

//=========================== student organization member ==========================

$sql_stud_union = "
SELECT 
    SUM(member_internal_org) AS member_internal_org,
    SUM(internal_org_male) AS internal_org_male,
    SUM(internal_org_female) AS internal_org_female,
    SUM(member_external_org) AS member_external_org,
    SUM(external_org_male) AS external_org_male,
    SUM(external_org_female) AS external_org_female,
    AVG(percent_member_internal) AS percent_member_internal,
    AVG(percent_member_external) AS percent_member_external
FROM tb_stud_union WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_stud_union .= " AND created_year = ?";
}

$stmt_stud_union = $conn->prepare($sql_stud_union);
if (! empty($selectedYear)) {
$stmt_stud_union->bind_param("i", $selectedYear);
}
$stmt_stud_union->execute();
$count_stud_union = $stmt_stud_union->get_result();

$total_stud_internal = $male_stud_internal = $female_stud_internal = 
$total_stud_external = $male_stud_external = $female_stud_external = 
$percent_internal_stud = $percent_external_stud = 0;

if ($count_stud_union && $count_stud_union->num_rows > 0) {
$countRow  = $count_stud_union->fetch_assoc();

$total_stud_internal = $countRow['member_internal_org'] ?? 0;
$male_stud_internal = $countRow['internal_org_male'] ?? 0;
$female_stud_internal = $countRow['internal_org_female'] ?? 0;
$total_stud_external = $countRow['member_external_org'] ?? 0;
$male_stud_external = $countRow['external_org_male'] ?? 0;
$female_stud_external = $countRow['external_org_female'] ?? 0;
$percent_internal_stud = $countRow['percent_member_internal'] ?? 0;
$percent_external_stud = $countRow['percent_member_external'] ?? 0;
}

$stmt_stud_union->close();

//======================== 16.2.3 Identify and engage with local stakeholders ==================

$sql_sdg16_ppa1 = "
SELECT SUM(policies_stakeholder) AS policies_stakeholder,
SUM(ppas_implemented) AS ppas_implemented, SUM(total_points) AS ppa1_points
FROM tb_stakeholders WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg16_ppa1 .= " AND created_year = ?";
}

$stmt_sdg16_ppa1 = $conn->prepare($sql_sdg16_ppa1);

if (! empty($selectedYear)) {
$stmt_sdg16_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa1->execute();

$count_sdg16_ppa1  = $stmt_sdg16_ppa1->get_result();

$policies_stakeholder = $ppas_implemented = $ppa1_points = 0;
if ($count_sdg16_ppa1 && $count_sdg16_ppa1->num_rows > 0) {
$countRow  = $count_sdg16_ppa1->fetch_assoc();
$policies_stakeholder = $countRow['policies_stakeholder'] ?? 0;
$ppas_implemented = $countRow['ppas_implemented'] ?? 0;
$ppa1_points = $countRow['ppa1_points'] ?? 0;
}
$stmt_sdg16_ppa1->close();


$sql_sdg16_ppa1_details = "
SELECT stk_content_id, title_ppa, description, total_cost, fund_source
FROM tb_stakeholders_content WHERE sdg_ID = 16 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg16_ppa1_details .= " AND created_year = ?";
}

$stmt_sdg16_ppa1_details = $conn->prepare($sql_sdg16_ppa1_details);
if (!empty($selectedYear)) {
    $stmt_sdg16_ppa1_details->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa1_details->execute();
$sdg16_ppa1_details_result = $stmt_sdg16_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg16_ppa1_details = [];
if ($sdg16_ppa1_details_result && $sdg16_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg16_ppa1_details_result->fetch_assoc()) {
        $sdg16_ppa1_details[] = [
            'id' => $row['stk_content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg16_ppa1_details->close();


// Function to get majority stakeholder participation status
function getMajorityStakeholderParticipationStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT stakeholder_participation 
            FROM tb_stakeholder_participation 
            WHERE sdg_ID = 16 AND created_year = ? 
            AND stakeholder_participation IS NOT NULL 
            AND stakeholder_participation != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['stakeholder_participation']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

//======================== 16.2.4 Participatory bodies for stakeholder engagement  ==================
// Get campus filter array for stakeholder participation majority voting
$campusFilterArray = [];
if ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilterArray = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilterArray = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
} elseif ($campus !== 'CSD') {
    $campusFilterArray = [$campus];
}
// For CSD (all campuses), leave $campusFilterArray empty to get all campuses

// Use majority voting for stakeholder participation status
$stakeholder_participation = getMajorityStakeholderParticipationStatus($conn, $selectedYear, $campusFilterArray);

// Fetch stakeholder participation data for totals
$sql_stakeholder_participation = "
SELECT SUM(total_strategies) AS total_strategies, SUM(total_points) AS stake_parti_pts
FROM tb_stakeholder_participation  WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_stakeholder_participation .= " AND created_year = ?";
}

$stmt_stakeholder_participation = $conn->prepare($sql_stakeholder_participation);
if (! empty($selectedYear)) {
$stmt_stakeholder_participation->bind_param("i", $selectedYear);
}
$stmt_stakeholder_participation->execute();
$count_stakeholder_participation = $stmt_stakeholder_participation->get_result();

$total_strategies =  $stake_parti_pts = 0;

if ($count_stakeholder_participation && $count_stakeholder_participation->num_rows > 0) {
$countRow  = $count_stakeholder_participation->fetch_assoc();
$total_strategies = $countRow['total_strategies'] ?? 0;
$stake_parti_pts = $countRow['stake_parti_pts'] ?? 0;
}

$stmt_stakeholder_participation->close();


// Function to get majority corruption and bribery status
function getMajorityCorruptionBriberyStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT principles_on_crime_corruption 
            FROM tb_corruption 
            WHERE sdg_ID = 16 AND created_year = ? 
            AND principles_on_crime_corruption IS NOT NULL 
            AND principles_on_crime_corruption != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['principles_on_crime_corruption']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

//================= 16.2.5 University principles on corruption and bribery ========================
// Get campus filter array for corruption and bribery majority voting
$campusFilterArray = [];
if ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilterArray = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilterArray = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
} elseif ($campus !== 'CSD') {
    $campusFilterArray = [$campus];
}
// For CSD (all campuses), leave $campusFilterArray empty to get all campuses

// Use majority voting for corruption and bribery status
$principles_on_crime_corruption = getMajorityCorruptionBriberyStatus($conn, $selectedYear, $campusFilterArray);

// Fetch corruption and bribery data for totals
$sql_corruption = "
SELECT SUM(total_commitments) AS total_commitments, SUM(total_points) AS corrupt_pts
FROM tb_corruption WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_corruption .= " AND created_year = ?";
}

$stmt_corruption = $conn->prepare($sql_corruption);
if (! empty($selectedYear)) {
$stmt_corruption->bind_param("i", $selectedYear);
}
$stmt_corruption->execute();
$count_corruption = $stmt_corruption->get_result();

$total_commitments = $corrupt_pts = 0;

if ($count_corruption && $count_corruption->num_rows > 0) {
$countRow  = $count_corruption->fetch_assoc();
$total_commitments = $countRow['total_commitments'] ?? 0;
$corrupt_pts = $countRow['corrupt_pts'] ?? 0;
}

$stmt_corruption->close();


// Function to get majority academic freedom policy status
function getMajorityAcademicFreedomPolicyStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT has_policy 
            FROM tb_academic_policy 
            WHERE sdg_ID = 16 AND created_year = ? 
            AND has_policy IS NOT NULL 
            AND has_policy != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['has_policy']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

//============================= 16.2.6 Academic freedom policy =================================
// Get campus filter array for academic freedom policy majority voting
$campusFilterArray = [];
if ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilterArray = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilterArray = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
} elseif ($campus !== 'CSD') {
    $campusFilterArray = [$campus];
}
// For CSD (all campuses), leave $campusFilterArray empty to get all campuses

// Use majority voting for academic freedom policy status
$has_policy = getMajorityAcademicFreedomPolicyStatus($conn, $selectedYear, $campusFilterArray);

// Fetch academic freedom policy data for totals
$sql_sdg16_ppa2 = "
SELECT SUM(total_ppa) AS total_ppa2, SUM(total_points) AS ppa2_points
FROM tb_academic_policy WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg16_ppa2 .= " AND created_year = ?";
}

$stmt_sdg16_ppa2 = $conn->prepare($sql_sdg16_ppa2);

if (! empty($selectedYear)) {
$stmt_sdg16_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa2->execute();

$count_sdg16_ppa2  = $stmt_sdg16_ppa2->get_result();

$total_ppa2 = $ppa2_points = 0;

if ($count_sdg16_ppa2 && $count_sdg16_ppa2->num_rows > 0) {
$countRow  = $count_sdg16_ppa2->fetch_assoc();
$total_ppa2 = $countRow['total_ppa2'] ?? 0;
$ppa2_points = $countRow['ppa2_points'] ?? 0;
}
$stmt_sdg16_ppa2->close();


$sql_sdg16_ppa2_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_academic_policy_content WHERE sdg_ID = 16 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg16_ppa2_details .= " AND created_year = ?";
}

$stmt_sdg16_ppa2_details = $conn->prepare($sql_sdg16_ppa2_details);
if (!empty($selectedYear)) {
    $stmt_sdg16_ppa2_details->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa2_details->execute();
$sdg16_ppa2_details_result = $stmt_sdg16_ppa2_details->get_result();

// Initialize an array to hold research details
$sdg16_ppa2_details = [];
if ($sdg16_ppa2_details_result && $sdg16_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg16_ppa2_details_result->fetch_assoc()) {
        $sdg16_ppa2_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg16_ppa2_details->close();


// Function to get majority financial data publication status
function getMajorityFinancialDataPublicationStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT publication_data 
            FROM tb_financial_data 
            WHERE sdg_ID = 16 AND created_year = ? 
            AND publication_data IS NOT NULL 
            AND publication_data != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['publication_data']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

//======================== 16.2.7 Publish financial data ======================
// Get campus filter array for financial data publication majority voting
$campusFilterArray = [];
if ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilterArray = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilterArray = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
} elseif ($campus !== 'CSD') {
    $campusFilterArray = [$campus];
}
// For CSD (all campuses), leave $campusFilterArray empty to get all campuses

// Use majority voting for financial data publication status
$publication_data = getMajorityFinancialDataPublicationStatus($conn, $selectedYear, $campusFilterArray);

// Fetch financial data for totals
$sql_financial_data = "
SELECT SUM(total_points) AS finan_dat_pts
FROM tb_financial_data WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_financial_data .= " AND created_year = ?";
}

$stmt_financial_data = $conn->prepare($sql_financial_data);
if (! empty($selectedYear)) {
$stmt_financial_data->bind_param("i", $selectedYear);
}
$stmt_financial_data->execute();
$count_financial_data = $stmt_financial_data->get_result();

$finan_dat_pts = 0;

if ($count_financial_data && $count_financial_data->num_rows > 0) {
$countRow  = $count_financial_data->fetch_assoc();
$finan_dat_pts = $countRow['finan_dat_pts'] ?? 0;
}

$stmt_financial_data->close();


//================================== University governance measures ===============

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 94
        AND sdg_ID = 16 AND $campusCondition
    ";
} else {
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 35), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 94
        AND sdg_ID = 16 AND $campusCondition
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


//================================ 16.3.1 Provide expert advice to government =================

$sql_expert_advice = "
SELECT SUM(total_participation) AS total_participation,
SUM(total_points) AS expert_advice_pts
FROM tb_expert_advice WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_expert_advice .= " AND created_year = ?";
}

$stmt_expert_advice = $conn->prepare($sql_expert_advice);
if (! empty($selectedYear)) {
$stmt_expert_advice->bind_param("i", $selectedYear);
}
$stmt_expert_advice->execute();
$count_expert_advice = $stmt_expert_advice->get_result();

$total_participation = $expert_advice_pts = 0;

if ($count_expert_advice && $count_expert_advice->num_rows > 0) {
$countRow  = $count_expert_advice->fetch_assoc();
$total_participation = $countRow['total_participation'] ?? 0;
$expert_advice_pts = $countRow['expert_advice_pts'] ?? 0;

}

$stmt_expert_advice->close();


//======================= 16.3.2 Policy and lawmakers outreach and education ======================

$sql_sdg16_ppa3= "
SELECT SUM(total_outreach_policy_lawmakers) AS total_ppa3, SUM(total_points) AS ppa3_points
FROM tb_ppa_contents
WHERE sdg_ID = 16 AND subindicator_no = '16.3.2' AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg16_ppa3.= " AND created_year = ?";
}

$stmt_sdg16_ppa3= $conn->prepare($sql_sdg16_ppa3);

if (! empty($selectedYear)) {
$stmt_sdg16_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa3->execute();

$count_sdg16_ppa3 = $stmt_sdg16_ppa3->get_result();

$total_ppa3 = $ppa3_points = 0;


if ($count_sdg16_ppa3&& $count_sdg16_ppa3->num_rows > 0) {
$countRow  = $count_sdg16_ppa3->fetch_assoc();
$total_ppa3= $countRow['total_ppa3'] ?? 0;
$ppa3_points = $countRow['ppa3_points'] ?? 0;
}
$stmt_sdg16_ppa3->close();


$sql_sdg16_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '16.3.2' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg16_ppa3_details .= " AND created_year = ?";
}

$stmt_sdg16_ppa3_details = $conn->prepare($sql_sdg16_ppa3_details);
if (!empty($selectedYear)) {
    $stmt_sdg16_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa3_details->execute();
$sdg16_ppa3_details_result = $stmt_sdg16_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg16_ppa3_details = [];
if ($sdg16_ppa3_details_result && $sdg16_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg16_ppa3_details_result->fetch_assoc()) {
        $sdg16_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg16_ppa3_details->close();


//=========================== 16.3.3 Participation in government research ==========================

$sql_sdg16_ppa4 = "
SELECT SUM(policy_research_count) AS total_ppa4, SUM(total_points) AS ppa4_points
FROM tb_participation WHERE sdg_ID = 16 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg16_ppa4.= " AND created_year = ?";
}

$stmt_sdg16_ppa4= $conn->prepare($sql_sdg16_ppa4);

if (! empty($selectedYear)) {
$stmt_sdg16_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa4->execute();

$count_sdg16_ppa4 = $stmt_sdg16_ppa4->get_result();

$total_ppa4 = $ppa4_points = 0;


if ($count_sdg16_ppa4&& $count_sdg16_ppa4->num_rows > 0) {
$countRow  = $count_sdg16_ppa4->fetch_assoc();
$total_ppa4= $countRow['total_ppa4'] ?? 0;
$ppa4_points = $countRow['ppa4_points'] ?? 0;
}
$stmt_sdg16_ppa4->close();


$sql_sdg16_ppa4_details = "
SELECT participation_content_id, title_ppa, description, total_cost, fund_source
FROM tb_participation_content WHERE sdg_ID = 16 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg16_ppa4_details .= " AND created_year = ?";
}

$stmt_sdg16_ppa4_details = $conn->prepare($sql_sdg16_ppa4_details);
if (!empty($selectedYear)) {
    $stmt_sdg16_ppa4_details->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa4_details->execute();
$sdg16_ppa4_details_result = $stmt_sdg16_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg16_ppa4_details = [];
if ($sdg16_ppa4_details_result && $sdg16_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg16_ppa4_details_result->fetch_assoc()) {
        $sdg16_ppa4_details[] = [
            'id' => $row['participation_content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg16_ppa4_details->close();



//=============================== 16.3.4 Neutral platform to discuss issues ==================

$sql_sdg16_ppa5 = "
SELECT SUM(total_neutral_platforms_discuss_issues) AS total_ppa5, SUM(total_points) AS ppa5_points
FROM tb_ppa_contents
WHERE sdg_ID = 16 AND subindicator_no = '16.3.4' AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg16_ppa5.= " AND created_year = ?";
}

$stmt_sdg16_ppa5= $conn->prepare($sql_sdg16_ppa5);

if (! empty($selectedYear)) {
$stmt_sdg16_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa5->execute();

$count_sdg16_ppa5 = $stmt_sdg16_ppa5->get_result();

$total_ppa5 = $ppa5_points = 0;


if ($count_sdg16_ppa5&& $count_sdg16_ppa5->num_rows > 0) {
$countRow  = $count_sdg16_ppa5->fetch_assoc();
$total_ppa5= $countRow['total_ppa5'] ?? 0;
$ppa5_points = $countRow['ppa5_points'] ?? 0;
}
$stmt_sdg16_ppa5->close();


$sql_sdg16_ppa5_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '16.3.4' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg16_ppa5_details .= " AND created_year = ?";
}

$stmt_sdg16_ppa5_details = $conn->prepare($sql_sdg16_ppa5_details);
if (!empty($selectedYear)) {
    $stmt_sdg16_ppa5_details->bind_param("i", $selectedYear);
}
$stmt_sdg16_ppa5_details->execute();
$sdg16_ppa5_details_result = $stmt_sdg16_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg16_ppa5_details = [];
if ($sdg16_ppa5_details_result && $sdg16_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg16_ppa5_details_result->fetch_assoc()) {
        $sdg16_ppa5_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg16_ppa5_details->close();


//================= Working with government Points =================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 95
        AND sdg_ID = 16 AND $campusCondition
    ";
} else {
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 40), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 95
        AND sdg_ID = 16 AND $campusCondition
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


//========================== 16.4.1 Number of students that are in need of legal assistance ============

$total_stud_legal_assist = $male_stud_legal_assist = $female_stud_legal_assist = 0;

// Query the tb_student_legal_ass table to get the manually entered/updated data
$sql_stud_legal_ass = "SELECT 
    SUM(students_total) AS students_total,
    SUM(students_male) AS students_male,
    SUM(students_female) AS students_female
FROM tb_student_legal_ass WHERE created_year = ? AND $campusCondition";

$stmt_stud_legal_ass = $conn->prepare($sql_stud_legal_ass);

// Bind parameters based on whether we have a year filter
if (!empty($selectedYear)) {
    $stmt_stud_legal_ass->bind_param("i", $selectedYear);
}

$stmt_stud_legal_ass->execute();
$result_stud_legal_ass = $stmt_stud_legal_ass->get_result();

// If data exists for this year, use the aggregated values
if ($result_stud_legal_ass && $result_stud_legal_ass->num_rows > 0) {
    $stud_legal_ass_data = $result_stud_legal_ass->fetch_assoc();
    
    // Use the aggregated values from the query
    $total_stud_legal_assist = $stud_legal_ass_data['students_total'] ?? 0;
    $male_stud_legal_assist = $stud_legal_ass_data['students_male'] ?? 0;
    $female_stud_legal_assist = $stud_legal_ass_data['students_female'] ?? 0;
}

// Close the statement
if (isset($stmt_stud_legal_ass)) {
    $stmt_stud_legal_ass->close();
}


//=========================== 16.4.2 Number of employees that are in need of legal assistance =================

$total_emp_legal_assist = $male_emp_legal_assist = $female_emp_legal_assist = 0; 

// Query the tb_employee_legal_ass table to get the manually entered/updated data
$sql_emp_legal_ass = "SELECT 
    SUM(employees_total) AS employees_total,
    SUM(employees_male) AS employees_male,
    SUM(employees_female) AS employees_female
FROM tb_employee_legal_ass WHERE created_year = ? AND $campusCondition";

$stmt_emp_legal_ass = $conn->prepare($sql_emp_legal_ass);

// Bind parameters based on whether we have a year filter
if (!empty($selectedYear)) {
    $stmt_emp_legal_ass->bind_param("i", $selectedYear);
}
$stmt_emp_legal_ass->execute();
$result_emp_legal_ass = $stmt_emp_legal_ass->get_result();

// If data exists for this year, use the aggregated values
if ($result_emp_legal_ass && $result_emp_legal_ass->num_rows > 0) {
    $emp_legal_ass_data = $result_emp_legal_ass->fetch_assoc();
    
    // Use the aggregated values from the query
    $total_emp_legal_assist = $emp_legal_ass_data['employees_total'] ?? 0;
    $male_emp_legal_assist = $emp_legal_ass_data['employees_male'] ?? 0;
    $female_emp_legal_assist = $emp_legal_ass_data['employees_female'] ?? 0;
}

// Close the statement
if (isset($stmt_emp_legal_ass)) {
    $stmt_emp_legal_ass->close();
}











?>