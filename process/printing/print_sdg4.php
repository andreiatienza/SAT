<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountEducation = "SELECT SUM(research_on_education) AS research_on_education 
                    FROM tb_research_content 
                    WHERE sdg_ID = 4 AND created_year = 2024";

// Execute the count queries
$countResultEducation = $conn->query($sqlCountEducation);


// Fetch results for the counts
$total_research_on_education = 0;

if ($countResultEducation && $countResultEducation->num_rows > 0) {
    $countRow = $countResultEducation->fetch_assoc();
    $total_research_on_education = $countRow['research_on_education'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg4_research = "SELECT rc.research_on_education,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 4 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg4_research = [];

// Execute the first query
$sdg4_research_result = $conn->query($sql_sdg4_research);

// Check if there are results
if ($sdg4_research_result && $sdg4_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg4_research_result->fetch_assoc()) {
        // Store research details
        $sdg4_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg4_research_result->close();

//totalpoints

$sql_research_education_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '4'";

$research_education_pts_result = $conn->query($sql_research_education_pts);

$total_research_education_pts = 0;

if ($research_education_pts_result && $research_education_pts_result->num_rows > 0) {
    $row = $research_education_pts_result->fetch_assoc();
    $total_research_education_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_education_pts_result->free();


// ========================================= 4.3.1 Public resources (lifelong learning) =============================

// SQL query to sum the total free access to public resources
$sql_sdg4_ppa1 = "SELECT SUM(total_free_access_public) AS sdg4_ppa1 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg4_ppa1 = $conn->query($sql_sdg4_ppa1);

// Fetch results for the sum
$sdg4_ppa1 = 0;

if ($result_sdg4_ppa1 && $result_sdg4_ppa1->num_rows > 0) {
    $row = $result_sdg4_ppa1->fetch_assoc();
    $sdg4_ppa1 = $row['sdg4_ppa1'] ?? 0;
}

// ========================================= 4.3.2 Public events (lifelong learning =============================
// SQL query to sum the total educational events open to the public
$sql_sdg4_ppa2 = "SELECT SUM(total_educational_events_open_public) AS sdg4_ppa2 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg4_ppa2 = $conn->query($sql_sdg4_ppa2);

// Fetch results for the sum
$sdg4_ppa2 = 0;

if ($result_sdg4_ppa2 && $result_sdg4_ppa2->num_rows > 0) {
    $row = $result_sdg4_ppa2->fetch_assoc();
    $sdg4_ppa2 = $row['sdg4_ppa2'] ?? 0;
}

// ========================================= 4.3.3 Vocational training events =============================

// SQL query to sum the total vocational training programs
$sql_sdg4_ppa3 = "SELECT SUM(total_voc_train) AS sdg4_ppa3 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg4_ppa3 = $conn->query($sql_sdg4_ppa3);

// Fetch results for the sum
$sdg4_ppa3 = 0;

if ($result_sdg4_ppa3 && $result_sdg4_ppa3->num_rows > 0) {
    $row = $result_sdg4_ppa3->fetch_assoc();
    $sdg4_ppa3 = $row['sdg4_ppa3'] ?? 0;
}

// ========================================= 4.3.4 Education outreach activities beyond campus (extension activities) =============================


// SQL query to sum the total education outreach activities
$sql_sdg4_ppa4 = "SELECT SUM(total_education_outreach_activities) AS sdg4_ppa4 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg4_ppa4 = $conn->query($sql_sdg4_ppa4);

// Fetch results for the sum
$sdg4_ppa4 = 0;

if ($result_sdg4_ppa4 && $result_sdg4_ppa4->num_rows > 0) {
    $row = $result_sdg4_ppa4->fetch_assoc();
    $sdg4_ppa4 = $row['sdg4_ppa4'] ?? 0;
}

// ========================================= 4.3.4 Education outreach activities beyond campus (extension activities) =============================

// Query to get the count of students aged 50 or older
$sqlQueryOldStudents = "SELECT 
                            COUNT(CASE WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) >= 50 THEN 1 END) AS old_students
                        FROM 
                            tb_stud_personal;";
$resultOldStudents = mysqli_query($conn, $sqlQueryOldStudents);

if ($resultOldStudents) {
    $rowOldStudents = mysqli_fetch_assoc($resultOldStudents);
    $oldStudents = isset($rowOldStudents['old_students']) ? $rowOldStudents['old_students'] : 0;

    // Query to get the total number of students
    $sqlQueryTotalStudents = "SELECT COUNT(*) AS total_students FROM tb_stud_personal";
    $resultTotalStudents = mysqli_query($conn, $sqlQueryTotalStudents);

    if ($resultTotalStudents) {
        $rowTotalStudents = mysqli_fetch_assoc($resultTotalStudents);
        $totalStudents = isset($rowTotalStudents['total_students']) ? $rowTotalStudents['total_students'] : 0;

        // Calculate the percentage of old students (50 years or older)
        $percentageOldStudents = $totalStudents ? ($oldStudents / $totalStudents) * 100 : 0;
    }
} else {
    // In case of any issue with the query
    $oldStudents = 0;
    $percentageOldStudents = 0;
}

// ========================================= 4.3.5 Lifelong learning access policy =============================


// SQL query to sum the total_number_policy for sdg4_ppa5 with subindicator_no = 4.3.5
$sql_sdg4_ppa5 = "SELECT SUM(total_number_policy) AS sdg4_ppa5 
                  FROM tb_ppa_contents 
                  WHERE subindicator_no = '4.3.5' AND created_year = 2024";

// Execute the sum query
$result_sdg4_ppa5 = $conn->query($sql_sdg4_ppa5);

// Fetch results for the sum
$sdg4_ppa5 = 0;

if ($result_sdg4_ppa5 && $result_sdg4_ppa5->num_rows > 0) {
    $row = $result_sdg4_ppa5->fetch_assoc();
    $sdg4_ppa5 = $row['sdg4_ppa5'] ?? 0;
}


// SQL query to sum the total_ppas_accordance_policy for sdg4_ppa6 with subindicator_no = 4.3.5
$sql_sdg4_ppa6 = "SELECT SUM(total_ppas_accordance_policy) AS sdg4_ppa6 
                  FROM tb_ppa_contents 
                  WHERE subindicator_no = '4.3.5' AND created_year = 2024";

// Execute the sum query
$result_sdg4_ppa6 = $conn->query($sql_sdg4_ppa6);

// Fetch results for the sum
$sdg4_ppa6 = 0;

if ($result_sdg4_ppa6 && $result_sdg4_ppa6->num_rows > 0) {
    $row = $result_sdg4_ppa6->fetch_assoc();
    $sdg4_ppa6 = $row['sdg4_ppa6'] ?? 0;
}

// ========================================= 4.4.1 Proportion of first-generation students =============================

// Define the SQL query to count students with first_attend_univ = 'Yes'
$sqlFirstAttend = "SELECT COUNT(*) as first_attend_count
FROM tb_stud_education
WHERE first_attend_univ = 'Yes'";

// Execute the count query
$first_attend_result = $conn->query($sqlFirstAttend);

// Initialize a variable to hold the count
$total_first_attend = 0;

// Check if the count query returned a result
if ($first_attend_result && $first_attend_result->num_rows > 0) {
    $row = $first_attend_result->fetch_assoc();
    $total_first_attend = $row['first_attend_count'];
}

// Close the result set
$first_attend_result->free();

// Define the SQL query to count male students who are first-time university attendees
$sqlMaleFirstAttend = "
    SELECT COUNT(*) AS male_first_attend_count
    FROM tb_stud_education AS e
    INNER JOIN tb_stud_personal AS p ON e.stud_ID = p.stud_ID
    WHERE e.first_attend_univ = 'Yes' AND p.sex = 'Male'
";

// Execute the count query
$male_first_attend_result = $conn->query($sqlMaleFirstAttend);

// Initialize a variable to hold the count
$total_male_first_attend = 0;

// Check if the count query returned a result
if ($male_first_attend_result && $male_first_attend_result->num_rows > 0) {
    $row = $male_first_attend_result->fetch_assoc();
    $total_male_first_attend = $row['male_first_attend_count'];
}

// Close the result set
$male_first_attend_result->free();

// Define the SQL query to count female students who are first-time university attendees
$sqlFemaleFirstAttend = "
    SELECT COUNT(*) AS female_first_attend_count
    FROM tb_stud_education AS e
    INNER JOIN tb_stud_personal AS p ON e.stud_ID = p.stud_ID
    WHERE e.first_attend_univ = 'Yes' AND p.sex = 'Female'
";

// Execute the count query
$female_first_attend_result = $conn->query($sqlFemaleFirstAttend);

// Initialize a variable to hold the count
$total_female_first_attend = 0;

// Check if the count query returned a result
if ($female_first_attend_result && $female_first_attend_result->num_rows > 0) {
    $row = $female_first_attend_result->fetch_assoc();
    $total_female_first_attend = $row['female_first_attend_count'];
}

// Close the result set
$female_first_attend_result->free();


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

// Define the SQL query to count male students in their first year
$sqlFirstMale = "
    SELECT COUNT(*) as first_male_population
    FROM tb_stud_personal
    WHERE year = 'First Year' AND sex = 'Male'
";

// Execute the count query
$first_male_count = $conn->query($sqlFirstMale);

// Initialize a variable to hold the count
$total_first_male_pop = 0;

// Check if the count query returned a result
if ($first_male_count && $first_male_count->num_rows > 0) {
    $row = $first_male_count->fetch_assoc();
    $total_first_male_pop = $row['first_male_population'];
}

// Close the result set
$first_male_count->free();


// Define the SQL query to count female students in their first year
$sqlFirstFemale = "
    SELECT COUNT(*) as first_female_population
    FROM tb_stud_personal
    WHERE year = 'First Year' AND sex = 'Female'
";

// Execute the count query
$first_female_count = $conn->query($sqlFirstFemale);

// Initialize a variable to hold the count
$total_first_female_pop = 0;

// Check if the count query returned a result
if ($first_female_count && $first_female_count->num_rows > 0) {
    $row = $first_female_count->fetch_assoc();
    $total_first_female_pop = $row['first_female_population'];
}

// Close the result set
$first_female_count->free();

// Define the SQL query to count first-year students who are first-time university attendees
$sqlFirstYearFirstAttend = "
    SELECT COUNT(*) as first_year_first_attend_count
    FROM tb_stud_personal AS p
    INNER JOIN tb_stud_education AS e ON p.stud_ID = e.stud_ID
    WHERE p.year = 'First Year' AND e.first_attend_univ = 'Yes'
";

// Execute the count query
$first_year_first_attend_result = $conn->query($sqlFirstYearFirstAttend);

// Initialize a variable to hold the count
$total_first_year_first_attend = 0;

// Check if the count query returned a result
if ($first_year_first_attend_result && $first_year_first_attend_result->num_rows > 0) {
    $row = $first_year_first_attend_result->fetch_assoc();
    $total_first_year_first_attend = $row['first_year_first_attend_count'];
}

// Close the result set
$first_year_first_attend_result->free();


// Define the SQL query to count male students who are first-year and first-time university attendees
$sqlFirstYearFirstAttendMale = "
    SELECT COUNT(*) as first_year_first_attend_male_count
    FROM tb_stud_personal AS p
    INNER JOIN tb_stud_education AS e ON p.stud_ID = e.stud_ID
    WHERE p.year = 'First Year' AND e.first_attend_univ = 'Yes' AND p.sex = 'Male'
";

// Execute the count query
$first_year_first_attend_male_result = $conn->query($sqlFirstYearFirstAttendMale);

// Initialize a variable to hold the count
$total_first_year_first_attend_male = 0;

// Check if the count query returned a result
if ($first_year_first_attend_male_result && $first_year_first_attend_male_result->num_rows > 0) {
    $row = $first_year_first_attend_male_result->fetch_assoc();
    $total_first_year_first_attend_male = $row['first_year_first_attend_male_count'];
}

// Close the result set
$first_year_first_attend_male_result->free();


// Define the SQL query to count female students who are first-year and first-time university attendees
$sqlFirstYearFirstAttendFemale = "
    SELECT COUNT(*) as first_year_first_attend_female_count
    FROM tb_stud_personal AS p
    INNER JOIN tb_stud_education AS e ON p.stud_ID = e.stud_ID
    WHERE p.year = 'First Year' AND e.first_attend_univ = 'Yes' AND p.sex = 'Female'
";

// Execute the count query
$first_year_first_attend_female_result = $conn->query($sqlFirstYearFirstAttendFemale);

// Initialize a variable to hold the count
$total_first_year_first_attend_female = 0;

// Check if the count query returned a result
if ($first_year_first_attend_female_result && $first_year_first_attend_female_result->num_rows > 0) {
    $row = $first_year_first_attend_female_result->fetch_assoc();
    $total_first_year_first_attend_female = $row['first_year_first_attend_female_count'];
}

// Close the result set
$first_year_first_attend_female_result->free();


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


$percentage_first_gen = $total_student_population > 0 ? ($total_first_attend / $total_student_population) * 100 : 0;
$percentage_first_frist_yr = $total_first_attend > 0 ? ($total_first_year_first_attend / $total_first_attend) * 100 : 0;

?>


