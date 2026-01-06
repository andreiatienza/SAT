<?php
require_once '../../../process/server/conn.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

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

$sqlCountHunger = "SELECT SUM(research_on_hunger) AS research_on_hunger 
                   FROM tb_research_content 
                   WHERE sdg_ID = 2 AND $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sqlCountHunger .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt = $conn->prepare($sqlCountHunger);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$countResultHunger = $stmt->get_result();

$total_research_on_hunger = 0;
if ($countResultHunger && $countResultHunger->num_rows > 0) {
    $countRow = $countResultHunger->fetch_assoc();
    $total_research_on_hunger = $countRow['research_on_hunger'] ?? 0;
}
$stmt->close();

//========================================= research content ===================================

$sql_sdg2_research = "SELECT rc.research_on_hunger, rc.sdg_ID, rc.created_year,
    r.research_id, r.title_of_research, r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 2 AND " . getCampusCondition($campus, 'rc') . "";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_research .= " AND rc.created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt = $conn->prepare($sql_sdg2_research);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$sdg2_research_result = $stmt->get_result();

$sdg2_research = [];
if ($sdg2_research_result && $sdg2_research_result->num_rows > 0) {
    while ($row = $sdg2_research_result->fetch_assoc()) {
        $sdg2_research[] = [
            'id' => $row['research_id'],
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//====================================== research points ===========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_research_poverty_pts = "SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS total_points 
                                 FROM tb_indicator_points 
                                 WHERE indicator_id = '18' AND $campusCondition";
} else {
    // Single campus: cap combined points at 25
    $sql_research_poverty_pts = "SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS total_points 
                                 FROM tb_indicator_points 
                                 WHERE indicator_id = '18' AND $campusCondition";
}

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_research_poverty_pts .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt = $conn->prepare($sql_research_poverty_pts);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$research_poverty_pts_result = $stmt->get_result();

$total_research_poverty_pts = 0;
if ($research_poverty_pts_result && $research_poverty_pts_result->num_rows > 0) {
    $row = $research_poverty_pts_result->fetch_assoc();
    $total_research_poverty_pts = $row['total_points'] ?? 0;
}
$stmt->close();


//===============================2.2.1 Total campus food waste==============================================

$sql_food_waste = "SELECT 
    SUM(total_food_waste) AS total_food_waste, SUM(jan_waste) AS jan_waste, SUM(feb_waste) AS feb_waste, SUM(mar_waste) AS mar_waste, SUM(apr_waste) AS apr_waste, SUM(may_waste) AS may_waste,
    SUM(jun_waste) AS jun_waste, SUM(jul_waste) AS jul_waste, SUM(aug_waste) AS aug_waste, SUM(sep_waste) AS sep_waste, SUM(oct_waste) AS oct_waste, SUM(nov_waste) AS nov_waste, SUM(dec_waste) AS dec_waste
FROM tb_total_campus_food_waste
WHERE sdg_ID = '2' AND $campusCondition";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_food_waste .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}



// Prepare and execute query
$stmt_food_waste = $conn->prepare($sql_food_waste);

if (!empty($params)) {
    $stmt_food_waste->bind_param($types, ...$params);
}

$stmt_food_waste->execute();
$food_waste_result = $stmt_food_waste->get_result();

// Initialize
$total_food_waste = $jan_waste = $feb_waste = $mar_waste = $apr_waste = $may_waste =
$jun_waste = $jul_waste = $aug_waste = $sep_waste = $oct_waste = $nov_waste = $dec_waste = 0;

// Fetch results
if ($food_waste_result && $food_waste_result->num_rows > 0) {
    $row = $food_waste_result->fetch_assoc();
    $jan_waste = $row['jan_waste'] ?? 0;
    $feb_waste = $row['feb_waste'] ?? 0;
    $mar_waste = $row['mar_waste'] ?? 0;
    $apr_waste = $row['apr_waste'] ?? 0;
    $may_waste = $row['may_waste'] ?? 0;
    $jun_waste = $row['jun_waste'] ?? 0;
    $jul_waste = $row['jul_waste'] ?? 0;
    $aug_waste = $row['aug_waste'] ?? 0;
    $sep_waste = $row['sep_waste'] ?? 0;
    $oct_waste = $row['oct_waste'] ?? 0;
    $nov_waste = $row['nov_waste'] ?? 0;
    $dec_waste = $row['dec_waste'] ?? 0;
    
    // Calculate total food waste from monthly values
    $total_food_waste = $jan_waste + $feb_waste + $mar_waste + $apr_waste + $may_waste + 
                       $jun_waste + $jul_waste + $aug_waste + $sep_waste + $oct_waste + 
                       $nov_waste + $dec_waste;
}

// Cleanup
$stmt_food_waste->close();


//=============================== Student Population ==============================================

$sql_stud_pop = "SELECT COUNT(*) as student_pop FROM tb_stud_personal WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_stud_pop .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_stud_pop = $conn->prepare($sql_stud_pop);

if (!empty($selectedYear)) {
    $stmt_stud_pop->bind_param("i", $selectedYear);
}

$stmt_stud_pop->execute();
$count_stud_pop = $stmt_stud_pop->get_result();

// Fetch result
$total_students_pop = 0;
if ($count_stud_pop && $count_stud_pop->num_rows > 0) {
    $countRow = $count_stud_pop->fetch_assoc();
    $total_students_pop = $countRow['student_pop'] ?? 0;
}

$stmt_stud_pop->close();

//=============================== Employee Population ==============================================

$sql_emp_pop = "SELECT COUNT(*) as emp_pop FROM tb_emp_personal WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_emp_pop .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_emp_pop = $conn->prepare($sql_emp_pop);

if (!empty($selectedYear)) {
    $stmt_emp_pop->bind_param("i", $selectedYear);
}

$stmt_emp_pop->execute();
$count_emp_pop = $stmt_emp_pop->get_result();

// Fetch result
$total_employee_pop = 0;
if ($count_emp_pop && $count_emp_pop->num_rows > 0) {
    $countRow = $count_emp_pop->fetch_assoc();
    $total_employee_pop = $countRow['emp_pop'] ?? 0;
}

$stmt_emp_pop->close();


//=============================== Campus Population =====================================================

$total_population = $total_students_pop + $total_employee_pop;

//===============================2.2.2 Food waste per capita==============================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - sum values across campuses
    $sql_waste_capita = "SELECT SUM(capita_per_month) AS capita_per_month, SUM(capita_per_annum) AS capita_per_annum
    FROM tb_food_waste_capita WHERE sdg_ID = 2 AND $campusCondition";
} else {
    // Single campus view - use direct values
    $sql_waste_capita = "SELECT COALESCE(MAX(capita_per_month), 0) AS capita_per_month, COALESCE(MAX(capita_per_annum), 0) AS capita_per_annum
    FROM tb_food_waste_capita WHERE sdg_ID = 2 AND $campusCondition";
}

// Add filters
$params = [];
$types = "";


if (!empty($selectedYear)) {
    $sql_waste_capita .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}



// Prepare and execute query
$stmt_waste_capita = $conn->prepare($sql_waste_capita);

if (!empty($params)) {
    $stmt_waste_capita->bind_param($types, ...$params);
}

$stmt_waste_capita->execute();
$waste_capita_result = $stmt_waste_capita->get_result();

// Fetch results
$capita_per_month = $capita_per_annum = 0;

if ($waste_capita_result && $waste_capita_result->num_rows > 0) {
    $row = $waste_capita_result->fetch_assoc();
    $capita_per_month = $row['capita_per_month'] ?? 0;
    $capita_per_annum = $row['capita_per_annum'] ?? 0;
}

// Free result and close statement
$stmt_waste_capita->close();

//================================== Campus food waste points =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 19
        AND sdg_ID = 2 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 19
        AND sdg_ID = 2 AND $campusCondition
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

//===============================2.3.1 Proportion of students who experience hunger ==============================================

$sql_hunger = "SELECT 
    SUM(total_students_exp_hunger) AS total_students_exp_hunger,
    SUM(total_male_hunger) AS total_male_hunger,
    SUM(total_female_hunger) AS total_female_hunger,
    AVG(percent_exp_hunger) AS percent_exp_hunger,
    SUM(total_students_lose_weight) AS total_students_lose_weight,
    SUM(total_male_lose_weight) AS total_male_lose_weight,
    SUM(total_female_lose_weight) AS total_female_lose_weight,
    AVG(percent_losing_weight) AS percent_losing_weight
FROM tb_proportion_studs_hunger WHERE sdg_ID = '2' AND $campusCondition";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_hunger .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_hunger = $conn->prepare($sql_hunger);

if (!empty($params)) {
    $stmt_hunger->bind_param($types, ...$params);
}

$stmt_hunger->execute();
$result_hunger = $stmt_hunger->get_result();

// Initialize variables with default values
$total_students_exp_hunger = $total_male_hunger = $total_female_hunger = $percent_exp_hunger = 0;
$total_students_lose_weight = $total_male_lose_weight = $total_female_lose_weight = $percent_losing_weight = 0;

// Fetch and assign values
if ($result_hunger && $row = $result_hunger->fetch_assoc()) {
    $total_students_exp_hunger = $row['total_students_exp_hunger'] ?? 0;
    $total_male_hunger = $row['total_male_hunger'] ?? 0;
    $total_female_hunger = $row['total_female_hunger'] ?? 0;
    $percent_exp_hunger = $row['percent_exp_hunger'] ?? 0;
    $total_students_lose_weight = $row['total_students_lose_weight'] ?? 0;
    $total_male_lose_weight = $row['total_male_lose_weight'] ?? 0;
    $total_female_lose_weight = $row['total_female_lose_weight'] ?? 0;
    $percent_losing_weight = $row['percent_losing_weight'] ?? 0;
}

$stmt_hunger->close();

    

//=====================================Student and employee hunger points===================================   

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 20
        AND sdg_ID = 2 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 20
        AND sdg_ID = 2 AND $campusCondition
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

    
//=====================================2.3.2 Student food insecurity and hunger===================================

$sql_sdg2_ppa1 = "
SELECT SUM(total_points) AS ppa1_points, SUM(total_long_term_programs_student_food_security) AS total_long_term_programs_student_food_security
FROM tb_ppa_contents 
WHERE sdg_ID = 2 AND subindicator_no = '2.3.2' AND $campusCondition
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa1 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sdg2_ppa1 = $conn->prepare($sql_sdg2_ppa1);

if (!empty($params)) {
    $stmt_sdg2_ppa1->bind_param($types, ...$params);
}

$stmt_sdg2_ppa1->execute();
$result_sdg2_ppa = $stmt_sdg2_ppa1->get_result();

$ppa1_points = $total_sdg2_ppa1 = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $ppa1_points = $countRow['ppa1_points'] ?? 0;
    $total_sdg2_ppa1 = $countRow['total_long_term_programs_student_food_security'] ?? 0;
    
}
$stmt_sdg2_ppa1->close();

//====================================== PPA Contents ================================

$sql_sdg2_ppa1_details = "
SELECT pc1.total_long_term_programs_student_food_security,
pc1.sdg_ID, pc1.created_year, pd1.ppa_details_ID, pd1.title,
pd1.short_description, pd1.total_cost, pd1.fund_source, pd1.subindicator_no, pd1.campus
FROM tb_ppa_contents pc1
JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID  = pd1.ppa_contents_ID 
WHERE pc1.sdg_ID = 2 AND pd1.subindicator_no = '2.3.2' AND " . getCampusCondition($campus, 'pd1') . "
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa1_details .= " AND pd1.created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sdg2_ppa1_details = $conn->prepare($sql_sdg2_ppa1_details);

if (!empty($params)) {
    $stmt_sdg2_ppa1_details->bind_param($types, ...$params);
}

$stmt_sdg2_ppa1_details->execute();
$sdg2_ppa1_details_result = $stmt_sdg2_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg2_ppa1_details = [];
if ($sdg2_ppa1_details_result && $sdg2_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg2_ppa1_details_result->fetch_assoc()) {
        $sdg2_ppa1_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg2_ppa1_details->close();


//=====================================2.3.3 Proportion of employees who experience hunger===================================

$sql_employee_hunger = "SELECT 
    SUM(male_employees_hunger) AS male_employees_hunger,
    SUM(female_employees_hunger) AS female_employees_hunger,
    SUM(total_employees_hunger) AS total_employees_hunger,
    AVG(hunger_percentage) AS hunger_percentage,
    SUM(male_employees_weight_loss) AS male_employees_weight_loss,
    SUM(female_employees_weight_loss) AS female_employees_weight_loss,
    SUM(total_employees_weight_loss) AS total_employees_weight_loss,
    AVG(poverty_percentage) AS poverty_percentage
FROM tb_employee_hunger_survey WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_employee_hunger .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_employee_hunger = $conn->prepare($sql_employee_hunger);

if (!empty($selectedYear)) {
    $stmt_employee_hunger->bind_param("i", $selectedYear);
}

$stmt_employee_hunger->execute();
$result_employee_hunger = $stmt_employee_hunger->get_result();

// Initialize variables with default values
$male_employees_hunger = $female_employees_hunger = $total_employees_hunger = $hunger_percentage = 0;
$male_employees_weight_loss = $female_employees_weight_loss = $total_employees_weight_loss = $poverty_percentage = 0;

// Fetch and assign values
if ($result_employee_hunger && $row = $result_employee_hunger->fetch_assoc()) {
    $male_employees_hunger = $row['male_employees_hunger'] ?? 0;
    $female_employees_hunger = $row['female_employees_hunger'] ?? 0;
    $total_employees_hunger = $row['total_employees_hunger'] ?? 0;
    $hunger_percentage = $row['hunger_percentage'] ?? 0;
    $male_employees_weight_loss = $row['male_employees_weight_loss'] ?? 0;
    $female_employees_weight_loss = $row['female_employees_weight_loss'] ?? 0;
    $total_employees_weight_loss = $row['total_employees_weight_loss'] ?? 0;
    $poverty_percentage = $row['poverty_percentage'] ?? 0;
}

$stmt_employee_hunger->close();


//===================================== 2.3.4 Students and staff hunger interventions ===============================
    
$sql_sdg2_ppa2 = "
SELECT SUM(total_hunger_interventions) AS total_hunger_interventions,
SUM(total_points) AS ppa2_points
FROM tb_ppa_contents 
WHERE sdg_ID = 2 AND subindicator_no = '2.3.4' AND $campusCondition";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa2 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sdg2_ppa2 = $conn->prepare($sql_sdg2_ppa2);

if (!empty($params)) {
    $stmt_sdg2_ppa2->bind_param($types, ...$params);
}


$stmt_sdg2_ppa2->execute();
$result_sdg2_ppa = $stmt_sdg2_ppa2->get_result();

$total_sdg2_ppa2 = $ppa2_points = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg2_ppa2 = $countRow['total_hunger_interventions'] ?? 0;
    $ppa2_points = $countRow['ppa2_points'] ?? 0;
}
$stmt_sdg2_ppa2->close();  

//======================================== PPA Content ===============================

$sql_sdg2_ppa2_details = "
SELECT pc2.total_hunger_interventions,
pc2.sdg_ID, pc2.created_year, pd2.ppa_details_ID, pd2.title,
pd2.short_description, pd2.total_cost, pd2.fund_source, pd2.subindicator_no, pd2.campus
FROM tb_ppa_contents pc2
JOIN tb_ppa_details pd2 ON pc2.ppa_contents_ID  = pd2.ppa_contents_ID 
WHERE pc2.sdg_ID = 2 AND pd2.subindicator_no = '2.3.4' AND " . getCampusCondition($campus, 'pd2') . "
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa2_details .= " AND pd2.created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}



// Prepare and execute query
$stmt_sdg2_ppa2_details = $conn->prepare($sql_sdg2_ppa2_details);

if (!empty($params)) {
    $stmt_sdg2_ppa2_details->bind_param($types, ...$params);
}

$stmt_sdg2_ppa2_details->execute();
$sdg2_ppa2_details_result = $stmt_sdg2_ppa2_details->get_result();

// Initialize an array to hold research details
$sdg2_ppa2_details = [];
if ($sdg2_ppa2_details_result && $sdg2_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg2_ppa2_details_result->fetch_assoc()) {
        $sdg2_ppa2_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg2_ppa2_details->close();
    
    
//===================================== 2.3.5 Sustainable, healthy and affordable food choices on campus ===============================

$sql_sdg2_ppa3 = "
SELECT SUM(total_ppas_sustainable_food_choices) AS total_ppas_sustainable_food_choices,
SUM(total_points) AS ppa3_points
FROM tb_ppa_contents 
WHERE sdg_ID = 2 AND $campusCondition";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa3 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sdg2_ppa3 = $conn->prepare($sql_sdg2_ppa3);

if (!empty($params)) {
    $stmt_sdg2_ppa3->bind_param($types, ...$params);
}

$stmt_sdg2_ppa3->execute();
$result_sdg2_ppa = $stmt_sdg2_ppa3->get_result();

$total_sdg2_ppa3 = $ppa3_points = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg2_ppa3 = $countRow['total_ppas_sustainable_food_choices'] ?? 0;
    $ppa3_points = $countRow['ppa3_points'] ?? 0;
}
$stmt_sdg2_ppa3->close();  

//============================= PPA 3 Content =========================

$sql_sdg2_ppa3_details = "
SELECT pc3.total_ppas_sustainable_food_choices,
pc3.sdg_ID, pc3.created_year, pd3.ppa_details_ID, pd3.title,
pd3.short_description, pd3.total_cost, pd3.fund_source, pd3.subindicator_no, pd3.campus
FROM tb_ppa_contents pc3
JOIN tb_ppa_details pd3 ON pc3.ppa_contents_ID  = pd3.ppa_contents_ID 
WHERE pc3.sdg_ID = 2 AND pd3.subindicator_no = '2.3.5' AND " . getCampusCondition($campus, 'pd3') . "
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa3_details .= " AND pd3.created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}



// Prepare and execute query
$stmt_sdg2_ppa3_details = $conn->prepare($sql_sdg2_ppa3_details);

if (!empty($params)) {
    $stmt_sdg2_ppa3_details->bind_param($types, ...$params);
}

$stmt_sdg2_ppa3_details->execute();
$sdg2_ppa3_details_result = $stmt_sdg2_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg2_ppa3_details = [];
if ($sdg2_ppa3_details_result && $sdg2_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg2_ppa3_details_result->fetch_assoc()) {
        $sdg2_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg2_ppa3_details->close();

//===================================== 2.4.1 Access to food security knowledge  ===============================

$sql_sdg2_ppa4 = "
SELECT SUM(total_extension_activities_food_security) AS total_extension_activities_food_security,
SUM(total_points) AS ppa4_points
FROM tb_ppa_contents 
WHERE sdg_ID = 2 AND subindicator_no = '2.4.1' AND $campusCondition
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa4 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sdg2_ppa4 = $conn->prepare($sql_sdg2_ppa4);

if (!empty($params)) {
    $stmt_sdg2_ppa4->bind_param($types, ...$params);
}

$stmt_sdg2_ppa4->execute();
$result_sdg2_ppa = $stmt_sdg2_ppa4->get_result();

$total_sdg2_ppa4 = $ppa4_points = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg2_ppa4 = $countRow['total_extension_activities_food_security'] ?? 0;
    $ppa4_points = $countRow['ppa4_points'] ?? 0;
}
$stmt_sdg2_ppa4->close();  

//=============================== PPA 4 Content ==========================

$sql_sdg2_ppa4_details = "
SELECT pc4.total_extension_activities_food_security,
pc4.sdg_ID, pc4.created_year, pd4.ppa_details_ID, pd4.title,
pd4.short_description, pd4.total_cost, pd4.fund_source, pd4.subindicator_no, pd4.campus
FROM tb_ppa_contents pc4
JOIN tb_ppa_details pd4 ON pc4.ppa_contents_ID  = pd4.ppa_contents_ID 
WHERE pc4.sdg_ID = 2 AND pd4.subindicator_no = '2.4.1' AND " . getCampusCondition($campus, 'pd4') . "
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa4_details .= " AND pd4.created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}



// Prepare and execute query
$stmt_sdg2_ppa4_details = $conn->prepare($sql_sdg2_ppa4_details);

if (!empty($params)) {
    $stmt_sdg2_ppa4_details->bind_param($types, ...$params);
}

$stmt_sdg2_ppa4_details->execute();
$sdg2_ppa4_details_result = $stmt_sdg2_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg2_ppa4_details = [];
if ($sdg2_ppa4_details_result && $sdg2_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg2_ppa4_details_result->fetch_assoc()) {
        $sdg2_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg2_ppa4_details->close();

//===================================== 2.4.2 Events for local farmers and food producers   ===============================
    
$sql_sdg2_ppa5 = "
SELECT SUM(total_events_provided) AS total_events_provided,
SUM(total_points) AS ppa5_points
FROM tb_ppa_contents 
WHERE sdg_ID = 2 AND $campusCondition";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa5 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sdg2_ppa5 = $conn->prepare($sql_sdg2_ppa5);

if (!empty($params)) {
    $stmt_sdg2_ppa5->bind_param($types, ...$params);
}

$stmt_sdg2_ppa5->execute();
$result_sdg2_ppa = $stmt_sdg2_ppa5->get_result();

$total_sdg2_ppa5 = $ppa5_points = 0;

if ($result_sdg2_ppa && $result_sdg2_ppa->num_rows > 0) {
    $countRow = $result_sdg2_ppa->fetch_assoc();
    $total_sdg2_ppa5 = $countRow['total_events_provided'] ?? 0;
    $ppa5_points = $countRow['ppa5_points'] ?? 0;
}
$stmt_sdg2_ppa5->close();  

//============================= PPA 5 Content ======================================

$sql_sdg2_ppa5_details = "
SELECT pc5.total_events_provided,
pc5.sdg_ID, pc5.created_year, pd5.ppa_details_ID, pd5.title,
pd5.short_description, pd5.total_cost, pd5.fund_source, pd5.subindicator_no, pd5.campus
FROM tb_ppa_contents pc5
JOIN tb_ppa_details pd5 ON pc5.ppa_contents_ID  = pd5.ppa_contents_ID 
WHERE pc5.sdg_ID = 2 AND pd5.subindicator_no = '2.4.2' AND " . getCampusCondition($campus, 'pd5') . "
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg2_ppa5_details .= " AND pc5.created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}



// Prepare and execute query
$stmt_sdg2_ppa5_details = $conn->prepare($sql_sdg2_ppa5_details);

if (!empty($params)) {
    $stmt_sdg2_ppa5_details->bind_param($types, ...$params);
}

$stmt_sdg2_ppa5_details->execute();
$sdg2_ppa5_details_result = $stmt_sdg2_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg2_ppa5_details = [];
if ($sdg2_ppa5_details_result && $sdg2_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg2_ppa5_details_result->fetch_assoc()) {
        $sdg2_ppa5_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg2_ppa5_details->close();

//================================2.4.3 Access of local farmers and food producers to University facilities ===============================

$sql_farmers_producers = "SELECT SUM(total_points) AS farmer_points, SUM(total_farmers) AS total_farmers, SUM(male) AS male_farmer, SUM(female) AS female_farmer
FROM tb_local_farmers_producers 
WHERE sdg_ID = 2 AND $campusCondition
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_farmers_producers .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_farmers_producers = $conn->prepare($sql_farmers_producers);

if (!empty($params)) {
    $stmt_farmers_producers->bind_param($types, ...$params);
}

$stmt_farmers_producers->execute();
$farmers_producers_result = $stmt_farmers_producers->get_result();

// Fetch results
$farmer_points = $total_farmers = $male_farmer = $female_farmer  = 0;

if ($farmers_producers_result && $farmers_producers_result->num_rows > 0) {
    $row = $farmers_producers_result->fetch_assoc();
    $farmer_points = $row['farmer_points'] ?? 0;
    $male_farmer = $row['male_farmer'] ?? 0;
    $female_farmer = $row['female_farmer'] ?? 0;
    
    // Calculate total farmers from male and female values
    $total_farmers = $male_farmer + $female_farmer;
}

// Free result and close statement
$stmt_farmers_producers->close();

//================================2.4.4 Sustainable food purchases===============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - sum values across campuses
    $sql_sustainable_food = "SELECT SUM(total_points) AS sustainable_points, SUM(total_locally_purchase_food) AS total_locally_purchase_food, 
    SUM(number_local_producers) AS number_local_producers_farmer
    FROM tb_sustainable_food WHERE sdg_ID = 2 AND $campusCondition";
} else {
    // Single campus view - use MAX to prevent double counting
    $sql_sustainable_food = "SELECT COALESCE(MAX(total_points), 0) AS sustainable_points, COALESCE(MAX(total_locally_purchase_food), 0) AS total_locally_purchase_food, 
    COALESCE(MAX(number_local_producers), 0) AS number_local_producers_farmer
    FROM tb_sustainable_food WHERE sdg_ID = 2 AND $campusCondition";
}

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sustainable_food .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sustainable_food = $conn->prepare($sql_sustainable_food);

if (!empty($params)) {
    $stmt_sustainable_food->bind_param($types, ...$params);
}

$stmt_sustainable_food->execute();
$sustainable_food_result = $stmt_sustainable_food->get_result();

// Fetch results
$total_locally_purchase_food = $number_local_producers_farmer = $sustainable_points =  0;

if ($sustainable_food_result && $sustainable_food_result->num_rows > 0) {
    $row = $sustainable_food_result->fetch_assoc();
    $sustainable_points = $row['sustainable_points'] ?? 0;
    $total_locally_purchase_food = $row['total_locally_purchase_food'] ?? 0;
    $number_local_producers_farmer = $row['number_local_producers_farmer'] ?? 0;
}

// Free result and close statement
$stmt_sustainable_food->close();


//================================= National Hunger points =======================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 21 AND $campusCondition
        AND sdg_ID = 2
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 21 AND $campusCondition
        AND sdg_ID = 2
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