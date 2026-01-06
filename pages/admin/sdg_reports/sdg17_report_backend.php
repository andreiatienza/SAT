<?php
require_once '../../../process/server/conn.php';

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
    $campusColumn = $tableAlias ? "$tableAlias.campus" : "campus";
    
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        return "$campusColumn IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')";
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        return "$campusColumn IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')";
    } elseif ($campus === 'CSD') {
        return "1=1"; // No campus filter for CSD (all campuses)
    } else {
        return "$campusColumn = '" . mysqli_real_escape_string($GLOBALS['conn'], $campus) . "'";
    }
}

// Get the campus condition string
$campusCondition = getCampusCondition($campus);

// Function to combine and deduplicate SDG publication lists
function getCombinedPublicationList($conn, $year, $campusFilter = []) {
    // Build campus condition
    $campusCondition = '';
    if (!empty($campusFilter)) {
        if (count($campusFilter) > 1) {
            $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
            $campusCondition = "AND campus IN ($placeholders)";
        } else {
            $campusCondition = "AND campus = ?";
        }
    }
    
    // Get all individual campus publication lists
    $sql = "SELECT sdgs_publication_list 
            FROM tb_sdg_reports 
            WHERE sdg_ID = 17 AND created_year = ? 
            AND sdgs_publication_list IS NOT NULL 
            AND sdgs_publication_list != '' 
            AND sdgs_publication_list != 'N/A'
            $campusCondition";
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $allSdgs = [];
    
    while ($row = $result->fetch_assoc()) {
        $publicationList = $row['sdgs_publication_list'];
        
        // Split by common delimiters (comma, semicolon, newline, etc.)
        $sdgs = preg_split('/[,;\n\r]+/', $publicationList);
        
        foreach ($sdgs as $sdg) {
            $sdg = trim($sdg);
            if (!empty($sdg) && $sdg !== 'N/A') {
                // Extract SDG number (e.g., "SDG 1", "1", "SDG1" -> "1")
                if (preg_match('/SDG\s*(\d+)/i', $sdg, $matches)) {
                    $allSdgs[] = 'SDG ' . $matches[1];
                } elseif (preg_match('/^(\d+)$/', $sdg, $matches)) {
                    $allSdgs[] = 'SDG ' . $matches[1];
                } else {
                    $allSdgs[] = $sdg;
                }
            }
        }
    }
    $stmt->close();
    
    // Remove duplicates and sort
    $uniqueSdgs = array_unique($allSdgs);
    sort($uniqueSdgs, SORT_NATURAL);
    
    if (empty($uniqueSdgs)) {
        return 'No separate publications listed.';
    }
    
    return implode(', ', $uniqueSdgs);
}

// Function to calculate majority vote for publication status
function getMajorityPublicationStatus($conn, $year) {
    // Get all individual campus responses
    $sql = "SELECT campus, publications_per_sdgs 
            FROM tb_sdg_reports 
            WHERE sdg_ID = 17 AND created_year = ? 
            AND publications_per_sdgs IS NOT NULL 
            AND publications_per_sdgs != ''";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    $totalResponses = 0;
    
    while ($row = $result->fetch_assoc()) {
        $response = strtoupper(trim($row['publications_per_sdgs']));
        if ($response === 'YES' || $response === 'Y') {
            $yesCount++;
        } elseif ($response === 'NO' || $response === 'N') {
            $noCount++;
        }
        $totalResponses++;
    }
    $stmt->close();
    
    // Calculate majority
    if ($totalResponses == 0) {
        return 'N/A';
    }
    
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie - if equal, return Yes (as per requirement)
        return 'Yes';
    }
}

// Fetch total research points for Partnerships for the Goals (SDG 17)
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sqlCountPartnershipGoals = "SELECT
            SUM(research_on_partnership_for_goals) AS total_research_on_partnership,
            SUM(research_coauthored_with_lmic) AS total_coauthored_with_lmic,
            ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS total_research_points
        FROM tb_research_content
        WHERE sdg_ID = 17 AND $campusCondition";
} else {
    $sqlCountPartnershipGoals = "SELECT
            SUM(research_on_partnership_for_goals) AS total_research_on_partnership,
            SUM(research_coauthored_with_lmic) AS total_coauthored_with_lmic,
            COALESCE(LEAST(SUM(total_points), 25), 0) AS total_research_points
        FROM tb_research_content
        WHERE sdg_ID = 17 AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sqlCountPartnershipGoals .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountPartnershipGoals);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultPartnership = $stmt->get_result();

$total_research_on_partnership = $total_coauthored_with_lmic = $total_research_points = 0;
if ($countResultPartnership && $countResultPartnership->num_rows > 0) {
    $countRow = $countResultPartnership->fetch_assoc();
    $total_research_on_partnership = $countRow['total_research_on_partnership'] ?? 0;
    $total_coauthored_with_lmic = $countRow['total_coauthored_with_lmic'] ?? 0;
    $total_research_points = $countRow['total_research_points'] ?? 0;
}
$stmt->close();

// Fetch research details for Partnerships for the Goals (SDG 17)
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg17_research = "SELECT rc.research_on_partnership_for_goals,
    rc.research_coauthored_with_lmic, rc.sdg_ID, rc.created_year, 
    r.research_id, r.content_id, r.title_of_research, r.author, 
    r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 17 AND $researchCampusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg17_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg17_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg17_research = [];
if ($sdg17_research_result && $sdg17_research_result->num_rows > 0) {
    while ($row = $sdg17_research_result->fetch_assoc()) {
        $sdg17_research[] = [
            'id' => $row['research_id'] ?? null,
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();


//========================================== 17.2.1 Relationships with regional NGOs and government for SDG policy ==========================================
// Fetch total SDG involvement, total points from tb_involvement
$sql_sdg17_ppa1 = "SELECT 
    SUM(total_sdg_involve) AS total_sdg_involve
    FROM tb_involvement WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa1 .= " AND created_year = ?";
}

$stmt_sdg17_ppa1 = $conn->prepare($sql_sdg17_ppa1);
if (!empty($selectedYear)) {
    $stmt_sdg17_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg17_ppa1->execute();
$count_sdg17_ppa1 = $stmt_sdg17_ppa1->get_result();

$total_sdg_involve = $ppa1_total_points = 0;
if ($count_sdg17_ppa1 && $count_sdg17_ppa1->num_rows > 0) {
    $countRow = $count_sdg17_ppa1->fetch_assoc();
    $total_sdg_involve = $countRow['total_sdg_involve'] ?? 0;
    $ppa1_total_points = $countRow['ppa1_total_points'] ?? 0;
}
$stmt_sdg17_ppa1->close();

//======================= PPA1 Content ==========================

$sql_sdg17_ppa1_details = "
SELECT involve_content_id, policy_title, description, total_cost, fund_source
FROM tb_involvement_content WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa1_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg17_ppa1_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg17_ppa1_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg17_ppa1_details = [];
if ($sdg17_ppa1_details_result && $sdg17_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg17_ppa1_details_result->fetch_assoc()) {
        $sdg17_ppa1_details[] = [
            'id' => $row['involve_content_id'],
            'title' => $row['policy_title'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//======================================================= 17.2.2 Cross-Sectoral SDG Dialogue =================================================
// Fetch total cross-sectoral SDG dialogues and total points (Subindicator 17.2.2)
$sql_sdg17_ppa2 = "SELECT 
    SUM(total_cross_sectoral_sdg_dialogue) AS total_sdg_dialogues
    FROM tb_ppa_contents
    WHERE subindicator_no = '17.2.2' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa2 .= " AND created_year = ?";
}

$stmt_sdg17_ppa2 = $conn->prepare($sql_sdg17_ppa2);
if (!empty($selectedYear)) {
    $stmt_sdg17_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg17_ppa2->execute();
$count_sdg17_ppa2 = $stmt_sdg17_ppa2->get_result();

$total_sdg_dialogues = $ppa2_total_points = 0;
if ($count_sdg17_ppa2 && $count_sdg17_ppa2->num_rows > 0) {
    $countRow = $count_sdg17_ppa2->fetch_assoc();
    $total_sdg_dialogues = $countRow['total_sdg_dialogues'] ?? 0;
    $ppa2_total_points = $countRow['ppa2_total_points'] ?? 0;
}
$stmt_sdg17_ppa2->close();

//======================= PPA2 Content ==========================

$sql_sdg17_ppa2_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '17.2.2' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa2_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg17_ppa2_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg17_ppa2_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg17_ppa2_details = [];
if ($sdg17_ppa2_details_result && $sdg17_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg17_ppa2_details_result->fetch_assoc()) {
        $sdg17_ppa2_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 17.2.3 International Collaboration on SDG Data =================================================
// Fetch total international collaboration on SDG data and total points (Subindicator 17.2.3)
$sql_sdg17_ppa3 = "SELECT 
    SUM(total_international_collaboration_sdg_data) AS total_sdg_collaborations
    FROM tb_ppa_contents
    WHERE subindicator_no = '17.2.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa3 .= " AND created_year = ?";
}

$stmt_sdg17_ppa3 = $conn->prepare($sql_sdg17_ppa3);
if (!empty($selectedYear)) {
    $stmt_sdg17_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg17_ppa3->execute();
$count_sdg17_ppa3 = $stmt_sdg17_ppa3->get_result();

$total_sdg_collaborations = $ppa3_total_points = 0;
if ($count_sdg17_ppa3 && $count_sdg17_ppa3->num_rows > 0) {
    $countRow = $count_sdg17_ppa3->fetch_assoc();
    $total_sdg_collaborations = $countRow['total_sdg_collaborations'] ?? 0;
    $ppa3_total_points = $countRow['ppa3_total_points'] ?? 0;
}
$stmt_sdg17_ppa3->close();

//======================= PPA3 Content ==========================

$sql_sdg17_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '17.2.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa3_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg17_ppa3_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg17_ppa3_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg17_ppa3_details = [];
if ($sdg17_ppa3_details_result && $sdg17_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg17_ppa3_details_result->fetch_assoc()) {
        $sdg17_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 17.2.4 International Collaboration on Best Practices =================================================
// Fetch total international collaboration on best practices and total points (Subindicator 17.2.4)
$sql_sdg17_ppa4 = "SELECT 
    SUM(total_inter_collab_best_prac) AS total_sdg_best_practices
    FROM tb_ppa_contents
    WHERE subindicator_no = '17.2.4' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa4 .= " AND created_year = ?";
}

$stmt_sdg17_ppa4 = $conn->prepare($sql_sdg17_ppa4);
if (!empty($selectedYear)) {
    $stmt_sdg17_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg17_ppa4->execute();
$count_sdg17_ppa4 = $stmt_sdg17_ppa4->get_result();

$total_sdg_best_practices = $ppa4_total_points = 0;
if ($count_sdg17_ppa4 && $count_sdg17_ppa4->num_rows > 0) {
    $countRow = $count_sdg17_ppa4->fetch_assoc();
    $total_sdg_best_practices = $countRow['total_sdg_best_practices'] ?? 0;
    $ppa4_total_points = $countRow['ppa4_total_points'] ?? 0;
}
$stmt_sdg17_ppa4->close();

//======================= PPA4 Content ==========================

$sql_sdg17_ppa4_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '17.2.4' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa4_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg17_ppa4_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg17_ppa4_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg17_ppa4_details = [];
if ($sdg17_ppa4_details_result && $sdg17_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg17_ppa4_details_result->fetch_assoc()) {
        $sdg17_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 17.2.5 Collaboration with NGOs for SDGs =================================================
// Fetch total collaboration metrics from tb_collaboration
$sql_sdg_ppa5 = "SELECT 
    SUM(total_sdg_ngos_collaboration) AS total_ngos_collab, 
    SUM(total_volunteering_programmes) AS total_volunteer_programs, 
    SUM(total_research_programmes) AS total_research_programs, 
    SUM(total_educational_resources) AS total_educational_resources
    FROM tb_collaboration WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg_ppa5 .= " AND created_year = ?";
}

$stmt_sdg_ppa5 = $conn->prepare($sql_sdg_ppa5);
if (!empty($selectedYear)) {
    $stmt_sdg_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg_ppa5->execute();
$result_sdg_ppa5 = $stmt_sdg_ppa5->get_result();

$total_ngos_collab = $total_volunteer_programs = $total_research_programs = $total_educational_resources = $ppa5_total_points = 0;
if ($result_sdg_ppa5 && $result_sdg_ppa5->num_rows > 0) {
    $row = $result_sdg_ppa5->fetch_assoc();
    $total_ngos_collab = $row['total_ngos_collab'] ?? 0;
    $total_volunteer_programs = $row['total_volunteer_programs'] ?? 0;
    $total_research_programs = $row['total_research_programs'] ?? 0;
    $total_educational_resources = $row['total_educational_resources'] ?? 0;
    $ppa5_total_points = $row['ppa5_total_points'] ?? 0;
}
$stmt_sdg_ppa5->close();

//======================= PPA5 Content Fetch ==========================

$sql_sdg_ppa5_details = "
SELECT collab_content_id, title_ppa, description, total_cost, fund_source
FROM tb_collaboration_content WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg_ppa5_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg_ppa5_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_sdg_ppa5_details = $stmt->get_result();

// Initialize an array to hold details
$sdg17_ppa5_details = [];
if ($result_sdg_ppa5_details && $result_sdg_ppa5_details->num_rows > 0) {
    while ($row = $result_sdg_ppa5_details->fetch_assoc()) {
        $sdg17_ppa5_details[] = [
            'id' => $row['collab_content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 17.2 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 98
        AND sdg_ID = 17 AND $campusCondition
    ";
} else {
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 50), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 98
        AND sdg_ID = 17 AND $campusCondition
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


//======================================================= SDG Reports Fetch =================================================
// Use majority voting for publication status
$publication_status = getMajorityPublicationStatus($conn, $selectedYear);

// Get campus filter array for combined publication list
$campusFilterArray = [];
if ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilterArray = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilterArray = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
} elseif ($campus !== 'CSD') {
    $campusFilterArray = [$campus];
}
// For CSD (all campuses), leave $campusFilterArray empty to get all campuses

// Use combined publication list
$publication_list = getCombinedPublicationList($conn, $selectedYear, $campusFilterArray);

// Fetch total points from tb_sdg_reports
$sql_sdg_reports = "SELECT SUM(total_points) AS total_sdg_points
    FROM tb_sdg_reports WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg_reports .= " AND created_year = ?";
}

$stmt_sdg_reports = $conn->prepare($sql_sdg_reports);
if (!empty($selectedYear)) {
    $stmt_sdg_reports->bind_param("i", $selectedYear);
}
$stmt_sdg_reports->execute();
$result_sdg_reports = $stmt_sdg_reports->get_result();

$total_sdg_points = 0;

if ($result_sdg_reports && $result_sdg_reports->num_rows > 0) {
    $row = $result_sdg_reports->fetch_assoc();
    $total_sdg_points = $row['total_sdg_points'] ?? 0;
}
$stmt_sdg_reports->close();

//================================= 17.3 points ============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 99
        AND sdg_ID = 17 AND $campusCondition
    ";
} else {
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 5), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 99
        AND sdg_ID = 17 AND $campusCondition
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


// Function to get majority education commitment status
function getMajorityEducationCommitmentStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT has_meaningful_sdg_commitment 
            FROM tb_education_pledges 
            WHERE sdg_ID = 17 AND created_year = ? 
            AND has_meaningful_sdg_commitment IS NOT NULL 
            AND has_meaningful_sdg_commitment != ''";
    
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
        $value = strtoupper(trim($row['has_meaningful_sdg_commitment']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes (except special case: 3 No and 2 Yes => No)
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case
        if ($noCount == 3 && $yesCount == 2) {
            return 'No';
        }
        return 'Yes';
    }
}

//======================================================= 17.4.1. Education for SDGs commitment to meaningful education=================================================
// Get campus filter array for education commitment majority voting
$campusFilterArray = [];
if ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilterArray = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilterArray = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
} elseif ($campus !== 'CSD') {
    $campusFilterArray = [$campus];
}
// For CSD (all campuses), leave $campusFilterArray empty to get all campuses

// Use majority voting for education commitment status with campus filtering
$sdg_commitment_status = getMajorityEducationCommitmentStatus($conn, $selectedYear, $campusFilterArray);

// Fetch education pledges data for totals
$sql_education_pledges = "SELECT 
    SUM(total_ppa) AS total_education_ppa, 
    SUM(total_points) AS total_education_points
    FROM tb_education_pledges WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_education_pledges .= " AND created_year = ?";
}

$stmt_education_pledges = $conn->prepare($sql_education_pledges);
if (!empty($selectedYear)) {
    $stmt_education_pledges->bind_param("i", $selectedYear);
}
$stmt_education_pledges->execute();
$result_education_pledges = $stmt_education_pledges->get_result();

$total_education_ppa = $total_education_points = 0;

if ($result_education_pledges && $result_education_pledges->num_rows > 0) {
    $row = $result_education_pledges->fetch_assoc();
    $total_education_ppa = $row['total_education_ppa'] ?? 0;
    $total_education_points = $row['total_education_points'] ?? 0;
}
$stmt_education_pledges->close();

//======================================================= 17.4.2 Education for SDGs: specific courses on sustainability =================================================
// Fetch total sustainability courses data
$sql_sdg17_ppa6 = "SELECT 
    COALESCE(NULLIF(offers_sustainability_courses, ''), 'N/A') AS sustainability_courses_status, 
    SUM(total_sustainability_courses) AS total_sustainability_courses, 
    SUM(total_points) AS total_sustainability_points
    FROM tb_specific_course WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa6 .= " AND created_year = ?";
}

$stmt_sdg17_ppa6 = $conn->prepare($sql_sdg17_ppa6);
if (!empty($selectedYear)) {
    $stmt_sdg17_ppa6->bind_param("i", $selectedYear);
}
$stmt_sdg17_ppa6->execute();
$result_sdg17_ppa6 = $stmt_sdg17_ppa6->get_result();

$sustainability_courses_status = "N/A";
$total_sustainability_courses = $total_sustainability_points = 0;

if ($result_sdg17_ppa6 && $result_sdg17_ppa6->num_rows > 0) {
    $row = $result_sdg17_ppa6->fetch_assoc();
    $sustainability_courses_status = $row['sustainability_courses_status'];
    $total_sustainability_courses = $row['total_sustainability_courses'] ?? 0;
    $total_sustainability_points = $row['total_sustainability_points'] ?? 0;
}
$stmt_sdg17_ppa6->close();

//======================= SDG 17.6: Course Details ==========================
$sql_sdg17_ppa6_details = "
SELECT tsc.course_title, tsc.course_type, tsc.description, tsc.total_cost, tsc.fund_source
FROM tb_specific_course_content tsc
JOIN tb_specific_course ts ON tsc.course_id = ts.course_id 
WHERE ts.sdg_ID = 17 AND " . str_replace('campus', 'tsc.campus', $campusCondition);

if (!empty($selectedYear)) {
    $sql_sdg17_ppa6_details .= " AND tsc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg17_ppa6_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_sdg17_ppa6_details = $stmt->get_result();

// Initialize an array to store course details
$sdg17_ppa6_courses = [];
if ($result_sdg17_ppa6_details && $result_sdg17_ppa6_details->num_rows > 0) {
    while ($row = $result_sdg17_ppa6_details->fetch_assoc()) {
        $sdg17_ppa6_courses[] = [
            'title' => $row['course_title'],
            'type' => $row['course_type'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 17.4.3 Education for SDGs in the wider community =================================================
// Fetch total outreach activities data
$sql_wider_community = "SELECT 
    SUM(community_outreach_activities) AS total_community_outreach, 
    SUM(alumni_outreach_activities) AS total_alumni_outreach, 
    SUM(local_residents_outreach_activities) AS total_local_residents_outreach, 
    SUM(displaced_people_outreach_activities) AS total_displaced_people_outreach, 
    SUM(total_points) AS total_wider_community_points
    FROM tb_ppa_wider_community WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_wider_community .= " AND created_year = ?";
}

$stmt_wider_community = $conn->prepare($sql_wider_community);
if (!empty($selectedYear)) {
    $stmt_wider_community->bind_param("i", $selectedYear);
}
$stmt_wider_community->execute();
$result_wider_community = $stmt_wider_community->get_result();

$total_community_outreach = $total_alumni_outreach = $total_local_residents_outreach = $total_displaced_people_outreach = $total_wider_community_points = 0;

if ($result_wider_community && $result_wider_community->num_rows > 0) {
    $row = $result_wider_community->fetch_assoc();
    $total_community_outreach = $row['total_community_outreach'] ?? 0;
    $total_alumni_outreach = $row['total_alumni_outreach'] ?? 0;
    $total_local_residents_outreach = $row['total_local_residents_outreach'] ?? 0;
    $total_displaced_people_outreach = $row['total_displaced_people_outreach'] ?? 0;
    $total_wider_community_points = $row['total_wider_community_points'] ?? 0;
}
$stmt_wider_community->close();

//======================= Wider Community Partnership Details ==========================
$sql_wider_community_details = "
SELECT ppa_id, title_partnership, description, total_cost, fund_source
FROM tb_ppa_wider_community_contents WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_wider_community_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_wider_community_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_wider_community_details = $stmt->get_result();

// Initialize an array to store outreach partnership details
$wider_community_partnerships = [];
if ($result_wider_community_details && $result_wider_community_details->num_rows > 0) {
    while ($row = $result_wider_community_details->fetch_assoc()) {
        $wider_community_partnerships[] = [
            'id' => $row['ppa_id'],
            'title' => $row['title_partnership'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 17.4 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 100
        AND sdg_ID = 17 AND $campusCondition
    ";
} else {
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 15), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 100
        AND sdg_ID = 17 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_fourth_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_fourth_points = $conn->prepare($sql_fourth_points);

if (!empty($selectedYear)) {
    $stmt_fourth_points->bind_param("i", $selectedYear);
}

$stmt_fourth_points->execute();
$count_fourth_points = $stmt_fourth_points->get_result();

// Fetch result
$fourth_points = 0;
if ($count_fourth_points && $count_fourth_points->num_rows > 0) {
    $countRow = $count_fourth_points->fetch_assoc();
    $fourth_points = $countRow['fourth_points'] ?? 0;
}

$stmt_fourth_points->close();


//======================================================= 17.5.1 Number of local partnerships =================================================
// Fetch total local partnerships and points
$sql_sdg17_ppa8 = "SELECT 
    SUM(total_local_partnership) AS total_local_partnerships, 
    SUM(total_points) AS total_local_partnership_points
    FROM tb_local_partner WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa8 .= " AND created_year = ?";
}

$stmt_sdg17_ppa8 = $conn->prepare($sql_sdg17_ppa8);
if (!empty($selectedYear)) {
    $stmt_sdg17_ppa8->bind_param("i", $selectedYear);
}
$stmt_sdg17_ppa8->execute();
$result_sdg17_ppa8 = $stmt_sdg17_ppa8->get_result();

$total_local_partnerships = $total_local_partnership_points = 0;
if ($result_sdg17_ppa8 && $result_sdg17_ppa8->num_rows > 0) {
    $row = $result_sdg17_ppa8->fetch_assoc();
    $total_local_partnerships = $row['total_local_partnerships'] ?? 0;
    $total_local_partnership_points = $row['total_local_partnership_points'] ?? 0;
}
$stmt_sdg17_ppa8->close();

//======================= Local Partnership Details ==========================
$sql_sdg17_ppa8_details = "
SELECT local_id, title_partnership, description, total_cost, fund_source
FROM tb_local_partner_content WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa8_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg17_ppa8_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_sdg17_ppa8_details = $stmt->get_result();

// Initialize an array to store local partnership details
$local_partnerships = [];
if ($result_sdg17_ppa8_details && $result_sdg17_ppa8_details->num_rows > 0) {
    while ($row = $result_sdg17_ppa8_details->fetch_assoc()) {
        $local_partnerships[] = [
            'id' => $row['local_id'],
            'title' => $row['title_partnership'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 17.5.2 Number of international partnerships =================================================
// Fetch total international partnerships and points
$sql_sdg17_ppa9 = "SELECT 
    SUM(total_inter_partner) AS total_inter_partners, 
    SUM(total_points) AS total_inter_partner_points
    FROM tb_inter_partner WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa9 .= " AND created_year = ?";
}

$stmt_sdg17_ppa9 = $conn->prepare($sql_sdg17_ppa9);
if (!empty($selectedYear)) {
    $stmt_sdg17_ppa9->bind_param("i", $selectedYear);
}
$stmt_sdg17_ppa9->execute();
$result_sdg17_ppa9 = $stmt_sdg17_ppa9->get_result();

$total_inter_partners = $total_inter_partner_points = 0;
if ($result_sdg17_ppa9 && $result_sdg17_ppa9->num_rows > 0) {
    $row = $result_sdg17_ppa9->fetch_assoc();
    $total_inter_partners = $row['total_inter_partners'] ?? 0;
    $total_inter_partner_points = $row['total_inter_partner_points'] ?? 0;
}
$stmt_sdg17_ppa9->close();

//======================= International Partnership Details ==========================
$sql_sdg17_ppa9_details = "
SELECT inter_id, title_partnership, description, total_cost, fund_source
FROM tb_inter_partner_content WHERE sdg_ID = 17 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg17_ppa9_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg17_ppa9_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_sdg17_ppa9_details = $stmt->get_result();

// Initialize an array to store international partnership details
$inter_partnerships = [];
if ($result_sdg17_ppa9_details && $result_sdg17_ppa9_details->num_rows > 0) {
    while ($row = $result_sdg17_ppa9_details->fetch_assoc()) {
        $inter_partnerships[] = [
            'id' => $row['inter_id'],
            'title' => $row['title_partnership'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 17.5 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 101
        AND sdg_ID = 17 AND $campusCondition
    ";
} else {
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 5), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 101
        AND sdg_ID = 17 AND $campusCondition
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

