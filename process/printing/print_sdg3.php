<?php
require_once '../../process/server/conn.php';

$sqlCountHealth = "SELECT SUM(research_on_health_wellbeing) AS research_on_health 
                    FROM tb_research_content 
                    WHERE sdg_ID = 3 AND created_year = 2024";

// Execute the count queries
$countResultHealth = $conn->query($sqlCountHealth);


// Fetch results for the counts
$total_research_on_health = 0;

if ($countResultHealth && $countResultHealth->num_rows > 0) {
    $countRow = $countResultHealth->fetch_assoc();
    $total_research_on_health = $countRow['research_on_health'] ?? 0;
    ;
}


// SQL query to fetch detailed research data
$sql_sdg3_research = "SELECT rc.research_on_health_wellbeing,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 3 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg3_research = [];

// Execute the first query
$sdg3_research_result = $conn->query($sql_sdg3_research);

// Check if there are results
if ($sdg3_research_result && $sdg3_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg3_research_result->fetch_assoc()) {
        // Store research details
        $sdg3_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg3_research_result->close();


//totalpoints
$sql_research_health_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '3'";

$research_health_pts_result = $conn->query($sql_research_health_pts);

$total_research_health_pts = 0;

if ($research_health_pts_result && $research_health_pts_result->num_rows > 0) {
    $row = $research_health_pts_result->fetch_assoc();
    $total_research_health_pts = $row['total_points'];
}

// Free the result set
$research_health_pts_result->free();


// ========================================= 3.2.1 Current collaborations with health institutions =============================

// Query for total collaborations
$sql_total_collaborations = "SELECT total_collaborations FROM tb_current_collaborations WHERE created_year = 2024";
$result_total_collaborations = $conn->query($sql_total_collaborations);
$total_collaborations = 0;
if ($result_total_collaborations && $result_total_collaborations->num_rows > 0) {
    $row = $result_total_collaborations->fetch_assoc();
    $total_collaborations = isset($row['total_collaborations']) ? $row['total_collaborations'] : 0;
}
$result_total_collaborations->close();

// Query for total local collaborations
$sql_total_local = "SELECT total_local FROM tb_current_collaborations WHERE created_year = 2024";
$result_total_local = $conn->query($sql_total_local);
$total_local = 0;
if ($result_total_local && $result_total_local->num_rows > 0) {
    $row = $result_total_local->fetch_assoc();
    $total_local = isset($row['total_local']) ? $row['total_local'] : 0;
}
$result_total_local->close();

// Query for total national collaborations
$sql_total_national = "SELECT total_national FROM tb_current_collaborations WHERE created_year = 2024";
$result_total_national = $conn->query($sql_total_national);
$total_national = 0;
if ($result_total_national && $result_total_national->num_rows > 0) {
    $row = $result_total_national->fetch_assoc();
    $total_national = isset($row['total_national']) ? $row['total_national'] : 0;
}
$result_total_national->close();

// Query for total global collaborations
$sql_total_global = "SELECT total_global FROM tb_current_collaborations WHERE created_year = 2024";
$result_total_global = $conn->query($sql_total_global);
$total_global = 0;
if ($result_total_global && $result_total_global->num_rows > 0) {
    $row = $result_total_global->fetch_assoc();
    $total_global = isset($row['total_global']) ? $row['total_global'] : 0;
}
$result_total_global->close();

// ========================================= 3.2.2 Health outreach programmes (extension project/activity) =============================

// SQL query to sum the total health outreach programs
$sql_sdg3_ppa1 = "SELECT SUM(total_health_outreach_programs) AS sdg3_ppa1 
                  FROM tb_ppa_contents 
                  WHERE sdg_ID = 3 AND created_year = 2024";

// Execute the sum query
$result_sdg3_ppa1 = $conn->query($sql_sdg3_ppa1);

// Fetch results for the sum
$sdg3_ppa1 = 0;

if ($result_sdg3_ppa1 && $result_sdg3_ppa1->num_rows > 0) {
    $row = $result_sdg3_ppa1->fetch_assoc();
    $sdg3_ppa1 = $row['sdg3_ppa1'] ?? 0;
}


// ========================================= 3.2.3 Shared sport facilities =============================

// Query for campus shared school facility
$sql_campus_share = "SELECT campus_share_school_facility FROM tb_shared_sport_facility WHERE created_year = 2024";
$result_campus_share = $conn->query($sql_campus_share);
$campus_share_school_facility = 0;

if ($result_campus_share && $result_campus_share->num_rows > 0) {
    $row = $result_campus_share->fetch_assoc();
    $campus_share_school_facility = isset($row['campus_share_school_facility']) ? $row['campus_share_school_facility'] : 0;
}
$result_campus_share->close();


// Query for total guest free access
$sql_total_guest_free_access = "SELECT total_guest_free_access FROM tb_shared_sport_facility WHERE created_year = 2024";
$result_total_guest_free_access = $conn->query($sql_total_guest_free_access);
$total_guest_free_access = 0;
if ($result_total_guest_free_access && $result_total_guest_free_access->num_rows > 0) {
    $row = $result_total_guest_free_access->fetch_assoc();
    $total_guest_free_access = isset($row['total_guest_free_access']) ? $row['total_guest_free_access'] : 0;
}
$result_total_guest_free_access->close();

// Query for male guests
$sql_male_guest = "SELECT male_guest FROM tb_shared_sport_facility WHERE created_year = 2024";
$result_male_guest = $conn->query($sql_male_guest);
$male_guest = 0;
if ($result_male_guest && $result_male_guest->num_rows > 0) {
    $row = $result_male_guest->fetch_assoc();
    $male_guest = isset($row['male_guest']) ? $row['male_guest'] : 0;
}
$result_male_guest->close();

// Query for female guests
$sql_female_guest = "SELECT female_guest FROM tb_shared_sport_facility WHERE created_year = 2024";
$result_female_guest = $conn->query($sql_female_guest);
$female_guest = 0;
if ($result_female_guest && $result_female_guest->num_rows > 0) {
    $row = $result_female_guest->fetch_assoc();
    $female_guest = isset($row['female_guest']) ? $row['female_guest'] : 0;
}
$result_female_guest->close();

// Query for amount generated
$sql_amount_generated = "SELECT amount_generated FROM tb_shared_sport_facility WHERE created_year = 2024";
$result_amount_generated = $conn->query($sql_amount_generated);
$amount_generated = 0;
if ($result_amount_generated && $result_amount_generated->num_rows > 0) {
    $row = $result_amount_generated->fetch_assoc();
    $amount_generated = isset($row['amount_generated']) ? $row['amount_generated'] : 0;
}
$result_amount_generated->close();

// ========================================= 3.2.4 Sexual and reproductive health care services for students =============================

// Query to count sexually active students by gender
$sql_sexually_active_students = "
    SELECT LOWER(p.sex) AS gender, COUNT(*) AS total_students
    FROM tb_stud_personal p
    JOIN tb_stud_medical m ON p.stud_ID = m.stud_ID
    WHERE m.sexually_active = 'yes'
    GROUP BY LOWER(p.sex)
";

$result_sexually_active_students = $conn->query($sql_sexually_active_students);

// Debugging: Check if query execution was successful
if (!$result_sexually_active_students) {
    die("Query failed: " . $conn->error);
}

$total_male_students = 0;
$total_female_students = 0;

if ($result_sexually_active_students->num_rows > 0) {
    while ($row = $result_sexually_active_students->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_students = $row['total_students'];
        } elseif ($row['gender'] === 'female') {
            $total_female_students = $row['total_students'];
        }
    }
}

$result_sexually_active_students->free();

$total_stud_sexually_act = $total_male_students + $total_female_students;

// Query to count pregnant students by gender
$sql_pregnant_students = "
    SELECT LOWER(p.sex) AS gender, COUNT(*) AS total_students
    FROM tb_stud_personal p
    JOIN tb_stud_medical m ON p.stud_ID = m.stud_ID
    WHERE m.pregnant = 'yes'
    GROUP BY LOWER(p.sex)
";

$result_pregnant_students = $conn->query($sql_pregnant_students);

// Debugging: Check if query execution was successful
if (!$result_pregnant_students) {
    die("Query failed: " . $conn->error);
}

$total_male_students = 0;
$total_female_students = 0;

if ($result_pregnant_students->num_rows > 0) {
    while ($row = $result_pregnant_students->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_students = $row['total_students'];
        } elseif ($row['gender'] === 'female') {
            $total_female_students = $row['total_students'];
        }
    }
}

$result_pregnant_students->free();

$total_pregnant_students = $total_male_students + $total_female_students;


// Query to count total students who have given birth
$sql_given_birth_students = "
    SELECT COUNT(*) AS total_students
    FROM tb_stud_medical
    WHERE given_birth = 'yes'
";

$result_given_birth_students = $conn->query($sql_given_birth_students);

// Debugging: Check if query execution was successful
if (!$result_given_birth_students) {
    die("Query failed: " . $conn->error);
}

$total_given_birth_students = 0;

if ($result_given_birth_students->num_rows > 0) {
    $row = $result_given_birth_students->fetch_assoc();
    $total_given_birth_students = $row['total_students'] ?? 0;
}

$result_given_birth_students->free();

// Query to count total students who experienced pregnancy loss
$sql_pregnancy_loss_students = "
    SELECT COUNT(*) AS total_students
    FROM tb_stud_medical
    WHERE pregnancy_loss = 'yes'
";

$result_pregnancy_loss_students = $conn->query($sql_pregnancy_loss_students);

// Debugging: Check if query execution was successful
if (!$result_pregnancy_loss_students) {
    die("Query failed: " . $conn->error);
}

$total_pregnancy_loss_students = 0;

if ($result_pregnancy_loss_students->num_rows > 0) {
    $row = $result_pregnancy_loss_students->fetch_assoc();
    $total_pregnancy_loss_students = $row['total_students'] ?? 0;
}

$result_pregnancy_loss_students->free();


// Query to count total students who have impregnated someone
$sql_impregnated_students = "
    SELECT COUNT(*) AS total_students
    FROM tb_stud_medical
    WHERE impregnated = 'yes'
";

$result_impregnated_students = $conn->query($sql_impregnated_students);

// Debugging: Check if query execution was successful
if (!$result_impregnated_students) {
    die("Query failed: " . $conn->error);
}

$total_impregnated_students = 0;

if ($result_impregnated_students->num_rows > 0) {
    $row = $result_impregnated_students->fetch_assoc();
    $total_impregnated_students = $row['total_students'] ?? 0;
}

$result_impregnated_students->free();


// Query to count total, male, and female students tested for HIV/AIDS
$sql_tested_hiv_aids = "
    SELECT LOWER(p.sex) AS gender, COUNT(*) AS total_students
    FROM tb_stud_personal p
    JOIN tb_stud_medical m ON p.stud_ID = m.stud_ID
    WHERE m.tested_hiv_aids = 'yes'
    GROUP BY LOWER(p.sex)
";

$result_tested_hiv_aids = $conn->query($sql_tested_hiv_aids);

// Debugging: Check if query execution was successful
if (!$result_tested_hiv_aids) {
    die("Query failed: " . $conn->error);
}

$total_male_tested = 0;
$total_female_tested = 0;

if ($result_tested_hiv_aids->num_rows > 0) {
    while ($row = $result_tested_hiv_aids->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_tested = $row['total_students'];
        } elseif ($row['gender'] === 'female') {
            $total_female_tested = $row['total_students'];
        }
    }
}

$result_tested_hiv_aids->free();

$total_tested_hiv_aids = $total_male_tested + $total_female_tested;


// Query to count total students
$sql_total_students = "SELECT COUNT(*) AS total_students FROM tb_stud_personal";
$result_total_students = $conn->query($sql_total_students);

$total_students = 0;
if ($result_total_students && $result_total_students->num_rows > 0) {
    $row = $result_total_students->fetch_assoc();
    $total_students = $row['total_students'] ?? 0;
}
$result_total_students->free();

// Query to count sexually active students
$sql_sexually_active_students = "SELECT COUNT(*) AS sexually_active FROM tb_stud_medical WHERE sexually_active = 'yes'";
$result_sexually_active_students = $conn->query($sql_sexually_active_students);

$sexually_active_students = 0;
if ($result_sexually_active_students && $result_sexually_active_students->num_rows > 0) {
    $row = $result_sexually_active_students->fetch_assoc();
    $sexually_active_students = $row['sexually_active'] ?? 0;
}
$result_sexually_active_students->free();

// Calculate percentage
$sexually_active_percentage = ($total_students > 0) ? ($sexually_active_students / $total_students) * 100 : 0;

// Query to count total students
$sql_total_students = "SELECT COUNT(*) AS total_students FROM tb_stud_personal";
$result_total_students = $conn->query($sql_total_students);

$total_students = 0;
if ($result_total_students && $result_total_students->num_rows > 0) {
    $row = $result_total_students->fetch_assoc();
    $total_students = $row['total_students'] ?? 0;
}
$result_total_students->free();

// Query to count pregnant students
$sql_pregnant_students = "SELECT COUNT(*) AS pregnant_students FROM tb_stud_medical WHERE pregnant = 'yes'";
$result_pregnant_students = $conn->query($sql_pregnant_students);

$pregnant_students = 0;
if ($result_pregnant_students && $result_pregnant_students->num_rows > 0) {
    $row = $result_pregnant_students->fetch_assoc();
    $pregnant_students = $row['pregnant_students'] ?? 0;
}
$result_pregnant_students->free();

// Calculate percentage
$pregnant_percentage = ($total_students > 0) ? ($pregnant_students / $total_students) * 100 : 0;


// Query to count total students
$sql_total_students = "SELECT COUNT(*) AS total_students FROM tb_stud_personal";
$result_total_students = $conn->query($sql_total_students);

$total_students = 0;
if ($result_total_students && $result_total_students->num_rows > 0) {
    $row = $result_total_students->fetch_assoc();
    $total_students = $row['total_students'] ?? 0;
}
$result_total_students->free();

// Query to count students who have given birth
$sql_given_birth_students = "SELECT COUNT(*) AS given_birth_students FROM tb_stud_medical WHERE given_birth = 'yes'";
$result_given_birth_students = $conn->query($sql_given_birth_students);

$given_birth_students = 0;
if ($result_given_birth_students && $result_given_birth_students->num_rows > 0) {
    $row = $result_given_birth_students->fetch_assoc();
    $given_birth_students = $row['given_birth_students'] ?? 0;
}
$result_given_birth_students->free();

// Calculate percentage
$given_birth_percentage = ($total_students > 0) ? ($given_birth_students / $total_students) * 100 : 0;


// Query to count total students
$sql_total_students = "SELECT COUNT(*) AS total_students FROM tb_stud_personal";
$result_total_students = $conn->query($sql_total_students);

$total_students = 0;
if ($result_total_students && $result_total_students->num_rows > 0) {
    $row = $result_total_students->fetch_assoc();
    $total_students = $row['total_students'] ?? 0;
}
$result_total_students->free();

// Query to count students with pregnancy loss
$sql_pregnancy_loss = "SELECT COUNT(*) AS pregnancy_loss_students FROM tb_stud_medical WHERE pregnancy_loss = 'yes'";
$result_pregnancy_loss = $conn->query($sql_pregnancy_loss);

$pregnancy_loss_students = 0;
if ($result_pregnancy_loss && $result_pregnancy_loss->num_rows > 0) {
    $row = $result_pregnancy_loss->fetch_assoc();
    $pregnancy_loss_students = $row['pregnancy_loss_students'] ?? 0;
}
$result_pregnancy_loss->free();

// Calculate percentage
$pregnancy_loss_percentage = ($total_students > 0) ? ($pregnancy_loss_students / $total_students) * 100 : 0;


// Query to count students who have impregnated someone
$sql_impregnated_students = "SELECT COUNT(*) AS impregnated_students FROM tb_stud_medical WHERE impregnated = 'yes'";
$result_impregnated_students = $conn->query($sql_impregnated_students);

$impregnated_students = 0;
if ($result_impregnated_students && $result_impregnated_students->num_rows > 0) {
    $row = $result_impregnated_students->fetch_assoc();
    $impregnated_students = $row['impregnated_students'] ?? 0;
}
$result_impregnated_students->free();

// Calculate percentage
$impregnated_percentage = ($total_students > 0) ? ($impregnated_students / $total_students) * 100 : 0;


// Query to count total students
$sql_total_students = "SELECT COUNT(*) AS total_students FROM tb_stud_personal";
$result_total_students = $conn->query($sql_total_students);

$total_students = 0;
if ($result_total_students && $result_total_students->num_rows > 0) {
    $row = $result_total_students->fetch_assoc();
    $total_students = $row['total_students'] ?? 0;
}
$result_total_students->free();

// Query to count students tested for HIV/AIDS
$sql_tested_hiv_aids = "SELECT COUNT(*) AS tested_hiv_aids_students FROM tb_stud_medical WHERE tested_hiv_aids = 'yes'";
$result_tested_hiv_aids = $conn->query($sql_tested_hiv_aids);

$tested_hiv_aids_students = 0;
if ($result_tested_hiv_aids && $result_tested_hiv_aids->num_rows > 0) {
    $row = $result_tested_hiv_aids->fetch_assoc();
    $tested_hiv_aids_students = $row['tested_hiv_aids_students'] ?? 0;
}
$result_tested_hiv_aids->free();

// Calculate percentage
$tested_hiv_aids_percentage = ($total_students > 0) ? ($tested_hiv_aids_students / $total_students) * 100 : 0;


// SQL query to sum the total sexual and reproductive health programs for student
$sql_sdg3_ppa2 = "SELECT SUM(total_sexual_repro_stud) AS sdg3_ppa2 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg3_ppa2 = $conn->query($sql_sdg3_ppa2);

// Fetch results for the sum
$sdg3_ppa2 = 0;

if ($result_sdg3_ppa2 && $result_sdg3_ppa2->num_rows > 0) {
    $row = $result_sdg3_ppa2->fetch_assoc();
    $sdg3_ppa2 = $row['sdg3_ppa2'] ?? 0;
}



// ========================================= 3.2.5 Sexual and reproductive health care services for employees =============================

// Query to count sexually active employees by gender
$sql_sexually_active_employees = "
    SELECT LOWER(p.emp_sex) AS gender, COUNT(*) AS total_employees FROM tb_emp_personal p JOIN tb_emp_medical m ON p.faculty_ID = m.faculty_ID WHERE m.emp_sexually_active = 'Yes' GROUP BY LOWER(p.emp_sex)";

$result_sexually_active_employees = $conn->query($sql_sexually_active_employees);

// Debugging: Check if query execution was successful
if (!$result_sexually_active_employees) {
    die("Query failed: " . $conn->error);
}

$total_male_employees = 0;
$total_female_employees = 0;

if ($result_sexually_active_employees->num_rows > 0) {
    while ($row = $result_sexually_active_employees->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_employees = $row['total_employees'];
        } elseif ($row['gender'] === 'female') {
            $total_female_employees = $row['total_employees'];
        }
    }
}

$result_sexually_active_employees->free();

$total_emp_sexually_act = $total_male_employees + $total_female_employees;


// Query to count total pregnant employees
$sql_emp_pregnant = "
    SELECT COUNT(*) AS total_employees 
    FROM tb_emp_personal p 
    JOIN tb_emp_medical m ON p.faculty_ID = m.faculty_ID 
    WHERE m.emp_pregnant = 'Yes'";

$result_emp_pregnant = $conn->query($sql_emp_pregnant);

// Debugging: Check if query execution was successful
if (!$result_emp_pregnant) {
    die("Query failed: " . $conn->error);
}

$total_emp_pregnant = 0;

if ($result_emp_pregnant->num_rows > 0) {
    $row = $result_emp_pregnant->fetch_assoc();
    $total_emp_pregnant = $row['total_employees'] ?? 0;
}

$result_emp_pregnant->free();


// Query to count employees who have given birth
$sql_emp_given_birth = "
    SELECT COUNT(*) AS total_emp_given_birth 
    FROM tb_emp_medical 
    WHERE emp_given_birth = 'Yes'
";

$result_emp_given_birth = $conn->query($sql_emp_given_birth);

// Debugging: Check if query execution was successful
if (!$result_emp_given_birth) {
    die("Query failed: " . $conn->error);
}

$total_emp_given_birth = 0;

if ($result_emp_given_birth->num_rows > 0) {
    $row = $result_emp_given_birth->fetch_assoc();
    $total_emp_given_birth = $row['total_emp_given_birth'] ?? 0;
}

$result_emp_given_birth->free();

// Query to count employees who have experienced pregnancy loss
$sql_emp_pregnancy_loss = "
    SELECT COUNT(*) AS total_emp_pregnancy_loss 
    FROM tb_emp_medical 
    WHERE emp_pregnancy_loss = 'Yes'
";

$result_emp_pregnancy_loss = $conn->query($sql_emp_pregnancy_loss);

// Debugging: Check if query execution was successful
if (!$result_emp_pregnancy_loss) {
    die("Query failed: " . $conn->error);
}

$total_emp_pregnancy_loss = 0;

if ($result_emp_pregnancy_loss->num_rows > 0) {
    $row = $result_emp_pregnancy_loss->fetch_assoc();
    $total_emp_pregnancy_loss = $row['total_emp_pregnancy_loss'] ?? 0;
}

$result_emp_pregnancy_loss->free();


// Query to count employees who have impregnated someone
$sql_emp_impregnated = "
    SELECT COUNT(*) AS total_emp_impregnated 
    FROM tb_emp_medical 
    WHERE emp_impregnated = 'Yes'
";

$result_emp_impregnated = $conn->query($sql_emp_impregnated);

// Debugging: Check if query execution was successful
if (!$result_emp_impregnated) {
    die("Query failed: " . $conn->error);
}

$total_emp_impregnated = 0;

if ($result_emp_impregnated->num_rows > 0) {
    $row = $result_emp_impregnated->fetch_assoc();
    $total_emp_impregnated = $row['total_emp_impregnated'] ?? 0;
}

$result_emp_impregnated->free();


// Query to count employees who have undergone HIV testing by gender
$sql_emp_hiv_test = "
    SELECT LOWER(p.emp_sex) AS gender, COUNT(*) AS total_employees 
    FROM tb_emp_personal p 
    JOIN tb_emp_medical m ON p.faculty_ID = m.faculty_ID 
    WHERE m.emp_tested_hiv_aids = 'Yes' 
    GROUP BY LOWER(p.emp_sex)
";

$result_emp_hiv_test = $conn->query($sql_emp_hiv_test);

// Debugging: Check if query execution was successful
if (!$result_emp_hiv_test) {
    die("Query failed: " . $conn->error);
}

$total_male_emp_hiv_test = 0;
$total_female_emp_hiv_test = 0;

if ($result_emp_hiv_test->num_rows > 0) {
    while ($row = $result_emp_hiv_test->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_emp_hiv_test = $row['total_employees'];
        } elseif ($row['gender'] === 'female') {
            $total_female_emp_hiv_test = $row['total_employees'];
        }
    }
}

$result_emp_hiv_test->free();

$total_emp_hiv_test = $total_male_emp_hiv_test + $total_female_emp_hiv_test;

// Query to count total employees
$sql_total_employees = "SELECT COUNT(*) AS total_employees FROM tb_emp_personal";
$result_total_employees = $conn->query($sql_total_employees);

$total_employees = 0;
if ($result_total_employees && $result_total_employees->num_rows > 0) {
    $row = $result_total_employees->fetch_assoc();
    $total_employees = $row['total_employees'] ?? 0;
}
$result_total_employees->free();

// Query to count sexually active employees
$sql_sexually_active_employees = "SELECT COUNT(*) AS sexually_active FROM tb_emp_medical WHERE emp_sexually_active = 'yes'";
$result_sexually_active_employees = $conn->query($sql_sexually_active_employees);

$sexually_active_employees = 0;
if ($result_sexually_active_employees && $result_sexually_active_employees->num_rows > 0) {
    $row = $result_sexually_active_employees->fetch_assoc();
    $sexually_active_employees = $row['sexually_active'] ?? 0;
}
$result_sexually_active_employees->free();

// Query to count pregnant employees
$sql_pregnant_employees = "SELECT COUNT(*) AS pregnant FROM tb_emp_medical WHERE emp_pregnant = 'yes'";
$result_pregnant_employees = $conn->query($sql_pregnant_employees);

$pregnant_employees = 0;
if ($result_pregnant_employees && $result_pregnant_employees->num_rows > 0) {
    $row = $result_pregnant_employees->fetch_assoc();
    $pregnant_employees = $row['pregnant'] ?? 0;
}
$result_pregnant_employees->free();

// Query to count employees who have given birth
$sql_given_birth_employees = "SELECT COUNT(*) AS given_birth FROM tb_emp_medical WHERE emp_given_birth = 'yes'";
$result_given_birth_employees = $conn->query($sql_given_birth_employees);

$given_birth_employees = 0;
if ($result_given_birth_employees && $result_given_birth_employees->num_rows > 0) {
    $row = $result_given_birth_employees->fetch_assoc();
    $given_birth_employees = $row['given_birth'] ?? 0;
}
$result_given_birth_employees->free();

// Query to count employees who experienced pregnancy loss
$sql_pregnancy_loss_employees = "SELECT COUNT(*) AS pregnancy_loss FROM tb_emp_medical WHERE emp_pregnancy_loss = 'yes'";
$result_pregnancy_loss_employees = $conn->query($sql_pregnancy_loss_employees);

$pregnancy_loss_employees = 0;
if ($result_pregnancy_loss_employees && $result_pregnancy_loss_employees->num_rows > 0) {
    $row = $result_pregnancy_loss_employees->fetch_assoc();
    $pregnancy_loss_employees = $row['pregnancy_loss'] ?? 0;
}
$result_pregnancy_loss_employees->free();

// Query to count employees who have impregnated someone
$sql_impregnated_employees = "SELECT COUNT(*) AS impregnated FROM tb_emp_medical WHERE emp_impregnated = 'yes'";
$result_impregnated_employees = $conn->query($sql_impregnated_employees);

$impregnated_employees = 0;
if ($result_impregnated_employees && $result_impregnated_employees->num_rows > 0) {
    $row = $result_impregnated_employees->fetch_assoc();
    $impregnated_employees = $row['impregnated'] ?? 0;
}
$result_impregnated_employees->free();

// Query to count employees tested for HIV/AIDS
$sql_tested_hiv_aids_employees = "SELECT COUNT(*) AS tested_hiv_aids FROM tb_emp_medical WHERE emp_tested_hiv_aids = 'yes'";
$result_tested_hiv_aids_employees = $conn->query($sql_tested_hiv_aids_employees);

$tested_hiv_aids_employees = 0;
if ($result_tested_hiv_aids_employees && $result_tested_hiv_aids_employees->num_rows > 0) {
    $row = $result_tested_hiv_aids_employees->fetch_assoc();
    $tested_hiv_aids_employees = $row['tested_hiv_aids'] ?? 0;
}
$result_tested_hiv_aids_employees->free();

// Calculate percentages
$sexually_active_percentage = ($total_employees > 0) ? ($sexually_active_employees / $total_employees) * 100 : 0;
$pregnant_percentage = ($total_employees > 0) ? ($pregnant_employees / $total_employees) * 100 : 0;
$given_birth_percentage = ($total_employees > 0) ? ($given_birth_employees / $total_employees) * 100 : 0;
$pregnancy_loss_percentage = ($total_employees > 0) ? ($pregnancy_loss_employees / $total_employees) * 100 : 0;
$impregnated_percentage = ($total_employees > 0) ? ($impregnated_employees / $total_employees) * 100 : 0;
$tested_hiv_aids_percentage = ($total_employees > 0) ? ($tested_hiv_aids_employees / $total_employees) * 100 : 0;


// SQL query to sum the total sexual and reproductive health programs for employees
$sql_sdg3_ppa3 = "SELECT SUM(total_sexual_repro_emp) AS sdg3_ppa3 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg3_ppa3 = $conn->query($sql_sdg3_ppa3);

// Fetch results for the sum
$sdg3_ppa3 = 0;

if ($result_sdg3_ppa3 && $result_sdg3_ppa3->num_rows > 0) {
    $row = $result_sdg3_ppa3->fetch_assoc();
    $sdg3_ppa3 = $row['sdg3_ppa3'] ?? 0;
}

// ========================================= 3.2.6 Mental health support for students and employees =============================

// Query to count students with psychiatric disorders by gender
$sql_psychiatric_disorder_students = "
    SELECT p.sex AS gender, COUNT(*) AS total_students 
    FROM tb_stud_personal p 
    JOIN tb_stud_medical m ON p.stud_ID = m.stud_ID
    WHERE m.all_disability = 'Psychiatric Disorder' 
    GROUP BY p.sex";

$result_psychiatric_disorder_students = $conn->query($sql_psychiatric_disorder_students);

if (!$result_psychiatric_disorder_students) {
    die("Query failed: " . $conn->error);
}

$total_male_psychiatric = 0;
$total_female_psychiatric = 0;

if ($result_psychiatric_disorder_students->num_rows > 0) {
    while ($row = $result_psychiatric_disorder_students->fetch_assoc()) {
        $gender = strtolower(trim($row['gender']));
        if ($gender === 'male') {
            $total_male_psychiatric = $row['total_students'];
        } elseif ($gender === 'female') {
            $total_female_psychiatric = $row['total_students'];
        }
    }
}

$result_psychiatric_disorder_students->free();

$total_psychiatric_students = $total_male_psychiatric + $total_female_psychiatric;


// Query to count employees with psychiatric disorders by gender
$sql_psychiatric_disorder_employees = "
    SELECT p.emp_sex AS gender, COUNT(*) AS total_employees 
    FROM tb_emp_personal p 
    JOIN tb_emp_medical m ON p.faculty_ID = m.faculty_ID
    WHERE m.emp_all_disability = 'Psychiatric Disorder' 
    GROUP BY p.emp_sex";

$result_psychiatric_disorder_employees = $conn->query($sql_psychiatric_disorder_employees);

if (!$result_psychiatric_disorder_employees) {
    die("Query failed: " . $conn->error);
}

$total_male_psychiatric = 0;
$total_female_psychiatric = 0;

if ($result_psychiatric_disorder_employees->num_rows > 0) {
    while ($row = $result_psychiatric_disorder_employees->fetch_assoc()) {
        $gender = strtolower(trim($row['gender']));
        if ($gender === 'male') {
            $total_male_psychiatric = $row['total_employees'];
        } elseif ($gender === 'female') {
            $total_female_psychiatric = $row['total_employees'];
        }
    }
}

$result_psychiatric_disorder_employees->free();

$total_psychiatric_employees = $total_male_psychiatric + $total_female_psychiatric;


// SQL query to sum the total mental health support for students and employees
$sql_sdg3_ppa4 = "SELECT SUM(total_mental_health_support) AS sdg3_ppa4 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg3_ppa4 = $conn->query($sql_sdg3_ppa4);

// Fetch results for the sum
$sdg3_ppa4 = 0;

if ($result_sdg3_ppa4 && $result_sdg3_ppa4->num_rows > 0) {
    $row = $result_sdg3_ppa4->fetch_assoc();
    $sdg3_ppa4 = $row['sdg3_ppa4'] ?? 0;
}

// =========================================3.2.7 Smoke/vape-free policy=============================

// SQL query to sum the total number of policies
$sql_sdg3_ppa5 = "SELECT SUM(total_number_policy) AS sdg3_ppa5 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg3_ppa5 = $conn->query($sql_sdg3_ppa5);

// Fetch results for the sum
$sdg3_ppa5 = 0;

if ($result_sdg3_ppa5 && $result_sdg3_ppa5->num_rows > 0) {
    $row = $result_sdg3_ppa5->fetch_assoc();
    $sdg3_ppa5 = $row['sdg3_ppa5'] ?? 0;
}

// SQL query to sum the total PPAs in accordance with the policy
$sql_sdg3_ppa6 = "SELECT SUM(total_ppas_accordance_policy) AS sdg3_ppa6 
                  FROM tb_ppa_contents 
                  WHERE created_year = 2024";

// Execute the sum query
$result_sdg3_ppa6 = $conn->query($sql_sdg3_ppa6);

// Fetch results for the sum
$sdg3_ppa6 = 0;

if ($result_sdg3_ppa6 && $result_sdg3_ppa6->num_rows > 0) {
    $row = $result_sdg3_ppa6->fetch_assoc();
    $sdg3_ppa6 = $row['sdg3_ppa6'] ?? 0;
}


?>