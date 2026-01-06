<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once '../../../process/server/conn.php';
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

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sqlCountClimateAction = "SELECT
            SUM(research_on_climate_action) AS total_research_on_climate_action,
            ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS total_climate_action_points
        FROM tb_research_content
        WHERE sdg_ID = 13 AND $campusCondition";
} else {
    $sqlCountClimateAction = "SELECT
            SUM(research_on_climate_action) AS total_research_on_climate_action,
            COALESCE(LEAST(SUM(total_points), 25), 0) AS total_climate_action_points
        FROM tb_research_content
        WHERE sdg_ID = 13 AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sqlCountClimateAction .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountClimateAction);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultClimateAction = $stmt->get_result();

$total_research_on_climate_action = $total_climate_action_points = 0;
if ($countResultClimateAction && $countResultClimateAction->num_rows > 0) {
    $countRow = $countResultClimateAction->fetch_assoc();
    $total_research_on_climate_action = $countRow['total_research_on_climate_action'] ?? 0;
    $total_climate_action_points = $countRow['total_climate_action_points'] ?? 0;
}
$stmt->close();


//=====================research content
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg13_research = "SELECT rc.research_on_climate_action,
    rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 13 AND $researchCampusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg13_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg13_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg13_research = [];
if ($sdg13_research_result && $sdg13_research_result->num_rows > 0) {
    while ($row = $sdg13_research_result->fetch_assoc()) {
        $sdg13_research[] = [
            'id' => $row['research_id'] ?? null,
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//============================================================= 13.2.1 Low carbon energy tracking and usage=============

$sql_low_carbon = "SELECT 
                        SUM(gen_jan) AS gen_jan,
                        SUM(gen_feb) AS gen_feb,
                        SUM(gen_mar) AS gen_mar,
                        SUM(gen_apr) AS gen_apr,
                        SUM(gen_may) AS gen_may,
                        SUM(gen_jun) AS gen_jun,
                        SUM(gen_jul) AS gen_jul,
                        SUM(gen_aug) AS gen_aug,
                        SUM(gen_sep) AS gen_sep,
                        SUM(gen_oct) AS gen_oct,
                        SUM(gen_nov) AS gen_nov,
                        SUM(gen_dec) AS gen_dec,
                        SUM(uti_jan) AS uti_jan,
                        SUM(uti_feb) AS uti_feb,
                        SUM(uti_mar) AS uti_mar,
                        SUM(uti_apr) AS uti_apr,
                        SUM(uti_may) AS uti_may,
                        SUM(uti_jun) AS uti_jun,
                        SUM(uti_jul) AS uti_jul,
                        SUM(uti_aug) AS uti_aug,
                        SUM(uti_sep) AS uti_sep,
                        SUM(uti_oct) AS uti_oct,
                        SUM(uti_nov) AS uti_nov,
                        SUM(uti_dec) AS uti_dec,
                        SUM(total_carb_sources) AS total_carb_sources,
                        SUM(total_carb_utilized) AS total_carb_utilized,
                        SUM(total_consump) AS total_consump,
                        AVG(precent_energy) AS avg_percent_energy,
                        SUM(total_points) AS low_total_points
                    FROM tb_low_carbon WHERE sdg_ID = 13 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_low_carbon .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_low_carbon);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_low_carbon = $stmt->get_result();

// Initialize variables
$gen_jan = $gen_feb = $gen_mar = $gen_apr = $gen_may = $gen_jun = 0;
$gen_jul = $gen_aug = $gen_sep = $gen_oct = $gen_nov = $gen_dec = 0;
$uti_jan = $uti_feb = $uti_mar = $uti_apr = $uti_may = $uti_jun = 0;
$uti_jul = $uti_aug = $uti_sep = $uti_oct = $uti_nov = $uti_dec = 0;
$total_carb_sources = $total_carb_utilized = $total_consump = 0;
$avg_percent_energy = $low_carbon_total_pts = 0;

if ($count_low_carbon && $count_low_carbon->num_rows > 0) {
    $countRow = $count_low_carbon->fetch_assoc();
    
    $gen_jan = $countRow['gen_jan'] ?? 0;
    $gen_feb = $countRow['gen_feb'] ?? 0;
    $gen_mar = $countRow['gen_mar'] ?? 0;
    $gen_apr = $countRow['gen_apr'] ?? 0;
    $gen_may = $countRow['gen_may'] ?? 0;
    $gen_jun = $countRow['gen_jun'] ?? 0;
    $gen_jul = $countRow['gen_jul'] ?? 0;
    $gen_aug = $countRow['gen_aug'] ?? 0;
    $gen_sep = $countRow['gen_sep'] ?? 0;
    $gen_oct = $countRow['gen_oct'] ?? 0;
    $gen_nov = $countRow['gen_nov'] ?? 0;
    $gen_dec = $countRow['gen_dec'] ?? 0;

    $uti_jan = $countRow['uti_jan'] ?? 0;
    $uti_feb = $countRow['uti_feb'] ?? 0;
    $uti_mar = $countRow['uti_mar'] ?? 0;
    $uti_apr = $countRow['uti_apr'] ?? 0;
    $uti_may = $countRow['uti_may'] ?? 0;
    $uti_jun = $countRow['uti_jun'] ?? 0;
    $uti_jul = $countRow['uti_jul'] ?? 0;
    $uti_aug = $countRow['uti_aug'] ?? 0;
    $uti_sep = $countRow['uti_sep'] ?? 0;
    $uti_oct = $countRow['uti_oct'] ?? 0;
    $uti_nov = $countRow['uti_nov'] ?? 0;
    $uti_dec = $countRow['uti_dec'] ?? 0;

    $total_carb_sources = $countRow['total_carb_sources'] ?? 0;
    $total_carb_utilized = $countRow['total_carb_utilized'] ?? 0;
    $total_consump = $countRow['total_consump'] ?? 0;
    $avg_percent_energy = $countRow['avg_percent_energy'] ?? 0;
    $low_carbon_total_pts = $countRow['low_total_points'] ?? 0;
}
$stmt->close();

//============================== 13.2 total points =====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 79
        AND sdg_ID = 13 AND $campusCondition
    ";
} else {
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 15), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 79
        AND sdg_ID = 13 AND $campusCondition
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


//============================================================= 13.3.1 Local education programme on climate =============

$sql_sdg13_ppa1 = "SELECT 
    SUM(total_local_education_climate_change) AS total_local_education_climate_change, 
    SUM(total_points) AS ppa1_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 13 AND subindicator_no = '13.3.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa1 .= " AND created_year = ?";
}

$stmt_sdg13_ppa1 = $conn->prepare($sql_sdg13_ppa1);

if (!empty($selectedYear)) {
    $stmt_sdg13_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg13_ppa1->execute();

$count_sdg13_ppa1 = $stmt_sdg13_ppa1->get_result();

$sdg13_ppa1_total_local_education_climate_change = $sdg13_ppa1_total_points = 0;
if ($count_sdg13_ppa1 && $count_sdg13_ppa1->num_rows > 0) {
    $countRow = $count_sdg13_ppa1->fetch_assoc();
    $sdg13_ppa1_total_local_education_climate_change = $countRow['total_local_education_climate_change'] ?? 0;
    $sdg13_ppa1_total_points = $countRow['ppa1_total_points'] ?? 0;
}
$stmt_sdg13_ppa1->close();


//======================= PPA1 Content ==========================

$sql_sdg13_ppa1_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '13.3.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa1_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg13_ppa1_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg13_ppa1_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg13_ppa1_details = [];
if ($sdg13_ppa1_details_result && $sdg13_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg13_ppa1_details_result->fetch_assoc()) {
        $sdg13_ppa1_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//============================================================= 13.3.2 Climate Action Plan, shared =============

$sql_climate = "SELECT SUM(total_points) AS climate_total_points FROM tb_climate_edu_evidence WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_climate .= " AND created_year = ?";
}

$stmt_climate = $conn->prepare($sql_climate);

if (!empty($selectedYear)) {
    $stmt_climate->bind_param("i", $selectedYear);
}
$stmt_climate->execute();

$count_climate = $stmt_climate->get_result();

$climate_total_points = 0;
if ($count_climate && $count_climate->num_rows > 0) {
    $countRow = $count_climate->fetch_assoc();
    $climate_total_points = $countRow['climate_total_points'] ?? 0;
}
$stmt_climate->close();

//============================================================= 13.3.3 Co-operative planning for climate change disasters =============

$sql_sdg13_ppa2 = "SELECT 
    SUM(total_partnerships_lgu_climate_change_disasters) AS total_partnerships_lgu_climate_change_disasters, 
    SUM(total_points) AS ppa2_total_points
    FROM tb_ppa_contents
    WHERE subindicator_no = '13.3.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa2 .= " AND created_year = ?";
}

$stmt_sdg13_ppa2 = $conn->prepare($sql_sdg13_ppa2);

if (!empty($selectedYear)) {
    $stmt_sdg13_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg13_ppa2->execute();

$count_sdg13_ppa2 = $stmt_sdg13_ppa2->get_result();

$sdg13_ppa2_total_partnerships = $sdg13_ppa2_total_points = 0;
if ($count_sdg13_ppa2 && $count_sdg13_ppa2->num_rows > 0) {
    $countRow = $count_sdg13_ppa2->fetch_assoc();
    $sdg13_ppa2_total_partnerships = $countRow['total_partnerships_lgu_climate_change_disasters'] ?? 0;
    $sdg13_ppa2_total_points = $countRow['ppa2_total_points'] ?? 0;
}
$stmt_sdg13_ppa2->close();

//======================= PPA2 Content ==========================

$sql_sdg13_ppa2_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '13.3.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa2_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg13_ppa2_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg13_ppa2_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg13_ppa2_details = [];
if ($sdg13_ppa2_details_result && $sdg13_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg13_ppa2_details_result->fetch_assoc()) {
        $sdg13_ppa2_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//============================================================= 13.3.4 Partnerships with LGUs on risk warning systems =============

$sql_sdg13_ppa3 = "SELECT 
    SUM(total_partnerships_lgu_risk_warning) AS total_partnerships_lgu_risk_warning, 
    SUM(total_points) AS ppa3_total_points
    FROM tb_ppa_contents
    WHERE subindicator_no = '13.3.4' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa3 .= " AND created_year = ?";
}

$stmt_sdg13_ppa3 = $conn->prepare($sql_sdg13_ppa3);

if (!empty($selectedYear)) {
    $stmt_sdg13_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg13_ppa3->execute();

$count_sdg13_ppa3 = $stmt_sdg13_ppa3->get_result();

$sdg13_ppa3_total_partnerships = $sdg13_ppa3_total_points = 0;
if ($count_sdg13_ppa3 && $count_sdg13_ppa3->num_rows > 0) {
    $countRow = $count_sdg13_ppa3->fetch_assoc();
    $sdg13_ppa3_total_partnerships = $countRow['total_partnerships_lgu_risk_warning'] ?? 0;
    $sdg13_ppa3_total_points = $countRow['ppa3_total_points'] ?? 0;
}
$stmt_sdg13_ppa3->close();

//======================= PPA3 Content ==========================

$sql_sdg13_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '13.3.4' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa3_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg13_ppa3_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg13_ppa3_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg13_ppa3_details = [];
if ($sdg13_ppa3_details_result && $sdg13_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg13_ppa3_details_result->fetch_assoc()) {
        $sdg13_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//============================================================= 13.3.5 Environmental education programs with NGOs =============

$sql_sdg13_ppa4 = "SELECT 
    SUM(total_ppas_environmental_education_ngos) AS total_ppas_environmental_education_ngos, 
    SUM(total_points) AS ppa4_total_points
    FROM tb_ppa_contents
    WHERE subindicator_no = '13.3.5' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa4 .= " AND created_year = ?";
}

$stmt_sdg13_ppa4 = $conn->prepare($sql_sdg13_ppa4);

if (!empty($selectedYear)) {
    $stmt_sdg13_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg13_ppa4->execute();

$count_sdg13_ppa4 = $stmt_sdg13_ppa4->get_result();

$sdg13_ppa4_total_education_ngos = $sdg13_ppa4_total_points = 0;
if ($count_sdg13_ppa4 && $count_sdg13_ppa4->num_rows > 0) {
    $countRow = $count_sdg13_ppa4->fetch_assoc();
    $sdg13_ppa4_total_education_ngos = $countRow['total_ppas_environmental_education_ngos'] ?? 0;
    $sdg13_ppa4_total_points = $countRow['ppa4_total_points'] ?? 0;
}
$stmt_sdg13_ppa4->close();

//======================= PPA4 Content ==========================

$sql_sdg13_ppa4_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '13.3.5' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa4_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg13_ppa4_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg13_ppa4_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg13_ppa4_details = [];
if ($sdg13_ppa4_details_result && $sdg13_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg13_ppa4_details_result->fetch_assoc()) {
        $sdg13_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//===============================  13.3 total points =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 80
        AND sdg_ID = 13 AND $campusCondition
    ";
} else {
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 40), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 80
        AND sdg_ID = 13 AND $campusCondition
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
//============================================================= 13.4.1 Disaster Risk Reduction and Management Programs =============

$sql_sdg13_ppa5 = "SELECT 
    SUM(total_ppas_drrm) AS total_ppas_drrm, 
    SUM(total_points) AS ppa5_total_points
    FROM tb_ppa_contents
    WHERE subindicator_no = '13.4.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa5 .= " AND created_year = ?";
}

$stmt_sdg13_ppa5 = $conn->prepare($sql_sdg13_ppa5);

if (!empty($selectedYear)) {
    $stmt_sdg13_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg13_ppa5->execute();

$count_sdg13_ppa5 = $stmt_sdg13_ppa5->get_result();

$sdg13_ppa5_total_drrm = $sdg13_ppa5_total_points = 0;
if ($count_sdg13_ppa5 && $count_sdg13_ppa5->num_rows > 0) {
    $countRow = $count_sdg13_ppa5->fetch_assoc();
    $sdg13_ppa5_total_drrm = $countRow['total_ppas_drrm'] ?? 0;
    $sdg13_ppa5_total_points = $countRow['ppa5_total_points'] ?? 0;
}
$stmt_sdg13_ppa5->close();

//======================= PPA5 Content ==========================

$sql_sdg13_ppa5_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '13.4.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg13_ppa5_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg13_ppa5_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg13_ppa5_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg13_ppa5_details = [];
if ($sdg13_ppa5_details_result && $sdg13_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg13_ppa5_details_result->fetch_assoc()) {
        $sdg13_ppa5_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//============================================================= 13.4.2 Available technology for DRRM =================================

$sql_avail_techno = "SELECT 
    SUM(total_avail_techno) AS total_avail_techno, 
    SUM(total_points) AS total_avail_techno_points
    FROM tb_avail_techno WHERE sdg_ID = 13 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_avail_techno .= " AND created_year = ?";
}

$stmt_avail_techno = $conn->prepare($sql_avail_techno);

if (!empty($selectedYear)) {
    $stmt_avail_techno->bind_param("i", $selectedYear);
}
$stmt_avail_techno->execute();

$count_avail_techno = $stmt_avail_techno->get_result();

$total_avail_techno = $total_avail_techno_points = 0;
if ($count_avail_techno && $count_avail_techno->num_rows > 0) {
    $countRow = $count_avail_techno->fetch_assoc();
    $total_avail_techno = $countRow['total_avail_techno'] ?? 0;
    $total_avail_techno_points = $countRow['total_avail_techno_points'] ?? 0;
}
$stmt_avail_techno->close();

//======================= Available Technology Content ==========================

$sql_avail_techno_details = "
SELECT techno_content_id, title_techno, short_description, total_cost, fund_source
FROM tb_avail_techno_content WHERE sdg_ID = 13 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_avail_techno_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_avail_techno_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$avail_techno_details_result = $stmt->get_result();

// Initialize an array to hold details
$avail_techno_details = [];
if ($avail_techno_details_result && $avail_techno_details_result->num_rows > 0) {
    while ($row = $avail_techno_details_result->fetch_assoc()) {
        $avail_techno_details[] = [
            'id' => $row['techno_content_id'],
            'title' => $row['title_techno'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//======================= 13.4 total points  ==========================

$disaster_points = 0;
$disaster_points_max = 10;

$base_disaster_points = $sdg13_ppa5_total_points + $total_avail_techno_points;

// Apply averaging/capping logic
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $disaster_points = round($base_disaster_points / $divisor, 2);
} else {
    $disaster_points = min($base_disaster_points, $disaster_points_max);
    $disaster_points = round($disaster_points, 2);
}


//=====================================13.4.3 Proportion of students living in disaster prone area===========
// Aggregate totals and averages across filtered records

// Sum of students in disaster-prone areas
$sql_stud_total = "SELECT SUM(total_students) AS total_students
    FROM tb_disaster_prone_data WHERE sdg_ID = 13 AND $campusCondition";
if (!empty($selectedYear)) {
    $sql_stud_total .= " AND created_year = ?";
}
$stmt_stud_total = $conn->prepare($sql_stud_total);
if (!empty($selectedYear)) {
    $stmt_stud_total->bind_param("i", $selectedYear);
}
$stmt_stud_total->execute();
$res_stud_total = $stmt_stud_total->get_result();
$total_prone_disasters = 0;
if ($res_stud_total && $res_stud_total->num_rows > 0) {
    $row = $res_stud_total->fetch_assoc();
    $total_prone_disasters = (int)($row['total_students'] ?? 0);
}
$stmt_stud_total->close();

// Average percentage of students in disaster-prone areas
$sql_stud_pct = "SELECT AVG(percentage_in_disaster_prone) AS avg_percentage
    FROM tb_disaster_prone_data WHERE sdg_ID = 13 AND $campusCondition";
if (!empty($selectedYear)) {
    $sql_stud_pct .= " AND created_year = ?";
}
$stmt_stud_pct = $conn->prepare($sql_stud_pct);
if (!empty($selectedYear)) {
    $stmt_stud_pct->bind_param("i", $selectedYear);
}
$stmt_stud_pct->execute();
$res_stud_pct = $stmt_stud_pct->get_result();
$percentage_stud_disaster = 0;
if ($res_stud_pct && $res_stud_pct->num_rows > 0) {
    $row = $res_stud_pct->fetch_assoc();
    $percentage_stud_disaster = (float)($row['avg_percentage'] ?? 0);
}
$stmt_stud_pct->close();



//=======================================  13.4.4 Proportion of employees living in disaster prone area ==========================
// Aggregate totals and averages across filtered records

// Sum of employees in disaster-prone areas
$sql_emp_total = "SELECT SUM(total_employees) AS total_employees
    FROM tb_employee_disaster_prone_data WHERE sdg_ID = 13 AND $campusCondition";
if (!empty($selectedYear)) {
    $sql_emp_total .= " AND created_year = ?";
}
$stmt_emp_total = $conn->prepare($sql_emp_total);
if (!empty($selectedYear)) {
    $stmt_emp_total->bind_param("i", $selectedYear);
}
$stmt_emp_total->execute();
$res_emp_total = $stmt_emp_total->get_result();
$total_emp_prone_disasters = 0;
if ($res_emp_total && $res_emp_total->num_rows > 0) {
    $row = $res_emp_total->fetch_assoc();
    $total_emp_prone_disasters = (int)($row['total_employees'] ?? 0);
}
$stmt_emp_total->close();

// Average percentage of employees in disaster-prone areas
$sql_emp_pct = "SELECT AVG(percentage_in_disaster_prone) AS avg_percentage
    FROM tb_employee_disaster_prone_data WHERE sdg_ID = 13 AND $campusCondition";
if (!empty($selectedYear)) {
    $sql_emp_pct .= " AND created_year = ?";
}
$stmt_emp_pct = $conn->prepare($sql_emp_pct);
if (!empty($selectedYear)) {
    $stmt_emp_pct->bind_param("i", $selectedYear);
}
$stmt_emp_pct->execute();
$res_emp_pct = $stmt_emp_pct->get_result();
$percentage_emp_disaster = 0;
if ($res_emp_pct && $res_emp_pct->num_rows > 0) {
    $row = $res_emp_pct->fetch_assoc();
    $percentage_emp_disaster = (float)($row['avg_percentage'] ?? 0);
}
$stmt_emp_pct->close();

//================================= 13.4 total points ==============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 81
        AND sdg_ID = 13 AND $campusCondition
    ";
} else {
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 10), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 81
        AND sdg_ID = 13 AND $campusCondition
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


//=============================================================13.5.1 Commitment to carbon neutral campus =================================

// Majority voting helper for carbon neutral commitment (13.5.1)
function getMajorityCarbonNeutralStatus($conn, $year, $campus)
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
    $sql = "SELECT is_carbon_neutral FROM tb_carbon_neutral WHERE sdg_ID = 13";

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
        $val = strtoupper(trim((string)$row['is_carbon_neutral']));
        if ($val === 'YES') { $yesCount++; }
        elseif ($val === 'NO') { $noCount++; }
    }
    $stmt->close();

    if ($yesCount + $noCount === 0) {
        return 'N/A';
    }
    return ($yesCount >= $noCount) ? 'Yes' : 'No';
}

// Use majority for Yes/No; fetch totals separately
$ppa6_is_carbon_neutral = getMajorityCarbonNeutralStatus($conn, $selectedYear, $campus);

$sql_ppa6_totals = "SELECT 
    SUM(total_ppa) AS total_ppa, 
    SUM(total_points) AS total_ppa6_points
    FROM tb_carbon_neutral WHERE sdg_ID = 13 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_ppa6_totals .= " AND created_year = ?";
}

$stmt_ppa6_totals = $conn->prepare($sql_ppa6_totals);

if (!empty($selectedYear)) {
    $stmt_ppa6_totals->bind_param("i", $selectedYear);
}
$stmt_ppa6_totals->execute();

$count_ppa6_totals = $stmt_ppa6_totals->get_result();

$ppa6_total_ppa = $ppa6_total_points = 0;
if ($count_ppa6_totals && $count_ppa6_totals->num_rows > 0) {
    $countRow = $count_ppa6_totals->fetch_assoc();
    $ppa6_total_ppa = $countRow['total_ppa'] ?? 0;
    $ppa6_total_points = $countRow['total_ppa6_points'] ?? 0;
}
$stmt_ppa6_totals->close();

//======================= PPA6 Content ==========================

$sql_ppa6_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_carbon_neutral_content WHERE sdg_ID = 13 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_ppa6_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_ppa6_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$ppa6_details_result = $stmt->get_result();

// Initialize an array to hold details
$ppa6_details = [];
if ($ppa6_details_result && $ppa6_details_result->num_rows > 0) {
    while ($row = $ppa6_details_result->fetch_assoc()) {
        $ppa6_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'], // Ensure correct column name
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 13.5 total points ============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 82
        AND sdg_ID = 13 AND $campusCondition
    ";
} else {
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 10), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 82
        AND sdg_ID = 13 AND $campusCondition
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