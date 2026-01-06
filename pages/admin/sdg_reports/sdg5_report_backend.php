<?php
require_once '../../../process/server/conn.php';

error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);

// Get the selected year from the form (default to the current year)
    $selectedYear = isset($_GET['year']) && ! empty($_GET['year']) ? (int) $_GET['year'] : date("Y");
    
    // Handle campus filtering
$userCampus = $_SESSION['campus'] ?? null;

// Helper to build dynamic campus condition, supports groups and aliases
function getCampusCondition($conn, $campusSelection, $alias = '') {
    $prefix = $alias ? $alias . "." : '';
    $column = $prefix . "campus";

    if ($campusSelection === 'CSD' || empty($campusSelection)) {
        return "1=1";
    }

    // Map campus groups to their member campuses
    $pabloBorbonGroup = [
        'PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'
    ];
    $alangilanGroup = [
        'ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'
    ];

    if ($campusSelection === 'PABLO_BORBON_CAMPUSES') {
        $escaped = array_map(function ($c) use ($conn) { return "'" . mysqli_real_escape_string($conn, $c) . "'"; }, $pabloBorbonGroup);
        return "$column IN (" . implode(", ", $escaped) . ")";
    }
    if ($campusSelection === 'ALANGILAN_CAMPUSES') {
        $escaped = array_map(function ($c) use ($conn) { return "'" . mysqli_real_escape_string($conn, $c) . "'"; }, $alangilanGroup);
        return "$column IN (" . implode(", ", $escaped) . ")";
    }

    // Fallback: single campus
    $escapedCampus = mysqli_real_escape_string($conn, $campusSelection);
    return "$column = '" . $escapedCampus . "'";
}

// Set default campus selection (default to campus group for Alangilan/Pablo Borbon users)
if (isset($GLOBALS['selectedCampus'])) {
    $selectedCampus = $GLOBALS['selectedCampus'];
} elseif (isset($_GET['campus']) && !empty($_GET['campus'])) {
    $selectedCampus = $_GET['campus'];
} else {
    if ($userCampus === 'ALANGILAN') {
        $selectedCampus = 'ALANGILAN_CAMPUSES';
    } elseif ($userCampus === 'PABLO BORBON') {
        $selectedCampus = 'PABLO_BORBON_CAMPUSES';
    } else {
        $selectedCampus = $userCampus;
    }
}

$campus = $selectedCampus;
$campusCondition = getCampusCondition($conn, $campus);
$campusConditionRc = getCampusCondition($conn, $campus, 'rc');
    
//====================Research 5=========================
    $sqlCountGender = "SELECT SUM(research_on_gender_equality) AS research_on_gender_equality
                    FROM tb_research_content
                    WHERE sdg_ID = 5";

    $params = [];
    $types = "";
    
    if (!empty($selectedYear)) {
        $sqlCountGender .= " AND created_year = ?";
        $params[] = $selectedYear;
        $types .= "i";
    }
    
    // Add campus filter (dynamic for groups)
    $sqlCountGender .= " AND $campusCondition";
    
    $stmt = $conn->prepare($sqlCountGender);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $countResultGender  = $stmt->get_result();
    $total_research_on_gender_equality = 0;
    if ($countResultGender && $countResultGender->num_rows > 0) {
        $countRow  = $countResultGender->fetch_assoc();
        $total_research_on_gender_equality = $countRow['research_on_gender_equality'] ?? 0;
    }
    $stmt->close();

    // SQL query to fetch detailed research data
    $sql_sdg5_research = "SELECT rc.research_on_gender_equality,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.total_female_authors, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 5";

    $params = [];
    $types = "";
    
    if (!empty($selectedYear)) {
        $sql_sdg5_research .= " AND rc.created_year = ?";
        $params[] = $selectedYear;
        $types .= "i";
    }
    
    // Add campus filter (dynamic for groups)
    $sql_sdg5_research .= " AND $campusConditionRc";
    
    $stmt = $conn->prepare($sql_sdg5_research);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $sdg5_research_result = $stmt->get_result();

    // Initialize an array to hold research details
    $sdg5_research = [];
    if ($sdg5_research_result && $sdg5_research_result->num_rows > 0) {
        while ($row = $sdg5_research_result->fetch_assoc()) {
            $sdg5_research[] = [
                'title'     => $row['title_of_research'],
                'author'    => $row['author'],
                'fem_author' => $row['total_female_authors'],
                'year'      => $row['year_of_publication'],
                'citations' => $row['total_citations'],
            ];
        }
    }
    $stmt->close();
    
    if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
        // Aggregate selections: average across campuses (no cap)
        $divisor = ($campus === 'CSD') ? 11 : 4;
        $sql_research_gender_equality_pts = "SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS total_points
        FROM tb_indicator_points
        WHERE indicator_id = '28' AND sdg_ID = 5";
    } else {
        // Single campus: cap combined points at 25
        $sql_research_gender_equality_pts = "SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS total_points
        FROM tb_indicator_points
        WHERE indicator_id = '28' AND sdg_ID = 5";
    }

    $params = [];
    $types = "";
    
    if (!empty($selectedYear)) {
        $sql_research_gender_equality_pts .= " AND created_year = ?";
        $params[] = $selectedYear;
        $types .= "i";
    }
    
    // Dynamic campus filtering logic using built condition
    $sql_research_gender_equality_pts .= " AND $campusCondition";
    
    $stmt = $conn->prepare($sql_research_gender_equality_pts);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $research_education_pts_result = $stmt->get_result();

    $total_research_education_pts = 0;
    if ($research_education_pts_result && $research_education_pts_result->num_rows > 0) {
        $row = $research_education_pts_result->fetch_assoc();
        $total_research_education_pts = $row['total_points'] ?? 0;
    }
    $stmt->close();
    

//========================================== 5.2.1 Proportion of First-Generation Female Students ================================

// Initialize all variables to 0
$total_male_first_students = 0;
$total_female_first_students = 0;
$total_first_stud = 0;
$total_man_first_students = 0;
$total_fem_first_students = 0;
$total_first_gen_degree = 0;
$percent_fem_degree = 0;
$percent_male_degree = 0;
$percent_female_first_gen = 0;
$percent_man_first_gen = 0;
$portion_stud_tp = 0;

// Query the tb_proportion_first_gen_female_studs table to get the manually entered/updated data
$sql_first_gen_fem = "SELECT 
    SUM(male_studs) AS male_studs,
    SUM(female_studs) AS female_studs,
    SUM(total_studs_degree) AS total_studs_degree,
    SUM(male_gen_degree) AS male_gen_degree,
    SUM(female_gen_degree) AS female_gen_degree,
    SUM(total_first_gen_degree) AS total_first_gen_degree,
    AVG(percent_studs_degree_female) AS percent_studs_degree_female,
    AVG(percent_studs_degree_male) AS percent_studs_degree_male,
    AVG(percent_first_gen_degree_male) AS percent_first_gen_degree_male,
    AVG(percent_first_gen_degree_female) AS percent_first_gen_degree_female,
    SUM(total_points) AS total_points
FROM tb_proportion_first_gen_female_studs WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_first_gen_fem .= " AND created_year = ?";
}

$stmt_first_gen_fem = $conn->prepare($sql_first_gen_fem);
if (!empty($selectedYear)) {
    $stmt_first_gen_fem->bind_param("i", $selectedYear);
}
$stmt_first_gen_fem->execute();
$result_first_gen_fem = $stmt_first_gen_fem->get_result();

// If data exists for this year, override the calculated values with the saved values
if ($result_first_gen_fem && $result_first_gen_fem->num_rows > 0) {
    $first_gen_fem_data = $result_first_gen_fem->fetch_assoc();

    // Override the values with those from the tb_proportion_first_gen_female_studs table
    $total_male_first_students = $first_gen_fem_data['male_studs'] ?? 0;
    $total_female_first_students = $first_gen_fem_data['female_studs'] ?? 0;
    // Derive total as male + female to avoid data entry inconsistencies
    $total_first_stud = ($total_male_first_students ?? 0) + ($total_female_first_students ?? 0);
    $total_man_first_students = $first_gen_fem_data['male_gen_degree'] ?? 0;
    $total_fem_first_students = $first_gen_fem_data['female_gen_degree'] ?? 0;
    // Derive total as male + female to avoid data entry inconsistencies
    $total_first_gen_degree = ($total_man_first_students ?? 0) + ($total_fem_first_students ?? 0);
    $percent_fem_degree = $first_gen_fem_data['percent_studs_degree_female'] ?? 0;
    $percent_male_degree = $first_gen_fem_data['percent_studs_degree_male'] ?? 0;
    // Fix swapped assignments
    $percent_female_first_gen = $first_gen_fem_data['percent_first_gen_degree_female'] ?? 0;
    $percent_man_first_gen = $first_gen_fem_data['percent_first_gen_degree_male'] ?? 0;
    $portion_stud_tp = $first_gen_fem_data['total_points'] ?? 0;
}

// Close the statement
if (isset($stmt_first_gen_fem)) {
    $stmt_first_gen_fem->close();
}

//======================= 5.2 First-Generation Female Students points ================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 29
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 5
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 5), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 29
        AND sdg_ID = 5 AND $campusCondition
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

//======================================  5.3.1 Tracking access measures for students =====================

$sql_tracking_measures = "
SELECT 
    SUM(total_collage_applicants) AS total_collage_applicants,
    SUM(total_collage_male) AS total_collage_male,
    SUM(total_collage_female) AS total_collage_female,
    AVG(percent_collage_female) AS percent_collage_female,
    AVG(percent_collage_male) AS percent_collage_male,
    SUM(total_admitted_collage) AS total_admitted_collage,
    SUM(total_admitted_male) AS total_admitted_male,
    SUM(total_admitted_female) AS total_admitted_female,
    AVG(percent_admitted_female) AS percent_admitted_female,
    AVG(percent_admitted_male) AS percent_admitted_male
FROM tb_tracking_measures
WHERE sdg_ID = '5' AND $campusCondition
";

    $params = [];
    $types = "";
    
    if (!empty($selectedYear)) {
        $sql_tracking_measures .= " AND created_year = ?";
        $params[] = $selectedYear;
        $types .= "i";
    }
    
    $stmt_tracking_measures = $conn->prepare($sql_tracking_measures);
    if (!empty($params)) {
        $stmt_tracking_measures->bind_param($types, ...$params);
    }
    $stmt_tracking_measures->execute();
    $result_tracking_measures = $stmt_tracking_measures->get_result();

    $total_collage_applicants = $total_collage_male =  $total_collage_female = $percent_collage_female =
    $percent_collage_male = $total_admitted_collage = $total_admitted_male = $total_admitted_female = 
    $percent_admitted_female = $percent_admitted_male = 0;

    if ($result_tracking_measures && $result_tracking_measures->num_rows > 0) {
        $countRow = $result_tracking_measures->fetch_assoc();
        $total_collage_applicants = $countRow['total_collage_applicants'] ?? 0;
        $total_collage_male = $countRow['total_collage_male'] ?? 0;
        $total_collage_female = $countRow['total_collage_female'] ?? 0;
        $percent_collage_female = $countRow['percent_collage_female'] ?? 0;
        $percent_collage_male = $countRow['percent_collage_male'] ?? 0;
        $total_admitted_collage = $countRow['total_admitted_collage'] ?? 0;
        $total_admitted_male = $countRow['total_admitted_male'] ?? 0;
        $total_admitted_female = $countRow['total_admitted_female'] ?? 0;
        $percent_admitted_female = $countRow['percent_admitted_female'] ?? 0;
        $percent_admitted_male = $countRow['percent_admitted_male'] ?? 0;
    } 
    $stmt_tracking_measures->close();
    
    // Calculate percentages dynamically if they are zero or null
    if ($percent_admitted_male == 0 && $total_admitted_collage > 0) {
        $percent_admitted_male = round(($total_admitted_male / $total_admitted_collage) * 100, 2);
    }
    if ($percent_admitted_female == 0 && $total_admitted_collage > 0) {
        $percent_admitted_female = round(($total_admitted_female / $total_admitted_collage) * 100, 2);
    }

    
//================================================= Bachelor of Public Administration total enrolles  ==================================
    

$sql_bpa_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Public Administration' AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_bpa_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_bpa_total_enrolles = $conn->prepare($sql_bpa_total_enrolles);
if (!empty($params)) { $stmt_bpa_total_enrolles->bind_param($types, ...$params); }

$stmt_bpa_total_enrolles->execute();
$count_bpa_total_enrolles = $stmt_bpa_total_enrolles->get_result();

// Fetch result
$bpa_total_enrollees = $bpa_male_enrollees = $bpa_female_enrollees =  0;
if ($count_bpa_total_enrolles && $count_bpa_total_enrolles->num_rows > 0) {
    $countRow = $count_bpa_total_enrolles->fetch_assoc();
    $bpa_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bpa_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bpa_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bpa_total_enrolles->close();

//================================================= Bachelor of Science Business Administration Major in Human Resource Management  ==================================

$sql_bamrm_total_enrolles = "
SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees 
WHERE program = 'Bachelor of Science Business Administration Major in Human Resource Management'
AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_bamrm_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_bamrm_total_enrolles = $conn->prepare($sql_bamrm_total_enrolles);
if (!empty($params)) { $stmt_bamrm_total_enrolles->bind_param($types, ...$params); }

$stmt_bamrm_total_enrolles->execute();
$count_bamrm_total_enrolles = $stmt_bamrm_total_enrolles->get_result();

// Fetch result
$bamrm_total_enrollees = $bamrm_male_enrollees = $bamrm_female_enrollees =  0;
if ($count_bamrm_total_enrolles && $count_bamrm_total_enrolles->num_rows > 0) {
    $countRow = $count_bamrm_total_enrolles->fetch_assoc();
    $bamrm_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bamrm_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bamrm_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bamrm_total_enrolles->close();

//================================================= Bachelor of Science Business Administration Major in Marketing Management  ==================================

$sql_bsmm_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Science Business Administration Major in Marketing Management'
AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_bsmm_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_bsmm_total_enrolles = $conn->prepare($sql_bsmm_total_enrolles);
if (!empty($params)) { $stmt_bsmm_total_enrolles->bind_param($types, ...$params); }

$stmt_bsmm_total_enrolles->execute();
$count_bsmm_total_enrolles = $stmt_bsmm_total_enrolles->get_result();

// Fetch result
$bsmm_total_enrollees = $bsmm_male_enrollees = $bsmm_female_enrollees =  0;
if ($count_bsmm_total_enrolles && $count_bsmm_total_enrolles->num_rows > 0) {
    $countRow = $count_bsmm_total_enrolles->fetch_assoc();
    $bsmm_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bsmm_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bsmm_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bsmm_total_enrolles->close();

//================================================= Bachelor of Science Business Administration Major in Operations Management  ==================================

$sql_baom_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Science Business Administration Major in Operations Management'
AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_baom_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_baom_total_enrolles = $conn->prepare($sql_baom_total_enrolles);
if (!empty($params)) { $stmt_baom_total_enrolles->bind_param($types, ...$params); }

$stmt_baom_total_enrolles->execute();
$count_baom_total_enrolles = $stmt_baom_total_enrolles->get_result();

// Fetch result
$baom_total_enrollees = $baom_male_enrollees = $baom_female_enrollees =  0;
if ($count_baom_total_enrolles && $count_baom_total_enrolles->num_rows > 0) {
    $countRow = $count_baom_total_enrolles->fetch_assoc();
    $baom_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $baom_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $baom_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_baom_total_enrolles->close();

//================================================= Bachelor of Science in Management Accounting ==================================

$sql_bsma_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Science in Management Accounting' AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_bsma_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_bsma_total_enrolles = $conn->prepare($sql_bsma_total_enrolles);
if (!empty($params)) { $stmt_bsma_total_enrolles->bind_param($types, ...$params); }

$stmt_bsma_total_enrolles->execute();
$count_bsma_total_enrolles = $stmt_bsma_total_enrolles->get_result();

// Fetch result
$bsma_total_enrollees = $bsma_male_enrollees = $bsma_female_enrollees =  0;
if ($count_bsma_total_enrolles && $count_bsma_total_enrolles->num_rows > 0) {
    $countRow = $count_bsma_total_enrolles->fetch_assoc();
    $bsma_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bsma_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bsma_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bsma_total_enrolles->close();

//================================================= Bachelor of Science in Psychology ==================================

$sql_bsp_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Science in Psychology' AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_bsp_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_bsp_total_enrolles = $conn->prepare($sql_bsp_total_enrolles);
$stmt_bsp_total_enrolles->bind_param($types, ...$params);

$stmt_bsp_total_enrolles->execute();
$count_bsp_total_enrolles = $stmt_bsp_total_enrolles->get_result();

// Fetch result
$bsp_total_enrollees = $bsp_male_enrollees = $bsp_female_enrollees =  0;
if ($count_bsp_total_enrolles && $count_bsp_total_enrolles->num_rows > 0) {
    $countRow = $count_bsp_total_enrolles->fetch_assoc();
    $bsp_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bsp_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bsp_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bsp_total_enrolles->close();

//================================================= Bachelor of Arts in Communication ==================================

$sql_bac_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Arts in Communication' AND sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_bac_total_enrolles .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_bac_total_enrolles = $conn->prepare($sql_bac_total_enrolles);

$params = [];
$types = "";
if (!empty($selectedYear)) {
    $params[] = $selectedYear;
    $types .= "i";
}
$stmt_bac_total_enrolles->bind_param($types, ...$params);

$stmt_bac_total_enrolles->execute();
$count_bac_total_enrolles = $stmt_bac_total_enrolles->get_result();

// Fetch result
$bac_total_enrollees = $bac_male_enrollees = $bac_female_enrollees =  0;
if ($count_bac_total_enrolles && $count_bac_total_enrolles->num_rows > 0) {
    $countRow = $count_bac_total_enrolles->fetch_assoc();
    $bac_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bac_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bac_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bac_total_enrolles->close();

//================================================= Bachelor of Science in Industrial Engineering ==================================

$sql_bsie_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Science in Industrial Engineering' AND sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_bsie_total_enrolles .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_bsie_total_enrolles = $conn->prepare($sql_bsie_total_enrolles);

$params = [];
$types = "";
if (!empty($selectedYear)) {
    $params[] = $selectedYear;
    $types .= "i";
}
$stmt_bsie_total_enrolles->bind_param($types, ...$params);

$stmt_bsie_total_enrolles->execute();
$count_bsie_total_enrolles = $stmt_bsie_total_enrolles->get_result();

// Fetch result
$bsie_total_enrollees = $bsie_male_enrollees = $bsie_female_enrollees =  0;
if ($count_bsie_total_enrolles && $count_bsie_total_enrolles->num_rows > 0) {
    $countRow = $count_bsie_total_enrolles->fetch_assoc();
    $bsie_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bsie_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bsie_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bsie_total_enrolles->close();

//================================================= Bachelor of Science in Industrial Technology ==================================

$sql_bit_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Science in Industrial Technology' AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_bit_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_bit_total_enrolles = $conn->prepare($sql_bit_total_enrolles);
$stmt_bit_total_enrolles->bind_param($types, ...$params);

$stmt_bit_total_enrolles->execute();
$count_bit_total_enrolles = $stmt_bit_total_enrolles->get_result();

// Fetch result
$bit_total_enrollees = $bit_male_enrollees = $bit_female_enrollees =  0;
if ($count_bit_total_enrolles && $count_bit_total_enrolles->num_rows > 0) {
    $countRow = $count_bit_total_enrolles->fetch_assoc();
    $bit_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bit_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bit_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bit_total_enrolles->close();

//================================================= Bachelor of Industrial Technology - Electrical Technology ==================================

$sql_bsit_et_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Industrial Technology - Electrical Technology' AND sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_bsit_et_total_enrolles .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_bsit_et_total_enrolles = $conn->prepare($sql_bsit_et_total_enrolles);

$params = [];
$types = "";
if (!empty($selectedYear)) {
    $params[] = $selectedYear;
    $types .= "i";
}
$stmt_bsit_et_total_enrolles->bind_param($types, ...$params);

$stmt_bsit_et_total_enrolles->execute();
$count_bsit_et_total_enrolles = $stmt_bsit_et_total_enrolles->get_result();

// Fetch result
$bsit_et_total_enrollees = $bsit_et_male_enrollees = $bsit_et_female_enrollees =  0;
if ($count_bsit_et_total_enrolles && $count_bsit_et_total_enrolles->num_rows > 0) {
    $countRow = $count_bsit_et_total_enrolles->fetch_assoc();
    $bsit_et_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bsit_et_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bsit_et_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bsit_et_total_enrolles->close();

//================================================= Bachelor of Industrial Technology - Electronics Technology ==================================

$sql_bit_et_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Industrial Technology - Electronics Technology' AND sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_bit_et_total_enrolles .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_bit_et_total_enrolles = $conn->prepare($sql_bit_et_total_enrolles);

$params = [];
$types = "";
if (!empty($selectedYear)) {
    $params[] = $selectedYear;
    $types .= "i";
}
$stmt_bit_et_total_enrolles->bind_param($types, ...$params);

$stmt_bit_et_total_enrolles->execute();
$count_bit_et_total_enrolles = $stmt_bit_et_total_enrolles->get_result();

// Fetch result
$bit_et_total_enrollees = $bit_et_male_enrollees = $bit_et_female_enrollees =  0;
if ($count_bit_et_total_enrolles && $count_bit_et_total_enrolles->num_rows > 0) {
    $countRow = $count_bit_et_total_enrolles->fetch_assoc();
    $bit_et_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bit_et_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bit_et_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bit_et_total_enrolles->close();

//================================================= Bachelor of Industrial Technology - Instrumental and Control Technology ==================================

$sql_bit_ict_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Industrial Technology - Instrumental and Control Technology' AND sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_bit_ict_total_enrolles .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_bit_ict_total_enrolles = $conn->prepare($sql_bit_ict_total_enrolles);

$params = [];
$types = "";
if (!empty($selectedYear)) {
    $params[] = $selectedYear;
    $types .= "i";
}
$stmt_bit_ict_total_enrolles->bind_param($types, ...$params);

$stmt_bit_ict_total_enrolles->execute();
$count_bit_ict_total_enrolles = $stmt_bit_ict_total_enrolles->get_result();

// Fetch result
$bit_ict_total_enrollees = $bit_ict_male_enrollees = $bit_ict_female_enrollees =  0;
if ($count_bit_ict_total_enrolles && $count_bit_ict_total_enrolles->num_rows > 0) {
    $countRow = $count_bit_ict_total_enrolles->fetch_assoc();
    $bit_ict_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bit_ict_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bit_ict_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bit_ict_total_enrolles->close();

//================================================= Bachelor of Secondary Education Major in English ==================================

$sql_bseme_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Secondary Education Major in English' AND sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_bseme_total_enrolles .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_bseme_total_enrolles = $conn->prepare($sql_bseme_total_enrolles);

$params = [];
$types = "";
if (!empty($selectedYear)) {
    $params[] = $selectedYear;
    $types .= "i";
}
$stmt_bseme_total_enrolles->bind_param($types, ...$params);

$stmt_bseme_total_enrolles->execute();
$count_bseme_total_enrolles = $stmt_bseme_total_enrolles->get_result();

// Fetch result
$bseme_total_enrollees = $bseme_male_enrollees = $bseme_female_enrollees =  0;
if ($count_bseme_total_enrolles && $count_bseme_total_enrolles->num_rows > 0) {
    $countRow = $count_bseme_total_enrolles->fetch_assoc();
    $bseme_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bseme_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bseme_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bseme_total_enrolles->close();

//================================================= Bachelor of Secondary Education Major in Mathematics ==================================

$sql_bsemm_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Secondary Education Major in Mathematics' AND sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_bsemm_total_enrolles .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_bsemm_total_enrolles = $conn->prepare($sql_bsemm_total_enrolles);

$params = [];
$types = "";
if (!empty($selectedYear)) {
    $params[] = $selectedYear;
    $types .= "i";
}
$stmt_bsemm_total_enrolles->bind_param($types, ...$params);

$stmt_bsemm_total_enrolles->execute();
$count_bsemm_total_enrolles = $stmt_bsemm_total_enrolles->get_result();

// Fetch result
$bsemm_total_enrollees = $bsemm_male_enrollees = $bsemm_female_enrollees =  0;
if ($count_bsemm_total_enrolles && $count_bsemm_total_enrolles->num_rows > 0) {
    $countRow = $count_bsemm_total_enrolles->fetch_assoc();
    $bsemm_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bsemm_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bsemm_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bsemm_total_enrolles->close();

//================================================= Bachelor of Secondary Education Major in Sciences ==================================

$sql_bsems_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Secondary Education Major in Sciences' AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_bsems_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_bsems_total_enrolles = $conn->prepare($sql_bsems_total_enrolles);
$stmt_bsems_total_enrolles->bind_param($types, ...$params);

$stmt_bsems_total_enrolles->execute();
$count_bsems_total_enrolles = $stmt_bsems_total_enrolles->get_result();

// Fetch result
$bsems_total_enrollees = $bsems_male_enrollees = $bsems_female_enrollees =  0;
if ($count_bsems_total_enrolles && $count_bsems_total_enrolles->num_rows > 0) {
    $countRow = $count_bsems_total_enrolles->fetch_assoc();
    $bsems_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bsems_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bsems_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bsems_total_enrolles->close();

//================================================= Bachelor of Science in Computer Science ==================================

$sql_bscs_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Science in Computer Science' AND sdg_ID = '5' AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_bscs_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_bscs_total_enrolles = $conn->prepare($sql_bscs_total_enrolles);
$stmt_bscs_total_enrolles->bind_param($types, ...$params);

$stmt_bscs_total_enrolles->execute();
$count_bscs_total_enrolles = $stmt_bscs_total_enrolles->get_result();

// Fetch result
$bscs_total_enrollees = $bscs_male_enrollees = $bscs_female_enrollees =  0;
if ($count_bscs_total_enrolles && $count_bscs_total_enrolles->num_rows > 0) {
    $countRow = $count_bscs_total_enrolles->fetch_assoc();
    $bscs_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bscs_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bscs_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bscs_total_enrolles->close();

//================================================= Bachelor of Science in Information Technology ==================================

$sql_bsit_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, SUM(total_male_enrollees) AS total_male_enrollees,
SUM(total_female_enrollees) AS total_female_enrollees
FROM tb_number_enrollees WHERE program = 'Bachelor of Science in Information Technology' AND sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_bsit_total_enrolles .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_bsit_total_enrolles = $conn->prepare($sql_bsit_total_enrolles);

$params = [];
$types = "";
if (!empty($selectedYear)) {
    $params[] = $selectedYear;
    $types .= "i";
}
$stmt_bsit_total_enrolles->bind_param($types, ...$params);

$stmt_bsit_total_enrolles->execute();
$count_bsit_total_enrolles = $stmt_bsit_total_enrolles->get_result();

// Fetch result
$bsit_total_enrollees = $bsit_male_enrollees = $bsit_female_enrollees =  0;
if ($count_bsit_total_enrolles && $count_bsit_total_enrolles->num_rows > 0) {
    $countRow = $count_bsit_total_enrolles->fetch_assoc();
    $bsit_total_enrollees = $countRow['total_enrollees'] ?? 0;
    $bsit_male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $bsit_female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_bsit_total_enrolles->close();


//================================================= total enrollees male and female ==================================

$sql_total_enrolles = "SELECT SUM(total_enrollees) AS total_enrollees, 
SUM(total_female_enrollees) AS total_female_enrollees,
SUM(total_male_enrollees) AS total_male_enrollees
FROM tb_number_enrollees WHERE $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_total_enrolles .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare and execute query
$stmt_total_enrolles = $conn->prepare($sql_total_enrolles);
$stmt_total_enrolles->bind_param($types, ...$params);

$stmt_total_enrolles->execute();
$count_total_enrolles = $stmt_total_enrolles->get_result();

// Fetch result
$total_enrollees = $male_enrollees = $female_enrollees =  0;
if ($count_total_enrolles && $count_total_enrolles->num_rows > 0) {
    $countRow = $count_total_enrolles->fetch_assoc();
    $total_enrollees = $countRow['total_enrollees'] ?? 0;
    $male_enrollees = $countRow['total_male_enrollees'] ?? 0;
    $female_enrollees = $countRow['total_female_enrollees'] ?? 0;
}

$stmt_total_enrolles->close();

//================================================== percent of female admmited student ======================================

$percent_fem_admitted_stud = ($total_enrollees > 0) 
    ? round(($female_enrollees / $total_enrollees) * 100, 2) : 0;

//================================================== percent of female admmited student ======================================

$percent_male_admitted_stud = ($total_enrollees > 0) 
    ? round(($male_enrollees / $total_enrollees) * 100, 2) : 0;


//====================================== 5.3.2 Tracking access measures for employees =====================  

$sql_tracking_measures_emp = "
SELECT 
    SUM(total_job_applicants) AS total_job_applicants,
    SUM(male_applicants) AS male_applicants,
    SUM(female_applicants) AS female_applicants,
    AVG(percent_female_applicants) AS percent_female_applicants,
    AVG(percent_male_applicants) AS percent_male_applicants,
    SUM(total_newly_hired_emp) AS total_newly_hired_emp,
    SUM(new_hired_male) AS new_hired_male,
    SUM(new_hired_female) AS new_hired_female,
    AVG(percent_female_hired) AS percent_female_hired,
    AVG(percent_male_hired) AS percent_male_hired
FROM tb_tracking_measures_emp WHERE sdg_ID = '5' AND $campusCondition
";

    $params = [];
    $types = "";
    
    if (!empty($selectedYear)) {
        $sql_tracking_measures_emp .= " AND created_year = ?";
        $params[] = $selectedYear;
        $types .= "i";
    }
    
    $stmt_tracking_measures_emp = $conn->prepare($sql_tracking_measures_emp);
    if (!empty($params)) {
        $stmt_tracking_measures_emp->bind_param($types, ...$params);
    }
    $stmt_tracking_measures_emp->execute();
    $result_tracking_measures_emp = $stmt_tracking_measures_emp->get_result();

    $total_job_applicants = $male_applicants =  $female_applicants = $percent_female_applicants =
    $percent_male_applicants = $total_newly_hired_emp = $new_hired_male = $new_hired_female = 
    $percent_female_hired = $percent_male_hired = 0;

    if ($result_tracking_measures_emp && $result_tracking_measures_emp->num_rows > 0) {
        $countRow = $result_tracking_measures_emp->fetch_assoc();
        $total_job_applicants = $countRow['total_job_applicants'] ?? 0;
        $male_applicants = $countRow['male_applicants'] ?? 0;
        $female_applicants = $countRow['female_applicants'] ?? 0;
        $percent_female_applicants = $countRow['percent_female_applicants'] ?? 0;
        $percent_male_applicants = $countRow['percent_male_applicants'] ?? 0;
        $total_newly_hired_emp = $countRow['total_newly_hired_emp'] ?? 0;
        $new_hired_male = $countRow['new_hired_male'] ?? 0;
        $new_hired_female = $countRow['new_hired_female'] ?? 0;
        $percent_female_hired = $countRow['percent_female_hired'] ?? 0;
        $percent_male_hired = $countRow['percent_male_hired'] ?? 0;

    }
    $stmt_tracking_measures_emp->close();
    
//====================================== 5.3.3 Policy for women applications and entry  =====================

$sql_sdg5_ppa1 = "SELECT SUM(total_women_entry_policy) AS total_women_entry_policy,
SUM(total_ppa_accordance_policy) AS total_ppa_accordance_policy,
SUM(total_points) AS ppa1_points
FROM tb_accordance_policy_women_entry
WHERE sdg_ID = 5 AND $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa1 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg5_ppa1 = $conn->prepare($sql_sdg5_ppa1);
if (!empty($params)) {
    $stmt_sdg5_ppa1->bind_param($types, ...$params);
}
$stmt_sdg5_ppa1->execute();

$count_sdg5_ppa1  = $stmt_sdg5_ppa1->get_result();

$total_total_women_entry_policy = $ppa1_points = 0;
if ($count_sdg5_ppa1 && $count_sdg5_ppa1->num_rows > 0) {
$countRow  = $count_sdg5_ppa1->fetch_assoc();
$total_total_women_entry_policy = $countRow['total_women_entry_policy'] ?? 0;
$total_ppa_accordance_policy = $countRow['total_ppa_accordance_policy'] ?? 0;
$ppa1_points = $countRow['ppa1_points'] ?? 0;

}
$stmt_sdg5_ppa1->close();


$sql_sdg5_ppa1_details = "
SELECT id, title, short_description, total_cost, fund_source
FROM tb_accordance_ppas WHERE sdg_ID = 5 AND $campusCondition
";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa1_details .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg5_ppa1_details = $conn->prepare($sql_sdg5_ppa1_details);
if (!empty($params)) {
    $stmt_sdg5_ppa1_details->bind_param($types, ...$params);
}
$stmt_sdg5_ppa1_details->execute();
$sdg5_ppa1_details_result = $stmt_sdg5_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa1_details = [];
if ($sdg5_ppa1_details_result && $sdg5_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa1_details_result->fetch_assoc()) {
        $sdg5_ppa1_details[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa1_details->close();


//====================================== 5.3.4 Women's access schemes (Internal/External)  =====================

$sql_womens_access_schemes = "SELECT 
    AVG(percent_scholar_female) AS percent_scholar_female,
    AVG(percent_scholar_male) AS percent_scholar_male,
    AVG(percent_private_female) AS percent_private_female,
    AVG(percent_govern_female) AS percent_govern_female,
    AVG(percent_priv_gov_female) AS percent_priv_gov_female,
    AVG(percent_rec_other_female) AS percent_rec_other_female
FROM tb_womens_access_schemes WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_womens_access_schemes .= " AND created_year = ?";
}

$stmt_womens_access_schemes = $conn->prepare($sql_womens_access_schemes);

if (!empty($selectedYear)) {
    $stmt_womens_access_schemes->bind_param("i", $selectedYear);
}

$stmt_womens_access_schemes->execute();
$result_womens_access_schemes = $stmt_womens_access_schemes->get_result();

$percent_scholar_female = $percent_scholar_male = $percent_private_female = 0;
$percent_govern_female = $percent_priv_gov_female = $percent_rec_other_female = 0;

if ($result_womens_access_schemes && $row = $result_womens_access_schemes->fetch_assoc()) {
    $percent_scholar_female = $row['percent_scholar_female'] ?? 0;
    $percent_scholar_male = $row['percent_scholar_male'] ?? 0;
    $percent_private_female = $row['percent_private_female'] ?? 0;
    $percent_govern_female = $row['percent_govern_female'] ?? 0;
    $percent_priv_gov_female = $row['percent_priv_gov_female'] ?? 0;
    $percent_rec_other_female = $row['percent_rec_other_female'] ?? 0;
}

$stmt_womens_access_schemes->close();


    
//========================================= other provision =========================================

$sql_sdg5_ppa2 = "SELECT SUM(total_ppas_exclusive_women) AS total_ppas_exclusive_women,
SUM(number_internal_ppa) AS number_internal_ppa, SUM(total_points) AS ppa2_points,
number_external_ppa AS number_external_ppa
FROM tb_women_access_scheme
WHERE sdg_ID = 5 AND $campusCondition";

$params = [];
$types = "";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa2 .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

$stmt_sdg5_ppa2 = $conn->prepare($sql_sdg5_ppa2);
if (!empty($params)) {
    $stmt_sdg5_ppa2->bind_param($types, ...$params);
}
$stmt_sdg5_ppa2->execute();

$count_sdg5_ppa2  = $stmt_sdg5_ppa2->get_result();

$totals_exclusive_women = $number_external_ppa = $ppa2_points =  0;
if ($count_sdg5_ppa2 && $count_sdg5_ppa2->num_rows > 0) {
$countRow  = $count_sdg5_ppa2->fetch_assoc();
$totals_exclusive_women = $countRow['total_ppas_exclusive_women'] ?? 0;
$ppa2_points = $countRow['ppa2_points'] ?? 0;
$number_internal_ppa = $countRow['number_internal_ppa'] ?? 0;
$number_external_ppa = $countRow['number_external_ppa'] ?? 0;
}
$stmt_sdg5_ppa2->close();


$sql_sdg5_ppa2_details = "
SELECT id, title, short_description, total_cost, fund_source
FROM tb_women_access_scheme_ppa WHERE sdg_ID = 5 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa2_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa2_details = $conn->prepare($sql_sdg5_ppa2_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa2_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa2_details->execute();
$sdg5_ppa2_details_result = $stmt_sdg5_ppa2_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa2_details = [];
if ($sdg5_ppa2_details_result && $sdg5_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa2_details_result->fetch_assoc()) {
        $sdg5_ppa2_details[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa2_details->close();



//========================================= 5.3.5 Women's application in underrepresented subjects =========================================

$sql_dominant_cources = "SELECT 
    SUM(CAST(male_dom_one AS UNSIGNED)) AS male_dom_one,
    GROUP_CONCAT(DISTINCT male_dom_one_program) AS male_dom_one_program,
    SUM(CAST(male_dom_two AS UNSIGNED)) AS male_dom_two,
    GROUP_CONCAT(DISTINCT male_dom_two_program) AS male_dom_two_program,
    SUM(CAST(male_dom_three AS UNSIGNED)) AS male_dom_three,
    GROUP_CONCAT(DISTINCT male_dom_three_program) AS male_dom_three_program,
    SUM(CAST(male_dom_four AS UNSIGNED)) AS male_dom_four,
    GROUP_CONCAT(DISTINCT male_dom_four_program) AS male_dom_four_program,
    SUM(CAST(male_dom_five AS UNSIGNED)) AS male_dom_five,
    GROUP_CONCAT(DISTINCT male_dom_five_program) AS male_dom_five_program,
    SUM(CAST(female_dom_one AS UNSIGNED)) AS female_dom_one,
    GROUP_CONCAT(DISTINCT female_dom_one_program) AS female_dom_one_program,
    SUM(CAST(female_dom_two AS UNSIGNED)) AS female_dom_two,
    GROUP_CONCAT(DISTINCT female_dom_two_program) AS female_dom_two_program,
    SUM(CAST(female_dom_three AS UNSIGNED)) AS female_dom_three,
    GROUP_CONCAT(DISTINCT female_dom_three_program) AS female_dom_three_program,
    SUM(CAST(female_dom_four AS UNSIGNED)) AS female_dom_four,
    GROUP_CONCAT(DISTINCT female_dom_four_program) AS female_dom_four_program,
    SUM(CAST(female_dom_five AS UNSIGNED)) AS female_dom_five,
    GROUP_CONCAT(DISTINCT female_dom_five_program) AS female_dom_five_program,
    SUM(CAST(male_least_one AS UNSIGNED)) AS male_least_one,
    GROUP_CONCAT(DISTINCT male_least_one_program) AS male_least_one_program,
    SUM(CAST(male_least_two AS UNSIGNED)) AS male_least_two,
    GROUP_CONCAT(DISTINCT male_least_two_program) AS male_least_two_program,
    SUM(CAST(male_least_three AS UNSIGNED)) AS male_least_three,
    GROUP_CONCAT(DISTINCT male_least_three_program) AS male_least_three_program,
    SUM(CAST(male_least_four AS UNSIGNED)) AS male_least_four,
    GROUP_CONCAT(DISTINCT male_least_four_program) AS male_least_four_program,
    SUM(CAST(male_least_five AS UNSIGNED)) AS male_least_five,
    GROUP_CONCAT(DISTINCT male_least_five_program) AS male_least_five_program,
    SUM(CAST(female_least_one AS UNSIGNED)) AS female_least_one,
    GROUP_CONCAT(DISTINCT female_least_one_program) AS female_least_one_program,
    SUM(CAST(female_least_two AS UNSIGNED)) AS female_least_two,
    GROUP_CONCAT(DISTINCT female_least_two_program) AS female_least_two_program,
    SUM(CAST(female_least_three AS UNSIGNED)) AS female_least_three,
    GROUP_CONCAT(DISTINCT female_least_three_program) AS female_least_three_program,
    SUM(CAST(female_least_four AS UNSIGNED)) AS female_least_four,
    GROUP_CONCAT(DISTINCT female_least_four_program) AS female_least_four_program,
    SUM(CAST(female_least_five AS UNSIGNED)) AS female_least_five,
    GROUP_CONCAT(DISTINCT female_least_five_program) AS female_least_five_program
FROM tb_dominant_cources WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_dominant_cources .= " AND created_year = ?";
}

$stmt_dominant_cources = $conn->prepare($sql_dominant_cources);

if (!empty($selectedYear)) {
    $stmt_dominant_cources->bind_param("i", $selectedYear);
}

$stmt_dominant_cources->execute();
$result_dominant_cources = $stmt_dominant_cources->get_result();

$male_dom_one = $male_dom_one_program = $male_dom_two = $male_dom_two_program = $male_dom_three = $male_dom_three_program = $male_dom_four = 
$male_dom_four_program = $male_dom_five = $male_dom_five_program =
$female_dom_one = $female_dom_one_program = $female_dom_two = $female_dom_two_program = $female_dom_three = $female_dom_three_program = $female_dom_four = $female_dom_four_program = $female_dom_five = $female_dom_five_program =
$male_least_one = $male_least_two = $male_least_three = $male_least_four = $male_least_five =
$female_least_one = $female_least_two = $female_least_three = $female_least_four = $female_least_five = 
$male_least_one_program = $male_least_two_program = $male_least_three_program = $male_least_four_program = $male_least_five_program = 
$female_least_one_program = $female_least_two_program = $female_least_three_program = $female_least_four_program = $female_least_five_program = 0;

if ($result_dominant_cources && $row = $result_dominant_cources->fetch_assoc()) {
    
    $male_dom_one = $row['male_dom_one'] ?? 0;
    $male_dom_one_program = $row['male_dom_one_program'] ?? 0;
    $male_dom_two = $row['male_dom_two'] ?? 0;
    $male_dom_two_program = $row['male_dom_two_program'] ?? 0;
    $male_dom_three = $row['male_dom_three'] ?? 0;
    $male_dom_three_program = $row['male_dom_three_program'] ?? 0;
    $male_dom_four = $row['male_dom_four'] ?? 0;
    $male_dom_four_program = $row['male_dom_four_program'] ?? 0;
    $male_dom_five = $row['male_dom_five'] ?? 0;
    $male_dom_five_program = $row['male_dom_five_program'] ?? 0;

    $female_dom_one = $row['female_dom_one'] ?? 0;
    $female_dom_one_program = $row['female_dom_one_program'] ?? 0;
    $female_dom_two = $row['female_dom_two'] ?? 0;
    $female_dom_two_program = $row['female_dom_two_program'] ?? 0;
    $female_dom_three = $row['female_dom_three'] ?? 0;
    $female_dom_three_program = $row['female_dom_three_program'] ?? 0;
    $female_dom_four = $row['female_dom_four'] ?? 0;
    $female_dom_four_program = $row['female_dom_four_program'] ?? 0;
    $female_dom_five = $row['female_dom_five'] ?? 0;
    $female_dom_five_program = $row['female_dom_five_program'] ?? 0;

    $male_least_one = $row['male_least_one'] ?? 0;
    $male_least_one_program = $row['male_least_one_program'] ?? 0;
    $male_least_two = $row['male_least_two'] ?? 0;
    $male_least_two_program = $row['male_least_two_program'] ?? 0;
    $male_least_three = $row['male_least_three'] ?? 0;
    $male_least_three_program = $row['male_least_three_program'] ?? 0;
    $male_least_four = $row['male_least_four'] ?? 0;
    $male_least_four_program = $row['male_least_four_program'] ?? 0;
    $male_least_five = $row['male_least_five'] ?? 0;
    $male_least_five_program = $row['male_least_five_program'] ?? 0;

    $female_least_one = $row['female_least_one'] ?? 0;
    $female_least_one_program = $row['female_least_one_program'] ?? 0;
    $female_least_two = $row['female_least_two'] ?? 0;
    $female_least_two_program = $row['female_least_one_program'] ?? 0;
    $female_least_three = $row['female_least_three'] ?? 0;
    $female_least_three_program = $row['female_least_one_program'] ?? 0;
    $female_least_four = $row['female_least_four'] ?? 0;
    $female_least_four_program = $row['female_least_four_program'] ?? 0;
    $female_least_five = $row['female_least_five'] ?? 0;
    $female_least_five_program = $row['female_least_five_program'] ?? 0;
}

$stmt_dominant_cources->close();

// ... after $stmt_dominant_cources->close(); ...

$top5_male_courses = [
    ['college' => $male_dom_one_program, 'male_students' => $male_dom_one],
    ['college' => $male_dom_two_program, 'male_students' => $male_dom_two],
    ['college' => $male_dom_three_program, 'male_students' => $male_dom_three],
    ['college' => $male_dom_four_program, 'male_students' => $male_dom_four],
    ['college' => $male_dom_five_program, 'male_students' => $male_dom_five],
];

$top5_female_courses = [
    ['college' => $female_dom_one_program, 'female_students' => $female_dom_one],
    ['college' => $female_dom_two_program, 'female_students' => $female_dom_two],
    ['college' => $female_dom_three_program, 'female_students' => $female_dom_three],
    ['college' => $female_dom_four_program, 'female_students' => $female_dom_four],
    ['college' => $female_dom_five_program, 'female_students' => $female_dom_five],
];

$least_male_courses = [
    ['college' => $male_least_one_program, 'male_students' => $male_least_one],
    ['college' => $male_least_two_program, 'male_students' => $male_least_two],
    ['college' => $male_least_three_program, 'male_students' => $male_least_three],
    ['college' => $male_least_four_program, 'male_students' => $male_least_four],
    ['college' => $male_least_five_program, 'male_students' => $male_least_five],
];

$least_female_courses = [
    ['college' => $female_least_one_program, 'female_students' => $female_least_one],
    ['college' => $female_least_two_program, 'female_students' => $female_least_two],
    ['college' => $female_least_three_program, 'female_students' => $female_least_three],
    ['college' => $female_least_four_program, 'female_students' => $female_least_four],
    ['college' => $female_least_five_program, 'female_students' => $female_least_five],
];

//========================== PPA content ============================

$sql_sdg5_ppa3 = "
SELECT SUM(total_ppa) AS sdg5_ppa3,
SUM(total_points) AS ppa3_points
FROM tb_women_app_under_subject_pts WHERE sdg_ID = 5 AND $campusCondition
";

if (! empty($selectedYear)) {
$sql_sdg5_ppa3 .= " AND created_year = ?";
}

$stmt_sdg5_ppa3 = $conn->prepare($sql_sdg5_ppa3);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa3->execute();

$count_sdg5_ppa3 = $stmt_sdg5_ppa3->get_result();

$sdg5_ppa3 = $ppa3_points =  0;

if ($count_sdg5_ppa3 && $count_sdg5_ppa3->num_rows > 0) {
$countRow  = $count_sdg5_ppa3->fetch_assoc();
$sdg5_ppa3 = $countRow['sdg5_ppa3'] ?? 0;
$ppa3_points = $countRow['ppa3_points'] ?? 0;

}

$stmt_sdg5_ppa3->close();

//===================================== ppa content =========================

$sql_sdg5_ppa3_details = "
SELECT id, ppa_title, ppa_desc, total_cost, fund_source
FROM tb_women_app_under_subject_ppa WHERE sdg_ID = 5 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa3_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa3_details = $conn->prepare($sql_sdg5_ppa3_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa3_details->execute();
$sdg5_ppa3_details_result = $stmt_sdg5_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa3_details = [];
if ($sdg5_ppa3_details_result && $sdg5_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa3_details_result->fetch_assoc()) {
        $sdg5_ppa3_details[] = [
            'id' => $row['id'],
            'title' => $row['ppa_title'],
            'description' => $row['ppa_desc'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa3_details->close();

// ... after $sdg5_ppa3_details is built ...
$total_ppas_women_underrep = is_array($sdg5_ppa3_details) ? count($sdg5_ppa3_details) : 0;
// ... existing code ...

//==================================================== Tracking Access Measures of Students and Employees points ================
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 30
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 10), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 30
        AND sdg_ID = 5 AND $campusCondition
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

//========================================= 5.4.1 Proportion of senior female academics =========================================    

$sql_senior_academics = "
SELECT SUM(male_employees) AS male_employees, SUM(female_employees) AS female_employees, SUM(total_employees) AS total_employees,
SUM(male_academic_staff) AS male_academic_staff, SUM(female_academic_staff) AS female_academic_staff, SUM(total_academic_staff) AS total_academic_staff,
SUM(male_senior_academic_staff) AS male_senior_academic_staff, SUM(female_senior_academic_staff) AS female_senior_academic_staff, 
SUM(total_senior_academic_staff) AS total_senior_academic_staff, AVG(percentage_women_employees) AS percentage_women_employees,
AVG(percentage_senior_academic_roles) AS percentage_senior_academic_roles, AVG(percentage_women_senior_academic_staff) AS percentage_women_senior_academic_staff	
FROM tb_proportion_senior_academics WHERE sdg_ID = '5' AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_senior_academics .= " AND created_year = ?";
    }

    $stmt_senior_academics = $conn->prepare($sql_senior_academics);
    if (! empty($selectedYear)) {
        $stmt_senior_academics->bind_param("i", $selectedYear);
    }
    $stmt_senior_academics->execute();
    $result_senior_academics = $stmt_senior_academics->get_result();

    $male_employees = $female_employees =  $total_employees = $male_academic_staff =
    $female_academic_staff = $total_academic_staff = $male_senior_academic_staff = $female_senior_academic_staff =  
    $total_senior_academic_staff = $percentage_women_employees = $percentage_senior_academic_roles = 
    $percentage_women_senior_academic_staff	 = 0;

    if ($result_senior_academics && $result_senior_academics->num_rows > 0) {
        $countRow = $result_senior_academics->fetch_assoc();
        $male_employees = $countRow['male_employees'] ?? 0;
        $female_employees = $countRow['female_employees'] ?? 0;
        $total_employees = $countRow['total_employees'] ?? 0;
        $male_academic_staff = $countRow['male_academic_staff'] ?? 0;
        $female_academic_staff = $countRow['female_academic_staff'] ?? 0;
        $total_academic_staff = $countRow['total_academic_staff'] ?? 0;
        $male_senior_academic_staff	 = $countRow['male_senior_academic_staff'] ?? 0;
        $female_senior_academic_staff = $countRow['female_senior_academic_staff'] ?? 0;
        $total_senior_academic_staff = $countRow['total_senior_academic_staff'] ?? 0;
        $percentage_women_employees = $countRow['percentage_women_employees'] ?? 0;
        $percentage_senior_academic_roles = $countRow['percentage_senior_academic_roles'] ?? 0;
        $percentage_women_senior_academic_staff	 = $countRow['percentage_women_senior_academic_staff'] ?? 0;
      

    }
    $stmt_senior_academics->close();

// ... after $stmt_senior_academics->close(); ...
$total_male_employees = $male_employees;
$total_female_employees = $female_employees;
$total_employees = $total_employees;
$total_male_academic_staff = $male_academic_staff;
$total_female_academic_staff = $female_academic_staff;
$total_academic_staff = $total_academic_staff;
$total_male_senior_academic = $male_senior_academic_staff;
$total_female_senior_academic = $female_senior_academic_staff;
$total_senior_academic = $total_senior_academic_staff;
$percent_women_total_employees = $percentage_women_employees;
$percent_academic_staff_senior = $percentage_senior_academic_roles;
$percent_senior_academic_women = $percentage_women_senior_academic_staff;
// ... existing code ...

//========================================= 5.5.1 Proportion of female graduates ========================================= 

$sql_proportion_female_grads = "
SELECT SUM(total_graduates) AS total_graduates, SUM(total_grads_male) AS total_grads_male, SUM(total_grads_female) AS total_grads_female,
AVG(percentage_male_grads) AS percentage_male_grads, AVG(percentage_female_grads) AS percentage_female_grads
FROM tb_proportion_female_grads WHERE sdg_ID = '5' AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_proportion_female_grads .= " AND created_year = ?";
    }

    $stmt_proportion_female_grads = $conn->prepare($sql_proportion_female_grads);
    if (! empty($selectedYear)) {
        $stmt_proportion_female_grads->bind_param("i", $selectedYear);
    }
    $stmt_proportion_female_grads->execute();
    $result_proportion_female_grads = $stmt_proportion_female_grads->get_result();

    $total_graduates = $total_grads_male =  $total_grads_female = $percentage_male_grads =
    $percentage_female_grads = 0;

    if ($result_proportion_female_grads && $result_proportion_female_grads->num_rows > 0) {
        $countRow = $result_proportion_female_grads->fetch_assoc();
        $total_graduates = $countRow['total_graduates'] ?? 0;
        $total_grads_male = $countRow['total_grads_male'] ?? 0;
        $total_grads_female = $countRow['total_grads_female'] ?? 0;
        $percentage_male_grads = $countRow['percentage_male_grads'] ?? 0;
        $percentage_female_grads = $countRow['percentage_female_grads'] ?? 0;


    }
    $stmt_proportion_female_grads->close();

$difference = 0;

if ($percentage_female_grads == $percentage_male_grads) {

} else {
    $higher = ($percentage_female_grads > $percentage_male_grads) ? $percentage_female_grads : $percentage_male_grads;
    $lower = ($percentage_female_grads < $percentage_male_grads) ? $percentage_female_grads : $percentage_male_grads;
    $higherGender = ($higher == $percentage_female_grads) ? "Female" : "Male";
    $lowerGender = ($lower == $percentage_female_grads) ? "Female" : "Male";

    $difference = (($higher - $lower) / $higher) * 100;
    
$difference = round($difference, 2);

}

//========================================= 5.5.2 Proportion of applicants for graduation to total number of graduates =========================================

$sql_applicants_grads = "
SELECT SUM(total_points) AS applicants_points, SUM(total_applicants) AS total_applicants, SUM(total_male) AS total_male, SUM(total_female) AS total_female,
AVG(percentage_grads_graduate) AS percentage_grads_graduate, AVG(percentage_female_graduate) AS percentage_female_graduate,
AVG(percentage_male_graduate) AS percentage_male_graduate
FROM tb_proportion_applicants_grads WHERE sdg_ID = '5' AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_applicants_grads .= " AND created_year = ?";
    }

    $stmt_applicants_grads = $conn->prepare($sql_applicants_grads);
    if (! empty($selectedYear)) {
        $stmt_applicants_grads->bind_param("i", $selectedYear);
    }
    $stmt_applicants_grads->execute();
    $result_applicants_grads = $stmt_applicants_grads->get_result();

    $total_applicants = $total_male =  $total_female = $percentage_grads_graduate =
    $percentage_female_graduate = $percentage_male_graduate = $applicants_points = 0;

    if ($result_applicants_grads && $result_applicants_grads->num_rows > 0) {
        $countRow = $result_applicants_grads->fetch_assoc();
        $applicants_points = $countRow['applicants_points'] ?? 0;
        $total_applicants = $countRow['total_applicants'] ?? 0;
        $total_male = $countRow['total_male'] ?? 0;
        $total_female = $countRow['total_female'] ?? 0;
        $percentage_grads_graduate = $countRow['percentage_grads_graduate'] ?? 0;
        $percentage_female_graduate = $countRow['percentage_female_graduate'] ?? 0;
        $percentage_male_graduate = $countRow['percentage_male_graduate'] ?? 0;

    }
    $stmt_applicants_grads->close();
    
//============================================== 5.5.3 Number of graduates by broad subject areas ========================================

$sql_grad_subj_area = "
SELECT SUM(male_stem) AS male_stem, SUM(female_stem) AS female_stem, SUM(total_stem) AS total_stem,
SUM(male_med) AS male_med, SUM(female_med) AS female_med, SUM(total_med) AS total_med, SUM(male_arts) AS male_arts,
SUM(female_arts) AS female_arts, SUM(total_arts) AS total_arts
FROM tb_grad_subj_area WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_grad_subj_area .= " AND created_year = ?";
    }

    $stmt_grad_subj_area = $conn->prepare($sql_grad_subj_area);
    if (! empty($selectedYear)) {
        $stmt_grad_subj_area->bind_param("i", $selectedYear);
    }
    $stmt_grad_subj_area->execute();
    $result_grad_subj_area = $stmt_grad_subj_area->get_result();

    $male_stem = $female_stem =  $total_stem = $male_med =
    $female_med = $total_med = $male_arts = $female_arts = $total_arts = 0;

    if ($result_grad_subj_area && $result_grad_subj_area->num_rows > 0) {
        $countRow = $result_grad_subj_area->fetch_assoc();
        $male_stem = $countRow['male_stem'] ?? 0;
        $female_stem = $countRow['female_stem'] ?? 0;
        $total_stem = $countRow['total_stem'] ?? 0;
        $male_med = $countRow['male_med'] ?? 0;
        $female_med = $countRow['female_med'] ?? 0;
        $total_med = $countRow['total_med'] ?? 0;
        $male_arts = $countRow['male_arts'] ?? 0;
        $female_arts = $countRow['female_arts'] ?? 0;
        $total_arts = $countRow['total_arts'] ?? 0;


    }
    $stmt_grad_subj_area->close();
    
//============================================== 5.5.4 Proportion of female graduates by broad subject areas ========================================

$sql_female_grad = "
SELECT AVG(fem_stem) AS fem_stem, AVG(fem_meds) AS fem_meds, AVG(fem_arts) AS fem_arts
FROM tb_female_grad WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_female_grad .= " AND created_year = ?";
    }

    $stmt_female_grad = $conn->prepare($sql_female_grad);
    if (! empty($selectedYear)) {
        $stmt_female_grad->bind_param("i", $selectedYear);
    }
    $stmt_female_grad->execute();
    $result_female_grad = $stmt_female_grad->get_result();

    $fem_stem = $fem_meds =  $fem_arts = 0;

    if ($result_female_grad && $result_female_grad->num_rows > 0) {
        $countRow = $result_female_grad->fetch_assoc();
        $fem_stem = $countRow['fem_stem'] ?? 0;
        $fem_meds = $countRow['fem_meds'] ?? 0;
        $fem_arts = $countRow['fem_arts'] ?? 0;


    }
    $stmt_female_grad->close();
    
//============================= 5.4 Points (Senior Female Academics) =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 31
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 10), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 31
        AND sdg_ID = 5 AND $campusCondition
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

//============================= 5.5 Points =============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fifth_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS fifth_points
        FROM tb_indicator_points WHERE indicator_ID  = 32
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_fifth_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 10), 0) AS fifth_points
        FROM tb_indicator_points WHERE indicator_ID  = 32
        AND sdg_ID = 5 AND $campusCondition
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


//==============================================  5.6.1 Policy of non-discrimination against women ========================================    
    
$sql_sdg5_ppa4 = "SELECT SUM(total_non_discrimination_women) AS total_non_discrimination_women,
SUM(total_ppas) AS total_ppas
FROM tb_policy_non_dis_women
WHERE sdg_ID = 5 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg5_ppa4 .= " AND created_year = ?";
}

$stmt_sdg5_ppa4 = $conn->prepare($sql_sdg5_ppa4);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa4->execute();

$count_sdg5_ppa4  = $stmt_sdg5_ppa4->get_result();

$total_total_non_discrimination_women = $total_ppas = 0;
if ($count_sdg5_ppa4 && $count_sdg5_ppa4->num_rows > 0) {
$countRow  = $count_sdg5_ppa4->fetch_assoc();
$total_total_non_discrimination_women = $countRow['total_non_discrimination_women'] ?? 0;
$total_ppas = $countRow['total_ppas'] ?? 0;
}
$stmt_sdg5_ppa4->close();


$sql_sdg5_ppa4_details = "
SELECT content_id, title, short_description, total_cost, fund_source
FROM tb_policy_non_dis_women_ppa WHERE sdg_ID = '5' AND $campusCondition 
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa4_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa4_details = $conn->prepare($sql_sdg5_ppa4_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa4_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa4_details->execute();
$sdg5_ppa4_details_result = $stmt_sdg5_ppa4_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa4_details = [];
if ($sdg5_ppa4_details_result && $sdg5_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa4_details_result->fetch_assoc()) {
        $sdg5_ppa4_details[] = [
            'id' => $row['content_id'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa4_details->close();

//=================================== Proportion of women receiving degrees points ==================

$fourth_points = 0;
$fourth_max_points = 10; // Set your maximum points limit

$fourth_points = $applicants_points;
$fourth_points = min($fourth_points, $fourth_max_points); // Apply the max limit
$fourth_points = round($fourth_points, 2); // Round to 2 decimal places

//==============================================  5.6.2 Non-discrimination policies for transgender ========================================  

$sql_sdg5_ppa5 = "SELECT SUM(total_transgender_policies) AS total_transgender_policies,
SUM(total_transgender_ppas) AS total_transgender_ppas
FROM tb_non_discrimination_policies_transgender
WHERE sdg_ID = 5 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg5_ppa5 .= " AND created_year = ?";
}

$stmt_sdg5_ppa5 = $conn->prepare($sql_sdg5_ppa5);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa5->execute();

$count_sdg5_ppa5  = $stmt_sdg5_ppa5->get_result();

$total_total_transgender_policies = $total_transgender_ppas = 0;
if ($count_sdg5_ppa5 && $count_sdg5_ppa5->num_rows > 0) {
$countRow  = $count_sdg5_ppa5->fetch_assoc();
$total_total_transgender_policies = $countRow['total_transgender_policies'] ?? 0;
$total_transgender_ppas = $countRow['total_transgender_ppas'] ?? 0;
}
$stmt_sdg5_ppa5->close();


$sql_sdg5_ppa5_details = "
SELECT trans_ppa_id, ppa_title, ppa_description, total_cost, fund_source
FROM tb_transgender_ppas WHERE sdg_ID = '5' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa5_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa5_details = $conn->prepare($sql_sdg5_ppa5_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa5_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa5_details->execute();
$sdg5_ppa5_details_result = $stmt_sdg5_ppa5_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa5_details = [];
if ($sdg5_ppa5_details_result && $sdg5_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa5_details_result->fetch_assoc()) {
        $sdg5_ppa5_details[] = [
            'id' => $row['trans_ppa_id'],
            'title' => $row['ppa_title'],
            'description' => $row['ppa_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa5_details->close();

//==============================================  5.6.3 Maternity and paternity policies  ======================================== 

$sql_sdg5_ppa6 = "SELECT SUM(total_maternity_paternity_policies) AS total_maternity_paternity_policies,
SUM(total_ppas_implemented) AS total_ppas_implemented
FROM tb_maternity_paternity_policies
WHERE sdg_ID = 5 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg5_ppa6 .= " AND created_year = ?";
}

$stmt_sdg5_ppa6 = $conn->prepare($sql_sdg5_ppa6);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa6->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa6->execute();

$count_sdg5_ppa6 = $stmt_sdg5_ppa6->get_result();

$total_total_maternity_paternity_policies = $total_ppas_implemented = 0;
if ($count_sdg5_ppa6 && $count_sdg5_ppa6->num_rows > 0) {
$countRow  = $count_sdg5_ppa6->fetch_assoc();
$total_total_maternity_paternity_policies = $countRow['total_maternity_paternity_policies'] ?? 0;
$total_ppas_implemented = $countRow['total_ppas_implemented'] ?? 0;
}
$stmt_sdg5_ppa6->close();


$sql_sdg5_ppa6_details = "
SELECT id, ppa_title, ppa_description, total_cost, fund_source
FROM tb_maternity_paternity_ppas WHERE sdg_ID = 5 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa6_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa6_details = $conn->prepare($sql_sdg5_ppa6_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa6_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa6_details->execute();
$sdg5_ppa6_details_result = $stmt_sdg5_ppa6_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa6_details = [];
if ($sdg5_ppa6_details_result && $sdg5_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa6_details_result->fetch_assoc()) {
        $sdg5_ppa6_details[] = [
            'id' => $row['id'],
            'title' => $row['ppa_title'],
            'description' => $row['ppa_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa6_details->close();

//============================================== 5.6.4 Leave privileges of employees ======================================== 

$sql_leave_statistics = "
SELECT SUM(total_paternity_leave) AS total_paternity_leave, SUM(total_amount_paternity_leave) AS total_amount_paternity_leave, SUM(total_maternity_leave) AS total_maternity_leave,
SUM(total_amount_maternity_leave) AS total_amount_maternity_leave, SUM(total_solo_parent_leave) AS total_solo_parent_leave, SUM(total_amount_solo_parent_leave) AS total_amount_solo_parent_leave,
SUM(total_ten_day_leave_vawc) AS total_ten_day_leave_vawc, SUM(total_amount_ten_day_leave_vawc) AS total_amount_ten_day_leave_vawc, SUM(total_special_leave) AS total_special_leave, 
SUM(total_amount_special_leave) AS total_amount_special_leave
FROM tb_leave_statistics WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_leave_statistics .= " AND created_year = ?";
    }

    $stmt_leave_statistics = $conn->prepare($sql_leave_statistics);
    if (! empty($selectedYear)) {
        $stmt_leave_statistics->bind_param("i", $selectedYear);
    }
    $stmt_leave_statistics->execute();
    $result_leave_statistics = $stmt_leave_statistics->get_result();

    $total_paternity_leave = $total_amount_paternity_leave =  $total_maternity_leave = $total_amount_maternity_leave =
    $total_solo_parent_leave = $total_amount_solo_parent_leave = $total_ten_day_leave_vawc = $total_amount_ten_day_leave_vawc = 
    $total_special_leave = $total_amount_special_leave = 0;

    if ($result_leave_statistics && $result_leave_statistics->num_rows > 0) {
        $countRow = $result_leave_statistics->fetch_assoc();
        $total_paternity_leave = $countRow['total_paternity_leave'] ?? 0;
        $total_amount_paternity_leave = $countRow['total_amount_paternity_leave'] ?? 0;
        $total_maternity_leave = $countRow['total_maternity_leave'] ?? 0;
        $total_amount_maternity_leave = $countRow['total_amount_maternity_leave'] ?? 0;
        $total_solo_parent_leave = $countRow['total_solo_parent_leave'] ?? 0;
        $total_amount_solo_parent_leave = $countRow['total_amount_solo_parent_leave'] ?? 0;
        $total_ten_day_leave_vawc = $countRow['total_ten_day_leave_vawc'] ?? 0;
        $total_amount_ten_day_leave_vawc = $countRow['total_amount_ten_day_leave_vawc'] ?? 0;
        $total_special_leave = $countRow['total_special_leave'] ?? 0;
        $total_amount_special_leave = $countRow['total_amount_special_leave'] ?? 0;

    }
    $stmt_leave_statistics->close();
    
//================================================== 5.6.5 Solo parent =================================  

$sql_solo_parent = "SELECT 
    SUM(solo_parent_emp) AS solo_parent_emp,
    SUM(solo_parent_emp_male) AS solo_parent_emp_male,
    SUM(solo_parent_emp_female) AS solo_parent_emp_female,
    SUM(solo_emp_id) AS solo_emp_id,
    SUM(solo_emp_id_male) AS solo_emp_id_male,
    SUM(solo_emp_id_female) AS solo_emp_id_female,
    SUM(solo_parent_stud) AS solo_parent_stud,
    SUM(solo_parent_stud_male) AS solo_parent_stud_male,
    SUM(solo_parent_stud_female) AS solo_parent_stud_female,
    SUM(solo_stud_id) AS solo_stud_id,
    SUM(solo_stud_id_male) AS solo_stud_id_male,
    SUM(solo_stud_id_female) AS solo_stud_id_female,
    SUM(child_solo_emp) AS child_solo_emp,
    SUM(child_solo_stud) AS child_solo_stud
FROM tb_solo_parent WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_solo_parent .= " AND created_year = ?";
}

$stmt_solo_parent = $conn->prepare($sql_solo_parent);

if (!empty($selectedYear)) {
    $stmt_solo_parent->bind_param("i", $selectedYear);
}

$stmt_solo_parent->execute();
$result_solo_parent = $stmt_solo_parent->get_result();

$solo_parent_emp_male = $solo_parent_emp_female = $solo_parent_emp = 0;
$solo_emp_id_male = $solo_emp_id_female = $solo_emp_id = 0;
$solo_parent_stud_male = $solo_parent_stud_female = $solo_parent_stud = 0;
$solo_stud_id_male = $solo_stud_id_female = $solo_stud_id = 0;
$child_solo_emp = $child_solo_stud = 0;

if ($result_solo_parent && $row = $result_solo_parent->fetch_assoc()) {
    $solo_parent_emp_male = $row['solo_parent_emp_male'] ?? 0;
    $solo_parent_emp_female = $row['solo_parent_emp_female'] ?? 0;
    $solo_parent_emp = $row['solo_parent_emp'] ?? 0;
    $solo_emp_id_male = $row['solo_emp_id_male'] ?? 0;
    $solo_emp_id_female = $row['solo_emp_id_female'] ?? 0;
    $solo_emp_id = $row['solo_emp_id'] ?? 0;
    $solo_parent_stud_male = $row['solo_parent_stud_male'] ?? 0;
    $solo_parent_stud_female = $row['solo_parent_stud_female'] ?? 0;
    $solo_parent_stud = $row['solo_parent_stud'] ?? 0;
    $solo_stud_id_male = $row['solo_stud_id_male'] ?? 0;
    $solo_stud_id_female = $row['solo_stud_id_female'] ?? 0;
    $solo_stud_id = $row['solo_stud_id'] ?? 0;
    $child_solo_emp = $row['child_solo_emp'] ?? 0;
    $child_solo_stud = $row['child_solo_stud'] ?? 0;
}

$stmt_solo_parent->close();


//======================================== 5.6.6 Childcare facilities for students ============================

$sql_childcare_facility = "
SELECT 
    SUM(total_studs_childcare_facility) AS total_studs_childcare_facility,
    CASE 
        WHEN (SUM(CASE WHEN compensated = 'Paid' THEN 1 ELSE 0 END) = 0 
              AND SUM(CASE WHEN compensated = 'Free' THEN 1 ELSE 0 END) = 0) THEN 'N/A'
        WHEN SUM(CASE WHEN compensated = 'Paid' THEN 1 ELSE 0 END) 
             >= SUM(CASE WHEN compensated = 'Free' THEN 1 ELSE 0 END) THEN 'Paid'
        ELSE 'Free'
    END AS compensated,
    SUM(total_amount_income) AS total_amount_income
FROM tb_childcare_facility_studs WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_childcare_facility .= " AND created_year = ?";
    }

    $stmt_childcare_facility = $conn->prepare($sql_childcare_facility);
    if (! empty($selectedYear)) {
        $stmt_childcare_facility->bind_param("i", $selectedYear);
    }
    $stmt_childcare_facility->execute();
    $result_childcare_facility = $stmt_childcare_facility->get_result();

    $total_studs_childcare_facility = 0;
    $compensated = 'N/A';
    $total_amount_income = 0;

    if ($result_childcare_facility && $result_childcare_facility->num_rows > 0) {
        $countRow = $result_childcare_facility->fetch_assoc();
        $total_studs_childcare_facility = $countRow['total_studs_childcare_facility'] ?? 0;
        $compensated = $countRow['compensated'] ?? 0;
        $total_amount_income = $countRow['total_amount_income'] ?? 0;


    }
    $stmt_childcare_facility->close();

//======================================== 5.6.7 Childcare facilities for staff and faculty  ============================

$sql_childcare_facility_staff = "
SELECT 
    SUM(total_staff_faculty_childcare_facility) AS total_staff_faculty_childcare_facility,
    CASE 
        WHEN (SUM(CASE WHEN compensated = 'Paid' THEN 1 ELSE 0 END) = 0 
              AND SUM(CASE WHEN compensated = 'Free' THEN 1 ELSE 0 END) = 0) THEN 'N/A'
        WHEN SUM(CASE WHEN compensated = 'Paid' THEN 1 ELSE 0 END) 
             >= SUM(CASE WHEN compensated = 'Free' THEN 1 ELSE 0 END) THEN 'Paid'
        ELSE 'Free'
    END AS emp_compensated,
    SUM(total_amount_income) AS emp_total_amount_income
FROM tb_childcare_facility_staff_faculty WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_childcare_facility_staff .= " AND created_year = ?";
    }

    $stmt_childcare_facility_staff = $conn->prepare($sql_childcare_facility_staff);
    if (! empty($selectedYear)) {
        $stmt_childcare_facility_staff->bind_param("i", $selectedYear);
    }
    $stmt_childcare_facility_staff->execute();
    $result_childcare_facility_staff = $stmt_childcare_facility_staff->get_result();

    $total_staff_faculty_childcare_facility_staff = 0;
    $emp_compensated = 'N/A';
    $emp_total_amount_income = 0;

    if ($result_childcare_facility_staff && $result_childcare_facility_staff->num_rows > 0) {
        $countRow = $result_childcare_facility_staff->fetch_assoc();
        $total_staff_faculty_childcare_facility_staff = $countRow['total_staff_faculty_childcare_facility'] ?? 0;
        $emp_compensated = $countRow['emp_compensated'] ?? 0;
        $emp_total_amount_income = $countRow['emp_total_amount_income'] ?? 0;


    }
    $stmt_childcare_facility_staff->close();
    
//======================================== 5.6.8 Women's mentoring schemes  ============================

//========================================= Mentoring schemes for students ==========================

$sql_sdg5_ppa7 = "SELECT SUM(mentor_scheme_count) AS mentor_scheme_count
FROM tb_women_mentor_scheme_count
WHERE sdg_ID = 5 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg5_ppa7 .= " AND created_year = ?";
}

$stmt_sdg5_ppa7 = $conn->prepare($sql_sdg5_ppa7);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa7->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa7->execute();

$count_sdg5_ppa7 = $stmt_sdg5_ppa7->get_result();

$total_mentor_scheme_count = 0;
if ($count_sdg5_ppa7 && $count_sdg5_ppa7->num_rows > 0) {
$countRow  = $count_sdg5_ppa7->fetch_assoc();
$total_mentor_scheme_count = $countRow['mentor_scheme_count'] ?? 0;

}
$stmt_sdg5_ppa7->close();

$sql_sdg5_ppa7_details = "
SELECT women_ppa_id, title_ppa, short_description, total_cost, fund_source
FROM tb_women_mentor_schemes_ppa WHERE sdg_ID = 5 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa7_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa7_details = $conn->prepare($sql_sdg5_ppa7_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa7_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa7_details->execute();
$sdg5_ppa7_details_result = $stmt_sdg5_ppa7_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa7_details = [];
if ($sdg5_ppa7_details_result && $sdg5_ppa7_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa7_details_result->fetch_assoc()) {
        $sdg5_ppa7_details[] = [
            'id' => $row['women_ppa_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa7_details->close();


$sql_women_mentor = "
SELECT 
    SUM(total_female_studs_participate) AS total_female_studs_participate, 
    AVG(percent_number_female_participate) AS percent_number_female_participate
FROM tb_women_mentor_schemes WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_women_mentor .= " AND created_year = ?";
    }

    $stmt_women_mentor = $conn->prepare($sql_women_mentor);
    if (! empty($selectedYear)) {
        $stmt_women_mentor->bind_param("i", $selectedYear);
    }
    $stmt_women_mentor->execute();
    $result_women_mentor = $stmt_women_mentor->get_result();

    $total_female_studs_participate = 0;
    $percent_number_female_participate = 0;

    if ($result_women_mentor && $result_women_mentor->num_rows > 0) {
        $countRow = $result_women_mentor->fetch_assoc();
        $total_female_studs_participate = $countRow['total_female_studs_participate'] ?? 0;
        $percent_number_female_participate = $countRow['percent_number_female_participate'] ?? 0;

    }
    $stmt_women_mentor->close();
    
//======================================= Mentoring schemes for employees ==========================

$sql_sdg5_ppa8 = "SELECT SUM(mentor_scheme_count) AS emp_mentor_scheme_count
FROM tb_women_mentor_scheme_emp_count
WHERE sdg_ID = 5 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg5_ppa8 .= " AND created_year = ?";
}

$stmt_sdg5_ppa8 = $conn->prepare($sql_sdg5_ppa8);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa8->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa8->execute();

$count_sdg5_ppa8 = $stmt_sdg5_ppa8->get_result();

$total_mentor_scheme_count = 0;
if ($count_sdg5_ppa8 && $count_sdg5_ppa8->num_rows > 0) {
$countRow  = $count_sdg5_ppa8->fetch_assoc();
$total_mentor_scheme_count = $countRow['emp_mentor_scheme_count'] ?? 0;

}
$stmt_sdg5_ppa8->close();

$sql_sdg5_ppa8_details = "
SELECT women_ppa_id, title_ppa, short_description, total_cost, fund_source
FROM tb_women_mentor_schemes_emp_ppa WHERE sdg_ID = 5 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa8_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa8_details = $conn->prepare($sql_sdg5_ppa8_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa8_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa8_details->execute();
$sdg5_ppa8_details_result = $stmt_sdg5_ppa8_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa8_details = [];
if ($sdg5_ppa8_details_result && $sdg5_ppa8_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa8_details_result->fetch_assoc()) {
        $sdg5_ppa8_details[] = [
            'id' => $row['women_ppa_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa8_details->close();


$sql_women_mentor_emp = "
SELECT 
    SUM(total_female_studs_participate) AS total_female_emp_participate, 
    AVG(percent_number_female_participate) AS percent_number_emp_female_participate
FROM tb_women_mentor_schemes_emp WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_women_mentor_emp .= " AND created_year = ?";
    }

    $stmt_women_mentor_emp = $conn->prepare($sql_women_mentor_emp);
    if (! empty($selectedYear)) {
        $stmt_women_mentor_emp->bind_param("i", $selectedYear);
    }
    $stmt_women_mentor_emp->execute();
    $result_women_mentor_emp = $stmt_women_mentor_emp->get_result();

    $total_emp_female_studs_participate = 0;
    $percent_emp_number_female_participate = 0;

    if ($result_women_mentor_emp && $result_women_mentor_emp->num_rows > 0) {
        $countRow = $result_women_mentor_emp->fetch_assoc();
        $total_emp_female_studs_participate = $countRow['total_female_emp_participate'] ?? 0;
        $percent_emp_number_female_participate = $countRow['percent_number_emp_female_participate'] ?? 0;

    }
    $stmt_women_mentor_emp->close();
    
//================================== 5.6.9 Policies protecting those reporting discrimination ========================   
    
$sql_sdg5_ppa9 = "SELECT SUM(total_policy_report) AS total_policy_report,
SUM(total_ppas_accordance) AS total_ppas_accordance
FROM tb_policies_report_discrimination
WHERE sdg_ID = 5 AND $campusCondition ";

if (! empty($selectedYear)) {
$sql_sdg5_ppa9 .= " AND created_year = ?";
}

$stmt_sdg5_ppa9 = $conn->prepare($sql_sdg5_ppa9);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa9->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa9->execute();

$count_sdg5_ppa9 = $stmt_sdg5_ppa9->get_result();

$total_total_policy_report = $total_ppas_accordance = 0;
if ($count_sdg5_ppa9 && $count_sdg5_ppa9->num_rows > 0) {
$countRow  = $count_sdg5_ppa9->fetch_assoc();
$total_total_policy_report = $countRow['total_policy_report'] ?? 0;
$total_ppas_accordance = $countRow['total_ppas_accordance'] ?? 0;

}
$stmt_sdg5_ppa9->close();

$sql_sdg5_ppa9_details = "
SELECT content_id, title_ppa, short_description, total_cost, fund_source
FROM tb_ppas_policies_report_discrimination WHERE sdg_ID = 5 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa9_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa9_details = $conn->prepare($sql_sdg5_ppa9_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa9_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa9_details->execute();
$sdg5_ppa9_details_result = $stmt_sdg5_ppa9_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa9_details = [];
if ($sdg5_ppa9_details_result && $sdg5_ppa9_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa9_details_result->fetch_assoc()) {
        $sdg5_ppa9_details[] = [
            'id' => $row['content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa9_details->close();

//================================== 5.6.10 Reports against discrimination ========================  

$sql_reports_discrimination = "
SELECT 
    SUM(total_filed_reports) AS total_filed_reports, 
    SUM(total_resolved_discrimination) AS total_resolved_discrimination, 
    AVG(percent_discrimination_resolved) AS percent_discrimination_resolved
FROM tb_reports_discrimination WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_reports_discrimination .= " AND created_year = ?";
    }

    $stmt_reports_discrimination = $conn->prepare($sql_reports_discrimination);
    if (! empty($selectedYear)) {
        $stmt_reports_discrimination->bind_param("i", $selectedYear);
    }
    $stmt_reports_discrimination->execute();
    $result_reports_discrimination = $stmt_reports_discrimination->get_result();

    $total_filed_reports = 0;
    $total_resolved_discrimination = 0;
    $percent_discrimination_resolved = 0;

    if ($result_reports_discrimination && $result_reports_discrimination->num_rows > 0) {
        $countRow = $result_reports_discrimination->fetch_assoc();
        $total_filed_reports = $countRow['total_filed_reports'] ?? 0;
        $total_resolved_discrimination = $countRow['total_resolved_discrimination'] ?? 0;
        $percent_discrimination_resolved = $countRow['percent_discrimination_resolved'] ?? 0;


    }
    // Derive percentage if not provided or zero
    if (($percent_discrimination_resolved == 0 || $percent_discrimination_resolved === null) && $total_filed_reports > 0) {
        $percent_discrimination_resolved = round(($total_resolved_discrimination / $total_filed_reports) * 100, 2);
    }

    $stmt_reports_discrimination->close();
    
//======================== Women's progress measures for students and employees points =========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_sixth_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS sixth_points
        FROM tb_indicator_points WHERE indicator_ID  = 33
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_sixth_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 10), 0) AS sixth_points
        FROM tb_indicator_points WHERE indicator_ID  = 33
        AND sdg_ID = 5 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_sixth_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_sixth_points = $conn->prepare($sql_sixth_points);

if (!empty($selectedYear)) {
    $stmt_sixth_points->bind_param("i", $selectedYear);
}

$stmt_sixth_points->execute();
$count_sixth_points = $stmt_sixth_points->get_result();

// Fetch result
$sixth_points = 0;
if ($count_sixth_points && $count_sixth_points->num_rows > 0) {
    $countRow = $count_sixth_points->fetch_assoc();
    $sixth_points = $countRow['sixth_points'] ?? 0;
}

$stmt_sixth_points->close();


//================================== 5.7.1 GAD Focal Point System   ======================== 

$sql_gad_fps = "
SELECT level_function_fat AS level_function_fat, SUM(total_points) AS raw_total_points
FROM tb_gad_fps WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_gad_fps .= " AND created_year = ?";
    }

    $stmt_gad_fps = $conn->prepare($sql_gad_fps);
    if (! empty($selectedYear)) {
        $stmt_gad_fps->bind_param("i", $selectedYear);
    }
    $stmt_gad_fps->execute();
    $result_gad_fps = $stmt_gad_fps->get_result();

    $level_function_fat = $raw_total_points = 0;

    if ($result_gad_fps && $result_gad_fps->num_rows > 0) {
        $countRow = $result_gad_fps->fetch_assoc();
        $level_function_fat = $countRow['level_function_fat'] ?? 0;
        $raw_total_points = $countRow['raw_total_points'] ?? 0;


    }
    $stmt_gad_fps->close();
    
//================================== 5.7.2 Committee on Decorum and Investigation CODI ======================== 
    
$sql_sdg5_ppa10 = "SELECT SUM(total_activities_campus_codi) AS total_activities_campus_codi,
SUM(total_points) AS ppa10_points
FROM tb_ppa_contents
WHERE sdg_ID = 5 AND subindicator_no = '5.7.2' AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg5_ppa10 .= " AND created_year = ?";
}

$stmt_sdg5_ppa10 = $conn->prepare($sql_sdg5_ppa10);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa10->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa10->execute();

$count_sdg5_ppa10 = $stmt_sdg5_ppa10->get_result();

$total_total_activities_campus_codi = $ppa10_points = 0;
if ($count_sdg5_ppa10 && $count_sdg5_ppa10->num_rows > 0) {
$countRow  = $count_sdg5_ppa10->fetch_assoc();
$total_total_activities_campus_codi = $countRow['total_activities_campus_codi'] ?? 0;
$ppa10_points = $countRow['ppa10_points'] ?? 0;


}
$stmt_sdg5_ppa10->close();

$sql_sdg5_ppa10_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details WHERE subindicator_no = '5.7.2' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa10_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa10_details = $conn->prepare($sql_sdg5_ppa10_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa10_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa10_details->execute();
$sdg5_ppa10_details_result = $stmt_sdg5_ppa10_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa10_details = [];
if ($sdg5_ppa10_details_result && $sdg5_ppa10_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa10_details_result->fetch_assoc()) {
        $sdg5_ppa10_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa10_details->close();

//================================== 5.7.3 Reports against sexual harassment ======================== 

$sql_sexual_harassment = "
SELECT 
    SUM(total_files_sa_cases) AS total_files_sa_cases, 
    SUM(total_resolved_sa_cases) AS total_resolved_sa_cases,
    AVG(percent_sa_cases_filed_resolved) AS percent_sa_cases_filed_resolved
FROM tb_reports_sexual_harassment WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_sexual_harassment .= " AND created_year = ?";
    }

    $stmt_sexual_harassment = $conn->prepare($sql_sexual_harassment);
    if (! empty($selectedYear)) {
        $stmt_sexual_harassment->bind_param("i", $selectedYear);
    }
    $stmt_sexual_harassment->execute();
    $result_sexual_harassment = $stmt_sexual_harassment->get_result();

    $total_files_sa_cases = 0;
    $total_resolved_sa_cases = 0;
    $percent_sa_cases_filed_resolved = 0;

    if ($result_sexual_harassment && $result_sexual_harassment->num_rows > 0) {
        $countRow = $result_sexual_harassment->fetch_assoc();
        $total_files_sa_cases = $countRow['total_files_sa_cases'] ?? 0;
        $total_resolved_sa_cases = $countRow['total_resolved_sa_cases'] ?? 0;
        $percent_sa_cases_filed_resolved = $countRow['percent_sa_cases_filed_resolved'] ?? 0;


    }
    if (($percent_sa_cases_filed_resolved == 0 || $percent_sa_cases_filed_resolved === null) && $total_files_sa_cases > 0) {
        $percent_sa_cases_filed_resolved = round(($total_resolved_sa_cases / $total_files_sa_cases) * 100, 2);
    }

    $stmt_sexual_harassment->close();
    
    
//================================== 5.7.4 VAW desk and officer ==================================

$sql_desk_officer = "
SELECT 
    GROUP_CONCAT(DISTINCT NULLIF(vawc_officer, '') SEPARATOR ', ') AS vawc_officer,
    SUM(total_points) AS desk_points
FROM tb_vawc_desk_officer WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_desk_officer .= " AND created_year = ?";
    }

    $stmt_desk_officer = $conn->prepare($sql_desk_officer);
    if (! empty($selectedYear)) {
        $stmt_desk_officer->bind_param("i", $selectedYear);
    }
    $stmt_desk_officer->execute();
    $result_desk_officer = $stmt_desk_officer->get_result();

    $vawc_officer = '';
    $desk_points = 0;

    if ($result_desk_officer && $result_desk_officer->num_rows > 0) {
        $countRow = $result_desk_officer->fetch_assoc();
        $vawc_officer = $countRow['vawc_officer'] ?? 0;
        $desk_points = $countRow['desk_points'] ?? 0;


    }
    $stmt_desk_officer->close();
    
//================================== 5.7.5 Reports on VAWC cases ==================================    

$sql_vawc_cases = "
SELECT 
    SUM(total_files_vawc_cases) AS total_files_vawc_cases, 
    SUM(total_resolved_vawc_cases) AS total_resolved_vawc_cases,
    AVG(percent_vawc_filed_resolve) AS percent_vawc_filed_resolve
FROM tb_reports_vawc_cases WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_vawc_cases .= " AND created_year = ?";
    }

    $stmt_vawc_cases = $conn->prepare($sql_vawc_cases);
    if (! empty($selectedYear)) {
        $stmt_vawc_cases->bind_param("i", $selectedYear);
    }
    $stmt_vawc_cases->execute();
    $result_vawc_cases = $stmt_vawc_cases->get_result();

    $total_files_vawc_cases = 0;
    $total_resolved_vawc_cases = 0;
    $percent_vawc_filed_resolve = 0;

    if ($result_vawc_cases && $result_vawc_cases->num_rows > 0) {
        $countRow = $result_vawc_cases->fetch_assoc();
        $total_files_vawc_cases = $countRow['total_files_vawc_cases'] ?? 0;
        $total_resolved_vawc_cases = $countRow['total_resolved_vawc_cases'] ?? 0;
        $percent_vawc_filed_resolve = $countRow['percent_vawc_filed_resolve'] ?? 0;

    }
    if (($percent_vawc_filed_resolve == 0 || $percent_vawc_filed_resolve === null) && $total_files_vawc_cases > 0) {
        $percent_vawc_filed_resolve = round(($total_resolved_vawc_cases / $total_files_vawc_cases) * 100, 2);
    }

    $stmt_vawc_cases->close();
    
//================== Functional GAD Mechanisms points =======================

//================================== 5.7.6.1 Students  ==================================     
$sql_stat_abuse_student = "SELECT 
    SUM(abuse_fam_stud) AS abuse_fam_stud,
    SUM(abuse_fam_stud_male) AS abuse_fam_stud_male,
    SUM(abuse_fam_stud_female) AS abuse_fam_stud_female,
    SUM(abuse_former_stud) AS abuse_former_stud,
    SUM(abuse_former_stud_male) AS abuse_former_stud_male,
    SUM(abuse_former_stud_female) AS abuse_former_stud_female,
    SUM(abuse_other_stud) AS abuse_other_stud,
    SUM(abuse_other_stud_male) AS abuse_other_stud_male,
    SUM(abuse_other_stud_female) AS abuse_other_stud_female,
    SUM(report_stud) AS report_stud,
    SUM(report_stud_male) AS report_stud_male,
    SUM(report_stud_female) AS report_stud_female,
    SUM(confide_stud) AS confide_stud,
    SUM(confide_stud_male) AS confide_stud_male,
    SUM(confide_stud_female) AS confide_stud_female,
    AVG(percent_fam_stud) AS percent_fam_stud,
    AVG(percent_former_stud) AS percent_former_stud,
    AVG(percent_other_stud) AS percent_other_stud
FROM tb_stat_abuse_student WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_stat_abuse_student .= " AND created_year = ?";
}

$stmt_stat_abuse_student = $conn->prepare($sql_stat_abuse_student);

if (!empty($selectedYear)) {
    $stmt_stat_abuse_student->bind_param("i", $selectedYear);
}

$stmt_stat_abuse_student->execute();
$result_stat_abuse_student = $stmt_stat_abuse_student->get_result();

$abuse_fam_stud_male = $abuse_fam_stud_female = $abuse_fam_stud = 0;
$abuse_former_stud_male = $abuse_former_stud_female = $abuse_former_stud = 0;
$abuse_other_stud_male = $abuse_other_stud_female = $abuse_other_stud = 0;
$report_stud_male = $report_stud_female = $report_stud = 0;
$confide_stud_male = $confide_stud_female = $confide_stud = 0;
$percent_fam_stud = $percent_former_stud = $percent_other_stud = 0;

if ($result_stat_abuse_student && $row = $result_stat_abuse_student->fetch_assoc()) {
    $abuse_fam_stud_male = $row['abuse_fam_stud_male'] ?? 0;
    $abuse_fam_stud_female = $row['abuse_fam_stud_female'] ?? 0;
    $abuse_fam_stud = $row['abuse_fam_stud'] ?? 0;
    $abuse_former_stud_male = $row['abuse_former_stud_male'] ?? 0;
    $abuse_former_stud_female = $row['abuse_former_stud_female'] ?? 0;
    $abuse_former_stud = $row['abuse_former_stud'] ?? 0;
    $abuse_other_stud_male = $row['abuse_other_stud_male'] ?? 0;
    $abuse_other_stud_female = $row['abuse_other_stud_female'] ?? 0;
    $abuse_other_stud = $row['abuse_other_stud'] ?? 0;
    $report_stud_male = $row['report_stud_male'] ?? 0;
    $report_stud_female = $row['report_stud_female'] ?? 0;
    $report_stud = $row['report_stud'] ?? 0;
    $confide_stud_male = $row['confide_stud_male'] ?? 0;
    $confide_stud_female = $row['confide_stud_female'] ?? 0;
    $confide_stud = $row['confide_stud'] ?? 0;
    $percent_fam_stud = $row['percent_fam_stud'] ?? 0;
    $percent_former_stud = $row['percent_former_stud'] ?? 0;
    $percent_other_stud = $row['percent_other_stud'] ?? 0;
}

$stmt_stat_abuse_student->close();

//================================== 5.7.6.1 Employees  ==================================

$sql_stat_abuse_employee = "SELECT 
    SUM(abuse_fam_emp) AS abuse_fam_emp,
    SUM(abuse_fam_emp_male) AS abuse_fam_emp_male,
    SUM(abuse_fam_emp_female) AS abuse_fam_emp_female,
    SUM(abuse_former_emp) AS abuse_former_emp,
    SUM(abuse_former_emp_male) AS abuse_former_emp_male,
    SUM(abuse_former_emp_female) AS abuse_former_emp_female,
    SUM(abuse_other_emp) AS abuse_other_emp,
    SUM(abuse_other_emp_male) AS abuse_other_emp_male,
    SUM(abuse_other_emp_female) AS abuse_other_emp_female,
    SUM(report_emp) AS report_emp,
    SUM(report_emp_male) AS report_emp_male,
    SUM(report_emp_female) AS report_emp_female,
    SUM(confide_emp) AS confide_emp,
    SUM(confide_emp_male) AS confide_emp_male,
    SUM(confide_emp_female) AS confide_emp_female,
    AVG(percent_fam_emp) AS percent_fam_emp,
    AVG(percent_former_emp) AS percent_former_emp,
    AVG(percent_other_emp) AS percent_other_emp
FROM tb_stat_abuse_employee WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_stat_abuse_employee .= " AND created_year = ?";
}

$stmt_stat_abuse_employee = $conn->prepare($sql_stat_abuse_employee);

if (!empty($selectedYear)) {
    $stmt_stat_abuse_employee->bind_param("i", $selectedYear);
}

$stmt_stat_abuse_employee->execute();
$result_stat_abuse_employee = $stmt_stat_abuse_employee->get_result();

$abuse_fam_emp_male = $abuse_fam_emp_female = $abuse_fam_emp = 0;
$abuse_former_emp_male = $abuse_former_emp_female = $abuse_former_emp = 0;
$abuse_other_emp_male = $abuse_other_emp_female = $abuse_other_emp = 0;
$report_emp_male = $report_emp_female = $report_emp = 0;
$confide_emp_male = $confide_emp_female = $confide_emp = 0;
$percent_fam_emp = $percent_former_emp = $percent_other_emp = 0;

if ($result_stat_abuse_employee && $row = $result_stat_abuse_employee->fetch_assoc()) {
    $abuse_fam_emp_male = $row['abuse_fam_emp_male'] ?? 0;
    $abuse_fam_emp_female = $row['abuse_fam_emp_female'] ?? 0;
    $abuse_fam_emp = $row['abuse_fam_emp'] ?? 0;
    $abuse_former_emp_male = $row['abuse_former_emp_male'] ?? 0;
    $abuse_former_emp_female = $row['abuse_former_emp_female'] ?? 0;
    $abuse_former_emp = $row['abuse_former_emp'] ?? 0;
    $abuse_other_emp_male = $row['abuse_other_emp_male'] ?? 0;
    $abuse_other_emp_female = $row['abuse_other_emp_female'] ?? 0;
    $abuse_other_emp = $row['abuse_other_emp'] ?? 0;
    $report_emp_male = $row['report_emp_male'] ?? 0;
    $report_emp_female = $row['report_emp_female'] ?? 0;
    $report_emp = $row['report_emp'] ?? 0;
    $confide_emp_male = $row['confide_emp_male'] ?? 0;
    $confide_emp_female = $row['confide_emp_female'] ?? 0;
    $confide_emp = $row['confide_emp'] ?? 0;
    $percent_fam_emp = $row['percent_fam_emp'] ?? 0;
    $percent_former_emp = $row['percent_former_emp'] ?? 0;
    $percent_other_emp = $row['percent_other_emp'] ?? 0;
}

$stmt_stat_abuse_employee->close();

//======================================= 5.7 Points ==================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_seventh_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS seventh_points
        FROM tb_indicator_points WHERE indicator_ID  = 34
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_seventh_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 10), 0) AS seventh_points
        FROM tb_indicator_points WHERE indicator_ID  = 34
        AND sdg_ID = 5 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_seventh_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_seventh_points = $conn->prepare($sql_seventh_points);

if (!empty($selectedYear)) {
    $stmt_seventh_points->bind_param("i", $selectedYear);
}

$stmt_seventh_points->execute();
$count_seventh_points = $stmt_seventh_points->get_result();

// Fetch result
$seventh_points = 0;
if ($count_seventh_points && $count_seventh_points->num_rows > 0) {
    $countRow = $count_seventh_points->fetch_assoc();
    $seventh_points = $countRow['seventh_points'] ?? 0;
}

$stmt_seventh_points->close();


//================================== 5.8.1 GAD Plan and Budget  ==================================     

$sql_gad_plan = "
SELECT 
    SUM(total_gaa) AS total_gaa, 
    AVG(percent_gaa) AS percent_gaa,
    SUM(total_gad) AS total_gad, 
    AVG(percent_gad) AS percent_gad
FROM tb_gad_plan WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_gad_plan .= " AND created_year = ?";
    }

    $stmt_gad_plan = $conn->prepare($sql_gad_plan);
    if (! empty($selectedYear)) {
        $stmt_gad_plan->bind_param("i", $selectedYear);
    }
    $stmt_gad_plan->execute();
    $result_gad_plan = $stmt_gad_plan->get_result();

    $total_gaa = 0;
    $percent_gaa = 0;
    $total_gad = 0;
    $percent_gad = 0;

    if ($result_gad_plan && $result_gad_plan->num_rows > 0) {
        $countRow = $result_gad_plan->fetch_assoc();
        $total_gaa = $countRow['total_gaa'] ?? 0;
        $percent_gaa = $countRow['percent_gaa'] ?? 0;
        $total_gad = $countRow['total_gad'] ?? 0;
        $percent_gad = $countRow['percent_gad'] ?? 0;

    }
    
    // Derive GAD percentage if not provided or zero
    if (($percent_gad == 0 || $percent_gad === null) && $total_gaa > 0) {
        $percent_gad = round(($total_gad / $total_gaa) * 100, 2);
    }
    
    $stmt_gad_plan->close();
    
//================================== 5.8.2 GAD Accomplishment Report ================================== 

$sql_gad_accomplishment = "
SELECT 
    SUM(total_points) AS gad_points, 
    SUM(total_gad_utilized) AS total_gad_utilized, 
    AVG(percentage_gaa_utilized) AS percentage_gaa_utilized
FROM tb_gad_accomplishment WHERE sdg_ID = 5 AND $campusCondition
";
    if (! empty($selectedYear)) {
        $sql_gad_accomplishment .= " AND created_year = ?";
    }

    $stmt_gad_accomplishment = $conn->prepare($sql_gad_accomplishment);
    if (! empty($selectedYear)) {
        $stmt_gad_accomplishment->bind_param("i", $selectedYear);
    }
    $stmt_gad_accomplishment->execute();
    $result_gad_accomplishment = $stmt_gad_accomplishment->get_result();

    $total_gad_utilized = 0;
    $percentage_gaa_utilized = 0;
    $gad_points = 0;

    if ($result_gad_accomplishment && $result_gad_accomplishment->num_rows > 0) {
        $countRow = $result_gad_accomplishment->fetch_assoc();
        $total_gad_utilized = $countRow['total_gad_utilized'] ?? 0;
        $percentage_gaa_utilized = $countRow['percentage_gaa_utilized'] ?? 0;
        $gad_points = $countRow['gad_points'] ?? 0;
    }
    
    // Derive GAA utilization percentage if not provided or zero
    if (($percentage_gaa_utilized == 0 || $percentage_gaa_utilized === null) && $total_gad_utilized > 0 && isset($total_gaa) && $total_gaa > 0) {
        $percentage_gaa_utilized = round(($total_gad_utilized / $total_gaa) * 100, 2);
    }
    
    $stmt_gad_accomplishment->close();
    
    
//======================= GAD Budget Allocation and Utilization points =========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_eighth_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS eighth_points
        FROM tb_indicator_points WHERE indicator_ID  = 35
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_eighth_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 10), 0) AS eighth_points
        FROM tb_indicator_points WHERE indicator_ID  = 35
        AND sdg_ID = 5 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_eighth_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_eighth_points = $conn->prepare($sql_eighth_points);

if (!empty($selectedYear)) {
    $stmt_eighth_points->bind_param("i", $selectedYear);
}

$stmt_eighth_points->execute();
$count_eighth_points = $stmt_eighth_points->get_result();

// Fetch result
$eighth_points = 0;
if ($count_eighth_points && $count_eighth_points->num_rows > 0) {
    $countRow = $count_eighth_points->fetch_assoc();
    $eighth_points = $countRow['eighth_points'] ?? 0;
}

$stmt_eighth_points->close();
    
//================================== 5.9.1 Capacity Development Sessions ==================================   
    
$sql_capacity_dev_session = "
SELECT 
    SUM(total_points) AS capacity_points, 
    SUM(total_capdev_sessions) AS total_capdev_sessions, 
    SUM(total_beneficiaries) AS total_beneficiaries
FROM tb_capacity_dev_session WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_capacity_dev_session .= " AND  created_year = ?";
    }

    $stmt_capacity_dev_session = $conn->prepare($sql_capacity_dev_session);
    if (! empty($selectedYear)) {
        $stmt_capacity_dev_session->bind_param("i", $selectedYear);
    }
    $stmt_capacity_dev_session->execute();
    $result_capacity_dev_session = $stmt_capacity_dev_session->get_result();

    $total_capdev_sessions = 0;
    $total_beneficiaries = 0;
    $capacity_points = 0;

    if ($result_capacity_dev_session && $result_capacity_dev_session->num_rows > 0) {
        $countRow = $result_capacity_dev_session->fetch_assoc();
        $total_capdev_sessions = $countRow['total_capdev_sessions'] ?? 0;
        $total_beneficiaries = $countRow['total_beneficiaries'] ?? 0;
        $capacity_points = $countRow['capacity_points'] ?? 0;
    }
    $stmt_capacity_dev_session->close();
    
    
$sql_sdg5_ppa11_details = "
SELECT capacity_dev_id, title_ppa, short_description, total_cost, fund_source
FROM tb_ppa_capacity_dev_session 
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa11_details .= " WHERE created_year = ?";
}

$stmt_sdg5_ppa11_details = $conn->prepare($sql_sdg5_ppa11_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa11_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa11_details->execute();
$sdg5_ppa11_details_result = $stmt_sdg5_ppa11_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa11_details = [];
if ($sdg5_ppa11_details_result && $sdg5_ppa11_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa11_details_result->fetch_assoc()) {
        $sdg5_ppa11_details[] = [
            'id' => $row['capacity_dev_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa11_details->close();

//================================== 5.9.2 GAD Observances  ==================================  

$sql_sdg5_ppa12 = "SELECT SUM(total_conducted_gad) AS total_conducted_gad
FROM tb_ppa_contents
WHERE sdg_ID = 5 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg5_ppa12 .= " AND created_year = ?";
}

$stmt_sdg5_ppa12 = $conn->prepare($sql_sdg5_ppa12);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa12->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa12->execute();

$count_sdg5_ppa12 = $stmt_sdg5_ppa12->get_result();

$total_total_conducted_gad = 0;
if ($count_sdg5_ppa12 && $count_sdg5_ppa12->num_rows > 0) {
$countRow  = $count_sdg5_ppa12->fetch_assoc();
$total_total_conducted_gad = $countRow['total_conducted_gad'] ?? 0;


}
$stmt_sdg5_ppa12->close();

$sql_sdg5_ppa12_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details WHERE subindicator_no = '5.9.2' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa12_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa12_details = $conn->prepare($sql_sdg5_ppa12_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa12_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa12_details->execute();
$sdg5_ppa12_details_result = $stmt_sdg5_ppa12_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa12_details = [];
if ($sdg5_ppa12_details_result && $sdg5_ppa12_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa12_details_result->fetch_assoc()) {
        $sdg5_ppa12_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa12_details->close();

//================================== 5.9.3 GAD IEC Materials ==================================

$sql_iec_materials = "
SELECT 
    SUM(total_materials_prod) AS total_materials_prod, 
    SUM(total_cost) AS total_cost, 
    SUM(total_materials_rev) AS total_materials_rev
FROM tb_gad_iec_materials WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_iec_materials .= " AND created_year = ?";
    }

    $stmt_iec_materials = $conn->prepare($sql_iec_materials);
    if (! empty($selectedYear)) {
        $stmt_iec_materials->bind_param("i", $selectedYear);
    }
    $stmt_iec_materials->execute();
    $result_iec_materials = $stmt_iec_materials->get_result();

    $total_materials_prod = 0;
    $total_cost = 0;
    $total_materials_rev = 0;

    if ($result_iec_materials && $result_iec_materials->num_rows > 0) {
        $countRow = $result_iec_materials->fetch_assoc();
        $total_materials_prod = $countRow['total_materials_prod'] ?? 0;
        $total_cost = $countRow['total_cost'] ?? 0;
        $total_materials_rev = $countRow['total_materials_rev'] ?? 0;


    }
    $stmt_iec_materials->close();
    
//================================== 5.9.4 Library Resources  ==================================

$sql_libray_resources = "
SELECT 
    SUM(total_points) AS lib_resource_points, 
    SUM(total_purchase_gad_printed_books) AS total_purchase_gad_printed_books, 
    SUM(total_purchase_gad_resources) AS total_purchase_gad_resources,
    SUM(total_amount) AS total_amount, 
    AVG(percent_gad_related_library) AS percent_gad_related_library
FROM tb_libray_resources WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_libray_resources .= " AND created_year = ?";
    }

    $stmt_libray_resources = $conn->prepare($sql_libray_resources);
    if (! empty($selectedYear)) {
        $stmt_libray_resources->bind_param("i", $selectedYear);
    }
    $stmt_libray_resources->execute();
    $result_libray_resources = $stmt_libray_resources->get_result();

    $total_purchase_gad_printed_books = 0;
    $total_purchase_gad_resources = 0;
    $total_amount = 0;
    $percent_gad_related_library = 0;
    $lib_resource_points = 0;

    if ($result_libray_resources && $result_libray_resources->num_rows > 0) {
        $countRow = $result_libray_resources->fetch_assoc();
        $total_purchase_gad_printed_books = $countRow['total_purchase_gad_printed_books'] ?? 0;
        $total_purchase_gad_resources = $countRow['total_purchase_gad_resources'] ?? 0;
        $total_amount = $countRow['total_amount'] ?? 0;
        $percent_gad_related_library = $countRow['percent_gad_related_library'] ?? 0;
        $lib_resource_points = $countRow['lib_resource_points'] ?? 0;

    }
    
    // Derive GAD-related library percentage if not provided or zero
    if (($percent_gad_related_library == 0 || $percent_gad_related_library === null) && $total_purchase_gad_resources > 0 && $total_purchase_gad_printed_books > 0) {
        $total_library_resources = $total_purchase_gad_printed_books + $total_purchase_gad_resources;
        if ($total_library_resources > 0) {
            $percent_gad_related_library = round(($total_purchase_gad_resources / $total_library_resources) * 100, 2);
        }
    }
    
    $stmt_libray_resources->close();

//================================= GAD Advocacies points ==========================    
    
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_ninth_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS ninth_points
        FROM tb_indicator_points WHERE indicator_ID  = 36
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_ninth_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 10), 0) AS ninth_points
        FROM tb_indicator_points WHERE indicator_ID  = 36
        AND sdg_ID = 5 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_ninth_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_ninth_points = $conn->prepare($sql_ninth_points);

if (!empty($selectedYear)) {
    $stmt_ninth_points->bind_param("i", $selectedYear);
}

$stmt_ninth_points->execute();
$count_ninth_points = $stmt_ninth_points->get_result();

// Fetch result
$ninth_points = 0;
if ($count_ninth_points && $count_ninth_points->num_rows > 0) {
    $countRow = $count_ninth_points->fetch_assoc();
    $ninth_points = $countRow['ninth_points'] ?? 0;
}

$stmt_ninth_points->close();

    
//================================== 5.10.1 Courses integrated with gender perspective ==============================    

$sql_courses_gender_perspective = "
SELECT 
    SUM(total_points) AS gender_perspective_points, 
    SUM(total_courses) AS total_courses
FROM tb_courses_gender_perspective WHERE sdg_ID = 5 AND $campusCondition
";

    if (! empty($selectedYear)) {
        $sql_courses_gender_perspective .= " AND created_year = ?";
    }

    $stmt_courses_gender_perspective = $conn->prepare($sql_courses_gender_perspective);
    if (! empty($selectedYear)) {
        $stmt_courses_gender_perspective->bind_param("i", $selectedYear);
    }
    $stmt_courses_gender_perspective->execute();
    $result_courses_gender_perspective = $stmt_courses_gender_perspective->get_result();

    $total_courses = 0;
    $gender_perspective_points = 0;

    if ($result_courses_gender_perspective && $result_courses_gender_perspective->num_rows > 0) {
        $countRow = $result_courses_gender_perspective->fetch_assoc();
        $total_courses = $countRow['total_courses'] ?? 0;
        $gender_perspective_points = $countRow['gender_perspective_points'] ?? 0;
    }
    $stmt_courses_gender_perspective->close();
    
//===================================== Gender Equality in Instruction points =======================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_tenth_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS tenth_points
        FROM tb_indicator_points WHERE indicator_ID  = 37
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 5
    $sql_tenth_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 5), 0) AS tenth_points
        FROM tb_indicator_points WHERE indicator_ID  = 37
        AND sdg_ID = 5 AND $campusCondition
    ";
}

if (!empty($selectedYear)) {
    $sql_tenth_points .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_tenth_points = $conn->prepare($sql_tenth_points);

if (!empty($selectedYear)) {
    $stmt_tenth_points->bind_param("i", $selectedYear);
}

$stmt_tenth_points->execute();
$count_tenth_points = $stmt_tenth_points->get_result();

// Fetch result
$tenth_points = 0;
if ($count_tenth_points && $count_tenth_points->num_rows > 0) {
    $countRow = $count_tenth_points->fetch_assoc();
    $tenth_points = $countRow['tenth_points'] ?? 0;
}

$stmt_tenth_points->close();


//===================================== 5.11.1 Extension PPAs integrated with gender perspective =================================

$sql_sdg5_ppa13 = "SELECT SUM(total_extension_ppas_gender_perspective) AS total_extension_ppas_gender_perspective,
SUM(total_points) AS last_points
FROM tb_ppa_contents
WHERE sdg_ID = 5 AND $campusCondition";

if (! empty($selectedYear)) {
$sql_sdg5_ppa13 .= " AND created_year = ?";
}

$stmt_sdg5_ppa13 = $conn->prepare($sql_sdg5_ppa13);

if (! empty($selectedYear)) {
$stmt_sdg5_ppa13->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa13->execute();

$count_sdg5_ppa13 = $stmt_sdg5_ppa13->get_result();

$total_total_extension_ppas_gender_perspective = $last_points = 0;
if ($count_sdg5_ppa13 && $count_sdg5_ppa13->num_rows > 0) {
$countRow  = $count_sdg5_ppa13->fetch_assoc();
$total_total_extension_ppas_gender_perspective = $countRow['total_extension_ppas_gender_perspective'] ?? 0;
$last_points = $countRow['last_points'] ?? 0;


}
$stmt_sdg5_ppa13->close();

$sql_sdg5_ppa13_details = "
SELECT ppa_details_ID, title, short_description, number_of_beneficiaries_male,
number_of_beneficiaries_female, total_cost, fund_source
FROM tb_ppa_details 
WHERE subindicator_no = '5.11.1' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg5_ppa13_details .= " AND created_year = ?";
}

$stmt_sdg5_ppa13_details = $conn->prepare($sql_sdg5_ppa13_details);
if (!empty($selectedYear)) {
    $stmt_sdg5_ppa13_details->bind_param("i", $selectedYear);
}
$stmt_sdg5_ppa13_details->execute();
$sdg5_ppa13_details_result = $stmt_sdg5_ppa13_details->get_result();

// Initialize an array to hold research details
$sdg5_ppa13_details = [];
if ($sdg5_ppa13_details_result && $sdg5_ppa13_details_result->num_rows > 0) {
    while ($row = $sdg5_ppa13_details_result->fetch_assoc()) {
        $sdg5_ppa13_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'male_bene' => $row['number_of_beneficiaries_male'],
            'female_bene' => $row['number_of_beneficiaries_female'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg5_ppa13_details->close();

//=========================== GenderEqualityin Extension points ===================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS last_points 
        FROM tb_indicator_points 
        WHERE indicator_ID = 38 
        AND sdg_ID = 5 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 5
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 5), 0) AS last_points 
        FROM tb_indicator_points 
        WHERE indicator_ID = 38 
        AND sdg_ID = 5 AND $campusCondition
    ";
}

// Initialize parameters array
$params = [];
$types = "";

// Add year parameter if selected
if (!empty($selectedYear)) {
    $sql_last_points .= " AND created_year = ?";
    $params[] = $selectedYear;
    $types .= "i";
}

// Prepare statement
$stmt_last_points = $conn->prepare($sql_last_points);

// Bind parameters if they exist
if (!empty($params)) {
    $stmt_last_points->bind_param($types, ...$params);
}

$stmt_last_points->execute();
$result = $stmt_last_points->get_result();

// Set default points to 0
$last_points = 0;
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $last_points = $row['last_points'] ?? 0;
}

$stmt_last_points->close();


