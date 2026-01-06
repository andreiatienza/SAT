<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../../process/server/conn.php';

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

//============================================== 3.1.1 Research on health and wellbeing ============================

$sqlCountWellBeing = "SELECT SUM(research_on_health_wellbeing) AS research_on_health_wellbeing
FROM tb_research_content 
WHERE sdg_ID = 3 AND $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sqlCountWellBeing .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt = $conn->prepare($sqlCountWellBeing);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$countResultWellBeing = $stmt->get_result();
$total_research_on_health_wellbeing = 0;
if ($countResultWellBeing && $countResultWellBeing->num_rows > 0) {
    $countRow = $countResultWellBeing->fetch_assoc();
    $total_research_on_health_wellbeing = $countRow['research_on_health_wellbeing'] ?? 0;
}
$stmt->close();

// SQL query to fetch detailed research data
$sql_sdg3_research = "
SELECT rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
    r.author, r.year_of_publication, r.total_clinical_citations, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 3 AND " . getCampusCondition($campus, 'rc') . "";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_research .= " AND r.created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt = $conn->prepare($sql_sdg3_research);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$sdg3_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg3_research = [];
if ($sdg3_research_result && $sdg3_research_result->num_rows > 0) {
    while ($row = $sdg3_research_result->fetch_assoc()) {
        $sdg3_research[] = [
            'id' => $row['research_id'],
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'clinical'=> $row['total_clinical_citations'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

// SQL query to fetch total research poverty points
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_well_being_pts = "
    SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS research_points 
    FROM tb_indicator_points
    WHERE indicator_id  = '22' AND $campusCondition";
} else {
    // Single campus: cap combined points at 25
    $sql_well_being_pts = "
    SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS research_points 
    FROM tb_indicator_points
    WHERE indicator_id  = '22' AND $campusCondition";
}

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_well_being_pts .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt = $conn->prepare($sql_well_being_pts);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$well_being_pts_result = $stmt->get_result();

$total_well_being_pts = 0;
if ($well_being_pts_result && $well_being_pts_result->num_rows > 0) {
    $row = $well_being_pts_result->fetch_assoc();
    $total_well_being_pts = $row['research_points'] ?? 0;
}
$stmt->close();

//========================================= 3.2.1 Current collaborations with health institutions =====================================

$sql_current_collaborations = "
SELECT SUM(total_collaborations) AS total_collaborations, SUM(total_local) AS total_local, SUM(total_national) AS total_national,
SUM(total_global) AS total_global, SUM(total_points) AS collab_points
FROM tb_current_collaborations WHERE sdg_ID = '3' AND $campusCondition
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_current_collaborations .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_current_collaborations = $conn->prepare($sql_current_collaborations);

if (!empty($params)) {
    $stmt_current_collaborations->bind_param($types, ...$params);
}

$stmt_current_collaborations->execute();
$result_current_collaborations = $stmt_current_collaborations->get_result();

$total_collaborations = $total_local =  $total_national = $total_global =
$collab_points =  0;

if ($result_current_collaborations && $result_current_collaborations->num_rows > 0) {
    $countRow = $result_current_collaborations->fetch_assoc();
    $total_collaborations = $countRow['total_collaborations'] ?? 0;
    $total_local = $countRow['total_local'] ?? 0;
    $total_national = $countRow['total_national'] ?? 0;
    $total_global = $countRow['total_global'] ?? 0;
    $collab_points = $countRow['collab_points'] ?? 0;
}
$stmt_current_collaborations->close();

//==========================================================================   

$sql_list_collabs_health = "
SELECT list_ID, health_institutions, category, number_years_collab, project_title, 
total_cost, fund_source, created_year, sdg_ID
FROM tb_list_collabs_health WHERE sdg_ID = '3' AND $campusCondition
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_list_collabs_health .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_list_collabs_health = $conn->prepare($sql_list_collabs_health);

if (!empty($params)) {
    $stmt_list_collabs_health->bind_param($types, ...$params);
}

$stmt_list_collabs_health->execute();
$list_collabs_health_result = $stmt_list_collabs_health->get_result();

// Initialize an array to hold research details
$list_collabs_health = [];
if ($list_collabs_health_result && $list_collabs_health_result->num_rows > 0) {
    while ($row = $list_collabs_health_result->fetch_assoc()) {
        $list_collabs_health[] = [
            'id' => $row['list_ID'],
            'title' => $row['health_institutions'],
            'category' => $row['category'],
            'year_colab' => $row['number_years_collab'],
            'proj_title' => $row['project_title'],
            'total_cost' => $row['total_cost'],
            'fund_source' => $row['fund_source'],
            'sdg' => $row['sdg_ID'],
            'year' => $row['created_year']
        ];
    }
}
$stmt_list_collabs_health->close();

// After $list_collabs_health is populated
$collaboration_details = [];
foreach ($list_collabs_health as $row) {
    $collaboration_details[] = [
        'name' => $row['title'],
        'category' => $row['category'],
        'years' => $row['year_colab'],
        'project' => $row['proj_title'],
        'cost' => $row['total_cost'],
        'fund' => $row['fund_source'],
    ];
}

//========================================= 3.2.2 Health outreach programmes (extension project/activity) =====================================

$sql_sdg3_ppa1 = "SELECT SUM(total_health_outreach_programs) AS total_health_outreach_programs,
SUM(total_points) AS ppa1_points
FROM tb_ppa_contents
WHERE sdg_ID = 3 AND subindicator_no = '3.2.2' AND $campusCondition";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_ppa1 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sdg3_ppa1 = $conn->prepare($sql_sdg3_ppa1);

if (!empty($params)) {
    $stmt_sdg3_ppa1->bind_param($types, ...$params);
}

$stmt_sdg3_ppa1->execute();

$count_sdg3_ppa1  = $stmt_sdg3_ppa1->get_result();

$total_total_health_outreach_programs = $ppa1_points = 0;
if ($count_sdg3_ppa1 && $count_sdg3_ppa1->num_rows > 0) {
    $countRow  = $count_sdg3_ppa1->fetch_assoc();
    $total_total_health_outreach_programs = $countRow['total_health_outreach_programs'] ?? 0;
    $ppa1_points = $countRow['ppa1_points'] ?? 0;
}
$stmt_sdg3_ppa1->close();

//============================= PPA 1 Content ============================

$sql_sdg3_ppa1_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details 
WHERE subindicator_no = '3.2.2' AND $campusCondition
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_ppa1_details .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_sdg3_ppa1_details = $conn->prepare($sql_sdg3_ppa1_details);

if (!empty($params)) {
    $stmt_sdg3_ppa1_details->bind_param($types, ...$params);
}

$stmt_sdg3_ppa1_details->execute();
$sdg3_ppa1_details_result = $stmt_sdg3_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg3_ppa1_details = [];
if ($sdg3_ppa1_details_result && $sdg3_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg3_ppa1_details_result->fetch_assoc()) {
        $sdg3_ppa1_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg3_ppa1_details->close();

//================================================ 3.2.3 Shared sport facilities =======================================

$sql_shared_sport_facility = "
SELECT SUM(campus_share_school_facility) AS campus_share_school_facility, SUM(total_approved_request) AS total_approved_request, 
SUM(male_guest + female_guest) AS total_guest_free_access,
SUM(male_guest) AS male_guest, SUM(female_guest) AS female_guest, SUM(amount_generated) AS amount_generated,
SUM(total_points) AS sport_facility_points
FROM tb_shared_sport_facility WHERE sdg_ID = '3' AND $campusCondition
";

// Add filters
$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_shared_sport_facility .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_shared_sport_facility = $conn->prepare($sql_shared_sport_facility);

if (!empty($params)) {
    $stmt_shared_sport_facility->bind_param($types, ...$params);
}

$stmt_shared_sport_facility->execute();
$result_shared_sport_facility = $stmt_shared_sport_facility->get_result();

$campus_share_school_facility = $total_approved_request =  $total_guest_free_access = $male_guest =
$female_guest = $amount_generated = $sport_facility_points = 0;

if ($result_shared_sport_facility && $result_shared_sport_facility->num_rows > 0) {
    $countRow = $result_shared_sport_facility->fetch_assoc();
    $campus_share_school_facility = $countRow['campus_share_school_facility'] ?? 0;
    $total_approved_request = $countRow['total_approved_request'] ?? 0;
    $total_guest_free_access = $countRow['total_guest_free_access'] ?? 0;
    $male_guest = $countRow['male_guest'] ?? 0;
    $female_guest = $countRow['female_guest'] ?? 0;
    $amount_generated = $countRow['amount_generated'] ?? 0;
    $sport_facility_points = $countRow['sport_facility_points'] ?? 0;
}
$stmt_shared_sport_facility->close();

// Determine campus sharing result with majority rule for grouped campus selections
if ($campus === 'CSD' || $campus === 'ALANGILAN_CAMPUSES' || $campus === 'PABLO_BORBON_CAMPUSES') {
    // Compute per-campus yes/no then aggregate to apply majority rule
    $majoritySql = "
        SELECT 
            SUM(has_yes) AS yes_campuses,
            SUM(has_no) AS no_campuses
        FROM (
            SELECT campus,
                   CASE WHEN SUM(CASE WHEN campus_share_school_facility > 0 THEN 1 ELSE 0 END) > 0 THEN 1 ELSE 0 END AS has_yes,
                   CASE WHEN SUM(CASE WHEN campus_share_school_facility > 0 THEN 1 ELSE 0 END) = 0 THEN 1 ELSE 0 END AS has_no
            FROM tb_shared_sport_facility
            WHERE sdg_ID = 3 AND $campusCondition";
    if (! empty($selectedYear)) {
        $majoritySql .= " AND created_year = ?";
    }
    $majoritySql .= " GROUP BY campus
        ) AS per_campus";

    $stmt_majority = $conn->prepare($majoritySql);
    if (! empty($selectedYear)) {
        $stmt_majority->bind_param("i", $selectedYear);
    }
    $stmt_majority->execute();
    $majority_res = $stmt_majority->get_result();
    $yes_campuses = 0; $no_campuses = 0;
    if ($majority_res && $majority_res->num_rows > 0) {
        $row = $majority_res->fetch_assoc();
        $yes_campuses = (int)($row['yes_campuses'] ?? 0);
        $no_campuses = (int)($row['no_campuses'] ?? 0);
    }
    $stmt_majority->close();

    // Majority rule: Yes if yes >= no (tie defaults to Yes), else No
    $result = ($yes_campuses >= $no_campuses) ? 'Yes' : 'No';
} else {
    // Single campus: any positive value means Yes
    $result = ($campus_share_school_facility == 0) ? 'No' : 'Yes';
}

//================================================ 3.2.4 Sexual and reproductive health care services for students =======================================

$sql_health_services = "SELECT 
    SUM(total_sexually_active) AS total_sexually_active,
    SUM(preg_stud) AS preg_stud,
    SUM(given_birth_stud) AS given_birth_stud,
    SUM(preg_loss_stud) AS preg_loss_stud,
    SUM(impreg_stud) AS impreg_stud,
    SUM(tested_hiv_stud) AS tested_hiv_stud,
    AVG(percent_sexually_act_stud) AS percent_sexually_act_stud,
    AVG(percent_pregnant_stud) AS percent_pregnant_stud,
    AVG(percent_birth_stud) AS percent_birth_stud,
    AVG(percent_loss_stud) AS percent_loss_stud,
    AVG(percent_impreg_stud) AS percent_impreg_stud,
    AVG(percent_hiv_stud) AS percent_hiv_stud
FROM tb_health_services_students WHERE $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_health_services .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_health_services = $conn->prepare($sql_health_services);
$stmt_health_services->bind_param($types, ...$params);

$stmt_health_services->execute();
$result_health_services = $stmt_health_services->get_result();

$total_sexually_active = $preg_stud = $given_birth_stud = $preg_loss_stud = $impreg_stud = 0;
$tested_hiv_stud = $percent_sexually_act_stud = $percent_pregnant_stud = 0;
$percent_birth_stud = $percent_loss_stud = $percent_impreg_stud = $percent_hiv_stud = 0;

if ($result_health_services && $row = $result_health_services->fetch_assoc()) {
    $total_sexually_active = $row['total_sexually_active'] ?? 0;
    $preg_stud = $row['preg_stud'] ?? 0;
    $given_birth_stud = $row['given_birth_stud'] ?? 0;
    $preg_loss_stud = $row['preg_loss_stud'] ?? 0;
    $impreg_stud = $row['impreg_stud'] ?? 0;
    $tested_hiv_stud = $row['tested_hiv_stud'] ?? 0;
    $percent_sexually_act_stud = $row['percent_sexually_act_stud'] ?? 0;
    $percent_pregnant_stud = $row['percent_pregnant_stud'] ?? 0;
    $percent_birth_stud = $row['percent_birth_stud'] ?? 0;
    $percent_loss_stud = $row['percent_loss_stud'] ?? 0;
    $percent_impreg_stud = $row['percent_impreg_stud'] ?? 0;
    $percent_hiv_stud = $row['percent_hiv_stud'] ?? 0;
}

$stmt_health_services->close();

//============================= PPA 

$sql_sdg3_sdg2 = "SELECT SUM(total_sexual_repro_stud) AS total_sexual_repro_stud,
SUM(total_points) AS sdg2_points
FROM tb_ppa_contents
WHERE sdg_ID = 3 AND subindicator_no = '3.2.4' AND $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_sdg2 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg3_sdg2 = $conn->prepare($sql_sdg3_sdg2);

if (!empty($params)) {
    $stmt_sdg3_sdg2->bind_param($types, ...$params);
}

$stmt_sdg3_sdg2->execute();
$count_sdg3_sdg2  = $stmt_sdg3_sdg2->get_result();

$total_total_sexual_repro_stud = $sdg2_points = 0;
if ($count_sdg3_sdg2 && $count_sdg3_sdg2->num_rows > 0) {
    $countRow  = $count_sdg3_sdg2->fetch_assoc();
    $total_total_sexual_repro_stud = $countRow['total_sexual_repro_stud'] ?? 0;
    $sdg2_points = $countRow['sdg2_points'] ?? 0;
}
$stmt_sdg3_sdg2->close();

//=========================== PPA 2 Content ===========================

$sql_sdg3_sdg2_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details 
WHERE subindicator_no = '3.2.4' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_sdg2_details .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg3_sdg2_details = $conn->prepare($sql_sdg3_sdg2_details);
if (!empty($params)) {
    $stmt_sdg3_sdg2_details->bind_param($types, ...$params);
}
$stmt_sdg3_sdg2_details->execute();
$sdg3_sdg2_details_result = $stmt_sdg3_sdg2_details->get_result();

// Initialize an array to hold research details
$sdg3_sdg2_details = [];
if ($sdg3_sdg2_details_result && $sdg3_sdg2_details_result->num_rows > 0) {
    while ($row = $sdg3_sdg2_details_result->fetch_assoc()) {
        $sdg3_sdg2_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg3_sdg2_details->close();

//================================================ 3.2.5 Sexual and reproductive health care services for employees ====================================

$sql_health_services_emp = "SELECT 
    SUM(total_sexually_active) AS total_sexually_active,
    SUM(preg_emp) AS preg_emp,
    SUM(given_birth_emp) AS given_birth_emp,
    SUM(preg_loss_emp) AS preg_loss_emp,
    SUM(impreg_emp) AS impreg_emp,
    SUM(tested_hiv_emp) AS tested_hiv_emp,
    AVG(percent_sexually_act_emp) AS percent_sexually_act_emp,
    AVG(percent_pregnant_emp) AS percent_pregnant_emp,
    AVG(percent_birth_emp) AS percent_birth_emp,
    AVG(percent_loss_emp) AS percent_loss_emp,
    AVG(percent_impreg_emp) AS percent_impreg_emp,
    AVG(percent_hiv_emp) AS percent_hiv_emp
FROM tb_health_services_employee WHERE $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_health_services_emp .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_health_services_emp = $conn->prepare($sql_health_services_emp);
$stmt_health_services_emp->bind_param($types, ...$params);

$stmt_health_services_emp->execute();
$result_health_services_emp = $stmt_health_services_emp->get_result();

$total_sexually_active = $preg_emp = $given_birth_emp = $preg_loss_emp = $impreg_emp = 0;
$tested_hiv_emp = $percent_sexually_act_emp = $percent_pregnant_emp = 0;
$percent_birth_emp = $percent_loss_emp = $percent_impreg_emp = $percent_hiv_emp = 0;

if ($result_health_services_emp && $row = $result_health_services_emp->fetch_assoc()) {
    $total_sexually_active = $row['total_sexually_active'] ?? 0;
    $preg_emp = $row['preg_emp'] ?? 0;
    $given_birth_emp = $row['given_birth_emp'] ?? 0;
    $preg_loss_emp = $row['preg_loss_emp'] ?? 0;
    $impreg_emp = $row['impreg_emp'] ?? 0;
    $tested_hiv_emp = $row['tested_hiv_emp'] ?? 0;
    $percent_sexually_act_emp = $row['percent_sexually_act_emp'] ?? 0;
    $percent_pregnant_emp = $row['percent_pregnant_emp'] ?? 0;
    $percent_birth_emp = $row['percent_birth_emp'] ?? 0;
    $percent_loss_emp = $row['percent_loss_emp'] ?? 0;
    $percent_impreg_emp = $row['percent_impreg_emp'] ?? 0;
    $percent_hiv_emp = $row['percent_hiv_emp'] ?? 0;
}

$stmt_health_services_emp->close();

//====================================================================
$sql_sdg3_ppa3 = "SELECT SUM(total_sexual_repro_emp) AS total_sexual_repro_emp,
SUM(total_points) AS ppa3_points
FROM tb_ppa_contents
WHERE sdg_ID = 3 AND subindicator_no = '3.2.5' AND $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_ppa3 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg3_ppa3 = $conn->prepare($sql_sdg3_ppa3);

if (!empty($params)) {
    $stmt_sdg3_ppa3->bind_param($types, ...$params);
}

$stmt_sdg3_ppa3->execute();
$count_sdg3_ppa3  = $stmt_sdg3_ppa3->get_result();

$total_total_sexual_repro_emp = $ppa3_points = 0;
if ($count_sdg3_ppa3 && $count_sdg3_ppa3->num_rows > 0) {
    $countRow  = $count_sdg3_ppa3->fetch_assoc();
    $total_total_sexual_repro_emp = $countRow['total_sexual_repro_emp'] ?? 0;
    $ppa3_points = $countRow['ppa3_points'] ?? 0;
}
$stmt_sdg3_ppa3->close();

//============================ PPA 3 Content =================

$sql_sdg3_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details 
WHERE subindicator_no = '3.2.5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_ppa3_details .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg3_ppa3_details = $conn->prepare($sql_sdg3_ppa3_details);
if (!empty($params)) {
    $stmt_sdg3_ppa3_details->bind_param($types, ...$params);
}
$stmt_sdg3_ppa3_details->execute();
$sdg3_ppa3_details_result = $stmt_sdg3_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg3_ppa3_details = [];
if ($sdg3_ppa3_details_result && $sdg3_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg3_ppa3_details_result->fetch_assoc()) {
        $sdg3_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg3_ppa3_details->close();

//================================================ 3.2.6 Mental health support for students and employees  ====================================

$sql_mental_health_support = "SELECT 
    SUM(total_stud_psychiatric) AS total_stud_psychiatric,
    SUM(total_emp_psychiatric) AS total_emp_psychiatric
FROM tb_mental_health_support WHERE $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_mental_health_support .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_mental_health_support = $conn->prepare($sql_mental_health_support);
$stmt_mental_health_support->bind_param($types, ...$params);

$stmt_mental_health_support->execute();
$result_mental_health_support = $stmt_mental_health_support->get_result();

$total_stud_psychiatric = $total_emp_psychiatric = 0;

if ($result_mental_health_support && $row = $result_mental_health_support->fetch_assoc()) {
    $total_stud_psychiatric = $row['total_stud_psychiatric'] ?? 0;
    $total_emp_psychiatric = $row['total_emp_psychiatric'] ?? 0;
}

$stmt_mental_health_support->close();

//=================================== 3.2.6 PPA ====================================

$sql_sdg3_ppa4 = "SELECT SUM(total_mental_health_support) AS total_mental_health_support,
SUM(total_points) AS ppa4_points
FROM tb_ppa_contents
WHERE sdg_ID = 3 AND subindicator_no = '3.2.6' AND $campusCondition"; 

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_ppa4 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg3_ppa4 = $conn->prepare($sql_sdg3_ppa4);

if (!empty($params)) {
    $stmt_sdg3_ppa4->bind_param($types, ...$params);
}

$stmt_sdg3_ppa4->execute();
$count_sdg3_ppa4  = $stmt_sdg3_ppa4->get_result();

$total_total_mental_health_support = $ppa4_points = 0;
if ($count_sdg3_ppa4 && $count_sdg3_ppa4->num_rows > 0) {
    $countRow  = $count_sdg3_ppa4->fetch_assoc();
    $total_total_mental_health_support = $countRow['total_mental_health_support'] ?? 0;
    $ppa4_points = $countRow['ppa4_points'] ?? 0;
}
$stmt_sdg3_ppa4->close();

//========================== PPA 4 Content =========================

$sql_sdg3_ppa4_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details 
WHERE subindicator_no = '3.2.6' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_ppa4_details .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}



$stmt_sdg3_ppa4_details = $conn->prepare($sql_sdg3_ppa4_details);
if (!empty($params)) {
    $stmt_sdg3_ppa4_details->bind_param($types, ...$params);
}
$stmt_sdg3_ppa4_details->execute();
$sdg3_ppa4_details_result = $stmt_sdg3_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg3_ppa4_details = [];
if ($sdg3_ppa4_details_result && $sdg3_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg3_ppa4_details_result->fetch_assoc()) {
        $sdg3_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg3_ppa4_details->close();

//================================================ 3.2.7 Smoke/vape-free policy  ====================================

$sql_sdg3_ppa5 = "SELECT SUM(total_number_policy) AS total_number_policy,
SUM(total_ppas_accordance_policy) AS total_ppas_accordance_policy,
SUM(total_points) AS ppa5_points
FROM tb_ppa_contents
WHERE sdg_ID = 3 AND subindicator_no = '3.2.7' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_ppa5 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg3_ppa5 = $conn->prepare($sql_sdg3_ppa5);

if (!empty($params)) {
    $stmt_sdg3_ppa5->bind_param($types, ...$params);
}

$stmt_sdg3_ppa5->execute();
$count_sdg3_ppa5  = $stmt_sdg3_ppa5->get_result();

$total_total_number_policy = $total_ppas_accordance_policy = $ppa5_points = 0;
if ($count_sdg3_ppa5 && $count_sdg3_ppa5->num_rows > 0) {
    $countRow  = $count_sdg3_ppa5->fetch_assoc();
    $total_total_number_policy = $countRow['total_number_policy'] ?? 0;
    $total_ppas_accordance_policy = $countRow['total_ppas_accordance_policy'] ?? 0;
    $ppa5_points = $countRow['ppa5_points'] ?? 0;
}
$stmt_sdg3_ppa5->close();

//============================ PPA 5 Content ========================

$sql_sdg3_ppa5_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details 
WHERE subindicator_no = '3.2.7' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg3_ppa5_details .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg3_ppa5_details = $conn->prepare($sql_sdg3_ppa5_details);
if (!empty($params)) {
    $stmt_sdg3_ppa5_details->bind_param($types, ...$params);
}
$stmt_sdg3_ppa5_details->execute();
$sdg3_ppa5_details_result = $stmt_sdg3_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg3_ppa5_details = [];
if ($sdg3_ppa5_details_result && $sdg3_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg3_ppa5_details_result->fetch_assoc()) {
        $sdg3_ppa5_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg3_ppa5_details->close();

//============================== Collaborations and health services points =====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 23
        AND sdg_ID = 3 AND $campusCondition";
} else {
    // Single campus: cap combined points at 75
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 75), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 23
        AND sdg_ID = 3 AND $campusCondition";
}

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_last_points .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_last_points = $conn->prepare($sql_last_points);

if (!empty($params)) {
    $stmt_last_points->bind_param($types, ...$params);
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