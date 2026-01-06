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

// Debug: Log campus filtering for troubleshooting
// error_log("SDG14 Backend Debug - Campus: $campus, Condition: $campusCondition");

// Fetch total research points for Life Below Water (SDG 14)
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sqlCountLifeBelowWater = "SELECT
            SUM(research_on_life_below_water) AS total_research_on_water,
            ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS total_research_points
        FROM tb_research_content
        WHERE sdg_ID = 14 AND $campusCondition";
} else {
    $sqlCountLifeBelowWater = "SELECT
            SUM(research_on_life_below_water) AS total_research_on_water,
            COALESCE(LEAST(SUM(total_points), 25), 0) AS total_research_points
        FROM tb_research_content
        WHERE sdg_ID = 14 AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sqlCountLifeBelowWater .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountLifeBelowWater);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultWater = $stmt->get_result();

$total_research_on_water = $total_research_points = 0;
if ($countResultWater && $countResultWater->num_rows > 0) {
    $countRow = $countResultWater->fetch_assoc();
    $total_research_on_water = $countRow['total_research_on_water'] ?? 0;
    $total_research_points = $countRow['total_research_points'] ?? 0;
}
$stmt->close();

// Fetch research details for Life Below Water (SDG 14)
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg14_research = "SELECT rc.research_on_life_below_water,
    rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 14 AND $researchCampusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg14_research = [];
if ($sdg14_research_result && $sdg14_research_result->num_rows > 0) {
    while ($row = $sdg14_research_result->fetch_assoc()) {
        $sdg14_research[] = [
            'id' => $row['research_id'] ?? null,
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//======================================================= 14.2.1 Fresh-water ecosystems (community outreach) =================================================
// Fetch total educational programs for freshwater ecosystems (SDG 14, Subindicator 14.2.1)
$sql_sdg14_ppa1 = "SELECT 
    SUM(total_educational_programs_freshwater_ecosystems) AS total_educational_programs, 
    SUM(total_points) AS ppa1_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 14 AND subindicator_no = '14.2.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa1 .= " AND created_year = ?";
}

$stmt_sdg14_ppa1 = $conn->prepare($sql_sdg14_ppa1);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa1->execute();

$count_sdg14_ppa1 = $stmt_sdg14_ppa1->get_result();

$total_educational_programs = $ppa1_total_points = 0;
if ($count_sdg14_ppa1 && $count_sdg14_ppa1->num_rows > 0) {
    $countRow = $count_sdg14_ppa1->fetch_assoc();
    $total_educational_programs = $countRow['total_educational_programs'] ?? 0;
    $ppa1_total_points = $countRow['ppa1_total_points'] ?? 0;
}
$stmt_sdg14_ppa1->close();

//======================= PPA1 content==========================

$sql_sdg14_ppa1_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '14.2.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa1_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa1_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa1_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg14_ppa1_details = [];
if ($sdg14_ppa1_details_result && $sdg14_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa1_details_result->fetch_assoc()) {
        $sdg14_ppa1_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 14.2.2 Sustainable fisheries (community outreach) =================================================
// Fetch total educational programs for sustainable fisheries (SDG 14, Subindicator 14.2.2)
$sql_sdg14_ppa2 = "SELECT 
    SUM(total_educational_programs_sustainable_fisheries) AS total_educational_programs_fish, 
    SUM(total_points) AS ppa2_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 14 AND subindicator_no = '14.2.2' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa2 .= " AND created_year = ?";
}

$stmt_sdg14_ppa2 = $conn->prepare($sql_sdg14_ppa2);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa2->execute();

$count_sdg14_ppa2 = $stmt_sdg14_ppa2->get_result();

$total_educational_programs_fish = $ppa2_total_points = 0;
if ($count_sdg14_ppa2 && $count_sdg14_ppa2->num_rows > 0) {
    $countRow = $count_sdg14_ppa2->fetch_assoc();
    $total_educational_programs_fish = $countRow['total_educational_programs_fish'] ?? 0;
    $ppa2_total_points = $countRow['ppa2_total_points'] ?? 0;
}
$stmt_sdg14_ppa2->close();

//======================= PPA2 content==========================

$sql_sdg14_ppa2_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '14.2.2' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa2_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa2_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa2_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg14_ppa2_details = [];
if ($sdg14_ppa2_details_result && $sdg14_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa2_details_result->fetch_assoc()) {
        $sdg14_ppa2_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 14.2.3 Overfishing (community outreach) =================================================
// Fetch total educational programs for overfishing (SDG 14, Subindicator 14.2.3)
$sql_sdg14_ppa3 = "SELECT 
    SUM(total_educational_programs_overfishing) AS total_educational_programs_over, 
    SUM(total_points) AS ppa3_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 14 AND subindicator_no = '14.2.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa3 .= " AND created_year = ?";
}

$stmt_sdg14_ppa3 = $conn->prepare($sql_sdg14_ppa3);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa3->execute();

$count_sdg14_ppa3 = $stmt_sdg14_ppa3->get_result();

$total_educational_programs_ovr = $ppa3_total_points = 0;
if ($count_sdg14_ppa3 && $count_sdg14_ppa3->num_rows > 0) {
    $countRow = $count_sdg14_ppa3->fetch_assoc();
    $total_educational_programs_ovr = $countRow['total_educational_programs_over'] ?? 0;
    $ppa3_total_points = $countRow['ppa3_total_points'] ?? 0;
    // error_log("SDG14 Debug - 14.2.3 Overfishing: rows=" . $count_sdg14_ppa3->num_rows . ", total=" . $total_educational_programs_ovr);
} else {
    // error_log("SDG14 Debug - 14.2.3 Overfishing: No rows found for campus condition: $campusCondition");
}
$stmt_sdg14_ppa3->close();

//======================= PPA3 content==========================

$sql_sdg14_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '14.2.3' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa3_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa3_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa3_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg14_ppa3_details = [];
if ($sdg14_ppa3_details_result && $sdg14_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa3_details_result->fetch_assoc()) {
        $sdg14_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//============================== 14.2 total points ===================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 84
        AND sdg_ID = 14 AND $campusCondition
    ";
} else {
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 15), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 84
        AND sdg_ID = 14 AND $campusCondition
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

//======================================================= 14.3.1 Conservation of Oceans (community outreach) =================================================
// Fetch total PPAs for ocean conservation (SDG 14, Subindicator 14.3.1)
$sql_sdg14_ppa4 = "SELECT 
    SUM(total_ppas_conservation_oceans) AS total_ppas_conservation, 
    SUM(total_points) AS ppa4_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 14 AND subindicator_no = '14.3.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa4 .= " AND created_year = ?";
}

$stmt_sdg14_ppa4 = $conn->prepare($sql_sdg14_ppa4);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa4->execute();

$count_sdg14_ppa4 = $stmt_sdg14_ppa4->get_result();

$total_ppas_conservation = $ppa4_total_points = 0;
if ($count_sdg14_ppa4 && $count_sdg14_ppa4->num_rows > 0) {
    $countRow = $count_sdg14_ppa4->fetch_assoc();
    $total_ppas_conservation = $countRow['total_ppas_conservation'] ?? 0;
    $ppa4_total_points = $countRow['ppa4_total_points'] ?? 0;
}
$stmt_sdg14_ppa4->close();

//======================= PPA4 content==========================

$sql_sdg14_ppa4_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '14.3.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa4_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa4_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa4_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg14_ppa4_details = [];
if ($sdg14_ppa4_details_result && $sdg14_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa4_details_result->fetch_assoc()) {
        $sdg14_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=======================================================14.3.2 Food from aquatic ecosystems (policy) =================================================
// Fetch total policies, total PPA, and total points from tb_aquafood_policy
$sql_sdg14_ppa5 = "SELECT 
    SUM(total_policies) AS total_policies, 
    SUM(total_ppa) AS total_ppa5, 
    SUM(total_points) AS ppa5_total_points
    FROM tb_aquafood_policy WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa5 .= " AND created_year = ?";
}

$stmt_sdg14_ppa5 = $conn->prepare($sql_sdg14_ppa5);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa5->execute();

$count_sdg14_ppa5 = $stmt_sdg14_ppa5->get_result();

$total_policies = $total_ppa5 = $ppa5_total_points = 0;
if ($count_sdg14_ppa5 && $count_sdg14_ppa5->num_rows > 0) {
    $countRow = $count_sdg14_ppa5->fetch_assoc();
    $total_policies = $countRow['total_policies'] ?? 0;
    $total_ppa5 = $countRow['total_ppa5'] ?? 0;
    $ppa5_total_points = $countRow['ppa5_total_points'] ?? 0;
}
$stmt_sdg14_ppa5->close();

//======================= PPA5 Content ==========================

$sql_sdg14_ppa5_details = "
SELECT content_id, aquafood_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_aquafood_policy_content WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa5_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa5_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa5_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg14_ppa5_details = [];
if ($sdg14_ppa5_details_result && $sdg14_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa5_details_result->fetch_assoc()) {
        $sdg14_ppa5_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 14.3.3 Maintain Ecosystems & Biodiversity (community outreach) =================================================
// Fetch total PPAs for maintaining ecosystems and biodiversity (Subindicator 14.3.3)
$sql_sdg14_ppa6 = "SELECT 
    SUM(total_ppas_maintain_ecosystems_biodiversity) AS total_ppas_maintain_ecosystems, 
    SUM(total_points) AS ppa6_total_points
    FROM tb_ppa_contents
    WHERE subindicator_no = '14.3.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa6 .= " AND created_year = ?";
}

$stmt_sdg14_ppa6 = $conn->prepare($sql_sdg14_ppa6);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa6->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa6->execute();

$count_sdg14_ppa6 = $stmt_sdg14_ppa6->get_result();

$total_ppas_maintain_ecosystems = $ppa6_total_points = 0;
if ($count_sdg14_ppa6 && $count_sdg14_ppa6->num_rows > 0) {
    $countRow = $count_sdg14_ppa6->fetch_assoc();
    $total_ppas_maintain_ecosystems = $countRow['total_ppas_maintain_ecosystems'] ?? 0;
    $ppa6_total_points = $countRow['ppa6_total_points'] ?? 0;
}
$stmt_sdg14_ppa6->close();

//======================= PPA6 content ==========================

$sql_sdg14_ppa6_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '14.3.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa6_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa6_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa6_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg14_ppa6_details = [];
if ($sdg14_ppa6_details_result && $sdg14_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa6_details_result->fetch_assoc()) {
        $sdg14_ppa6_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//===============================================14.3.4 Technologies towards aquatic ecosystem damage prevention (direct work) =================================================
// Fetch total minimized damage and points
$sql_sdg14_ppa7 = "SELECT 
    SUM(minimize_damage) AS total_minimize_damage, 
    SUM(total_points) AS ppa7_total_points
    FROM tb_mini_damage WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa7 .= " AND created_year = ?";
}

$stmt_sdg14_ppa7 = $conn->prepare($sql_sdg14_ppa7);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa7->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa7->execute();

$count_sdg14_ppa7 = $stmt_sdg14_ppa7->get_result();

$total_minimize_damage = $ppa7_total_points = 0;
if ($count_sdg14_ppa7 && $count_sdg14_ppa7->num_rows > 0) {
    $countRow = $count_sdg14_ppa7->fetch_assoc();
    $total_minimize_damage = $countRow['total_minimize_damage'] ?? 0;
    $ppa7_total_points = $countRow['ppa7_total_points'] ?? 0;
}
$stmt_sdg14_ppa7->close();

//======================= PPA7 Content ==========================

$sql_sdg14_ppa7_details = "
SELECT dmg_content_id, title_ppa, description, total_cost, fund_source
FROM tb_mini_damage_content WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa7_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa7_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa7_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg14_ppa7_details = [];
if ($sdg14_ppa7_details_result && $sdg14_ppa7_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa7_details_result->fetch_assoc()) {
        $sdg14_ppa7_details[] = [
            'id' => $row['dmg_content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 14.3 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 85
        AND sdg_ID = 14 AND $campusCondition
    ";
} else {
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 20), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 85
        AND sdg_ID = 14 AND $campusCondition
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

//=====================================14.4.1 Water discharge guidelines and standards =================================================
// Majority voting helper for water discharge quality status
function getMajorityWaterQualityStatus($conn, $year, $campus)
{
    // Build campus list based on selection
    $campusList = [];
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        $campusList = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campusList = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    } elseif ($campus !== 'CSD' && !empty($campus)) {
        $campusList = [$campus];
    }

    // Build SQL
    $params = [];
    $types = '';
    $sql = "SELECT has_quality FROM tb_water_discharge WHERE sdg_ID = 14";

    // Campus filter
    if (!empty($campusList)) {
        $placeholders = implode(',', array_fill(0, count($campusList), '?'));
        $sql .= " AND campus IN ($placeholders)";
        $params = array_merge($params, $campusList);
        $types .= str_repeat('s', count($campusList));
    }

    // Year filter
    if (!empty($year)) {
        $sql .= " AND created_year = ?";
        $params[] = (string)$year;
        $types .= 's';
    }

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $yesCount = 0;
    $noCount = 0;
    while ($row = $result->fetch_assoc()) {
        $val = strtoupper(trim((string)$row['has_quality']));
        if ($val === 'YES') { $yesCount++; }
        elseif ($val === 'NO') { $noCount++; }
    }
    $stmt->close();

    // Apply rule: tie => Yes; otherwise majority; 3 No vs 2 Yes handled by majority
    if ($yesCount >= $noCount) {
        return $yesCount + $noCount === 0 ? 'N/A' : 'Yes';
    }
    return 'No';
}

// Fetch total water discharge quality data (uses majority voting for status)
// Retain totals for PPAs/points separately if needed elsewhere
$ppa8_water_quality = getMajorityWaterQualityStatus($conn, $selectedYear, $campus);

$sql_sdg14_ppa8 = "SELECT 
    SUM(total_ppa) AS ppa8_total_ppa, 
    SUM(total_points) AS ppa8_total_points
    FROM tb_water_discharge WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa8 .= " AND created_year = ?";
}

$stmt_sdg14_ppa8 = $conn->prepare($sql_sdg14_ppa8);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa8->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa8->execute();

$count_sdg14_ppa8 = $stmt_sdg14_ppa8->get_result();

$ppa8_total_ppa = $ppa8_total_points = 0;
if ($count_sdg14_ppa8 && $count_sdg14_ppa8->num_rows > 0) {
    $countRow = $count_sdg14_ppa8->fetch_assoc();
    $ppa8_total_ppa = $countRow['ppa8_total_ppa'] ?? 0;
    $ppa8_total_points = $countRow['ppa8_total_points'] ?? 0;
}
$stmt_sdg14_ppa8->close();

//======================= PPA8 Content ==========================

$sql_sdg14_ppa8_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_water_discharge_content WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa8_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa8_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa8_details_result = $stmt->get_result();

// Initialize an array to hold details
$ppa8_details = [];
if ($sdg14_ppa8_details_result && $sdg14_ppa8_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa8_details_result->fetch_assoc()) {
        $ppa8_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//==========================================14.4.2 Action plan to reducing plastic waste=================================================
// Majority voting helper for plastic waste reduction policy status
function getMajorityPlasticWasteActionStatus($conn, $year, $campus)
{
    $campusList = [];
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        $campusList = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campusList = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    } elseif ($campus !== 'CSD' && !empty($campus)) {
        $campusList = [$campus];
    }

    $params = [];
    $types = '';
    $sql = "SELECT has_action FROM tb_plastic_waste WHERE sdg_ID = 14";

    if (!empty($campusList)) {
        $placeholders = implode(',', array_fill(0, count($campusList), '?'));
        $sql .= " AND campus IN ($placeholders)";
        $params = array_merge($params, $campusList);
        $types .= str_repeat('s', count($campusList));
    }

    if (!empty($year)) {
        $sql .= " AND created_year = ?";
        $params[] = (string)$year;
        $types .= 's';
    }

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $yesCount = 0; $noCount = 0;
    while ($row = $result->fetch_assoc()) {
        $val = strtoupper(trim((string)$row['has_action']));
        if ($val === 'YES') { $yesCount++; }
        elseif ($val === 'NO') { $noCount++; }
    }
    $stmt->close();

    if ($yesCount + $noCount === 0) { return 'N/A'; }
    return ($yesCount >= $noCount) ? 'Yes' : 'No';
}

// Fetch total plastic waste management data (use majority for action status)
$ppa9_plastic_waste_action = getMajorityPlasticWasteActionStatus($conn, $selectedYear, $campus);
$sql_sdg14_ppa9 = "SELECT 
    SUM(total_pps) AS ppa9_total_pps, 
    SUM(total_points) AS ppa9_total_points
    FROM tb_plastic_waste WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa9 .= " AND created_year = ?";
}

$stmt_sdg14_ppa9 = $conn->prepare($sql_sdg14_ppa9);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa9->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa9->execute();

$count_sdg14_ppa9 = $stmt_sdg14_ppa9->get_result();

$ppa9_total_pps = $ppa9_total_points = 0;
if ($count_sdg14_ppa9 && $count_sdg14_ppa9->num_rows > 0) {
    $countRow = $count_sdg14_ppa9->fetch_assoc();
    $ppa9_total_pps = $countRow['ppa9_total_pps'] ?? 0;
    $ppa9_total_points = $countRow['ppa9_total_points'] ?? 0;
}
$stmt_sdg14_ppa9->close();

//======================= PPA9 Content ==========================

$sql_sdg14_ppa9_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_plastic_waste_content WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa9_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa9_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa9_details_result = $stmt->get_result();

// Initialize an array to hold details
$ppa9_details = [];
if ($sdg14_ppa9_details_result && $sdg14_ppa9_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa9_details_result->fetch_assoc()) {
        $ppa9_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=======================================================14.4.3 Reducing marine pollution (policy) =================================================
// Majority voting helper for marine pollution policy status
function getMajorityMarinePollutionPolicyStatus($conn, $year, $campus)
{
    $campusList = [];
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        $campusList = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campusList = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    } elseif ($campus !== 'CSD' && !empty($campus)) {
        $campusList = [$campus];
    }

    $params = [];
    $types = '';
    $sql = "SELECT marine_policy FROM tb_marine_pollution WHERE sdg_ID = 14";

    if (!empty($campusList)) {
        $placeholders = implode(',', array_fill(0, count($campusList), '?'));
        $sql .= " AND campus IN ($placeholders)";
        $params = array_merge($params, $campusList);
        $types .= str_repeat('s', count($campusList));
    }

    if (!empty($year)) {
        $sql .= " AND created_year = ?";
        $params[] = (string)$year;
        $types .= 's';
    }

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $yes = 0; $no = 0;
    while ($row = $result->fetch_assoc()) {
        $v = strtoupper(trim((string)$row['marine_policy']));
        if ($v === 'YES') $yes++; elseif ($v === 'NO') $no++;
    }
    $stmt->close();

    if ($yes + $no === 0) return 'N/A';
    return ($yes >= $no) ? 'Yes' : 'No';
}

// Fetch total marine pollution policy data (use majority for status)
$ppa10_marine_pollution_policy = getMajorityMarinePollutionPolicyStatus($conn, $selectedYear, $campus);
$sql_sdg14_ppa10 = "SELECT 
    SUM(total_policy) AS ppa10_total_policy, 
    SUM(total_points) AS ppa10_total_points
    FROM tb_marine_pollution WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa10 .= " AND created_year = ?";
}

$stmt_sdg14_ppa10 = $conn->prepare($sql_sdg14_ppa10);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa10->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa10->execute();

$count_sdg14_ppa10 = $stmt_sdg14_ppa10->get_result();

$ppa10_total_policy = $ppa10_total_points = 0;
if ($count_sdg14_ppa10 && $count_sdg14_ppa10->num_rows > 0) {
    $countRow = $count_sdg14_ppa10->fetch_assoc();
    $ppa10_total_policy = $countRow['ppa10_total_policy'] ?? 0;
    $ppa10_total_points = $countRow['ppa10_total_points'] ?? 0;
}
$stmt_sdg14_ppa10->close();

//======================= PPA10 Content ==========================

$sql_sdg14_ppa10_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_marine_pollution_content WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa10_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa10_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa10_details_result = $stmt->get_result();

// Initialize an array to hold details
$ppa10_details = [];
if ($sdg14_ppa10_details_result && $sdg14_ppa10_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa10_details_result->fetch_assoc()) {
        $ppa10_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 7.4 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 86
        AND sdg_ID = 14 AND $campusCondition
    ";
} else {
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 15), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 86
        AND sdg_ID = 14 AND $campusCondition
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

//======================================================= 14.5.1 Minimizing alteration of aquatic ecosystems (plan) =================================================
// Majority voting helper for alteration plan status
function getMajorityAlterationPlanStatus($conn, $year, $campus)
{
    $campusList = [];
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        $campusList = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campusList = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    } elseif ($campus !== 'CSD' && !empty($campus)) {
        $campusList = [$campus];
    }

    $params = [];
    $types = '';
    $sql = "SELECT alteration_plan FROM tb_alt_aquatic WHERE sdg_ID = 14";

    if (!empty($campusList)) {
        $placeholders = implode(',', array_fill(0, count($campusList), '?'));
        $sql .= " AND campus IN ($placeholders)";
        $params = array_merge($params, $campusList);
        $types .= str_repeat('s', count($campusList));
    }

    if (!empty($year)) {
        $sql .= " AND created_year = ?";
        $params[] = (string)$year;
        $types .= 's';
    }

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $yes = 0; $no = 0;
    while ($row = $result->fetch_assoc()) {
        $v = strtoupper(trim((string)$row['alteration_plan']));
        if ($v === 'YES') $yes++; elseif ($v === 'NO') $no++;
    }
    $stmt->close();

    if ($yes + $no === 0) return 'N/A';
    return ($yes >= $no) ? 'Yes' : 'No';
}

// Majority voting helper for watershed management strategy (14.5.5)
function getMajorityWatershedStrategyStatus($conn, $year, $campus)
{
    $campusList = [];
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        $campusList = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        $campusList = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    } elseif ($campus !== 'CSD' && !empty($campus)) {
        $campusList = [$campus];
    }

    $params = [];
    $types = '';
    $sql = "SELECT aquatic_diversity FROM tb_water_manage WHERE sdg_ID = 14";

    if (!empty($campusList)) {
        $placeholders = implode(',', array_fill(0, count($campusList), '?'));
        $sql .= " AND campus IN ($placeholders)";
        $params = array_merge($params, $campusList);
        $types .= str_repeat('s', count($campusList));
    }

    if (!empty($year)) {
        $sql .= " AND created_year = ?";
        $params[] = (string)$year;
        $types .= 's';
    }

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $yesCount = 0;
    $noCount = 0;
    while ($row = $result->fetch_assoc()) {
        $val = strtoupper(trim((string)$row['aquatic_diversity']));
        if ($val === 'YES') { $yesCount++; }
        elseif ($val === 'NO') { $noCount++; }
    }
    $stmt->close();

    if ($yesCount + $noCount === 0) {
        return 'N/A';
    }
    return ($yesCount >= $noCount) ? 'Yes' : 'No';
}

// Fetch total aquatic alteration plan data (use majority for status)
$alteration_plan = getMajorityAlterationPlanStatus($conn, $selectedYear, $campus);
$sql_alt_aquatic = "SELECT 
    SUM(total_points) AS total_aquatic_points
    FROM tb_alt_aquatic WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_alt_aquatic .= " AND created_year = ?";
}

$stmt_alt_aquatic = $conn->prepare($sql_alt_aquatic);

if (!empty($selectedYear)) {
    $stmt_alt_aquatic->bind_param("i", $selectedYear);
}
$stmt_alt_aquatic->execute();

$count_alt_aquatic = $stmt_alt_aquatic->get_result();

$total_aquatic_points = 0;
if ($count_alt_aquatic && $count_alt_aquatic->num_rows > 0) {
    $countRow = $count_alt_aquatic->fetch_assoc();
    $total_aquatic_points = $countRow['total_aquatic_points'] ?? 0;
}
$stmt_alt_aquatic->close();

//======================================================= 14.5.2 Monitoring Aquatic Ecosystems =================================================
// Fetch total monitoring PPAs for aquatic ecosystems (SDG 14, Subindicator 14.5.2)
$sql_sdg14_ppa11 = "SELECT 
    SUM(total_monitoring_ppas_aquatic_ecosystems) AS total_monitoring_ppas, 
    SUM(total_points) AS ppa11_total_points
    FROM tb_ppa_contents
    WHERE subindicator_no = '14.5.2' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa11 .= " AND created_year = ?";
}

$stmt_sdg14_ppa11 = $conn->prepare($sql_sdg14_ppa11);

if (!empty($selectedYear)) {
    $stmt_sdg14_ppa11->bind_param("i", $selectedYear);
}
$stmt_sdg14_ppa11->execute();

$count_sdg14_ppa11 = $stmt_sdg14_ppa11->get_result();

$total_monitoring_ppas = $ppa11_total_points = 0;
if ($count_sdg14_ppa11 && $count_sdg14_ppa11->num_rows > 0) {
    $countRow = $count_sdg14_ppa11->fetch_assoc();
    $total_monitoring_ppas = $countRow['total_monitoring_ppas'] ?? 0;
    $ppa11_total_points = $countRow['ppa11_total_points'] ?? 0;
}
$stmt_sdg14_ppa11->close();

//======================= PPA11 content==========================

$sql_sdg14_ppa11_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '14.5.2' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg14_ppa11_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg14_ppa11_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg14_ppa11_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg14_ppa11_details = [];
if ($sdg14_ppa11_details_result && $sdg14_ppa11_details_result->num_rows > 0) {
    while ($row = $sdg14_ppa11_details_result->fetch_assoc()) {
        $sdg14_ppa11_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//=======================================================14.5.3 Programmes towards good aquatic stewardship practices=================================================
// Fetch total projects and points from tb_aquatic_prog
$sql_ppa12 = "SELECT 
    SUM(total_proj) AS total_ppa12_projects, 
    SUM(total_points) AS ppa12_total_points
    FROM tb_aquatic_prog WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_ppa12 .= " AND created_year = ?";
}

$stmt_ppa12 = $conn->prepare($sql_ppa12);

if (!empty($selectedYear)) {
    $stmt_ppa12->bind_param("i", $selectedYear);
}
$stmt_ppa12->execute();

$count_ppa12 = $stmt_ppa12->get_result();

$total_ppa12_projects = $ppa12_total_points = 0;
if ($count_ppa12 && $count_ppa12->num_rows > 0) {
    $countRow = $count_ppa12->fetch_assoc();
    $total_ppa12_projects = $countRow['total_ppa12_projects'] ?? 0;
    $ppa12_total_points = $countRow['ppa12_total_points'] ?? 0;
}
$stmt_ppa12->close();

//======================= PPA12 Content ==========================

$sql_ppa12_details = "
SELECT content_id, project, short_decsription, tol_male, tol_female, total_cost, fund_source
FROM tb_aquatic_prog_content WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_ppa12_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_ppa12_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$ppa12_details_result = $stmt->get_result();

// Initialize an array to hold details
$ppa12_details = [];
if ($ppa12_details_result && $ppa12_details_result->num_rows > 0) {
    while ($row = $ppa12_details_result->fetch_assoc()) {
        $ppa12_details[] = [
            'id' => $row['content_id'],
            'project' => $row['project'],
            'description' => $row['short_decsription'],
            'male' => $row['tol_male'],
            'female' => $row['tol_female'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//======================================================= 14.5.4 Collaboration for shared aquatic ecosystems=================================================
// Fetch total collaborations and points from tb_aquatic_eco
$sql_ppa13 = "SELECT 
    SUM(total_collab) AS total_ppa13_collab, 
    SUM(total_points) AS ppa13_total_points
    FROM tb_aquatic_eco WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_ppa13 .= " AND created_year = ?";
}

$stmt_ppa13 = $conn->prepare($sql_ppa13);

if (!empty($selectedYear)) {
    $stmt_ppa13->bind_param("i", $selectedYear);
}
$stmt_ppa13->execute();

$count_ppa13 = $stmt_ppa13->get_result();

$total_ppa13_collab = $ppa13_total_points = 0;
if ($count_ppa13 && $count_ppa13->num_rows > 0) {
    $countRow = $count_ppa13->fetch_assoc();
    $total_ppa13_collab = $countRow['total_ppa13_collab'] ?? 0;
    $ppa13_total_points = $countRow['ppa13_total_points'] ?? 0;
}
$stmt_ppa13->close();

//======================= PPA13 Content ==========================

$sql_ppa13_details = "
SELECT aquatic_content_id, title_collab, short_description, total_cost, fund_source
FROM tb_aquatic_eco_content WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_ppa13_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_ppa13_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$ppa13_details_result = $stmt->get_result();

// Initialize an array to hold details
$ppa13_details = [];
if ($ppa13_details_result && $ppa13_details_result->num_rows > 0) {
    while ($row = $ppa13_details_result->fetch_assoc()) {
        $ppa13_details[] = [
            'id' => $row['aquatic_content_id'],
            'title' => $row['title_collab'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=======================================================14.5.5 Watershed management strategy =================================================
// Majority Yes/No for strategy and totals
$aquatic_diversity = getMajorityWatershedStrategyStatus($conn, $selectedYear, $campus);

// Fetch totals (strategies and points) aggregating across campus filter
$sql_water_manage_totals = "SELECT 
    SUM(total_strat) AS total_water_strat, 
    SUM(total_points) AS water_manage_total_points
    FROM tb_water_manage WHERE sdg_ID = 14 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_water_manage_totals .= " AND created_year = ?";
}

$stmt_water_manage_totals = $conn->prepare($sql_water_manage_totals);

if (!empty($selectedYear)) {
    $stmt_water_manage_totals->bind_param("i", $selectedYear);
}
$stmt_water_manage_totals->execute();

$count_water_manage_totals = $stmt_water_manage_totals->get_result();

$total_water_strat = $water_manage_total_points = 0;
if ($count_water_manage_totals && $count_water_manage_totals->num_rows > 0) {
    $countRow = $count_water_manage_totals->fetch_assoc();
    $total_water_strat = $countRow['total_water_strat'] ?? 0;
    $water_manage_total_points = $countRow['water_manage_total_points'] ?? 0;
}
$stmt_water_manage_totals->close();

//==================================== 14.5 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 87
        AND sdg_ID = 14 AND $campusCondition
    ";
} else {
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 5), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 87
        AND sdg_ID = 14 AND $campusCondition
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