<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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

// Debug: Log the campus being used (remove this in production)
// error_log("SDG10 Campus Debug - User Campus: $userCampus, Selected Campus: $selectedCampus, Final Campus: $campus");

$sqlCountInequalities = "SELECT
        SUM(research_on_reduced_inequalities) AS research_on_inequalities,
        LEAST(SUM(total_points), 25) AS research_points
    FROM tb_research_content
    WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlCountInequalities .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountInequalities);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultInequalities = $stmt->get_result();
$total_research_on_inequalities = $total_research_points = 0;
if ($countResultInequalities && $countResultInequalities->num_rows > 0) {
    $countRow = $countResultInequalities->fetch_assoc();
    $total_research_on_inequalities = $countRow['research_on_inequalities'] ?? 0;
    $total_research_points = $countRow['research_points'] ?? 0;
}
$stmt->close();


//==================research  contents ====================
$researchCampusCondition = getCampusCondition($campus, 'rc');
$sql_sdg10_research = "SELECT rc.research_on_reduced_inequalities,
    rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 10 AND $researchCampusCondition";

if (!empty($selectedYear)) {
    $sql_sdg10_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg10_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg10_research = [];
if ($sdg10_research_result && $sdg10_research_result->num_rows > 0) {
    while ($row = $sdg10_research_result->fetch_assoc()) {
        $sdg10_research[] = [
            'id'        => $row['research_id'],
            'title'     => $row['title_of_research'],
            'author'    => $row['author'],
            'year'      => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//============================ 10.1 points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_first_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 60
        AND sdg_ID = 10 AND $campusCondition
    ";
} else {
    $sql_first_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 60
        AND sdg_ID = 10 AND $campusCondition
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

// ========================================= 10.3.1 Proportion of students with disabilities =============================

// Aggregate across campuses for campus groups; average percentage fields
$sql_students_with_disabilities = "SELECT 
    SUM(male_students_with_disabilities) AS male_students_with_disabilities,
    SUM(female_students_with_disabilities) AS female_students_with_disabilities,
    SUM(total_students_with_disabilities) AS total_students_with_disabilities,
    SUM(psychosocial_disability) AS psychosocial_disability,
    SUM(chronic_illness_disability) AS chronic_illness_disability,
    SUM(learning_disability) AS learning_disability,
    SUM(visual_disability) AS visual_disability,
    SUM(orthopedic_disability) AS orthopedic_disability,
    SUM(communication_disability) AS communication_disability,
    AVG(percentage_pwds) AS percentage_pwds,
    SUM(total_pwd_students_with_id) AS total_pwd_students_with_id,
    AVG(percentage_pwds_with_id) AS percentage_pwds_with_id
FROM tb_students_with_disabilities WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_students_with_disabilities .= " AND created_year = ?";
}

$stmt_students_with_disabilities = $conn->prepare($sql_students_with_disabilities);

if (!empty($selectedYear)) {
    $stmt_students_with_disabilities->bind_param("i", $selectedYear);
}

$stmt_students_with_disabilities->execute();
$result_students_with_disabilities = $stmt_students_with_disabilities->get_result();

$students_male_with_disabilities = $students_female_with_disabilities = $students_total_with_disabilities = 0;
$students_psychosocial_disability = $students_chronic_illness_disability = $students_learning_disability = 0;
$students_visual_disability = $students_orthopedic_disability = $students_communication_disability = 0;
$students_percentage_pwds = $students_total_pwd_students_with_id = $students_percentage_pwds_with_id = 0;

if ($result_students_with_disabilities && $row = $result_students_with_disabilities->fetch_assoc()) {
    $students_male_with_disabilities = $row['male_students_with_disabilities'] ?? 0;
    $students_female_with_disabilities = $row['female_students_with_disabilities'] ?? 0;
    $students_total_with_disabilities = $row['total_students_with_disabilities'] ?? 0;
    $students_psychosocial_disability = $row['psychosocial_disability'] ?? 0;
    $students_chronic_illness_disability = $row['chronic_illness_disability'] ?? 0;
    $students_learning_disability = $row['learning_disability'] ?? 0;
    $students_visual_disability = $row['visual_disability'] ?? 0;
    $students_orthopedic_disability = $row['orthopedic_disability'] ?? 0;
    $students_communication_disability = $row['communication_disability'] ?? 0;
    $students_percentage_pwds = $row['percentage_pwds'] ?? 0;
    $students_total_pwd_students_with_id = $row['total_pwd_students_with_id'] ?? 0;
    $students_percentage_pwds_with_id = $row['percentage_pwds_with_id'] ?? 0;
}

$stmt_students_with_disabilities->close();


//=====================10.3.2 Proportion of employees with disabilities==============================
$sql_employees_with_disabilities = "SELECT 
    SUM(male_employees_with_disabilities) AS male_employees_with_disabilities,
    SUM(female_employees_with_disabilities) AS female_employees_with_disabilities,
    SUM(total_employees_with_disabilities) AS total_employees_with_disabilities,
    SUM(psychiatric_disorder) AS psychiatric_disorder,
    SUM(chronic_illness_disability) AS chronic_illness_disability,
    SUM(learning_disability) AS learning_disability,
    SUM(visual_disability) AS visual_disability,
    SUM(orthopedic_disability) AS orthopedic_disability,
    SUM(communication_disability) AS communication_disability,
    SUM(congenital_disability) AS congenital_disability,
    AVG(percentage_pwds) AS percentage_pwds,
    SUM(total_pwd_employees_with_id) AS total_pwd_employees_with_id,
    AVG(percentage_pwd_employees_with_id) AS percentage_pwd_employees_with_id
FROM tb_employees_with_disabilities  WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_employees_with_disabilities .= " AND created_year = ?";
}

$stmt_employees_with_disabilities = $conn->prepare($sql_employees_with_disabilities);

if (!empty($selectedYear)) {
    $stmt_employees_with_disabilities->bind_param("i", $selectedYear);
}

$stmt_employees_with_disabilities->execute();
$result_employees_with_disabilities = $stmt_employees_with_disabilities->get_result();

$employees_male_with_disabilities = $employees_female_with_disabilities = $employees_total_with_disabilities = 0;
$employees_psychiatric_disorder = $employees_chronic_illness_disability = $employees_learning_disability = 0;
$employees_visual_disability = $employees_orthopedic_disability = $employees_communication_disability = 0;
$employees_congenital_disability = $employees_percentage_pwds = $employees_total_pwd_employees_with_id = 0;
$employees_percentage_pwd_employees_with_id = 0;

if ($result_employees_with_disabilities && $row = $result_employees_with_disabilities->fetch_assoc()) {
    $employees_male_with_disabilities = $row['male_employees_with_disabilities'] ?? 0;
    $employees_female_with_disabilities = $row['female_employees_with_disabilities'] ?? 0;
    $employees_total_with_disabilities = $row['total_employees_with_disabilities'] ?? 0;
    $employees_psychiatric_disorder = $row['psychiatric_disorder'] ?? 0;
    $employees_chronic_illness_disability = $row['chronic_illness_disability'] ?? 0;
    $employees_learning_disability = $row['learning_disability'] ?? 0;
    $employees_visual_disability = $row['visual_disability'] ?? 0;
    $employees_orthopedic_disability = $row['orthopedic_disability'] ?? 0;
    $employees_communication_disability = $row['communication_disability'] ?? 0;
    $employees_congenital_disability = $row['congenital_disability'] ?? 0;
    $employees_percentage_pwds = $row['percentage_pwds'] ?? 0;
    $employees_total_pwd_employees_with_id = $row['total_pwd_employees_with_id'] ?? 0;
    $employees_percentage_pwd_employees_with_id = $row['percentage_pwd_employees_with_id'] ?? 0;
}

$stmt_employees_with_disabilities->close();


//===============10.4.1 Proportion of students who belong to IPs==================

$sql_ip_students = "SELECT 
    SUM(male_ip_students) AS male_ip_students,
    SUM(female_ip_students) AS female_ip_students,
    SUM(total_ip_students) AS total_ip_students,
    AVG(percentage_ips) AS percentage_ips
FROM tb_ip_students WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_ip_students .= " AND created_year = ?";
}

$stmt_ip_students = $conn->prepare($sql_ip_students);

if (!empty($selectedYear)) {
    $stmt_ip_students->bind_param("i", $selectedYear);
}

$stmt_ip_students->execute();
$result_ip_students = $stmt_ip_students->get_result();

$ip_students_male = $ip_students_female = $ip_students_total = 0;
$ip_students_percentage = 0;

if ($result_ip_students && $row = $result_ip_students->fetch_assoc()) {
    $ip_students_male = $row['male_ip_students'] ?? 0;
    $ip_students_female = $row['female_ip_students'] ?? 0;
    $ip_students_total = $row['total_ip_students'] ?? 0;
    $ip_students_percentage = $row['percentage_ips'] ?? 0;
}

$stmt_ip_students->close();

//============================ 10.4.2 Proportion of students who belong to IPs ==========================
$sql_ip_employees = "SELECT 
    SUM(male_ip_employees) AS male_ip_employees,
    SUM(female_ip_employees) AS female_ip_employees,
    SUM(total_ip_employees) AS total_ip_employees,
    AVG(percentage_ips) AS percentage_ips
FROM tb_ip_employees WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_ip_employees .= " AND created_year = ?";
}

$stmt_ip_employees = $conn->prepare($sql_ip_employees);

if (!empty($selectedYear)) {
    $stmt_ip_employees->bind_param("i", $selectedYear);
}

$stmt_ip_employees->execute();
$result_ip_employees = $stmt_ip_employees->get_result();

$ip_employees_male = $ip_employees_female = $ip_employees_total = 0;
$ip_employees_percentage = 0;

if ($result_ip_employees && $row = $result_ip_employees->fetch_assoc()) {
    $ip_employees_male = $row['male_ip_employees'] ?? 0;
    $ip_employees_female = $row['female_ip_employees'] ?? 0;
    $ip_employees_total = $row['total_ip_employees'] ?? 0;
    $ip_employees_percentage = $row['percentage_ips'] ?? 0;
}

$stmt_ip_employees->close();

    
//=========================================10.5.1 Proportion of students who are member of LGBTQIA+ group=============    
$sql_lgbtqia_students = "SELECT 
    SUM(total_lgbtqia_students) AS total_lgbtqia_students,
    AVG(percentage_lgbtqia) AS percentage_lgbtqia
FROM tb_lgbtqia_students WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_lgbtqia_students .= " AND created_year = ?";
}

$stmt_lgbtqia_students = $conn->prepare($sql_lgbtqia_students);

if (!empty($selectedYear)) {
    $stmt_lgbtqia_students->bind_param("i", $selectedYear);
}

$stmt_lgbtqia_students->execute();
$result_lgbtqia_students = $stmt_lgbtqia_students->get_result();

$lgbtqia_students_total = 0;
$lgbtqia_students_percentage = 0;

if ($result_lgbtqia_students && $row = $result_lgbtqia_students->fetch_assoc()) {
    $lgbtqia_students_total = $row['total_lgbtqia_students'] ?? 0;
    $lgbtqia_students_percentage = $row['percentage_lgbtqia'] ?? 0;
}

$stmt_lgbtqia_students->close();

//=========================================10.5.2 Proportion of employees who are member of LGBTQIA+ group=============  

$sql_lgbtqia_employees = "SELECT 
    SUM(total_lgbtqia_employees) AS total_lgbtqia_employees,
    AVG(percentage_lgbtqia_employees) AS percentage_lgbtqia_employees
FROM tb_lgbtqia_employees WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_lgbtqia_employees .= " AND created_year = ?";
}

$stmt_lgbtqia_employees = $conn->prepare($sql_lgbtqia_employees);

if (!empty($selectedYear)) {
    $stmt_lgbtqia_employees->bind_param("i", $selectedYear);
}

$stmt_lgbtqia_employees->execute();
$result_lgbtqia_employees = $stmt_lgbtqia_employees->get_result();

$lgbtqia_employees_total = 0;
$lgbtqia_employees_percentage = 0;

if ($result_lgbtqia_employees && $row = $result_lgbtqia_employees->fetch_assoc()) {
    $lgbtqia_employees_total = $row['total_lgbtqia_employees'] ?? 0;
    $lgbtqia_employees_percentage = $row['percentage_lgbtqia_employees'] ?? 0;
}

$stmt_lgbtqia_employees->close();


//=========================================– 10.7.1 Proportion of refugee students =============

$sql_refugee_students = "
SELECT 
    SUM(male_students) AS male_students,
    SUM(female_students) AS female_students,
    SUM(total_refugee_students) AS total_refugee_students,
    AVG(percentage_refugees) AS percentage_refugees
FROM tb_refugee_students
";

if (! empty($selectedYear)) {
$sql_refugee_students .= " WHERE created_year = ?";
}

$stmt_refugee_students = $conn->prepare($sql_refugee_students);
if (! empty($selectedYear)) {
$stmt_refugee_students->bind_param("i", $selectedYear);
}
$stmt_refugee_students->execute();
$count_refugee_students = $stmt_refugee_students->get_result();

$male_students = $female_students = $total_refugee_students = $percentage_stud_refugees = 0;

if ($count_refugee_students && $count_refugee_students->num_rows > 0) {
    $countRow  = $count_refugee_students->fetch_assoc();

    $male_students = $countRow['male_students'] ?? 0;
    $female_students = $countRow['female_students'] ?? 0;
    $total_refugee_students = $countRow['total_refugee_students'] ?? 0;
    $percentage_stud_refugees = $countRow['percentage_refugees'] ?? 0;
}

$stmt_refugee_students->close();
    
//=========================================– 10.6.1 Proportion of students based on religion =============  

$sql_student_religions = "
SELECT 
    SUM(total_students) AS total_students,
    SUM(aglipayan_male) AS aglipayan_male,
    SUM(aglipayan_female) AS aglipayan_female,
    SUM(aglipayan) AS aglipayan,
    SUM(born_again_male) AS born_again_male,
    SUM(born_again_female) AS born_again_female,
    SUM(born_again) AS born_again,
    SUM(buddhism_male) AS buddhism_male,
    SUM(buddhism_female) AS buddhism_female,
    SUM(buddhism) AS buddhism,
    SUM(hinduism_male) AS hinduism_male,
    SUM(hinduism_female) AS hinduism_female,
    SUM(hinduism) AS hinduism,
    SUM(iglesia_ni_cristo_male) AS iglesia_ni_cristo_male,
    SUM(iglesia_ni_cristo_female) AS iglesia_ni_cristo_female,
    SUM(iglesia_ni_cristo) AS iglesia_ni_cristo,
    SUM(islam_male) AS islam_male,
    SUM(islam_female) AS islam_female,
    SUM(islam) AS islam,
    SUM(jehovahs_witnesses_male) AS jehovahs_witnesses_male,
    SUM(jehovahs_witnesses_female) AS jehovahs_witnesses_female,
    SUM(jehovahs_witnesses) AS jehovahs_witnesses,
    SUM(latter_day_saints_male) AS latter_day_saints_male,
    SUM(latter_day_saints_female) AS latter_day_saints_female,
    SUM(latter_day_saints) AS latter_day_saints,
    SUM(protestant_male) AS protestant_male,
    SUM(protestant_female) AS protestant_female,
    SUM(protestant) AS protestant,
    SUM(roman_catholic_male) AS roman_catholic_male,
    SUM(roman_catholic_female) AS roman_catholic_female,
    SUM(roman_catholic) AS roman_catholic,
    SUM(seventh_day_adventists_male) AS seventh_day_adventists_male,
    SUM(seventh_day_adventists_female) AS seventh_day_adventists_female,
    SUM(seventh_day_adventists) AS seventh_day_adventists,
    SUM(others_male) AS others_male,
    SUM(others_female) AS others_female,
    SUM(others) AS others,
    GROUP_CONCAT(DISTINCT first_religion ORDER BY first_religion SEPARATOR '/') AS first_religion,
    AVG(percent_first) AS percent_first,
    GROUP_CONCAT(DISTINCT second_religion ORDER BY second_religion SEPARATOR '/') AS second_religion,
    AVG(percent_second) AS percent_second,
    GROUP_CONCAT(DISTINCT third_religion ORDER BY third_religion SEPARATOR '/') AS third_religion,
    AVG(percent_third) AS percent_third,
    SUM(total_no_religion) AS total_no_religion,
    AVG(percent_no_religion) AS percent_no_religion
FROM tb_student_religions WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_student_religions .= " AND created_year = ?";
}

$stmt_student_religions = $conn->prepare($sql_student_religions);
if (! empty($selectedYear)) {
$stmt_student_religions->bind_param("i", $selectedYear);
}
$stmt_student_religions->execute();
$count_student_religions = $stmt_student_religions->get_result();

$stud_total_students = $stud_aglipayan_male = $stud_aglipayan_female = $stud_aglipayan =
$stud_born_again_male = $stud_born_again_female = $stud_born_again =
$stud_buddhism_male = $stud_buddhism_female = $stud_buddhism =
$stud_hinduism_male = $stud_hinduism_female = $stud_hinduism =
$stud_iglesia_ni_cristo_male = $stud_iglesia_ni_cristo_female = $stud_iglesia_ni_cristo =
$stud_islam_male = $stud_islam_female = $stud_islam =
$stud_jehovahs_witnesses_male = $stud_jehovahs_witnesses_female = $stud_jehovahs_witnesses =
$stud_latter_day_saints_male = $stud_latter_day_saints_female = $stud_latter_day_saints =
$stud_protestant_male = $stud_protestant_female = $stud_protestant =
$stud_roman_catholic_male = $stud_roman_catholic_female = $stud_roman_catholic =
$stud_seventh_day_adventists_male = $stud_seventh_day_adventists_female = $stud_seventh_day_adventists =
$stud_others_male = $stud_others_female = $stud_others =
$stud_first_religion = $stud_percent_first = $stud_second_religion = $stud_percent_second =
$stud_third_religion = $stud_percent_third = $stud_total_no_religion = $stud_percent_no_religion = 0;

if ($count_student_religions && $count_student_religions->num_rows > 0) {
    $countRow  = $count_student_religions->fetch_assoc();

    $stud_total_students = $countRow['total_students'] ?? 0;
    $stud_aglipayan_male = $countRow['aglipayan_male'] ?? 0;
    $stud_aglipayan_female = $countRow['aglipayan_female'] ?? 0;
    $stud_aglipayan = $countRow['aglipayan'] ?? 0;
    $stud_born_again_male = $countRow['born_again_male'] ?? 0;
    $stud_born_again_female = $countRow['born_again_female'] ?? 0;
    $stud_born_again = $countRow['born_again'] ?? 0;
    $stud_buddhism_male = $countRow['buddhism_male'] ?? 0;
    $stud_buddhism_female = $countRow['buddhism_female'] ?? 0;
    $stud_buddhism = $countRow['buddhism'] ?? 0;
    $stud_hinduism_male = $countRow['hinduism_male'] ?? 0;
    $stud_hinduism_female = $countRow['hinduism_female'] ?? 0;
    $stud_hinduism = $countRow['hinduism'] ?? 0;
    $stud_iglesia_ni_cristo_male = $countRow['iglesia_ni_cristo_male'] ?? 0;
    $stud_iglesia_ni_cristo_female = $countRow['iglesia_ni_cristo_female'] ?? 0;
    $stud_iglesia_ni_cristo = $countRow['iglesia_ni_cristo'] ?? 0;
    $stud_islam_male = $countRow['islam_male'] ?? 0;
    $stud_islam_female = $countRow['islam_female'] ?? 0;
    $stud_islam = $countRow['islam'] ?? 0;
    $stud_jehovahs_witnesses_male = $countRow['jehovahs_witnesses_male'] ?? 0;
    $stud_jehovahs_witnesses_female = $countRow['jehovahs_witnesses_female'] ?? 0;
    $stud_jehovahs_witnesses = $countRow['jehovahs_witnesses'] ?? 0;
    $stud_latter_day_saints_male = $countRow['latter_day_saints_male'] ?? 0;
    $stud_latter_day_saints_female = $countRow['latter_day_saints_female'] ?? 0;
    $stud_latter_day_saints = $countRow['latter_day_saints'] ?? 0;
    $stud_protestant_male = $countRow['protestant_male'] ?? 0;
    $stud_protestant_female = $countRow['protestant_female'] ?? 0;
    $stud_protestant = $countRow['protestant'] ?? 0;
    $stud_roman_catholic_male = $countRow['roman_catholic_male'] ?? 0;
    $stud_roman_catholic_female = $countRow['roman_catholic_female'] ?? 0;
    $stud_roman_catholic = $countRow['roman_catholic'] ?? 0;
    $stud_seventh_day_adventists_male = $countRow['seventh_day_adventists_male'] ?? 0;
    $stud_seventh_day_adventists_female = $countRow['seventh_day_adventists_female'] ?? 0;
    $stud_seventh_day_adventists = $countRow['seventh_day_adventists'] ?? 0;
    $stud_others_male = $countRow['others_male'] ?? 0;
    $stud_others_female = $countRow['others_female'] ?? 0;
    $stud_others = $countRow['others'] ?? 0;
    $stud_first_religion = $countRow['first_religion'] ?? '';
    $stud_percent_first = $countRow['percent_first'] ?? 0;
    $stud_second_religion = $countRow['second_religion'] ?? '';
    $stud_percent_second = $countRow['percent_second'] ?? 0;
    $stud_third_religion = $countRow['third_religion'] ?? '';
    $stud_percent_third = $countRow['percent_third'] ?? 0;
    $stud_total_no_religion = $countRow['total_no_religion'] ?? 0;
    $stud_percent_no_religion = $countRow['percent_no_religion'] ?? 0;
}


$stmt_student_religions->close();


//=========================================– 10.6.2 Proportion of employees based on religion =============

$sql_employee_religions = "
SELECT 
    SUM(total_employees) AS total_employees,
    SUM(aglipayan_male) AS aglipayan_male,
    SUM(aglipayan_female) AS aglipayan_female,
    SUM(aglipayan) AS aglipayan,
    SUM(born_again_male) AS born_again_male,
    SUM(born_again_female) AS born_again_female,
    SUM(born_again) AS born_again,
    SUM(buddhism_male) AS buddhism_male,
    SUM(buddhism_female) AS buddhism_female,
    SUM(buddhism) AS buddhism,
    SUM(hinduism_male) AS hinduism_male,
    SUM(hinduism_female) AS hinduism_female,
    SUM(hinduism) AS hinduism,
    SUM(iglesia_ni_cristo_male) AS iglesia_ni_cristo_male,
    SUM(iglesia_ni_cristo_female) AS iglesia_ni_cristo_female,
    SUM(iglesia_ni_cristo) AS iglesia_ni_cristo,
    SUM(islam_male) AS islam_male,
    SUM(islam_female) AS islam_female,
    SUM(islam) AS islam,
    SUM(jehovahs_witnesses_male) AS jehovahs_witnesses_male,
    SUM(jehovahs_witnesses_female) AS jehovahs_witnesses_female,
    SUM(jehovahs_witnesses) AS jehovahs_witnesses,
    SUM(latter_day_saints_male) AS latter_day_saints_male,
    SUM(latter_day_saints_female) AS latter_day_saints_female,
    SUM(latter_day_saints) AS latter_day_saints,
    SUM(protestant_male) AS protestant_male,
    SUM(protestant_female) AS protestant_female,
    SUM(protestant) AS protestant,
    SUM(roman_catholic_male) AS roman_catholic_male,
    SUM(roman_catholic_female) AS roman_catholic_female,
    SUM(roman_catholic) AS roman_catholic,
    SUM(seventh_day_adventists_male) AS seventh_day_adventists_male,
    SUM(seventh_day_adventists_female) AS seventh_day_adventists_female,
    SUM(seventh_day_adventists) AS seventh_day_adventists,
    SUM(others_male) AS others_male,
    SUM(others_female) AS others_female,
    SUM(others) AS others,
    GROUP_CONCAT(DISTINCT first_religion ORDER BY first_religion SEPARATOR '/') AS first_religion,
    AVG(percent_first) AS percent_first,
    GROUP_CONCAT(DISTINCT second_religion ORDER BY second_religion SEPARATOR '/') AS second_religion,
    AVG(percent_second) AS percent_second,
    GROUP_CONCAT(DISTINCT third_religion ORDER BY third_religion SEPARATOR '/') AS third_religion,
    AVG(percent_third) AS percent_third,
    SUM(total_no_religion) AS total_no_religion,
    AVG(percent_no_religion) AS percent_no_religion
FROM tb_employee_religions WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_employee_religions .= " AND created_year = ?";
}

$stmt_employee_religions = $conn->prepare($sql_employee_religions);
if (! empty($selectedYear)) {
$stmt_employee_religions->bind_param("i", $selectedYear);
}
$stmt_employee_religions->execute();
$count_employee_religions = $stmt_employee_religions->get_result();

$total_employee= $emp_aglipayan_male = $emp_aglipayan_female = $emp_aglipayan =
$emp_born_again_male = $emp_born_again_female = $emp_born_again =
$emp_buddhism_male = $emp_buddhism_female = $emp_buddhism =
$emp_hinduism_male = $emp_hinduism_female = $emp_hinduism =
$emp_iglesia_ni_cristo_male = $emp_iglesia_ni_cristo_female = $emp_iglesia_ni_cristo =
$emp_islam_male = $emp_islam_female = $emp_islam =
$emp_jehovahs_witnesses_male = $emp_jehovahs_witnesses_female = $emp_jehovahs_witnesses =
$emp_latter_day_saints_male = $emp_latter_day_saints_female = $emp_latter_day_saints =
$emp_protestant_male = $emp_protestant_female = $emp_protestant =
$emp_roman_catholic_male = $emp_roman_catholic_female = $emp_roman_catholic =
$emp_seventh_day_adventists_male = $emp_seventh_day_adventists_female = $emp_seventh_day_adventists =
$emp_others_male = $emp_others_female = $emp_others =
$emp_first_religion = $emp_percent_first = $emp_second_religion = $emp_percent_second =
$emp_third_religion = $emp_percent_third = $emp_total_no_religion = $emp_percent_no_religion = 0;

if ($count_employee_religions && $count_employee_religions->num_rows > 0) {
    $countRow  = $count_employee_religions->fetch_assoc();

    $total_employee= $countRow['total_employees'] ?? 0;
    $emp_aglipayan_male = $countRow['aglipayan_male'] ?? 0;
    $emp_aglipayan_female = $countRow['aglipayan_female'] ?? 0;
    $emp_aglipayan = $countRow['aglipayan'] ?? 0;
    $emp_born_again_male = $countRow['born_again_male'] ?? 0;
    $emp_born_again_female = $countRow['born_again_female'] ?? 0;
    $emp_born_again = $countRow['born_again'] ?? 0;
    $emp_buddhism_male = $countRow['buddhism_male'] ?? 0;
    $emp_buddhism_female = $countRow['buddhism_female'] ?? 0;
    $emp_buddhism = $countRow['buddhism'] ?? 0;
    $emp_hinduism_male = $countRow['hinduism_male'] ?? 0;
    $emp_hinduism_female = $countRow['hinduism_female'] ?? 0;
    $emp_hinduism = $countRow['hinduism'] ?? 0;
    $emp_iglesia_ni_cristo_male = $countRow['iglesia_ni_cristo_male'] ?? 0;
    $emp_iglesia_ni_cristo_female = $countRow['iglesia_ni_cristo_female'] ?? 0;
    $emp_iglesia_ni_cristo = $countRow['iglesia_ni_cristo'] ?? 0;
    $emp_islam_male = $countRow['islam_male'] ?? 0;
    $emp_islam_female = $countRow['islam_female'] ?? 0;
    $emp_islam = $countRow['islam'] ?? 0;
    $emp_jehovahs_witnesses_male = $countRow['jehovahs_witnesses_male'] ?? 0;
    $emp_jehovahs_witnesses_female = $countRow['jehovahs_witnesses_female'] ?? 0;
    $emp_jehovahs_witnesses = $countRow['jehovahs_witnesses'] ?? 0;
    $emp_latter_day_saints_male = $countRow['latter_day_saints_male'] ?? 0;
    $emp_latter_day_saints_female = $countRow['latter_day_saints_female'] ?? 0;
    $emp_latter_day_saints = $countRow['latter_day_saints'] ?? 0;
    $emp_protestant_male = $countRow['protestant_male'] ?? 0;
    $emp_protestant_female = $countRow['protestant_female'] ?? 0;
    $emp_protestant = $countRow['protestant'] ?? 0;
    $emp_roman_catholic_male = $countRow['roman_catholic_male'] ?? 0;
    $emp_roman_catholic_female = $countRow['roman_catholic_female'] ?? 0;
    $emp_roman_catholic = $countRow['roman_catholic'] ?? 0;
    $emp_seventh_day_adventists_male = $countRow['seventh_day_adventists_male'] ?? 0;
    $emp_seventh_day_adventists_female = $countRow['seventh_day_adventists_female'] ?? 0;
    $emp_seventh_day_adventists = $countRow['seventh_day_adventists'] ?? 0;
    $emp_others_male = $countRow['others_male'] ?? 0;
    $emp_others_female = $countRow['others_female'] ?? 0;
    $emp_others = $countRow['others'] ?? 0;
    $emp_first_religion = $countRow['first_religion'] ?? '';
    $emp_percent_first = $countRow['percent_first'] ?? 0;
    $emp_second_religion = $countRow['second_religion'] ?? '';
    $emp_percent_second = $countRow['percent_second'] ?? 0;
    $emp_third_religion = $countRow['third_religion'] ?? '';
    $emp_percent_third = $countRow['percent_third'] ?? 0;
    $emp_total_no_religion = $countRow['total_no_religion'] ?? 0;
    $emp_percent_no_religion = $countRow['percent_no_religion'] ?? 0;
}


$stmt_employee_religions->close();

//=========================== 10.7.1 Proportion of refugee students ==========================================

$sql_refugee_studentss = "
SELECT 
    SUM(male_students) AS male_students,
    SUM(female_students) AS female_students,
    SUM(total_refugee_students) AS total_refugee_students,
    AVG(percentage_refugees) AS percentage_refugees
FROM tb_refugee_students WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_refugee_studentss .= " AND created_year = ?";
}

$stmt_refugee_studentss = $conn->prepare($sql_refugee_studentss);
if (! empty($selectedYear)) {
$stmt_refugee_studentss->bind_param("i", $selectedYear);
}
$stmt_refugee_studentss->execute();
$count_refugee_studentss = $stmt_refugee_studentss->get_result();

$male_students = $female_students = $total_refugee_students = $percentage_stud_refugees = 0;

if ($count_refugee_studentss && $count_refugee_studentss->num_rows > 0) {
    $countRow  = $count_refugee_studentss->fetch_assoc();

    $male_students = $countRow['male_students'] ?? 0;
    $female_students = $countRow['female_students'] ?? 0;
    $total_refugee_students = $countRow['total_refugee_students'] ?? 0;
    $percentage_stud_refugees = $countRow['percentage_refugees'] ?? 0;
}

$stmt_refugee_studentss->close();

//=========================================– 10.7.2 Proportion of refugee employees =============  
$sql_refugee_employees = "
SELECT 
    SUM(male_employees) AS male_employees,
    SUM(female_employees) AS female_employees,
    SUM(total_refugee_employees) AS total_refugee_employees,
    AVG(percentage_refugees) AS percentage_refugees
FROM tb_refugee_employees WHERE $campusCondition
";

if (! empty($selectedYear)) {
$sql_refugee_employees .= " AND created_year = ?";
}

$stmt_refugee_employees = $conn->prepare($sql_refugee_employees);
if (! empty($selectedYear)) {
$stmt_refugee_employees->bind_param("i", $selectedYear);
}
$stmt_refugee_employees->execute();
$count_refugee_employees = $stmt_refugee_employees->get_result();

$male_employees = $female_employees = $total_refugee_employees = $percentage_refugees = 0;

if ($count_refugee_employees && $count_refugee_employees->num_rows > 0) {
    $countRow  = $count_refugee_employees->fetch_assoc();

    $male_employees = $countRow['male_employees'] ?? 0;
    $female_employees = $countRow['female_employees'] ?? 0;
    $total_refugee_employees = $countRow['total_refugee_employees'] ?? 0;
    $percentage_refugees = $countRow['percentage_refugees'] ?? 0;
}

$stmt_refugee_employees->close();
    
//=========================================– 10.8.1 Non-discriminatory admissions policy =======================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - use subquery to aggregate per campus first, then sum
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_sdg10_ppa1 = "
    SELECT 
        SUM(campus_total_policy) AS total_policy_ppa1,
        SUM(campus_total_points) AS ppa1_total_points
    FROM (
        SELECT 
            MAX(total_policy) AS campus_total_policy,
            MAX(total_points) AS campus_total_points
        FROM tb_non_discriminatory 
        WHERE sdg_ID = 10 AND $campusCondition$yearCondition
        GROUP BY campus, created_year
    ) AS campus_aggregated
    ";
} else {
    // Single campus view - use MAX to prevent multiplication from multiple rows
    $sql_sdg10_ppa1 = "SELECT 
                        COALESCE(MAX(total_policy), 0) AS total_policy_ppa1,
                        COALESCE(MAX(total_points), 0) AS ppa1_total_points 
                    FROM tb_non_discriminatory WHERE sdg_ID = 10 AND $campusCondition";
}

if (!empty($selectedYear) && !in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $sql_sdg10_ppa1 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa1);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg10_ppa1 = $stmt->get_result();

$total_ppa1 = $total_points_ppa1 = $total_policy1= 0;
if ($count_sdg10_ppa1 && $count_sdg10_ppa1->num_rows > 0) {
    $countRow = $count_sdg10_ppa1->fetch_assoc();
    $total_ppa1 = $countRow['total_ppa1'] ?? 0;
    $total_policy1 = $countRow['total_policy_ppa1'] ?? 0;
    $total_points_ppa1 = $countRow['ppa1_total_points'] ?? 0;
}

// Count actual PPA entries from content table
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Group campus view - count per campus/year then sum
    $yearCondition = !empty($selectedYear) ? " AND created_year = ?" : "";
    $sql_ppa_count = "
    SELECT SUM(campus_ppa_count) AS total_ppa_count
    FROM (
        SELECT COUNT(*) AS campus_ppa_count
        FROM tb_non_discriminatory_content 
        WHERE $campusCondition$yearCondition
        GROUP BY campus, created_year
    ) AS campus_counts
    ";
} else {
    // Single campus view - direct count
    $sql_ppa_count = "SELECT COUNT(*) AS total_ppa_count 
                      FROM tb_non_discriminatory_content 
                      WHERE $campusCondition";
    if (!empty($selectedYear)) {
        $sql_ppa_count .= " AND created_year = ?";
    }
}

$stmt_ppa_count = $conn->prepare($sql_ppa_count);
if (!empty($selectedYear)) {
    $stmt_ppa_count->bind_param("i", $selectedYear);
}
$stmt_ppa_count->execute();
$result_ppa_count = $stmt_ppa_count->get_result();
$total_ppa1 = 0;
if ($result_ppa_count && $result_ppa_count->num_rows > 0) {
    $countRow = $result_ppa_count->fetch_assoc();
    $total_ppa1 = $countRow['total_ppa_count'] ?? 0;
}
$stmt->close();

//==================================== ppa contents ========================
$sql_sdg10_ppa1_details = "
SELECT content_id, title_ppa, short_description, total_cost, fund_source
FROM tb_non_discriminatory_content WHERE sdg_ID = 10 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa1_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa1_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg10_ppa1_details_result = $stmt->get_result();

// Initialize an array to hold PPA details
$sdg10_ppa1_details = [];
if ($sdg10_ppa1_details_result && $sdg10_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg10_ppa1_details_result->fetch_assoc()) {
        $sdg10_ppa1_details[] = [
            'id' => $row['content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=========================================– 10.8.2 Access to university track underrepresented groups applications =======================================

// Query to fetch data from tb_student_applicant
$tb_student_applicant_query = "SELECT 
    SUM(low_income_male) AS total_low_income_male, 
    SUM(low_income_female) AS total_low_income_female, 
    SUM(total_low_income) AS total_low_income,
    SUM(lgbtqia_male) AS total_lgbtqia_male, 
    SUM(lgbtqia_female) AS total_lgbtqia_female, 
    SUM(total_lgbtqia) AS total_lgbtqia,
    SUM(male_refugee) AS total_male_refugee, 
    SUM(female_refugee) AS total_female_refugee, 
    SUM(total_refugee) AS total_refugee,
    SUM(male_disability) AS total_male_disability, 
    SUM(female_disability) AS total_female_disability, 
    SUM(total_disability) AS total_disability,
    SUM(male_solo_parent) AS total_male_solo_parent, 
    SUM(female_solo_parent) AS total_female_solo_parent, 
    SUM(total_solo_parent) AS total_solo_parent,
    SUM(male_indigenous) AS total_male_indigenous, 
    SUM(female_indigenous) AS total_female_indigenous, 
    SUM(total_indigenous) AS total_indigenous,
    AVG(percent_low_income) AS avg_percent_low_income,
    AVG(percent_lgbtqia) AS avg_percent_lgbtqia,
    AVG(percent_refugee) AS avg_percent_refugee,
    AVG(percent_disabled) AS avg_percent_disabled,
    AVG(percent_child_solo_parent) AS avg_percent_child_solo_parent,
    AVG(percent_ips) AS avg_percent_ips
FROM tb_student_applicant WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $tb_student_applicant_query .= " AND created_year = ?";
}

$stmt = $conn->prepare($tb_student_applicant_query);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result = $stmt->get_result();

$total_low_income_male = $total_low_income_female = $total_low_income = 0;
$total_lgbtqia_male = $total_lgbtqia_female = $total_lgbtqia = 0;
$total_male_refugee = $total_female_refugee = $total_refugee = 0;
$total_male_disability = $total_female_disability = $total_disability = 0;
$total_male_solo_parent = $total_female_solo_parent = $total_solo_parent = 0;
$total_male_indigenous = $total_female_indigenous = $total_indigenous = 0;
$avg_percent_low_income = $avg_percent_lgbtqia = $avg_percent_refugee = 0;
$avg_percent_disabled = $avg_percent_child_solo_parent = $avg_percent_ips = 0;

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $total_low_income_male = $row['total_low_income_male'] ?? 0;
    $total_low_income_female = $row['total_low_income_female'] ?? 0;
    $total_low_income = $row['total_low_income'] ?? 0;
    $total_lgbtqia_male = $row['total_lgbtqia_male'] ?? 0;
    $total_lgbtqia_female = $row['total_lgbtqia_female'] ?? 0;
    $total_lgbtqia = $row['total_lgbtqia'] ?? 0;
    $total_male_refugee = $row['total_male_refugee'] ?? 0;
    $total_female_refugee = $row['total_female_refugee'] ?? 0;
    $total_refugee = $row['total_refugee'] ?? 0;
    $total_male_disability = $row['total_male_disability'] ?? 0;
    $total_female_disability = $row['total_female_disability'] ?? 0;
    $total_disability = $row['total_disability'] ?? 0;
    $total_male_solo_parent = $row['total_male_solo_parent'] ?? 0;
    $total_female_solo_parent = $row['total_female_solo_parent'] ?? 0;
    $total_solo_parent = $row['total_solo_parent'] ?? 0;
    $total_male_indigenous = $row['total_male_indigenous'] ?? 0;
    $total_female_indigenous = $row['total_female_indigenous'] ?? 0;
    $total_indigenous = $row['total_indigenous'] ?? 0;
    $avg_percent_low_income = $row['avg_percent_low_income'] ?? 0;
    $avg_percent_lgbtqia = $row['avg_percent_lgbtqia'] ?? 0;
    $avg_percent_refugee = $row['avg_percent_refugee'] ?? 0;
    $avg_percent_disabled = $row['avg_percent_disabled'] ?? 0;
    $avg_percent_child_solo_parent = $row['avg_percent_child_solo_parent'] ?? 0;
    $avg_percent_ips = $row['avg_percent_ips'] ?? 0;
}
$stmt->close();


// Query to fetch data from tb_job_applicant
$tb_job_applicant_query = "SELECT 
    SUM(low_income_male) AS total_job_low_income_male, 
    SUM(low_income_female) AS total_job_low_income_female, 
    SUM(total_low_income) AS total_job_low_income,
    SUM(lgbtqia_male) AS total_job_lgbtqia_male, 
    SUM(lgbtqia_female) AS total_job_lgbtqia_female, 
    SUM(total_lgbtqia) AS total_job_lgbtqia,
    SUM(male_refugee) AS total_job_male_refugee, 
    SUM(female_refugee) AS total_job_female_refugee, 
    SUM(total_refugee) AS total_job_refugee,
    SUM(male_disability) AS total_job_male_disability, 
    SUM(female_disability) AS total_job_female_disability, 
    SUM(total_disability) AS total_job_disability,
    SUM(male_solo_parent) AS total_job_male_solo_parent, 
    SUM(female_solo_parent) AS total_job_female_solo_parent, 
    SUM(total_solo_parent) AS total_job_solo_parent,
    SUM(male_indigenous) AS total_job_male_indigenous, 
    SUM(female_indigenous) AS total_job_female_indigenous, 
    SUM(total_indigenous) AS total_job_indigenous,
    AVG(percent_low_income) AS avg_job_percent_low_income,
    AVG(percent_lgbtqia) AS avg_job_percent_lgbtqia,
    AVG(percent_refugee) AS avg_job_percent_refugee,
    AVG(percent_disabled) AS avg_job_percent_disabled,
    AVG(percent_child_solo_parent) AS avg_job_percent_child_solo_parent,
    AVG(percent_ips) AS avg_job_percent_ips
FROM tb_job_applicant WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $tb_job_applicant_query .= " AND created_year = ?";
}

$stmt = $conn->prepare($tb_job_applicant_query);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result = $stmt->get_result();

$total_job_low_income_male = $total_job_low_income_female = $total_job_low_income = 0;
$total_job_lgbtqia_male = $total_job_lgbtqia_female = $total_job_lgbtqia = 0;
$total_job_male_refugee = $total_job_female_refugee = $total_job_refugee = 0;
$total_job_male_disability = $total_job_female_disability = $total_job_disability = 0;
$total_job_male_solo_parent = $total_job_female_solo_parent = $total_job_solo_parent = 0;
$total_job_male_indigenous = $total_job_female_indigenous = $total_job_indigenous = 0;
$avg_job_percent_low_income = $avg_job_percent_lgbtqia = $avg_job_percent_refugee = 0;
$avg_job_percent_disabled = $avg_job_percent_child_solo_parent = $avg_job_percent_ips = 0;

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $total_job_low_income_male = $row['total_job_low_income_male'] ?? 0;
    $total_job_low_income_female = $row['total_job_low_income_female'] ?? 0;
    $total_job_low_income = $row['total_job_low_income'] ?? 0;
    $total_job_lgbtqia_male = $row['total_job_lgbtqia_male'] ?? 0;
    $total_job_lgbtqia_female = $row['total_job_lgbtqia_female'] ?? 0;
    $total_job_lgbtqia = $row['total_job_lgbtqia'] ?? 0;
    $total_job_male_refugee = $row['total_job_male_refugee'] ?? 0;
    $total_job_female_refugee = $row['total_job_female_refugee'] ?? 0;
    $total_job_refugee = $row['total_job_refugee'] ?? 0;
    $total_job_male_disability = $row['total_job_male_disability'] ?? 0;
    $total_job_female_disability = $row['total_job_female_disability'] ?? 0;
    $total_job_disability = $row['total_job_disability'] ?? 0;
    $total_job_male_solo_parent = $row['total_job_male_solo_parent'] ?? 0;
    $total_job_female_solo_parent = $row['total_job_female_solo_parent'] ?? 0;
    $total_job_solo_parent = $row['total_job_solo_parent'] ?? 0;
    $total_job_male_indigenous = $row['total_job_male_indigenous'] ?? 0;
    $total_job_female_indigenous = $row['total_job_female_indigenous'] ?? 0;
    $total_job_indigenous = $row['total_job_indigenous'] ?? 0;
    $avg_job_percent_low_income = $row['avg_job_percent_low_income'] ?? 0;
    $avg_job_percent_lgbtqia = $row['avg_job_percent_lgbtqia'] ?? 0;
    $avg_job_percent_refugee = $row['avg_job_percent_refugee'] ?? 0;
    $avg_job_percent_disabled = $row['avg_job_percent_disabled'] ?? 0;
    $avg_job_percent_child_solo_parent = $row['avg_job_percent_child_solo_parent'] ?? 0;
    $avg_job_percent_ips = $row['avg_job_percent_ips'] ?? 0;
}
$stmt->close();

//=========================================– 10.8.3 Access to university underrepresented groups recruit =======================================

$sql_sdg10_ppa2 = "SELECT 
                        SUM(total_rec_program) AS total_rec_program, 
                        SUM(total_points) AS total_points_ppa2 
                    FROM tb_under_groups_recruit WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa2 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa2);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg10_ppa2 = $stmt->get_result();

$total_rec_program = $total_points_ppa2 = 0;
if ($count_sdg10_ppa2 && $count_sdg10_ppa2->num_rows > 0) {
    $countRow = $count_sdg10_ppa2->fetch_assoc();
    $total_rec_program = $countRow['total_rec_program'] ?? 0;
    $total_points_ppa2 = $countRow['total_points_ppa2'] ?? 0;
}
$stmt->close();

//======================== ppa2 contents=========================
$sql_sdg10_ppa2_details = "
SELECT rec_program_id, program_title, short_description, total_cost, fund_source
FROM tb_rec_group_program WHERE sdg_ID = 10 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa2_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa2_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg10_ppa2_details_result = $stmt->get_result();

// Initialize an array to hold program details
$sdg10_ppa2_details = [];
if ($sdg10_ppa2_details_result && $sdg10_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg10_ppa2_details_result->fetch_assoc()) {
        $sdg10_ppa2_details[] = [
            'id' => $row['rec_program_id'],
            'title' => $row['program_title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=========================================– 10.8.4 Anti-Discrimination Policies=======================================

$sql_sdg10_ppa3 = "SELECT 
                        SUM(total_ppa) AS total_ppa_ppa3, 
                        SUM(total_points) AS total_points_ppa3 
                    FROM tb_anti_policies WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa3 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa3);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg10_ppa3 = $stmt->get_result();

$total_ppa_ppa3 = $total_points_ppa3 = 0;
if ($count_sdg10_ppa3 && $count_sdg10_ppa3->num_rows > 0) {
    $countRow = $count_sdg10_ppa3->fetch_assoc();
    $total_ppa_ppa3 = $countRow['total_ppa_ppa3'] ?? 0;
    $total_points_ppa3 = $countRow['total_points_ppa3'] ?? 0;
}
$stmt->close();

//======================== ppa3 contents ========================

$sql_sdg10_ppa3_details = "
SELECT content_id, title_ppa, short_description, total_cost, fund_source
FROM tb_anti_content WHERE sdg_ID = 10 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa3_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa3_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg10_ppa3_details_result = $stmt->get_result();

// Initialize an array to hold program details
$sdg10_ppa3_details = [];
if ($sdg10_ppa3_details_result && $sdg10_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg10_ppa3_details_result->fetch_assoc()) {
        $sdg10_ppa3_details[] = [
            'id' => $row['content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=========================================– 10.8.5 Campus diversity officer =======================================
// Function to get majority vote for committee existence
function getMajorityCommitteeExistence($conn, $year, $campus) {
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
    $sql = "SELECT committee_existence FROM tb_committee_existence WHERE sdg_ID = 10";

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
        $v = strtoupper(trim((string)$row['committee_existence']));
        if ($v === 'YES' || $v === 'Y') $yes++;
        elseif ($v === 'NO' || $v === 'N') $no++;
    }
    $stmt->close();

    if ($yes + $no === 0) return 'N/A';
    
    // Tie-breaking rule: if 3 no and 2 yes, then no
    if ($no === 3 && $yes === 2) return 'No';
    
    // Otherwise, majority wins (if equal, return Yes as default)
    return ($yes >= $no) ? 'Yes' : 'No';
}

// Get majority committee existence status
$committee_existence = getMajorityCommitteeExistence($conn, $selectedYear, $campus);

// Get total points for committee existence
$sql_committee_pts = "SELECT SUM(total_points) AS total_pts_commitee
                      FROM tb_committee_existence WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_committee_pts .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_committee_pts);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_committee_pts = $stmt->get_result();

$committee_pts = 0;
if ($result_committee_pts && $result_committee_pts->num_rows > 0) {
    $row = $result_committee_pts->fetch_assoc();
    $committee_pts = $row['total_pts_commitee'] ?? 0;
}
$stmt->close();

//=========================================– 10.8.6 Support for underrepresented groups (exclude PWDs) =======================================

$sql_sdg10_ppa4 = "SELECT 
    SUM(total_ppas_support_underrepresented_groups) AS total_ppas_support_underrepresented_groups,
    SUM(total_points) AS ppa4_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 10 AND subindicator_no = '10.8.6' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa4 .= " AND created_year = ?";
}

$stmt_sdg10_ppa4 = $conn->prepare($sql_sdg10_ppa4);

if (!empty($selectedYear)) {
    $stmt_sdg10_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg10_ppa4->execute();

$count_sdg10_ppa4 = $stmt_sdg10_ppa4->get_result();

$total_ppas_support_underrepresented_groups = $ppa4_total_points = 0;
if ($count_sdg10_ppa4 && $count_sdg10_ppa4->num_rows > 0) {
    $countRow = $count_sdg10_ppa4->fetch_assoc();
    $total_ppas_support_underrepresented_groups = $countRow['total_ppas_support_underrepresented_groups'] ?? 0;
    $ppa4_total_points = $countRow['ppa4_total_points'] ?? 0;
}
$stmt_sdg10_ppa4->close();

//==================================== ppa4 details ========================

$sql_sdg10_ppa4_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '10.8.6' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa4_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa4_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg10_ppa4_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg10_ppa4_details = [];
if ($sdg10_ppa4_details_result && $sdg10_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg10_ppa4_details_result->fetch_assoc()) {
        $sdg10_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=========================================– 10.8.7 Accessible facilities =======================================
$sql_facility_data = "SELECT 
                        SUM(total_facility) AS total_facility_count, 
                        SUM(total_points) AS total_facility_points 
                    FROM tb_facilities WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_facility_data .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_facility_data);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_facility_data = $stmt->get_result();

$total_facility_count = $total_facility_points = 0; // Default to 0
if ($result_facility_data && $result_facility_data->num_rows > 0) {
    $row = $result_facility_data->fetch_assoc();
    $total_facility_count = $row['total_facility_count'] ?? 0;
    $total_facility_points = $row['total_facility_points'] ?? 0;
}
$stmt->close();

//=========================================– 10.8.8 Disability support services for students and employees =======================================

$sql_sdg10_ppa5 = "SELECT 
                        SUM(total_services) AS total_services_ppa5, 
                        SUM(total_points) AS total_points_ppa5 
                    FROM tb_support_services_pwd WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa5 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa5);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_sdg10_ppa5 = $stmt->get_result();

$total_services_ppa5 = $total_points_ppa5 = 0; // Default to 0
if ($result_sdg10_ppa5 && $result_sdg10_ppa5->num_rows > 0) {
    $row = $result_sdg10_ppa5->fetch_assoc();
    $total_services_ppa5 = $row['total_services_ppa5'] ?? 0;
    $total_points_ppa5 = $row['total_points_ppa5'] ?? 0;
}
$stmt->close();


//======================== ppa5 contents ========================

$sql_sdg10_ppa5_details = "
SELECT support_dets_id, service_title, description, total_cost, fund_source
FROM tb_support_services_dets WHERE sdg_ID = 10 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa5_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa5_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg10_ppa5_details_result = $stmt->get_result();

// Initialize an array to hold service details
$sdg10_ppa5_details = [];
if ($sdg10_ppa5_details_result && $sdg10_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg10_ppa5_details_result->fetch_assoc()) {
        $sdg10_ppa5_details[] = [
            'id' => $row['support_dets_id'],
            'title' => $row['service_title'],
            'description' => $row['description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=========================================– 10.8.9 Disability access scheme =======================================
$sql_sdg10_ppa6 = "SELECT 
                        SUM(total_access) AS total_access_ppa6, 
                        SUM(total_points) AS total_points_ppa6 
                    FROM tb_disabilit_access WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa6 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa6);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_sdg10_ppa6 = $stmt->get_result();

$total_access_ppa6 = $total_points_ppa6 = 0; // Default to 0
if ($result_sdg10_ppa6 && $result_sdg10_ppa6->num_rows > 0) {
    $row = $result_sdg10_ppa6->fetch_assoc();
    $total_access_ppa6 = $row['total_access_ppa6'] ?? 0;
    $total_points_ppa6 = $row['total_points_ppa6'] ?? 0;
}
$stmt->close();


//======================== ppa6 contents ========================

$sql_sdg10_ppa6_details = "
SELECT id, title_scheme, short_description, total_cost, fund_source
FROM tb_disabilit_access_shcemes WHERE sdg_ID = 10 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa6_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa6_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg10_ppa6_details_result = $stmt->get_result();

// Initialize an array to hold scheme details
$sdg10_ppa6_details = [];
if ($sdg10_ppa6_details_result && $sdg10_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg10_ppa6_details_result->fetch_assoc()) {
        $sdg10_ppa6_details[] = [
            'id' => $row['id'],
            'title' => $row['title_scheme'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//=========================================– 10.8.10 Disability accommodation policy =======================================
$sql_sdg10_ppa7 = "SELECT 
                        SUM(total_accomodation) AS total_accommodation_ppa7, 
                        SUM(total_ppa) AS total_ppa_ppa7,
                        SUM(total_points) AS points_ppa7
                    FROM tb_disability WHERE sdg_ID = 10 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa7 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa7);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result_sdg10_ppa7 = $stmt->get_result();

$total_accommodation_ppa7 = $total_ppa_ppa7 = $total_points_ppa7 = 0; // Default to 0
if ($result_sdg10_ppa7 && $result_sdg10_ppa7->num_rows > 0) {
    $row = $result_sdg10_ppa7->fetch_assoc();
    $total_accommodation_ppa7 = $row['total_accommodation_ppa7'] ?? 0;
    $total_ppa_ppa7 = $row['total_ppa_ppa7'] ?? 0;
    $total_points_ppa7 = $row['points_ppa7']?? 0;
}
$stmt->close();

//======================== ppa7 contents ========================

$sql_sdg10_ppa7_details = "
SELECT disability_content_id, title_ppa, short_description, total_cost, fund_source
FROM tb_disability_content WHERE sdg_ID = 10 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg10_ppa7_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg10_ppa7_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg10_ppa7_details_result = $stmt->get_result();

// Initialize an array to hold PPA details
$sdg10_ppa7_details = [];
if ($sdg10_ppa7_details_result && $sdg10_ppa7_details_result->num_rows > 0) {
    while ($row = $sdg10_ppa7_details_result->fetch_assoc()) {
        $sdg10_ppa7_details[] = [
            'id' => $row['disability_content_id'],
            'title' => $row['title_ppa'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//============================== 10.8 total points ====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_eighth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS eighth_points
        FROM tb_indicator_points WHERE indicator_ID  = 66
        AND sdg_ID = 10 AND $campusCondition
    ";
} else {
    $sql_eighth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 75), 0) AS eighth_points
        FROM tb_indicator_points WHERE indicator_ID  = 66
        AND sdg_ID = 10 AND $campusCondition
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



?>