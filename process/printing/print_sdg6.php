<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountSanitation = "SELECT SUM(research_on_clean_water_sanitation) AS research_on_sanitation 
                    FROM tb_research_content 
                    WHERE sdg_ID = 6 AND created_year = 2024";

// Execute the count queries
$countResultSanitation = $conn->query($sqlCountSanitation);


// Fetch results for the counts
$total_research_on_sanitation = 0;

if ($countResultSanitation && $countResultSanitation->num_rows > 0) {
    $countRow = $countResultSanitation->fetch_assoc();
    $total_research_on_sanitation = $countRow['research_on_sanitation'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg6_research = "SELECT rc.research_on_clean_water_sanitation,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 6 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg6_research = [];

// Execute the first query
$sdg6_research_result = $conn->query($sql_sdg6_research);

// Check if there are results
if ($sdg6_research_result && $sdg6_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg6_research_result->fetch_assoc()) {
        // Store research details
        $sdg6_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg6_research_result->close();

//totalpoints

$sql_research_sanitation_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '6'";

$research_sanitation_pts_result = $conn->query($sql_research_sanitation_pts);

$total_research_sanitation_pts = 0;

if ($research_sanitation_pts_result && $research_sanitation_pts_result->num_rows > 0) {
    $row = $research_sanitation_pts_result->fetch_assoc();
    $total_research_sanitation_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_sanitation_pts_result->free();

// =========================================	6.2.1 Water consumption tracking =============================

$sql_water_consumption = "
SELECT monthly_average_water_consumption 
FROM tb_water_consumption_tracking 
WHERE created_year = 2024
";
$monthly_average_water_consumption = $conn->query($sql_water_consumption)->fetch_assoc()['monthly_average_water_consumption'] ?? [];

$sql_water_consumption = "
SELECT 
    january_water, february_water, march_water, april_water, 
    may_water, june_water, july_water, august_water, 
    september_water, october_water, november_water, december_water 
FROM tb_water_consumption_tracking 
WHERE created_year = 2024
";

$result = $conn->query($sql_water_consumption)->fetch_assoc();

$january_water = $result['january_water'] ?? [];
$february_water = $result['february_water'] ?? [];
$march_water = $result['march_water'] ?? [];
$april_water = $result['april_water'] ?? [];
$may_water = $result['may_water'] ?? [];
$june_water = $result['june_water'] ?? [];
$july_water = $result['july_water'] ?? [];
$august_water = $result['august_water'] ?? [];
$september_water = $result['september_water'] ?? [];
$october_water = $result['october_water'] ?? [];
$november_water = $result['november_water'] ?? [];
$december_water = $result['december_water'] ?? [];


$sql_drinking_water_consumption = "
SELECT 
    monthly_average_drinking_water_consumption,
    january_drinking, february_drinking, march_drinking, april_drinking, 
    may_drinking, june_drinking, july_drinking, august_drinking, 
    september_drinking, october_drinking, november_drinking, december_drinking
FROM tb_water_consumption_tracking 
WHERE created_year = 2024
";

$result = $conn->query($sql_drinking_water_consumption)->fetch_assoc();

$monthly_average_drinking_water_consumption = $result['monthly_average_drinking_water_consumption'] ?? [];

$january_drinking = $result['january_drinking'] ?? [];
$february_drinking = $result['february_drinking'] ?? [];
$march_drinking = $result['march_drinking'] ?? [];
$april_drinking = $result['april_drinking'] ?? [];
$may_drinking = $result['may_drinking'] ?? [];
$june_drinking = $result['june_drinking'] ?? [];
$july_drinking = $result['july_drinking'] ?? [];
$august_drinking = $result['august_drinking'] ?? [];
$september_drinking = $result['september_drinking'] ?? [];
$october_drinking = $result['october_drinking'] ?? [];
$november_drinking = $result['november_drinking'] ?? [];
$december_drinking = $result['december_drinking'] ?? [];


// Query to count total students
$sql_student_population = "SELECT COUNT(*) AS student_population FROM tb_stud_personal";
$result_student_population = $conn->query($sql_student_population);

// Query to count total employees
$sql_employee_population = "SELECT COUNT(*) AS employee_population FROM tb_emp_personal";
$result_employee_population = $conn->query($sql_employee_population);

$total_student_population = 0;
$total_employee_population = 0;

// Fetch student population
if ($result_student_population && $result_student_population->num_rows > 0) {
    $row = $result_student_population->fetch_assoc();
    $total_student_population = $row['student_population'];
}

// Fetch employee population
if ($result_employee_population && $result_employee_population->num_rows > 0) {
    $row = $result_employee_population->fetch_assoc();
    $total_employee_population = $row['employee_population'];
}

// Calculate total campus population
$total_campus_population = $total_student_population + $total_employee_population;

// Free result sets
$result_student_population->free();
$result_employee_population->free();

// =========================================6.2.2 Water consumption per capita =============================

$sql_water_cons_month = "
SELECT water_consumpt_capita_month AS water_consumpt_mth
FROM tb_water_consumption_capita 
WHERE created_year = 2024
";
$monthly_water_consumption = $conn->query($sql_water_cons_month)->fetch_assoc()['water_consumpt_mth'] ?? 0 ;

$sql_water_cons_annum = "
SELECT water_consumpt_capita_annum AS water_consumpt_ann
FROM tb_water_consumption_capita 
WHERE created_year = 2024
";
$annum_water_consumption = $conn->query($sql_water_cons_annum)->fetch_assoc()['water_consumpt_ann'] ?? 0 ;

$sql_water_cons_day = "
SELECT water_consumpt_capita_day AS water_consumpt_day
FROM tb_water_consumption_capita 
WHERE created_year = 2024
";
$day_water_consumption = $conn->query($sql_water_cons_day)->fetch_assoc()['water_consumpt_day'] ?? 0;

// ========================================= 6.3.1 Wastewater treatment ============================

// Query to get monthly average treated wastewater
$sql_monthly_average_treated_wastewater = "SELECT monthly_average_treated_wastewater FROM tb_wastewater_treatment WHERE created_year = 2024";
$result_monthly_average_treated_wastewater = $conn->query($sql_monthly_average_treated_wastewater);

$monthly_average_treated_wastewater = 0;
if ($result_monthly_average_treated_wastewater && $result_monthly_average_treated_wastewater->num_rows > 0) {
    $row = $result_monthly_average_treated_wastewater->fetch_assoc();
    $monthly_average_treated_wastewater = $row['monthly_average_treated_wastewater'];
}
$result_monthly_average_treated_wastewater->free();


// Query to get treated wastewater for all months
$sql_treated_wastewater = "SELECT 
    january_treated_wastewater, 
    february_treated_wastewater, 
    march_treated_wastewater, 
    april_treated_wastewater, 
    may_treated_wastewater, 
    june_treated_wastewater, 
    july_treated_wastewater, 
    august_treated_wastewater, 
    september_treated_wastewater, 
    october_treated_wastewater, 
    november_treated_wastewater, 
    december_treated_wastewater 
FROM tb_wastewater_treatment";

$result_treated_wastewater = $conn->query($sql_treated_wastewater);

$january_treated_wastewater = $february_treated_wastewater = $march_treated_wastewater = 0;
$april_treated_wastewater = $may_treated_wastewater = $june_treated_wastewater = 0;
$july_treated_wastewater = $august_treated_wastewater = $september_treated_wastewater = 0;
$october_treated_wastewater = $november_treated_wastewater = $december_treated_wastewater = 0;

if ($result_treated_wastewater && $result_treated_wastewater->num_rows > 0) {
    $row = $result_treated_wastewater->fetch_assoc();
    $january_treated_wastewater = $row['january_treated_wastewater'];
    $february_treated_wastewater = $row['february_treated_wastewater'];
    $march_treated_wastewater = $row['march_treated_wastewater'];
    $april_treated_wastewater = $row['april_treated_wastewater'];
    $may_treated_wastewater = $row['may_treated_wastewater'];
    $june_treated_wastewater = $row['june_treated_wastewater'];
    $july_treated_wastewater = $row['july_treated_wastewater'];
    $august_treated_wastewater = $row['august_treated_wastewater'];
    $september_treated_wastewater = $row['september_treated_wastewater'];
    $october_treated_wastewater = $row['october_treated_wastewater'];
    $november_treated_wastewater = $row['november_treated_wastewater'];
    $december_treated_wastewater = $row['december_treated_wastewater'];
}
$result_treated_wastewater->free();

// ========================================= 6.3.2 Preventing water system pollution ============================

// Query to get total process prevent polluted water
$sql_total_process_prevent_polluted_water = "SELECT total_process_prevent_polluted_water FROM tb_prevent_water_pollution WHERE created_year = 2024";
$result_total_process_prevent_polluted_water = $conn->query($sql_total_process_prevent_polluted_water);

$total_process_prevent_polluted_water = 0;
if ($result_total_process_prevent_polluted_water && $result_total_process_prevent_polluted_water->num_rows > 0) {
    $row = $result_total_process_prevent_polluted_water->fetch_assoc();
    $total_process_prevent_polluted_water = $row['total_process_prevent_polluted_water'];
}
$result_total_process_prevent_polluted_water->free();

// ========================================= 6.3.3 Free drinking water provided ============================

// Query to get total drinking water fountains
$sql_total_drinking_water_fountains = "SELECT total_drinking_water_fountains FROM tb_free_drinking_water WHERE created_year = 2024";
$result_total_drinking_water_fountains = $conn->query($sql_total_drinking_water_fountains);

$total_drinking_water_fountains = 0;
if ($result_total_drinking_water_fountains && $result_total_drinking_water_fountains->num_rows > 0) {
    $row = $result_total_drinking_water_fountains->fetch_assoc();
    $total_drinking_water_fountains = $row['total_drinking_water_fountains'];
}
$result_total_drinking_water_fountains->free();



// SQL query to sum the total building standards water use
$sql_sdg6_ppa1 = "SELECT SUM(total_building_standards_water_use) AS sdg6_ppa1 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 6 AND created_year = 2024";

// Execute the query
$sdg6_ppa1_result = $conn->query($sql_sdg6_ppa1);

// Fetch results
$sdg6_ppa1 = 0;

if ($sdg6_ppa1_result && $sdg6_ppa1_result->num_rows > 0) {
    $countRow = $sdg6_ppa1_result->fetch_assoc();
    $sdg6_ppa1 = $countRow['sdg6_ppa1'] ?? 0;
}


// ========================================= 6.4.1 Water reuse policy ============================

// Query to get total water reuse policies
$sql_total_water_reuse_policies = "SELECT total_water_reuse_policies FROM tb_water_reuse_policy WHERE created_year = 2024";
$result_total_water_reuse_policies = $conn->query($sql_total_water_reuse_policies);

$total_water_reuse_policies = 0;
if ($result_total_water_reuse_policies && $result_total_water_reuse_policies->num_rows > 0) {
    $row = $result_total_water_reuse_policies->fetch_assoc();
    $total_water_reuse_policies = $row['total_water_reuse_policies'];
}
$result_total_water_reuse_policies->free();


// ========================================= 6.4.2 Water reuse measurement ============================

// Query to get total water reuse policies
$sql_total_water_reuse_policies = "SELECT total_water_reuse_policies FROM tb_treated_wastewater WHERE created_year = 2024";
$result_total_water_reuse_policies = $conn->query($sql_total_water_reuse_policies);

$total_water_reuse_policies = 0;
if ($result_total_water_reuse_policies && $result_total_water_reuse_policies->num_rows > 0) {
    $row = $result_total_water_reuse_policies->fetch_assoc();
    $total_water_reuse_policies = $row['total_water_reuse_policies'];
}
$result_total_water_reuse_policies->free();

// Initialize variables
$jan_wastewater = $feb_wastewater = $mar_wastewater = $apr_wastewater = 0;
$may_wastewater = $jun_wastewater = $jul_wastewater = $aug_wastewater = 0;
$sep_wastewater = $oct_wastewater = $nov_wastewater = $dec_wastewater = 0;
$percent_wastewater_reused = 0;

// Query for January wastewater
$sql_jan = "SELECT jan_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_jan = $conn->query($sql_jan);
if ($result_jan && $result_jan->num_rows > 0) {
    $row = $result_jan->fetch_assoc();
    $jan_wastewater = $row['jan_wastewater'];
}
$result_jan->free();

// Query for February wastewater
$sql_feb = "SELECT feb_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_feb = $conn->query($sql_feb);
if ($result_feb && $result_feb->num_rows > 0) {
    $row = $result_feb->fetch_assoc();
    $feb_wastewater = $row['feb_wastewater'];
}
$result_feb->free();

// Query for March wastewater
$sql_mar = "SELECT mar_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_mar = $conn->query($sql_mar);
if ($result_mar && $result_mar->num_rows > 0) {
    $row = $result_mar->fetch_assoc();
    $mar_wastewater = $row['mar_wastewater'];
}
$result_mar->free();

// Query for April wastewater
$sql_apr = "SELECT apr_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_apr = $conn->query($sql_apr);
if ($result_apr && $result_apr->num_rows > 0) {
    $row = $result_apr->fetch_assoc();
    $apr_wastewater = $row['apr_wastewater'];
}
$result_apr->free();

// Query for May wastewater
$sql_may = "SELECT may_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_may = $conn->query($sql_may);
if ($result_may && $result_may->num_rows > 0) {
    $row = $result_may->fetch_assoc();
    $may_wastewater = $row['may_wastewater'];
}
$result_may->free();

// Query for June wastewater
$sql_jun = "SELECT jun_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_jun = $conn->query($sql_jun);
if ($result_jun && $result_jun->num_rows > 0) {
    $row = $result_jun->fetch_assoc();
    $jun_wastewater = $row['jun_wastewater'];
}
$result_jun->free();

// Query for July wastewater
$sql_jul = "SELECT jul_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_jul = $conn->query($sql_jul);
if ($result_jul && $result_jul->num_rows > 0) {
    $row = $result_jul->fetch_assoc();
    $jul_wastewater = $row['jul_wastewater'];
}
$result_jul->free();

// Query for August wastewater
$sql_aug = "SELECT aug_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_aug = $conn->query($sql_aug);
if ($result_aug && $result_aug->num_rows > 0) {
    $row = $result_aug->fetch_assoc();
    $aug_wastewater = $row['aug_wastewater'];
}
$result_aug->free();

// Query for September wastewater
$sql_sep = "SELECT sep_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_sep = $conn->query($sql_sep);
if ($result_sep && $result_sep->num_rows > 0) {
    $row = $result_sep->fetch_assoc();
    $sep_wastewater = $row['sep_wastewater'];
}
$result_sep->free();

// Query for October wastewater
$sql_oct = "SELECT oct_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_oct = $conn->query($sql_oct);
if ($result_oct && $result_oct->num_rows > 0) {
    $row = $result_oct->fetch_assoc();
    $oct_wastewater = $row['oct_wastewater'];
}
$result_oct->free();

// Query for November wastewater
$sql_nov = "SELECT nov_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_nov = $conn->query($sql_nov);
if ($result_nov && $result_nov->num_rows > 0) {
    $row = $result_nov->fetch_assoc();
    $nov_wastewater = $row['nov_wastewater'];
}
$result_nov->free();

// Query for December wastewater
$sql_dec = "SELECT dec_wastewater FROM tb_treated_wastewater WHERE created_year = 2024";
$result_dec = $conn->query($sql_dec);
if ($result_dec && $result_dec->num_rows > 0) {
    $row = $result_dec->fetch_assoc();
    $dec_wastewater = $row['dec_wastewater'];
}
$result_dec->free();

// Query for percent wastewater reused
$sql_percent = "SELECT percent_wastewater_reused FROM tb_treated_wastewater WHERE created_year = 2024";
$result_percent = $conn->query($sql_percent);
if ($result_percent && $result_percent->num_rows > 0) {
    $row = $result_percent->fetch_assoc();
    $percent_wastewater_reused = $row['percent_wastewater_reused'];
}
$result_percent->free();

// ========================================= 6.5.1 Water management educational opportunities ============================


// SQL query to sum the total building standards water use
$sql_sdg6_ppa2 = "SELECT SUM(total_water_management_education) AS sdg6_ppa2 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 6 AND created_year = 2024";

// Execute the query
$sdg6_ppa2_result = $conn->query($sql_sdg6_ppa2);

// Fetch results
$sdg6_ppa2 = 0;

if ($sdg6_ppa2_result && $sdg6_ppa2_result->num_rows > 0) {
    $countRow = $sdg6_ppa2_result->fetch_assoc();
    $sdg6_ppa2 = $countRow['sdg6_ppa2'] ?? 0;
}

// ========================================= 6.5.2 Promoting conscious water usage ============================

// SQL query to sum the total Promoting conscious water usage
$sql_sdg6_ppa3 = "SELECT SUM(total_ppas_promote_conscious_water_usage) AS sdg6_ppa3 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 6 AND created_year = 2024";

// Execute the query
$sdg6_ppa3_result = $conn->query($sql_sdg6_ppa3);

// Fetch results
$sdg6_ppa3 = 0;

if ($sdg6_ppa3_result && $sdg6_ppa3_result->num_rows > 0) {
    $countRow = $sdg6_ppa3_result->fetch_assoc();
    $sdg6_ppa3 = $countRow['sdg6_ppa3'] ?? 0;
}


// =========================================6.5.3 Off-campus water conservation support ============================

// SQL query to sum the total water conservation support
$sql_sdg6_ppa4 = "SELECT SUM(total_off_campus_water_conservation) AS sdg6_ppa4 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 6 AND created_year = 2024";

// Execute the query
$sdg6_ppa4_result = $conn->query($sql_sdg6_ppa4);

// Fetch results
$sdg6_ppa4 = 0;

if ($sdg6_ppa4_result && $sdg6_ppa4_result->num_rows > 0) {
    $countRow = $sdg6_ppa4_result->fetch_assoc();
    $sdg6_ppa4 = $countRow['sdg6_ppa4'] ?? 0;
}


// ========================================6.5.4 Sustainable water extraction on campus ============================

// SQL query to sum the total water extraction on campus
$sql_sdg6_ppa5 = "SELECT SUM(total_technology) AS sdg6_ppa5 
                    FROM tb_water_extract 
                    WHERE sdg_ID = 6 AND created_year = 2024";

// Execute the query
$sdg6_ppa5_result = $conn->query($sql_sdg6_ppa5);

// Fetch results
$sdg6_ppa5 = 0;

if ($sdg6_ppa5_result && $sdg6_ppa5_result->num_rows > 0) {
    $countRow = $sdg6_ppa5_result->fetch_assoc();
    $sdg6_ppa5 = $countRow['sdg6_ppa5'] ?? 0;
}

// ======================================== 6.5.5 Cooperation on water security ============================

// SQL query to sum the total water conservation support
$sql_sdg6_ppa6 = "SELECT SUM(total_programs_partnership_water_security) AS sdg6_ppa6 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 6 AND created_year = 2024";

// Execute the query
$sdg6_ppa6_result = $conn->query($sql_sdg6_ppa6);

// Fetch results
$sdg6_ppa6 = 0;

if ($sdg6_ppa6_result && $sdg6_ppa6_result->num_rows > 0) {
    $countRow = $sdg6_ppa6_result->fetch_assoc();
    $sdg6_ppa6 = $countRow['sdg6_ppa6'] ?? 0;
}


?>