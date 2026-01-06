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

// SQL query to count total research on industry innovation
$sqlCountIndustry = "SELECT SUM(research_on_industry_innovation) AS research_on_industry 
                    FROM tb_research_content 
                    WHERE sdg_ID = 9 AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlCountIndustry .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountIndustry);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultIndustry = $stmt->get_result();

$total_research_on_industry = 0;
if ($countResultIndustry && $countResultIndustry->num_rows > 0) {
    $countRow = $countResultIndustry->fetch_assoc();
    $total_research_on_industry = $countRow['research_on_industry'] ?? 0;
}
$stmt->close();


// SQL query to fetch detailed research data on industry innovation
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg9_research = "SELECT rc.research_on_industry_innovation,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations, r.total_patents_citing
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 9 AND $researchCampusCondition";

if (!empty($selectedYear)) {
    $sql_sdg9_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg9_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg9_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg9_research = [];
if ($sdg9_research_result && $sdg9_research_result->num_rows > 0) {
    while ($row = $sdg9_research_result->fetch_assoc()) {
        $sdg9_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
            'patents' => $row['total_patents_citing']
        ];
    }
}
$stmt->close();

// SQL query to fetch total research innovation points (9.1)
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_research_innovation_pts = "SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS total_points 
                                FROM tb_indicator_points 
                                WHERE sdg_ID = '9' AND indicator_id = '55' AND $campusCondition";
} else {
    // Single campus: cap combined points at 25
    $sql_research_innovation_pts = "SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS total_points 
                                FROM tb_indicator_points 
                                WHERE sdg_ID = '9' AND indicator_id = '55' AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sql_research_innovation_pts .= " AND created_year = ?";
}

// Prepare and execute query
$stmt = $conn->prepare($sql_research_innovation_pts);

if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}

$stmt->execute();
$research_innovation_pts_result = $stmt->get_result();

// Fetch result
$total_research_innovation_pts = 0;
if ($research_innovation_pts_result && $research_innovation_pts_result->num_rows > 0) {
    $row = $research_innovation_pts_result->fetch_assoc();
    $total_research_innovation_pts = $row['total_points'] ?? 0;
}

// Free result and close statement
$stmt->close();


//==========================================9.2.1 Number of campus spin offs==========================

// SQL query to fetch multiple data points
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - sum MAX values per campus to prevent double counting
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_campus_spinoff = "SELECT 
                                        SUM(campus_max_ownership) AS total_campus_ownership,
                                        SUM(campus_max_not_owned) AS total_campus_not_owned,
                                        SUM(campus_max_partial) AS partial_owned,
                                        SUM(campus_max_not) AS not_owned
                                    FROM (
                                        SELECT 
                                            MAX(total_campus_ownership) AS campus_max_ownership,
                                            MAX(total_campus_not_owned) AS campus_max_not_owned,
                                            MAX(partial_owned) AS campus_max_partial,
                                            MAX(not_owned) AS campus_max_not
                                        FROM tb_number_campus_spinoff 
                                        WHERE sdg_ID = '9' AND $campusCondition$yearCondition
                                        GROUP BY campus
                                    ) AS campus_totals";
} else {
    // Single campus view - use MAX to prevent double counting
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_campus_spinoff = "SELECT 
                                        COALESCE(MAX(total_campus_ownership), 0) AS total_campus_ownership,
                                        COALESCE(MAX(total_campus_not_owned), 0) AS total_campus_not_owned,
                                        COALESCE(MAX(partial_owned), 0) AS partial_owned,
                                        COALESCE(MAX(not_owned), 0) AS not_owned
                                    FROM tb_number_campus_spinoff 
                                    WHERE sdg_ID = '9' AND $campusCondition$yearCondition";
}

// Prepare and execute query
$stmt_campus_spinoff = $conn->prepare($sql_campus_spinoff);

if (!empty($selectedYear)) {
    $stmt_campus_spinoff->bind_param("i", $selectedYear);
}

$stmt_campus_spinoff->execute();
$campus_spinoff_result = $stmt_campus_spinoff->get_result();

// Fetch results
$total_points = $total_campus_ownership = $total_campus_not_owned = $partial_owned = $not_owned = 0;

if ($campus_spinoff_result && $campus_spinoff_result->num_rows > 0) {
    $row = $campus_spinoff_result->fetch_assoc();
    $total_campus_ownership = $row['total_campus_ownership'] ?? 0;
    $total_campus_not_owned = $row['total_campus_not_owned'] ?? 0;
    $partial_owned = $row['partial_owned'] ?? 0;
    $not_owned = $row['not_owned'] ?? 0;
}

// Free result and close statement
$stmt_campus_spinoff->close();




// Fetch points for 9.2.1 from tb_indicator_points (indicator_id = 56)
$points_9_2_1 = 0;
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_points_9_2_1 = "SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS points
                        FROM tb_indicator_points
                        WHERE sdg_ID = 9 AND indicator_id = 56 AND $campusCondition";
} else {
    // Single campus: cap combined points at 25
    $sql_points_9_2_1 = "SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS points
                        FROM tb_indicator_points
                        WHERE sdg_ID = 9 AND indicator_id = 56 AND $campusCondition";
}
if (!empty($selectedYear)) {
    $sql_points_9_2_1 .= " AND created_year = ?";
}

$stmt_points_9_2_1 = $conn->prepare($sql_points_9_2_1);
if (!empty($selectedYear)) {
    $stmt_points_9_2_1->bind_param("i", $selectedYear);
}
$stmt_points_9_2_1->execute();
$result_points_9_2_1 = $stmt_points_9_2_1->get_result();
if ($result_points_9_2_1 && $result_points_9_2_1->num_rows > 0) {
    $row = $result_points_9_2_1->fetch_assoc();
    $points_9_2_1 = $row['points'] ?? 0;
}
$stmt_points_9_2_1->close();


//============================================9.3.1 Research income from industry and commerce per academic staff=======================

// SQL query to fetch multiple data points
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - sum MAX values per campus to prevent double counting
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_industry_commerce = "SELECT 
        SUM(campus_max_income) AS total_research_income, 
        SUM(campus_max_stem) AS research_stem,
        SUM(campus_max_medicine) AS research_medicine, 
        SUM(campus_max_humanities) AS research_humanities, 
        SUM(campus_max_points) AS total_points
    FROM (
        SELECT 
            MAX(total_research_income) AS campus_max_income, 
            MAX(research_stem) AS campus_max_stem,
            MAX(research_medicine) AS campus_max_medicine, 
            MAX(research_humanities) AS campus_max_humanities, 
            MAX(total_points) AS campus_max_points
        FROM tb_research_industry_commerce
        WHERE sdg_ID = '9' AND $campusCondition$yearCondition
        GROUP BY campus
    ) AS campus_totals";
} else {
    // Single campus view - use MAX to prevent double counting
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_industry_commerce = "SELECT 
        COALESCE(MAX(total_research_income), 0) AS total_research_income, 
        COALESCE(MAX(research_stem), 0) AS research_stem,
        COALESCE(MAX(research_medicine), 0) AS research_medicine, 
        COALESCE(MAX(research_humanities), 0) AS research_humanities, 
        COALESCE(MAX(total_points), 0) AS total_points
    FROM tb_research_industry_commerce
    WHERE sdg_ID = '9' AND $campusCondition$yearCondition";
}

// Prepare and execute query
$stmt_industry_commerce = $conn->prepare($sql_industry_commerce);

if (! empty($selectedYear)) {
    $stmt_industry_commerce->bind_param("i", $selectedYear);
}

$stmt_industry_commerce->execute();
$campus_industry_commerce = $stmt_industry_commerce->get_result();

// Fetch results
$total_pointss = $total_research_income = $research_stem = $research_medicine = $research_humanities = 0;

if ($campus_industry_commerce && $campus_industry_commerce->num_rows > 0) {
    $row  = $campus_industry_commerce->fetch_assoc();
    $total_pointss = $row['total_points'] ?? 0;
    $total_research_income = $row['total_research_income'] ?? 0;
    $research_stem = $row['research_stem'] ?? 0;
    $research_medicine = $row['research_medicine'] ?? 0;
    $research_humanities = $row['research_humanities'] ?? 0;
}

// Free result and close statement
$stmt_industry_commerce->close();

//============================================9.3.2 Number of academic staff by subject area==========================================

// SQL query to fetch multiple data points
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - sum MAX values per campus to prevent double counting
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_num_acad_staff = "SELECT 
        SUM(campus_max_stem) AS acads_stem, 
        SUM(campus_max_medic) AS acads_medic,
        SUM(campus_max_arts) AS acads_arts
    FROM (
        SELECT 
            MAX(acads_stem) AS campus_max_stem, 
            MAX(acads_medic) AS campus_max_medic,
            MAX(acads_arts) AS campus_max_arts
        FROM tb_num_acad_staff
        WHERE sdg_ID = '9' AND $campusCondition$yearCondition
        GROUP BY campus
    ) AS campus_totals";
} else {
    // Single campus view - use MAX to prevent double counting
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_num_acad_staff = "SELECT 
        COALESCE(MAX(acads_stem), 0) AS acads_stem, 
        COALESCE(MAX(acads_medic), 0) AS acads_medic,
        COALESCE(MAX(acads_arts), 0) AS acads_arts
    FROM tb_num_acad_staff
    WHERE sdg_ID = '9' AND $campusCondition$yearCondition";
}

// Prepare and execute query
$stmt_num_acad_staff = $conn->prepare($sql_num_acad_staff);

if (! empty($selectedYear)) {
    $stmt_num_acad_staff->bind_param("i", $selectedYear);
}

$stmt_num_acad_staff->execute();
$campus_num_acad_staff = $stmt_num_acad_staff->get_result();

// Fetch results
$acads_stem = $acads_medic = $acads_arts = 0;

if ($campus_num_acad_staff && $campus_num_acad_staff->num_rows > 0) {
    $row  = $campus_num_acad_staff->fetch_assoc();
    $acads_stem = $row['acads_stem'] ?? 0;
    $acads_medic = $row['acads_medic'] ?? 0;
    $acads_arts = $row['acads_arts'] ?? 0;
}

// Free result and close statement
$stmt_num_acad_staff->close();

//============================================9.3 Points ==========================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "SELECT ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS third_points
                        FROM tb_research_industry_commerce
                        WHERE sdg_ID = 9 AND $campusCondition";
} else {
    // Single campus: cap combined points at 25
    $sql_third_points = "SELECT COALESCE(LEAST(SUM(total_points), 25), 0) AS third_points
                        FROM tb_research_industry_commerce
                        WHERE sdg_ID = 9 AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sql_third_points .= " AND created_year = ?";
}

$stmt_third_points = $conn->prepare($sql_third_points);
if (!empty($selectedYear)) {
    $stmt_third_points->bind_param("i", $selectedYear);
}
$stmt_third_points->execute();
$result_third_points = $stmt_third_points->get_result();

$points_9_3 = 0;
if ($result_third_points && $result_third_points->num_rows > 0) {
    $row = $result_third_points->fetch_assoc();
    $points_9_3 = $row['third_points'] ?? 0;
}
$stmt_third_points->close();

//============================================9.4.1 Proportion of students with access to the Internet==========================================

$sql_student_internet_access = "SELECT 
    SUM(total_students_with_internet) AS total_students_with_internet,
    AVG(percentage_with_internet) AS percentage_with_internet
FROM tb_student_internet_access WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_student_internet_access .= " AND created_year = ?";
}

$stmt_student_internet_access = $conn->prepare($sql_student_internet_access);

if (!empty($selectedYear)) {
    $stmt_student_internet_access->bind_param("i", $selectedYear);
}

$stmt_student_internet_access->execute();
$result_student_internet_access = $stmt_student_internet_access->get_result();

$emp_total_students_with_internet = $student_percentage_with_internet = 0;

if ($result_student_internet_access && $row = $result_student_internet_access->fetch_assoc()) {
    $emp_total_students_with_internet = $row['total_students_with_internet'] ?? 0;
    $student_percentage_with_internet = $row['percentage_with_internet'] ?? 0;
}

$stmt_student_internet_access->close();


//=======================================9.4.2 Proportion of employees with access to the Internet=========
$sql_emp_internet_access = "SELECT 
    SUM(total_employees_with_internet) AS total_employees_with_internet,
    AVG(percentage_with_internet) AS percentage_with_internet
FROM tb_emp_internet_access WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_emp_internet_access .= " AND created_year = ?";
}

$stmt_emp_internet_access = $conn->prepare($sql_emp_internet_access);

if (!empty($selectedYear)) {
    $stmt_emp_internet_access->bind_param("i", $selectedYear);
}

$stmt_emp_internet_access->execute();
$result_emp_internet_access = $stmt_emp_internet_access->get_result();

$emp_total_employees_with_internet = $employee_percentage_with_internet = 0;

if ($result_emp_internet_access && $row = $result_emp_internet_access->fetch_assoc()) {
    $emp_total_employees_with_internet = $row['total_employees_with_internet'] ?? 0;
    $employee_percentage_with_internet = $row['percentage_with_internet'] ?? 0;
}

$stmt_emp_internet_access->close();


//=====================================================9.5.1============================

$sql_community = "SELECT 
    SUM(total_ppa) AS total_ppa, 
    SUM(total_points) AS total_points_ppa
FROM tb_community
WHERE sdg_ID = '9' AND $campusCondition";

if (! empty($selectedYear)) {
    $sql_community .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_community = $conn->prepare($sql_community);

if (! empty($selectedYear)) {
    $stmt_community->bind_param("i", $selectedYear);
}

$stmt_community->execute();
$community = $stmt_community->get_result();

// Fetch results
$total_ppa = $total_points = 0;

if ($community && $community->num_rows > 0) {
    $row  = $community->fetch_assoc();
    $total_ppa = $row['total_ppa'] ?? 0;
    $total_points = $row['total_points_ppa'] ?? 0;
}

// Free result and close statement
$stmt_community->close();


//============================================9.5 Points (averaged/capped) ==========================================

// Compute total points for 9.5 with averaging for aggregate selections and cap for single campus
$points_9_5 = 0;
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_points_9_5 = "SELECT ROUND(COALESCE(SUM(total_points), 0) / $divisor, 2) AS points
                        FROM tb_community
                        WHERE sdg_ID = '9' AND $campusCondition";
} else {
    // Single campus: cap combined points at 25
    $sql_points_9_5 = "SELECT COALESCE(LEAST(SUM(total_points), 25), 0) AS points
                        FROM tb_community
                        WHERE sdg_ID = '9' AND $campusCondition";
}

if (! empty($selectedYear)) {
    $sql_points_9_5 .= " AND created_year = ?";
}

$stmt_points_9_5 = $conn->prepare($sql_points_9_5);

if (! empty($selectedYear)) {
    $stmt_points_9_5->bind_param("i", $selectedYear);
}

$stmt_points_9_5->execute();
$result_points_9_5 = $stmt_points_9_5->get_result();

if ($result_points_9_5 && $result_points_9_5->num_rows > 0) {
    $row = $result_points_9_5->fetch_assoc();
    $points_9_5 = $row['points'] ?? 0;
}

$stmt_points_9_5->close();

// Corrected SQL Query
$communityCampusCondition = getCampusCondition($campus, 'cc');
$sql_sdg9_ppa1 = "SELECT c.total_ppa, c.sdg_ID, c.created_year, cc.com_content_id, cc.campus, cc.title_ppa, cc.short_description, cc.num_bene, cc.total_cost, cc.fund_source
FROM tb_community c
JOIN tb_community_content cc
ON cc.com_id = c.com_id
WHERE c.sdg_ID = 9 AND $communityCampusCondition 
AND c.created_year = ?";  // Keep single year condition

// Prepare and execute query
$stmt_sdg9_ppa1 = $conn->prepare($sql_sdg9_ppa1);
$stmt_sdg9_ppa1->bind_param("i", $selectedYear);
$stmt_sdg9_ppa1->execute();
$sdg9_ppa1_result = $stmt_sdg9_ppa1->get_result();

if (!$sdg9_ppa1_result) {
    die("Error in query: " . $conn->error); // Debugging step
}

// Initialize an array to hold research details
$sdg9_ppa1 = [];

// Fetch research data
if ($sdg9_ppa1_result->num_rows > 0) {
    while ($row = $sdg9_ppa1_result->fetch_assoc()) {
        $sdg9_ppa1[] = [
            'id' => $row['com_content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'beneficiary' => $row['num_bene'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
            'sdg' => $row['sdg_ID'],
            'year' => $row['created_year']
        ];
    }
}

$stmt_sdg9_ppa1->close();