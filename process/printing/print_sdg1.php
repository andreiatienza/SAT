<?php
require_once '../../process/server/conn.php';

// Get the selected year from the form (default to the current year)
$selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? (int) $_GET['year'] : date("Y");


// SQL query to count total research on poverty
$sqlCountPoverty = "SELECT SUM(research_on_poverty) AS research_on_poverty 
                    FROM tb_research_content 
                    WHERE sdg_ID = 1 AND created_year = 2024";

// SQL query to count total research co-authored with low or lower-middle income countries
$sqlCountCoAuthoredLMIC = "SELECT SUM(research_coauthored_with_lmic) AS research_coauthored_with_lmic 
                           FROM tb_research_content 
                           WHERE sdg_ID = 1 AND created_year = 2024"; 

// Execute the count queries
$countResultPoverty = $conn->query($sqlCountPoverty);
$countResultCoAuthoredLMIC = $conn->query($sqlCountCoAuthoredLMIC);

// Fetch results for the counts
$total_research_on_poverty = 0;
$total_research_coauthored_with_lmic = 0;

if ($countResultPoverty && $countResultPoverty->num_rows > 0) {
    $countRow = $countResultPoverty->fetch_assoc();
    $total_research_on_poverty = $countRow['research_on_poverty'] ?? 0;
}

if ($countResultCoAuthoredLMIC && $countResultCoAuthoredLMIC->num_rows > 0) {
    $countRow = $countResultCoAuthoredLMIC->fetch_assoc();
    $total_research_coauthored_with_lmic = $countRow['research_coauthored_with_lmic'] ?? 0;
}

// SQL query to fetch detailed research data
$sql_sdg1_research = "SELECT rc.research_on_poverty, rc.research_coauthored_with_lmic,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 1 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg1_research = [];

// Execute the first query
$sdg1_research_result = $conn->query($sql_sdg1_research);

// Check if there are results
if ($sdg1_research_result && $sdg1_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg1_research_result->fetch_assoc()) {
        // Store research details
        $sdg1_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}



//total points 
$sql_research_poverty_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '1'";

$research_poverty_pts_result = $conn->query($sql_research_poverty_pts);

$total_research_poverty_pts = 0;

if ($research_poverty_pts_result && $research_poverty_pts_result->num_rows > 0) {
    $row = $research_poverty_pts_result->fetch_assoc();
    $total_research_poverty_pts = $row['total_points'];
}

// Free the result set
$research_poverty_pts_result->free();

//========================================================= 1.2.1 Tuition assistance ==============================================================================

$sql_student_population = "SELECT COUNT(*) as student_population
FROM tb_stud_personal";

$student_population = $conn->query($sql_student_population);

$total_student_population = 0;

if ($student_population && $student_population->num_rows > 0) {
    $row = $student_population->fetch_assoc();
    $total_student_population = $row['student_population'];
}

// Close the result set
$student_population->free();


$sql_total_male_stud = "SELECT COUNT(*) as male_population
FROM tb_stud_personal
WHERE sex = 'Male'";

$male_count = $conn->query($sql_total_male_stud);

$total_male_pop = 0;

if ($male_count && $male_count->num_rows > 0) {
    $row = $male_count->fetch_assoc();
    $total_male_pop = $row['male_population'];
}

// Close the result set
$male_count->free();


$sql_total_female_stud = "SELECT COUNT(*) as female_population
FROM tb_stud_personal
WHERE sex = 'Female'";

$female_count = $conn->query($sql_total_female_stud);

$total_female_pop = 0;

if ($female_count && $female_count->num_rows > 0) {
    $row = $female_count->fetch_assoc();
    $total_female_pop = $row['female_population'];
}

// Close the result set
$female_count->free();



$sqlFirst = "SELECT COUNT(*) as first_population
FROM tb_stud_personal 
WHERE year = 'First Year'";

// Execute the count query
$first_count = $conn->query($sqlFirst);

// Initialize a variable to hold the count
$total_first_pop = 0;

// Check if the count query returned a result
if ($first_count && $first_count->num_rows > 0) {
    $row = $first_count->fetch_assoc();
    $total_first_pop = $row['first_population'];
}

// Close the result set
$first_count->free();


// Second Year Population

$sqlSecond = "SELECT COUNT(*) as second_population
FROM tb_stud_personal 
WHERE year = 'Second Year'";

// Execute the count query
$second_count = $conn->query($sqlSecond);

// Initialize a variable to hold the count
$total_second_pop = 0;

// Check if the count query returned a result
if ($second_count && $second_count->num_rows > 0) {
    $row = $second_count->fetch_assoc();
    $total_second_pop = $row['second_population'];
}

// Close the result set
$second_count->free();


// Third Year Population

$sqlThird = "SELECT COUNT(*) as third_population
FROM tb_stud_personal 
WHERE year = 'Third Year'";

// Execute the count query
$third_count = $conn->query($sqlThird);

// Initialize a variable to hold the count
$total_third_pop = 0;

// Check if the count query returned a result
if ($third_count && $third_count->num_rows > 0) {
    $row = $third_count->fetch_assoc();
    $total_third_pop = $row['third_population'];
}

// Close the result set
$third_count->free();


// Fourth Year Population-----------------

$sqlFourth = "SELECT COUNT(*) as fourth_population FROM tb_stud_personal WHERE year = 'Fourth Year'";
// Execute the count query 
$fourth_count = $conn->query($sqlFourth);
// Initialize a variable to hold the count 
$total_fourth_pop = 0;
// Check if the count query returned a result 
if ($fourth_count && $fourth_count->num_rows > 0) {
    $row = $fourth_count->fetch_assoc();
    $total_fourth_pop = $row['fourth_population'];
}
// Close the result set 
$fourth_count->free();

// Fourth Year Population-----------------

$sqlFifth = "SELECT COUNT(*) as fifth_population FROM tb_stud_personal WHERE year = 'Fifth Year'";
// Execute the count query 
$fifth_count = $conn->query($sqlFifth);
// Initialize a variable to hold the count 
$total_fifth_pop = 0;
// Check if the count query returned a result 
if ($fifth_count && $fifth_count->num_rows > 0) {
    $row = $fifth_count->fetch_assoc();
    $total_fifth_pop = $row['fifth_population'];
}
// Close the result set 
$fifth_count->free();


//total number of student with tuition assistance
$sql_stud_tuition_ass = "SELECT COUNT(*) as total_tuition_ass FROM tb_stud_financial WHERE schor_recep = 'Yes'";

// Execute the count query 
$stud_tuition_ass_count = $conn->query($sql_stud_tuition_ass);
// Initialize a variable to hold the count 
$total_stud_tuition_ass = 0;
// Check if the count query returned a result 
if ($stud_tuition_ass_count && $stud_tuition_ass_count->num_rows > 0) {
    $row = $stud_tuition_ass_count->fetch_assoc();
    $total_stud_tuition_ass = $row['total_tuition_ass'];
}
// Close the result set 
$stud_tuition_ass_count->free();


$sql_male_tuition_ass = "
    SELECT COUNT(*) as male_tuition_ass
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.schor_recep = 'Yes' AND p.sex = 'Male'
";

$male_tuition_ass_count = $conn->query($sql_male_tuition_ass);
$total_male_tuition_ass = 0;

if ($male_tuition_ass_count && $male_tuition_ass_count->num_rows > 0) {
    $row = $male_tuition_ass_count->fetch_assoc();
    $total_male_tuition_ass = $row['male_tuition_ass'];
}

$male_tuition_ass_count->free();


$sql_female_tuition_ass = "
    SELECT COUNT(*) as female_tuition_ass
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.schor_recep = 'Yes' AND p.sex = 'Female'
";

$female_tuition_ass_count = $conn->query($sql_female_tuition_ass);
$total_female_tuition_ass = 0;

if ($female_tuition_ass_count && $female_tuition_ass_count->num_rows > 0) {
    $row = $female_tuition_ass_count->fetch_assoc();
    $total_female_tuition_ass = $row['female_tuition_ass'];
}

$female_tuition_ass_count->free();


$sql_scholarship_count = "SELECT COUNT(*) as scholarship_count FROM tb_stud_financial WHERE fund_type = 'Private Funded'";
$result_scholarship = $conn->query($sql_scholarship_count);
$scholarship_count = 0;

if ($result_scholarship && $result_scholarship->num_rows > 0) {
    $row = $result_scholarship->fetch_assoc();
    $scholarship_count = $row['scholarship_count'];
}
$result_scholarship->free();

$percentage_private_scholarship = 0;
if ($total_student_population > 0) {
    $percentage_private_scholarship = round(($scholarship_count / $total_student_population) * 100, 2);
}



$sql_government_scholar_count = "SELECT COUNT(*) as government_scholar_count FROM tb_stud_financial WHERE fund_type = 'Government Funded'";
$result_government_scholar = $conn->query($sql_government_scholar_count);
$government_scholar_count = 0;

if ($result_government_scholar && $result_government_scholar->num_rows > 0) {
    $row = $result_government_scholar->fetch_assoc();
    $government_scholar_count = $row['government_scholar_count'];
}
$result_government_scholar->free();

$percentage_government_scholar = 0;
if ($total_student_population > 0) {
    $percentage_government_scholar = round(($government_scholar_count / $total_student_population) * 100, 2);
}


$sql_both_scholar_count = "SELECT COUNT(*) as both_scholar_count FROM tb_stud_financial WHERE fund_type = 'Both private and government'";
$result_both_scholar = $conn->query($sql_both_scholar_count);
$both_scholar_count = 0;

if ($result_both_scholar && $result_both_scholar->num_rows > 0) {
    $row = $result_both_scholar->fetch_assoc();
    $both_scholar_count = $row['both_scholar_count'];
}
$result_both_scholar->free();

$percentage_both_scholar = 0;
if ($total_student_population > 0) {
    $percentage_both_scholar = round(($both_scholar_count / $total_student_population) * 100, 2);
}


$sql_other_scholar_count = "
    SELECT COUNT(*) as others_scholar_count 
    FROM tb_stud_financial 
    WHERE fund_type IN ('Individual benefactor (e.g. relatives, family friend)', 'Others')
";

$result_other_scholar = $conn->query($sql_other_scholar_count);
$other_scholar_count = 0;

if ($result_other_scholar && $result_other_scholar->num_rows > 0) {
    $row = $result_other_scholar->fetch_assoc();
    $other_scholar_count = $row['others_scholar_count']; // Fixed variable assignment
}
$result_other_scholar->free();

// Calculate percentage
$percentage_other_scholar = 0;
if ($total_student_population > 0) {
    $percentage_other_scholar = round(($other_scholar_count / $total_student_population) * 100, 2);
}


// Total First-Year Low-Income Students
$sql_total_first_low_income = "
    SELECT COUNT(*) as first_total_stud_low
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'First Year'
";

$total_first_low_income_count = $conn->query($sql_total_first_low_income);
$total_first_low_income = 0;

if ($total_first_low_income_count && $total_first_low_income_count->num_rows > 0) {
    $row = $total_first_low_income_count->fetch_assoc();
    $total_first_low_income = $row['first_total_stud_low'];
}

$total_first_low_income_count->free();

// Total Male First-Year Low-Income Students
$sql_total_male_low_income = "
    SELECT COUNT(*) as total_male_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'First Year' AND p.sex = 'Male'
";

$total_male_low_income_count = $conn->query($sql_total_male_low_income);
$total_male_low_income = 0;

if ($total_male_low_income_count && $total_male_low_income_count->num_rows > 0) {
    $row = $total_male_low_income_count->fetch_assoc();
    $total_male_low_income = $row['total_male_low_income'];
}

$total_male_low_income_count->free();

// Total Female First-Year Low-Income Students
$sql_total_female_low_income = "
    SELECT COUNT(*) as total_female_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND p.year = 'First Year' 
    AND p.sex = 'Female'
";

$total_female_low_income_count = $conn->query($sql_total_female_low_income);
$total_female_low_income = 0;

if ($total_female_low_income_count && $total_female_low_income_count->num_rows > 0) {
    $row = $total_female_low_income_count->fetch_assoc();
    $total_female_low_income = $row['total_female_low_income'];
}

$total_female_low_income_count->free();



$sql_total_second_low_income = "
    SELECT COUNT(*) as second_total_stud_low
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'Second Year'
";

$total_second_low_income_count = $conn->query($sql_total_second_low_income);
$total_second_low_income = 0;

if ($total_second_low_income_count && $total_second_low_income_count->num_rows > 0) {
    $row = $total_second_low_income_count->fetch_assoc();
    $total_second_low_income = $row['second_total_stud_low'];
}

$total_second_low_income_count->free();


$sql_total_male_second_low_income = "
    SELECT COUNT(*) as total_male_second_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'Second Year' AND p.sex = 'Male'
";

$total_male_second_low_income_count = $conn->query($sql_total_male_second_low_income);
$total_male_second_low_income = 0;

if ($total_male_second_low_income_count && $total_male_second_low_income_count->num_rows > 0) {
    $row = $total_male_second_low_income_count->fetch_assoc();
    $total_male_second_low_income = $row['total_male_second_low_income'];
}

$total_male_second_low_income_count->free();


$sql_total_female_second_low_income = "
    SELECT COUNT(*) as total_female_second_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND p.year = 'Second Year' 
    AND p.sex = 'Female'
";

$total_female_second_low_income_count = $conn->query($sql_total_female_second_low_income);
$total_female_second_low_income = 0;

if ($total_female_second_low_income_count && $total_female_second_low_income_count->num_rows > 0) {
    $row = $total_female_second_low_income_count->fetch_assoc();
    $total_female_second_low_income = $row['total_female_second_low_income']; 
}

$total_female_second_low_income_count->free(); 


// Total Third-Year Low-Income Students
$sql_total_third_low_income = "
    SELECT COUNT(*) as third_total_stud_low
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'Third Year'
";

$total_third_low_income_count = $conn->query($sql_total_third_low_income);
$total_third_low_income = 0;

if ($total_third_low_income_count && $total_third_low_income_count->num_rows > 0) {
    $row = $total_third_low_income_count->fetch_assoc();
    $total_third_low_income = $row['third_total_stud_low'];
}

$total_third_low_income_count->free();

// Total Male Third-Year Low-Income Students
$sql_total_male_third_low_income = "
    SELECT COUNT(*) as total_male_third_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'Third Year' AND p.sex = 'Male'
";

$total_male_third_low_income_count = $conn->query($sql_total_male_third_low_income);
$total_male_third_low_income = 0;

if ($total_male_third_low_income_count && $total_male_third_low_income_count->num_rows > 0) {
    $row = $total_male_third_low_income_count->fetch_assoc();
    $total_male_third_low_income = $row['total_male_third_low_income'];
}

$total_male_third_low_income_count->free();

// Total Female Third-Year Low-Income Students
$sql_total_female_third_low_income = "
    SELECT COUNT(*) as total_female_third_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND p.year = 'Third Year' 
    AND p.sex = 'Female'
";

$total_female_third_low_income_count = $conn->query($sql_total_female_third_low_income);
$total_female_third_low_income = 0;

if ($total_female_third_low_income_count && $total_female_third_low_income_count->num_rows > 0) {
    $row = $total_female_third_low_income_count->fetch_assoc();
    $total_female_third_low_income = $row['total_female_third_low_income']; 
}

$total_female_third_low_income_count->free(); 


// Total Fourth-Year Low-Income Students
$sql_total_fourth_low_income = "
    SELECT COUNT(*) as fourth_total_stud_low
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'Fourth Year'
";

$total_fourth_low_income_count = $conn->query($sql_total_fourth_low_income);
$total_fourth_low_income = 0;

if ($total_fourth_low_income_count && $total_fourth_low_income_count->num_rows > 0) {
    $row = $total_fourth_low_income_count->fetch_assoc();
    $total_fourth_low_income = $row['fourth_total_stud_low'];
}

$total_fourth_low_income_count->free();


// Total Male Fourth-Year Low-Income Students
$sql_total_male_fourth_low_income = "
    SELECT COUNT(*) as total_male_fourth_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'Fourth Year' AND p.sex = 'Male'
";

$total_male_fourth_low_income_count = $conn->query($sql_total_male_fourth_low_income);
$total_male_fourth_low_income = 0;

if ($total_male_fourth_low_income_count && $total_male_fourth_low_income_count->num_rows > 0) {
    $row = $total_male_fourth_low_income_count->fetch_assoc();
    $total_male_fourth_low_income = $row['total_male_fourth_low_income'];
}

$total_male_fourth_low_income_count->free();


// Total Female Fourth-Year Low-Income Students
$sql_total_female_fourth_low_income = "
    SELECT COUNT(*) as total_female_fourth_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND p.year = 'Fourth Year' 
    AND p.sex = 'Female'
";

$total_female_fourth_low_income_count = $conn->query($sql_total_female_fourth_low_income);
$total_female_fourth_low_income = 0;

if ($total_female_fourth_low_income_count && $total_female_fourth_low_income_count->num_rows > 0) {
    $row = $total_female_fourth_low_income_count->fetch_assoc();
    $total_female_fourth_low_income = $row['total_female_fourth_low_income']; 
}

$total_female_fourth_low_income_count->free(); 


// Total Fifth-Year Low-Income Students
$sql_total_fifth_low_income = "
    SELECT COUNT(*) as fifth_total_stud_low
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'Fifth Year'
";

$total_fifth_low_income_count = $conn->query($sql_total_fifth_low_income);
$total_fifth_low_income = 0;

if ($total_fifth_low_income_count && $total_fifth_low_income_count->num_rows > 0) {
    $row = $total_fifth_low_income_count->fetch_assoc();
    $total_fifth_low_income = $row['fifth_total_stud_low'];
}

$total_fifth_low_income_count->free();


// Total Male Fifth-Year Low-Income Students
$sql_total_male_fifth_low_income = "
    SELECT COUNT(*) as total_male_fifth_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' AND p.year = 'Fifth Year' AND p.sex = 'Male'
";

$total_male_fifth_low_income_count = $conn->query($sql_total_male_fifth_low_income);
$total_male_fifth_low_income = 0;

if ($total_male_fifth_low_income_count && $total_male_fifth_low_income_count->num_rows > 0) {
    $row = $total_male_fifth_low_income_count->fetch_assoc();
    $total_male_fifth_low_income = $row['total_male_fifth_low_income'];
}

$total_male_fifth_low_income_count->free();


// Total Female Fifth-Year Low-Income Students
$sql_total_female_fifth_low_income = "
    SELECT COUNT(*) as total_female_fifth_low_income
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND p.year = 'Fifth Year' 
    AND p.sex = 'Female'
";

$total_female_fifth_low_income_count = $conn->query($sql_total_female_fifth_low_income);
$total_female_fifth_low_income = 0;

if ($total_female_fifth_low_income_count && $total_female_fifth_low_income_count->num_rows > 0) {
    $row = $total_female_fifth_low_income_count->fetch_assoc();
    $total_female_fifth_low_income = $row['total_female_fifth_low_income']; 
}

$total_female_fifth_low_income_count->free(); 


// Total First-Year Low-Income Students
$sql_total_stud_4ps = "
    SELECT COUNT(*) as total_stud_4ps
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.fourps_member = 'Yes' AND p.year = 'First Year'
";

$total_stud_4ps_count = $conn->query($sql_total_stud_4ps);
$total_stud_4ps = 0;

if ($total_stud_4ps_count && $total_stud_4ps_count->num_rows > 0) {
    $row = $total_stud_4ps_count->fetch_assoc();
    $total_stud_4ps = $row['total_stud_4ps'];
}

$total_stud_4ps_count->free();

// Total Male First-Year Low-Income Students
$sql_total_male_stud_4ps = "
    SELECT COUNT(*) as total_male_stud_4ps_count
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.fourps_member = 'Yes' AND p.year = 'First Year' AND p.sex = 'Male'
";

$total_male_stud_4ps_count = $conn->query($sql_total_male_stud_4ps);
$total_male_stud_4ps = 0;

if ($total_male_stud_4ps_count && $total_male_stud_4ps_count->num_rows > 0) {
    $row = $total_male_stud_4ps_count->fetch_assoc();
    $total_male_stud_4ps = $row['total_male_stud_4ps_count'];
}

$total_male_stud_4ps_count->free();

// Total Male First-Year Low-Income Students
$sql_total_female_stud_4ps = "
    SELECT COUNT(*) as total_female_stud_4ps_count
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.fourps_member = 'Yes' AND p.year = 'First Year' AND p.sex = 'Female'
";

$total_female_stud_4ps_count = $conn->query($sql_total_female_stud_4ps);
$total_female_stud_4ps = 0;

if ($total_male_stud_4ps_count && $total_female_stud_4ps_count->num_rows > 0) {
    $row = $total_female_stud_4ps_count->fetch_assoc();
    $total_female_stud_4ps = $row['total_female_stud_4ps_count'];
}

$total_female_stud_4ps_count->free();


// Total Second-Year Low-Income Students
$sql_total_stud_4ps_second = "
    SELECT COUNT(*) as total_stud_4ps_second
    FROM tb_stud_financial f2
    JOIN tb_stud_personal p2 ON f2.stud_ID = p2.stud_ID
    WHERE f2.fourps_member = 'Yes' AND p2.year = 'Second Year'
";

$total_stud_4ps_count_second = $conn->query($sql_total_stud_4ps_second);
$total_stud_4ps_second = 0;

if ($total_stud_4ps_count_second && $total_stud_4ps_count_second->num_rows > 0) {
    $row = $total_stud_4ps_count_second->fetch_assoc();
    $total_stud_4ps_second = $row['total_stud_4ps_second'];
}

$total_stud_4ps_count_second->free();

// Total Male Second-Year Low-Income Students
$sql_total_male_stud_4ps_second = "
    SELECT COUNT(*) as total_male_stud_4ps_second_count
    FROM tb_stud_financial f2
    JOIN tb_stud_personal p2 ON f2.stud_ID = p2.stud_ID
    WHERE f2.fourps_member = 'Yes' AND p2.year = 'Second Year' AND p2.sex = 'Male'
";

$total_male_stud_4ps_count_second = $conn->query($sql_total_male_stud_4ps_second);
$total_male_stud_4ps_second = 0;

if ($total_male_stud_4ps_count_second && $total_male_stud_4ps_count_second->num_rows > 0) {
    $row = $total_male_stud_4ps_count_second->fetch_assoc();
    $total_male_stud_4ps_second = $row['total_male_stud_4ps_second_count'];
}

$total_male_stud_4ps_count_second->free();

// Total Female Second-Year Low-Income Students
$sql_total_female_stud_4ps_second = "
    SELECT COUNT(*) as total_female_stud_4ps_second_count
    FROM tb_stud_financial f2
    JOIN tb_stud_personal p2 ON f2.stud_ID = p2.stud_ID
    WHERE f2.fourps_member = 'Yes' AND p2.year = 'Second Year' AND p2.sex = 'Female'
";

$total_female_stud_4ps_count_second = $conn->query($sql_total_female_stud_4ps_second);
$total_female_stud_4ps_second = 0;

if ($total_female_stud_4ps_count_second && $total_female_stud_4ps_count_second->num_rows > 0) {
    $row = $total_female_stud_4ps_count_second->fetch_assoc();
    $total_female_stud_4ps_second = $row['total_female_stud_4ps_second_count'];
}

$total_female_stud_4ps_count_second->free();


// Total Third-Year Low-Income Students
$sql_total_stud_4ps_third = "
    SELECT COUNT(*) as total_stud_4ps_third
    FROM tb_stud_financial f3
    JOIN tb_stud_personal p3 ON f3.stud_ID = p3.stud_ID
    WHERE f3.fourps_member = 'Yes' AND p3.year = 'Third Year'
";

$total_stud_4ps_count_third = $conn->query($sql_total_stud_4ps_third);
$total_stud_4ps_third = 0;

if ($total_stud_4ps_count_third && $total_stud_4ps_count_third->num_rows > 0) {
    $row = $total_stud_4ps_count_third->fetch_assoc();
    $total_stud_4ps_third = $row['total_stud_4ps_third'];
}

$total_stud_4ps_count_third->free();

// Total Male Third-Year Low-Income Students
$sql_total_male_stud_4ps_third = "
    SELECT COUNT(*) as total_male_stud_4ps_third_count
    FROM tb_stud_financial f3
    JOIN tb_stud_personal p3 ON f3.stud_ID = p3.stud_ID
    WHERE f3.fourps_member = 'Yes' AND p3.year = 'Third Year' AND p3.sex = 'Male'
";

$total_male_stud_4ps_count_third = $conn->query($sql_total_male_stud_4ps_third);
$total_male_stud_4ps_third = 0;

if ($total_male_stud_4ps_count_third && $total_male_stud_4ps_count_third->num_rows > 0) {
    $row = $total_male_stud_4ps_count_third->fetch_assoc();
    $total_male_stud_4ps_third = $row['total_male_stud_4ps_third_count'];
}

$total_male_stud_4ps_count_third->free();

// Total Female Third-Year Low-Income Students
$sql_total_female_stud_4ps_third = "
    SELECT COUNT(*) as total_female_stud_4ps_third_count
    FROM tb_stud_financial f3
    JOIN tb_stud_personal p3 ON f3.stud_ID = p3.stud_ID
    WHERE f3.fourps_member = 'Yes' AND p3.year = 'Third Year' AND p3.sex = 'Female'
";

$total_female_stud_4ps_count_third = $conn->query($sql_total_female_stud_4ps_third);
$total_female_stud_4ps_third = 0;

if ($total_female_stud_4ps_count_third && $total_female_stud_4ps_count_third->num_rows > 0) {
    $row = $total_female_stud_4ps_count_third->fetch_assoc();
    $total_female_stud_4ps_third = $row['total_female_stud_4ps_third_count'];
}

$total_female_stud_4ps_count_third->free();


// Total Fourth-Year Low-Income Students
$sql_total_stud_4ps_fourth = "
    SELECT COUNT(*) as total_stud_4ps_fourth
    FROM tb_stud_financial f4
    JOIN tb_stud_personal p4 ON f4.stud_ID = p4.stud_ID
    WHERE f4.fourps_member = 'Yes' AND p4.year = 'Fourth Year'
";

$total_stud_4ps_count_fourth = $conn->query($sql_total_stud_4ps_fourth);
$total_stud_4ps_fourth = 0;

if ($total_stud_4ps_count_fourth && $total_stud_4ps_count_fourth->num_rows > 0) {
    $row = $total_stud_4ps_count_fourth->fetch_assoc();
    $total_stud_4ps_fourth = $row['total_stud_4ps_fourth'];
}

$total_stud_4ps_count_fourth->free();

// Total Male Fourth-Year Low-Income Students
$sql_total_male_stud_4ps_fourth = "
    SELECT COUNT(*) as total_male_stud_4ps_fourth_count
    FROM tb_stud_financial f4
    JOIN tb_stud_personal p4 ON f4.stud_ID = p4.stud_ID
    WHERE f4.fourps_member = 'Yes' AND p4.year = 'Fourth Year' AND p4.sex = 'Male'
";

$total_male_stud_4ps_count_fourth = $conn->query($sql_total_male_stud_4ps_fourth);
$total_male_stud_4ps_fourth = 0;

if ($total_male_stud_4ps_count_fourth && $total_male_stud_4ps_count_fourth->num_rows > 0) {
    $row = $total_male_stud_4ps_count_fourth->fetch_assoc();
    $total_male_stud_4ps_fourth = $row['total_male_stud_4ps_fourth_count'];
}

$total_male_stud_4ps_count_fourth->free();

// Total Female Fourth-Year Low-Income Students
$sql_total_female_stud_4ps_fourth = "
    SELECT COUNT(*) as total_female_stud_4ps_fourth_count
    FROM tb_stud_financial f4
    JOIN tb_stud_personal p4 ON f4.stud_ID = p4.stud_ID
    WHERE f4.fourps_member = 'Yes' AND p4.year = 'Fourth Year' AND p4.sex = 'Female'
";

$total_female_stud_4ps_count_fourth = $conn->query($sql_total_female_stud_4ps_fourth);
$total_female_stud_4ps_fourth = 0;

if ($total_female_stud_4ps_count_fourth && $total_female_stud_4ps_count_fourth->num_rows > 0) {
    $row = $total_female_stud_4ps_count_fourth->fetch_assoc();
    $total_female_stud_4ps_fourth = $row['total_female_stud_4ps_fourth_count'];
}

$total_female_stud_4ps_count_fourth->free();


// Total Fifth-Year Low-Income Students
$sql_total_stud_4ps_fifth = "
    SELECT COUNT(*) as total_stud_4ps_fifth
    FROM tb_stud_financial f5
    JOIN tb_stud_personal p5 ON f5.stud_ID = p5.stud_ID
    WHERE f5.fourps_member = 'Yes' AND p5.year = 'Fifth Year'
";

$total_stud_4ps_count_fifth = $conn->query($sql_total_stud_4ps_fifth);
$total_stud_4ps_fifth = 0;

if ($total_stud_4ps_count_fifth && $total_stud_4ps_count_fifth->num_rows > 0) {
    $row = $total_stud_4ps_count_fifth->fetch_assoc();
    $total_stud_4ps_fifth = $row['total_stud_4ps_fifth'];
}

$total_stud_4ps_count_fifth->free();

// Total Male Fifth-Year Low-Income Students
$sql_total_male_stud_4ps_fifth = "
    SELECT COUNT(*) as total_male_stud_4ps_fifth_count
    FROM tb_stud_financial f5
    JOIN tb_stud_personal p5 ON f5.stud_ID = p5.stud_ID
    WHERE f5.fourps_member = 'Yes' AND p5.year = 'Fifth Year' AND p5.sex = 'Male'
";

$total_male_stud_4ps_count_fifth = $conn->query($sql_total_male_stud_4ps_fifth);
$total_male_stud_4ps_fifth = 0;

if ($total_male_stud_4ps_count_fifth && $total_male_stud_4ps_count_fifth->num_rows > 0) {
    $row = $total_male_stud_4ps_count_fifth->fetch_assoc();
    $total_male_stud_4ps_fifth = $row['total_male_stud_4ps_fifth_count'];
}

$total_male_stud_4ps_count_fifth->free();

// Total Female Fifth-Year Low-Income Students
$sql_total_female_stud_4ps_fifth = "
    SELECT COUNT(*) as total_female_stud_4ps_fifth_count
    FROM tb_stud_financial f5
    JOIN tb_stud_personal p5 ON f5.stud_ID = p5.stud_ID
    WHERE f5.fourps_member = 'Yes' AND p5.year = 'Fifth Year' AND p5.sex = 'Female'
";

$total_female_stud_4ps_count_fifth = $conn->query($sql_total_female_stud_4ps_fifth);
$total_female_stud_4ps_fifth = 0;

if ($total_female_stud_4ps_count_fifth && $total_female_stud_4ps_count_fifth->num_rows > 0) {
    $row = $total_female_stud_4ps_count_fifth->fetch_assoc();
    $total_female_stud_4ps_fifth = $row['total_female_stud_4ps_fifth_count'];
}

$total_female_stud_4ps_count_fifth->free();


// Total Low-Income Students
$sql_total_low_income = "
    SELECT COUNT(*) as total_low_income
    FROM tb_stud_financial
    WHERE monthly_income = 'Less than Php 10,957'
";

$result_total_low_income = $conn->query($sql_total_low_income);
$total_low_income = 0;

if ($result_total_low_income && $result_total_low_income->num_rows > 0) {
    $row = $result_total_low_income->fetch_assoc();
    $total_low_income = $row['total_low_income'];
}

$result_total_low_income->free();

// Total Low-Income Students with Private-Funded Scholarships
$sql_private_scholarship1 = "
    SELECT COUNT(*) as total_private_scholarship1
    FROM tb_stud_financial
    WHERE fund_type = 'Private Funded' AND monthly_income = 'Less than Php 10,957'
";

$result_private_scholarship1 = $conn->query($sql_private_scholarship1);
$total_private_scholarship1 = 0;

if ($result_private_scholarship1 && $result_private_scholarship1->num_rows > 0) {
    $row = $result_private_scholarship1->fetch_assoc();
    $total_private_scholarship1 = $row['total_private_scholarship1'];
}

$result_private_scholarship1->free();

// Calculate Percentage
$percentage_private_scholarship1 = ($total_low_income > 0) ? ($total_private_scholarship1 / $total_low_income) * 100 : 0;


// Total Low-Income Students with Private-Funded Scholarships
$sql_govern_scholar1 = "
    SELECT COUNT(*) as total_govern_scholar1
    FROM tb_stud_financial
    WHERE fund_type = 'Government Funded' AND monthly_income = 'Less than Php 10,957'
";

$result_govern_scholar1 = $conn->query($sql_govern_scholar1);
$total_govern_scholar1 = 0;

if ($result_govern_scholar1 && $result_govern_scholar1->num_rows > 0) {
    $row = $result_govern_scholar1->fetch_assoc();
    $total_govern_scholar1 = $row['total_govern_scholar1'];
}

$result_govern_scholar1->free();

// Calculate Percentage
$percentage_govern_scholar1 = ($total_low_income > 0) ? ($total_govern_scholar1 / $total_low_income) * 100 : 0;


// Total Low-Income Students with Both Private and Government Scholarships
$sql_both_scholar1 = "
    SELECT COUNT(*) as total_both_scholar1
    FROM tb_stud_financial
    WHERE fund_type = 'Both private and government' AND monthly_income = 'Less than Php 10,957'
";

$result_both_scholar1 = $conn->query($sql_both_scholar1);
$total_both_scholar1 = 0;

if ($result_both_scholar1 && $result_both_scholar1->num_rows > 0) {
    $row = $result_both_scholar1->fetch_assoc();
    $total_both_scholar1 = $row['total_both_scholar1'];
}

$result_both_scholar1->free();

// Calculate Percentage
$percentage_both_scholar1 = ($total_low_income > 0) ? ($total_both_scholar1 / $total_low_income) * 100 : 0;


// Total Low-Income Students with Individual Benefactors and Others
$sql_other_scholar1 = "
    SELECT COUNT(*) as total_other_scholar1
    FROM tb_stud_financial
    WHERE fund_type IN ('Individual benefactor (e.g. relatives, family friend)', 'Others') AND monthly_income = 'Less than Php 10,957'
";

$result_other_scholar1 = $conn->query($sql_other_scholar1);
$total_other_scholar1 = 0;

if ($result_other_scholar1 && $result_other_scholar1->num_rows > 0) {
    $row = $result_other_scholar1->fetch_assoc();
    $total_other_scholar1 = $row['total_other_scholar1'];
}

$result_other_scholar1->free();

// Calculate Percentage
$percentage_other_scholar1 = ($total_low_income > 0) ? ($total_other_scholar1 / $total_low_income) * 100 : 0;


//========================================================= 1.2.2 Vouchers for study related expenses==========================================================

// Query to count students who received book vouchers
$sql_book_voucher = "
    SELECT SUM(student_book_vouchers) AS total_book_voucher_students 
    FROM tb_vouchers_study_expenses
";

$result_book_voucher = $conn->query($sql_book_voucher);
$total_book_voucher_students = 0;

if ($result_book_voucher && $result_book_voucher->num_rows > 0) {
    $row = $result_book_voucher->fetch_assoc();
    $total_book_voucher_students = $row['total_book_voucher_students'];
}

$result_book_voucher->free();


// Query to count students who received book vouchers
$sql_book_voucher = "
    SELECT SUM(total_amount_provided_books) AS total_amount_voucher_students 
    FROM tb_vouchers_study_expenses
";

$result_book_voucher = $conn->query($sql_book_voucher);
$total_amount_voucher_students = 0;

if ($result_book_voucher && $result_book_voucher->num_rows > 0) {
    $row = $result_book_voucher->fetch_assoc();
    $total_amount_voucher_students = $row['total_amount_voucher_students'];
}

$result_book_voucher->free();


// Query to count students who received computer vouchers
$sql_computer_voucher = "
    SELECT SUM(student_computer_vouchers) AS total_computer_voucher_students 
    FROM tb_vouchers_study_expenses
";

$result_computer_voucher = $conn->query($sql_computer_voucher);
$total_computer_voucher_students = 0;

if ($result_computer_voucher && $result_computer_voucher->num_rows > 0) {
    $row = $result_computer_voucher->fetch_assoc();
    $total_computer_voucher_students = $row['total_computer_voucher_students'];
}

$result_computer_voucher->free();


// Query to count students who received computer vouchers
$sql_computer_voucher = "
    SELECT SUM(total_amount_provided_computers) AS total_computer_voucher_amount
    FROM tb_vouchers_study_expenses
";

$result_computer_voucher = $conn->query($sql_computer_voucher);
$total_computer_voucher_amount = 0;

if ($result_computer_voucher && $result_computer_voucher->num_rows > 0) {
    $row = $result_computer_voucher->fetch_assoc();
    $total_computer_voucher_amount = $row['total_computer_voucher_amount'];
}

$result_computer_voucher->free();


// Query to count students who received school supplies vouchers
$sql_school_supplies_voucher = "
    SELECT SUM(student_school_supplies_vouchers) AS total_school_supplies_voucher_amount
    FROM tb_vouchers_study_expenses
";

$result_school_supplies_voucher = $conn->query($sql_school_supplies_voucher);
$total_school_supplies_voucher_amount = 0;

if ($result_school_supplies_voucher && $result_school_supplies_voucher->num_rows > 0) {
    $row = $result_school_supplies_voucher->fetch_assoc();
    $total_school_supplies_voucher_amount = $row['total_school_supplies_voucher_amount'];
}

$result_school_supplies_voucher->free();


// Query to count students who received school supplies vouchers
$sql_supplies_voucher = "
    SELECT SUM(total_amount_provided_supplies) AS total_supplies_voucher_amount
    FROM tb_vouchers_study_expenses
";

$result_supplies_voucher = $conn->query($sql_supplies_voucher);
$total_supplies_voucher_amount = 0;

if ($result_supplies_voucher && $result_supplies_voucher->num_rows > 0) {
    $row = $result_supplies_voucher->fetch_assoc();
    $total_supplies_voucher_amount = $row['total_supplies_voucher_amount'];
}

$result_supplies_voucher->free();


$total_pup_receive_vou = $total_book_voucher_students + $total_computer_voucher_students + $total_school_supplies_voucher_amount;
$result_pup_receive_vou = ( $total_pup_receive_vou / $total_student_population ) * 100; 
// Format to two decimal places
$result_pup_receive_vou = number_format($result_pup_receive_vou, 2);



//=========================================================1.2.3 Other low-income support for students=====================================================


// SQL query to sum the total low-income support
$sql_sdg1_ppa1 = "SELECT SUM(total_low_income_support) AS sdg1_ppa1 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 1 AND created_year = 2024";

// Execute the count query
$sdg1_ppa1_result = $conn->query($sql_sdg1_ppa1);

// Fetch results for the count
$sdg1_ppa1 = 0;

if ($sdg1_ppa1_result && $sdg1_ppa1_result->num_rows > 0) {
    $countRow = $sdg1_ppa1_result->fetch_assoc();
    $sdg1_ppa1 = $countRow['sdg1_ppa1'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg1_ppa1_details = "SELECT pc.total_low_income_support,
    pc.sdg_ID, pc.created_year, pd.title,
    pd.short_description, pd.total_cost, pd.fund_source
    FROM tb_ppa_contents pc
    JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID 
    WHERE pc.sdg_ID = 1 AND pc.created_year = 2024";

// Initialize an array to hold details
$sdg1_ppa1_details = [];

// Execute the query
$sdg1_ppa1_details_result = $conn->query($sql_sdg1_ppa1_details);

// Check if there are results
if ($sdg1_ppa1_details_result && $sdg1_ppa1_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg1_ppa1_details_result->fetch_assoc()) {
        // Store details
        $sdg1_ppa1_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg1_ppa1_details_result->close();


//============================================1.3.1 Admission target of low-income students=================================================================

// Query to count low-income students admitted to campus
$sql_low_income_admission = "
    SELECT SUM(campus_admission_low_income_studs) AS total_low_income_admitted
    FROM tb_admit_low_studs
";

$result_low_income_admission = $conn->query($sql_low_income_admission);
$total_low_income_admitted = 0;

if ($result_low_income_admission && $result_low_income_admission->num_rows > 0) {
    $row = $result_low_income_admission->fetch_assoc();
    $total_low_income_admitted = $row['total_low_income_admitted'];
}

$result_low_income_admission->free();


$sql_admitted_bpa = "
    SELECT sex, COUNT(*) AS total_bpa_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Public Administration'
    GROUP BY sex
";

$result_admitted_bpa = $conn->query($sql_admitted_bpa);

$total_bpa_male = 0;
$total_bpa_female = 0;

if ($result_admitted_bpa && $result_admitted_bpa->num_rows > 0) {
    while ($row = $result_admitted_bpa->fetch_assoc()) {
        if (strtolower($row['sex']) === 'male') {
            $total_bpa_male = $row['total_bpa_students'];
        } elseif (strtolower($row['sex']) === 'female') {
            $total_bpa_female = $row['total_bpa_students'];
        }
    }
}

$result_admitted_bpa->free();

$total_bpa_student = $total_bpa_male + $total_bpa_female;


$sql_admitted_bsba_hrm = "
    SELECT sex, COUNT(*) AS total_bsba_hrm_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Science in Business Administration Major in Human Resource Management'
    GROUP BY sex
";

$result_admitted_bsba_hrm = $conn->query($sql_admitted_bsba_hrm);

$total_bsba_hrm_male = 0;
$total_bsba_hrm_female = 0;

if ($result_admitted_bsba_hrm && $result_admitted_bsba_hrm->num_rows > 0) {
    while ($row = $result_admitted_bsba_hrm->fetch_assoc()) {
        if (strtolower($row['sex']) === 'male') {
            $total_bsba_hrm_male = $row['total_bsba_hrm_students'];
        } elseif (strtolower($row['sex']) === 'female') {
            $total_bsba_hrm_female = $row['total_bsba_hrm_students'];
        }
    }
}

$result_admitted_bsba_hrm->free();

$total_bsba_hrm_student = $total_bsba_hrm_male + $total_bsba_hrm_female;


$sql_admitted_bsba_mrm = "
    SELECT sex, COUNT(*) AS total_bsba_mrm_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Science Business Administration Major in Marketing Resource Management'
    GROUP BY sex
";

$result_admitted_bsba_mrm = $conn->query($sql_admitted_bsba_mrm);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsba_mrm) {
    die("Query failed: " . $conn->error);
}

$total_bsba_mrm_male = 0;
$total_bsba_mrm_female = 0;

if ($result_admitted_bsba_mrm->num_rows > 0) {
    while ($row = $result_admitted_bsba_mrm->fetch_assoc()) {
        // Convert case properly
$gender = strtolower($row['sex']);

if ($gender === 'male') { // lowercase
    $total_bsba_mrm_male = $row['total_bsba_mrm_students'];
} elseif ($gender === 'female') {
    $total_bsba_mrm_female = $row['total_bsba_mrm_students'];
}

    }
}

$result_admitted_bsba_mrm->free();

$total_bsba_mrm_student = $total_bsba_mrm_male + $total_bsba_mrm_female;


$sql_admitted_bsba_om = "
    SELECT sex, COUNT(*) AS total_bsba_om_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Science Business Administration Major in Operations Management'
    GROUP BY sex
";

$result_admitted_bsba_om = $conn->query($sql_admitted_bsba_om);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsba_om) {
    die("Query failed: " . $conn->error);
}

$total_bsba_om_male = 0;
$total_bsba_om_female = 0;

if ($result_admitted_bsba_om->num_rows > 0) {
    while ($row = $result_admitted_bsba_om->fetch_assoc()) {
        // Convert case properly
        $gender = strtolower($row['sex']);

        if ($gender === 'male') {
            $total_bsba_om_male = $row['total_bsba_om_students'];
        } elseif ($gender === 'female') {
            $total_bsba_om_female = $row['total_bsba_om_students'];
        }
    }
}

$result_admitted_bsba_om->free();

$total_bsba_om_student = $total_bsba_om_male + $total_bsba_om_female;


$sql_admitted_bsma = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bsma_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Science in Management Accounting'
    GROUP BY LOWER(sex)
";

$result_admitted_bsma = $conn->query($sql_admitted_bsma);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsma) {
    die("Query failed: " . $conn->error);
}

$total_bsma_male = 0;
$total_bsma_female = 0;

if ($result_admitted_bsma->num_rows > 0) {
    while ($row = $result_admitted_bsma->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bsma_male = $row['total_bsma_students'];
        } elseif ($gender === 'female') {
            $total_bsma_female = $row['total_bsma_students'];
        }
    }
}

$result_admitted_bsma->free();

$total_bsma_student = $total_bsma_male + $total_bsma_female;


$sql_admitted_bsp = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bsp_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Science in Psychology'
    GROUP BY LOWER(sex)
";

$result_admitted_bsp = $conn->query($sql_admitted_bsp);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsp) {
    die("Query failed: " . $conn->error);
}

$total_bsp_male = 0;
$total_bsp_female = 0;

if ($result_admitted_bsp->num_rows > 0) {
    while ($row = $result_admitted_bsp->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bsp_male = $row['total_bsp_students'];
        } elseif ($gender === 'female') {
            $total_bsp_female = $row['total_bsp_students'];
        }
    }
}

$result_admitted_bsp->free();

$total_bsp_students = $total_bsp_male + $total_bsp_female;


$sql_admitted_bac = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bac_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Arts in Communication'
    GROUP BY LOWER(sex)
";

$result_admitted_bac = $conn->query($sql_admitted_bac);

// Debugging: Check if query execution was successful
if (!$result_admitted_bac) {
    die("Query failed: " . $conn->error);
}

$total_bac_male = 0;
$total_bac_female = 0;

if ($result_admitted_bac->num_rows > 0) {
    while ($row = $result_admitted_bac->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bac_male = $row['total_bac_students'];
        } elseif ($gender === 'female') {
            $total_bac_female = $row['total_bac_students'];
        }
    }
}

$result_admitted_bac->free();

$total_bac_students = $total_bac_male + $total_bac_female;


$sql_admitted_bsie = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bsie_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Science in Industrial Engineering'
    GROUP BY LOWER(sex)
";

$result_admitted_bsie = $conn->query($sql_admitted_bsie);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsie) {
    die("Query failed: " . $conn->error);
}

$total_bsie_male = 0;
$total_bsie_female = 0;

if ($result_admitted_bsie->num_rows > 0) {
    while ($row = $result_admitted_bsie->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bsie_male = $row['total_bsie_students'];
        } elseif ($gender === 'female') {
            $total_bsie_female = $row['total_bsie_students'];
        }
    }
}

$result_admitted_bsie->free();

$total_bsie_students = $total_bsie_male + $total_bsie_female;


$sql_admitted_bitet = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bitet_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Industrial Technology - Electrical Technology'
    GROUP BY LOWER(sex)
";

$result_admitted_bitet = $conn->query($sql_admitted_bitet);

// Debugging: Check if query execution was successful
if (!$result_admitted_bitet) {
    die("Query failed: " . $conn->error);
}

$total_bitet_male = 0;
$total_bitet_female = 0;

if ($result_admitted_bitet->num_rows > 0) {
    while ($row = $result_admitted_bitet->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bitet_male = $row['total_bitet_students'];
        } elseif ($gender === 'female') {
            $total_bitet_female = $row['total_bitet_students'];
        }
    }
}

$result_admitted_bitet->free();

$total_bitet_students = $total_bitet_male + $total_bitet_female;


$sql_admitted_bitet_elec = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bitet_elec_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Industrial Technology - Electronics Technology'
    GROUP BY LOWER(sex)
";

$result_admitted_bitet_elec = $conn->query($sql_admitted_bitet_elec);

// Debugging: Check if query execution was successful
if (!$result_admitted_bitet_elec) {
    die("Query failed: " . $conn->error);
}

$total_bitet_elec_male = 0;
$total_bitet_elec_female = 0;

if ($result_admitted_bitet_elec->num_rows > 0) {
    while ($row = $result_admitted_bitet_elec->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bitet_elec_male = $row['total_bitet_elec_students'];
        } elseif ($gender === 'female') {
            $total_bitet_elec_female = $row['total_bitet_elec_students'];
        }
    }
}

$result_admitted_bitet_elec->free();

$total_bitet_elec_students = $total_bitet_elec_male + $total_bitet_elec_female;


$sql_admitted_bitet_inst_ctrl_tech = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bitet_inst_ctrl_tech_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Industrial Technology - Instrumentation and Control Technology'
    GROUP BY LOWER(sex)
";

$result_admitted_bitet_inst_ctrl_tech = $conn->query($sql_admitted_bitet_inst_ctrl_tech);

// Debugging: Check if query execution was successful
if (!$result_admitted_bitet_inst_ctrl_tech) {
    die("Query failed: " . $conn->error);
}

$total_bitet_inst_ctrl_tech_male = 0;
$total_bitet_inst_ctrl_tech_female = 0;

if ($result_admitted_bitet_inst_ctrl_tech->num_rows > 0) {
    while ($row = $result_admitted_bitet_inst_ctrl_tech->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bitet_inst_ctrl_tech_male = $row['total_bitet_inst_ctrl_tech_students'];
        } elseif ($gender === 'female') {
            $total_bitet_inst_ctrl_tech_female = $row['total_bitet_inst_ctrl_tech_students'];
        }
    }
}

$result_admitted_bitet_inst_ctrl_tech->free();

$total_bitet_inst_ctrl_tech_students = $total_bitet_inst_ctrl_tech_male + $total_bitet_inst_ctrl_tech_female;


$sql_admitted_bitet_comp_tech = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bitet_comp_tech_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Industrial Technology - Computer Technology'
    GROUP BY LOWER(sex)
";

$result_admitted_bitet_comp_tech = $conn->query($sql_admitted_bitet_comp_tech);

// Debugging: Check if query execution was successful
if (!$result_admitted_bitet_comp_tech) {
    die("Query failed: " . $conn->error);
}

$total_bitet_comp_tech_male = 0;
$total_bitet_comp_tech_female = 0;

if ($result_admitted_bitet_comp_tech->num_rows > 0) {
    while ($row = $result_admitted_bitet_comp_tech->fetch_assoc()) {
        
        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bitet_comp_tech_male = $row['total_bitet_comp_tech_students'];
        } elseif ($gender === 'female') {
            $total_bitet_comp_tech_female = $row['total_bitet_comp_tech_students'];
        }
    }
}

$result_admitted_bitet_comp_tech->free();

$total_bitet_comp_tech_students = $total_bitet_comp_tech_male + $total_bitet_comp_tech_female;


$sql_admitted_bscs = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bscs_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Science in Computer Science'
    GROUP BY LOWER(sex)
";

$result_admitted_bscs = $conn->query($sql_admitted_bscs);

// Debugging: Check if query execution was successful
if (!$result_admitted_bscs) {
    die("Query failed: " . $conn->error);
}

$total_bscs_male = 0;
$total_bscs_female = 0;

if ($result_admitted_bscs->num_rows > 0) {
    while ($row = $result_admitted_bscs->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bscs_male = $row['total_bscs_students'];
        } elseif ($gender === 'female') {
            $total_bscs_female = $row['total_bscs_students'];
        }
    }
}

$result_admitted_bscs->free();

$total_bscs_students = $total_bscs_male + $total_bscs_female;



$sql_admitted_bsit = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bsit_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Science in Information Technology'
    GROUP BY LOWER(sex)
";

$result_admitted_bsit = $conn->query($sql_admitted_bsit);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsit) {
    die("Query failed: " . $conn->error);
}

$total_bsit_male = 0;
$total_bsit_female = 0;

if ($result_admitted_bsit->num_rows > 0) {
    while ($row = $result_admitted_bsit->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bsit_male = $row['total_bsit_students'];
        } elseif ($gender === 'female') {
            $total_bsit_female = $row['total_bsit_students'];
        }
    }
}

$result_admitted_bsit->free();

$total_bsit_students = $total_bsit_male + $total_bsit_female;



$sql_admitted_bsed_eng = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bsed_eng_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Secondary Education Major in English'
    GROUP BY LOWER(sex)
";

$result_admitted_bsed_eng = $conn->query($sql_admitted_bsed_eng);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsed_eng) {
    die("Query failed: " . $conn->error);
}

$total_bsed_eng_male = 0;
$total_bsed_eng_female = 0;

if ($result_admitted_bsed_eng->num_rows > 0) {
    while ($row = $result_admitted_bsed_eng->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bsed_eng_male = $row['total_bsed_eng_students'];
        } elseif ($gender === 'female') {
            $total_bsed_eng_female = $row['total_bsed_eng_students'];
        }
    }
}

$result_admitted_bsed_eng->free();

$total_bsed_eng_students = $total_bsed_eng_male + $total_bsed_eng_female;



$sql_admitted_bsed_math = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bsed_math_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Secondary Education Major in Mathematics'
    GROUP BY LOWER(sex)
";

$result_admitted_bsed_math = $conn->query($sql_admitted_bsed_math);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsed_math) {
    die("Query failed: " . $conn->error);
}

$total_bsed_math_male = 0;
$total_bsed_math_female = 0;

if ($result_admitted_bsed_math->num_rows > 0) {
    while ($row = $result_admitted_bsed_math->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bsed_math_male = $row['total_bsed_math_students'];
        } elseif ($gender === 'female') {
            $total_bsed_math_female = $row['total_bsed_math_students'];
        }
    }
}

$result_admitted_bsed_math->free();

$total_bsed_math_students = $total_bsed_math_male + $total_bsed_math_female;



$sql_admitted_bsed_sci = "
    SELECT LOWER(sex) AS sex, COUNT(*) AS total_bsed_sci_students
    FROM tb_stud_personal
    WHERE program = 'Bachelor of Secondary Education Major in Sciences'
    GROUP BY LOWER(sex)
";

$result_admitted_bsed_sci = $conn->query($sql_admitted_bsed_sci);

// Debugging: Check if query execution was successful
if (!$result_admitted_bsed_sci) {
    die("Query failed: " . $conn->error);
}

$total_bsed_sci_male = 0;
$total_bsed_sci_female = 0;

if ($result_admitted_bsed_sci->num_rows > 0) {
    while ($row = $result_admitted_bsed_sci->fetch_assoc()) {

        $gender = $row['sex']; // Already converted to lowercase in SQL

        if ($gender === 'male') {
            $total_bsed_sci_male = $row['total_bsed_sci_students'];
        } elseif ($gender === 'female') {
            $total_bsed_sci_female = $row['total_bsed_sci_students'];
        }
    }
}

$result_admitted_bsed_sci->free();

$total_bsed_sci_students = $total_bsed_sci_male + $total_bsed_sci_female;

$low_income_admitted = ( $total_first_low_income / $total_first_pop ) * 100;
$low_income_admitted = number_format($low_income_admitted, 2);


//====================================1.3.2 Graduation/completion targets of low-income students===============================

$sql_grad_low_stud = "
    SELECT SUM(campus_admission_low_income_studs) AS total_low_income_studs
    FROM tb_admission_target_stud
";

$graduate_low_stud_count = $conn->query($sql_grad_low_stud);

$total_graduate_low_stud = 0;

if ($graduate_low_stud_count && $graduate_low_stud_count->num_rows > 0) {
    $row = $graduate_low_stud_count->fetch_assoc();
    $total_graduate_low_stud = $row['total_low_income_studs'] ?? 0;
}

// Close the result set
$graduate_low_stud_count->free();



// $sql_grad_low_income = "
//     SELECT SUM(percentage_low_income_graduates) AS percent_grad_low_income
//     FROM tb_admission_target_stud
// ";

// $percent_grad_low_stud_count = $conn->query($sql_grad_low_income);

// $total_percent_grad_low_stud = 0;

// if ($percent_grad_low_stud_count && $percent_grad_low_stud_count->num_rows > 0) {
//     $row = $percent_grad_low_stud_count->fetch_assoc();
//     $total_percent_grad_low_stud = $row['percent_grad_low_income'] ?? 0;
// }

// // Close the result set
// $percent_grad_low_stud_count->free();



$sql_male_addmiss_prog_bsa = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Public Administration'
";

$male_addmiss_prog_bsa_count = $conn->query($sql_male_addmiss_prog_bsa);

$total_male_addmiss_prog_bsa = 0;

if ($male_addmiss_prog_bsa_count && $male_addmiss_prog_bsa_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsa_count->fetch_assoc();
    $total_male_addmiss_prog_bsa = $row['male_graduates_addmiss'] ?? 0;
}

// Close the result set
$male_addmiss_prog_bsa_count->free();


$sql_female_addmiss_prog_bsa = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss
    FROM tb_admission_program WHERE program = 'Bachelor of Public Administration'
";

$female_addmiss_prog_bsa_count = $conn->query($sql_female_addmiss_prog_bsa);

$total_female_addmiss_prog_bsa = 0;

if ($female_addmiss_prog_bsa_count && $female_addmiss_prog_bsa_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsa_count->fetch_assoc();
    $total_female_addmiss_prog_bsa = $row['female_graduates_addmiss'] ?? 0;
}

// Close the result set
$female_addmiss_prog_bsa_count->free();


$total_addmiss_prog_bsa = $total_male_addmiss_prog_bsa + $total_female_addmiss_prog_bsa;



$sql_male_addmiss_prog_bsa_hrm = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science Business Administration Major in Human Resource Management'
";

$male_addmiss_prog_bsa_hrm_count = $conn->query($sql_male_addmiss_prog_bsa_hrm);

$total_male_addmiss_prog_bsa_hrm = 0;

if ($male_addmiss_prog_bsa_hrm_count && $male_addmiss_prog_bsa_hrm_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsa_hrm_count->fetch_assoc();
    $total_male_addmiss_prog_bsa_hrm = $row['male_graduates_addmiss'] ?? 0;
}

$male_addmiss_prog_bsa_hrm_count->free();

$sql_female_addmiss_prog_bsa_hrm = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science Business Administration Major in Human Resource Management'
";

$female_addmiss_prog_bsa_hrm_count = $conn->query($sql_female_addmiss_prog_bsa_hrm);

$total_female_addmiss_prog_bsa_hrm = 0;

if ($female_addmiss_prog_bsa_hrm_count && $female_addmiss_prog_bsa_hrm_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsa_hrm_count->fetch_assoc();
    $total_female_addmiss_prog_bsa_hrm = $row['female_graduates_addmiss'] ?? 0;
}

$female_addmiss_prog_bsa_hrm_count->free();

$total_addmiss_prog_bsa_hrm = $total_male_addmiss_prog_bsa_hrm + $total_female_addmiss_prog_bsa_hrm;



$sql_male_addmiss_prog_bsa_mkt = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science Business Administration Major in Marketing Resource Management'
";

$male_addmiss_prog_bsa_mkt_count = $conn->query($sql_male_addmiss_prog_bsa_mkt);

$total_male_addmiss_prog_bsa_mkt = 0;

if ($male_addmiss_prog_bsa_mkt_count && $male_addmiss_prog_bsa_mkt_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsa_mkt_count->fetch_assoc();
    $total_male_addmiss_prog_bsa_mkt = $row['male_graduates_addmiss'] ?? 0;
}

$male_addmiss_prog_bsa_mkt_count->free();

$sql_female_addmiss_prog_bsa_mkt = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science Business Administration Major in Marketing Resource Management'
";

$female_addmiss_prog_bsa_mkt_count = $conn->query($sql_female_addmiss_prog_bsa_mkt);

$total_female_addmiss_prog_bsa_mkt = 0;

if ($female_addmiss_prog_bsa_mkt_count && $female_addmiss_prog_bsa_mkt_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsa_mkt_count->fetch_assoc();
    $total_female_addmiss_prog_bsa_mkt = $row['female_graduates_addmiss'] ?? 0;
}

$female_addmiss_prog_bsa_mkt_count->free();

$total_addmiss_prog_bsa_mkt = $total_male_addmiss_prog_bsa_mkt + $total_female_addmiss_prog_bsa_mkt;


$sql_male_addmiss_prog_bsa_ops = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_ops
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science Business Administration Major in Operations Management'
";

$male_addmiss_prog_bsa_ops_count = $conn->query($sql_male_addmiss_prog_bsa_ops);

$total_male_addmiss_prog_bsa_ops = 0;

if ($male_addmiss_prog_bsa_ops_count && $male_addmiss_prog_bsa_ops_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsa_ops_count->fetch_assoc();
    $total_male_addmiss_prog_bsa_ops = $row['male_graduates_addmiss_ops'] ?? 0;
}

$male_addmiss_prog_bsa_ops_count->free();

$sql_female_addmiss_prog_bsa_ops = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_ops
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science Business Administration Major in Operations Management'
";

$female_addmiss_prog_bsa_ops_count = $conn->query($sql_female_addmiss_prog_bsa_ops);

$total_female_addmiss_prog_bsa_ops = 0;

if ($female_addmiss_prog_bsa_ops_count && $female_addmiss_prog_bsa_ops_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsa_ops_count->fetch_assoc();
    $total_female_addmiss_prog_bsa_ops = $row['female_graduates_addmiss_ops'] ?? 0;
}

$female_addmiss_prog_bsa_ops_count->free();

$total_addmiss_prog_bsa_ops = $total_male_addmiss_prog_bsa_ops + $total_female_addmiss_prog_bsa_ops;



$sql_male_addmiss_prog_bsa_ma = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_ma
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Management Accounting'
";

$male_addmiss_prog_bsa_ma_count = $conn->query($sql_male_addmiss_prog_bsa_ma);

$total_male_addmiss_prog_bsa_ma = 0;

if ($male_addmiss_prog_bsa_ma_count && $male_addmiss_prog_bsa_ma_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsa_ma_count->fetch_assoc();
    $total_male_addmiss_prog_bsa_ma = $row['male_graduates_addmiss_ma'] ?? 0;
}

$male_addmiss_prog_bsa_ma_count->free();

$sql_female_addmiss_prog_bsa_ma = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_ma
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Management Accounting'
";

$female_addmiss_prog_bsa_ma_count = $conn->query($sql_female_addmiss_prog_bsa_ma);

$total_female_addmiss_prog_bsa_ma = 0;

if ($female_addmiss_prog_bsa_ma_count && $female_addmiss_prog_bsa_ma_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsa_ma_count->fetch_assoc();
    $total_female_addmiss_prog_bsa_ma = $row['female_graduates_addmiss_ma'] ?? 0;
}

$female_addmiss_prog_bsa_ma_count->free();

$total_addmiss_prog_bsa_ma = $total_male_addmiss_prog_bsa_ma + $total_female_addmiss_prog_bsa_ma;



$sql_male_addmiss_prog_bsc_psych = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_psych
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Psychology'
";

$male_addmiss_prog_bsc_psych_count = $conn->query($sql_male_addmiss_prog_bsc_psych);

$total_male_addmiss_prog_bsc_psych = 0;

if ($male_addmiss_prog_bsc_psych_count && $male_addmiss_prog_bsc_psych_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsc_psych_count->fetch_assoc();
    $total_male_addmiss_prog_bsc_psych = $row['male_graduates_addmiss_psych'] ?? 0;
}

$male_addmiss_prog_bsc_psych_count->free();

$sql_female_addmiss_prog_bsc_psych = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_psych
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Psychology'
";

$female_addmiss_prog_bsc_psych_count = $conn->query($sql_female_addmiss_prog_bsc_psych);

$total_female_addmiss_prog_bsc_psych = 0;

if ($female_addmiss_prog_bsc_psych_count && $female_addmiss_prog_bsc_psych_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsc_psych_count->fetch_assoc();
    $total_female_addmiss_prog_bsc_psych = $row['female_graduates_addmiss_psych'] ?? 0;
}

$female_addmiss_prog_bsc_psych_count->free();

$total_addmiss_prog_bsc_psych = $total_male_addmiss_prog_bsc_psych + $total_female_addmiss_prog_bsc_psych;



$sql_male_addmiss_prog_ba_comm = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_comm
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Arts in Communication'
";

$male_addmiss_prog_ba_comm_count = $conn->query($sql_male_addmiss_prog_ba_comm);

$total_male_addmiss_prog_ba_comm = 0;

if ($male_addmiss_prog_ba_comm_count && $male_addmiss_prog_ba_comm_count->num_rows > 0) {
    $row = $male_addmiss_prog_ba_comm_count->fetch_assoc();
    $total_male_addmiss_prog_ba_comm = $row['male_graduates_addmiss_comm'] ?? 0;
}

$male_addmiss_prog_ba_comm_count->free();

$sql_female_addmiss_prog_ba_comm = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_comm
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Arts in Communication'
";

$female_addmiss_prog_ba_comm_count = $conn->query($sql_female_addmiss_prog_ba_comm);

$total_female_addmiss_prog_ba_comm = 0;

if ($female_addmiss_prog_ba_comm_count && $female_addmiss_prog_ba_comm_count->num_rows > 0) {
    $row = $female_addmiss_prog_ba_comm_count->fetch_assoc();
    $total_female_addmiss_prog_ba_comm = $row['female_graduates_addmiss_comm'] ?? 0;
}

$female_addmiss_prog_ba_comm_count->free();

$total_addmiss_prog_ba_comm = $total_male_addmiss_prog_ba_comm + $total_female_addmiss_prog_ba_comm;



$sql_male_addmiss_prog_bsc_ie = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_ie
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Industrial Engineering'
";

$male_addmiss_prog_bsc_ie_count = $conn->query($sql_male_addmiss_prog_bsc_ie);

$total_male_addmiss_prog_bsc_ie = 0;

if ($male_addmiss_prog_bsc_ie_count && $male_addmiss_prog_bsc_ie_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsc_ie_count->fetch_assoc();
    $total_male_addmiss_prog_bsc_ie = $row['male_graduates_addmiss_ie'] ?? 0;
}

$male_addmiss_prog_bsc_ie_count->free();

$sql_female_addmiss_prog_bsc_ie = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_ie
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Industrial Engineering'
";

$female_addmiss_prog_bsc_ie_count = $conn->query($sql_female_addmiss_prog_bsc_ie);

$total_female_addmiss_prog_bsc_ie = 0;

if ($female_addmiss_prog_bsc_ie_count && $female_addmiss_prog_bsc_ie_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsc_ie_count->fetch_assoc();
    $total_female_addmiss_prog_bsc_ie = $row['female_graduates_addmiss_ie'] ?? 0;
}

$female_addmiss_prog_bsc_ie_count->free();

$total_addmiss_prog_bsc_ie = $total_male_addmiss_prog_bsc_ie + $total_female_addmiss_prog_bsc_ie;



$sql_male_addmiss_prog_bit_et = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_et
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Industrial Technology - Electrical Technology'
";

$male_addmiss_prog_bit_et_count = $conn->query($sql_male_addmiss_prog_bit_et);

$total_male_addmiss_prog_bit_et = 0;

if ($male_addmiss_prog_bit_et_count && $male_addmiss_prog_bit_et_count->num_rows > 0) {
    $row = $male_addmiss_prog_bit_et_count->fetch_assoc();
    $total_male_addmiss_prog_bit_et = $row['male_graduates_addmiss_et'] ?? 0;
}

$male_addmiss_prog_bit_et_count->free();

$sql_female_addmiss_prog_bit_et = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_et
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Industrial Technology - Electrical Technology'
";

$female_addmiss_prog_bit_et_count = $conn->query($sql_female_addmiss_prog_bit_et);

$total_female_addmiss_prog_bit_et = 0;

if ($female_addmiss_prog_bit_et_count && $female_addmiss_prog_bit_et_count->num_rows > 0) {
    $row = $female_addmiss_prog_bit_et_count->fetch_assoc();
    $total_female_addmiss_prog_bit_et = $row['female_graduates_addmiss_et'] ?? 0;
}

$female_addmiss_prog_bit_et_count->free();

$total_addmiss_prog_bit_et = $total_male_addmiss_prog_bit_et + $total_female_addmiss_prog_bit_et;


$sql_male_addmiss_prog_bit_elex = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_elex
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Industrial Technology - Electronics Technology'
";

$male_addmiss_prog_bit_elex_count = $conn->query($sql_male_addmiss_prog_bit_elex);

$total_male_addmiss_prog_bit_elex = 0;

if ($male_addmiss_prog_bit_elex_count && $male_addmiss_prog_bit_elex_count->num_rows > 0) {
    $row = $male_addmiss_prog_bit_elex_count->fetch_assoc();
    $total_male_addmiss_prog_bit_elex = $row['male_graduates_addmiss_elex'] ?? 0;
}

$male_addmiss_prog_bit_elex_count->free();

$sql_female_addmiss_prog_bit_elex = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_elex
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Industrial Technology - Electronics Technology'
";

$female_addmiss_prog_bit_elex_count = $conn->query($sql_female_addmiss_prog_bit_elex);

$total_female_addmiss_prog_bit_elex = 0;

if ($female_addmiss_prog_bit_elex_count && $female_addmiss_prog_bit_elex_count->num_rows > 0) {
    $row = $female_addmiss_prog_bit_elex_count->fetch_assoc();
    $total_female_addmiss_prog_bit_elex = $row['female_graduates_addmiss_elex'] ?? 0;
}

$female_addmiss_prog_bit_elex_count->free();

$total_addmiss_prog_bit_elex = $total_male_addmiss_prog_bit_elex + $total_female_addmiss_prog_bit_elex;



$sql_male_addmiss_prog_bit_ict = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_ict
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Industrial Technology - Instrumental and Control Technology'
";

$male_addmiss_prog_bit_ict_count = $conn->query($sql_male_addmiss_prog_bit_ict);

$total_male_addmiss_prog_bit_ict = 0;

if ($male_addmiss_prog_bit_ict_count && $male_addmiss_prog_bit_ict_count->num_rows > 0) {
    $row = $male_addmiss_prog_bit_ict_count->fetch_assoc();
    $total_male_addmiss_prog_bit_ict = $row['male_graduates_addmiss_ict'] ?? 0;
}

$male_addmiss_prog_bit_ict_count->free();

$sql_female_addmiss_prog_bit_ict = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_ict
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Industrial Technology - Instrumental and Control Technology'
";

$female_addmiss_prog_bit_ict_count = $conn->query($sql_female_addmiss_prog_bit_ict);

$total_female_addmiss_prog_bit_ict = 0;

if ($female_addmiss_prog_bit_ict_count && $female_addmiss_prog_bit_ict_count->num_rows > 0) {
    $row = $female_addmiss_prog_bit_ict_count->fetch_assoc();
    $total_female_addmiss_prog_bit_ict = $row['female_graduates_addmiss_ict'] ?? 0;
}

$female_addmiss_prog_bit_ict_count->free();

$total_addmiss_prog_bit_ict = $total_male_addmiss_prog_bit_ict + $total_female_addmiss_prog_bit_ict;



$sql_male_addmiss_prog_bit_ct = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_ct
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Industrial Technology - Computer Technology'
";

$male_addmiss_prog_bit_ct_count = $conn->query($sql_male_addmiss_prog_bit_ct);

$total_male_addmiss_prog_bit_ct = 0;

if ($male_addmiss_prog_bit_ct_count && $male_addmiss_prog_bit_ct_count->num_rows > 0) {
    $row = $male_addmiss_prog_bit_ct_count->fetch_assoc();
    $total_male_addmiss_prog_bit_ct = $row['male_graduates_addmiss_ct'] ?? 0;
}

$male_addmiss_prog_bit_ct_count->free();

$sql_female_addmiss_prog_bit_ct = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_ct
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Industrial Technology - Computer Technology'
";

$female_addmiss_prog_bit_ct_count = $conn->query($sql_female_addmiss_prog_bit_ct);

$total_female_addmiss_prog_bit_ct = 0;

if ($female_addmiss_prog_bit_ct_count && $female_addmiss_prog_bit_ct_count->num_rows > 0) {
    $row = $female_addmiss_prog_bit_ct_count->fetch_assoc();
    $total_female_addmiss_prog_bit_ct = $row['female_graduates_addmiss_ct'] ?? 0;
}

$female_addmiss_prog_bit_ct_count->free();

$total_addmiss_prog_bit_ct = $total_male_addmiss_prog_bit_ct + $total_female_addmiss_prog_bit_ct;



$sql_male_addmiss_prog_bscs = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_bscs
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Computer Science'
";

$male_addmiss_prog_bscs_count = $conn->query($sql_male_addmiss_prog_bscs);

$total_male_addmiss_prog_bscs = 0;

if ($male_addmiss_prog_bscs_count && $male_addmiss_prog_bscs_count->num_rows > 0) {
    $row = $male_addmiss_prog_bscs_count->fetch_assoc();
    $total_male_addmiss_prog_bscs = $row['male_graduates_addmiss_bscs'] ?? 0;
}

$male_addmiss_prog_bscs_count->free();

$sql_female_addmiss_prog_bscs = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_bscs
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Computer Science'
";

$female_addmiss_prog_bscs_count = $conn->query($sql_female_addmiss_prog_bscs);

$total_female_addmiss_prog_bscs = 0;

if ($female_addmiss_prog_bscs_count && $female_addmiss_prog_bscs_count->num_rows > 0) {
    $row = $female_addmiss_prog_bscs_count->fetch_assoc();
    $total_female_addmiss_prog_bscs = $row['female_graduates_addmiss_bscs'] ?? 0;
}

$female_addmiss_prog_bscs_count->free();

$total_addmiss_prog_bscs = $total_male_addmiss_prog_bscs + $total_female_addmiss_prog_bscs;


$sql_male_addmiss_prog_bsit = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_bsit
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Information Technology'
";

$male_addmiss_prog_bsit_count = $conn->query($sql_male_addmiss_prog_bsit);

$total_male_addmiss_prog_bsit = 0;

if ($male_addmiss_prog_bsit_count && $male_addmiss_prog_bsit_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsit_count->fetch_assoc();
    $total_male_addmiss_prog_bsit = $row['male_graduates_addmiss_bsit'] ?? 0;
}

$male_addmiss_prog_bsit_count->free();

$sql_female_addmiss_prog_bsit = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_bsit
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Science in Information Technology'
";

$female_addmiss_prog_bsit_count = $conn->query($sql_female_addmiss_prog_bsit);

$total_female_addmiss_prog_bsit = 0;

if ($female_addmiss_prog_bsit_count && $female_addmiss_prog_bsit_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsit_count->fetch_assoc();
    $total_female_addmiss_prog_bsit = $row['female_graduates_addmiss_bsit'] ?? 0;
}

$female_addmiss_prog_bsit_count->free();

$total_addmiss_prog_bsit = $total_male_addmiss_prog_bsit + $total_female_addmiss_prog_bsit;


$sql_male_addmiss_prog_bsed_eng = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_bsed_eng
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Secondary Education Major in English'
";

$male_addmiss_prog_bsed_eng_count = $conn->query($sql_male_addmiss_prog_bsed_eng);

$total_male_addmiss_prog_bsed_eng = 0;

if ($male_addmiss_prog_bsed_eng_count && $male_addmiss_prog_bsed_eng_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsed_eng_count->fetch_assoc();
    $total_male_addmiss_prog_bsed_eng = $row['male_graduates_addmiss_bsed_eng'] ?? 0;
}

$male_addmiss_prog_bsed_eng_count->free();

$sql_female_addmiss_prog_bsed_eng = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_bsed_eng
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Secondary Education Major in English'
";

$female_addmiss_prog_bsed_eng_count = $conn->query($sql_female_addmiss_prog_bsed_eng);

$total_female_addmiss_prog_bsed_eng = 0;

if ($female_addmiss_prog_bsed_eng_count && $female_addmiss_prog_bsed_eng_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsed_eng_count->fetch_assoc();
    $total_female_addmiss_prog_bsed_eng = $row['female_graduates_addmiss_bsed_eng'] ?? 0;
}

$female_addmiss_prog_bsed_eng_count->free();

$total_addmiss_prog_bsed_eng = $total_male_addmiss_prog_bsed_eng + $total_female_addmiss_prog_bsed_eng;



$sql_male_addmiss_prog_bsed_math = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_bsed_math
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Secondary Education Major in Mathematics'
";

$male_addmiss_prog_bsed_math_count = $conn->query($sql_male_addmiss_prog_bsed_math);

$total_male_addmiss_prog_bsed_math = 0;

if ($male_addmiss_prog_bsed_math_count && $male_addmiss_prog_bsed_math_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsed_math_count->fetch_assoc();
    $total_male_addmiss_prog_bsed_math = $row['male_graduates_addmiss_bsed_math'] ?? 0;
}

$male_addmiss_prog_bsed_math_count->free();

$sql_female_addmiss_prog_bsed_math = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_bsed_math
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Secondary Education Major in Mathematics'
";

$female_addmiss_prog_bsed_math_count = $conn->query($sql_female_addmiss_prog_bsed_math);

$total_female_addmiss_prog_bsed_math = 0;

if ($female_addmiss_prog_bsed_math_count && $female_addmiss_prog_bsed_math_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsed_math_count->fetch_assoc();
    $total_female_addmiss_prog_bsed_math = $row['female_graduates_addmiss_bsed_math'] ?? 0;
}

$female_addmiss_prog_bsed_math_count->free();

$total_addmiss_prog_bsed_math = $total_male_addmiss_prog_bsed_math + $total_female_addmiss_prog_bsed_math;



$sql_male_addmiss_prog_bsed_sci = "
    SELECT SUM(total_male_graduates) AS male_graduates_addmiss_bsed_sci
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Secondary Education Major in Sciences'
";

$male_addmiss_prog_bsed_sci_count = $conn->query($sql_male_addmiss_prog_bsed_sci);

$total_male_addmiss_prog_bsed_sci = 0;

if ($male_addmiss_prog_bsed_sci_count && $male_addmiss_prog_bsed_sci_count->num_rows > 0) {
    $row = $male_addmiss_prog_bsed_sci_count->fetch_assoc();
    $total_male_addmiss_prog_bsed_sci = $row['male_graduates_addmiss_bsed_sci'] ?? 0;
}

$male_addmiss_prog_bsed_sci_count->free();

$sql_female_addmiss_prog_bsed_sci = "
    SELECT SUM(total_female_graduates) AS female_graduates_addmiss_bsed_sci
    FROM tb_admission_program 
    WHERE program = 'Bachelor of Secondary Education Major in Sciences'
";

$female_addmiss_prog_bsed_sci_count = $conn->query($sql_female_addmiss_prog_bsed_sci);

$total_female_addmiss_prog_bsed_sci = 0;

if ($female_addmiss_prog_bsed_sci_count && $female_addmiss_prog_bsed_sci_count->num_rows > 0) {
    $row = $female_addmiss_prog_bsed_sci_count->fetch_assoc();
    $total_female_addmiss_prog_bsed_sci = $row['female_graduates_addmiss_bsed_sci'] ?? 0;
}

$female_addmiss_prog_bsed_sci_count->free();

$total_addmiss_prog_bsed_sci = $total_male_addmiss_prog_bsed_sci + $total_female_addmiss_prog_bsed_sci;



$sql_male_grad_low = "
    SELECT SUM(total_male_low_income) AS total_male_grad_low_studs
    FROM tb_admission_target_stud
";

$male_grad_low_count = $conn->query($sql_male_grad_low);

$total_male_grad_low = 0;

if ($male_grad_low_count && $male_grad_low_count->num_rows > 0) {
    $row = $male_grad_low_count->fetch_assoc();
    $total_male_grad_low = $row['total_male_grad_low_studs'] ?? 0;
}

// Close the result set
$male_grad_low_count->free();


$sql_female_grad_low = "
    SELECT SUM(total_female_low_income) AS total_female_grad_low_studs
    FROM tb_admission_target_stud
";

$female_grad_low_count = $conn->query($sql_female_grad_low);

$total_female_grad_low = 0;

if ($female_grad_low_count && $female_grad_low_count->num_rows > 0) {
    $row = $female_grad_low_count->fetch_assoc();
    $total_female_grad_low = $row['total_female_grad_low_studs'] ?? 0;
}

// Close the result set
$female_grad_low_count->free();


$sql_total_grad_low = "
    SELECT SUM(total_low_income_stud) AS total_grad_low_studs
    FROM tb_admission_target_stud
";

$total_grad_low_count = $conn->query($sql_total_grad_low);

$total_grad_low_stud = 0;

if ($total_grad_low_count && $total_grad_low_count->num_rows > 0) {
    $row = $total_grad_low_count->fetch_assoc();
    $total_grad_low_stud = $row['total_grad_low_studs'] ?? 0;
}

// Close the result set
$total_grad_low_count->free();



//====================================1.3.3 Low-income student support (provided and directed by the institution)===============================

$sql_low_income_meal_cut = "
    SELECT LOWER(p.sex) AS sex, COUNT(*) AS total_students
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    JOIN tb_stud_medical m ON f.stud_ID = m.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND m.cut_skip = 'Yes'
    GROUP BY LOWER(p.sex)
";

$result_low_income_meal_cut = $conn->query($sql_low_income_meal_cut);

// Debugging: Check if query execution was successful
if (!$result_low_income_meal_cut) {
    die("Query failed: " . $conn->error);
}

$total_male = 0;
$total_female = 0;

if ($result_low_income_meal_cut->num_rows > 0) {
    while ($row = $result_low_income_meal_cut->fetch_assoc()) {
        
        $gender = $row['sex'];

        if ($gender === 'male') {
            $total_male = $row['total_students'];
        } elseif ($gender === 'female') {
            $total_female = $row['total_students'];
        }
    }
}

$result_low_income_meal_cut->free();

$total_students_cut_meals = $total_male + $total_female;


$sql_low_income_eat_less = "
    SELECT LOWER(p.sex) AS sex, COUNT(*) AS total_low_income_eat_less
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    JOIN tb_stud_medical m ON f.stud_ID = m.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND m.eat_less = 'yes'
    GROUP BY LOWER(p.sex)
";

$result_low_income_eat_less = $conn->query($sql_low_income_eat_less);

// Debugging: Check if query execution was successful
if (!$result_low_income_eat_less) {
    die("Query failed: " . $conn->error);
}

$total_low_income_male = 0;
$total_low_income_female = 0;

if ($result_low_income_eat_less->num_rows > 0) {
    while ($row = $result_low_income_eat_less->fetch_assoc()) {

        $gender = $row['sex'];

        if ($gender === 'male') {
            $total_low_income_male = $row['total_low_income_eat_less'];
        } elseif ($gender === 'female') {
            $total_low_income_female = $row['total_low_income_eat_less'];
        }
    }
}

$result_low_income_eat_less->free();

$total_low_income_students_eat_less = $total_low_income_male + $total_low_income_female;


$sql_low_income_dormitory = "
    SELECT LOWER(p.sex) AS sex, COUNT(*) AS total_low_income_dormitory
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND f.living_arrangement = 'Boarding House' AND f.living_arrangement = 'Dormitory'
    GROUP BY LOWER(p.sex)
";

$result_low_income_dormitory = $conn->query($sql_low_income_dormitory);

// Debugging: Check if query execution was successful
if (!$result_low_income_dormitory) {
    die("Query failed: " . $conn->error);
}

$total_low_income_male_dormitory = 0;
$total_low_income_female_dormitory = 0;

if ($result_low_income_dormitory->num_rows > 0) {
    while ($row = $result_low_income_dormitory->fetch_assoc()) {

        $gender = $row['sex'];

        if ($gender === 'male') {
            $total_low_income_male_dormitory = $row['total_low_income_dormitory'];
        } elseif ($gender === 'female') {
            $total_low_income_female_dormitory = $row['total_low_income_dormitory'];
        }
    }
}

$result_low_income_dormitory->free();

$total_low_income_students_dormitory = $total_low_income_male_dormitory + $total_low_income_female_dormitory;



$sql_low_income_high_commute = "
    SELECT LOWER(p.sex) AS sex, COUNT(*) AS total_low_income_high_commute
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND (f.commute_fare = 'Php 101 - Php 500' OR f.commute_fare = 'Php 501 - above')
    GROUP BY LOWER(p.sex)
";

$result_low_income_high_commute = $conn->query($sql_low_income_high_commute);

// Debugging: Check if query execution was successful
if (!$result_low_income_high_commute) {
    die("Query failed: " . $conn->error);
}

$total_male_high_commute = 0;
$total_female_high_commute = 0;

if ($result_low_income_high_commute->num_rows > 0) {
    while ($row = $result_low_income_high_commute->fetch_assoc()) {

        $gender = $row['sex'];

        if ($gender === 'male') {
            $total_male_high_commute = $row['total_low_income_high_commute'];
        } elseif ($gender === 'female') {
            $total_female_high_commute = $row['total_low_income_high_commute'];
        }
    }
}

$result_low_income_high_commute->free();

$total_students_high_commute = $total_male_high_commute + $total_female_high_commute;



$sql_low_income_legal_assist = "
    SELECT LOWER(p.sex) AS sex, COUNT(*) AS total_low_income_legal_assist
    FROM tb_stud_financial f
    JOIN tb_stud_personal p ON f.stud_ID = p.stud_ID
    JOIN tb_stud_accessibility a ON f.stud_ID = a.stud_ID
    WHERE f.monthly_income = 'Less than Php 10,957' 
    AND a.need_legal_assist = 'Yes'
    GROUP BY LOWER(p.sex)
";

$result_low_income_legal_assist = $conn->query($sql_low_income_legal_assist);

// Debugging: Check if query execution was successful
if (!$result_low_income_legal_assist) {
    die("Query failed: " . $conn->error);
}

$total_male_legal_assist = 0;
$total_female_legal_assist = 0;

if ($result_low_income_legal_assist->num_rows > 0) {
    while ($row = $result_low_income_legal_assist->fetch_assoc()) {

        $gender = $row['sex'];

        if ($gender === 'male') {
            $total_male_legal_assist = $row['total_low_income_legal_assist'];
        } elseif ($gender === 'female') {
            $total_female_legal_assist = $row['total_low_income_legal_assist'];
        }
    }
}

$result_low_income_legal_assist->free();

$total_students_legal_assist = $total_male_legal_assist + $total_female_legal_assist;



// SQL query to sum the total low-income support
$sql_sdg1_ppa2 = "SELECT SUM(total_ppa) AS sdg1_ppa2 
                    FROM tb_low_income_student_support_pts 
                    WHERE sdg_id = 1 AND created_year = 2024";

// Execute the count query
$sdg1_ppa2_result = $conn->query($sql_sdg1_ppa2);

// Fetch results for the count
$sdg1_ppa2 = 0;

if ($sdg1_ppa2_result && $sdg1_ppa2_result->num_rows > 0) {
    $countRow = $sdg1_ppa2_result->fetch_assoc();
    $sdg1_ppa2 = $countRow['sdg1_ppa2'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg1_ppa2_details = "SELECT ssp.total_ppa, ssp.sdg_id, ssp.created_year, dss.ppa_title, dss.ppa_desc, dss.total_cost, dss.fund_source FROM tb_low_income_student_support_pts ssp JOIN tb_ppa_details_stud_support dss ON dss.points_id = ssp.id WHERE ssp.sdg_id = 1 AND ssp.created_year = 2024;";

// Initialize an array to hold details
$sdg1_ppa2_details = [];

// Execute the query
$sdg1_ppa2_details_result = $conn->query($sql_sdg1_ppa2_details);

// Check if there are results
if ($sdg1_ppa2_details_result && $sdg1_ppa2_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg1_ppa2_details_result->fetch_assoc()) {
        // Store details
        $sdg1_ppa2_details[] = [
            'title' => $row['ppa_title'],
            'description' => $row['ppa_desc'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg1_ppa2_details_result->close();

//==================================================1.3.4 Student Employment============================================================

$sql_total_male_working_stud = 
"SELECT COUNT(*) as male_working_population
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Male' AND f.working_student = 'Yes' 
";

$male_working_stud_count = $conn->query($sql_total_male_working_stud);

$total_male_working_stud = 0;

if ($male_working_stud_count && $male_working_stud_count->num_rows > 0) {
    $row = $male_working_stud_count->fetch_assoc();
    $total_male_working_stud = $row['male_working_population'];
}

// Close the result set
$male_working_stud_count->free();


$sql_total_female_working_stud = 
"SELECT COUNT(*) as female_working_population
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Female' AND f.working_student = 'Yes' 
";

$female_working_stud_count = $conn->query($sql_total_female_working_stud);

$total_female_working_stud = 0;

if ($female_working_stud_count && $female_working_stud_count->num_rows > 0) {
    $row = $female_working_stud_count->fetch_assoc();
    $total_female_working_stud = $row['female_working_population'];
}

// Close the result set
$female_working_stud_count->free();

$total_working_students = $total_male_working_stud + $total_female_working_stud;


$sql_total_female_working_stud = 
"SELECT COUNT(*) as female_working_population
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Female' AND f.working_student = 'Yes' 
";

$female_working_stud_count = $conn->query($sql_total_female_working_stud);

$total_female_working_stud = 0;

if ($female_working_stud_count && $female_working_stud_count->num_rows > 0) {
    $row = $female_working_stud_count->fetch_assoc();
    $total_female_working_stud = $row['female_working_population'];
}

// Close the result set
$female_working_stud_count->free();

$total_working_students = $total_male_working_stud + $total_female_working_stud;


$sql_total_first_working_stud =
"SELECT COUNT(*) as first_working_population
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.year = 'First Year' AND f.working_student = 'Yes' 
";

$first_working_stud_count = $conn->query($sql_total_first_working_stud);

$total_first_working_stud = 0;

if ($first_working_stud_count && $first_working_stud_count->num_rows > 0) {
    $row = $first_working_stud_count->fetch_assoc();
    $total_first_working_stud = $row['first_working_population'];
}

// Close the result set
$first_working_stud_count->free();






$sql_total_second_working_stud =
"SELECT COUNT(*) as second_working_population
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.year = 'Second Year' AND f.working_student = 'Yes' 
";

$second_working_stud_count = $conn->query($sql_total_second_working_stud);

$total_second_working_stud = 0;

if ($second_working_stud_count && $second_working_stud_count->num_rows > 0) {
    $row = $second_working_stud_count->fetch_assoc();
    $total_second_working_stud = $row['second_working_population'];
}

// Close the result set
$second_working_stud_count->free();





$sql_total_third_working_stud =
"SELECT COUNT(*) as third_working_population
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.year = 'Third Year' AND f.working_student = 'Yes' 
";

$third_working_stud_count = $conn->query($sql_total_third_working_stud);

$total_third_working_stud = 0;

if ($third_working_stud_count && $third_working_stud_count->num_rows > 0) {
    $row = $third_working_stud_count->fetch_assoc();
    $total_third_working_stud = $row['third_working_population'];
}

// Close the result set
$third_working_stud_count->free();





$sql_total_fourth_working_stud =
"SELECT COUNT(*) as fourth_working_population
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.year = 'Fourth Year' AND f.working_student = 'Yes' 
";

$fourth_working_stud_count = $conn->query($sql_total_fourth_working_stud);

$total_fourth_working_stud = 0;

if ($fourth_working_stud_count && $fourth_working_stud_count->num_rows > 0) {
    $row = $fourth_working_stud_count->fetch_assoc();
    $total_fourth_working_stud = $row['fourth_working_population'];
}

// Close the result set
$fourth_working_stud_count->free();



$sql_male_low_working_stud = 
"SELECT COUNT(*) as male_low_working_stud
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Male' AND f.monthly_income = 'Less than Php 10,957' AND f.working_student = 'Yes' 
";

$male_low_working_stud_count = $conn->query($sql_male_low_working_stud);

$total_low_male_working_stud = 0;

if ($male_low_working_stud_count && $male_low_working_stud_count->num_rows > 0) {
    $row = $male_low_working_stud_count->fetch_assoc();
    $total_low_male_working_stud = $row['male_low_working_stud'];
}

// Close the result set
$male_low_working_stud_count->free();


$sql_female_low_working_stud = 
"SELECT COUNT(*) as female_low_working_stud
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Male' AND f.monthly_income = 'Less than Php 10,957' AND f.working_student = 'Yes' 
";

$female_low_working_stud_count = $conn->query($sql_female_low_working_stud);

$total_low_female_working_stud = 0;

if ($female_low_working_stud_count && $female_low_working_stud_count->num_rows > 0) {
    $row = $female_low_working_stud_count->fetch_assoc();
    $total_low_female_working_stud = $row['female_low_working_stud'];
}

// Close the result set
$female_low_working_stud_count->free();


$total_low_income_working_students = $total_low_male_working_stud +$total_low_female_working_stud;

$percent_low_income_working = ($total_low_income_working_students / $total_working_students ) * 100;
$percent_low_income_working = round($percent_low_income_working, 2);



$sql_male_stud_assist = 
"SELECT COUNT(*) as male_stud_assist
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Male' AND f.stud_assistant = 'Yes' 
";

$male_stud_assist_count = $conn->query($sql_male_stud_assist);

$total_male_stud_assist = 0;

if ($male_stud_assist_count && $male_stud_assist_count->num_rows > 0) {
    $row = $male_stud_assist_count->fetch_assoc();
    $total_male_stud_assist = $row['male_stud_assist'];
}

// Close the result set
$male_stud_assist_count->free();


$sql_female_stud_assist = 
"SELECT COUNT(*) as female_stud_assist
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Female' AND f.stud_assistant = 'Yes' ";

$female_stud_assist_count = $conn->query($sql_female_stud_assist);

$total_female_stud_assist = 0;

if ($female_stud_assist_count && $female_stud_assist_count->num_rows > 0) {
    $row = $female_stud_assist_count->fetch_assoc();
    $total_female_stud_assist = $row['female_stud_assist'];
}

// Close the result set
$female_stud_assist_count->free();


$total_stud_assist = $total_male_stud_assist + $total_female_stud_assist;





$sql_low_male_stud_assist = 
"SELECT COUNT(*) as low_male_stud_assist
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Male' AND f.monthly_income = 'Less than Php 10,957' AND f.stud_assistant = 'Yes' ";

$low_male_stud_assist_count = $conn->query($sql_low_male_stud_assist);

$total_low_male_stud_assist = 0;

if ($low_male_stud_assist_count && $low_male_stud_assist_count->num_rows > 0) {
    $row = $low_male_stud_assist_count->fetch_assoc();
    $total_low_male_stud_assist = $row['low_male_stud_assist'];
}

// Close the result set
$low_male_stud_assist_count->free();


$sql_low_female_stud_assist = 
"SELECT COUNT(*) as low_female_stud_assist
FROM tb_stud_personal p
JOIN tb_stud_financial f ON p.stud_ID = f.stud_ID
WHERE p.sex = 'Female' AND f.monthly_income = 'Less than Php 10,957' AND f.stud_assistant = 'Yes' ";

$low_female_stud_assist_count = $conn->query($sql_low_female_stud_assist);

$total_low_female_stud_assist = 0;

if ($low_female_stud_assist_count && $low_female_stud_assist_count->num_rows > 0) {
    $row = $low_female_stud_assist_count->fetch_assoc();
    $total_low_female_stud_assist = $row['low_female_stud_assist'];
}

// Close the result set
$low_female_stud_assist_count->free();


$total_low_stud_assist = $total_low_male_stud_assist + $total_low_female_stud_assist;

$percent_low_stud_assist = ($total_low_stud_assist / $total_stud_assist) * 100;
$percent_low_stud_assist = round($percent_low_stud_assist, 2);


//==================================================1.3.5 Student support from low-income countries============================================================

$sql_foreign_male_stud = "
SELECT COUNT(*) as foreign_male_stud
FROM tb_stud_personal
WHERE sex = 'Male' AND foreign_student = 'Yes' 
";

$foreign_male_stud_count = $conn->query($sql_foreign_male_stud);

$total_foreign_male_stud = 0;

if ($foreign_male_stud_count && $foreign_male_stud_count->num_rows > 0) {
    $row = $foreign_male_stud_count->fetch_assoc();
    $total_foreign_male_stud = $row['foreign_male_stud'];
}

// Close the result set
$foreign_male_stud_count->free();


$sql_foreign_female_stud = "
SELECT COUNT(*) as foreign_female_stud
FROM tb_stud_personal
WHERE sex = 'Female' AND foreign_student = 'Yes' 
";

$foreign_female_stud_count = $conn->query($sql_foreign_female_stud);

$total_foreign_female_stud = 0;

if ($foreign_female_stud_count && $foreign_female_stud_count->num_rows > 0) {
    $row = $foreign_female_stud_count->fetch_assoc();
    $total_foreign_female_stud = $row['foreign_female_stud'];
}

// Close the result set
$foreign_female_stud_count->free();


$total_foreign_stud = $total_foreign_male_stud + $total_foreign_female_stud;



$sql_foreign_male_stud_low = "
SELECT COUNT(*) as foreign_male_stud_low
FROM tb_stud_personal p
JOIN tb_stud_financial f ON f.stud_ID = p.stud_ID
WHERE p.sex = 'Male' AND p.foreign_student = 'Yes' AND f.monthly_income = 'Less than Php 10,957' 
";

$foreign_male_stud_low_count = $conn->query($sql_foreign_male_stud_low);

$total_foreign_male_stud_low = 0;

if ($foreign_male_stud_low_count && $foreign_male_stud_low_count->num_rows > 0) {
    $row = $foreign_male_stud_low_count->fetch_assoc();
    $total_foreign_male_stud_low = $row['foreign_male_stud_low'];
}

// Close the result set
$foreign_male_stud_low_count->free();

$sql_foreign_female_stud_low = "
SELECT COUNT(*) as foreign_female_stud_low
FROM tb_stud_personal p
JOIN tb_stud_financial f ON f.stud_ID = p.stud_ID
WHERE p.sex = 'Female' AND p.foreign_student = 'Yes' AND f.monthly_income = 'Less than Php 10,957' 
";

$foreign_female_stud_low_count = $conn->query($sql_foreign_female_stud_low);

$total_foreign_female_stud_low = 0;

if ($foreign_female_stud_low_count && $foreign_female_stud_low_count->num_rows > 0) {
    $row = $foreign_female_stud_low_count->fetch_assoc();
    $total_foreign_female_stud_low = $row['foreign_female_stud_low'];
}

// Close the result set
$foreign_female_stud_low_count->free();


$total_foreign_stud_low = $total_foreign_male_stud_low + $total_foreign_female_stud_low;



$sql_foreign_male_low_scholar = "
SELECT COUNT(*) as foreign_male_low_scholar
FROM tb_stud_personal p
JOIN tb_stud_financial f ON f.stud_ID = p.stud_ID
WHERE p.sex = 'Male' AND p.foreign_student = 'Yes' AND 
f.monthly_income = 'Less than Php 10,957' AND f.schor_recep = 'Yes' 
";

$foreign_male_low_scholar_count = $conn->query($sql_foreign_male_low_scholar);

$total_foreign_male_low_scholar = 0;

if ($foreign_male_low_scholar_count && $foreign_male_low_scholar_count->num_rows > 0) {
    $row = $foreign_male_low_scholar_count->fetch_assoc();
    $total_foreign_male_low_scholar = $row['foreign_male_low_scholar'];
}

// Close the result set
$foreign_male_low_scholar_count->free();

$sql_foreign_female_low_scholar = "
SELECT COUNT(*) as foreign_female_low_scholar
FROM tb_stud_personal p
JOIN tb_stud_financial f ON f.stud_ID = p.stud_ID
WHERE p.sex = 'Female' AND p.foreign_student = 'Yes' 
AND f.monthly_income = 'Less than Php 10,957' AND f.schor_recep = 'Yes'
";

$foreign_female_low_scholar_count = $conn->query($sql_foreign_female_low_scholar);

$total_foreign_female_low_scholar = 0;

if ($foreign_female_low_scholar_count && $foreign_female_low_scholar_count->num_rows > 0) {
    $row = $foreign_female_low_scholar_count->fetch_assoc();
    $total_foreign_female_low_scholar = $row['foreign_female_low_scholar'];
}

// Close the result set
$foreign_female_low_scholar_count->free();


$total_foreign_low_scholar = $total_foreign_male_low_scholar + $total_foreign_female_low_scholar;


$percentage_foreign_low = ($total_foreign_stud_low / $total_foreign_stud) * 100;
$percentage_foreign_low = round($percentage_foreign_low, 2);

$percentage_foreign_low_scholar = ($total_foreign_male_low_scholar / $total_foreign_stud) * 100;
$percentage_foreign_low_scholar = round($percentage_foreign_low_scholar, 2);




//==================================================1.4.1 Local Start-Up Assistance======================================================

// SQL query to sum the total low-income support
$sql_sdg1_ppa3 = "SELECT SUM(total_assistance_startup) AS sdg1_ppa3 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 1  AND created_year = 2024";

// Execute the count query
$sdg1_ppa3_result = $conn->query($sql_sdg1_ppa3);

// Fetch results for the count
$sdg1_ppa3 = 0;

if ($sdg1_ppa3_result && $sdg1_ppa3_result->num_rows > 0) {
    $countRow = $sdg1_ppa3_result->fetch_assoc();
    $sdg1_ppa3 = $countRow['sdg1_ppa3'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg1_ppa3_details = "SELECT pc.total_assistance_startup,
    pc.sdg_ID, pc.created_year, pd.title,
    pd.short_description, pd.total_cost, pd.fund_source
    FROM tb_ppa_contents pc
    JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID 
    WHERE pc.sdg_ID = 1 AND pc.created_year = 2024 AND pd.subindicator_no = '1.4.1' " ;

// Initialize an array to hold details
$sdg1_ppa3_details = [];

// Execute the query
$sdg1_ppa3_details_result = $conn->query($sql_sdg1_ppa3_details);

// Check if there are results
if ($sdg1_ppa3_details_result && $sdg1_ppa3_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg1_ppa3_details_result->fetch_assoc()) {
        // Store details
        $sdg1_ppa3_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
if ($sdg1_ppa3_details_result instanceof mysqli_result) {
    $sdg1_ppa3_details_result->free();
}


//======================================================1.4.2 Local Start-up Financial Assistance=====================================================


$sql_total_startup_financial = "
SELECT SUM(total_startups) as financial_startup
FROM tb_local_startup_financial

";

$total_startup_financial_count = $conn->query($sql_total_startup_financial);

$total_startup_financial = 0;

if ($total_startup_financial_count && $total_startup_financial_count->num_rows > 0) {
    $row = $total_startup_financial_count->fetch_assoc();
    $total_startup_financial = $row['financial_startup'];
}

// Close the result set
$total_startup_financial_count->free();



$sql_amount_startup_financial = "
SELECT SUM(total_amount) as amount_financial_startup
FROM tb_local_startup_financial

";

$amount_startup_financial_count = $conn->query($sql_amount_startup_financial);

$amount_startup_financial = 0;

if ($amount_startup_financial_count && $amount_startup_financial_count->num_rows > 0) {
    $row = $amount_startup_financial_count->fetch_assoc();
    $amount_startup_financial = $row['amount_financial_startup'];
}

// Close the result set
$amount_startup_financial_count->free();


$sql_fund_startup_financial = "
SELECT fund_source as fund_financial_startup
FROM tb_local_startup_financial

";

$fund_startup_financial_count = $conn->query($sql_fund_startup_financial);

$fund_startup_financial = 0;

if ($fund_startup_financial_count && $fund_startup_financial_count->num_rows > 0) {
    $row = $fund_startup_financial_count->fetch_assoc();
    $fund_startup_financial = $row['fund_financial_startup'];
}

// Close the result set
$fund_startup_financial_count->free();


$sql_list_startup_financial = "
SELECT list_startups as list_financial_startup
FROM tb_local_startup_financial

";

$list_startup_financial_count = $conn->query($sql_list_startup_financial);

$list_startup_financial = 0;

if ($list_startup_financial_count && $list_startup_financial_count->num_rows > 0) {
    $row = $list_startup_financial_count->fetch_assoc();
    $list_startup_financial = $row['list_financial_startup'];
}

// Close the result set
$list_startup_financial_count->free();

//==================================================1.4.3 Programmes for services access (extension services)==================================================


// SQL query to sum the total low-income support
$sql_sdg1_ppa4 = "SELECT SUM(total_ppas_community_access) AS sdg1_ppa4 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 1 AND created_year = 2024";

// Execute the count query
$sdg1_ppa4_result = $conn->query($sql_sdg1_ppa4);

// Fetch results for the count
$sdg1_ppa4 = 0;

if ($sdg1_ppa4_result && $sdg1_ppa4_result->num_rows > 0) {
    $countRow = $sdg1_ppa4_result->fetch_assoc();
    $sdg1_ppa4 = $countRow['sdg1_ppa4'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg1_ppa4_details = "SELECT pc.total_ppas_community_access,
    pc.sdg_ID, pc.created_year, pd.title,
    pd.short_description, pd.total_cost, pd.fund_source
    FROM tb_ppa_contents pc
    JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID 
    WHERE pc.sdg_ID = 1 AND pd.subindicator_no = '1.4.3' AND pc.created_year = 2024";

// Initialize an array to hold details
$sdg1_ppa4_details = [];

// Execute the query
$sdg1_ppa4_details_result = $conn->query($sql_sdg1_ppa4_details);

// Check if there are results
if ($sdg1_ppa4_details_result && $sdg1_ppa4_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg1_ppa4_details_result->fetch_assoc()) {
        // Store details
        $sdg1_ppa4_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg1_ppa4_details_result->close();


//==================================================1.5.1 Participation in policy addressing poverty==================================================

$sql_participation_policy = "
SELECT SUM(number_participation) as total_number_participation
FROM tb_participation_policy

";

$participation_policy_count = $conn->query($sql_participation_policy);

$participation_policy = 0;

if ($participation_policy_count && $participation_policy_count->num_rows > 0) {
    $row = $participation_policy_count->fetch_assoc();
    $participation_policy = $row['total_number_participation'];
}

// Close the result set
$participation_policy_count->free();



$sql_lvl_participation_policy = "
SELECT GROUP_CONCAT(DISTINCT NULLIF(level_participation, '') SEPARATOR ', ') as level_parti
FROM tb_participation_policy

";

$participation_level = $conn->query($sql_lvl_participation_policy);

$level_participation = 0;

if ($participation_level && $participation_level->num_rows > 0) {
    $row = $participation_level->fetch_assoc();
    $level_participation = $row['level_parti'];
}

// Close the result set
$participation_level->free();







?>