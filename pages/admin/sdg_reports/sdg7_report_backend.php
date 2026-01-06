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

$sqlCountEnergy = "SELECT SUM(research_on_clean_energy) AS research_on_energy
                    FROM tb_research_content 
                    WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlCountEnergy .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlCountEnergy);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultEnergy = $stmt->get_result();
$total_research_on_energy = 0;
if ($countResultEnergy && $countResultEnergy->num_rows > 0) {
    $countRow = $countResultEnergy->fetch_assoc();
    $total_research_on_energy = $countRow['research_on_energy'] ?? 0;

}
$stmt->close();

// SQL query to fetch detailed research data for SDG 7
$sql_sdg7_research = "SELECT rc.research_on_clean_energy,
    rc.sdg_ID, rc.created_year, r.research_id, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 7 AND " . getCampusCondition($campus, 'rc');

if (!empty($selectedYear)) {
    $sql_sdg7_research .= " AND rc.created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_research);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg7_research_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg7_research = [];
if ($sdg7_research_result && $sdg7_research_result->num_rows > 0) {
    while ($row = $sdg7_research_result->fetch_assoc()) {
        $sdg7_research[] = [
            'id' => $row['research_id'],
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}
$stmt->close();

//================================ research points =================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_first_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 44
        AND sdg_ID = 7 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_first_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS first_points
        FROM tb_indicator_points WHERE indicator_ID  = 44
        AND sdg_ID = 7 AND $campusCondition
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


//============================= 7.2.1 Energy-efficient renovation and building ===================
$sqlEmpRenovation = "SELECT SUM(total_renovation) AS total_renovation, SUM(total_ppa) AS sdg7_total_ppa1, SUM(total_points) AS ppa1_total_points 
FROM tb_emp_renovation WHERE sdg_ID = '7' AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlEmpRenovation .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlEmpRenovation);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultRenovation = $stmt->get_result();
$total_renovation = $total_sdg7_ppa1 = $total_points_ppa1 = 0;
if ($countResultRenovation && $countResultRenovation->num_rows > 0) {
    $countRow = $countResultRenovation->fetch_assoc();
    $total_renovation = $countRow['total_renovation'] ?? 0;
    $total_sdg7_ppa1 = $countRow['sdg7_total_ppa1'] ?? 0;
    $total_points_ppa1 = $countRow['ppa1_total_points'] ?? 0;
}
$stmt->close();

//================ PPA 1 contents
$sql_sdg7_ppa1 = "SELECT content_id, ppa_title, short_decsription, total_cost, fund_source 
FROM tb_emp_renovation_content WHERE sdg_ID = '7' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa1 .= " AND created_year = ?";
}

$stmt_sdg7_ppa1 = $conn->prepare($sql_sdg7_ppa1);
if (!empty($selectedYear)) {
    $stmt_sdg7_ppa1->bind_param("i", $selectedYear);
}
$stmt_sdg7_ppa1->execute();
$sdg7_ppa1_result = $stmt_sdg7_ppa1->get_result();

// Initialize an array to hold PPA details
$sdg7_ppa1_details = [];
if ($sdg7_ppa1_result && $sdg7_ppa1_result->num_rows > 0) {
    while ($row = $sdg7_ppa1_result->fetch_assoc()) {
        $sdg7_ppa1_details[] = [
            'id' => $row['content_id'],
            'ppa_title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg7_ppa1->close();


//=============================7.2.2 Upgrade buildings to higher energy efficiency===================

$sql_sdg7_ppa2 = "SELECT SUM(total_plan) AS sdg7_total_plan, SUM(total_ppa) AS sdg7_total_ppa2, SUM(total_points) AS sdg7_total_points_ppa2 
FROM tb_efficiency_upgrade WHERE sdg_ID = '7' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa2 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa2);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultEfficiency = $stmt->get_result();
$total_sdg7_plan = $total_sdg7_ppa2 = $total_sdg7_points_ppa2 = 0;
if ($countResultEfficiency && $countResultEfficiency->num_rows > 0) {
    $countRow = $countResultEfficiency->fetch_assoc();
    $total_sdg7_plan = $countRow['sdg7_total_plan'] ?? 0;
    $total_sdg7_ppa2 = $countRow['sdg7_total_ppa2'] ?? 0;
    $total_sdg7_points_ppa2 = $countRow['sdg7_total_points_ppa2'] ?? 0;
}
$stmt->close();

//================ PPA 2 contents
$sql_sdg7_ppa2 = "SELECT content_id, ppa_title, short_decsription, total_cost, fund_source 
FROM tb_efficiency_upgrade_content WHERE sdg_ID = '7' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa2 .= " AND created_year = ?";
}

$stmt_sdg7_ppa2 = $conn->prepare($sql_sdg7_ppa2);
if (!empty($selectedYear)) {
    $stmt_sdg7_ppa2->bind_param("i", $selectedYear);
}
$stmt_sdg7_ppa2->execute();
$sdg7_ppa2_result = $stmt_sdg7_ppa2->get_result();

// Initialize an array to hold PPA details
$sdg7_ppa2_details = [];
if ($sdg7_ppa2_result && $sdg7_ppa2_result->num_rows > 0) {
    while ($row = $sdg7_ppa2_result->fetch_assoc()) {
        $sdg7_ppa2_details[] = [
            'id' => $row['content_id'],
            'ppa_title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg7_ppa2->close();

//=============================7.2.3 Carbon reduction and emission process===================

$sql_sdg7_ppa3 = "SELECT SUM(total_ppas_reduce_co2_emissions) AS total_ppas_reduce_co2_emissions,
    SUM(total_points) AS ppa3_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 7 AND subindicator_no = '7.2.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa3 .= " AND created_year = ?";
}

$stmt_sdg7_ppa3 = $conn->prepare($sql_sdg7_ppa3);

if (!empty($selectedYear)) {
    $stmt_sdg7_ppa3->bind_param("i", $selectedYear);
}
$stmt_sdg7_ppa3->execute();

$count_sdg7_ppa3 = $stmt_sdg7_ppa3->get_result();

$total_ppas_reduce_co2_emissions = $ppa3_total_points = 0;
if ($count_sdg7_ppa3 && $count_sdg7_ppa3->num_rows > 0) {
    $countRow = $count_sdg7_ppa3->fetch_assoc();
    $total_ppas_reduce_co2_emissions = $countRow['total_ppas_reduce_co2_emissions'] ?? 0;
    $ppa3_total_points = $countRow['ppa3_total_points'] ?? 0;
}
$stmt_sdg7_ppa3->close();

//==================================== ppa contents ========================

$sql_sdg7_ppa3_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '7.2.3' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa3_details .= " AND created_year = ?";
}

$stmt_sdg7_ppa3_details = $conn->prepare($sql_sdg7_ppa3_details);
if (!empty($selectedYear)) {
    $stmt_sdg7_ppa3_details->bind_param("i", $selectedYear);
}
$stmt_sdg7_ppa3_details->execute();
$sdg7_ppa3_details_result = $stmt_sdg7_ppa3_details->get_result();

// Initialize an array to hold research details
$sdg7_ppa3_details = [];
if ($sdg7_ppa3_details_result && $sdg7_ppa3_details_result->num_rows > 0) {
    while ($row = $sdg7_ppa3_details_result->fetch_assoc()) {
        $sdg7_ppa3_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt_sdg7_ppa3_details->close();

//==================================== 7.2.4 Plan to reduce energy consumption =======================================

$sqlEnergyReduction = "SELECT 
    SUM(last_year_consumption) AS last_year_consumption, 
    SUM(current_year_consumption) AS current_year_consumption, 
    AVG(percentage_change) AS percentage_change, 
    SUM(target_reduction) AS target_reduction, 
    SUM(total_points) AS total_points 
FROM tb_plan_reduce_energy WHERE sdg_ID = '7' AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlEnergyReduction .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlEnergyReduction);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultEnergy = $stmt->get_result();

$last_year_consumption = $current_year_consumption = $percentage_change = $target_reduction = $plans_cons_total_points = 0;
if ($countResultEnergy && $countResultEnergy->num_rows > 0) {
    $countRow = $countResultEnergy->fetch_assoc();
    $last_year_consumption = $countRow['last_year_consumption'] ?? 0;
    $current_year_consumption = $countRow['current_year_consumption'] ?? 0;
    $percentage_change = $countRow['percentage_change'] ?? 0;
    $target_reduction = $countRow['target_reduction'] ?? 0;
    $plans_cons_total_points = $countRow['total_points'] ?? 0;
}
$stmt->close();

//==================================== 7.2.5 Energy wasted identification =======================================

$sqlEnergyAudit = "SELECT 
    COUNT(CASE WHEN energy_audit = 'Yes' OR energy_audit = 'yes' OR energy_audit = 'YES' THEN 1 END) as yes_count,
    COUNT(CASE WHEN energy_audit = 'No' OR energy_audit = 'no' OR energy_audit = 'NO' THEN 1 END) as no_count,
    SUM(total_points) AS total_points 
FROM tb_energy_waste_indetification WHERE sdg_ID = '7' AND $campusCondition";

if (!empty($selectedYear)) {
    $sqlEnergyAudit .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlEnergyAudit);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultAudit = $stmt->get_result();

$energy_audit = "";
$energy_audit_total_points = 0;
if ($countResultAudit && $countResultAudit->num_rows > 0) {
    $countRow = $countResultAudit->fetch_assoc();
    $yes_count = $countRow['yes_count'] ?? 0;
    $no_count = $countRow['no_count'] ?? 0;
    
    // Determine majority based on rules: majority wins, tie = Yes, but if 3 No and 2 Yes = No
    if ($yes_count > $no_count) {
        $energy_audit = "Yes";
    } elseif ($no_count > $yes_count) {
        $energy_audit = "No";
    } else {
        // Tie case
        if ($no_count == 3 && $yes_count == 2) {
            $energy_audit = "No";
        } else {
            $energy_audit = "Yes";
        }
    }
    
    $energy_audit_total_points = $countRow['total_points'] ?? 0;
}
$stmt->close();

//======================================== 7.2.6 Divestment Policy =======================================

$sql_sdg7_ppa4 = "SELECT SUM(total_policy) AS total_policy, SUM(total_ppa) AS total_ppa, SUM(total_points) AS ppa4_total_points
FROM tb_divestment WHERE sdg_ID = '7' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa4 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa4);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg7_ppa4 = $stmt->get_result();

$total_policy = $total_ppa_policy = $total_points_ppa4 = 0;
if ($count_sdg7_ppa4 && $count_sdg7_ppa4->num_rows > 0) {
    $countRow = $count_sdg7_ppa4->fetch_assoc();
    $total_policy = $countRow['total_policy'] ?? 0;
    $total_ppa_policy = $countRow['total_ppa'] ?? 0;
    $total_points_ppa4 = $countRow['ppa4_total_points'] ?? 0;
}
$stmt->close();

//==================================== ppa contents ========================
$sql_sdg7_ppa4_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_divestment_content WHERE sdg_ID = '7' AND $campusCondition
";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa4_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa4_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg7_ppa4_details_result = $stmt->get_result();

// Initialize an array to hold research details
$sdg7_ppa4_details = [];
if ($sdg7_ppa4_details_result && $sdg7_ppa4_details_result->num_rows > 0) {
    while ($row = $sdg7_ppa4_details_result->fetch_assoc()) {
        $sdg7_ppa4_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 7.2 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_second_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 45
        AND sdg_ID = 7 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_second_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS second_points
        FROM tb_indicator_points WHERE indicator_ID  = 45
        AND sdg_ID = 7 AND $campusCondition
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

//==================================== 7.3.1 Total energy used ========================

$en_jan = $en_feb = $en_mar = $en_apr = $en_may = $en_jun = 0;
$en_jul = $en_aug = $en_sep = $en_oct = $en_nov = $en_dec = 0;
$energy_ay_mth = 0;

$sql = "SELECT SUM(en_jan) as en_jan, SUM(en_feb) as en_feb, SUM(en_mar) as en_mar, SUM(en_apr) as en_apr, SUM(en_may) as en_may, SUM(en_jun) as en_jun, 
SUM(en_jul) as en_jul, SUM(en_aug) as en_aug, SUM(en_sep) as en_sep, SUM(en_oct) as en_oct, SUM(en_nov) as en_nov, SUM(en_dec) as en_dec, 
AVG(energy_ay_mth) as energy_ay_mth 
FROM tb_energy_used WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    $en_jan = $row['en_jan'] ?? 0;
    $en_feb = $row['en_feb'] ?? 0;
    $en_mar = $row['en_mar'] ?? 0;
    $en_apr = $row['en_apr'] ?? 0;
    $en_may = $row['en_may'] ?? 0;
    $en_jun = $row['en_jun'] ?? 0;
    $en_jul = $row['en_jul'] ?? 0;
    $en_aug = $row['en_aug'] ?? 0;
    $en_sep = $row['en_sep'] ?? 0;
    $en_oct = $row['en_oct'] ?? 0;
    $en_nov = $row['en_nov'] ?? 0;
    $en_dec = $row['en_dec'] ?? 0;
    $energy_ay_mth = $row['energy_ay_mth'] ?? 0;
}

$stmt->close();

$total_energy_consumption = $en_jan + $en_feb + $en_mar + $en_apr + 
                            $en_may + $en_jun + $en_jul + $en_aug + 
                            $en_sep + $en_oct + $en_nov + $en_dec;


//==================================== 7.3.2.1 (Electricity Consumption) ========================

$january_electricity = $february_electricity = $march_electricity = $april_electricity = 0;
$may_electricity = $june_electricity = $july_electricity = $august_electricity = 0;
$september_electricity = $october_electricity = $november_electricity = $december_electricity = 0;
$electricity_percentage = $electricity_consumption_per_capita_month = $electricity_consumption_per_capita_annum = 0;
$monthly_average_electricity = $elec_total_points = 0;

$sql = "SELECT 
            SUM(january_electricity) as january_electricity, SUM(february_electricity) as february_electricity, SUM(march_electricity) as march_electricity, SUM(april_electricity) as april_electricity, 
            SUM(may_electricity) as may_electricity, SUM(june_electricity) as june_electricity, SUM(july_electricity) as july_electricity, SUM(august_electricity) as august_electricity, 
            SUM(september_electricity) as september_electricity, SUM(october_electricity) as october_electricity, SUM(november_electricity) as november_electricity, SUM(december_electricity) as december_electricity, 
            AVG(electricity_percentage) as electricity_percentage, AVG(electricity_consumption_per_capita_month) as electricity_consumption_per_capita_month, 
            AVG(electricity_consumption_per_capita_annum) as electricity_consumption_per_capita_annum, AVG(monthly_average_electricity) as monthly_average_electricity, SUM(total_points) as total_points 
        FROM tb_electricity_consumption WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    $january_electricity = $row['january_electricity'] ?? 0;
    $february_electricity = $row['february_electricity'] ?? 0;
    $march_electricity = $row['march_electricity'] ?? 0;
    $april_electricity = $row['april_electricity'] ?? 0;
    $may_electricity = $row['may_electricity'] ?? 0;
    $june_electricity = $row['june_electricity'] ?? 0;
    $july_electricity = $row['july_electricity'] ?? 0;
    $august_electricity = $row['august_electricity'] ?? 0;
    $september_electricity = $row['september_electricity'] ?? 0;
    $october_electricity = $row['october_electricity'] ?? 0;
    $november_electricity = $row['november_electricity'] ?? 0;
    $december_electricity = $row['december_electricity'] ?? 0;
    $electricity_percentage = $row['electricity_percentage'] ?? 0;
    $electricity_consumption_per_capita_month = $row['electricity_consumption_per_capita_month'] ?? 0;
    $electricity_consumption_per_capita_annum = $row['electricity_consumption_per_capita_annum'] ?? 0;
    $monthly_average_electricity = $row['monthly_average_electricity'] ?? 0;
    $elec_total_points = $row['total_points'] ?? 0;
}

$stmt->close();

//=======================campus population ======================
$sql_water_tracking = "
SELECT SUM(campus_population) AS campus_population FROM tb_water_consumption_tracking WHERE sdg_ID = 6 AND $campusCondition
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

$campus_population = 0;

if ($result_water_tracking && $result_water_tracking->num_rows > 0) {
    $countRow = $result_water_tracking->fetch_assoc();
    $campus_population = $countRow['campus_population'] ?? 0;
}

$stmt_water_tracking->close();
//=============================== Student Population ==============================================

$sql_stud_pop = "SELECT COUNT(*) as student_pop FROM tb_stud_personal";

if (!empty($selectedYear)) {
    $sql_stud_pop .= " WHERE created_year = ?";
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

$sql_emp_pop = "SELECT COUNT(*) as emp_pop FROM tb_emp_personal";

if (!empty($selectedYear)) {
    $sql_emp_pop .= " WHERE created_year = ?";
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

//==================================== 7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption) ========================

$sqlTotalVehicles = "SELECT SUM(total_vehicles) AS total_vehicles 
FROM tb_campus_owned_vehicle_count WHERE sdg_ID = 7 AND $campusCondition
";

if (!empty($selectedYear)) {
    $sqlTotalVehicles .= " AND created_year = ?";
}

$stmt = $conn->prepare($sqlTotalVehicles);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$countResultVehicles = $stmt->get_result();

$total_vehicles = 0;
if ($countResultVehicles && $countResultVehicles->num_rows > 0) {
    $countRow = $countResultVehicles->fetch_assoc();
    $total_vehicles = $countRow['total_vehicles'] ?? 0;
}
$stmt->close();

//===============================Total number of approved and served vehicle requests=====================================================

$january = $february = $march = $april = 0;
$may = $june = $july = $august = 0;
$september = $october = $november = $december = 0;

// Get vehicle requests data grouped by vehicle type
$vehicle_requests_data = [];
$sql = "SELECT 
            SUM(january) as january, SUM(february) as february, SUM(march) as march, SUM(april) as april,
            SUM(may) as may, SUM(june) as june, SUM(july) as july, SUM(august) as august,
            SUM(september) as september, SUM(october) as october, SUM(november) as november, SUM(december) as december,
            vehicle_desc, vehicle_category
        FROM tb_campus_owned_vehicle WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql .= " AND created_year = ?";
}

// Always group by vehicle_desc and vehicle_category to combine similar vehicles across campuses
$sql .= " GROUP BY vehicle_desc, vehicle_category ORDER BY vehicle_category, vehicle_desc";

$stmt = $conn->prepare($sql);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vehicle_requests_data[] = [
            'vehicle_desc' => $row['vehicle_desc'] ?? 'Unknown',
            'vehicle_category' => $row['vehicle_category'] ?? 'Unknown',
            'january' => $row['january'] ?? 0,
            'february' => $row['february'] ?? 0,
            'march' => $row['march'] ?? 0,
            'april' => $row['april'] ?? 0,
            'may' => $row['may'] ?? 0,
            'june' => $row['june'] ?? 0,
            'july' => $row['july'] ?? 0,
            'august' => $row['august'] ?? 0,
            'september' => $row['september'] ?? 0,
            'october' => $row['october'] ?? 0,
            'november' => $row['november'] ?? 0,
            'december' => $row['december'] ?? 0
        ];
    }
}

$stmt->close();

// Calculate totals for backward compatibility
if (!empty($vehicle_requests_data)) {
    foreach ($vehicle_requests_data as $vehicle) {
        $january += $vehicle['january'];
        $february += $vehicle['february'];
        $march += $vehicle['march'];
        $april += $vehicle['april'];
        $may += $vehicle['may'];
        $june += $vehicle['june'];
        $july += $vehicle['july'];
        $august += $vehicle['august'];
        $september += $vehicle['september'];
        $october += $vehicle['october'];
        $november += $vehicle['november'];
        $december += $vehicle['december'];
    }
}

//===============================Total number of fuel consumption=====================================================

$jan_fuel = $feb_fuel = $mar_fuel = $apr_fuel = 0;
$may_fuel = $jun_fuel = $jul_fuel = $aug_fuel = 0;
$sep_fuel = $oct_fuel = $nov_fuel = $dec_fuel = $fuel_percent = 0;

// Get fuel consumption data grouped by vehicle type
$fuel_consumption_data = [];
$sql = "SELECT 
            SUM(january) as january, SUM(february) as february, SUM(march) as march, SUM(april) as april,
            SUM(may) as may, SUM(june) as june, SUM(july) as july, SUM(august) as august,
            SUM(september) as september, SUM(october) as october, SUM(november) as november, SUM(december) as december,
            vehicle_desc, vehicle_category
        FROM tb_fuel_consumption WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql .= " AND created_year = ?";
}

// Always group by vehicle_desc and vehicle_category to combine similar vehicles across campuses
$sql .= " GROUP BY vehicle_desc, vehicle_category ORDER BY vehicle_category, vehicle_desc";

$stmt = $conn->prepare($sql);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $fuel_consumption_data[] = [
            'vehicle_desc' => $row['vehicle_desc'] ?? 'Unknown',
            'vehicle_category' => $row['vehicle_category'] ?? 'Unknown',
            'january' => $row['january'] ?? 0,
            'february' => $row['february'] ?? 0,
            'march' => $row['march'] ?? 0,
            'april' => $row['april'] ?? 0,
            'may' => $row['may'] ?? 0,
            'june' => $row['june'] ?? 0,
            'july' => $row['july'] ?? 0,
            'august' => $row['august'] ?? 0,
            'september' => $row['september'] ?? 0,
            'october' => $row['october'] ?? 0,
            'november' => $row['november'] ?? 0,
            'december' => $row['december'] ?? 0
        ];
    }
}

$stmt->close();

// Calculate totals for backward compatibility
if (!empty($fuel_consumption_data)) {
    foreach ($fuel_consumption_data as $vehicle) {
        $jan_fuel += $vehicle['january'];
        $feb_fuel += $vehicle['february'];
        $mar_fuel += $vehicle['march'];
        $apr_fuel += $vehicle['april'];
        $may_fuel += $vehicle['may'];
        $jun_fuel += $vehicle['june'];
        $jul_fuel += $vehicle['july'];
        $aug_fuel += $vehicle['august'];
        $sep_fuel += $vehicle['september'];
        $oct_fuel += $vehicle['october'];
        $nov_fuel += $vehicle['november'];
        $dec_fuel += $vehicle['december'];
    }
}

$total_fuel_consumption = $jan_fuel + $feb_fuel + $mar_fuel + $apr_fuel + 
                          $may_fuel + $jun_fuel + $jul_fuel + $aug_fuel + 
                          $sep_fuel + $oct_fuel + $nov_fuel + $dec_fuel;

//=============================== percent of the campus total energy consumption was used as fuel for campus-owned vehicles=====================================================

$percent_total_en_fuel = ($total_energy_consumption > 0)
    ? round(($total_fuel_consumption/$total_energy_consumption) *100, 2)
    : 0;

$fuel_percent = $percent_total_en_fuel;

//===============================Total number of private vehicles=====================================================

$jan_private = $feb_private = $mar_private = $apr_private = 0;
$may_private = $jun_private = $jul_private = $aug_private = 0;
$sep_private = $oct_private = $nov_private = $dec_private = 0;

$sql = "SELECT 
            SUM(january) as january, SUM(february) as february, SUM(march) as march, SUM(april) as april, 
            SUM(may) as may, SUM(june) as june, SUM(july) as july, SUM(august) as august, 
            SUM(september) as september, SUM(october) as october, SUM(november) as november, SUM(december) as december
        FROM tb_private_vehicles 
        WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    $jan_private = $row['january'] ?? 0;
    $feb_private = $row['february'] ?? 0;
    $mar_private = $row['march'] ?? 0;
    $apr_private = $row['april'] ?? 0;
    $may_private = $row['may'] ?? 0;
    $jun_private = $row['june'] ?? 0;
    $jul_private = $row['july'] ?? 0;
    $aug_private = $row['august'] ?? 0;
    $sep_private = $row['september'] ?? 0;
    $oct_private = $row['october'] ?? 0;
    $nov_private = $row['november'] ?? 0;
    $dec_private = $row['december'] ?? 0;
}

$stmt->close();


//==================================== 7.3.3 Energy from renewable sources ========================

//==================================== Total solar electricity generated: (monthly) ========================

//=============================== Fetch Solar Energy Data =====================================================

$ave_solar_energy = $monthly_avg_solar_usage = 0;
$jan_solar_gen = $feb_solar_gen = $mar_solar_gen = $apr_solar_gen = 0;
$may_solar_gen = $jun_solar_gen = $jul_solar_gen = $aug_solar_gen = 0;
$sep_solar_gen = $oct_solar_gen = $nov_solar_gen = $dec_solar_gen = 0;
$jan_solar_usage = $feb_solar_usage = $mar_solar_usage = $apr_solar_usage = 0;
$may_solar_usage = $jun_solar_usage = $jul_solar_usage = $aug_solar_usage = 0;
$sep_solar_usage = $oct_solar_usage = $nov_solar_usage = $dec_solar_usage = 0;
$en_use_renew = $en_non_renew = $en_solar_points= 0;

$sql = "SELECT 
            SUM(january_solar_generation + february_solar_generation + march_solar_generation + april_solar_generation + 
                may_solar_generation + june_solar_generation + july_solar_generation + august_solar_generation + 
                september_solar_generation + october_solar_generation + november_solar_generation + december_solar_generation) / 12 as ave_solar_energy, 
            SUM(january_solar_generation) as january_solar_generation, SUM(february_solar_generation) as february_solar_generation, SUM(march_solar_generation) as march_solar_generation, SUM(april_solar_generation) as april_solar_generation, 
            SUM(may_solar_generation) as may_solar_generation, SUM(june_solar_generation) as june_solar_generation, SUM(july_solar_generation) as july_solar_generation, SUM(august_solar_generation) as august_solar_generation, 
            SUM(september_solar_generation) as september_solar_generation, SUM(october_solar_generation) as october_solar_generation, SUM(november_solar_generation) as november_solar_generation, SUM(december_solar_generation) as december_solar_generation, 
            SUM(january_solar_usage) as january_solar_usage, SUM(february_solar_usage) as february_solar_usage, SUM(march_solar_usage) as march_solar_usage, SUM(april_solar_usage) as april_solar_usage, 
            SUM(may_solar_usage) as may_solar_usage, SUM(june_solar_usage) as june_solar_usage, SUM(july_solar_usage) as july_solar_usage, SUM(august_solar_usage) as august_solar_usage, 
            SUM(september_solar_usage) as september_solar_usage, SUM(october_solar_usage) as october_solar_usage, SUM(november_solar_usage) as november_solar_usage, SUM(december_solar_usage) as december_solar_usage, 
            SUM(january_solar_usage + february_solar_usage + march_solar_usage + april_solar_usage + 
                may_solar_usage + june_solar_usage + july_solar_usage + august_solar_usage + 
                september_solar_usage + october_solar_usage + november_solar_usage + december_solar_usage) / 12 as monthly_avg_solar_usage, 
            SUM(energy_use_renew) as energy_use_renew, SUM(energy_use_non_renew) as energy_use_non_renew, SUM(total_points) as total_points
        FROM tb_solar_energy_data WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    $ave_solar_energy = $row['ave_solar_energy'] ?? 0;
    $jan_solar_gen = $row['january_solar_generation'] ?? 0;
    $feb_solar_gen = $row['february_solar_generation'] ?? 0;
    $mar_solar_gen = $row['march_solar_generation'] ?? 0;
    $apr_solar_gen = $row['april_solar_generation'] ?? 0;
    $may_solar_gen = $row['may_solar_generation'] ?? 0;
    $jun_solar_gen = $row['june_solar_generation'] ?? 0;
    $jul_solar_gen = $row['july_solar_generation'] ?? 0;
    $aug_solar_gen = $row['august_solar_generation'] ?? 0;
    $sep_solar_gen = $row['september_solar_generation'] ?? 0;
    $oct_solar_gen = $row['october_solar_generation'] ?? 0;
    $nov_solar_gen = $row['november_solar_generation'] ?? 0;
    $dec_solar_gen = $row['december_solar_generation'] ?? 0;

    $jan_solar_usage = $row['january_solar_usage'] ?? 0;
    $feb_solar_usage = $row['february_solar_usage'] ?? 0;
    $mar_solar_usage = $row['march_solar_usage'] ?? 0;
    $apr_solar_usage = $row['april_solar_usage'] ?? 0;
    $may_solar_usage = $row['may_solar_usage'] ?? 0;
    $jun_solar_usage = $row['june_solar_usage'] ?? 0;
    $jul_solar_usage = $row['july_solar_usage'] ?? 0;
    $aug_solar_usage = $row['august_solar_usage'] ?? 0;
    $sep_solar_usage = $row['september_solar_usage'] ?? 0;
    $oct_solar_usage = $row['october_solar_usage'] ?? 0;
    $nov_solar_usage = $row['november_solar_usage'] ?? 0;
    $dec_solar_usage = $row['december_solar_usage'] ?? 0;

    $monthly_avg_solar_usage = $row['monthly_avg_solar_usage'] ?? 0;
    
    $en_use_renew = $row['energy_use_renew'] ?? 0;
    $en_non_renew = $row['energy_use_non_renew'] ?? 0;
    
    // Calculate percentages for energy source contribution
    $total_energy = $en_use_renew + $en_non_renew;
    if ($total_energy > 0) {
        $en_use_renew = ($en_use_renew / $total_energy) * 100;
        $en_non_renew = ($en_non_renew / $total_energy) * 100;
    } else {
        $en_use_renew = 0;
        $en_non_renew = 0;
    }
    
    $en_solar_points = $row['total_points'] ?? 0;
}

$stmt->close();

//==================================== 7.3 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_third_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 46
        AND sdg_ID = 7 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_third_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS third_points
        FROM tb_indicator_points WHERE indicator_ID  = 46
        AND sdg_ID = 7 AND $campusCondition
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

//==================================== 7.4.1 Local community outreach for energy efficiency ========================

$sql_sdg7_ppa5 = "SELECT SUM(total_ppas_energy_efficiency_clean_energy) AS ppas_energy_efficiency_clean_energy,
    SUM(total_points) AS ppa5_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 7 AND subindicator_no = '7.4.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa5 .= " AND created_year = ?";
}

$stmt_sdg7_ppa5 = $conn->prepare($sql_sdg7_ppa5);

if (!empty($selectedYear)) {
    $stmt_sdg7_ppa5->bind_param("i", $selectedYear);
}
$stmt_sdg7_ppa5->execute();

$count_sdg7_ppa5 = $stmt_sdg7_ppa5->get_result();

$ppas_energy_efficiency_clean_energy = $ppa5_total_points = 0;
if ($count_sdg7_ppa5 && $count_sdg7_ppa5->num_rows > 0) {
    $countRow = $count_sdg7_ppa5->fetch_assoc();
    $ppas_energy_efficiency_clean_energy = $countRow['ppas_energy_efficiency_clean_energy'] ?? 0;
    $ppa5_total_points = $countRow['ppa5_total_points'] ?? 0;
}
$stmt_sdg7_ppa5->close();

//==================================== ppa details ========================

$sql_sdg7_ppa5_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '7.4.1' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa5_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa5_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg7_ppa5_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg7_ppa5_details = [];
if ($sdg7_ppa5_details_result && $sdg7_ppa5_details_result->num_rows > 0) {
    while ($row = $sdg7_ppa5_details_result->fetch_assoc()) {
        $sdg7_ppa5_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//==================================== 7.4.2 100% renewable energy pledge ========================

$sql_sdg7_ppa6 = "SELECT 
    COUNT(CASE WHEN engagement_activities = 'Yes' OR engagement_activities = 'yes' OR engagement_activities = 'YES' THEN 1 END) as yes_count,
    COUNT(CASE WHEN engagement_activities = 'No' OR engagement_activities = 'no' OR engagement_activities = 'NO' THEN 1 END) as no_count,
    SUM(total_ppa) AS total_ppa, 
    SUM(total_points) AS total_points 
FROM tb_renewable_pledge WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa6 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa6);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg7_ppa6 = $stmt->get_result();

$engagement_activities = "";
$total_ppa6 = $total_points_ppa6 = 0;
if ($count_sdg7_ppa6 && $count_sdg7_ppa6->num_rows > 0) {
    $countRow = $count_sdg7_ppa6->fetch_assoc();
    $yes_count = $countRow['yes_count'] ?? 0;
    $no_count = $countRow['no_count'] ?? 0;
    
    // Determine majority based on rules: majority wins, tie = Yes, but if 3 No and 2 Yes = No
    if ($yes_count > $no_count) {
        $engagement_activities = "Yes";
    } elseif ($no_count > $yes_count) {
        $engagement_activities = "No";
    } else {
        // Tie case
        if ($no_count == 3 && $yes_count == 2) {
            $engagement_activities = "No";
        } else {
            $engagement_activities = "Yes";
        }
    }
    
    $total_ppa6 = $countRow['total_ppa'] ?? 0;
    $total_points_ppa6 = $countRow['total_points'] ?? 0;
}
$stmt->close();

//==================================== ppa details ========================

$sql_sdg7_ppa6_details = "
SELECT content_id, ppa_title, short_decsription, total_cost, fund_source
FROM tb_renewable_pledge_content WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa6_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa6_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg7_ppa6_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg7_ppa6_details = [];
if ($sdg7_ppa6_details_result && $sdg7_ppa6_details_result->num_rows > 0) {
    while ($row = $sdg7_ppa6_details_result->fetch_assoc()) {
        $sdg7_ppa6_details[] = [
            'id' => $row['content_id'],
            'title' => $row['ppa_title'],
            'description' => $row['short_decsription'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 7.4.3 Energy efficiency services for industry ========================

$sql_sdg7_ppa7 = "SELECT SUM(total_energy_efficiency_services_industry) AS total_energy_efficiency_services_industry,
    SUM(total_points) AS ppa7_total_points
    FROM tb_ppa_contents
    WHERE sdg_ID = 7 AND subindicator_no = '7.4.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa7 .= " AND created_year = ?";
}

$stmt_sdg7_ppa7 = $conn->prepare($sql_sdg7_ppa7);

if (!empty($selectedYear)) {
    $stmt_sdg7_ppa7->bind_param("i", $selectedYear);
}
$stmt_sdg7_ppa7->execute();

$count_sdg7_ppa7 = $stmt_sdg7_ppa7->get_result();

$total_energy_efficiency_services_industry = $ppa7_total_points = 0;
if ($count_sdg7_ppa7 && $count_sdg7_ppa7->num_rows > 0) {
    $countRow = $count_sdg7_ppa7->fetch_assoc();
    $total_energy_efficiency_services_industry = $countRow['total_energy_efficiency_services_industry'] ?? 0;
    $ppa7_total_points = $countRow['ppa7_total_points'] ?? 0;
}
$stmt_sdg7_ppa7->close();


//==================================== ppa details ========================


$sql_sdg7_ppa7_details = "
SELECT ppa_details_ID, title, short_description, total_cost, fund_source
FROM tb_ppa_details
WHERE subindicator_no = '7.4.3' AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa7_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa7_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg7_ppa7_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg7_ppa7_details = [];
if ($sdg7_ppa7_details_result && $sdg7_ppa7_details_result->num_rows > 0) {
    while ($row = $sdg7_ppa7_details_result->fetch_assoc()) {
        $sdg7_ppa7_details[] = [
            'id' => $row['ppa_details_ID'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 7.4.4 Policy development for clean energy technology ========================

$sql_sdg7_ppa8 = "SELECT SUM(total_assistance_prov) AS total_assistance_prov, SUM(total_points) AS ppa8_total_points 
FROM tb_clean_energy_tech WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa8 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa8);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg7_ppa8 = $stmt->get_result();

$total_assistance_prov = $total_points_ppa8 = 0;
if ($count_sdg7_ppa8 && $count_sdg7_ppa8->num_rows > 0) {
    $countRow = $count_sdg7_ppa8->fetch_assoc();
    $total_assistance_prov = $countRow['total_assistance_prov'] ?? 0;
    $total_points_ppa8 = $countRow['ppa8_total_points'] ?? 0;
}
$stmt->close();


//==================================== ppa details ========================

$sql_sdg7_ppa8_details = "
SELECT cln_tech_id, title, short_description, total_cost, fund_source
FROM tb_clean_tech_details WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa8_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa8_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg7_ppa8_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg7_ppa8_details = [];
if ($sdg7_ppa8_details_result && $sdg7_ppa8_details_result->num_rows > 0) {
    while ($row = $sdg7_ppa8_details_result->fetch_assoc()) {
        $sdg7_ppa8_details[] = [
            'id' => $row['cln_tech_id'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();

//==================================== 7.4.5 Assistance to low-carbon innovation ========================
$sql_sdg7_ppa9 = "SELECT SUM(total_assist_lowcarb) AS total_assist_lowcarb, SUM(total_points) AS ppa9_total_points 
FROM tb_lowcarb_innovation WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa9 .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa9);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$count_sdg7_ppa9 = $stmt->get_result();

$total_assist_lowcarb = $total_points_ppa9 = 0;
if ($count_sdg7_ppa9 && $count_sdg7_ppa9->num_rows > 0) {
    $countRow = $count_sdg7_ppa9->fetch_assoc();
    $total_assist_lowcarb = $countRow['total_assist_lowcarb'] ?? 0;
    $total_points_ppa9 = $countRow['ppa9_total_points'] ?? 0;
}
$stmt->close();


//==================================== ppa details ========================

$sql_sdg7_ppa9_details = "
SELECT lowcarb_inno_idets_id, title, short_description, total_cost, fund_source
FROM tb_lowcarb_inno_details WHERE sdg_ID = 7 AND $campusCondition";

if (!empty($selectedYear)) {
    $sql_sdg7_ppa9_details .= " AND created_year = ?";
}

$stmt = $conn->prepare($sql_sdg7_ppa9_details);
if (!empty($selectedYear)) {
    $stmt->bind_param("i", $selectedYear);
}
$stmt->execute();
$sdg7_ppa9_details_result = $stmt->get_result();

// Initialize an array to hold details
$sdg7_ppa9_details = [];
if ($sdg7_ppa9_details_result && $sdg7_ppa9_details_result->num_rows > 0) {
    while ($row = $sdg7_ppa9_details_result->fetch_assoc()) {
        $sdg7_ppa9_details[] = [
            'id' => $row['lowcarb_inno_idets_id'],
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}
$stmt->close();


//==================================== 7.4 Total Points ========================

if (in_array($campus, ['CSD', 'PABLO_BORBON_CAMPUSES', 'ALANGILAN_CAMPUSES'])) {
    // Aggregate selections: average across campuses (no cap)
    $divisor = ($campus === 'CSD') ? 11 : 4;
    $sql_fourth_points = "
        SELECT ROUND(COALESCE(SUM(points + admin_pts), 0) / $divisor, 2) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 47
        AND sdg_ID = 7 AND $campusCondition
    ";
} else {
    // Single campus: cap combined points at 25
    $sql_fourth_points = "
        SELECT COALESCE(LEAST(SUM(points + admin_pts), 25), 0) AS fourth_points
        FROM tb_indicator_points WHERE indicator_ID  = 47
        AND sdg_ID = 7 AND $campusCondition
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
 
// ======================================== 7.5.1 Number of students with access to electricity ============================

$sql_student_access_electricity = "
SELECT SUM(total_students) AS total_students, AVG(percentage_access) AS percentage_access 
FROM tb_student_access_electricity WHERE $campusCondition AND sdg_ID = 7
";

if (! empty($selectedYear)) {
$sql_student_access_electricity .= " AND created_year = ?";
}

$stmt_student_access_electricity = $conn->prepare($sql_student_access_electricity);
if (! empty($selectedYear)) {
$stmt_student_access_electricity->bind_param("i", $selectedYear);
}
$stmt_student_access_electricity->execute();
$count_student_access_electricity = $stmt_student_access_electricity->get_result();

$total_students = $percentage_access = 0;
if ($count_student_access_electricity && $count_student_access_electricity->num_rows > 0) {
$countRow  = $count_student_access_electricity->fetch_assoc();
$total_students = $countRow['total_students'] ?? 0;
$percentage_access = $countRow['percentage_access'] ?? 0;

}
$stmt_student_access_electricity->close();

    
// ======================================== 7.5.2 Number of employees with access to electricity ============================

$sql_employee_access_electricity = "
SELECT SUM(total_employees) AS total_employees, AVG(percentage_access) AS percentage_access 
FROM tb_employee_access_electricity WHERE $campusCondition AND sdg_ID = 7
";

if (! empty($selectedYear)) {
$sql_employee_access_electricity .= " AND created_year = ?";
}

$stmt_employee_access_electricity = $conn->prepare($sql_employee_access_electricity);
if (! empty($selectedYear)) {
$stmt_employee_access_electricity->bind_param("i", $selectedYear);
}
$stmt_employee_access_electricity->execute();
$count_employee_access_electricity = $stmt_employee_access_electricity->get_result();

$total_employees = $emp_percentage_access = 0;
if ($count_employee_access_electricity && $count_employee_access_electricity->num_rows > 0) {
$countRow  = $count_employee_access_electricity->fetch_assoc();
$total_employees = $countRow['total_employees'] ?? 0;
$emp_percentage_access = $countRow['percentage_access'] ?? 0;

}
$stmt_employee_access_electricity->close();
    
    
?>