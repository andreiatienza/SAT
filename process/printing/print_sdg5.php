<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountGender = "SELECT SUM(research_on_gender_equality) AS research_on_gender 
                    FROM tb_research_content 
                    WHERE sdg_ID = 5 AND created_year = 2024";

// Execute the count queries
$countResultGender = $conn->query($sqlCountGender);


// Fetch results for the counts
$total_research_on_gender = 0;

if ($countResultGender && $countResultGender->num_rows > 0) {
    $countRow = $countResultGender ->fetch_assoc();
    $total_research_on_gender = $countRow['research_on_gender'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg5_research = "SELECT rc.research_on_gender_equality,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.total_female_authors, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 5 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg5_research = [];

// Execute the first query
$sdg5_research_result = $conn->query($sql_sdg5_research);

// Check if there are results
if ($sdg5_research_result && $sdg5_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg5_research_result->fetch_assoc()) {
        // Store research details
        $sdg5_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'femaleauthor'=> $row['total_female_authors'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg5_research_result->close();


//totalpoints

$sql_research_gender_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '5'";

$research_gender_pts_result = $conn->query($sql_research_gender_pts);

$total_research_gender_pts = 0;



// ========================================= 	5.2.1 Proportion of First-Generation Female Students =============================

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

if ($research_gender_pts_result && $research_gender_pts_result->num_rows > 0) {
    $row = $research_gender_pts_result->fetch_assoc();
    $total_research_gender_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_gender_pts_result->free();


$sql_total_male_stud = "SELECT COUNT(*) as male_population
                        FROM tb_stud_personal
                        WHERE sex = 'Male' AND year = 'First Year'";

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
                          WHERE sex = 'Female' AND year = 'First Year'";

$female_count = $conn->query($sql_total_female_stud);

$total_female_pop = 0;

if ($female_count && $female_count->num_rows > 0) {
    $row = $female_count->fetch_assoc();
    $total_female_pop = $row['female_population'];
}

// Close the result set
$female_count->free();

$sqlFirstAttend = "SELECT COUNT(*) as first_attend_population
                   FROM tb_stud_education 
                   WHERE first_attend_univ = 'Yes'";

// Execute the count query
$first_attend_count = $conn->query($sqlFirstAttend);

// Initialize a variable to hold the count
$total_first_attend_pop = 0;

// Check if the count query returned a result
if ($first_attend_count && $first_attend_count->num_rows > 0) {
    $row = $first_attend_count->fetch_assoc();
    $total_first_attend_pop = $row['first_attend_population'];
}

// Close the result set
$first_attend_count->free();

$sqlFirstAttendMale = "SELECT COUNT(*) as first_attend_male_population
                       FROM tb_stud_education AS edu
                       JOIN tb_stud_personal AS pers ON edu.stud_id = pers.stud_id
                       WHERE edu.first_attend_univ = 'Yes' 
                       AND pers.sex = 'Male'";

// Execute the count query
$first_attend_male_count = $conn->query($sqlFirstAttendMale);

// Initialize a variable to hold the count
$total_first_attend_male_pop = 0;

// Check if the count query returned a result
if ($first_attend_male_count && $first_attend_male_count->num_rows > 0) {
    $row = $first_attend_male_count->fetch_assoc();
    $total_first_attend_male_pop = $row['first_attend_male_population'];
}

// Close the result set
$first_attend_male_count->free();


// Count Female Students
$sqlFirstAttendFemale = "SELECT COUNT(*) as first_attend_female_population
                         FROM tb_stud_education AS edu
                         JOIN tb_stud_personal AS pers ON edu.stud_id = pers.stud_id
                         WHERE edu.first_attend_univ = 'Yes' 
                         AND pers.sex = 'Female'";

$first_attend_female_count = $conn->query($sqlFirstAttendFemale);
$total_first_attend_female_pop = 0;

if ($first_attend_female_count && $first_attend_female_count->num_rows > 0) {
    $row = $first_attend_female_count->fetch_assoc();
    $total_first_attend_female_pop = $row['first_attend_female_population'];
}

$first_attend_female_count->free();


// Get total number of students
$sql_total_students = "SELECT COUNT(*) as total_students FROM tb_stud_personal";
$result_total_students = $conn->query($sql_total_students);

$total_students = 0;
if ($result_total_students && $result_total_students->num_rows > 0) {
    $row = $result_total_students->fetch_assoc();
    $total_students = $row['total_students'];
}
$result_total_students->free();

// Get total number of first-year male students
$sql_total_male_stud = "SELECT COUNT(*) as male_population
                        FROM tb_stud_personal
                        WHERE sex = 'Male' AND year = 'First Year'";

$result_male_count = $conn->query($sql_total_male_stud);
$total_male_pop = 0;

if ($result_male_count && $result_male_count->num_rows > 0) {
    $row = $result_male_count->fetch_assoc();
    $total_male_pop = $row['male_population'];
}
$result_male_count->free();

// Calculate the percentage
$percentage_male_first_year = ($total_students > 0) ? ($total_male_pop / $total_students) * 100 : 0;

// Get total number of first-year female students
$sql_total_female_stud = "SELECT COUNT(*) as female_population
                          FROM tb_stud_personal
                          WHERE sex = 'Female' AND year = 'First Year'";

$result_female_count = $conn->query($sql_total_female_stud);
$total_female_pop = 0;

if ($result_female_count && $result_female_count->num_rows > 0) {
    $row = $result_female_count->fetch_assoc();
    $total_female_pop = $row['female_population'];
}
$result_female_count->free();

// Calculate the percentage
$percentage_female_first_year = ($total_students > 0) ? ($total_female_pop / $total_students) * 100 : 0;

// Calculate first attended male percentage
$percentage_first_attend_male = ($total_first_attend_pop > 0) ? ($total_first_attend_male_pop / $total_first_attend_pop) * 100 : 0;

// Calculate first attended female percentage
$percentage_first_attend_female = ($total_first_attend_pop > 0) ? ($total_first_attend_female_pop / $total_first_attend_pop) * 100 : 0;

// ========================================= 5.3.1 Tracking access measures for students =============================


// Query for total college applicants
$sql_total_applicants = "SELECT total_collage_applicants FROM tb_tracking_measures WHERE created_year = 2024";
$result_total_applicants = $conn->query($sql_total_applicants);
$total_applicants = 0;
if ($result_total_applicants && $result_total_applicants->num_rows > 0) {
    $row = $result_total_applicants->fetch_assoc();
    $total_applicants = isset($row['total_collage_applicants']) ? $row['total_collage_applicants'] : 0;
}
$result_total_applicants->close();

// Query for total college male applicants
$sql_total_male = "SELECT total_collage_male FROM tb_tracking_measures WHERE created_year = 2024";
$result_total_male = $conn->query($sql_total_male);
$total_male = 0;
if ($result_total_male && $result_total_male->num_rows > 0) {
    $row = $result_total_male->fetch_assoc();
    $total_male = isset($row['total_collage_male']) ? $row['total_collage_male'] : 0;
}
$result_total_male->close();

// Query for total college female applicants
$sql_total_female = "SELECT total_collage_female FROM tb_tracking_measures WHERE created_year = 2024";
$result_total_female = $conn->query($sql_total_female);
$total_female = 0;
if ($result_total_female && $result_total_female->num_rows > 0) {
    $row = $result_total_female->fetch_assoc();
    $total_female = isset($row['total_collage_female']) ? $row['total_collage_female'] : 0;
}
$result_total_female->close();



// Query for percent of college male applicants
$sql_percent_male = "SELECT percent_collage_male FROM tb_tracking_measures WHERE created_year = 2024";
$result_percent_male = $conn->query($sql_percent_male);
$percent_male = 0;
if ($result_percent_male && $result_percent_male->num_rows > 0) {
    $row = $result_percent_male->fetch_assoc();
    $percent_male = isset($row['percent_collage_male']) ? $row['percent_collage_male'] : 0;
}
$result_percent_male->close();

// Query for percent of college female applicants
$sql_percent_female = "SELECT percent_collage_female FROM tb_tracking_measures WHERE created_year = 2024";
$result_percent_female = $conn->query($sql_percent_female);
$percent_female = 0;
if ($result_percent_female && $result_percent_female->num_rows > 0) {
    $row = $result_percent_female->fetch_assoc();
    $percent_female = isset($row['percent_collage_female']) ? $row['percent_collage_female'] : 0;
}
$result_percent_female->close();


// Query for total admitted college students
$sql_total_admitted = "SELECT total_admitted_collage FROM tb_tracking_measures WHERE created_year = 2024";
$result_total_admitted = $conn->query($sql_total_admitted);
$total_admitted = 0;
if ($result_total_admitted && $result_total_admitted->num_rows > 0) {
    $row = $result_total_admitted->fetch_assoc();
    $total_admitted = isset($row['total_admitted_collage']) ? $row['total_admitted_collage'] : 0;
}
$result_total_admitted->close();


// Query for total admitted male students
$sql_total_admitted_male = "SELECT total_admitted_male FROM tb_tracking_measures WHERE created_year = 2024";
$result_total_admitted_male = $conn->query($sql_total_admitted_male);
$total_admitted_male = 0;
if ($result_total_admitted_male && $result_total_admitted_male->num_rows > 0) {
    $row = $result_total_admitted_male->fetch_assoc();
    $total_admitted_male = isset($row['total_admitted_male']) ? $row['total_admitted_male'] : 0;
}
$result_total_admitted_male->close();

// Query for total admitted female students
$sql_total_admitted_female = "SELECT total_admitted_female FROM tb_tracking_measures WHERE created_year = 2024";
$result_total_admitted_female = $conn->query($sql_total_admitted_female);
$total_admitted_female = 0;
if ($result_total_admitted_female && $result_total_admitted_female->num_rows > 0) {
    $row = $result_total_admitted_female->fetch_assoc();
    $total_admitted_female = isset($row['total_admitted_female']) ? $row['total_admitted_female'] : 0;
}
$result_total_admitted_female->close();

// Avoid division by zero
$percent_admitted_male = ($total_admitted > 0) ? ($total_admitted_male / $total_admitted) * 100 : 0;
$percent_admitted_female = ($total_admitted > 0) ? ($total_admitted_female / $total_admitted) * 100 : 0;

//++++++++per program++++++++++++++
// Query to count total enrollees
$sql_total_enrollees = "
    SELECT SUM(total_enrollees) AS total_enrollees
    FROM tb_number_enrollees
";

$result_total_enrollees = $conn->query($sql_total_enrollees);
$total_enrollees = 0;

if ($result_total_enrollees && $result_total_enrollees->num_rows > 0) {
    $row = $result_total_enrollees->fetch_assoc();
    $total_enrollees = $row['total_enrollees'];
}

$result_total_enrollees->free();

// Query to count total male enrollees in Bachelor of Public Administration
$sql_total_male_enrollees = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Public Administration'
";

$result_total_male_enrollees = $conn->query($sql_total_male_enrollees);
$total_male_enrollees = 0;

if ($result_total_male_enrollees && $result_total_male_enrollees->num_rows > 0) {
    $row = $result_total_male_enrollees->fetch_assoc();
    $total_male_enrollees = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees->free();

// Query to count total female enrollees in Bachelor of Public Administration
$sql_total_female_enrollees = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Public Administration'
";

$result_total_female_enrollees = $conn->query($sql_total_female_enrollees);
$total_female_enrollees = 0;

if ($result_total_female_enrollees && $result_total_female_enrollees->num_rows > 0) {
    $row = $result_total_female_enrollees->fetch_assoc();
    $total_female_enrollees = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees->free();

// Query to count total male enrollees in Bachelor of Science in Business Administration majoring in Human Resource Management
$sql_total_male_enrollees_hrm = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Business Administration majoring in Human Resource Management'
";

$result_total_male_enrollees_hrm = $conn->query($sql_total_male_enrollees_hrm);
$total_male_enrollees_hrm = 0;

if ($result_total_male_enrollees_hrm && $result_total_male_enrollees_hrm->num_rows > 0) {
    $row = $result_total_male_enrollees_hrm->fetch_assoc();
    $total_male_enrollees_hrm = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_hrm->free();

// Query to count total female enrollees in Bachelor of Science in Business Administration majoring in Human Resource Management
$sql_total_female_enrollees_hrm = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Business Administration majoring in Human Resource Management'
";

$result_total_female_enrollees_hrm = $conn->query($sql_total_female_enrollees_hrm);
$total_female_enrollees_hrm = 0;

if ($result_total_female_enrollees_hrm && $result_total_female_enrollees_hrm->num_rows > 0) {
    $row = $result_total_female_enrollees_hrm->fetch_assoc();
    $total_female_enrollees_hrm = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_hrm->free();

// Query to count total male enrollees in Bachelor of Science in Business Administration Major in Marketing Management
$sql_total_male_enrollees_mkt = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Business Administration Major in Marketing Management'
";

$result_total_male_enrollees_mkt = $conn->query($sql_total_male_enrollees_mkt);
$total_male_enrollees_mkt = 0;

if ($result_total_male_enrollees_mkt && $result_total_male_enrollees_mkt->num_rows > 0) {
    $row = $result_total_male_enrollees_mkt->fetch_assoc();
    $total_male_enrollees_mkt = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_mkt->free();

// Query to count total female enrollees in Bachelor of Science in Business Administration Major in Marketing Resource Management
$sql_total_female_enrollees_mkt = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Business Administration Major in Marketing Resource Management'
";

$result_total_female_enrollees_mkt = $conn->query($sql_total_female_enrollees_mkt);
$total_female_enrollees_mkt = 0;

if ($result_total_female_enrollees_mkt && $result_total_female_enrollees_mkt->num_rows > 0) {
    $row = $result_total_female_enrollees_mkt->fetch_assoc();
    $total_female_enrollees_mkt = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_mkt->free();

// Query to count total male enrollees in Bachelor of Science in Business Administration Major in Operations Management
$sql_total_male_enrollees_ops = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Business Administration Major in Operations Management'
";

$result_total_male_enrollees_ops = $conn->query($sql_total_male_enrollees_ops);
$total_male_enrollees_ops = 0;

if ($result_total_male_enrollees_ops && $result_total_male_enrollees_ops->num_rows > 0) {
    $row = $result_total_male_enrollees_ops->fetch_assoc();
    $total_male_enrollees_ops = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_ops->free();

// Query to count total female enrollees in Bachelor of Science in Business Administration Major in Operations Management
$sql_total_female_enrollees_ops = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Business Administration Major in Operations Management'
";

$result_total_female_enrollees_ops = $conn->query($sql_total_female_enrollees_ops);
$total_female_enrollees_ops = 0;

if ($result_total_female_enrollees_ops && $result_total_female_enrollees_ops->num_rows > 0) {
    $row = $result_total_female_enrollees_ops->fetch_assoc();
    $total_female_enrollees_ops = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_ops->free();

// Query to count total male enrollees in Bachelor of Science in Management Accounting
$sql_total_male_enrollees_mgmt_acc = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Management Accounting'
";

$result_total_male_enrollees_mgmt_acc = $conn->query($sql_total_male_enrollees_mgmt_acc);
$total_male_enrollees_mgmt_acc = 0;

if ($result_total_male_enrollees_mgmt_acc && $result_total_male_enrollees_mgmt_acc->num_rows > 0) {
    $row = $result_total_male_enrollees_mgmt_acc->fetch_assoc();
    $total_male_enrollees_mgmt_acc = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_mgmt_acc->free();

// Query to count total female enrollees in Bachelor of Science in Management Accounting
$sql_total_female_enrollees_mgmt_acc = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Management Accounting'
";

$result_total_female_enrollees_mgmt_acc = $conn->query($sql_total_female_enrollees_mgmt_acc);
$total_female_enrollees_mgmt_acc = 0;

if ($result_total_female_enrollees_mgmt_acc && $result_total_female_enrollees_mgmt_acc->num_rows > 0) {
    $row = $result_total_female_enrollees_mgmt_acc->fetch_assoc();
    $total_female_enrollees_mgmt_acc = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_mgmt_acc->free();


// Query to count total male enrollees in Bachelor of Science in Psychology
$sql_total_male_enrollees_psych = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Psychology'
";

$result_total_male_enrollees_psych = $conn->query($sql_total_male_enrollees_psych);
$total_male_enrollees_psych = 0;

if ($result_total_male_enrollees_psych && $result_total_male_enrollees_psych->num_rows > 0) {
    $row = $result_total_male_enrollees_psych->fetch_assoc();
    $total_male_enrollees_psych = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_psych->free();

// Query to count total female enrollees in Bachelor of Science in Psychology
$sql_total_female_enrollees_psych = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Psychology'
";

$result_total_female_enrollees_psych = $conn->query($sql_total_female_enrollees_psych);
$total_female_enrollees_psych = 0;

if ($result_total_female_enrollees_psych && $result_total_female_enrollees_psych->num_rows > 0) {
    $row = $result_total_female_enrollees_psych->fetch_assoc();
    $total_female_enrollees_psych = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_psych->free();

// Query to count total male enrollees in Bachelor of Arts in Communication
$sql_total_male_enrollees_comm = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Arts in Communication'
";

$result_total_male_enrollees_comm = $conn->query($sql_total_male_enrollees_comm);
$total_male_enrollees_comm = 0;

if ($result_total_male_enrollees_comm && $result_total_male_enrollees_comm->num_rows > 0) {
    $row = $result_total_male_enrollees_comm->fetch_assoc();
    $total_male_enrollees_comm = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_comm->free();

// Query to count total female enrollees in Bachelor of Arts in Communication
$sql_total_female_enrollees_comm = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Arts in Communication'
";

$result_total_female_enrollees_comm = $conn->query($sql_total_female_enrollees_comm);
$total_female_enrollees_comm = 0;

if ($result_total_female_enrollees_comm && $result_total_female_enrollees_comm->num_rows > 0) {
    $row = $result_total_female_enrollees_comm->fetch_assoc();
    $total_female_enrollees_comm = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_comm->free();

// Query to count total male enrollees in Bachelor of Science in Industrial Engineering
$sql_total_male_enrollees_ie = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Industrial Engineering'
";

$result_total_male_enrollees_ie = $conn->query($sql_total_male_enrollees_ie);
$total_male_enrollees_ie = 0;

if ($result_total_male_enrollees_ie && $result_total_male_enrollees_ie->num_rows > 0) {
    $row = $result_total_male_enrollees_ie->fetch_assoc();
    $total_male_enrollees_ie = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_ie->free();

// Query to count total female enrollees in Bachelor of Science in Industrial Engineering
$sql_total_female_enrollees_ie = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Industrial Engineering'
";

$result_total_female_enrollees_ie = $conn->query($sql_total_female_enrollees_ie);
$total_female_enrollees_ie = 0;

if ($result_total_female_enrollees_ie && $result_total_female_enrollees_ie->num_rows > 0) {
    $row = $result_total_female_enrollees_ie->fetch_assoc();
    $total_female_enrollees_ie = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_ie->free();

// Query to count total male enrollees in Bachelor of Industrial Technology - Electrical Technology
$sql_total_male_enrollees_bit_et = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Industrial Technology - Electrical Technology'
";

$result_total_male_enrollees_bit_et = $conn->query($sql_total_male_enrollees_bit_et);
$total_male_enrollees_bit_et = 0;

if ($result_total_male_enrollees_bit_et && $result_total_male_enrollees_bit_et->num_rows > 0) {
    $row = $result_total_male_enrollees_bit_et->fetch_assoc();
    $total_male_enrollees_bit_et = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bit_et->free();

// Query to count total female enrollees in Bachelor of Industrial Technology - Electrical Technology
$sql_total_female_enrollees_bit_et = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Industrial Technology - Electrical Technology'
";

$result_total_female_enrollees_bit_et = $conn->query($sql_total_female_enrollees_bit_et);
$total_female_enrollees_bit_et = 0;

if ($result_total_female_enrollees_bit_et && $result_total_female_enrollees_bit_et->num_rows > 0) {
    $row = $result_total_female_enrollees_bit_et->fetch_assoc();
    $total_female_enrollees_bit_et = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bit_et->free();

// Query to count total male enrollees in Bachelor of Industrial Technology - Electronics Technology
$sql_total_male_enrollees_bit_elx = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Industrial Technology - Electronics Technology'
";

$result_total_male_enrollees_bit_elx = $conn->query($sql_total_male_enrollees_bit_elx);
$total_male_enrollees_bit_elx = 0;

if ($result_total_male_enrollees_bit_elx && $result_total_male_enrollees_bit_elx->num_rows > 0) {
    $row = $result_total_male_enrollees_bit_elx->fetch_assoc();
    $total_male_enrollees_bit_elx = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bit_elx->free();

// Query to count total female enrollees in Bachelor of Industrial Technology - Electronics Technology
$sql_total_female_enrollees_bit_elx = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Industrial Technology - Electronics Technology'
";

$result_total_female_enrollees_bit_elx = $conn->query($sql_total_female_enrollees_bit_elx);
$total_female_enrollees_bit_elx = 0;

if ($result_total_female_enrollees_bit_elx && $result_total_female_enrollees_bit_elx->num_rows > 0) {
    $row = $result_total_female_enrollees_bit_elx->fetch_assoc();
    $total_female_enrollees_bit_elx = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bit_elx->free();


// Query to count total male enrollees in Bachelor of Industrial Technology - Instrumental and Control Technology
$sql_total_male_enrollees_bit_ict = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Industrial Technology - Instrumental and Control Technology'
";

$result_total_male_enrollees_bit_ict = $conn->query($sql_total_male_enrollees_bit_ict);
$total_male_enrollees_bit_ict = 0;

if ($result_total_male_enrollees_bit_ict && $result_total_male_enrollees_bit_ict->num_rows > 0) {
    $row = $result_total_male_enrollees_bit_ict->fetch_assoc();
    $total_male_enrollees_bit_ict = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bit_ict->free();

// Query to count total female enrollees in Bachelor of Industrial Technology - Instrumental and Control Technology
$sql_total_female_enrollees_bit_ict = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Industrial Technology - Instrumental and Control Technology'
";

$result_total_female_enrollees_bit_ict = $conn->query($sql_total_female_enrollees_bit_ict);
$total_female_enrollees_bit_ict = 0;

if ($result_total_female_enrollees_bit_ict && $result_total_female_enrollees_bit_ict->num_rows > 0) {
    $row = $result_total_female_enrollees_bit_ict->fetch_assoc();
    $total_female_enrollees_bit_ict = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bit_ict->free();

// Query to count total male enrollees in Bachelor of Industrial Technology - Computer Technology
$sql_total_male_enrollees_bit_ct = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Industrial Technology - Computer Technology'
";

$result_total_male_enrollees_bit_ct = $conn->query($sql_total_male_enrollees_bit_ct);
$total_male_enrollees_bit_ct = 0;

if ($result_total_male_enrollees_bit_ct && $result_total_male_enrollees_bit_ct->num_rows > 0) {
    $row = $result_total_male_enrollees_bit_ct->fetch_assoc();
    $total_male_enrollees_bit_ct = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bit_ct->free();

// Query to count total female enrollees in Bachelor of Industrial Technology - Computer Technology
$sql_total_female_enrollees_bit_ct = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Industrial Technology - Computer Technology'
";

$result_total_female_enrollees_bit_ct = $conn->query($sql_total_female_enrollees_bit_ct);
$total_female_enrollees_bit_ct = 0;

if ($result_total_female_enrollees_bit_ct && $result_total_female_enrollees_bit_ct->num_rows > 0) {
    $row = $result_total_female_enrollees_bit_ct->fetch_assoc();
    $total_female_enrollees_bit_ct = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bit_ct->free();

// Query to count total male enrollees in Bachelor of Science in Computer Science
$sql_total_male_enrollees_bscs = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Computer Science'
";

$result_total_male_enrollees_bscs = $conn->query($sql_total_male_enrollees_bscs);
$total_male_enrollees_bscs = 0;

if ($result_total_male_enrollees_bscs && $result_total_male_enrollees_bscs->num_rows > 0) {
    $row = $result_total_male_enrollees_bscs->fetch_assoc();
    $total_male_enrollees_bscs = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bscs->free();

// Query to count total female enrollees in Bachelor of Science in Computer Science
$sql_total_female_enrollees_bscs = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Computer Science'
";

$result_total_female_enrollees_bscs = $conn->query($sql_total_female_enrollees_bscs);
$total_female_enrollees_bscs = 0;

if ($result_total_female_enrollees_bscs && $result_total_female_enrollees_bscs->num_rows > 0) {
    $row = $result_total_female_enrollees_bscs->fetch_assoc();
    $total_female_enrollees_bscs = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bscs->free();

// Query to count total male enrollees in Bachelor of Science in Information Technology
$sql_total_male_enrollees_bsit = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Information Technology'
";

$result_total_male_enrollees_bsit = $conn->query($sql_total_male_enrollees_bsit);
$total_male_enrollees_bsit = 0;

if ($result_total_male_enrollees_bsit && $result_total_male_enrollees_bsit->num_rows > 0) {
    $row = $result_total_male_enrollees_bsit->fetch_assoc();
    $total_male_enrollees_bsit = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bsit->free();

// Query to count total female enrollees in Bachelor of Science in Information Technology
$sql_total_female_enrollees_bsit = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Science in Information Technology'
";

$result_total_female_enrollees_bsit = $conn->query($sql_total_female_enrollees_bsit);
$total_female_enrollees_bsit = 0;

if ($result_total_female_enrollees_bsit && $result_total_female_enrollees_bsit->num_rows > 0) {
    $row = $result_total_female_enrollees_bsit->fetch_assoc();
    $total_female_enrollees_bsit = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bsit->free();

// Query to count total male enrollees in Bachelor of Secondary Education Major in English
$sql_total_male_enrollees_bsed_english = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Secondary Education Major in English'
";

$result_total_male_enrollees_bsed_english = $conn->query($sql_total_male_enrollees_bsed_english);
$total_male_enrollees_bsed_english = 0;

if ($result_total_male_enrollees_bsed_english && $result_total_male_enrollees_bsed_english->num_rows > 0) {
    $row = $result_total_male_enrollees_bsed_english->fetch_assoc();
    $total_male_enrollees_bsed_english = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bsed_english->free();

// Query to count total female enrollees in Bachelor of Secondary Education Major in English
$sql_total_female_enrollees_bsed_english = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Secondary Education Major in English'
";

$result_total_female_enrollees_bsed_english = $conn->query($sql_total_female_enrollees_bsed_english);
$total_female_enrollees_bsed_english = 0;

if ($result_total_female_enrollees_bsed_english && $result_total_female_enrollees_bsed_english->num_rows > 0) {
    $row = $result_total_female_enrollees_bsed_english->fetch_assoc();
    $total_female_enrollees_bsed_english = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bsed_english->free();

// Query to count total male enrollees in Bachelor of Secondary Education Major in Mathematics
$sql_total_male_enrollees_bsed_math = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Secondary Education Major in Mathematics'
";

$result_total_male_enrollees_bsed_math = $conn->query($sql_total_male_enrollees_bsed_math);
$total_male_enrollees_bsed_math = 0;

if ($result_total_male_enrollees_bsed_math && $result_total_male_enrollees_bsed_math->num_rows > 0) {
    $row = $result_total_male_enrollees_bsed_math->fetch_assoc();
    $total_male_enrollees_bsed_math = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bsed_math->free();

// Query to count total female enrollees in Bachelor of Secondary Education Major in Mathematics
$sql_total_female_enrollees_bsed_math = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Secondary Education Major in Mathematics'
";

$result_total_female_enrollees_bsed_math = $conn->query($sql_total_female_enrollees_bsed_math);
$total_female_enrollees_bsed_math = 0;

if ($result_total_female_enrollees_bsed_math && $result_total_female_enrollees_bsed_math->num_rows > 0) {
    $row = $result_total_female_enrollees_bsed_math->fetch_assoc();
    $total_female_enrollees_bsed_math = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bsed_math->free();

// Query to count total male enrollees in Bachelor of Secondary Education Major in Sciences
$sql_total_male_enrollees_bsed_science = "
    SELECT IFNULL(SUM(total_male_enrollees), 0) AS total_male_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Secondary Education Major in Sciences'
";

$result_total_male_enrollees_bsed_science = $conn->query($sql_total_male_enrollees_bsed_science);
$total_male_enrollees_bsed_science = 0;

if ($result_total_male_enrollees_bsed_science && $result_total_male_enrollees_bsed_science->num_rows > 0) {
    $row = $result_total_male_enrollees_bsed_science->fetch_assoc();
    $total_male_enrollees_bsed_science = $row['total_male_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_male_enrollees_bsed_science->free();

// Query to count total female enrollees in Bachelor of Secondary Education Major in Sciences
$sql_total_female_enrollees_bsed_science = "
    SELECT IFNULL(SUM(total_female_enrollees), 0) AS total_female_enrollees
    FROM tb_number_enrollees
    WHERE program = 'Bachelor of Secondary Education Major in Sciences'
";

$result_total_female_enrollees_bsed_science = $conn->query($sql_total_female_enrollees_bsed_science);
$total_female_enrollees_bsed_science = 0;

if ($result_total_female_enrollees_bsed_science && $result_total_female_enrollees_bsed_science->num_rows > 0) {
    $row = $result_total_female_enrollees_bsed_science->fetch_assoc();
    $total_female_enrollees_bsed_science = $row['total_female_enrollees'] ?? 0; // Ensures 0 if NULL
}

$result_total_female_enrollees_bsed_science->free();


// Query to get the sum of total_male_enrollees
$sql_total_male_enrollees = "
    SELECT SUM(total_male_enrollees) AS total_male_enrollees
    FROM tb_number_enrollees
";

$result_total_male_enrollees = $conn->query($sql_total_male_enrollees);
$total_male_enrollees = 0;

if ($result_total_male_enrollees && $result_total_male_enrollees->num_rows > 0) {
    $row = $result_total_male_enrollees->fetch_assoc();
    $total_male_enrollees = $row['total_male_enrollees'] ?? 0;
}

$result_total_male_enrollees->free();

// Calculate the percentage of total male enrollees
$percentage_male_enrollees = ($total_enrollees > 0) ? ($total_male_enrollees / $total_enrollees) * 100 : 0;

// Query to get the sum of total_female_enrollees
$sql_total_female_enrollees = "
    SELECT SUM(total_female_enrollees) AS total_female_enrollees
    FROM tb_number_enrollees
";

$result_total_female_enrollees = $conn->query($sql_total_female_enrollees);
$total_female_enrollees = 0;

if ($result_total_female_enrollees && $result_total_female_enrollees->num_rows > 0) {
    $row = $result_total_female_enrollees->fetch_assoc();
    $total_female_enrollees = $row['total_female_enrollees'] ?? 0;
}

$result_total_female_enrollees->free();

// Calculate the percentage of total female enrollees
$percentage_female_enrollees = ($total_enrollees > 0) ? ($total_female_enrollees / $total_enrollees) * 100 : 0;


//==================================================5.3.2 Tracking access measures for employees============================================================

// Query to get the total job applicants for the year 2024
$sql_total_job_applicants = "
    SELECT SUM(total_job_applicants) AS total_job_applicants
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_total_job_applicants = $conn->query($sql_total_job_applicants);
$total_job_applicants = 0;

if ($result_total_job_applicants && $result_total_job_applicants->num_rows > 0) {
    $row = $result_total_job_applicants->fetch_assoc();
    $total_job_applicants = $row['total_job_applicants'] ?? 0;
}

$result_total_job_applicants->free();


// Query to get the total job applicants for the year 2024
$sql_male_job_applicants = "
    SELECT SUM(male_applicants) AS male_job_applicants
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_male_job_applicants = $conn->query($sql_male_job_applicants);
$total_male_job_applicants = 0;

if ($result_male_job_applicants && $result_male_job_applicants->num_rows > 0) {
    $row = $result_male_job_applicants->fetch_assoc();
    $total_male_job_applicants = $row['male_job_applicants'] ?? 0;
}

$result_male_job_applicants->free();


// Query to get the total job applicants for the year 2024
$sql_female_job_applicants = "
    SELECT SUM(female_applicants) AS female_job_applicants
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_female_job_applicants = $conn->query($sql_female_job_applicants);
$total_female_job_applicants = 0;

if ($result_female_job_applicants && $result_female_job_applicants->num_rows > 0) {
    $row = $result_female_job_applicants->fetch_assoc();
    $total_female_job_applicants = $row['female_job_applicants'] ?? 0;
}

$result_female_job_applicants->free();


// Query to get the total job applicants for the year 2024
$sql_percent_male_job_applicants = "
    SELECT SUM(percent_male_applicants) AS percent_male_job_applicants
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_percent_male_job_applicants = $conn->query($sql_percent_male_job_applicants);
$total_percent_male_job_applicants = 0;

if ($result_percent_male_job_applicants && $result_percent_male_job_applicants->num_rows > 0) {
    $row = $result_percent_male_job_applicants->fetch_assoc();
    $total_percent_male_job_applicants = $row['percent_male_job_applicants'] ?? 0;
}

$result_percent_male_job_applicants->free();


// Query to get the total job applicants for the year 2024
$sql_percent_female_job_applicants = "
    SELECT SUM(percent_female_applicants) AS percent_female_job_applicants
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_percent_female_job_applicants = $conn->query($sql_percent_female_job_applicants);
$total_percent_female_job_applicants = 0;

if ($result_percent_female_job_applicants && $result_percent_female_job_applicants->num_rows > 0) {
    $row = $result_percent_female_job_applicants->fetch_assoc();
    $total_percent_female_job_applicants = $row['percent_female_job_applicants'] ?? 0;
}

$result_percent_female_job_applicants->free();


$sql_total_new_hired = "
    SELECT SUM(total_newly_hired_emp) AS newly_hired
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_total_new_hired = $conn->query($sql_total_new_hired);
$total_new_hired = 0;

if ($result_total_new_hired && $result_total_new_hired->num_rows > 0) {
    $row = $result_total_new_hired->fetch_assoc();
    $total_new_hired = $row['newly_hired'] ?? 0;
}

$result_total_new_hired->free();


$sql_male_new_hired = "
    SELECT SUM(new_hired_male) AS male_new_hired
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_male_new_hired = $conn->query($sql_male_new_hired);
$total_male_new_hired = 0;

if ($result_male_new_hired && $result_male_new_hired->num_rows > 0) {
    $row = $result_male_new_hired->fetch_assoc();
    $total_male_new_hired = $row['male_new_hired'] ?? 0;
}

$result_male_new_hired->free();


$sql_female_new_hired = "
    SELECT SUM(new_hired_female) AS female_new_hired
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_female_new_hired = $conn->query($sql_female_new_hired);
$total_female_new_hired = 0;

if ($result_female_new_hired && $result_female_new_hired->num_rows > 0) {
    $row = $result_female_new_hired->fetch_assoc();
    $total_female_new_hired = $row['female_new_hired'] ?? 0;
}

$result_female_new_hired->free;



$sql_female_new_hired_percentage = "
    SELECT SUM(percent_female_hired) AS percent_female_new_hired
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_female_new_hired_percentage = $conn->query($sql_female_new_hired_percentage);
$total_female_new_hired_percentage = 0;

if ($result_female_new_hired_percentage && $result_female_new_hired_percentage->num_rows > 0) {
    $row = $result_female_new_hired_percentage->fetch_assoc();
    $total_female_new_hired_percentage = $row['percent_female_new_hired'] ?? 0;
}

$result_female_new_hired_percentage->free();


$sql_male_new_hired_percentage = "
    SELECT SUM(percent_male_hired) AS percent_male_new_hired
    FROM tb_tracking_measures_emp
    WHERE created_year = 2024
";

$result_male_new_hired_percentage = $conn->query($sql_male_new_hired_percentage);
$total_male_new_hired_percentage = 0;

if ($result_male_new_hired_percentage && $result_male_new_hired_percentage->num_rows > 0) {
    $row = $result_male_new_hired_percentage->fetch_assoc();
    $total_male_new_hired_percentage = $row['percent_male_new_hired'] ?? 0;
}

$result_male_new_hired_percentage->free();


//==================================================5.3.3 Policy for women applications and entry============================================================

$sql_policy_women = "
    SELECT SUM(total_women_entry_policy) AS women_policy
    FROM tb_accordance_policy_women_entry
    WHERE created_year = 2024
";

$result_policy_women = $conn->query($sql_policy_women);
$total_policy_women = 0;

if ($result_policy_women && $result_policy_women->num_rows > 0) {
    $row = $result_policy_women->fetch_assoc();
    $total_policy_women = $row['women_policy'] ?? 0;
}

$result_policy_women->free();



// SQL query to sum the total low-income support
$sql_sdg5_ppa1 = "SELECT SUM(total_ppa_accordance_policy) AS sdg5_ppa1 
                    FROM tb_accordance_policy_women_entry WHERE created_year = 2024";

// Execute the count query
$sdg5_ppa1_result = $conn->query($sql_sdg5_ppa1);

// Fetch results for the count
$sdg5_ppa1 = 0;

if ($sdg5_ppa1_result && $sdg5_ppa1_result->num_rows > 0) {
    $countRow = $sdg5_ppa1_result->fetch_assoc();
    $sdg5_ppa1 = $countRow['sdg5_ppa1'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg5_ppa1_details = "SELECT pw.total_ppa_accordance_policy,
    pw.sdg_ID, pw.created_year, ap.title,
    ap.short_description, ap.total_cost, ap.fund_source
    FROM tb_accordance_policy_women_entry pw
    JOIN tb_accordance_ppas ap ON ap.policy_id = pw.id  
    WHERE pw.sdg_ID = 5 AND pw.created_year = 2024";

// Initialize an array to hold details
$sdg5_ppa1_details = [];

// Execute the query
$sdg5_ppa1_details_result = $conn->query($sql_sdg5_ppa1_details);

// Check if there are results
if ($sdg5_ppa1_details_result && $sdg5_ppa1_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg5_ppa1_details_result->fetch_assoc()) {
        // Store details
        $sdg5_ppa1_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg5_ppa1_details_result->free();

//==================================================5.3.4 Women’s access schemes (Internal/External)============================================================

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


$percent_female_scholar = ( $total_female_tuition_ass / $total_stud_tuition_ass ) * 100;
$percent_female_scholar = round($percent_female_scholar, 2);

$percent_male_scholar = ( $total_male_tuition_ass / $total_stud_tuition_ass ) * 100;
$percent_male_scholar = round($percent_male_scholar, 2);


$sql_scholarship_count = "SELECT COUNT(*) as scholarship_count FROM tb_stud_financial WHERE fund_type = 'Private Funded'";
$result_scholarship = $conn->query($sql_scholarship_count);
$scholarship_count = 0;

if ($result_scholarship && $result_scholarship->num_rows > 0) {
    $row = $result_scholarship->fetch_assoc();
    $scholarship_count = $row['scholarship_count'];
}
$result_scholarship->free();


$sql_female_scholarship_count = "SELECT COUNT(*) as female_scholarship_count 
FROM tb_stud_financial sf
JOIN tb_stud_personal sp ON sf.stud_ID = sp.stud_ID
WHERE sf.fund_type = 'Private Funded' AND sp.sex = 'Female'
";
$result_female_scholarship = $conn->query($sql_female_scholarship_count);
$female_scholarship_count = 0;

if ($result_female_scholarship && $result_female_scholarship->num_rows > 0) {
    $row = $result_female_scholarship->fetch_assoc();
    $female_scholarship_count = $row['female_scholarship_count'];
}
$result_female_scholarship->free();

$percent_fem_pri_fund = ($female_scholarship_count / $scholarship_count ) * 100;
$percent_fem_pri_fund = round($percent_fem_pri_fund, 2);


$sql_government_scholar_count = "SELECT COUNT(*) as government_scholar_count 
FROM tb_stud_financial 
WHERE fund_type = 'Government Funded'";
$result_government_scholar = $conn->query($sql_government_scholar_count);
$government_scholar_count = 0;

if ($result_government_scholar && $result_government_scholar->num_rows > 0) {
    $row = $result_government_scholar->fetch_assoc();
    $government_scholar_count = $row['government_scholar_count'];
}
$result_government_scholar->free();


$sql_fem_government_scholar_count = "SELECT COUNT(*) as fem_government_scholar 
FROM tb_stud_financial sf
JOIN tb_stud_personal sp ON sf.stud_ID = sp.stud_ID
WHERE fund_type = 'Government Funded' AND sp.sex = 'Female'
";
$result_fem_government_scholar = $conn->query($sql_fem_government_scholar_count);
$fem_government_scholar_count = 0;

if ($result_fem_government_scholar && $result_fem_government_scholar->num_rows > 0) {
    $row = $result_fem_government_scholar->fetch_assoc();
    $fem_government_scholar_count = $row['fem_government_scholar'];
}
$result_fem_government_scholar->free();


$percent_fem_govern = ($fem_government_scholar_count / $government_scholar_count ) * 100;
$percent_fem_govern = round($percent_fem_govern, 2);


$sql_both_scholar_count = "
SELECT COUNT(*) as both_scholar_count 
FROM tb_stud_financial 
WHERE fund_type = 'Both private and government' OR fund_type = 'Private Funded'
";

$result_both_scholar = $conn->query($sql_both_scholar_count);
$both_scholar_count = 0;

if ($result_both_scholar && $result_both_scholar->num_rows > 0) {
    $row = $result_both_scholar->fetch_assoc();
    $both_scholar_count = $row['both_scholar_count'];
}
$result_both_scholar->free();


$sql_fem_both_scholar_count = "
SELECT COUNT(*) as fem_both_scholar 
FROM tb_stud_financial sf
JOIN tb_stud_personal sp ON sf.stud_ID = sp.stud_ID
WHERE fund_type = 'Both private and government' OR fund_type = 'Private Funded' AND sp.sex = 'Female'
";
$result_fem_both_scholar = $conn->query($sql_fem_both_scholar_count);
$fem_both_scholar_count = 0;

if ($result_fem_both_scholar && $result_fem_both_scholar->num_rows > 0) {
    $row = $result_fem_both_scholar->fetch_assoc();
    $fem_both_scholar_count = $row['fem_both_scholar'];
}
$result_fem_both_scholar->free();


$percent_fem_both = ($fem_both_scholar_count / $both_scholar_count ) * 100;
$percent_fem_both = round($percent_fem_both, 2);



$sql_other_scholar_count = "
    SELECT COUNT(*) as others_scholar_count 
    FROM tb_stud_financial 
    WHERE fund_type = 'Individual benefactor (e.g. relatives, family friend)'
";

$result_other_scholar = $conn->query($sql_other_scholar_count);
$other_scholar_count = 0;

if ($result_other_scholar && $result_other_scholar->num_rows > 0) {
    $row = $result_other_scholar->fetch_assoc();
    $other_scholar_count = $row['others_scholar_count']; // Fixed variable assignment
}
$result_other_scholar->free();


$sql_fem_other_scholar_count = "
SELECT COUNT(*) as fem_other_scholar 
FROM tb_stud_financial sf
JOIN tb_stud_personal sp ON sf.stud_ID = sp.stud_ID
WHERE fund_type = 'Individual benefactor (e.g. relatives, family friend)' AND sp.sex = 'Female'
";
$result_fem_other_scholar = $conn->query($sql_fem_other_scholar_count);
$fem_other_scholar_count = 0;

if ($result_fem_other_scholar && $result_fem_other_scholar->num_rows > 0) {
    $row = $result_fem_other_scholar->fetch_assoc();
    $fem_other_scholar_count = $row['fem_other_scholar'];
}
$result_fem_other_scholar->free();


$percent_fem_other = ($fem_other_scholar_count / $other_scholar_count ) * 100;
$percent_fem_other = round($percent_fem_other, 2);


// SQL query to sum the total low-income support
$sql_sdg5_ppa2 = "SELECT SUM(total_ppas_exclusive_women) AS sdg5_ppa2 
                    FROM tb_women_access_scheme WHERE created_year = 2024";

// Execute the count query
$sdg5_ppa2_result = $conn->query($sql_sdg5_ppa2);

// Fetch results for the count
$sdg5_ppa2 = 0;

if ($sdg5_ppa2_result && $sdg5_ppa2_result->num_rows > 0) {
    $countRow = $sdg5_ppa2_result->fetch_assoc();
    $sdg5_ppa2 = $countRow['sdg5_ppa2'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg5_ppa2_details = "SELECT was.total_ppas_exclusive_women,
    was.sdg_ID, was.created_year, wasp.title,
    wasp.short_description, wasp.total_cost, wasp.fund_source
    FROM tb_women_access_scheme was
    JOIN tb_women_access_scheme_ppa wasp ON wasp.women_id = was.id  
    WHERE was.sdg_ID = 5 AND was.created_year = 2024";

// Initialize an array to hold details
$sdg5_ppa2_details = [];

// Execute the query
$sdg5_ppa2_details_result = $conn->query($sql_sdg5_ppa2_details);

// Check if there are results
if ($sdg5_ppa2_details_result && $sdg5_ppa2_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg5_ppa2_details_result->fetch_assoc()) {
        // Store details
        $sdg5_ppa2_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg5_ppa2_details_result->free();


$sql_internal_ppa_count = "
SELECT SUM(number_internal_ppa) AS internal_ppa 
FROM tb_women_access_scheme WHERE created_year = 2024
";
$result_internal_ppa = $conn->query($sql_internal_ppa_count);
$internal_ppa_count = 0;

if ($result_internal_ppa && $result_internal_ppa->num_rows > 0) {
    $row = $result_internal_ppa->fetch_assoc();
    $internal_ppa_count = $row['internal_ppa'];
}
$result_internal_ppa->free();


$sql_external_ppa_count = "
SELECT SUM(number_external_ppa) AS external_ppa 
FROM tb_women_access_scheme WHERE created_year = 2024
";
$result_external_ppa = $conn->query($sql_external_ppa_count);
$external_ppa_count = 0;

if ($result_external_ppa && $result_external_ppa->num_rows > 0) {
    $row = $result_external_ppa->fetch_assoc();
    $external_ppa_count = $row['external_ppa'];
}
$result_external_ppa->free();


$sql_male_dome1 = "
SELECT male_dominated_1 AS male_dom1 
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_dome1 = $conn->query($sql_male_dome1)->fetch_assoc()['male_dom1'] ?? [];

$sql_male_dome2 = "
SELECT male_dominated_2 AS male_dom2
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_dome2 = $conn->query($sql_male_dome2)->fetch_assoc()['male_dom2'] ?? [];


$sql_male_dome3 = "
SELECT male_dominated_3 AS male_dom3
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_dome3 = $conn->query($sql_male_dome3)->fetch_assoc()['male_dom3'] ?? [];


$sql_male_dome4 = "
SELECT male_dominated_4 AS male_dom4
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_dome4 = $conn->query($sql_male_dome4)->fetch_assoc()['male_dom4'] ?? [];


$sql_male_dome5 = "
SELECT male_dominated_5 AS male_dom5
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_dome5 = $conn->query($sql_male_dome5)->fetch_assoc()['male_dom5'] ?? [];


$sql_female_dome1 = "
SELECT female_dominated_1 AS female_dom1 
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_dome1 = $conn->query($sql_female_dome1)->fetch_assoc()['female_dom1'] ?? [];

$sql_female_dome2 = "
SELECT female_dominated_2 AS female_dom2
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_dome2 = $conn->query($sql_female_dome2)->fetch_assoc()['female_dom2'] ?? [];

$sql_female_dome3 = "
SELECT female_dominated_3 AS female_dom3
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_dome3 = $conn->query($sql_female_dome3)->fetch_assoc()['female_dom3'] ?? [];

$sql_female_dome4 = "
SELECT female_dominated_4 AS female_dom4
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_dome4 = $conn->query($sql_female_dome4)->fetch_assoc()['female_dom4'] ?? [];

$sql_female_dome5 = "
SELECT female_dominated_5 AS female_dom5
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_dome5 = $conn->query($sql_female_dome5)->fetch_assoc()['female_dom5'] ?? [];


$sql_male_least1 = "
SELECT least_male_dominated_1 AS male_least1 
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_least1 = $conn->query($sql_male_least1)->fetch_assoc()['male_least1'] ?? [];

$sql_male_least2 = "
SELECT least_male_dominated_2 AS male_least2
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_least2 = $conn->query($sql_male_least2)->fetch_assoc()['male_least2'] ?? [];

$sql_male_least3 = "
SELECT least_male_dominated_3 AS male_least3
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_least3 = $conn->query($sql_male_least3)->fetch_assoc()['male_least3'] ?? [];

$sql_male_least4 = "
SELECT least_male_dominated_4 AS male_least4
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_least4 = $conn->query($sql_male_least4)->fetch_assoc()['male_least4'] ?? [];

$sql_male_least5 = "
SELECT least_male_dominated_5 AS male_least5
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$male_least5 = $conn->query($sql_male_least5)->fetch_assoc()['male_least5'] ?? [];


$sql_female_least1 = "
SELECT least_female_dominated_1 AS female_least1 
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_least1 = $conn->query($sql_female_least1)->fetch_assoc()['female_least1'] ?? [];

$sql_female_least2 = "
SELECT least_female_dominated_2 AS female_least2
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_least2 = $conn->query($sql_female_least2)->fetch_assoc()['female_least2'] ?? [];

$sql_female_least3 = "
SELECT least_female_dominated_3 AS female_least3
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_least3 = $conn->query($sql_female_least3)->fetch_assoc()['female_least3'] ?? [];

$sql_female_least4 = "
SELECT least_female_dominated_4 AS female_least4
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_least4 = $conn->query($sql_female_least4)->fetch_assoc()['female_least4'] ?? [];

$sql_female_least5 = "
SELECT least_female_dominated_5 AS female_least5
FROM tb_women_app_under_subject 
WHERE created_year = 2024
";
$female_least5 = $conn->query($sql_female_least5)->fetch_assoc()['female_least5'] ?? [];


// SQL query to sum the total low-income support
$sql_sdg5_ppa4 = "SELECT SUM(total_ppas) AS sdg5_ppa4 
                    FROM tb_women_app_under_subject WHERE created_year = 2024";

// Execute the count query
$sdg5_ppa4_result = $conn->query($sql_sdg5_ppa4);

// Fetch results for the count
$sdg5_ppa4 = 0;

if ($sdg5_ppa4_result && $sdg5_ppa4_result->num_rows > 0) {
    $countRow = $sdg5_ppa4_result->fetch_assoc();
    $sdg5_ppa4 = $countRow['sdg5_ppa4'] ?? 0;
}

$sql_sdg5_ppa4_details = "
SELECT aus.total_ppas, aus.sdg_ID, aus.created_year, usp.ppa_title, usp.ppa_desc, usp.total_cost, usp.fund_source 
FROM tb_women_app_under_subject aus 
JOIN tb_women_app_under_subject_ppa usp ON usp.woman_app_id = aus.id 
WHERE aus.sdg_ID = 5 AND aus.created_year = 2024";

// Initialize an array to hold details
$sdg5_ppa4_details = [];

// Execute the query
$sdg5_ppa4_details_result = $conn->query($sql_sdg5_ppa4_details);

// Check if there are results
if ($sdg5_ppa4_details_result && $sdg5_ppa4_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg5_ppa4_details_result->fetch_assoc()) {
        // Store details
        $sdg5_ppa4_details[] = [
            'title' => $row['ppa_title'],
            'description' => $row['ppa_desc'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg5_ppa4_details_result->free();



//===================================5.5.2 Proportion of applicants for graduation to total number of graduates================================

$sql_portion_grad = "
SELECT SUM(total_applicants) AS applicants
FROM tb_proportion_applicants_grads 
WHERE created_year = 2024
";
$applicants = $conn->query($sql_portion_grad)->fetch_assoc()['applicants'] ?? [];


$sql_male_portion_grad = "
SELECT SUM(total_male) AS male_applicants
FROM tb_proportion_applicants_grads 
WHERE created_year = 2024
";
$male_applicants = $conn->query($sql_male_portion_grad)->fetch_assoc()['male_applicants'] ?? [];



$sql_female_portion_grad = "
SELECT SUM(total_female) AS female_applicants
FROM tb_proportion_applicants_grads 
WHERE created_year = 2024
";
$female_applicants = $conn->query($sql_female_portion_grad)->fetch_assoc()['female_applicants'] ?? [];


$sql_percent_fully_grad = "
SELECT SUM(percentage_grads_graduate) AS percent_fully_grad
FROM tb_proportion_applicants_grads 
WHERE created_year = 2024
";
$percent_fully_grad = $conn->query($sql_percent_fully_grad)->fetch_assoc()['percent_fully_grad'] ?? [];


$sql_fem_percent_fully_grad = "
SELECT SUM(percentage_female_graduate) AS fem_percent_fully_grad
FROM tb_proportion_applicants_grads 
WHERE created_year = 2024
";
$fem_percent_fully_grad = $conn->query($sql_fem_percent_fully_grad)->fetch_assoc()['fem_percent_fully_grad'] ?? [];


$sql_men_percent_fully_grad = "
SELECT SUM(percentage_male_graduate) AS men_percent_fully_grad
FROM tb_proportion_applicants_grads 
WHERE created_year = 2024
";
$men_percent_fully_grad = $conn->query($sql_men_percent_fully_grad)->fetch_assoc()['men_percent_fully_grad'] ?? [];







?>