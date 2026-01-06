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
SELECT SUM(research_on_sustainable_cities) AS research_on_sustainable_cities
FROM tb_research_content
WHERE sdg_ID = 11 AND $campusCondition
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
$total_research_on_clean_water = $countRow['research_on_sustainable_cities'] ?? 0;

}
$stmt->close();

//================================== research content =================================

// SQL query to fetch detailed research data
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg11_research = "
SELECT
rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
r.author, r.year_of_publication, r.total_citations
FROM tb_research_content rc
JOIN tb_researches r ON rc.content_id = r.content_id
WHERE rc.sdg_ID = 11 AND $researchCampusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg11_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg11_research);
if (! empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg11_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg11_research = [];
if ($sdg11_research_result && $sdg11_research_result->num_rows > 0) {
    while ($row = $sdg11_research_result->fetch_assoc()) {
        $sdg11_research[] = [
            'id'        => $row['research_id'],
            'title'     => $row['title_of_research'],
            'author'    => $row['author'],
            'year'      => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//============================== 11.1 total points =========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_first_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 67
        AND sdg_ID = 11 AND $campusCondition
    ";
} else {
    $sql_first_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 67
        AND sdg_ID = 11 AND $campusCondition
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

//==================================== 11.2.1 Campus land use =========================

$sql_campus_land_use = "
SELECT 
    SUM(CAST(campus_land_area AS DECIMAL(10,2))) AS campus_land_area, 
    SUM(CAST(building_area AS DECIMAL(10,2))) AS building_area, 
    SUM(CAST(forest_area AS DECIMAL(10,2))) AS forest_area,
    SUM(CAST(green_spaces AS DECIMAL(10,2))) AS green_spaces, 
    SUM(CAST(parking_area AS DECIMAL(10,2))) AS parking_area, 
    SUM(CAST(pedestrian_paths AS DECIMAL(10,2))) AS pedestrian_paths,
    GROUP_CONCAT(DISTINCT campus_setting) AS campus_setting_concat
FROM tb_campus_land_use WHERE sdg_ID = 11 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_campus_land_use .= " AND created_year = ?";
    }

    $stmt_campus_land_use = $conn->prepare($sql_campus_land_use);
    if (! empty($selectedYear)) {
        $stmt_campus_land_use->bind_param("i", $selectedYear);
    }
    $stmt_campus_land_use->execute();
    $result_campus_land_use = $stmt_campus_land_use->get_result();

    $campus_land_area = $building_area =  $forest_area = $green_spaces =
    $parking_area = $pedestrian_paths = 0;
    $campus_setting = '';

    if ($result_campus_land_use && $result_campus_land_use->num_rows > 0) {
        $countRow = $result_campus_land_use->fetch_assoc();
        $campus_land_area = $countRow['campus_land_area'] ?? 0;
        $building_area = $countRow['building_area'] ?? 0;
        $forest_area = $countRow['forest_area'] ?? 0;
        $green_spaces = $countRow['green_spaces'] ?? 0;
        $parking_area = $countRow['parking_area'] ?? 0;
        $pedestrian_paths = $countRow['pedestrian_paths'] ?? 0;
        // Combine campus settings across campuses/groups into a comma-separated unique list
        $campus_setting_concat = $countRow['campus_setting_concat'] ?? '';
        if (is_string($campus_setting_concat) && $campus_setting_concat !== '') {
            // Split by comma (handles GROUP_CONCAT separator)
            $parts = array_map('trim', explode(',', $campus_setting_concat));
            // Flatten any JSON-like arrays if present (e.g., ["Rural","Suburban"]) by stripping brackets/quotes and splitting again
            $normalized = [];
            foreach ($parts as $p) {
                if ($p === '') { continue; }
                $tp = trim($p, " \"'[]{}");
                if (strpos($tp, ',') !== false) {
                    foreach (explode(',', $tp) as $sub) {
                        $s = trim($sub, " \"'");
                        if ($s !== '') { $normalized[] = $s; }
                    }
                } else {
                    $normalized[] = $tp;
                }
            }
            $unique = array_values(array_unique(array_filter($normalized, function($v){ return $v !== '' && strtolower($v) !== '0'; })));
            $campus_setting = implode(', ', $unique);
        } else {
            $campus_setting = '';
        }

    }
    $stmt_campus_land_use->close();
    
//==================================== 11.3.1 Public access to buildings =======================

$sql_access_building = "
SELECT 
    SUM(CAST(total_build_monument AS DECIMAL(10,2))) AS total_build_monument, 
    SUM(CAST(total_visitor AS DECIMAL(10,2))) AS total_visitor, 
    SUM(CAST(visitor_male AS DECIMAL(10,2))) AS visitor_male,
    SUM(CAST(visitor_female AS DECIMAL(10,2))) AS visitor_female
FROM tb_pub_access_building WHERE sdg_ID = 11 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_access_building .= " AND created_year = ?";
    }

    $stmt_access_building = $conn->prepare($sql_access_building);
    if (! empty($selectedYear)) {
        $stmt_access_building->bind_param("i", $selectedYear);
    }
    $stmt_access_building->execute();
    $result_access_building = $stmt_access_building->get_result();

    $total_build_monument = $total_visitor =  $visitor_male = $visitor_female = 0;

    if ($result_access_building && $result_access_building->num_rows > 0) {
        $countRow = $result_access_building->fetch_assoc();
        $total_build_monument = $countRow['total_build_monument'] ?? 0;
        $total_visitor = $countRow['total_visitor'] ?? 0;
        $visitor_male = $countRow['visitor_male'] ?? 0;
        $visitor_female = $countRow['visitor_female'] ?? 0;
    }
    $stmt_access_building->close();
    
//================================ 11.3.2 Public access to libraries ======================

$sql_public_lib = "
SELECT 
    SUM(CAST(internal_stakeholders AS DECIMAL(10,2))) AS internal_stakeholders, 
    SUM(CAST(male_internal AS DECIMAL(10,2))) AS male_internal, 
    SUM(CAST(female_internal AS DECIMAL(10,2))) AS female_internal,
    SUM(CAST(total_guests AS DECIMAL(10,2))) AS total_guests, 
    SUM(CAST(male_guests AS DECIMAL(10,2))) AS male_guests, 
    SUM(CAST(female_guests AS DECIMAL(10,2))) AS female_guests, 
    SUM(CAST(borrowed_by_internal AS DECIMAL(10,2))) AS borrowed_by_internal,
    SUM(CAST(borrowed_by_guests AS DECIMAL(10,2))) AS borrowed_by_guests, 
    SUM(CAST(total_points AS DECIMAL(10,2))) AS public_lib_points
FROM tb_public_lib WHERE sdg_ID = 11 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_public_lib .= " AND created_year = ?";
    }

    $stmt_public_lib = $conn->prepare($sql_public_lib);
    if (! empty($selectedYear)) {
        $stmt_public_lib->bind_param("i", $selectedYear);
    }
    $stmt_public_lib->execute();
    $result_public_lib = $stmt_public_lib->get_result();

    $internal_stakeholders = $male_internal =  $female_internal = $total_guests = 
    $male_guests = $female_guests =  $borrowed_by_internal = $borrowed_by_guests = $public_lib_points = 0;

    if ($result_public_lib && $result_public_lib->num_rows > 0) {
        $countRow = $result_public_lib->fetch_assoc();
        $internal_stakeholders = $countRow['internal_stakeholders'] ?? 0;
        $male_internal = $countRow['male_internal'] ?? 0;
        $female_internal = $countRow['female_internal'] ?? 0;
        $total_guests = $countRow['total_guests'] ?? 0;
        $male_guests = $countRow['male_guests'] ?? 0;
        $female_guests = $countRow['female_guests'] ?? 0;
        $borrowed_by_internal = $countRow['borrowed_by_internal'] ?? 0;
        $borrowed_by_guests = $countRow['borrowed_by_guests'] ?? 0;
        $public_lib_points = $countRow['public_lib_points'] ?? 0;
    }
    $stmt_public_lib->close();
    
//================================= 11.3.3 Public access to museums ============================

$sql_access_museum = "
SELECT 
    SUM(CAST(total_visit AS DECIMAL(10,2))) AS meseum_total_visit, 
    SUM(CAST(int_male AS DECIMAL(10,2))) AS meseum_int_male, 
    SUM(CAST(int_female AS DECIMAL(10,2))) AS meseum_int_female,
    SUM(CAST(total_guest AS DECIMAL(10,2))) AS meseum_total_guest, 
    SUM(CAST(male_guest AS DECIMAL(10,2))) AS meseum_male_guest, 
    SUM(CAST(female_guest AS DECIMAL(10,2))) AS meseum_female_guest,
    SUM(CAST(total_points AS DECIMAL(10,2))) AS meseum_points
FROM tb_access_museum WHERE sdg_ID = 11 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_access_museum .= " AND created_year = ?";
    }

    $stmt_access_museum = $conn->prepare($sql_access_museum);
    if (! empty($selectedYear)) {
        $stmt_access_museum->bind_param("i", $selectedYear);
    }
    $stmt_access_museum->execute();
    $result_access_museum = $stmt_access_museum->get_result();

    $meseum_total_visit = $meseum_int_male =  $meseum_int_female = $meseum_total_guest = 
    $meseum_male_guest = $meseum_female_guest = $meseum_points = 0;

    if ($result_access_museum && $result_access_museum->num_rows > 0) {
        $countRow = $result_access_museum->fetch_assoc();
        $meseum_total_visit = $countRow['meseum_total_visit'] ?? 0;
        $meseum_int_male = $countRow['meseum_int_male'] ?? 0;
        $meseum_int_female = $countRow['meseum_int_female'] ?? 0;
        $meseum_total_guest = $countRow['meseum_total_guest'] ?? 0;
        $meseum_male_guest = $countRow['meseum_male_guest'] ?? 0;
        $meseum_female_guest = $countRow['meseum_female_guest'] ?? 0;
        $meseum_points = $countRow['meseum_points'] ?? 0;
    }
    $stmt_access_museum->close();
    
//==================================== 11.3.4 Public access to green spaces ============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - use subquery to aggregate per campus first, then sum
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_museum_data = "
    SELECT 
        SUM(campus_total_activities) AS total_activities,
        GROUP_CONCAT(campus_activities_list SEPARATOR '|') AS activities_list,
        GROUP_CONCAT(campus_activities_participants SEPARATOR '|') AS activities_participants,
        SUM(campus_total_public_events) AS total_public_events,
        GROUP_CONCAT(campus_public_events_list SEPARATOR '|') AS public_events_list,
        GROUP_CONCAT(campus_public_events_participants SEPARATOR '|') AS public_events_participants,
        SUM(campus_total_points) AS museum_data_pts
    FROM (
        SELECT 
            MAX(total_activities) AS campus_total_activities,
            MAX(activities_list) AS campus_activities_list,
            MAX(activities_participants) AS campus_activities_participants,
            MAX(total_public_events) AS campus_total_public_events,
            MAX(public_events_list) AS campus_public_events_list,
            MAX(public_events_participants) AS campus_public_events_participants,
            MAX(total_points) AS campus_total_points
        FROM tb_museum_data 
        WHERE sdg_ID = 11 AND $campusCondition$yearCondition
        GROUP BY campus, created_year
    ) AS campus_aggregated
    ";
} else {
    // Single campus view - use MAX to prevent multiplication from multiple rows
    $sql_museum_data = "
    SELECT 
        COALESCE(MAX(total_activities), 0) AS total_activities, 
        MAX(activities_list) AS activities_list, 
        MAX(activities_participants) AS activities_participants, 
        COALESCE(MAX(total_public_events), 0) AS total_public_events, 
        MAX(public_events_list) AS public_events_list, 
        MAX(public_events_participants) AS public_events_participants, 
        COALESCE(MAX(total_points), 0) AS museum_data_pts
    FROM tb_museum_data WHERE sdg_ID = 11 AND $campusCondition
    ";
    
    if (!empty($selectedYear)) {
        $sql_museum_data .= " AND created_year = ?";
    }
}

$stmt_museum_data = $conn->prepare($sql_museum_data);

if (!empty($selectedYear)) {
    $stmt_museum_data->bind_param("i", $selectedYear);
}

$stmt_museum_data->execute();
$count_museum_data  = $stmt_museum_data->get_result();

// Initialize variables
$total_activities = $museum_data_pts = $total_public_events = 0;
$activities_list = $activities_participants = $public_events_list = $public_events_participants = "N/A";

if ($count_museum_data && $count_museum_data->num_rows > 0) {
    $countRow  = $count_museum_data->fetch_assoc();
    $total_activities = $countRow['total_activities'] ?? 0;
    $activities_list = !empty($countRow['activities_list']) ? $countRow['activities_list'] : "N/A";
    $activities_participants = !empty($countRow['activities_participants']) ? $countRow['activities_participants'] : "N/A";
    $total_public_events = $countRow['total_public_events'] ?? 0;
    $public_events_list = !empty($countRow['public_events_list']) ? $countRow['public_events_list'] : "N/A";
    $public_events_participants = !empty($countRow['public_events_participants']) ? $countRow['public_events_participants'] : "N/A";
    $museum_data_pts = $countRow['museum_data_pts'] ?? 0;
}


//================================ 11.3.5 Arts and heritage contribution ================

$sql_heritage_con = "
SELECT 
    SUM(CAST(male_performers AS DECIMAL(10,2))) AS male_performers, 
    SUM(CAST(female_performers AS DECIMAL(10,2))) AS female_performers, 
    SUM(CAST(total_performers AS DECIMAL(10,2))) AS total_performers,
    SUM(CAST(total_performances AS DECIMAL(10,2))) AS total_performances, 
    SUM(CAST(total_internal_choir AS DECIMAL(10,2))) AS total_internal_choir, 
    SUM(CAST(total_external_choir AS DECIMAL(10,2))) AS total_external_choir,
    GROUP_CONCAT(choir_events_lists) AS choir_events_lists, 
    SUM(CAST(total_internal_theater AS DECIMAL(10,2))) AS total_internal_theater, 
    SUM(CAST(total_external_theater AS DECIMAL(10,2))) AS total_external_theater, 
    GROUP_CONCAT(theater_events_lists) AS theater_events_lists, 
    SUM(CAST(total_internal_dance AS DECIMAL(10,2))) AS total_internal_dance, 
    SUM(CAST(total_external_dance AS DECIMAL(10,2))) AS total_external_dance, 
    GROUP_CONCAT(dance_events_lists) AS dance_events_lists, 
    SUM(CAST(total_internal_band AS DECIMAL(10,2))) AS total_internal_band, 
    SUM(CAST(total_external_band AS DECIMAL(10,2))) AS total_external_band, 
    GROUP_CONCAT(band_events_lists) AS band_events_lists, 
    SUM(CAST(total_points AS DECIMAL(10,2))) AS heritage_con_points
FROM tb_arts_heritage_con WHERE sdg_ID = 11 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_heritage_con .= " AND created_year = ?";
    }

    $stmt_heritage_con = $conn->prepare($sql_heritage_con);
    if (! empty($selectedYear)) {
        $stmt_heritage_con->bind_param("i", $selectedYear);
    }
    $stmt_heritage_con->execute();
    $result_heritage_con = $stmt_heritage_con->get_result();

    $male_performers = $female_performers =  $total_performers = $total_performances = $total_internal_choir = 
    $total_external_choir = $choir_events_lists =  $total_internal_theater = $total_external_theater =  $theater_events_lists = 
    $total_internal_dance = $total_external_dance = $dance_events_lists = $total_internal_band = $total_external_band = $band_events_lists =  
    $heritage_con_points = 0;

    if ($result_heritage_con && $result_heritage_con->num_rows > 0) {
        $countRow = $result_heritage_con->fetch_assoc();
        $male_performers = $countRow['male_performers'] ?? 0;
        $female_performers = $countRow['female_performers'] ?? 0;
        $total_performers = $countRow['total_performers'] ?? 0;
        $total_performances = $countRow['total_performances'] ?? 0;
        $total_internal_choir = $countRow['total_internal_choir'] ?? 0;
        $total_external_choir = $countRow['total_external_choir'] ?? 0;
        $choir_events_lists = $countRow['choir_events_lists'] ?? 0;
        $total_internal_theater = $countRow['total_internal_theater'] ?? 0;
        $total_external_theater = $countRow['total_external_theater'] ?? 0;
        $theater_events_lists = $countRow['theater_events_lists'] ?? 0;
        $total_internal_dance = $countRow['total_internal_dance'] ?? 0;
        $total_external_dance = $countRow['total_external_dance'] ?? 0;
        $dance_events_lists = $countRow['dance_events_lists'] ?? 0;
        $total_internal_band = $countRow['total_internal_band'] ?? 0;
        $total_external_band = $countRow['total_external_band'] ?? 0;
        $band_events_lists = $countRow['band_events_lists'] ?? 0;
        $heritage_con_points = $countRow['heritage_con_points'] ?? 0;
    }
    $stmt_heritage_con->close();
    
    
//============================ donation query ==========================

$sql_donated_paint_sculp = "
SELECT 
    SUM(CAST(donated_paint_scupt AS DECIMAL(10,2))) AS donated_paint_scupt, 
    SUM(CAST(amount_donated_paint_sculp AS DECIMAL(10,2))) AS amount_donated_paint_sculp,
    SUM(CAST(total_points AS DECIMAL(10,2))) AS donated_paint_sculp_pts
FROM tb_donated_paint_sculp WHERE sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_donated_paint_sculp .= " AND created_year = ?";
}

$stmt_donated_paint_sculp = $conn->prepare($sql_donated_paint_sculp);

if (! empty($selectedYear)) {
$stmt_donated_paint_sculp->bind_param("i", $selectedYear);
}
$stmt_donated_paint_sculp->execute();

$count_donated_paint_sculp  = $stmt_donated_paint_sculp->get_result();

$donated_paint_scupt = $amount_donated_paint_sculp = $donated_paint_sculp_pts = 0;

if ($count_donated_paint_sculp && $count_donated_paint_sculp->num_rows > 0) {
$countRow  = $count_donated_paint_sculp->fetch_assoc();
$donated_paint_scupt = $countRow['donated_paint_scupt'] ?? 0;
$amount_donated_paint_sculp = $countRow['amount_donated_paint_sculp'] ?? 0;
$donated_paint_sculp_pts = $countRow['donated_paint_sculp_pts'] ?? 0;

}
$stmt_donated_paint_sculp->close();

//=============================== Arts and heritage contribution pts =======================

$arts_heritage_contri_pts = $heritage_con_points + $donated_paint_sculp_pts;
    
//================================== 11.3.6 Record and preserve cultural heritage ================

$sql_sdg11_ppa1 = "
SELECT SUM(total_proj_culture) AS total_proj_culture,
SUM(total_points) AS ppa1_points
FROM tb_rec_cultural_heritage WHERE sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg11_ppa1 .= " AND created_year = ?";
}

$stmt_sdg11_ppa1 = $conn->prepare($sql_sdg11_ppa1);

if (! empty($selectedYear)) {
$stmt_sdg11_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa1->execute();

$count_sdg11_ppa1 = $stmt_sdg11_ppa1->get_result();

$total_proj_culture = $ppa1_points = 0;
if ($count_sdg11_ppa1 && $count_sdg11_ppa1->num_rows > 0) {
$countRow  = $count_sdg11_ppa1->fetch_assoc();
$total_proj_culture = $countRow['total_proj_culture'] ?? 0;
$ppa1_points = $countRow['ppa1_points'] ?? 0;
}
$stmt_sdg11_ppa1->close();


$sql_sdg11_ppa1_details = "
SELECT culture_content_id, project_title, short_description, total_cost, fund_source
FROM tb_cultural_heri_content WHERE sdg_ID = 11 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg11_ppa1_details .= " AND created_year = ?";
}

$stmt_sdg11_ppa1_details = $conn->prepare($sql_sdg11_ppa1_details);
if (!empty($selectedYear)) {
    $stmt_sdg11_ppa1_details->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa1_details->execute();
$sdg11_ppa1_details_result = $stmt_sdg11_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg11_ppa1_details = [];
if ($sdg11_ppa1_details_result && $sdg11_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg11_ppa1_details_result->fetch_assoc()) {
        $sdg11_ppa1_details[] = [
            'id' => $row['culture_content_id'],
            'title' => $row['project_title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg11_ppa1_details->close();

//============================= 11.3.6 Record and preserve cultural heritage ================

$sql_sdg11_ppa2 = "
SELECT SUM(total_support_arts_heritage) AS total_support_arts_heritage,
SUM(total_points) AS ppa2_points
FROM tb_ppa_contents
WHERE subindicator_no = '11.3.7' AND sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg11_ppa2 .= " AND created_year = ?";
}

$stmt_sdg11_ppa2 = $conn->prepare($sql_sdg11_ppa2);

if (! empty($selectedYear)) {
$stmt_sdg11_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa2->execute();

$count_sdg11_ppa2  = $stmt_sdg11_ppa2->get_result();

$total_support_arts_heritage = $ppa2_points = 0;
if ($count_sdg11_ppa2 && $count_sdg11_ppa2->num_rows > 0) {
$countRow  = $count_sdg11_ppa2->fetch_assoc();
$total_support_arts_heritage = $countRow['total_support_arts_heritage'] ?? 0;
$ppa2_points = $countRow['ppa2_points'] ?? 0;
}
$stmt_sdg11_ppa2->close();


$sql_sdg11_ppa2_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '11.3.7' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg11_ppa2_details .= " AND created_year = ?";
}

$stmt_sdg11_ppa2_details = $conn->prepare($sql_sdg11_ppa2_details);
if (!empty($selectedYear)) {
    $stmt_sdg11_ppa2_details->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa2_details->execute();
$sdg11_ppa2_details_result = $stmt_sdg11_ppa2_details->get_result();

// Initialize an array to hold research details
$sdg11_ppa2_details = [];
if ($sdg11_ppa2_details_result && $sdg11_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg11_ppa2_details_result->fetch_assoc()) {
        $sdg11_ppa2_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg11_ppa2_details->close();


//============================= Support of arts and heritage points =====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 69
        AND sdg_ID = 11 AND $campusCondition
    ";
} else {
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 30), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 69
        AND sdg_ID = 11 AND $campusCondition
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

//================================= 11.4.1 Arts and heritage expenditure =======================

$sql_budget_expenditure = "
SELECT 
    SUM(CAST(total_expenditure AS DECIMAL(10,2))) AS meseum_total_expenditure, 
    AVG(CAST(budget_utilized_percentage AS DECIMAL(10,2))) AS budget_utilized_percentage, 
    AVG(CAST(expenditure_allotted_percentage AS DECIMAL(10,2))) AS expenditure_allotted_percentage
FROM tb_budget_expenditure WHERE sdg_ID = 11 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_budget_expenditure .= " AND created_year = ?";
    }

    $stmt_budget_expenditure = $conn->prepare($sql_budget_expenditure);
    if (! empty($selectedYear)) {
        $stmt_budget_expenditure->bind_param("i", $selectedYear);
    }
    $stmt_budget_expenditure->execute();
    $result_budget_expenditure = $stmt_budget_expenditure->get_result();

    $meseum_total_expenditure = $budget_utilized_percentage = $expenditure_allotted_percentage = 0;

    if ($result_budget_expenditure && $result_budget_expenditure->num_rows > 0) {
        $countRow = $result_budget_expenditure->fetch_assoc();
        $meseum_total_expenditure = $countRow['meseum_total_expenditure'] ?? 0;
        $budget_utilized_percentage = $countRow['budget_utilized_percentage'] ?? 0;
        $expenditure_allotted_percentage = $countRow['expenditure_allotted_percentage'] ?? 0;
    }
    $stmt_budget_expenditure->close();
    
//================================ 1.4 total points ===============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 70
        AND sdg_ID = 11 AND $campusCondition
    ";
} else {
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 5), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 70
        AND sdg_ID = 11 AND $campusCondition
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
    
//======================== 11.5.1.1 Student commuting practices ===============

$sql_transport_data = "
SELECT 
    SUM(walk_male) AS walk_male,
    SUM(walk_female) AS walk_female,
    SUM(walk_to_school) AS walk_to_school,
    SUM(bicycle_male) AS bicycle_male,
    SUM(bicycle_female) AS bicycle_female,
    SUM(bicycle) AS bicycle,
    SUM(commute_male) AS commute_male,
    SUM(commute_female) AS commute_female,
    SUM(commute) AS commute,
    SUM(vehicle_male) AS vehicle_male,
    SUM(vehicle_female) AS vehicle_female,
    SUM(own_vehicle) AS own_vehicle,
    SUM(carpool_male) AS carpool_male,
    SUM(carpool_female) AS carpool_female,
    SUM(carpool) AS carpool,
    AVG(walk_percentage) AS walk_percentage,
    AVG(bicycle_percentage) AS bicycle_percentage,
    AVG(commute_percentage) AS commute_percentage,
    AVG(own_vehicle_percentage) AS own_vehicle_percentage,
    AVG(carpool_percentage) AS carpool_percentage
FROM tb_transportation_data WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_transport_data .= " AND created_year = ?";
}

$stmt_transport_data = $conn->prepare($sql_transport_data);
if (! empty($selectedYear)) {
$stmt_transport_data->bind_param("i", $selectedYear);
}
$stmt_transport_data->execute();
$count_transport_data = $stmt_transport_data->get_result();

$stud_walk_male = $stud_walk_female = $stud_walk_to_work = $stud_bicycle_male = $stud_bicycle_female = $stud_bicycle_total =
$stud_commute_male = $stud_commute_female = $stud_commute_total = $stud_own_vehicle_male = $stud_own_vehicle_female = $stud_own_vehicle_total =
$stud_carpool_male = $stud_carpool_female = $stud_carpool_total = $stud_walk_percentage = $stud_bicycle_percentage = $stud_commute_percentage =
$stud_own_vehicle_percentage = $stud_carpool_percentage = 0;

if ($count_transport_data && $count_transport_data->num_rows > 0) {
    $countRow  = $count_transport_data->fetch_assoc();

    $stud_walk_male = $countRow['walk_male'] ?? 0;
    $stud_walk_female = $countRow['walk_female'] ?? 0;
    $stud_walk_to_work = $countRow['walk_to_school'] ?? 0;
    $stud_bicycle_male = $countRow['bicycle_male'] ?? 0;
    $stud_bicycle_female = $countRow['bicycle_female'] ?? 0;
    $stud_bicycle_total = $countRow['bicycle'] ?? 0;
    $stud_commute_male = $countRow['commute_male'] ?? 0;
    $stud_commute_female = $countRow['commute_female'] ?? 0;
    $stud_commute_total = $countRow['commute'] ?? 0;
    $stud_own_vehicle_male = $countRow['vehicle_male'] ?? 0;
    $stud_own_vehicle_female = $countRow['vehicle_female'] ?? 0;
    $stud_own_vehicle_total = $countRow['own_vehicle'] ?? 0;
    $stud_carpool_male = $countRow['carpool_male'] ?? 0;
    $stud_carpool_female = $countRow['carpool_female'] ?? 0;
    $stud_carpool_total = $countRow['carpool'] ?? 0;
    $stud_walk_percentage = $countRow['walk_percentage'] ?? 0;
    $stud_bicycle_percentage = $countRow['bicycle_percentage'] ?? 0;
    $stud_commute_percentage = $countRow['commute_percentage'] ?? 0;
    $stud_own_vehicle_percentage = $countRow['own_vehicle_percentage'] ?? 0;
    $stud_carpool_percentage = $countRow['carpool_percentage'] ?? 0;
}

$stmt_transport_data->close();

    
//============================= 11.5.1.2 Employee commuting practices ======================

$sql_transport_emp_data = "
SELECT 
    SUM(walk_male) AS walk_male,
    SUM(walk_female) AS walk_female,
    SUM(walk_to_work) AS walk_to_work,
    SUM(bicycle_male) AS bicycle_male,
    SUM(bicycle_female) AS bicycle_female,
    SUM(bicycle_total) AS bicycle_total,
    SUM(commute_male) AS commute_male,
    SUM(commute_female) AS commute_female,
    SUM(commute_total) AS commute_total,
    SUM(own_vehicle_male) AS own_vehicle_male,
    SUM(own_vehicle_female) AS own_vehicle_female,
    SUM(own_vehicle_total) AS own_vehicle_total,
    SUM(carpool_male) AS carpool_male,
    SUM(carpool_female) AS carpool_female,
    SUM(carpool_total) AS carpool_total,
    AVG(walk_percentage) AS walk_percentage,
    AVG(bicycle_percentage) AS bicycle_percentage,
    AVG(commute_percentage) AS commute_percentage,
    AVG(own_vehicle_percentage) AS own_vehicle_percentage,
    AVG(carpool_percentage) AS carpool_percentage
FROM tb_transportation_emp_data WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_transport_emp_data .= " AND created_year = ?";
}

$stmt_transport_emp_data = $conn->prepare($sql_transport_emp_data);
if (! empty($selectedYear)) {
$stmt_transport_emp_data->bind_param("i", $selectedYear);
}
$stmt_transport_emp_data->execute();
$count_transport_emp_data = $stmt_transport_emp_data->get_result();

$walk_male = $walk_female = $walk_to_work = $bicycle_male = $bicycle_female = $bicycle_total =
$commute_male = $commute_female = $commute_total = $own_vehicle_male = $own_vehicle_female = $own_vehicle_total =
$carpool_male = $carpool_female = $carpool_total = $walk_percentage = $bicycle_percentage = $commute_percentage =
$own_vehicle_percentage = $carpool_percentage = 0;

if ($count_transport_emp_data && $count_transport_emp_data->num_rows > 0) {
    $countRow  = $count_transport_emp_data->fetch_assoc();

    $walk_male = $countRow['walk_male'] ?? 0;
    $walk_female = $countRow['walk_female'] ?? 0;
    $walk_to_work = $countRow['walk_to_work'] ?? 0;
    $bicycle_male = $countRow['bicycle_male'] ?? 0;
    $bicycle_female = $countRow['bicycle_female'] ?? 0;
    $bicycle_total = $countRow['bicycle_total'] ?? 0;
    $commute_male = $countRow['commute_male'] ?? 0;
    $commute_female = $countRow['commute_female'] ?? 0;
    $commute_total = $countRow['commute_total'] ?? 0;
    $own_vehicle_male = $countRow['own_vehicle_male'] ?? 0;
    $own_vehicle_female = $countRow['own_vehicle_female'] ?? 0;
    $own_vehicle_total = $countRow['own_vehicle_total'] ?? 0;
    $carpool_male = $countRow['carpool_male'] ?? 0;
    $carpool_female = $countRow['carpool_female'] ?? 0;
    $carpool_total = $countRow['carpool_total'] ?? 0;
    $walk_percentage = $countRow['walk_percentage'] ?? 0;
    $bicycle_percentage = $countRow['bicycle_percentage'] ?? 0;
    $commute_percentage = $countRow['commute_percentage'] ?? 0;
    $own_vehicle_percentage = $countRow['own_vehicle_percentage'] ?? 0;
    $carpool_percentage = $countRow['carpool_percentage'] ?? 0;
}

$stmt_transport_emp_data->close();

//=================================== 11.5.1.3 Campus population commuting practices ==============

$sql_transport_percent = "
SELECT 
    AVG(walk_percentage) AS walk_percentage,
    AVG(bicycle_percentage) AS bicycle_percentage,
    AVG(commute_percentage) AS commute_percentage,
    AVG(own_vehicle_percentage) AS own_vehicle_percentage,
    AVG(carpool_percentage) AS carpool_percentage
FROM tb_transportation_percentages WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_transport_percent .= " AND created_year = ?";
}

$stmt_transport_percent = $conn->prepare($sql_transport_percent);
if (! empty($selectedYear)) {
$stmt_transport_percent->bind_param("i", $selectedYear);
}
$stmt_transport_percent->execute();
$count_transport_percent = $stmt_transport_percent->get_result();

$percent_campus_walk = $percent_campus_bike = $percent_campus_commute = $percent_campus_vehicle = 
$percent_campus_carpool = 0;

if ($count_transport_percent && $count_transport_percent->num_rows > 0) {
$countRow  = $count_transport_percent->fetch_assoc();

$percent_campus_walk = $countRow ['walk_percentage'] ?? 0;
$percent_campus_bike = $countRow['bicycle_percentage'] ?? 0;
$percent_campus_commute = $countRow ['commute_percentage'] ?? 0;
$percent_campus_vehicle = $countRow['own_vehicle_percentage'] ?? 0;
$percent_campus_carpool = $countRow ['carpool_percentage'] ?? 0;

}

$stmt_transport_percent->close();


//======================== 11.5.2 Promote sustainable commuting ======================

$sql_sdg11_ppa3 = "
SELECT SUM(total_ppas_promote_sustainable_commuting) AS total_ppas_promote_sustainable_commuting,
SUM(total_points) AS ppa3_points
FROM tb_ppa_contents
WHERE subindicator_no = '11.5.2' AND sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg11_ppa3 .= " AND created_year = ?";
}

$stmt_sdg11_ppa3 = $conn->prepare($sql_sdg11_ppa3);

if (! empty($selectedYear)) {
$stmt_sdg11_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa3->execute();

$count_sdg11_ppa3  = $stmt_sdg11_ppa3->get_result();

$total_ppas_promote_sustainable_commuting = $ppa3_points = 0;

if ($count_sdg11_ppa3 && $count_sdg11_ppa3->num_rows > 0) {
$countRow  = $count_sdg11_ppa3->fetch_assoc();
$total_ppas_promote_sustainable_commuting = $countRow['total_ppas_promote_sustainable_commuting'] ?? 0;
$ppa3_points = $countRow['ppa3_points'] ?? 0;
}
$stmt_sdg11_ppa3->close();


$sql_sdg11_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '11.5.2' AND $campusCondition
"; 

if (!empty($selectedYear)) {
    $sql_sdg11_ppa3_details .= " AND created_year = ?";
}

$stmt_sdg11_ppa3_details = $conn->prepare($sql_sdg11_ppa3_details);
if (!empty($selectedYear)) {
    $stmt_sdg11_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa3_details->execute();
$sdg11_ppa3_details_result = $stmt_sdg11_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg11_ppa3_details = [];
if ($sdg11_ppa3_details_result && $sdg11_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg11_ppa3_details_result->fetch_assoc()) {
        $sdg11_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg11_ppa3_details->close();


//================================== 11.5.3 Allow remote working =======================

$sql_sdg11_ppa4 = "
SELECT SUM(total_ppas_allow_remote_working) AS total_ppas_allow_remote_working,
SUM(total_points) AS ppa4_points
FROM tb_ppa_contents
WHERE subindicator_no = '11.5.3' AND sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg11_ppa4 .= " AND created_year = ?";
}

$stmt_sdg11_ppa4 = $conn->prepare($sql_sdg11_ppa4);

if (! empty($selectedYear)) {
$stmt_sdg11_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa4->execute();

$count_sdg11_ppa4  = $stmt_sdg11_ppa4->get_result();

$total_ppas_allow_remote_working = $ppa4_points = 0;
if ($count_sdg11_ppa4 && $count_sdg11_ppa4->num_rows > 0) {
$countRow  = $count_sdg11_ppa4->fetch_assoc();
$total_ppas_allow_remote_working = $countRow['total_ppas_allow_remote_working'] ?? 0;
$ppa4_points = $countRow['ppa4_points'] ?? 0;
}
$stmt_sdg11_ppa4->close();


$sql_sdg11_ppa4_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '11.5.3' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg11_ppa4_details .= " AND created_year = ?";
}

$stmt_sdg11_ppa4_details = $conn->prepare($sql_sdg11_ppa4_details);
if (!empty($selectedYear)) {
    $stmt_sdg11_ppa4_details->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa4_details->execute();
$sdg11_ppa4_details_result = $stmt_sdg11_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg11_ppa4_details = [];
if ($sdg11_ppa4_details_result && $sdg11_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg11_ppa4_details_result->fetch_assoc()) {
        $sdg11_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg11_ppa4_details->close();


//=============================== 11.5.4 Proportion of employees that practice remote working ==============


$sql_emp_work_arrange = "
SELECT 
    SUM(CAST(total_flexible_employees AS DECIMAL(10,2))) AS total_flexible_employees, 
    SUM(CAST(male_flexible_employees AS DECIMAL(10,2))) AS male_flexible_employees, 
    SUM(CAST(female_flexible_employees AS DECIMAL(10,2))) AS female_flexible_employees,
    SUM(CAST(total_remote_employees AS DECIMAL(10,2))) AS total_remote_employees, 
    SUM(CAST(male_remote_employees AS DECIMAL(10,2))) AS male_remote_employees, 
    SUM(CAST(female_remote_employees AS DECIMAL(10,2))) AS female_remote_employees,
    SUM(CAST(total_condensed_week_employees AS DECIMAL(10,2))) AS total_condensed_week_employees, 
    SUM(CAST(male_condensed_week_employees AS DECIMAL(10,2))) AS male_condensed_week_employees, 
    SUM(CAST(female_condensed_week_employees AS DECIMAL(10,2))) AS female_condensed_week_employees, 
    AVG(CAST(sustainable_work_percentage AS DECIMAL(10,2))) AS sustainable_work_percentage, 
    SUM(CAST(total_points AS DECIMAL(10,2))) AS work_arrange_points
FROM tb_employee_work_arrangements WHERE sdg_ID = 11 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_emp_work_arrange .= " AND created_year = ?";
    }

    $stmt_emp_work_arrange = $conn->prepare($sql_emp_work_arrange);
    if (! empty($selectedYear)) {
        $stmt_emp_work_arrange->bind_param("i", $selectedYear);
    }
    $stmt_emp_work_arrange->execute();
    $result_emp_work_arrange = $stmt_emp_work_arrange->get_result();

    $total_flexible_employees = $male_flexible_employees =  $female_flexible_employees = $total_remote_employees = $male_remote_employees = 
    $female_remote_employees = $total_condensed_week_employees =  $male_condensed_week_employees = $female_condensed_week_employees =  $sustainable_work_percentage = 
    $work_arrange_points  = 0;

    if ($result_emp_work_arrange && $result_emp_work_arrange->num_rows > 0) {
        $countRow = $result_emp_work_arrange->fetch_assoc();
        $total_flexible_employees = $countRow['total_flexible_employees'] ?? 0;
        $male_flexible_employees = $countRow['male_flexible_employees'] ?? 0;
        $female_flexible_employees = $countRow['female_flexible_employees'] ?? 0;
        $total_remote_employees = $countRow['total_remote_employees'] ?? 0;
        $male_remote_employees = $countRow['male_remote_employees'] ?? 0;
        $female_remote_employees = $countRow['female_remote_employees'] ?? 0;
        $total_condensed_week_employees = $countRow['total_condensed_week_employees'] ?? 0;
        $male_condensed_week_employees = $countRow['male_condensed_week_employees'] ?? 0;
        $female_condensed_week_employees = $countRow['female_condensed_week_employees'] ?? 0;
        $sustainable_work_percentage = $countRow['sustainable_work_percentage'] ?? 0;
        $work_arrange_points = $countRow['work_arrange_points'] ?? 0;
    }
    $stmt_emp_work_arrange->close();
    
    
//========================== 11.5.5 Affordable housing for employees ============================

$sql_emp_housing_stats = "
SELECT 
    SUM(own_house) AS own_house,
    SUM(own_house_male) AS own_house_male,
    SUM(own_house_female) AS own_house_female,
    SUM(living_relatives) AS living_relatives,
    SUM(living_with_relatives_male) AS living_with_relatives_male,
    SUM(living_with_relatives_female) AS living_with_relatives_female,
    SUM(boarding) AS boarding,
    SUM(boarding_house_male) AS boarding_house_male,
    SUM(boarding_house_female) AS boarding_house_female,
    SUM(apartment) AS apartment,
    SUM(apartment_rental_male) AS apartment_rental_male,
    SUM(apartment_rental_female) AS apartment_rental_female,
    SUM(dormitory) AS dormitory,
    SUM(dormitory_male) AS dormitory_male,
    SUM(dormitory_female) AS dormitory_female,
    AVG(own_house_percentage) AS own_house_percentage,
    AVG(living_with_relatives_percentage) AS living_with_relatives_percentage,
    AVG(boarding_house_percentage) AS boarding_house_percentage,
    AVG(apartment_rental_percentage) AS apartment_rental_percentage,
    AVG(dormitory_percentage) AS dormitory_percentage
FROM tb_housing_statistics_emp WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_emp_housing_stats .= " AND created_year = ?";
}

$stmt_emp_housing_stats = $conn->prepare($sql_emp_housing_stats);
if (! empty($selectedYear)) {
$stmt_emp_housing_stats->bind_param("i", $selectedYear);
}
$stmt_emp_housing_stats->execute();
$count_emp_housing_stats = $stmt_emp_housing_stats->get_result();

$total_emp_own_house = $male_emp_own_house = $female_emp_own_house = $total_emp_living_relatives = 
$male_emp_living_relatives = $female_emp_living_relatives = $total_emp_board_house = $total_emp_board_house = 
$male_emp_board_house = $female_emp_board_house = $total_emp_apartment = $male_emp_apartment = $female_emp_apartment = 
$total_emp_Dormitory = $male_emp_dormitory = $female_emp_dormitory = $percent_emp_own_house = $percent_emp_living_relatives = 
$percent_emp_boarding = $percent_emp_apartment = $percent_emp_dormitory = 0;

if ($count_emp_housing_stats && $count_emp_housing_stats->num_rows > 0) {
$countRow  = $count_emp_housing_stats->fetch_assoc();

$total_emp_own_house = $countRow ['own_house'] ?? 0;
$male_emp_own_house = $countRow['own_house_male'] ?? 0;
$female_emp_own_house = $countRow ['own_house_female'] ?? 0;
$total_emp_living_relatives = $countRow['living_relatives'] ?? 0;
$male_emp_living_relatives = $countRow ['living_with_relatives_male'] ?? 0;
$female_emp_living_relatives = $countRow['living_with_relatives_female'] ?? 0;
$total_emp_board_house = $countRow ['boarding'] ?? 0;
$male_emp_board_house = $countRow['boarding_house_male'] ?? 0;
$female_emp_board_house = $countRow ['boarding_house_female'] ?? 0;
$total_emp_apartment = $countRow['apartment'] ?? 0;
$male_emp_apartment = $countRow ['apartment_rental_male'] ?? 0;
$female_emp_apartment = $countRow['apartment_rental_female'] ?? 0;
$total_emp_Dormitory = $countRow ['dormitory'] ?? 0;
$male_emp_dormitory = $countRow['dormitory_male'] ?? 0;
$female_emp_dormitory = $countRow ['dormitory_female'] ?? 0;
$percent_emp_own_house = $countRow['own_house_percentage'] ?? 0;
$percent_emp_living_relatives = $countRow ['living_with_relatives_percentage'] ?? 0;
$percent_emp_boarding = $countRow['boarding_house_percentage'] ?? 0;
$percent_emp_apartment = $countRow ['apartment_rental_percentage'] ?? 0;
$percent_emp_dormitory = $countRow['dormitory_percentage'] ?? 0;

}

$stmt_emp_housing_stats->close();
//==================================== 11.5.5 PPA content ==============================


$sql_sdg11_ppa5 = "
SELECT SUM(total_ppa) AS total_ppa5,SUM(total_housing) AS total_housing, SUM(housing_male) AS housing_male, 
SUM(housing_female) AS housing_female, SUM(total_points) AS housing_points
FROM tb_housing WHERE sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg11_ppa5 .= " AND created_year = ?";
}

$stmt_sdg11_ppa5 = $conn->prepare($sql_sdg11_ppa5);

if (! empty($selectedYear)) {
$stmt_sdg11_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa5->execute();

$count_sdg11_ppa5  = $stmt_sdg11_ppa5->get_result();

$total_ppa5 = $total_housing = $housing_male = $housing_female = $housing_points = 0;
if ($count_sdg11_ppa5 && $count_sdg11_ppa5->num_rows > 0) {
$countRow  = $count_sdg11_ppa5->fetch_assoc();
$total_ppa5 = $countRow['total_ppa5'] ?? 0;
$total_housing = $countRow['total_housing'] ?? 0;
$housing_male = $countRow['housing_male'] ?? 0;
$housing_female = $countRow['housing_female'] ?? 0;
$housing_points = $countRow['housing_points'] ?? 0;

}
$stmt_sdg11_ppa5->close();


$sql_sdg11_ppa5_details = "
SELECT house_content_id, title_ppa, description, total_cost, fund_source
FROM tb_housing_content WHERE sdg_ID = 11 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg11_ppa5_details .= " AND created_year = ?";
}

$stmt_sdg11_ppa5_details = $conn->prepare($sql_sdg11_ppa5_details);
if (!empty($selectedYear)) {
    $stmt_sdg11_ppa5_details->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa5_details->execute();
$sdg11_ppa5_details_result = $stmt_sdg11_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg11_ppa5_details = [];
if ($sdg11_ppa5_details_result && $sdg11_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg11_ppa5_details_result->fetch_assoc()) {
        $sdg11_ppa5_details[] = [
            'id' => $row['house_content_id'],
            'title' => $row['title_ppa'],
            'short_description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg11_ppa5_details->close();


//================================= 11.5.6 Affordable housing for students ==================

$sql_stud_housing_stats = "
SELECT 
    SUM(own_house) AS own_house,
    SUM(own_house_male) AS own_house_male,
    SUM(own_house_female) AS own_house_female,
    SUM(living_relatives) AS living_relatives,
    SUM(living_with_relatives_male) AS living_with_relatives_male,
    SUM(living_with_relatives_female) AS living_with_relatives_female,
    SUM(boarding) AS boarding,
    SUM(boarding_house_male) AS boarding_house_male,
    SUM(boarding_house_female) AS boarding_house_female,
    SUM(apartment) AS apartment,
    SUM(apartment_rental_male) AS apartment_rental_male,
    SUM(apartment_rental_female) AS apartment_rental_female,
    SUM(dormitory) AS dormitory,
    SUM(dormitory_male) AS dormitory_male,
    SUM(dormitory_female) AS dormitory_female,
    AVG(own_house_percentage) AS own_house_percentage,
    AVG(living_with_relatives_percentage) AS living_with_relatives_percentage,
    AVG(boarding_house_percentage) AS boarding_house_percentage,
    AVG(apartment_rental_percentage) AS apartment_rental_percentage,
    AVG(dormitory_percentage) AS dormitory_percentage
FROM tb_housing_statistics WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_stud_housing_stats .= " AND created_year = ?";
}

$stmt_stud_housing_stats = $conn->prepare($sql_stud_housing_stats);
if (! empty($selectedYear)) {
$stmt_stud_housing_stats->bind_param("i", $selectedYear);
}
$stmt_stud_housing_stats->execute();
$count_stud_housing_stats = $stmt_stud_housing_stats->get_result();

$total_stud_own_house = $male_stud_own_house = $female_stud_own_house = $total_stud_living_relatives = 
$male_stud_living_relatives = $female_stud_living_relatives = $total_stud_board_house = $total_stud_board_house = 
$male_stud_board_house = $female_stud_board_house = $total_stud_apartment = $male_stud_apartment = $female_stud_apartment = 
$total_stud_Dormitory = $male_stud_dormitory = $female_stud_dormitory = $percent_stud_own_house = $percent_stud_living_relatives = 
$percent_stud_boarding = $percent_stud_apartment = $percent_stud_dormitory = 0;

if ($count_stud_housing_stats && $count_stud_housing_stats->num_rows > 0) {
$countRow  = $count_stud_housing_stats->fetch_assoc();

$total_stud_own_house = $countRow ['own_house'] ?? 0;
$male_stud_own_house = $countRow['own_house_male'] ?? 0;
$female_stud_own_house = $countRow ['own_house_female'] ?? 0;
$total_stud_living_relatives = $countRow['living_relatives'] ?? 0;
$male_stud_living_relatives = $countRow ['living_with_relatives_male'] ?? 0;
$female_stud_living_relatives = $countRow['living_with_relatives_female'] ?? 0;
$total_stud_board_house = $countRow ['boarding'] ?? 0;
$male_stud_board_house = $countRow['boarding_house_male'] ?? 0;
$female_stud_board_house = $countRow ['boarding_house_female'] ?? 0;
$total_stud_apartment = $countRow['apartment'] ?? 0;
$male_stud_apartment = $countRow ['apartment_rental_male'] ?? 0;
$female_stud_apartment = $countRow['apartment_rental_female'] ?? 0;
$total_stud_Dormitory = $countRow ['dormitory'] ?? 0;
$male_stud_dormitory = $countRow['dormitory_male'] ?? 0;
$female_stud_dormitory = $countRow ['dormitory_female'] ?? 0;
$percent_stud_own_house = $countRow['own_house_percentage'] ?? 0;
$percent_stud_living_relatives = $countRow ['living_with_relatives_percentage'] ?? 0;
$percent_stud_boarding = $countRow['boarding_house_percentage'] ?? 0;
$percent_stud_apartment = $countRow ['apartment_rental_percentage'] ?? 0;
$percent_stud_dormitory = $countRow['dormitory_percentage'] ?? 0;

}

$stmt_stud_housing_stats->close();

    
//==================================== 11.5.6 PPA content ==============================


$sql_sdg11_ppa6 = "
SELECT SUM(total_ppa) AS total_ppa6,SUM(total_housing) AS stud_total_housing, SUM(housing_male) AS stud_housing_male, 
SUM(housing_female) AS stud_housing_female, SUM(total_points) AS stud_housing_points
FROM tb_stud_housing WHERE sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg11_ppa6 .= " AND created_year = ?";
}

$stmt_sdg11_ppa6 = $conn->prepare($sql_sdg11_ppa6);

if (! empty($selectedYear)) {
$stmt_sdg11_ppa6->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa6->execute();

$count_sdg11_ppa6  = $stmt_sdg11_ppa6->get_result();

$total_ppa6 = $stud_total_housing = $stud_housing_male = $stud_housing_female = $stud_housing_points = 0;
if ($count_sdg11_ppa6 && $count_sdg11_ppa6->num_rows > 0) {
$countRow  = $count_sdg11_ppa6->fetch_assoc();
$total_ppa6 = $countRow['total_ppa6'] ?? 0;
$stud_total_housing = $countRow['stud_total_housing'] ?? 0;
$stud_housing_male = $countRow['stud_housing_male'] ?? 0;
$stud_housing_female = $countRow['stud_housing_female'] ?? 0;
$stud_housing_points = $countRow['stud_housing_points'] ?? 0;

}
$stmt_sdg11_ppa6->close();


$sql_sdg11_ppa6_details = "
SELECT house_content_id, title_ppa, description, total_cost, fund_source
FROM tb_stud_house_content WHERE sdg_ID = 11 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg11_ppa6_details .= " AND created_year = ?";
}

$stmt_sdg11_ppa6_details = $conn->prepare($sql_sdg11_ppa6_details);
if (!empty($selectedYear)) {
    $stmt_sdg11_ppa6_details->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa6_details->execute();
$sdg11_ppa6_details_result = $stmt_sdg11_ppa6_details->get_result();

// Initialize an array to hold research details
$sdg11_ppa6_details = [];
if ($sdg11_ppa6_details_result && $sdg11_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg11_ppa6_details_result->fetch_assoc()) {
        $sdg11_ppa6_details[] = [
            'id' => $row['house_content_id'],
            'title' => $row['title_ppa'],
            'short_description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg11_ppa6_details->close();


//====================== 11.5.7 Pedestrian priority on campus ========================

$sql_sdg11_ppa7 = "
SELECT SUM(total_pedestrian_access) AS total_pedestrian_access, 
SUM(total_ppas_pedestrian) AS total_ppas_pedestrian, SUM(total_points) AS ppa7_points
FROM tb_pedestrian_priority WHERE sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg11_ppa7 .= " AND created_year = ?";
}

$stmt_sdg11_ppa7 = $conn->prepare($sql_sdg11_ppa7);

if (! empty($selectedYear)) {
$stmt_sdg11_ppa7->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa7->execute();

$count_sdg11_ppa7  = $stmt_sdg11_ppa7->get_result();

$total_pedestrian_access = $total_ppas_pedestrian = $ppa7_points = 0;
if ($count_sdg11_ppa7 && $count_sdg11_ppa7->num_rows > 0) {
$countRow  = $count_sdg11_ppa7->fetch_assoc();
$total_pedestrian_access = $countRow['total_pedestrian_access'] ?? 0;
$total_ppas_pedestrian = $countRow['total_ppas_pedestrian'] ?? 0;
$ppa7_points = $countRow['ppa7_points'] ?? 0;

}
$stmt_sdg11_ppa7->close();


$sql_sdg11_ppa7_details = "
SELECT id, title_ppa, short_description, total_cost, fund_source
FROM tb_ppa_pedestrian_priority WHERE sdg_ID = 11 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg11_ppa7_details .= " AND created_year = ?";
}

$stmt_sdg11_ppa7_details = $conn->prepare($sql_sdg11_ppa7_details);
if (!empty($selectedYear)) {
    $stmt_sdg11_ppa7_details->bind_param("i", $selectedYear);
}
$stmt_sdg11_ppa7_details->execute();
$sdg11_ppa7_details_result = $stmt_sdg11_ppa7_details->get_result();

// Initialize an array to hold research details
$sdg11_ppa7_details = [];
if ($sdg11_ppa7_details_result && $sdg11_ppa7_details_result->num_rows > 0) {
    while ($row = $sdg11_ppa7_details_result->fetch_assoc()) {
        $sdg11_ppa7_details[] = [
            'id' => $row['id'],
            'title' => $row['title_ppa'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg11_ppa7_details->close();


//======================== 11.5.8 Local authority collaboration regarding planning and development =========

$sql_authority_collab = "
SELECT SUM(collab_count) AS collab_count, SUM(total_points) AS auth_collab_points
FROM tb_authority_collab WHERE sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_authority_collab .= " AND created_year = ?";
}

$stmt_authority_collab = $conn->prepare($sql_authority_collab);

if (! empty($selectedYear)) {
$stmt_authority_collab->bind_param("i", $selectedYear);
}
$stmt_authority_collab->execute();

$count_authority_collab  = $stmt_authority_collab->get_result();

$collab_count = $auth_collab_points = 0;
if ($count_authority_collab && $count_authority_collab->num_rows > 0) {
$countRow  = $count_authority_collab->fetch_assoc();
$collab_count = $countRow['collab_count'] ?? 0;
$auth_collab_points = $countRow['auth_collab_points'] ?? 0;

}
$stmt_authority_collab->close();


//============================== 11.5.9 Planning development-new build standards ==========================

$sql_new_standards = "
SELECT SUM(total_policy) AS total_policy, SUM(total_campus_prac) AS total_campus_prac,
SUM(total_points) AS new_standard_pts
FROM tb_new_standards WHERE sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_new_standards .= " AND created_year = ?";
}

$stmt_new_standards = $conn->prepare($sql_new_standards);

if (! empty($selectedYear)) {
$stmt_new_standards->bind_param("i", $selectedYear);
}
$stmt_new_standards->execute();

$count_new_standards  = $stmt_new_standards->get_result();

$total_policy = $total_campus_prac = $new_standard_pts = 0;
if ($count_new_standards && $count_new_standards->num_rows > 0) {
$countRow  = $count_new_standards->fetch_assoc();
$total_policy = $countRow['total_policy'] ?? 0;
$total_campus_prac = $countRow['total_campus_prac'] ?? 0;
$new_standard_pts = $countRow['new_standard_pts'] ?? 0;

}
$stmt_new_standards->close();


//============================== 11.5.10 Build on brownfield sites ====================

$sql_brownfield = "
SELECT 
    SUM(CAST(total_policy AS DECIMAL(10,2))) AS brwn_field_policy, 
    SUM(CAST(campus_infrastruct AS DECIMAL(10,2))) AS campus_infrastruct,
    SUM(CAST(total_cost AS DECIMAL(10,2))) AS brwn_field_cost, 
    GROUP_CONCAT(fund_source) AS brwn_field_source
FROM tb_brownfield  WHERE sdg_ID = 11 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_brownfield .= " AND created_year = ?";
}

$stmt_brownfield = $conn->prepare($sql_brownfield);

if (! empty($selectedYear)) {
$stmt_brownfield->bind_param("i", $selectedYear);
}
$stmt_brownfield->execute();

$count_brownfield  = $stmt_brownfield->get_result();

$brwn_field_policy = $campus_infrastruct = $brwn_field_cost = $brwn_field_source = 0;
if ($count_brownfield && $count_brownfield->num_rows > 0) {
$countRow  = $count_brownfield->fetch_assoc();
$brwn_field_policy = $countRow['brwn_field_policy'] ?? 0;
$campus_infrastruct = $countRow['campus_infrastruct'] ?? 0;
$brwn_field_cost = $countRow['brwn_field_cost'] ?? 0;
$brwn_field_source = $countRow['brwn_field_source'] ?? 0;

}
$stmt_brownfield->close();


//============================= Sustainable practices points =====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fifth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS fifth_points
        FROM tb_indicator_points WHERE indicator_ID  = 71
        AND sdg_ID = 11 AND $campusCondition
    ";
} else {
    $sql_fifth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 40), 0) AS fifth_points
        FROM tb_indicator_points WHERE indicator_ID  = 71
        AND sdg_ID = 11 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_fifth_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_fifth_points = $conn->prepare($sql_fifth_points);

if (!empty($selectedYear)) {
    $stmt_fifth_points->bind_param("i", $selectedYear);
}

$stmt_fifth_points->execute();
$count_fifth_points = $stmt_fifth_points->get_result();

// Fetch result
$fifth_points = 0;
if ($count_fifth_points && $count_fifth_points->num_rows > 0) {
    $countRow = $count_fifth_points->fetch_assoc();
    $fifth_points = $countRow['fifth_points'] ?? 0;
}

$stmt_fifth_points->close();


    




?>