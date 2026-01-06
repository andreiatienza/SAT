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

// Function to build campus condition for queries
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

// SQL query to count total research on poverty
$sqlCountPoverty = "SELECT SUM(research_on_poverty) AS research_on_poverty 
                    FROM tb_research_content 
                    WHERE sdg_ID = 1 AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlCountPoverty .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountPoverty);

if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}

$stmt->execute();
$countResultPoverty = $stmt->get_result();
$total_research_on_poverty = 0;
if ($countResultPoverty && $countResultPoverty->num_rows > 0) {
    $countRow = $countResultPoverty->fetch_assoc();
    $total_research_on_poverty = $countRow['research_on_poverty'] ?? 0;
}
$stmt->close();

// SQL query to count total research co-authored with LMIC
$sqlCountCoAuthoredLMIC = "SELECT SUM(research_coauthored_with_lmic) AS research_coauthored_with_lmic 
                           FROM tb_research_content 
                           WHERE sdg_ID = 1 AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlCountCoAuthoredLMIC .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountCoAuthoredLMIC);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultCoAuthoredLMIC = $stmt->get_result();
$total_research_coauthored_with_lmic = 0;
if ($countResultCoAuthoredLMIC && $countResultCoAuthoredLMIC->num_rows > 0) {
    $countRow = $countResultCoAuthoredLMIC->fetch_assoc();
    $total_research_coauthored_with_lmic = $countRow['research_coauthored_with_lmic'] ?? 0;
}
$stmt->close();

// SQL query to fetch detailed research data
$sql_sdg1_research = "SELECT rc.research_on_poverty, rc.research_coauthored_with_lmic,
    rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 1 AND " . getCampusCondition($campus, 'rc');

if (!empty($selectedYear)) {
    $sql_sdg1_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg1_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg1_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg1_research = [];
if ($sdg1_research_result && $sdg1_research_result->num_rows > 0) {
    while ($row = $sdg1_research_result->fetch_assoc()) {
        $sdg1_research[] = [
            'id' => $row['research_id'],
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

// SQL query to fetch total research poverty points
// Requirement: when filtering All Campuses (CSD), All Pablo Borbon, or All Alangilan,
// the total points should SUM across campuses (no cap). For a single campus, retain cap to 25.
if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Determine divisor based on selection
    $divisor = 1;
    if ($campus === 'CSD') {
        $divisor = 11; // all campuses
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES' || $campus === 'ALANGILAN_CAMPUSES') {
        $divisor = 4; // grouped campuses
    }

    $sql_research_poverty_pts = "SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS total_points 
                                 FROM tb_indicator_points 
                                 WHERE indicator_id  = '10' AND $campusCondition";
} else {
    $sql_research_poverty_pts = "SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS total_points 
                                 FROM tb_indicator_points 
                                 WHERE indicator_id  = '10' AND $campusCondition";
}

if (!empty($selectedYear)) {
    $sql_research_poverty_pts .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_research_poverty_pts);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$research_poverty_pts_result = $stmt->get_result();

$total_research_poverty_pts = 0;
if ($research_poverty_pts_result && $research_poverty_pts_result->num_rows > 0) {
    $row = $research_poverty_pts_result->fetch_assoc();
    $total_research_poverty_pts = $row['total_points'] ?? 0;
}
$stmt->close();



//========================================================= 1.2.1 Tuition assistance ==============================================================================

$sql_tuition_ass = "SELECT 
    SUM(overall_first_year) AS overall_first_year,
    SUM(overall_second_year) AS overall_second_year,
    SUM(overall_third_year) AS overall_third_year,
    SUM(overall_fourth_year) AS overall_fourth_year,
    SUM(overall_fifth_year) AS overall_fifth_year,
    SUM(stud_received_tuition_ass) AS stud_received_tuition_ass,
    SUM(stud_received_tuition_ass_male) AS stud_received_tuition_ass_male,
    SUM(stud_received_tuition_ass_female) AS stud_received_tuition_ass_female,
    AVG(private_funded_scholarship) AS private_funded_scholarship,
    AVG(government_funded_scholarship) AS government_funded_scholarship,
    AVG(both_scholarships) AS both_scholarships,
    AVG(other_scholarships) AS other_scholarships,
    SUM(tot_first_low_income_students) AS tot_first_low_income_students,
    SUM(first_low_income_students_male) AS first_low_income_students_male,
    SUM(first_low_income_students_female) AS first_low_income_students_female,
    SUM(tot_second_low_income_students) AS tot_second_low_income_students,
    SUM(second_low_income_students_male) AS second_low_income_students_male,
    SUM(second_low_income_students_female) AS second_low_income_students_female,
    SUM(tot_third_low_income_students) AS tot_third_low_income_students,
    SUM(third_low_income_students_male) AS third_low_income_students_male,
    SUM(third_low_income_students_female) AS third_low_income_students_female,
    SUM(tot_fourth_low_income_students) AS tot_fourth_low_income_students,
    SUM(fourth_low_income_students_male) AS fourth_low_income_students_male,
    SUM(fourth_low_income_students_female) AS fourth_low_income_students_female,
    SUM(tot_fifth_low_income_students) AS tot_fifth_low_income_students,
    SUM(fifth_low_income_students_male) AS fifth_low_income_students_male,
    SUM(fifth_low_income_students_female) AS fifth_low_income_students_female,
    SUM(tot_first_mem_4ps_students) AS tot_first_mem_4ps_students,
    SUM(first_mem_4ps_students_male) AS first_mem_4ps_students_male,
    SUM(first_mem_4ps_students_female) AS first_mem_4ps_students_female,
    SUM(tot_second_mem_4ps_students) AS tot_second_mem_4ps_students,
    SUM(second_mem_4ps_students_male) AS second_mem_4ps_students_male,
    SUM(second_mem_4ps_students_female) AS second_mem_4ps_students_female,
    SUM(tot_third_mem_4ps_students) AS tot_third_mem_4ps_students,
    SUM(third_mem_4ps_students_male) AS third_mem_4ps_students_male,
    SUM(third_mem_4ps_students_female) AS third_mem_4ps_students_female,
    SUM(tot_fourth_mem_4ps_students) AS tot_fourth_mem_4ps_students,
    SUM(fourth_mem_4ps_students_male) AS fourth_mem_4ps_students_male,
    SUM(fourth_mem_4ps_students_female) AS fourth_mem_4ps_students_female,
    SUM(tot_fifth_mem_4ps_students) AS tot_fifth_mem_4ps_students,
    SUM(fifth_mem_4ps_students_male) AS fifth_mem_4ps_students_male,
    SUM(fifth_mem_4ps_students_female) AS fifth_mem_4ps_students_female,
    AVG(low_income_private_scholarship) AS low_income_private_scholarship,
    AVG(low_income_government_scholarship) AS low_income_government_scholarship,
    AVG(low_income_both_scholarships) AS low_income_both_scholarships,
    AVG(low_income_other_scholarships) AS low_income_other_scholarships
FROM tb_tuition_ass WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_tuition_ass .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_tuition_ass = $conn->prepare($sql_tuition_ass);

if (!empty($selectedYear)) {
    $stmt_tuition_ass->bind_param("i", $selectedYear);
}

$stmt_tuition_ass->execute();
$result_tuition_ass = $stmt_tuition_ass->get_result();

// Initialize variables with default values
$overall_first_year = $overall_second_year = $overall_third_year = $overall_fourth_year = $overall_fifth_year = 0;
$stud_received_tuition_ass = $stud_received_tuition_ass_male = $stud_received_tuition_ass_female = 0;
$private_funded_scholarship = $government_funded_scholarship = $both_scholarships = $other_scholarships = 0;
$tot_first_low_income_students = $first_low_income_students_male = $first_low_income_students_female = 0;
$tot_second_low_income_students = $second_low_income_students_male = $second_low_income_students_female = 0;
$tot_third_low_income_students = $third_low_income_students_male = $third_low_income_students_female = 0;
$tot_fourth_low_income_students = $fourth_low_income_students_male = $fourth_low_income_students_female = 0;
$tot_fifth_low_income_students = $fifth_low_income_students_male = $fifth_low_income_students_female = 0;
$tot_first_mem_4ps_students = $first_mem_4ps_students_male = $first_mem_4ps_students_female = 0;
$tot_second_mem_4ps_students = $second_mem_4ps_students_male = $second_mem_4ps_students_female = 0;
$tot_third_mem_4ps_students = $third_mem_4ps_students_male = $third_mem_4ps_students_female = 0;
$tot_fourth_mem_4ps_students = $fourth_mem_4ps_students_male = $fourth_mem_4ps_students_female = 0;
$tot_fifth_mem_4ps_students = $fifth_mem_4ps_students_male = $fifth_mem_4ps_students_female = 0;
$low_income_private_scholarship = $low_income_government_scholarship = $low_income_both_scholarships = $low_income_other_scholarships = 0;

// Fetch and assign values
if ($result_tuition_ass && $row = $result_tuition_ass->fetch_assoc()) {
    $overall_first_year = $row['overall_first_year'] ?? 0;
    $overall_second_year = $row['overall_second_year'] ?? 0;
    $overall_third_year = $row['overall_third_year'] ?? 0;
    $overall_fourth_year = $row['overall_fourth_year'] ?? 0;
    $overall_fifth_year = $row['overall_fifth_year'] ?? 0;
    $stud_received_tuition_ass = $row['stud_received_tuition_ass'] ?? 0;
    $stud_received_tuition_ass_male = $row['stud_received_tuition_ass_male'] ?? 0;
    $stud_received_tuition_ass_female = $row['stud_received_tuition_ass_female'] ?? 0;
    $private_funded_scholarship = $row['private_funded_scholarship'] ?? 0;
    $government_funded_scholarship = $row['government_funded_scholarship'] ?? 0;
    $both_scholarships = $row['both_scholarships'] ?? 0;
    $other_scholarships = $row['other_scholarships'] ?? 0;
    $tot_first_low_income_students = $row['tot_first_low_income_students'] ?? 0;
    $first_low_income_students_male = $row['first_low_income_students_male'] ?? 0;
    $first_low_income_students_female = $row['first_low_income_students_female'] ?? 0;
    $tot_second_low_income_students = $row['tot_second_low_income_students'] ?? 0;
    $second_low_income_students_male = $row['second_low_income_students_male'] ?? 0;
    $second_low_income_students_female = $row['second_low_income_students_female'] ?? 0;
    $tot_third_low_income_students = $row['tot_third_low_income_students'] ?? 0;
    $third_low_income_students_male = $row['third_low_income_students_male'] ?? 0;
    $third_low_income_students_female = $row['third_low_income_students_female'] ?? 0;
    $tot_fourth_low_income_students = $row['tot_fourth_low_income_students'] ?? 0;
    $fourth_low_income_students_male = $row['fourth_low_income_students_male'] ?? 0;
    $fourth_low_income_students_female = $row['fourth_low_income_students_female'] ?? 0;
    $tot_fifth_low_income_students = $row['tot_fifth_low_income_students'] ?? 0;
    $fifth_low_income_students_male = $row['fifth_low_income_students_male'] ?? 0;
    $fifth_low_income_students_female = $row['fifth_low_income_students_female'] ?? 0;
    $tot_first_mem_4ps_students = $row['tot_first_mem_4ps_students'] ?? 0;
    $first_mem_4ps_students_male = $row['first_mem_4ps_students_male'] ?? 0;
    $first_mem_4ps_students_female = $row['first_mem_4ps_students_female'] ?? 0;
    $tot_second_mem_4ps_students = $row['tot_second_mem_4ps_students'] ?? 0;
    $second_mem_4ps_students_male = $row['second_mem_4ps_students_male'] ?? 0;
    $second_mem_4ps_students_female = $row['second_mem_4ps_students_female'] ?? 0;
    $tot_third_mem_4ps_students = $row['tot_third_mem_4ps_students'] ?? 0;
    $third_mem_4ps_students_male = $row['third_mem_4ps_students_male'] ?? 0;
    $third_mem_4ps_students_female = $row['third_mem_4ps_students_female'] ?? 0;
    $tot_fourth_mem_4ps_students = $row['tot_fourth_mem_4ps_students'] ?? 0;
    $fourth_mem_4ps_students_male = $row['fourth_mem_4ps_students_male'] ?? 0;
    $fourth_mem_4ps_students_female = $row['fourth_mem_4ps_students_female'] ?? 0;
    $tot_fifth_mem_4ps_students = $row['tot_fifth_mem_4ps_students'] ?? 0;
    $fifth_mem_4ps_students_male = $row['fifth_mem_4ps_students_male'] ?? 0;
    $fifth_mem_4ps_students_female = $row['fifth_mem_4ps_students_female'] ?? 0;
    $low_income_private_scholarship = $row['low_income_private_scholarship'] ?? 0;
    $low_income_government_scholarship = $row['low_income_government_scholarship'] ?? 0;
    $low_income_both_scholarships = $row['low_income_both_scholarships'] ?? 0;
    $low_income_other_scholarships = $row['low_income_other_scholarships'] ?? 0;
}

$stmt_tuition_ass->close();

    
//============================================== 1.2.2 Vouchers for study related expenses ========================================================

// 1.2.2 vouchers: single-campus shows exact row; campus-groups show aggregates
$total_book_voucher_students = $total_amount_voucher_students = $total_computer_voucher_students = 
$total_amount_voucher_computer = $total_school_supply_voucher_students = $total_amount_voucher_school_supply =
$total_recieved_voucher = 0;

if (!in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Single campus: fetch exact row values (no aggregation)
    $singleSql = "SELECT 
        student_book_vouchers,
        total_amount_provided_books,
        student_computer_vouchers,
        total_amount_provided_computers,
        student_school_supplies_vouchers,
        total_amount_provided_supplies,
        student_vouchers_study_expenses
        FROM tb_vouchers_study_expenses 
        WHERE sdg_ID = 1 AND campus = ?";
    if (!empty($selectedYear)) {
        $singleSql .= " AND created_year = ?";
    }
    $singleSql .= " LIMIT 1";

    $stmt = $conn->prepare($singleSql);
    if (!empty($selectedYear)) {
        $stmt->bind_param("si", $campus, $selectedYear);
    } else {
        $stmt->bind_param("s", $campus);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
        $total_book_voucher_students = (float)($row['student_book_vouchers'] ?? 0);
        $total_amount_voucher_students = (float)($row['total_amount_provided_books'] ?? 0);
        $total_computer_voucher_students = (float)($row['student_computer_vouchers'] ?? 0);
        $total_amount_voucher_computer = (float)($row['total_amount_provided_computers'] ?? 0);
        $total_school_supply_voucher_students = (float)($row['student_school_supplies_vouchers'] ?? 0);
        $total_amount_voucher_school_supply = (float)($row['total_amount_provided_supplies'] ?? 0);
        $total_recieved_voucher = (float)($row['student_vouchers_study_expenses'] ?? 0);
    }
    $stmt->close();
} else {
    // Group selections: aggregate across campuses and compute weighted percent
    // Aggregate per campus/year first to avoid row multiplication on JOINs
    $sql_book_voucher = "
    SELECT 
        SUM(vagg.student_book_vouchers) AS student_book_vouchers,
        SUM(vagg.total_amount_provided_books) AS total_amount_provided_books,
        SUM(vagg.student_computer_vouchers) AS student_computer_vouchers,
        SUM(vagg.total_amount_provided_computers) AS total_amount_provided_computers,
        SUM(vagg.student_school_supplies_vouchers) AS student_school_supplies_vouchers,
        SUM(vagg.total_amount_provided_supplies) AS total_amount_provided_supplies,
        SUM(vagg.student_vouchers_study_expenses) AS sum_percent,
        COUNT(DISTINCT vagg.campus) AS campus_count,
        CASE WHEN SUM(COALESCE(tpop.pop,0)) > 0
             THEN SUM(vagg.student_vouchers_study_expenses * COALESCE(tpop.pop,0)) / SUM(COALESCE(tpop.pop,0))
             ELSE 0 END AS weighted_voucher_percent
    FROM (
        SELECT v.campus, v.created_year,
               MAX(v.student_book_vouchers) AS student_book_vouchers,
               MAX(v.total_amount_provided_books) AS total_amount_provided_books,
               MAX(v.student_computer_vouchers) AS student_computer_vouchers,
               MAX(v.total_amount_provided_computers) AS total_amount_provided_computers,
               MAX(v.student_school_supplies_vouchers) AS student_school_supplies_vouchers,
               MAX(v.total_amount_provided_supplies) AS total_amount_provided_supplies,
               MAX(v.student_vouchers_study_expenses) AS student_vouchers_study_expenses
        FROM tb_vouchers_study_expenses v
        WHERE v.sdg_ID = 1 AND " . getCampusCondition($campus, 'v') . (
            !empty($selectedYear) ? " AND v.created_year = ?" : ""
        ) . "
        GROUP BY v.campus, v.created_year
    ) vagg
    LEFT JOIN (
        SELECT campus, created_year,
               SUM(overall_first_year + overall_second_year + overall_third_year + overall_fourth_year + overall_fifth_year) AS pop
        FROM tb_tuition_ass
        " . (!empty($selectedYear) ? " WHERE created_year = ?" : "") . "
        GROUP BY campus, created_year
    ) tpop
      ON tpop.campus = vagg.campus AND tpop.created_year = vagg.created_year
    ";
    $bindTypes = '';
    $bindValues = [];
    if (!empty($selectedYear)) { $bindTypes .= 'i'; $bindValues[] = $selectedYear; }
    if (!empty($selectedYear)) { $bindTypes .= 'i'; $bindValues[] = $selectedYear; }
    $stmt_book = $conn->prepare($sql_book_voucher);
    if (!empty($bindTypes)) { $stmt_book->bind_param($bindTypes, ...$bindValues); }
    $stmt_book->execute();
    $count_book = $stmt_book->get_result();
    if ($count_book && $count_book->num_rows > 0) {
        $countRow = $count_book->fetch_assoc();
        $total_book_voucher_students = $countRow['student_book_vouchers'] ?? 0;
        $total_amount_voucher_students = $countRow['total_amount_provided_books'] ?? 0;
        $total_computer_voucher_students = $countRow['student_computer_vouchers'] ?? 0;
        $total_amount_voucher_computer = $countRow['total_amount_provided_computers'] ?? 0;
        $total_school_supply_voucher_students = $countRow['student_school_supplies_vouchers'] ?? 0;
        $total_amount_voucher_school_supply = $countRow['total_amount_provided_supplies'] ?? 0;
        // Simple average of campus percents: sum then divide
        $sumPercent = (float)($countRow['sum_percent'] ?? 0);
        $campusCount = (int)($countRow['campus_count'] ?? 0);
        $total_recieved_voucher = ($campusCount > 0) ? ($sumPercent / $campusCount) : 0;
    }
    $stmt_book->close();
}

//=========================================== 1.2.3 Other low-income support for student ====================

$sql_sdg1_ppa1 = "SELECT SUM(total_low_income_support) AS total_low_income_support 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 1 AND subindicator_no = '1.2.3' AND $campusCondition";


if (!empty($selectedYear)) {
    $sql_sdg1_ppa1 .= " AND created_year = ?";
}

$stmt_sdg1_ppa1 = $conn->prepare($sql_sdg1_ppa1);
if (!empty($selectedYear)) {
    $stmt_sdg1_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg1_ppa1->execute();
$result_sdg1_ppa = $stmt_sdg1_ppa1->get_result();

$total_sdg1_ppa1 = 0;

if ($result_sdg1_ppa && $result_sdg1_ppa->num_rows > 0) {
    $countRow = $result_sdg1_ppa->fetch_assoc();
    $total_sdg1_ppa1 = $countRow['total_low_income_support'] ?? 0;
}
$stmt_sdg1_ppa1->close();

$sql_sdg1_ppa1_details = "
SELECT pc1.total_low_income_support,
pc1.sdg_ID, pc1.created_year, pd1.ppa_details_ID, pd1.title,
pd1.short_description, pd1.total_cost, pd1.fund_source, pd1.subindicator_no
FROM tb_ppa_contents pc1
JOIN tb_ppa_details pd1 ON pc1.ppa_contents_ID  = pd1.ppa_contents_ID 
WHERE pc1.sdg_ID = 1 AND pd1.subindicator_no = '1.2.3' AND " . getCampusCondition($campus, 'pd1') . "
";

if (!empty($selectedYear)) {
    $sql_sdg1_ppa1_details .= " AND pc1.created_year = ?";
}

$stmt_sdg1_ppa1_details = $conn->prepare($sql_sdg1_ppa1_details);
if (!empty($selectedYear)) {
    $stmt_sdg1_ppa1_details->bind_param("i", $selectedYear);
}
$stmt_sdg1_ppa1_details->execute();
$sdg1_ppa1_details_result = $stmt_sdg1_ppa1_details->get_result();

// Initialize an array to hold research details
$sdg1_ppa1_details = [];
if ($sdg1_ppa1_details_result && $sdg1_ppa1_details_result->num_rows > 0) {
    while ($row = $sdg1_ppa1_details_result->fetch_assoc()) {
        $sdg1_ppa1_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg1_ppa1_details->close();

//========================================= 1.2 Financial aid to low-income students ==================================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // For aggregate selections, average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID = 11
        AND sdg_ID = 1 AND $campusCondition
    ";
} else {
    // Single campus retains cap to 25 on combined points
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts),25), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 11
        AND sdg_ID = 1 AND $campusCondition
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


//========================================================= 1.3.1 Admission target of low-income studet ========================================================
$sql_admit_low_studs = "SELECT 
    SUM(campus_admission_low_income_studs) AS campus_admission_low_income_studs,
    SUM(total_bpa) AS total_bpa,
    SUM(total_hrm) AS total_hrm,
    SUM(total_mrm) AS total_mrm,
    SUM(total_baop) AS total_baop,
    SUM(total_bsma) AS total_bsma,
    SUM(total_bsp) AS total_bsp,
    SUM(total_bac) AS total_bac,
    SUM(total_bsei) AS total_bsei,
    SUM(total_bit_et) AS total_bit_et,
    SUM(total_bit_est) AS total_bit_est,
    SUM(total_bit_ict) AS total_bit_ict,
    SUM(total_bit_ct) AS total_bit_ct,
    SUM(total_bscs) AS total_bscs,
    SUM(total_bsit) AS total_bsit,
    SUM(total_bsee) AS total_bsee,
    SUM(total_bsem) AS total_bsem,
    SUM(total_bses) AS total_bses,
    AVG(campus_percent_low) AS campus_percent_low
FROM tb_admit_low_studs WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_admit_low_studs .= " AND created_year = ?";
}

$stmt_admit_low_studs = $conn->prepare($sql_admit_low_studs);

if (!empty($selectedYear)) {
    $stmt_admit_low_studs->bind_param("i", $selectedYear);
}

$stmt_admit_low_studs->execute();
$result_admit_low_studs = $stmt_admit_low_studs->get_result();

// Initialize variables with default values
$campus_admission_low_income_studs = $total_bpa = $total_hrm = $total_mrm = $total_baop = 0;
$total_bsma = $total_bsp = $total_bac = $total_bsei = $total_bit_et = 0;
$total_bit_est = $total_bit_ict = $total_bit_ct = $total_bscs = $total_bsit = 0;
$total_bsee = $total_bsem = $total_bses = $campus_percent_low = 0;

// Fetch and assign values
if ($result_admit_low_studs && $row = $result_admit_low_studs->fetch_assoc()) {
    $campus_admission_low_income_studs = $row['campus_admission_low_income_studs'] ?? 0;
    $total_bpa = $row['total_bpa'] ?? 0;
    $total_hrm = $row['total_hrm'] ?? 0;
    $total_mrm = $row['total_mrm'] ?? 0;
    $total_baop = $row['total_baop'] ?? 0;
    $total_bsma = $row['total_bsma'] ?? 0;
    $total_bsp = $row['total_bsp'] ?? 0;
    $total_bac = $row['total_bac'] ?? 0;
    $total_bsei = $row['total_bsei'] ?? 0;
    $total_bit_et = $row['total_bit_et'] ?? 0;
    $total_bit_est = $row['total_bit_est'] ?? 0;
    $total_bit_ict = $row['total_bit_ict'] ?? 0;
    $total_bit_ct = $row['total_bit_ct'] ?? 0;
    $total_bscs = $row['total_bscs'] ?? 0;
    $total_bsit = $row['total_bsit'] ?? 0;
    $total_bsee = $row['total_bsee'] ?? 0;
    $total_bsem = $row['total_bsem'] ?? 0;
    $total_bses = $row['total_bses'] ?? 0;
    $campus_percent_low = $row['campus_percent_low'] ?? 0;
}

$stmt_admit_low_studs->close();


//=================1.3.2 Graduation/completion targets of low-income students===============================

//================= Target graduate low income===============================

$sql_grad_low_stud = "
SELECT 
    SUM(campus_admission_low_income_studs) AS campus_admission_low_income_studs,
    SUM(total_male_low_income) AS total_male_low_income,
    SUM(total_female_low_income) AS total_female_low_income,
    SUM(total_low_income_stud) AS total_low_income_stud
FROM tb_admission_target_stud WHERE sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_grad_low_stud .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_grad_low_stud = $conn->prepare($sql_grad_low_stud);

if (!empty($selectedYear)) {
    $stmt_grad_low_stud->bind_param("i", $selectedYear);
}

$stmt_grad_low_stud->execute();
$count_grad_low_stud = $stmt_grad_low_stud->get_result();

// Fetch result
$grad_low_stud = $total_male_low_income = $total_female_low_income = $total_low_income_stud = 0;
if ($count_grad_low_stud && $count_grad_low_stud->num_rows > 0) {
    $countRow = $count_grad_low_stud->fetch_assoc();
    $grad_low_stud = $countRow['campus_admission_low_income_studs'] ?? 0;
    $total_male_low_income = $countRow['total_male_low_income'] ?? 0;
    $total_female_low_income = $countRow['total_female_low_income'] ?? 0;
    $total_low_income_stud = $countRow['total_low_income_stud'] ?? 0;
}

$stmt_grad_low_stud->close();

// Compute percentage of graduated students from low-income families
// Total graduates across all programs
$sql_total_graduates_overall = "SELECT SUM(total_graduates) AS total_graduates FROM tb_admission_program WHERE sdg_ID = 1 AND $campusCondition";
if (!empty($selectedYear)) {
    $sql_total_graduates_overall .= " AND created_year = ?";
}
$stmt_total_graduates_overall = $conn->prepare($sql_total_graduates_overall);
if (!empty($selectedYear)) {
    $stmt_total_graduates_overall->bind_param("i", $selectedYear);
}
$stmt_total_graduates_overall->execute();
$res_total_graduates_overall = $stmt_total_graduates_overall->get_result();
$total_graduates_overall = 0;
if ($res_total_graduates_overall && $row = $res_total_graduates_overall->fetch_assoc()) {
    $total_graduates_overall = (float)($row['total_graduates'] ?? 0);
}
$stmt_total_graduates_overall->close();

// Use $total_low_income_stud from earlier query as low-income graduates proxy
$percent_low_income_graduates = 0.0;
if ($total_graduates_overall > 0) {
    $percent_low_income_graduates = round(($total_low_income_stud / $total_graduates_overall) * 100, 2);
}

//=================Total number of male graduates from Bachelor of Public Administration===============================

$sql_total_addmiss_prog_bsa = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Public Administration'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_addmiss_prog_bsa .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_total_addmiss_prog_bsa = $conn->prepare($sql_total_addmiss_prog_bsa);

if (!empty($selectedYear)) {
    $stmt_total_addmiss_prog_bsa->bind_param("i", $selectedYear);
}

$stmt_total_addmiss_prog_bsa->execute();
$count_total_addmiss_prog_bsa = $stmt_total_addmiss_prog_bsa->get_result();

// Fetch result
$total_addmiss_prog_bsa = 0;
if ($count_total_addmiss_prog_bsa && $count_total_addmiss_prog_bsa->num_rows > 0) {
    $countRow = $count_total_addmiss_prog_bsa->fetch_assoc();
    $total_addmiss_prog_bsa = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_total_addmiss_prog_bsa->close();

//=================Total number of male graduates from BSBA Major in Human Resource Management===============================

$sql_total_addmiss_prog_bsba_hrm = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Science in Business Administration Major in Human Resource Management'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_addmiss_prog_bsba_hrm .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_total_addmiss_prog_bsba_hrm = $conn->prepare($sql_total_addmiss_prog_bsba_hrm);

if (!empty($selectedYear)) {
    $stmt_total_addmiss_prog_bsba_hrm->bind_param("i", $selectedYear);
}

$stmt_total_addmiss_prog_bsba_hrm->execute();
$count_total_addmiss_prog_bsba_hrm = $stmt_total_addmiss_prog_bsba_hrm->get_result();

// Fetch result
$total_addmiss_prog_bsba_hrm = 0;
if ($count_total_addmiss_prog_bsba_hrm && $count_total_addmiss_prog_bsba_hrm->num_rows > 0) {
    $countRow = $count_total_addmiss_prog_bsba_hrm->fetch_assoc();
    $total_addmiss_prog_bsba_hrm = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_total_addmiss_prog_bsba_hrm->close();

//=================Total number of male graduates from BSBA Major in Marketing Resource Management===============================

$sql_total_addmiss_prog_bsba_mrm = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Science Business Administration Major in Marketing Resource Management'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_addmiss_prog_bsba_mrm .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_total_addmiss_prog_bsba_mrm = $conn->prepare($sql_total_addmiss_prog_bsba_mrm);

if (!empty($selectedYear)) {
    $stmt_total_addmiss_prog_bsba_mrm->bind_param("i", $selectedYear);
}

$stmt_total_addmiss_prog_bsba_mrm->execute();
$count_total_addmiss_prog_bsba_mrm = $stmt_total_addmiss_prog_bsba_mrm->get_result();

// Fetch result
$total_addmiss_prog_bsba_mrm = 0;
if ($count_total_addmiss_prog_bsba_mrm && $count_total_addmiss_prog_bsba_mrm->num_rows > 0) {
    $countRow = $count_total_addmiss_prog_bsba_mrm->fetch_assoc();
    $total_addmiss_prog_bsba_mrm = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_total_addmiss_prog_bsba_mrm->close();


//=================Total number of graduates from BSBA Major in Operations Management===============================

$sql_male_addmiss_prog_bsba_om = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Science in Business Administration Major in Operations Management'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_male_addmiss_prog_bsba_om .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_male_addmiss_prog_bsba_om = $conn->prepare($sql_male_addmiss_prog_bsba_om);

if (!empty($selectedYear)) {
    $stmt_male_addmiss_prog_bsba_om->bind_param("i", $selectedYear);
}

$stmt_male_addmiss_prog_bsba_om->execute();
$count_male_addmiss_prog_bsba_om = $stmt_male_addmiss_prog_bsba_om->get_result();

// Fetch result
$total_addmiss_prog_bsba_om = 0;
if ($count_male_addmiss_prog_bsba_om && $count_male_addmiss_prog_bsba_om->num_rows > 0) {
    $countRow = $count_male_addmiss_prog_bsba_om->fetch_assoc();
    $total_addmiss_prog_bsba_om = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_male_addmiss_prog_bsba_om->close();


//=================Total number of male graduates from BS in Management Accounting===============================

$sql_total_addmiss_prog_bsma = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Science in Management Accounting'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_addmiss_prog_bsma .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_total_addmiss_prog_bsma = $conn->prepare($sql_total_addmiss_prog_bsma);

if (!empty($selectedYear)) {
    $stmt_total_addmiss_prog_bsma->bind_param("i", $selectedYear);
}

$stmt_total_addmiss_prog_bsma->execute();
$count_total_addmiss_prog_bsma = $stmt_total_addmiss_prog_bsma->get_result();

// Fetch result
$total_addmiss_prog_bsma = 0;
if ($count_total_addmiss_prog_bsma && $count_total_addmiss_prog_bsma->num_rows > 0) {
    $countRow = $count_total_addmiss_prog_bsma->fetch_assoc();
    $total_addmiss_prog_bsma = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_total_addmiss_prog_bsma->close();


//=================Total number of graduates from BS in Psychology===============================

$sql_total_addmiss_prog_bsp = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Science in Psychology'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_addmiss_prog_bsp .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_total_addmiss_prog_bsp = $conn->prepare($sql_total_addmiss_prog_bsp);

if (!empty($selectedYear)) {
    $stmt_total_addmiss_prog_bsp->bind_param("i", $selectedYear);
}

$stmt_total_addmiss_prog_bsp->execute();
$count_total_addmiss_prog_bsp = $stmt_total_addmiss_prog_bsp->get_result();

// Fetch result
$total_addmiss_prog_bsp = 0;
if ($count_total_addmiss_prog_bsp && $count_total_addmiss_prog_bsp->num_rows > 0) {
    $countRow = $count_total_addmiss_prog_bsp->fetch_assoc();
    $total_addmiss_prog_bsp = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_total_addmiss_prog_bsp->close();


//=================Total number of male graduates from BA in Communication===============================

$sql_total_addmiss_prog_bac = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Arts in Communication'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_addmiss_prog_bac .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_total_addmiss_prog_bac = $conn->prepare($sql_total_addmiss_prog_bac);

if (!empty($selectedYear)) {
    $stmt_total_addmiss_prog_bac->bind_param("i", $selectedYear);
}

$stmt_total_addmiss_prog_bac->execute();
$count_total_addmiss_prog_bac = $stmt_total_addmiss_prog_bac->get_result();

// Fetch result
$total_addmiss_prog_bac = 0;
if ($count_total_addmiss_prog_bac && $count_total_addmiss_prog_bac->num_rows > 0) {
    $countRow = $count_total_addmiss_prog_bac->fetch_assoc();
    $total_addmiss_prog_bac = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_total_addmiss_prog_bac->close();


//=================Total number of graduates from BS in Industrial Engineering===============================

$sql_total_addmiss_prog_bsie = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Science in Industrial Engineering'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_addmiss_prog_bsie .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_total_addmiss_prog_bsie = $conn->prepare($sql_total_addmiss_prog_bsie);

if (!empty($selectedYear)) {
    $stmt_total_addmiss_prog_bsie->bind_param("i", $selectedYear);
}

$stmt_total_addmiss_prog_bsie->execute();
$count_total_addmiss_prog_bsie = $stmt_total_addmiss_prog_bsie->get_result();

// Fetch result
$total_addmiss_prog_bsie = 0;
if ($count_total_addmiss_prog_bsie && $count_total_addmiss_prog_bsie->num_rows > 0) {
    $countRow = $count_total_addmiss_prog_bsie->fetch_assoc();
    $total_addmiss_prog_bsie = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_total_addmiss_prog_bsie->close();


//=================Total number of graduates from BIT in Electrical Technology===============================

$sql_male_addmiss_prog_bit_et = "
    SELECT SUM(total_graduates) AS total_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Industrial Technology - Electrical Technology'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_male_addmiss_prog_bit_et .= " AND created_year = ?";
}

// Prepare and execute query
$stmt_male_addmiss_prog_bit_et = $conn->prepare($sql_male_addmiss_prog_bit_et);

if (!empty($selectedYear)) {
    $stmt_male_addmiss_prog_bit_et->bind_param("i", $selectedYear);
}

$stmt_male_addmiss_prog_bit_et->execute();
$count_male_addmiss_prog_bit_et = $stmt_male_addmiss_prog_bit_et->get_result();

// Fetch result
$total_addmiss_prog_bit_et = 0;
if ($count_male_addmiss_prog_bit_et && $count_male_addmiss_prog_bit_et->num_rows > 0) {
    $countRow = $count_male_addmiss_prog_bit_et->fetch_assoc();
    $total_addmiss_prog_bit_et = $countRow['total_graduates_addmiss'] ?? 0;
}

$stmt_male_addmiss_prog_bit_et->close();


//=================Total number of graduates from BIT in Electronics Technology===============================

$sql_total_grad_bit_elec = "
    SELECT SUM(total_graduates) AS total_graduates
    FROM tb_admission_program WHERE program = 'Bachelor of Industrial Technology - Electronics Technology'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_grad_bit_elec .= " AND created_year = ?";
}

$stmt_total_grad_bit_elec = $conn->prepare($sql_total_grad_bit_elec);

if (!empty($selectedYear)) {
    $stmt_total_grad_bit_elec->bind_param("i", $selectedYear);
}

$stmt_total_grad_bit_elec->execute();
$result_total_grad_bit_elec = $stmt_total_grad_bit_elec->get_result();

$total_grad_bit_elec = 0;
if ($result_total_grad_bit_elec && $result_total_grad_bit_elec->num_rows > 0) {
    $row = $result_total_grad_bit_elec->fetch_assoc();
    $total_grad_bit_elec = $row['total_graduates'] ?? 0;
}

$stmt_total_grad_bit_elec->close();


//=================Total number of male graduates from BIT in Instrumental and Control Technology ===============================

$sql_total_addmiss_prog_bit_ict = "
    SELECT SUM(total_graduates) AS total_graduates
    FROM tb_admission_program WHERE program = 'Bachelor of Industrial Technology - Instrumental and Control Technology'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_addmiss_prog_bit_ict .= " AND created_year = ?";
}

$stmt_total_addmiss_prog_bit_ict = $conn->prepare($sql_total_addmiss_prog_bit_ict);

if (!empty($selectedYear)) {
    $stmt_total_addmiss_prog_bit_ict->bind_param("i", $selectedYear);
}

$stmt_total_addmiss_prog_bit_ict->execute();
$result_total_addmiss_prog_bit_ict = $stmt_total_addmiss_prog_bit_ict->get_result();

$total_addmiss_prog_bit_ict = 0;
if ($result_total_addmiss_prog_bit_ict && $result_total_addmiss_prog_bit_ict->num_rows > 0) {
    $row = $result_total_addmiss_prog_bit_ict->fetch_assoc();
    $total_addmiss_prog_bit_ict = $row['total_graduates'] ?? 0;
}

$stmt_total_addmiss_prog_bit_ict->close();


//=================Total number of male graduates from BIT in Computer Technology===============================

$sql_total_grad_bit_comp = "
    SELECT SUM(total_graduates) AS total_graduates
    FROM tb_admission_program WHERE program = 'Bachelor of Industrial Technology - Computer Technology'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_grad_bit_comp .= " AND created_year = ?";
}

$stmt_total_grad_bit_comp = $conn->prepare($sql_total_grad_bit_comp);

if (!empty($selectedYear)) {
    $stmt_total_grad_bit_comp->bind_param("i", $selectedYear);
}

$stmt_total_grad_bit_comp->execute();
$result_total_grad_bit_comp = $stmt_total_grad_bit_comp->get_result();

$total_grad_bit_comp = 0;
if ($result_total_grad_bit_comp && $result_total_grad_bit_comp->num_rows > 0) {
    $row = $result_total_grad_bit_comp->fetch_assoc();
    $total_grad_bit_comp = $row['total_graduates'] ?? 0;
}

$stmt_total_grad_bit_comp->close();


//=================Total number of male graduates from BS in Computer Science===============================

$sql_total_grad_bs_cs = "
    SELECT SUM(total_graduates) AS total_graduates
    FROM tb_admission_program WHERE program = 'Bachelor of Science in Computer Science'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_grad_bs_cs .= " AND created_year = ?";
}

$stmt_total_grad_bs_cs = $conn->prepare($sql_total_grad_bs_cs);

if (!empty($selectedYear)) {
    $stmt_total_grad_bs_cs->bind_param("i", $selectedYear);
}

$stmt_total_grad_bs_cs->execute();
$result_total_grad_bs_cs = $stmt_total_grad_bs_cs->get_result();

$total_grad_bs_cs = 0;
if ($result_total_grad_bs_cs && $result_total_grad_bs_cs->num_rows > 0) {
    $row = $result_total_grad_bs_cs->fetch_assoc();
    $total_grad_bs_cs = $row['total_graduates'] ?? 0;
}

$stmt_total_grad_bs_cs->close();


//=================Total number of male graduates from BS in Information Technology===============================

$sql_total_grad_bs_it = "
    SELECT SUM(total_graduates) AS total_graduates_it
    FROM tb_admission_program WHERE program = 'Bachelor of Science in Information Technology'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_grad_bs_it .= " AND created_year = ?";
}

$stmt_total_grad_bs_it = $conn->prepare($sql_total_grad_bs_it);

if (!empty($selectedYear)) {
    $stmt_total_grad_bs_it->bind_param("i", $selectedYear);
}

$stmt_total_grad_bs_it->execute();
$result_total_grad_bs_it = $stmt_total_grad_bs_it->get_result();

$total_grad_bs_it = 0;
if ($result_total_grad_bs_it && $result_total_grad_bs_it->num_rows > 0) {
    $row = $result_total_grad_bs_it->fetch_assoc();
    $total_grad_bs_it = $row['total_graduates_it'] ?? 0;
}

$stmt_total_grad_bs_it->close();


//=================Total number of male graduates from BSEd Major in English===============================

$sql_total_grad_bsed_eng = "
    SELECT SUM(total_graduates) AS total_graduates
    FROM tb_admission_program WHERE program = 'Bachelor of Secondary Education Major in English'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_grad_bsed_eng .= " AND created_year = ?";
}

$stmt_total_grad_bsed_eng = $conn->prepare($sql_total_grad_bsed_eng);

if (!empty($selectedYear)) {
    $stmt_total_grad_bsed_eng->bind_param("i", $selectedYear);
}

$stmt_total_grad_bsed_eng->execute();
$result_total_grad_bsed_eng = $stmt_total_grad_bsed_eng->get_result();

$total_grad_bsed_eng = 0;
if ($result_total_grad_bsed_eng && $result_total_grad_bsed_eng->num_rows > 0) {
    $row = $result_total_grad_bsed_eng->fetch_assoc();
    $total_grad_bsed_eng = $row['total_graduates'] ?? 0;
}

$stmt_total_grad_bsed_eng->close();


//=================Total number of male graduates from BSEd Major in Mathematics===============================

$sql_total_grad_bsed_math = "
    SELECT SUM(total_graduates) AS total_graduates
    FROM tb_admission_program WHERE program = 'Bachelor of Secondary Education Major in Mathematics'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_grad_bsed_math .= " AND created_year = ?";
}

$stmt_total_grad_bsed_math = $conn->prepare($sql_total_grad_bsed_math);

if (!empty($selectedYear)) {
    $stmt_total_grad_bsed_math->bind_param("i", $selectedYear);
}

$stmt_total_grad_bsed_math->execute();
$result_total_grad_bsed_math = $stmt_total_grad_bsed_math->get_result();

$total_grad_bsed_math = 0;
if ($result_total_grad_bsed_math && $result_total_grad_bsed_math->num_rows > 0) {
    $row = $result_total_grad_bsed_math->fetch_assoc();
    $total_grad_bsed_math = $row['total_graduates'] ?? 0;
}

$stmt_total_grad_bsed_math->close();


//=================Total number of male graduates from BSEd Major in Sciences===============================

$sql_total_grad_bsed_sci = "
    SELECT SUM(total_graduates) AS total_graduates
    FROM tb_admission_program WHERE program = 'Bachelor of Secondary Education Major in Sciences'
    AND sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_total_grad_bsed_sci .= " AND created_year = ?";
}

$stmt_total_grad_bsed_sci = $conn->prepare($sql_total_grad_bsed_sci);

if (!empty($selectedYear)) {
    $stmt_total_grad_bsed_sci->bind_param("i", $selectedYear);
}

$stmt_total_grad_bsed_sci->execute();
$result_total_grad_bsed_sci = $stmt_total_grad_bsed_sci->get_result();

$total_grad_bsed_sci = 0;
if ($result_total_grad_bsed_sci && $result_total_grad_bsed_sci->num_rows > 0) {
    $row = $result_total_grad_bsed_sci->fetch_assoc();
    $total_grad_bsed_sci = $row['total_graduates'] ?? 0;
}

$stmt_total_grad_bsed_sci->close();


//====================================1.3.3 Low-income student support (provided and directed by the institution)===============================

$sql_low_income = "SELECT 
    SUM(low_income_students_cut_meals) AS low_income_students_cut_meals,
    SUM(low_income_students_cut_meals_male) AS low_income_students_cut_meals_male,
    SUM(low_income_students_cut_meals_female) AS low_income_students_cut_meals_female,
    SUM(low_income_students_eat_less) AS low_income_students_eat_less,
    SUM(low_income_students_eat_less_male) AS low_income_students_eat_less_male,
    SUM(low_income_students_eat_less_female) AS low_income_students_eat_less_female,
    SUM(low_income_students_boarding_house) AS low_income_students_boarding_house,
    SUM(low_income_students_boarding_house_male) AS low_income_students_boarding_house_male,
    SUM(low_income_students_boarding_house_female) AS low_income_students_boarding_house_female,
    SUM(low_income_students_commuting) AS low_income_students_commuting,
    SUM(low_income_students_commuting_male) AS low_income_students_commuting_male,
    SUM(low_income_students_commuting_female) AS low_income_students_commuting_female,
    SUM(low_income_students_legal_ass) AS low_income_students_legal_ass,
    SUM(low_income_students_legal_male) AS low_income_students_legal_male,
    SUM(low_income_students_legal_female) AS low_income_students_legal_female
FROM tb_low_income_student_support WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_low_income .= " AND created_year = ?";
}

$stmt_low_income = $conn->prepare($sql_low_income);

if (!empty($selectedYear)) {
    $stmt_low_income->bind_param("i", $selectedYear);
}

$stmt_low_income->execute();
$result_low_income = $stmt_low_income->get_result();

// Initialize variables with default values
$low_income_students_cut_meals = $low_income_students_cut_meals_male = $low_income_students_cut_meals_female = 0;
$low_income_students_eat_less = $low_income_students_eat_less_male = $low_income_students_eat_less_female = 0;
$low_income_students_boarding_house = $low_income_students_boarding_house_male = $low_income_students_boarding_house_female = 0;
$low_income_students_commuting = $low_income_students_commuting_male = $low_income_students_commuting_female = 0;
$low_income_students_legal_ass = $low_income_students_legal_male = $low_income_students_legal_female = 0;

// Fetch and assign values
if ($result_low_income && $row = $result_low_income->fetch_assoc()) {
    $low_income_students_cut_meals = $row['low_income_students_cut_meals'] ?? 0;
    $low_income_students_cut_meals_male = $row['low_income_students_cut_meals_male'] ?? 0;
    $low_income_students_cut_meals_female = $row['low_income_students_cut_meals_female'] ?? 0;
    $low_income_students_eat_less = $row['low_income_students_eat_less'] ?? 0;
    $low_income_students_eat_less_male = $row['low_income_students_eat_less_male'] ?? 0;
    $low_income_students_eat_less_female = $row['low_income_students_eat_less_female'] ?? 0;
    $low_income_students_boarding_house = $row['low_income_students_boarding_house'] ?? 0;
    $low_income_students_boarding_house_male = $row['low_income_students_boarding_house_male'] ?? 0;
    $low_income_students_boarding_house_female = $row['low_income_students_boarding_house_female'] ?? 0;
    $low_income_students_commuting = $row['low_income_students_commuting'] ?? 0;
    $low_income_students_commuting_male = $row['low_income_students_commuting_male'] ?? 0;
    $low_income_students_commuting_female = $row['low_income_students_commuting_female'] ?? 0;
    $low_income_students_legal_ass = $row['low_income_students_legal_ass'] ?? 0;
    $low_income_students_legal_male = $row['low_income_students_legal_male'] ?? 0;
    $low_income_students_legal_female = $row['low_income_students_legal_female'] ?? 0;
}

$stmt_low_income->close();


//====================================  PPAs that supports low-income students ===============================

$sql_sdg1_ppa2 = "SELECT SUM(total_ppa) AS total_ppa, SUM(total_points) AS ppa_supp_pts
                FROM tb_low_income_student_support_pts WHERE sdg_ID = 1 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg1_ppa2 .= " AND created_year = ?";
}

$stmt_sdg1_ppa2 = $conn->prepare($sql_sdg1_ppa2);
if (!empty($selectedYear)) {
    $stmt_sdg1_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg1_ppa2->execute();
$result_sdg1_ppa2 = $stmt_sdg1_ppa2->get_result();

$total_sdg1_ppa2 = $low_inc_leagal_pts = 0;

if ($result_sdg1_ppa2 && $result_sdg1_ppa2->num_rows > 0) {
    $countRow = $result_sdg1_ppa2->fetch_assoc();
    $total_sdg1_ppa2 = $countRow['total_ppa'] ?? 0;
    $low_inc_leagal_pts = $countRow['ppa_supp_pts'] ?? 0;
}

$stmt_sdg1_ppa2->close();

$sql_sdg1_ppa2_details = "
SELECT ppa_ID, ppa_title, ppa_desc, total_cost, fund_source, created_year 
FROM tb_ppa_details_stud_support WHERE sdg_ID = 1 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg1_ppa2_details .= " AND created_year = ?";
}

$stmt_sdg1_ppa2_details = $conn->prepare($sql_sdg1_ppa2_details);
if (!empty($selectedYear)) {
    $stmt_sdg1_ppa2_details->bind_param("i", $selectedYear);
}
$stmt_sdg1_ppa2_details->execute();
$sdg1_ppa2_details_result = $stmt_sdg1_ppa2_details->get_result();

// Initialize an array to hold details
$sdg1_ppa2_details = [];
if ($sdg1_ppa2_details_result && $sdg1_ppa2_details_result->num_rows > 0) {
    while ($row = $sdg1_ppa2_details_result->fetch_assoc()) {
        $sdg1_ppa2_details[] = [
            'id' => $row['ppa_ID'],
            'title' => $row['ppa_title'],
            'description' => $row['ppa_desc'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg1_ppa2_details->close();


//========================= 1.3.4 Student Employment Have measures to track student employment to support their financial needs. ===============================

$sql_stud_employment = "SELECT 
    SUM(total_working_stud) AS total_working_stud,
    SUM(low_income_working) AS low_income_working,
    AVG(percent_low_income_working) AS percent_low_income_working,
    SUM(total_stud_assist) AS total_stud_assist,
    SUM(total_amount_stiped) AS total_amount_stiped,
    SUM(low_stud_assist) AS low_stud_assist,
    AVG(percent_low_stud_assist) AS percent_low_stud_assist
FROM tb_stud_employment WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_stud_employment .= " AND created_year = ?";
}

$stmt_stud_employment = $conn->prepare($sql_stud_employment);

if (!empty($selectedYear)) {
    $stmt_stud_employment->bind_param("i", $selectedYear);
}

$stmt_stud_employment->execute();
$result_stud_employment = $stmt_stud_employment->get_result();

// Initialize variables with default values
$total_working_stud = $low_income_working = $percent_low_income_working = 0;
$total_stud_assist = $total_amount_stiped = $low_stud_assist = $percent_low_stud_assist = 0;

// Fetch and assign values
if ($result_stud_employment && $row = $result_stud_employment->fetch_assoc()) {
    $total_working_stud = $row['total_working_stud'] ?? 0;
    $low_income_working = $row['low_income_working'] ?? 0;
    $percent_low_income_working = $row['percent_low_income_working'] ?? 0;
    $total_stud_assist = $row['total_stud_assist'] ?? 0;
    $total_amount_stiped = $row['total_amount_stiped'] ?? 0;
    $low_stud_assist = $row['low_stud_assist'] ?? 0;
    $percent_low_stud_assist = $row['percent_low_stud_assist'] ?? 0;
    
}

$stmt_stud_employment->close();

//==================================== 1.3.5 Student support from low-income countries ===================

$sql_stud_support = "SELECT 
    SUM(foreign_male) AS foreign_male,
    SUM(foreign_female) AS foreign_female,
    SUM(total_foreign) AS total_foreign,
    SUM(total_foreign_low_male) AS total_foreign_low_male,
    SUM(total_foreign_low_female) AS total_foreign_low_female,
    SUM(total_foreign_low) AS total_foreign_low,
    SUM(total_foreign_finance_male) AS total_foreign_finance_male,
    SUM(total_foreign_finance_female) AS total_foreign_finance_female,
    SUM(total_foreign_finance) AS total_foreign_finance,
    AVG(percent_study) AS percent_study,
    AVG(percent_finance) AS percent_finance,
    SUM(total_grants) AS total_grants,
    GROUP_CONCAT(DISTINCT NULLIF(list_scholarship, '') SEPARATOR ', ') AS list_scholarship
FROM tb_stud_support WHERE $campusCondition";

if (!empty($selectedYear)) {
    $sql_stud_support .= " AND created_year = ?";
}

$stmt_stud_support = $conn->prepare($sql_stud_support);

if (!empty($selectedYear)) {
    $stmt_stud_support->bind_param("i", $selectedYear);
}

$stmt_stud_support->execute();
$result_stud_support = $stmt_stud_support->get_result();

// Initialize variables with default values
$foreign_male = $foreign_female = $total_foreign_stud = $total_foreign_low_male = $total_foreign_low_female = $total_foreign_stud_low = 
$total_foreign_finance_male = $total_foreign_finance_female = $total_foreign_low_scholar = $percent_study = $percent_finance = $total_grants = 
$list_scholarship = 0;

// Fetch and assign values
if ($result_stud_support && $row = $result_stud_support->fetch_assoc()) {
    $foreign_male = $row['foreign_male'] ?? 0;
    $foreign_female = $row['foreign_female'] ?? 0;
    $total_foreign_stud = $row['total_foreign'] ?? 0;
    $total_foreign_low_male = $row['total_foreign_low_male'] ?? 0;
    $total_foreign_low_female = $row['total_foreign_low_female'] ?? 0;
    $total_foreign_stud_low = $row['total_foreign_low'] ?? 0;
    $total_foreign_finance_male = $row['total_foreign_finance_male'] ?? 0;
    $total_foreign_finance_female = $row['total_foreign_finance_female'] ?? 0;
    $total_foreign_low_scholar = $row['total_foreign_finance'] ?? 0;
    $percent_study = $row['percent_study'] ?? 0;
    $percent_finance = $row['percent_finance'] ?? 0;
    $total_grants = $row['total_grants'] ?? 0;
    $list_scholarship = $row['list_scholarship'] ?? 0;
    
}

$stmt_stud_support->close();

//==============================  Universityanti-poverty programmes points =====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 15
        AND sdg_ID = 1 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 25), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 15
        AND sdg_ID = 1 AND $campusCondition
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



//==================================== 1.4.1 Local Start-Up Assistance==============================

$sql_sdg1_ppa3 = "SELECT SUM(total_assistance_startup) AS total_assistance_startup,
                    SUM(total_points) as ppa3_points
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 1 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg1_ppa3 .= " AND created_year = ?";
}

$stmt_sdg1_ppa3 = $conn->prepare($sql_sdg1_ppa3);
if (!empty($selectedYear)) {
    $stmt_sdg1_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg1_ppa3->execute();
$result_sdg1_ppa3 = $stmt_sdg1_ppa3->get_result();

$total_sdg1_ppa3 = $ppa3_pts = 0;

if ($result_sdg1_ppa3 && $result_sdg1_ppa3->num_rows > 0) {
    $countRow = $result_sdg1_ppa3->fetch_assoc();
    $total_sdg1_ppa3 = $countRow['total_assistance_startup'] ?? 0;
    $ppa3_pts = $countRow['ppa3_points'] ?? 0;
}
$stmt_sdg1_ppa3->close();

$sql_sdg1_ppa3_details = "SELECT pc.total_assistance_startup,
    pc.sdg_ID, pc.created_year, pd.ppa_details_ID, pd.title,
    pd.short_description, pd.total_cost, pd.fund_source
    FROM tb_ppa_contents pc
    JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID 
    WHERE pc.sdg_ID = 1  AND pd.subindicator_no = '1.4.1' AND " . getCampusCondition($campus, 'pc') . "
";

if (!empty($selectedYear)) {
    $sql_sdg1_ppa3_details .= " AND pc.created_year = ?";
}

$stmt_sdg1_ppa3_details = $conn->prepare($sql_sdg1_ppa3_details);
if (!empty($selectedYear)) {
    $stmt_sdg1_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg1_ppa3_details->execute();
$sdg1_ppa3_details_result = $stmt_sdg1_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg1_ppa3_details = [];
if ($sdg1_ppa3_details_result && $sdg1_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg1_ppa3_details_result->fetch_assoc()) {
        $sdg1_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg1_ppa3_details->close();

//==================================== 1.4.2 Local Start-up Financial Assistance ====================================================

$sql_local_startup_assistance = "SELECT 
    SUM(total_startups) AS total_startups,
    SUM(total_amount) AS total_amount,
    GROUP_CONCAT(DISTINCT NULLIF(fund_source, '') SEPARATOR ', ') AS fund_source,
    GROUP_CONCAT(DISTINCT NULLIF(list_startups, '') SEPARATOR ', ') AS list_startups
FROM tb_local_startup_financial WHERE sdg_ID = 1 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_local_startup_assistance .= " AND created_year = ?";
}

$stmt_local_startup_assistance = $conn->prepare($sql_local_startup_assistance);
if (!empty($selectedYear)) {
    $stmt_local_startup_assistance->bind_param("i", $selectedYear);
}
$stmt_local_startup_assistance->execute();
$result_local_startup_assistance = $stmt_local_startup_assistance->get_result();

$total_local_startup_assistance = $total_financial_assistance = $fund_source = $list_startups = 0;

if ($result_local_startup_assistance && $result_local_startup_assistance->num_rows > 0) {
    $countRow = $result_local_startup_assistance->fetch_assoc();
    $total_local_startup_assistance = $countRow['total_startups'] ?? 0;
    $total_financial_assistance = $countRow['total_amount'] ?? 0 ;
    $fund_source = $countRow ['fund_source'] ?? 0;
    $list_startups = $countRow['list_startups'] ?? 0;

}
$stmt_local_startup_assistance->close();


//==================================== 1.4.3 Programmes for services access (extension services) ====================================================

$sql_sdg1_ppa4_query = "SELECT SUM(total_ppas_community_access) AS total_ppas_community_access
FROM tb_ppa_contents WHERE sdg_ID = 1 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg1_ppa4_query .= " AND created_year = ?";
}

$stmt_sdg1_ppa4 = $conn->prepare($sql_sdg1_ppa4_query);
if (!empty($selectedYear)) {
    $stmt_sdg1_ppa4->bind_param("i", $selectedYear);
}
$stmt_sdg1_ppa4->execute();
$result_sdg1_ppa4 = $stmt_sdg1_ppa4->get_result();

$total_sdg1_ppa4 = $ppa4_pts = 0;

if ($result_sdg1_ppa4 && $result_sdg1_ppa4->num_rows > 0) {
    $countRow = $result_sdg1_ppa4->fetch_assoc();
    $total_sdg1_ppa4 = $countRow['total_ppas_community_access'] ?? 0;
     $ppa4_pts = $countRow['ppa4_points'] ?? 0;
}
$stmt_sdg1_ppa4->close();

$sql_sdg1_ppa4_details = "SELECT pc.total_ppas_community_access,
    pc.sdg_ID, pc.created_year, pd.ppa_details_ID, pd.title,
    pd.short_description, pd.total_cost, pd.fund_source
    FROM tb_ppa_contents pc
    JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID 
    WHERE pc.sdg_ID = 1 AND pd.subindicator_no = '1.4.3' AND " . getCampusCondition($campus, 'pc') . "
";

if (!empty($selectedYear)) {
    $sql_sdg1_ppa4_details .= " AND pc.created_year = ?";
}

$stmt_sdg1_ppa4_details = $conn->prepare($sql_sdg1_ppa4_details);
if (!empty($selectedYear)) {
    $stmt_sdg1_ppa4_details->bind_param("i", $selectedYear);
}
$stmt_sdg1_ppa4_details->execute();
$sdg1_ppa4_details_result = $stmt_sdg1_ppa4_details->get_result();

// Initialize an array to hold the details
$sdg1_ppa4_details = [];
if ($sdg1_ppa4_details_result && $sdg1_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg1_ppa4_details_result->fetch_assoc()) {
        $sdg1_ppa4_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg1_ppa4_details->close();

//========================================= 1.4 total points =====================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID = 16
        AND sdg_ID = 1 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 40
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 40), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID = 16
        AND sdg_ID = 1 AND $campusCondition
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


//==================================== 1.5.1 Participation in policy addressing poverty ====================================================

$sql_total_participation = "
SELECT SUM(pagg.num_participation) AS total_participation
FROM (
    SELECT campus, created_year, MAX(number_participation) AS num_participation
    FROM tb_participation_policy
    WHERE sdg_ID = 1 AND $campusCondition" . (!empty($selectedYear) ? " AND created_year = ?" : "") . "
    GROUP BY campus, created_year
) pagg
";

$stmt_total_participation = $conn->prepare($sql_total_participation);
if (!empty($selectedYear)) {
    $stmt_total_participation->bind_param("i", $selectedYear);
}
$stmt_total_participation->execute();
$result_total_participation = $stmt_total_participation->get_result();

$total_participation = 0;

if ($result_total_participation && $result_total_participation->num_rows > 0) {
    $countRow = $result_total_participation->fetch_assoc();
    $total_participation = $countRow['total_participation'] ?? 0;

}
$stmt_total_participation->close();

//==========level participation
$sql_level_participation = "SELECT GROUP_CONCAT(DISTINCT NULLIF(level_participation, '') SEPARATOR ', ') AS level_participation FROM tb_participation_policy WHERE sdg_ID = 1 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_level_participation .= " AND created_year = ?";
}

$stmt_level_participation = $conn->prepare($sql_level_participation);
if (!empty($selectedYear)) {
    $stmt_level_participation->bind_param("i", $selectedYear);
}
$stmt_level_participation->execute();
$result_level_participation = $stmt_level_participation->get_result();

$level_participation = "";

if ($result_level_participation && $result_level_participation->num_rows > 0) {
    $countRow = $result_level_participation->fetch_assoc();
    $level_participation = $countRow['level_participation'] ?? "";
}
$stmt_level_participation->close();


//============================= 1.5 totall points ===============================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_last_points = "
        SELECT ROUND(COALESCE(SUM(points) + SUM(admin_pts), 0) / $divisor, 2) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 17
        AND sdg_ID = 1 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 10
    $sql_last_points = "
        SELECT COALESCE(LEAST(SUM(points) + SUM(admin_pts), 10), 0) AS last_points
        FROM tb_indicator_points WHERE indicator_ID  = 17
        AND sdg_ID = 1 AND $campusCondition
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