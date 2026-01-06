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

$sql_count_clean_water = "
SELECT SUM(research_on_clean_water_sanitation) AS research_on_clean_water_sanitation,
SUM(total_points) AS research_points
FROM tb_research_content
WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_count_clean_water .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_count_clean_water);
if (! empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_result_clean_water      = $stmt->get_result();
$total_research_on_clean_water = $research_points = 0;
if ($count_result_clean_water && $count_result_clean_water->num_rows > 0) {
    $countRow                      = $count_result_clean_water->fetch_assoc();
    $total_research_on_clean_water = $countRow['research_on_clean_water_sanitation'] ?? 0;
    $research_points               = $countRow['research_points'] ?? 0;
}
$stmt->close();

//================================== research content =================================

// SQL query to fetch detailed research data
$sql_sdg6_research = "
SELECT
rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
r.author, r.year_of_publication, r.total_citations
FROM tb_research_content rc
JOIN tb_researches r ON rc.content_id = r.content_id
WHERE rc.sdg_ID = 6 AND " . getCampusCondition($campus, 'rc') . "
";

if (! empty($selectedYear)) {
    $sql_sdg6_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg6_research);
if (! empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg6_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg6_research = [];
if ($sdg6_research_result && $sdg6_research_result->num_rows > 0) {
    while ($row = $sdg6_research_result->fetch_assoc()) {
        $sdg6_research[] = [
            'id'        => $row['research_id'],
            'title'     => $row['title_of_research'],
            'author'    => $row['author'],
            'year'      => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//============================== research points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_research_clean_water_points = "
    SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS research_points
    FROM tb_indicator_points
    WHERE indicator_id  = '39' AND sdg_ID = 6 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_research_clean_water_points = "
    SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS research_points
    FROM tb_indicator_points
    WHERE indicator_id  = '39' AND sdg_ID = 6 AND $campusCondition
    ";
}

if (! empty($selectedYear)) {
    $sql_research_clean_water_points .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_research_clean_water_points);
if (! empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$research_education_pts_result = $stmt->get_result();

$total_clean_water_pts = 0;
if ($research_education_pts_result && $research_education_pts_result->num_rows > 0) {
    $row                   = $research_education_pts_result->fetch_assoc();
    $total_clean_water_pts = $row['research_points'] ?? 0;
}
$stmt->close();

//============================== 6.2.1 Water consumption tracking ========================

$sql_water_tracking = "
SELECT 
    SUM(campus_population) AS campus_population,
    AVG(monthly_average_water_consumption) AS monthly_average_water_consumption,
    SUM(january_water) AS january_water,
    SUM(february_water) AS february_water,
    SUM(march_water) AS march_water,
    SUM(april_water) AS april_water,
    SUM(may_water) AS may_water,
    SUM(june_water) AS june_water,
    SUM(july_water) AS july_water,
    SUM(august_water) AS august_water,
    SUM(september_water) AS september_water,
    SUM(october_water) AS october_water,
    SUM(november_water) AS november_water,
    SUM(december_water) AS december_water,
    AVG(monthly_average_drinking_water_consumption) AS monthly_average_drinking_water_consumption,
    SUM(january_drinking) AS january_drinking,
    SUM(february_drinking) AS february_drinking,
    SUM(march_drinking) AS march_drinking,
    SUM(april_drinking) AS april_drinking,
    SUM(may_drinking) AS may_drinking,
    SUM(june_drinking) AS june_drinking,
    SUM(july_drinking) AS july_drinking,
    SUM(august_drinking) AS august_drinking,
    SUM(september_drinking) AS september_drinking,
    SUM(october_drinking) AS october_drinking,
    SUM(november_drinking) AS november_drinking,
    SUM(december_drinking) AS december_drinking
FROM tb_water_consumption_tracking WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_water_tracking .= " AND created_year = ?";
}

$stmt_water_tracking = $conn->prepare($sql_water_tracking);
if (! empty($selectedYear)) {
    $stmt_water_tracking->bind_param("i", $selectedYear);
}
$stmt_water_tracking->execute();
$result_water_tracking = $stmt_water_tracking->get_result();

$campus_population = $monthly_average_water_consumption = $january_water = $february_water = $march_water = $april_water = $may_water = $june_water =
$july_water = $august_water = $september_water = $october_water = $november_water = $december_water = $monthly_average_drinking_water_consumption =
$january_drinking = $february_drinking = $march_drinking = $april_drinking = $may_drinking = $june_drinking =
$july_drinking = $august_drinking = $september_drinking = $october_drinking = $november_drinking = $december_drinking = 0;

if ($result_water_tracking && $result_water_tracking->num_rows > 0) {
    $countRow = $result_water_tracking->fetch_assoc();
    $campus_population = $countRow['campus_population'] ?? 0;
    $january_water = $countRow['january_water'] ?? 0;
    $february_water = $countRow['february_water'] ?? 0;
    $march_water = $countRow['march_water'] ?? 0;
    $april_water = $countRow['april_water'] ?? 0;
    $may_water = $countRow['may_water'] ?? 0;
    $june_water = $countRow['june_water'] ?? 0;
    $july_water = $countRow['july_water'] ?? 0;
    $august_water = $countRow['august_water'] ?? 0;
    $september_water = $countRow['september_water'] ?? 0;
    $october_water = $countRow['october_water'] ?? 0;
    $november_water = $countRow['november_water'] ?? 0;
    $december_water = $countRow['december_water'] ?? 0;
    $january_drinking = $countRow['january_drinking'] ?? 0;
    $february_drinking = $countRow['february_drinking'] ?? 0;
    $march_drinking = $countRow['march_drinking'] ?? 0;
    $april_drinking = $countRow['april_drinking'] ?? 0;
    $may_drinking = $countRow['may_drinking'] ?? 0;
    $june_drinking = $countRow['june_drinking'] ?? 0;
    $july_drinking = $countRow['july_drinking'] ?? 0;
    $august_drinking = $countRow['august_drinking'] ?? 0;
    $september_drinking = $countRow['september_drinking'] ?? 0;
    $october_drinking = $countRow['october_drinking'] ?? 0;
    $november_drinking = $countRow['november_drinking'] ?? 0;
    $december_drinking = $countRow['december_drinking'] ?? 0;

    // Recompute monthly averages from summed monthly values to reflect filters (all campuses or selected campuses)
    $total_monthly_water = (
        ($january_water ?? 0) + ($february_water ?? 0) + ($march_water ?? 0) + ($april_water ?? 0) +
        ($may_water ?? 0) + ($june_water ?? 0) + ($july_water ?? 0) + ($august_water ?? 0) +
        ($september_water ?? 0) + ($october_water ?? 0) + ($november_water ?? 0) + ($december_water ?? 0)
    );
    $monthly_average_water_consumption = $total_monthly_water / 12;

    $total_monthly_drinking = (
        ($january_drinking ?? 0) + ($february_drinking ?? 0) + ($march_drinking ?? 0) + ($april_drinking ?? 0) +
        ($may_drinking ?? 0) + ($june_drinking ?? 0) + ($july_drinking ?? 0) + ($august_drinking ?? 0) +
        ($september_drinking ?? 0) + ($october_drinking ?? 0) + ($november_drinking ?? 0) + ($december_drinking ?? 0)
    );
    $monthly_average_drinking_water_consumption = $total_monthly_drinking / 12;
}

$stmt_water_tracking->close();

//============================= 6.2.2 Water consumption per capita ====================================

$sql_water_consumption = "
SELECT SUM(water_consumpt_capita_month) AS water_consumpt_capita_month, SUM(water_consumpt_capita_annum) AS water_consumpt_capita_annum,
SUM(water_consumpt_capita_day) AS water_consumpt_capita_day, SUM(total_points) AS water_capita_points
FROM tb_water_consumption_capita WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_water_consumption .= " AND created_year = ?";
}

$stmt_water_consumption = $conn->prepare($sql_water_consumption);
if (! empty($selectedYear)) {
    $stmt_water_consumption->bind_param("i", $selectedYear);
}
$stmt_water_consumption->execute();
$result_water_consumption = $stmt_water_consumption->get_result();

$water_consumpt_capita_month = $water_consumpt_capita_annum = $water_consumpt_capita_day = $water_capita_points = 0;

if ($result_water_consumption && $result_water_consumption->num_rows > 0) {
    $countRow                    = $result_water_consumption->fetch_assoc();
    $water_consumpt_capita_month = $countRow['water_consumpt_capita_month'] ?? 0;
    $water_consumpt_capita_annum = $countRow['water_consumpt_capita_annum'] ?? 0;
    $water_consumpt_capita_day   = $countRow['water_consumpt_capita_day'] ?? 0;
    $water_capita_points         = $countRow['water_capita_points'] ?? 0;

}
$stmt_water_consumption->close();

//====================================== 6.2 points ==================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 40
        AND sdg_ID = 6 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 20
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 20), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 40
        AND sdg_ID = 6 AND $campusCondition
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

//================================ 6.3.1 Waste water treatment ===============

$sql_wastewater_treatment = "
SELECT 
    CASE WHEN SUM(wastewater_treatment_plant) > 0 THEN 'Yes' ELSE 'No' END AS wastewater_treatment_plant,
    AVG(monthly_average_treated_wastewater) AS monthly_average_treated_wastewater,
    SUM(january_treated_wastewater) AS january_treated_wastewater,
    SUM(february_treated_wastewater) AS february_treated_wastewater,
    SUM(march_treated_wastewater) AS march_treated_wastewater,
    SUM(april_treated_wastewater) AS april_treated_wastewater,
    SUM(may_treated_wastewater) AS may_treated_wastewater,
    SUM(june_treated_wastewater) AS june_treated_wastewater,
    SUM(july_treated_wastewater) AS july_treated_wastewater,
    SUM(august_treated_wastewater) AS august_treated_wastewater,
    SUM(september_treated_wastewater) AS september_treated_wastewater,
    SUM(october_treated_wastewater) AS october_treated_wastewater,
    SUM(november_treated_wastewater) AS november_treated_wastewater,
    SUM(december_treated_wastewater) AS december_treated_wastewater
FROM tb_wastewater_treatment WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_wastewater_treatment .= " AND created_year = ?";
}

$stmt_wastewater_treatment = $conn->prepare($sql_wastewater_treatment);
if (! empty($selectedYear)) {
    $stmt_wastewater_treatment->bind_param("i", $selectedYear);
}
$stmt_wastewater_treatment->execute();
$result_wastewater_treatment = $stmt_wastewater_treatment->get_result();

$wastewater_treatment_plant  = $monthly_average_treated_wastewater  = $january_treated_wastewater  = $february_treated_wastewater  = $march_treated_wastewater  =
$april_treated_wastewater    = $may_treated_wastewater    = $june_treated_wastewater    = $july_treated_wastewater    = $august_treated_wastewater    = $september_treated_wastewater    = $october_treated_wastewater    =
$november_treated_wastewater = $december_treated_wastewater = 0;

if ($result_wastewater_treatment && $result_wastewater_treatment->num_rows > 0) {
    $countRow                           = $result_wastewater_treatment->fetch_assoc();
    $wastewater_treatment_plant         = $countRow['wastewater_treatment_plant'] ?? 0;
    // Recompute monthly average from summed monthly values
    $monthly_total_treated = (
        ($countRow['january_treated_wastewater'] ?? 0) +
        ($countRow['february_treated_wastewater'] ?? 0) +
        ($countRow['march_treated_wastewater'] ?? 0) +
        ($countRow['april_treated_wastewater'] ?? 0) +
        ($countRow['may_treated_wastewater'] ?? 0) +
        ($countRow['june_treated_wastewater'] ?? 0) +
        ($countRow['july_treated_wastewater'] ?? 0) +
        ($countRow['august_treated_wastewater'] ?? 0) +
        ($countRow['september_treated_wastewater'] ?? 0) +
        ($countRow['october_treated_wastewater'] ?? 0) +
        ($countRow['november_treated_wastewater'] ?? 0) +
        ($countRow['december_treated_wastewater'] ?? 0)
    );
    $monthly_average_treated_wastewater = $monthly_total_treated / 12;
    $january_treated_wastewater         = $countRow['january_treated_wastewater'] ?? 0;
    $february_treated_wastewater        = $countRow['february_treated_wastewater'] ?? 0;
    $march_treated_wastewater           = $countRow['march_treated_wastewater'] ?? 0;
    $april_treated_wastewater           = $countRow['april_treated_wastewater'] ?? 0;
    $may_treated_wastewater             = $countRow['may_treated_wastewater'] ?? 0;
    $june_treated_wastewater            = $countRow['june_treated_wastewater'] ?? 0;
    $july_treated_wastewater            = $countRow['july_treated_wastewater'] ?? 0;
    $august_treated_wastewater          = $countRow['august_treated_wastewater'] ?? 0;
    $september_treated_wastewater       = $countRow['september_treated_wastewater'] ?? 0;
    $october_treated_wastewater         = $countRow['october_treated_wastewater'] ?? 0;
    $november_treated_wastewater        = $countRow['november_treated_wastewater'] ?? 0;
    $december_treated_wastewater        = $countRow['december_treated_wastewater'] ?? 0;
}
$stmt_wastewater_treatment->close();

//============================================= 6.3.2 Preventing water system pollution =========================

$sql_sdg6_ppa1 = "SELECT SUM(total_process_prevent_polluted_water) AS total_process_prevent_polluted_water,
SUM(total_points) AS ppa1_total_points
FROM tb_prevent_water_pollution
WHERE sdg_ID = 6 AND $campusCondition";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa1 .= " AND created_year = ?";
}

$stmt_sdg6_ppa1 = $conn->prepare($sql_sdg6_ppa1);

if (! empty($selectedYear)) {
    $stmt_sdg6_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa1->execute();

$count_sdg6_ppa1 = $stmt_sdg6_ppa1->get_result();

$total_process_prevent_polluted_water = $ppa1_total_points = 0;
if ($count_sdg6_ppa1 && $count_sdg6_ppa1->num_rows > 0) {
    $countRow                             = $count_sdg6_ppa1->fetch_assoc();
    $total_process_prevent_polluted_water = $countRow['total_process_prevent_polluted_water'] ?? 0;
    $ppa1_points                          = $countRow['ppa1_total_points'] ?? 0;
}
$stmt_sdg6_ppa1->close();

//==================================== ppa contents ========================

$sql_sdg6_ppa1_details = "
SELECT prevent_water_pollution_process_id, processes, short_description, total_cost, fund_source
FROM tb_prevent_water_pollution_process WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa1_details .= " AND created_year = ?";
}

$stmt_sdg6_ppa1_details = $conn->prepare($sql_sdg6_ppa1_details);
if (! empty($selectedYear)) {
    $stmt_sdg6_ppa1_details->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa1_details->execute();
$sdg6_ppa1_details_result = $stmt_sdg6_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg6_ppa1_details = [];
if ($sdg6_ppa1_details_result && $sdg6_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg6_ppa1_details_result->fetch_assoc()) {
        $sdg6_ppa1_details[] = [
            'id'          => $row['prevent_water_pollution_process_id'],
            'processes'   => $row['processes'],
            'description' => $row['short_description'],
            'cost'        => $row['total_cost'],
            'fund'        => $row['fund_source'],
        ];
    }
}
$stmt_sdg6_ppa1_details->close();

//=================================== 6.3.3 Free drinking water provided ==========================

$sql_free_drinking_water = "SELECT SUM(total_drinking_water_fountains) AS total_drinking_water_fountains
FROM tb_free_drinking_water
WHERE sdg_ID = 6 AND $campusCondition";

if (! empty($selectedYear)) {
    $sql_free_drinking_water .= " AND created_year = ?";
}

$stmt_free_drinking_water = $conn->prepare($sql_free_drinking_water);

if (! empty($selectedYear)) {
    $stmt_free_drinking_water->bind_param("i", $selectedYear);
}
$stmt_free_drinking_water->execute();

$count_free_drinking_water = $stmt_free_drinking_water->get_result();

$total_drinking_water_fountains = 0;
if ($count_free_drinking_water && $count_free_drinking_water->num_rows > 0) {
    $countRow                       = $count_free_drinking_water->fetch_assoc();
    $total_drinking_water_fountains = $countRow['total_drinking_water_fountains'] ?? 0;
}
$stmt_free_drinking_water->close();

//=========================================== 6.3.4 Water-conscious building standards =========================

$sql_sdg6_ppa2 = "SELECT SUM(total_building_standards_water_use) AS total_building_standards_water_use,
SUM(total_points) AS ppa2_total_points
FROM tb_ppa_contents
WHERE sdg_ID = 6 AND subindicator_no = '6.3.4' AND $campusCondition";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa2 .= " AND created_year = ?";
}

$stmt_sdg6_ppa2 = $conn->prepare($sql_sdg6_ppa2);

if (! empty($selectedYear)) {
    $stmt_sdg6_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa2->execute();

$count_sdg6_ppa2 = $stmt_sdg6_ppa2->get_result();

$total_building_standards_water_use = $ppa2_total_points = 0;
if ($count_sdg6_ppa2 && $count_sdg6_ppa2->num_rows > 0) {
    $countRow                           = $count_sdg6_ppa2->fetch_assoc();
    $total_building_standards_water_use = $countRow['total_building_standards_water_use'] ?? 0;
    $ppa2_points                        = $countRow['ppa2_total_points'] ?? 0;
}
$stmt_sdg6_ppa2->close();

//==================================== ppa contents ========================

$sql_sdg6_ppa2_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '6.3.4' AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa2_details .= " AND created_year = ?";
}

$stmt_sdg6_ppa2_details = $conn->prepare($sql_sdg6_ppa2_details);
if (! empty($selectedYear)) {
    $stmt_sdg6_ppa2_details->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa2_details->execute();
$sdg6_ppa2_details_result = $stmt_sdg6_ppa2_details->get_result();

// Initialize an array to hold research details
$sdg6_ppa2_details = [];
if ($sdg6_ppa2_details_result && $sdg6_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg6_ppa2_details_result->fetch_assoc()) {
        $sdg6_ppa2_details[] = [
            'id'          => $row['ppa_details_ID'],
            'title'       => $row['title'],
            'description' => $row['short_description'],
            'cost'        => $row['total_cost'],
            'fund'        => $row['fund_source'],
        ];
    }
}
$stmt_sdg6_ppa2_details->close();

//=========================== 6.3.5 Water-conscious planting ========================

$sql_conscious_planting = "
SELECT SUM(total_trees_campus) AS total_trees_campus, SUM(total_native_trees_campus) AS total_native_trees_campus,
AVG(proportion_native_trees_campus) AS proportion_native_trees_campus
FROM tb_water_conscious_planting WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_conscious_planting .= " AND created_year = ?";
}

$stmt_conscious_planting = $conn->prepare($sql_conscious_planting);
if (! empty($selectedYear)) {
    $stmt_conscious_planting->bind_param("i", $selectedYear);
}
$stmt_conscious_planting->execute();
$result_conscious_planting = $stmt_conscious_planting->get_result();

$total_trees_campus = $total_native_trees_campus = $proportion_native_trees_campus = 0;

if ($result_conscious_planting && $result_conscious_planting->num_rows > 0) {
    $countRow                       = $result_conscious_planting->fetch_assoc();
    $total_trees_campus             = $countRow['total_trees_campus'] ?? 0;
    $total_native_trees_campus      = $countRow['total_native_trees_campus'] ?? 0;
    $proportion_native_trees_campus = $countRow['proportion_native_trees_campus'] ?? 0;

}
$stmt_conscious_planting->close();

//========================================== total plants ==========================

$sql_plants_campus = "
SELECT SUM(total_plants_campus) AS total_plants_campus, SUM(total_native_plants_campus) AS total_native_plants_campus,
AVG(proportion_native_plants_campus) AS proportion_native_plants_campus
FROM tb_plants_campus WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_plants_campus .= " AND created_year = ?";
}

$stmt_plants_campus = $conn->prepare($sql_plants_campus);
if (! empty($selectedYear)) {
    $stmt_plants_campus->bind_param("i", $selectedYear);
}
$stmt_plants_campus->execute();
$result_plants_campus = $stmt_plants_campus->get_result();

$total_plants_campus = $total_native_plants_campus = $proportion_native_plants_campus = 0;

if ($result_plants_campus && $result_plants_campus->num_rows > 0) {
    $countRow                        = $result_plants_campus->fetch_assoc();
    $total_plants_campus             = $countRow['total_plants_campus'] ?? 0;
    $total_native_plants_campus      = $countRow['total_native_plants_campus'] ?? 0;
    $proportion_native_plants_campus = $countRow['proportion_native_plants_campus'] ?? 0;

}
$stmt_plants_campus->close();

//============================ irrigation ===========================

$sql_irrigation_campus = "
SELECT SUM(total_irrigation_smart_campus) AS total_irrigation_smart_campus
FROM tb_irrigation_campus WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_irrigation_campus .= " AND created_year = ?";
}

$stmt_irrigation_campus = $conn->prepare($sql_irrigation_campus);
if (! empty($selectedYear)) {
    $stmt_irrigation_campus->bind_param("i", $selectedYear);
}
$stmt_irrigation_campus->execute();
$result_irrigation_campus = $stmt_irrigation_campus->get_result();

$total_irrigation_smart_campus = 0;

if ($result_irrigation_campus && $result_irrigation_campus->num_rows > 0) {
    $countRow                      = $result_irrigation_campus->fetch_assoc();
    $total_irrigation_smart_campus = $countRow['total_irrigation_smart_campus'] ?? 0;

}
$stmt_irrigation_campus->close();

//=========================================== 6.3.5 Water-conscious planting PPA ===============================

$sql_sdg6_ppa8 = "
SELECT SUM(total_campus_soil_conservation) AS total_campus_soil_conservation,
SUM(total_points) AS ppa8_total_points
FROM tb_campus_soil_conservation WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa8 .= " AND created_year = ?";
}

$stmt_sdg6_ppa8 = $conn->prepare($sql_sdg6_ppa8);

if (! empty($selectedYear)) {
    $stmt_sdg6_ppa8->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa8->execute();

$count_sdg6_ppa8 = $stmt_sdg6_ppa8->get_result();

$total_campus_soil_conservation = $ppa8_total_points = 0;

if ($count_sdg6_ppa8 && $count_sdg6_ppa8->num_rows > 0) {
    $countRow                       = $count_sdg6_ppa8->fetch_assoc();
    $total_campus_soil_conservation = $countRow['total_campus_soil_conservation'] ?? 0;
    $ppa8_total_points              = $countRow['ppa8_total_points'] ?? 0;
}
$stmt_sdg6_ppa8->close();

//=========================================== ppa content ====================================

$sql_sdg6_ppa8_details = "
SELECT ppa_soil_conver_id, title_ppa, short_description, total_cost, fund_source
FROM tb_ppas_campus_soil_conservation WHERE sdg_ID = 6 AND $campusCondition

";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa8_details .= " AND created_year = ?";
}

$stmt_sdg6_ppa8_details = $conn->prepare($sql_sdg6_ppa8_details);
if (! empty($selectedYear)) {
    $stmt_sdg6_ppa8_details->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa8_details->execute();
$sdg6_ppa8_details_result = $stmt_sdg6_ppa8_details->get_result();

// Initialize an array to hold research details
$sdg6_ppa8_details = [];
if ($sdg6_ppa8_details_result && $sdg6_ppa8_details_result->num_rows > 0) {
    while ($row = $sdg6_ppa8_details_result->fetch_assoc()) {
        $sdg6_ppa8_details[] = [
            'id'          => $row['ppa_soil_conver_id'],
            'title'       => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost'        => $row['total_cost'],
            'fund'        => $row['fund_source'],
        ];
    }
}
$stmt_sdg6_ppa8_details->close();


//=========================================== Water usage and care Points ===============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 41
        AND sdg_ID = 6 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 41
        AND sdg_ID = 6 AND $campusCondition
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

//======================================= 6.4.1 Water reuse policy =========================

$sql_water_reuse = "
SELECT SUM(total_water_reuse_policies) AS total_water_reuse_policies, SUM(total_points) AS water_reuse_points
FROM tb_water_reuse_policy WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_water_reuse .= " AND created_year = ?";
}

$stmt_water_reuse = $conn->prepare($sql_water_reuse);
if (! empty($selectedYear)) {
    $stmt_water_reuse->bind_param("i", $selectedYear);
}
$stmt_water_reuse->execute();
$result_water_reuse = $stmt_water_reuse->get_result();

$total_water_reuse_policies = $water_reuse_points = 0;

if ($result_water_reuse && $result_water_reuse->num_rows > 0) {
    $countRow                   = $result_water_reuse->fetch_assoc();
    $total_water_reuse_policies = $countRow['total_water_reuse_policies'] ?? 0;
    $water_reuse_points         = $countRow['water_reuse_points'] ?? 0;

}
$stmt_water_reuse->close();

//===================================================== 6.4.2 Water reuse measurement ===================================

$sql_treated_wastewater = "
SELECT 
    AVG(average_treated_wastewater) AS average_treated_wastewater,
    AVG(percent_wastewater_reused) AS percent_wastewater_reused,
    SUM(jan_wastewater) AS jan_wastewater,
    SUM(feb_wastewater) AS feb_wastewater,
    SUM(mar_wastewater) AS mar_wastewater,
    SUM(apr_wastewater) AS apr_wastewater,
    SUM(may_wastewater) AS may_wastewater,
    SUM(jun_wastewater) AS jun_wastewater,
    SUM(jul_wastewater) AS jul_wastewater,
    SUM(aug_wastewater) AS aug_wastewater,
    SUM(sep_wastewater) AS sep_wastewater,
    SUM(oct_wastewater) AS oct_wastewater,
    SUM(nov_wastewater) AS nov_wastewater,
    SUM(dec_wastewater) AS dec_wastewater
FROM tb_treated_wastewater WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_treated_wastewater .= " AND created_year = ?";
}

$stmt_treated_wastewater = $conn->prepare($sql_treated_wastewater);
if (! empty($selectedYear)) {
    $stmt_treated_wastewater->bind_param("i", $selectedYear);
}
$stmt_treated_wastewater->execute();
$result_treated_wastewater = $stmt_treated_wastewater->get_result();

$average_treated_wastewater = $jan_wastewater = $feb_wastewater = $mar_wastewater =
$apr_wastewater = $may_wastewater = $jun_wastewater = $jul_wastewater =
$aug_wastewater = $sep_wastewater = $oct_wastewater = $nov_wastewater = $dec_wastewater =
$percent_wastewater_reused = 0;

if ($result_treated_wastewater && $result_treated_wastewater->num_rows > 0) {
    $countRow = $result_treated_wastewater->fetch_assoc();
    $jan_wastewater = $countRow['jan_wastewater'] ?? 0;
    $feb_wastewater = $countRow['feb_wastewater'] ?? 0;
    $mar_wastewater = $countRow['mar_wastewater'] ?? 0;
    $apr_wastewater = $countRow['apr_wastewater'] ?? 0;
    $may_wastewater = $countRow['may_wastewater'] ?? 0;
    $jun_wastewater = $countRow['jun_wastewater'] ?? 0;
    $jul_wastewater = $countRow['jul_wastewater'] ?? 0;
    $aug_wastewater = $countRow['aug_wastewater'] ?? 0;
    $sep_wastewater = $countRow['sep_wastewater'] ?? 0;
    $oct_wastewater = $countRow['oct_wastewater'] ?? 0;
    $nov_wastewater = $countRow['nov_wastewater'] ?? 0;
    $dec_wastewater = $countRow['dec_wastewater'] ?? 0;
    // Recompute monthly average reused from summed monthly values
    $total_reused_wastewater = (
        $jan_wastewater + $feb_wastewater + $mar_wastewater + $apr_wastewater + $may_wastewater + $jun_wastewater +
        $jul_wastewater + $aug_wastewater + $sep_wastewater + $oct_wastewater + $nov_wastewater + $dec_wastewater
    );
    $average_treated_wastewater = $total_reused_wastewater / 12;
    $percent_wastewater_reused = $countRow['percent_wastewater_reused'] ?? 0;

}

$stmt_treated_wastewater->close();

//================================ 6.4 Water Reuse Points =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 42
        AND sdg_ID = 6 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 10), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 42
        AND sdg_ID = 6 AND $campusCondition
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

//================================ 6.5.1 Water management educational opportunities =============================

$sql_sdg6_ppa3 = "SELECT SUM(total_water_management_education) AS total_water_management_education,
SUM(total_points) AS ppa3_total_points
FROM tb_ppa_contents
WHERE sdg_ID = 6 AND subindicator_no = '6.5.1' AND $campusCondition";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa3 .= " AND created_year = ?";
}

$stmt_sdg6_ppa3 = $conn->prepare($sql_sdg6_ppa3);

if (! empty($selectedYear)) {
    $stmt_sdg6_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa3->execute();

$count_sdg6_ppa3 = $stmt_sdg6_ppa3->get_result();

$total_water_management_education = $ppa3_total_points = 0;
if ($count_sdg6_ppa3 && $count_sdg6_ppa3->num_rows > 0) {
    $countRow                         = $count_sdg6_ppa3->fetch_assoc();
    $total_water_management_education = $countRow['total_water_management_education'] ?? 0;
    $ppa3_total_points                = $countRow['ppa3_total_points'] ?? 0;
}
$stmt_sdg6_ppa3->close();

//=========================================== ppa content ====================================

$sql_sdg6_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '6.5.1' AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa3_details .= " AND created_year = ?";
}

$stmt_sdg6_ppa3_details = $conn->prepare($sql_sdg6_ppa3_details);
if (! empty($selectedYear)) {
    $stmt_sdg6_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa3_details->execute();
$sdg6_ppa3_details_result = $stmt_sdg6_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg6_ppa3_details = [];
if ($sdg6_ppa3_details_result && $sdg6_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg6_ppa3_details_result->fetch_assoc()) {
        $sdg6_ppa3_details[] = [
            'id'          => $row['ppa_details_ID'],
            'title'       => $row['title'],
            'description' => $row['short_description'],
            'cost'        => $row['total_cost'],
            'fund'        => $row['fund_source'],
        ];
    }
}
$stmt_sdg6_ppa3_details->close();

//======================================== 6.5.2 Promoting conscious water usage ================================

$sql_sdg6_ppa4 = "
SELECT SUM(total_ppas_promote_conscious_water_usage) AS total_ppas_promote_conscious_water_usage,
SUM(total_points) AS ppa4_total_points
FROM tb_ppa_contents
WHERE sdg_ID = 6 AND subindicator_no = '6.5.2' AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa4 .= " AND created_year = ?";
}

$stmt_sdg6_ppa4 = $conn->prepare($sql_sdg6_ppa4);

if (! empty($selectedYear)) {
    $stmt_sdg6_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa4->execute();

$count_sdg6_ppa4 = $stmt_sdg6_ppa4->get_result();

$total_ppas_promote_conscious_water_usage = $ppa4_total_points = 0;
if ($count_sdg6_ppa4 && $count_sdg6_ppa4->num_rows > 0) {
    $countRow                                 = $count_sdg6_ppa4->fetch_assoc();
    $total_ppas_promote_conscious_water_usage = $countRow['total_ppas_promote_conscious_water_usage'] ?? 0;
    $ppa4_total_points                        = $countRow['ppa4_total_points'] ?? 0;
}
$stmt_sdg6_ppa4->close();

//=========================================== ppa content ====================================

$sql_sdg6_ppa4_details = "
SELECT title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '6.5.2' AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa4_details .= " AND created_year = ?";
}

$stmt_sdg6_ppa4_details = $conn->prepare($sql_sdg6_ppa4_details);
if (! empty($selectedYear)) {
    $stmt_sdg6_ppa4_details->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa4_details->execute();
$sdg6_ppa4_details_result = $stmt_sdg6_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg6_ppa4_details = [];
if ($sdg6_ppa4_details_result && $sdg6_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg6_ppa4_details_result->fetch_assoc()) {
        $sdg6_ppa4_details[] = [
            'title'       => $row['title'],
            'description' => $row['short_description'],
            'cost'        => $row['total_cost'],
            'fund'        => $row['fund_source'],
        ];
    }
}
$stmt_sdg6_ppa4_details->close();

//============================ 6.5.3 Off-campus water conservation support ===================

$sql_sdg6_ppa5 = "
SELECT SUM(total_off_campus_water_conservation) AS total_off_campus_water_conservation,
SUM(total_points) AS ppa5_total_points
FROM tb_ppa_contents
WHERE sdg_ID = 6 AND subindicator_no = '6.5.3' AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa5 .= " AND created_year = ?";
}

$stmt_sdg6_ppa5 = $conn->prepare($sql_sdg6_ppa5);

if (! empty($selectedYear)) {
    $stmt_sdg6_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa5->execute();

$count_sdg6_ppa5 = $stmt_sdg6_ppa5->get_result();

$total_off_campus_water_conservation = $ppa5_total_points = 0;
if ($count_sdg6_ppa5 && $count_sdg6_ppa5->num_rows > 0) {
    $countRow                            = $count_sdg6_ppa5->fetch_assoc();
    $total_off_campus_water_conservation = $countRow['total_off_campus_water_conservation'] ?? 0;
    $ppa5_total_points                   = $countRow['ppa5_total_points'] ?? 0;
}
$stmt_sdg6_ppa5->close();

//=========================================== ppa content ====================================

$sql_sdg6_ppa5_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '6.5.3' AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa5_details .= " AND created_year = ?";
}

$stmt_sdg6_ppa5_details = $conn->prepare($sql_sdg6_ppa5_details);
if (! empty($selectedYear)) {
    $stmt_sdg6_ppa5_details->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa5_details->execute();
$sdg6_ppa5_details_result = $stmt_sdg6_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg6_ppa5_details = [];
if ($sdg6_ppa5_details_result && $sdg6_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg6_ppa5_details_result->fetch_assoc()) {
        $sdg6_ppa5_details[] = [
            'id'          => $row['ppa_details_ID'],
            'title'       => $row['title'],
            'description' => $row['short_description'],
            'cost'        => $row['total_cost'],
            'fund'        => $row['fund_source'],
        ];
    }
}
$stmt_sdg6_ppa5_details->close();

//============================= 6.5.4 Sustainable water extraction on campus =============================

$sql_sdg6_ppa6 = "
SELECT SUM(total_technology) AS total_technology,
SUM(total_points) AS ppa6_total_points
FROM tb_water_extract
WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa6 .= " AND created_year = ?";
}

$stmt_sdg6_ppa6 = $conn->prepare($sql_sdg6_ppa6);

if (! empty($selectedYear)) {
    $stmt_sdg6_ppa6->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa6->execute();

$count_sdg6_ppa6 = $stmt_sdg6_ppa6->get_result();

$total_technology = $ppa6_total_points = 0;
if ($count_sdg6_ppa6 && $count_sdg6_ppa6->num_rows > 0) {
    $countRow          = $count_sdg6_ppa6->fetch_assoc();
    $total_technology  = $countRow['total_technology'] ?? 0;
    $ppa6_total_points = $countRow['ppa6_total_points'] ?? 0;
}
$stmt_sdg6_ppa6->close();

//=========================================== ppa content ====================================

$sql_sdg6_ppa6_details = "
SELECT content_id, title, description, total_cost, fund_source
FROM tb_water_content WHERE sdg_ID = 6 AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa6_details .= " AND created_year = ?";
}

$stmt_sdg6_ppa6_details = $conn->prepare($sql_sdg6_ppa6_details);
if (! empty($selectedYear)) {
    $stmt_sdg6_ppa6_details->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa6_details->execute();
$sdg6_ppa6_details_result = $stmt_sdg6_ppa6_details->get_result();

// Initialize an array to hold research details
$sdg6_ppa6_details = [];
if ($sdg6_ppa6_details_result && $sdg6_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg6_ppa6_details_result->fetch_assoc()) {
        $sdg6_ppa6_details[] = [
            'id'          => $row['content_id'],
            'title'       => $row['title'],
            'description' => $row['description'],
            'cost'        => $row['total_cost'],
            'fund'        => $row['fund_source'],
        ];
    }
}
$stmt_sdg6_ppa6_details->close();

//============================================= 6.5.5 Cooperation on water security ====================================

$sql_sdg6_ppa7 = "
SELECT SUM(total_programs_partnership_water_security) AS total_programs_partnership_water_security,
SUM(total_points) AS ppa7_total_points
FROM tb_ppa_contents
WHERE sdg_ID = 6 AND subindicator_no = '6.5.5' AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa7 .= " AND created_year = ?";
}

$stmt_sdg6_ppa7 = $conn->prepare($sql_sdg6_ppa7);

if (! empty($selectedYear)) {
    $stmt_sdg6_ppa7->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa7->execute();

$count_sdg6_ppa7 = $stmt_sdg6_ppa7->get_result();

$total_programs_partnership_water_security = $ppa7_total_points = 0;
if ($count_sdg6_ppa7 && $count_sdg6_ppa7->num_rows > 0) {
    $countRow                                  = $count_sdg6_ppa7->fetch_assoc();
    $total_programs_partnership_water_security = $countRow['total_programs_partnership_water_security'] ?? 0;
    $ppa7_total_points                         = $countRow['ppa7_total_points'] ?? 0;
}
$stmt_sdg6_ppa7->close();

//=========================================== ppa content ====================================

$sql_sdg6_ppa7_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '6.5.5' AND $campusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg6_ppa7_details .= " AND created_year = ?";
}

$stmt_sdg6_ppa7_details = $conn->prepare($sql_sdg6_ppa7_details);
if (! empty($selectedYear)) {
    $stmt_sdg6_ppa7_details->bind_param("i", $selectedYear);
}
$stmt_sdg6_ppa7_details->execute();
$sdg6_ppa7_details_result = $stmt_sdg6_ppa7_details->get_result();

// Initialize an array to hold research details
$sdg6_ppa7_details = [];
if ($sdg6_ppa7_details_result && $sdg6_ppa7_details_result->num_rows > 0) {
    while ($row = $sdg6_ppa7_details_result->fetch_assoc()) {
        $sdg6_ppa7_details[] = [
            'id'          => $row['ppa_details_ID'],
            'title'       => $row['title'],
            'description' => $row['short_description'],
            'cost'        => $row['total_cost'],
            'fund'        => $row['fund_source'],
        ];
    }
}
$stmt_sdg6_ppa7_details->close();

//========================================  Water in the community Points ===========================
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 43
        AND sdg_ID = 6 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 20
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 20), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 43
        AND sdg_ID = 6 AND $campusCondition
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
