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

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_research_content = "
    SELECT SUM(research_on_land_ecosystems) AS research_on_land,
    ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS research_points
    FROM tb_research_content
    WHERE sdg_ID = 15 AND $campusCondition
    ";
} else {
    $sql_research_content = "
    SELECT SUM(research_on_land_ecosystems) AS research_on_land,
    COALESCE(LEAST(SUM(total_points), 25), 0) AS research_points
    FROM tb_research_content
    WHERE sdg_ID = 15 AND $campusCondition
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

$research_on_land = $research_points = 0;
if ($count_result_clean_water && $count_result_clean_water->num_rows > 0) {
$countRow  = $count_result_clean_water->fetch_assoc();
$research_on_land = $countRow['research_on_land'] ?? 0;
$research_points = $countRow['research_points'] ?? 0;
}
$stmt->close();

//================================== research content =================================

// SQL query to fetch detailed research data
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg15_research = "
SELECT
rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
r.author, r.year_of_publication, r.total_citations
FROM tb_research_content rc
JOIN tb_researches r ON rc.content_id = r.content_id
WHERE rc.sdg_ID = 15 AND $researchCampusCondition
";

if (! empty($selectedYear)) {
    $sql_sdg15_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg15_research);
if (! empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg15_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg15_research = [];
if ($sdg15_research_result && $sdg15_research_result->num_rows > 0) {
    while ($row = $sdg15_research_result->fetch_assoc()) {
        $sdg15_research[] = [
            'id'        => $row['research_id'] ?? null,
            'title'     => $row['title_of_research'],
            'author'    => $row['author'],
            'year'      => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();


//=============================== 15.2.1 Measures that promote sustainable land practices =================

//=============================== 15.2.1.1 Students ==================

$sql_gardening_data = "
SELECT 
    SUM(total_gardening_space) AS total_gardening_space,
    SUM(male_gardening) AS male_gardening,
    SUM(female_gardening) AS female_gardening,
    SUM(total_vertical_gardening_space) AS total_vertical_gardening_space,
    SUM(male_vertical_gardening) AS male_vertical_gardening,
    SUM(female_vertical_gardening) AS female_vertical_gardening,
    AVG(percentage_gardening) AS percentage_gardening,
    AVG(percentage_vertical_gardening) AS percentage_vertical_gardening
FROM tb_gardening_data WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_gardening_data .= " AND created_year = ?";
}

$stmt_gardening_data = $conn->prepare($sql_gardening_data);
if (! empty($selectedYear)) {
$stmt_gardening_data->bind_param("i", $selectedYear);
}
$stmt_gardening_data->execute();
$count_gardening_data = $stmt_gardening_data->get_result();

$total_stud_gardening = $male_stud_gardening = $female_stud_gardening = $total_stud_vertical_garden =
$male_stud_vertical_garden = $female_stud_vertical_garden = $percent_stud_gardening = $percent_stud_vertical_garden = 0;

if ($count_gardening_data && $count_gardening_data->num_rows > 0) {
$countRow  = $count_gardening_data->fetch_assoc();

$total_stud_gardening = $countRow ['total_gardening_space'] ?? 0;
$male_stud_gardening = $countRow['male_gardening'] ?? 0;
$female_stud_gardening = $countRow['female_gardening'] ?? 0;
$total_stud_vertical_garden = $countRow['total_vertical_gardening_space'] ?? 0;
$male_stud_vertical_garden = $countRow['male_vertical_gardening'] ?? 0;
$female_stud_vertical_garden = $countRow['female_vertical_gardening'] ?? 0;
$percent_stud_gardening = $countRow['percentage_gardening'] ?? 0;
$percent_stud_vertical_garden = $countRow['percentage_vertical_gardening'] ?? 0;

}

$stmt_gardening_data->close();

//=========================== 15.2.1.2 Employees ============================

$sql_garden_data_emp = "
SELECT 
    SUM(total_gardening_space) AS total_gardening_space,
    SUM(male_gardening) AS male_gardening,
    SUM(female_gardening) AS female_gardening,
    SUM(total_vertical_gardening_space) AS total_vertical_gardening_space,
    SUM(male_vertical_gardening) AS male_vertical_gardening,
    SUM(female_vertical_gardening) AS female_vertical_gardening,
    AVG(percentage_gardening) AS percentage_gardening,
    AVG(percentage_vertical_gardening) AS percentage_vertical_gardening
FROM tb_gardening_data_emp WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_garden_data_emp .= " AND created_year = ?";
}

$stmt_garden_data_emp = $conn->prepare($sql_garden_data_emp);
if (! empty($selectedYear)) {
$stmt_garden_data_emp->bind_param("i", $selectedYear);
}
$stmt_garden_data_emp->execute();
$count_garden_data_emp = $stmt_garden_data_emp->get_result();

$total_emp_gardening = $male_emp_gardening = $female_emp_gardening = $total_vertical_gardening_space =
$male_emp_vertical_garden = $female_emp_vertical_garden = $percent_emp_gardening = $percent_emp_vertical_garden = 0;

if ($count_garden_data_emp && $count_garden_data_emp->num_rows > 0) {
$countRow  = $count_garden_data_emp->fetch_assoc();

$total_emp_gardening = $countRow ['total_gardening_space'] ?? 0;
$male_emp_gardening = $countRow['male_gardening'] ?? 0;
$female_emp_gardening = $countRow['female_gardening'] ?? 0;
$total_vertical_gardening_space = $countRow['total_vertical_gardening_space'] ?? 0;
$male_emp_vertical_garden = $countRow['male_vertical_gardening'] ?? 0;
$female_emp_vertical_garden = $countRow['female_vertical_gardening'] ?? 0;
$percent_emp_gardening = $countRow['percentage_gardening'] ?? 0;
$percent_emp_vertical_garden = $countRow['percentage_vertical_gardening'] ?? 0;

}

$stmt_garden_data_emp->close();
    

//========================== 15.2.1 PPA content ============================

$sql_sdg15_ppa1 = "
SELECT SUM(total_sustainable_land_practices) AS total_ppa1,
SUM(total_points) AS ppa1_points
FROM tb_ppa_contents
WHERE sdg_ID = 15 AND subindicator_no = '15.2.1' AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg15_ppa1 .= " AND created_year = ?";
}

$stmt_sdg15_ppa1 = $conn->prepare($sql_sdg15_ppa1);

if (! empty($selectedYear)) {
$stmt_sdg15_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa1->execute();

$count_sdg15_ppa1  = $stmt_sdg15_ppa1->get_result();

$total_ppa1 = $ppa1_points = 0;

if ($count_sdg15_ppa1 && $count_sdg15_ppa1->num_rows > 0) {
$countRow  = $count_sdg15_ppa1->fetch_assoc();
$total_ppa1 = $countRow['total_ppa1'] ?? 0;
$ppa1_points = $countRow['ppa1_points'] ?? 0;
}
$stmt_sdg15_ppa1->close();


$sql_sdg15_ppa1_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '15.2.1' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg15_ppa1_details .= " AND created_year = ?";
}

$stmt_sdg15_ppa1_details = $conn->prepare($sql_sdg15_ppa1_details);
if (!empty($selectedYear)) {
    $stmt_sdg15_ppa1_details->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa1_details->execute();
$sdg15_ppa1_details_result = $stmt_sdg15_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg15_ppa1_details = [];
if ($sdg15_ppa1_details_result && $sdg15_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg15_ppa1_details_result->fetch_assoc()) {
        $sdg15_ppa1_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg15_ppa1_details->close();

//====================== 15.2 total points =======================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 89
        AND sdg_ID = 15 AND $campusCondition
    ";
} else {
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 15), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 89
        AND sdg_ID = 15 AND $campusCondition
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

//========================= 15.3.1 Number of endangered flora/fauna in the campus =================

$sql_flora_fauna = "
SELECT SUM(total_fauna) as total_fauna
FROM tb_flora_fauna WHERE sdg_ID = 15 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_flora_fauna .= " AND created_year = ?";
    }

    $stmt_flora_fauna = $conn->prepare($sql_flora_fauna);
    if (! empty($selectedYear)) {
        $stmt_flora_fauna->bind_param("i", $selectedYear);
    }
    $stmt_flora_fauna->execute();
    $result_flora_fauna = $stmt_flora_fauna->get_result();

    $total_fauna = 0;

    if ($result_flora_fauna && $result_flora_fauna->num_rows > 0) {
        $countRow = $result_flora_fauna->fetch_assoc();
        $total_fauna = $countRow['total_fauna'] ?? 0;

    }
    $stmt_flora_fauna->close();
    
//========================= 15.3.2 Measures to conserve the endangered species  ================

$sql_sdg15_ppa2 = "
SELECT SUM(total_conservation_measures_endangered_species) AS total_ppa2,
SUM(total_points) AS ppa2_points
FROM tb_ppa_contents
WHERE sdg_ID = 15 AND subindicator_no = '15.3.2' AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg15_ppa2 .= " AND created_year = ?";
}

$stmt_sdg15_ppa2 = $conn->prepare($sql_sdg15_ppa2);

if (! empty($selectedYear)) {
$stmt_sdg15_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa2->execute();

$count_sdg15_ppa2  = $stmt_sdg15_ppa2->get_result();

$total_ppa2 = $ppa2_points = 0;
if ($count_sdg15_ppa2 && $count_sdg15_ppa2->num_rows > 0) {
$countRow  = $count_sdg15_ppa2->fetch_assoc();
$total_ppa2 = $countRow['total_ppa2'] ?? 0;
$ppa2_points = $countRow['ppa2_points'] ?? 0;
}
$stmt_sdg15_ppa2->close();


$sql_sdg15_ppa2_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '15.3.2' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg15_ppa2_details .= " AND created_year = ?";
}

$stmt_sdg15_ppa2_details = $conn->prepare($sql_sdg15_ppa2_details);
if (!empty($selectedYear)) {
    $stmt_sdg15_ppa2_details->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa2_details->execute();
$sdg15_ppa2_details_result = $stmt_sdg15_ppa2_details->get_result();

// Initialize an array to hold research details
$sdg15_ppa2_details = [];
if ($sdg15_ppa2_details_result && $sdg15_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg15_ppa2_details_result->fetch_assoc()) {
        $sdg15_ppa2_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg15_ppa2_details->close();

//================================ 15.3 total points =====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 90
        AND sdg_ID = 15 AND $campusCondition
    ";
} else {
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 10), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 90
        AND sdg_ID = 15 AND $campusCondition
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

//=========================== 15.4.1 Events about sustainable use of land ========================

$sql_sdg15_ppa3 = "
SELECT SUM(total_events_organized) AS total_ppa3,
SUM(total_points) AS ppa3_points
FROM tb_ppa_contents
WHERE sdg_ID = 15 AND subindicator_no = '15.4.1' AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg15_ppa3 .= " AND created_year = ?";
}

$stmt_sdg15_ppa3 = $conn->prepare($sql_sdg15_ppa3);

if (! empty($selectedYear)) {
$stmt_sdg15_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa3->execute();

$count_sdg15_ppa3  = $stmt_sdg15_ppa3->get_result();

$total_ppa3 = $ppa3_points = 0;
if ($count_sdg15_ppa3 && $count_sdg15_ppa3->num_rows > 0) {
$countRow  = $count_sdg15_ppa3->fetch_assoc();
$total_ppa3 = $countRow['total_ppa3'] ?? 0;
$ppa3_points = $countRow['ppa3_points'] ?? 0;
}
$stmt_sdg15_ppa3->close();


$sql_sdg15_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '15.4.1' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg15_ppa3_details .= " AND created_year = ?";
}

$stmt_sdg15_ppa3_details = $conn->prepare($sql_sdg15_ppa3_details);
if (!empty($selectedYear)) {
    $stmt_sdg15_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa3_details->execute();
$sdg15_ppa3_details_result = $stmt_sdg15_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg15_ppa3_details = [];
if ($sdg15_ppa3_details_result && $sdg15_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg15_ppa3_details_result->fetch_assoc()) {
        $sdg15_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg15_ppa3_details->close();


//============================ 15.4.2 Sustainably farmed food on campus ========================

$sql_sdg15_ppa4 = "
SELECT SUM(total_locally_purchase_food) AS total_locally_purchase_food,
SUM(number_local_producers) AS number_local_producers, SUM(total_points) AS ppa4_points
FROM tb_sustainable_food
WHERE sdg_ID = 15 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg15_ppa4 .= " AND created_year = ?";
}

$stmt_sdg15_ppa4 = $conn->prepare($sql_sdg15_ppa4);

if (! empty($selectedYear)) {
$stmt_sdg15_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa4->execute();

$count_sdg15_ppa4  = $stmt_sdg15_ppa4->get_result();

$total_locally_purchase_food = $number_local_producers = $ppa4_points = 0;

if ($count_sdg15_ppa4 && $count_sdg15_ppa4->num_rows > 0) {
$countRow  = $count_sdg15_ppa4->fetch_assoc();
$total_locally_purchase_food = $countRow['total_locally_purchase_food'] ?? 0;
$number_local_producers = $countRow['number_local_producers'] ?? 0;
$ppa4_points = $countRow['ppa4_points'] ?? 0;

}
$stmt_sdg15_ppa4->close();


$sql_sdg15_ppa4_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_sustainable_food_content
WHERE sdg_ID = 15 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg15_ppa4_details .= " AND created_year = ?";
}

$stmt_sdg15_ppa4_details = $conn->prepare($sql_sdg15_ppa4_details);
if (!empty($selectedYear)) {
    $stmt_sdg15_ppa4_details->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa4_details->execute();
$sdg15_ppa4_details_result = $stmt_sdg15_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg15_ppa4_details = [];
if ($sdg15_ppa4_details_result && $sdg15_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg15_ppa4_details_result->fetch_assoc()) {
        $sdg15_ppa4_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'short_description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg15_ppa4_details->close();

//========================== 15.4.3 Maintain and extend current ecosystems’ biodiversity ===============

$sql_sdg15_ppa5 = "
SELECT SUM(total_initiatives_ecosystem_biodiversity) AS total_ppa5,
SUM(total_points) AS ppa5_points
FROM tb_ppa_contents
WHERE sdg_ID = 15 AND subindicator_no = '15.4.3' AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg15_ppa5 .= " AND created_year = ?";
}

$stmt_sdg15_ppa5 = $conn->prepare($sql_sdg15_ppa5);

if (! empty($selectedYear)) {
$stmt_sdg15_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa5->execute();

$count_sdg15_ppa5  = $stmt_sdg15_ppa5->get_result();

$total_ppa5 = $ppa5_points = 0;
if ($count_sdg15_ppa5 && $count_sdg15_ppa5->num_rows > 0) {
$countRow  = $count_sdg15_ppa5->fetch_assoc();
$total_ppa5 = $countRow['total_ppa5'] ?? 0;
$ppa5_points = $countRow['ppa5_points'] ?? 0;
}
$stmt_sdg15_ppa5->close();


$sql_sdg15_ppa5_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '15.4.3' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg15_ppa5_details .= " AND created_year = ?";
}

$stmt_sdg15_ppa5_details = $conn->prepare($sql_sdg15_ppa5_details);
if (!empty($selectedYear)) {
    $stmt_sdg15_ppa5_details->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa5_details->execute();
$sdg15_ppa5_details_result = $stmt_sdg15_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg15_ppa5_details = [];
if ($sdg15_ppa5_details_result && $sdg15_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg15_ppa5_details_result->fetch_assoc()) {
        $sdg15_ppa5_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg15_ppa5_details->close();

//=============================  Sustaining biodiversity of the community points =====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 91
        AND sdg_ID = 15 AND $campusCondition
    ";
} else {
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 45), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 91
        AND sdg_ID = 15 AND $campusCondition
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

//========================== 15.5.1 Biodiversity in the community ===========================

$sql_sdg15_ppa6 = "
SELECT SUM(total_extension_ppas_sustain_biodiversity) AS total_ppa6,
SUM(total_points) AS ppa6_points
FROM tb_ppa_contents
WHERE sdg_ID = 15 AND subindicator_no = '15.5.1' AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg15_ppa6 .= " AND created_year = ?";
}

$stmt_sdg15_ppa6 = $conn->prepare($sql_sdg15_ppa6);

if (! empty($selectedYear)) {
$stmt_sdg15_ppa6->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa6->execute();

$count_sdg15_ppa6  = $stmt_sdg15_ppa6->get_result();

$total_ppa6 = $ppa6_points = 0;
if ($count_sdg15_ppa6 && $count_sdg15_ppa6->num_rows > 0) {
$countRow  = $count_sdg15_ppa6->fetch_assoc();
$total_ppa6 = $countRow['total_ppa6'] ?? 0;
$ppa6_points = $countRow['ppa6_points'] ?? 0;
}
$stmt_sdg15_ppa6->close();


$sql_sdg15_ppa6_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '15.5.1' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg15_ppa6_details .= " AND created_year = ?";
}

$stmt_sdg15_ppa6_details = $conn->prepare($sql_sdg15_ppa6_details);
if (!empty($selectedYear)) {
    $stmt_sdg15_ppa6_details->bind_param("i", $selectedYear);
}
$stmt_sdg15_ppa6_details->execute();
$sdg15_ppa6_details_result = $stmt_sdg15_ppa6_details->get_result();

// Initialize an array to hold research details
$sdg15_ppa6_details = [];
if ($sdg15_ppa6_details_result && $sdg15_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg15_ppa6_details_result->fetch_assoc()) {
        $sdg15_ppa6_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'short_description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg15_ppa6_details->close();

//=============================== 15.5 total points =======================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 92
        AND sdg_ID = 15 AND $campusCondition
    ";
} else {
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 10), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 92
        AND sdg_ID = 15 AND $campusCondition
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