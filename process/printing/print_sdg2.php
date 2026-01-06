<?php
require_once '../../process/server/conn.php';

// SQL query to sum the total research on hunger
$sqlCountHunger = "SELECT SUM(research_on_hunger) AS research_on_hunger 
                    FROM tb_research_content 
                    WHERE sdg_ID = 2 AND created_year = 2024";

// Execute the count query
$countResultHunger = $conn->query($sqlCountHunger);

// Fetch results for the count
$total_research_on_hunger = 0;

if ($countResultHunger && $countResultHunger->num_rows > 0) {
    $countRow = $countResultHunger->fetch_assoc();
    $total_research_on_hunger = $countRow['research_on_hunger'] ?? 0;
}

// SQL query to fetch detailed research data
$sql_sdg2_research = "SELECT rc.research_on_hunger,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 2 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg2_research = [];

// Execute the research query
$sdg2_research_result = $conn->query($sql_sdg2_research);

// Check if there are results
if ($sdg2_research_result && $sdg2_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg2_research_result->fetch_assoc()) {
        // Store research details
        $sdg2_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg2_research_result->close();


//total points 
$sql_research_hunger_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '2'";

$research_hunger_pts_result = $conn->query($sql_research_hunger_pts);

$total_research_hunger_pts = 0;

if ($research_hunger_pts_result && $research_hunger_pts_result->num_rows > 0) {
    $row = $research_hunger_pts_result->fetch_assoc();
    $total_research_hunger_pts = $row['total_points'];
}

// Free the result set
$research_hunger_pts_result->free();
// ======================================== 2.2.2 Food waste per capita =============================
// Query for food waste per capita per month
$sql_capita_month = "SELECT capita_per_month FROM tb_food_waste_capita WHERE created_year = 2024"; 

$result_capita_month = $conn->query($sql_capita_month);
$food_capita_month = [];

if ($result_capita_month && $result_capita_month->num_rows > 0) {
    while ($row = $result_capita_month->fetch_assoc()) {
        $food_capita_month[] = $row['capita_per_month'];
    }
}

if ($result_capita_month) {
    $result_capita_month->free();
}

// Query for food waste per capita per annum
$sql_capita_annum = "SELECT capita_per_annum FROM tb_food_waste_capita WHERE created_year = 2024"; 

$result_capita_annum = $conn->query($sql_capita_annum);
$food_capita_annum = [];

if ($result_capita_annum && $result_capita_annum->num_rows > 0) {
    while ($row = $result_capita_annum->fetch_assoc()) {
        $food_capita_annum[] = $row['capita_per_annum'];
    }
}

if ($result_capita_annum) {
    $result_capita_annum->free();
}

// =========================================2.3.2 Student food insecurity and hunger =============================

//sql query to sum the total food insecurity
$sql_sdg2_ppa1 = "SELECT SUM(total_long_term_programs_student_food_security) AS sdg2_ppa1 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 2 AND created_year = 2024";
                    
// Execute the count query
$sdg2_ppa1_result = $conn->query($sql_sdg2_ppa1);

// Fetch results for the count
$sdg2_ppa1 = 0;

if ($sdg2_ppa1_result && $sdg2_ppa1_result->num_rows > 0) {
    $countRow = $sdg2_ppa1_result->fetch_assoc();
    $sdg2_ppa1 = $countRow['sdg2_ppa1'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg2_ppa1_details = "SELECT pc.total_long_term_programs_student_food_security,
    pc.sdg_ID, pc.created_year, pd.title,
    pd.short_description, pd.total_cost, pd.fund_source, pd.subindicator_no
    FROM tb_ppa_contents pc
    JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID 
    WHERE pc.sdg_ID = 2 AND pc.created_year = 2024 AND pd.subindicator_no = '2.3.2'";

// Initialize an array to hold details
$sdg2_ppa1_details = [];

// Execute the query
$sdg2_ppa1_details_result = $conn->query($sql_sdg2_ppa1_details);

// Check if there are results
if ($sdg2_ppa1_details_result && $sdg2_ppa1_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg2_ppa1_details_result->fetch_assoc()) {
        // Store details
        $sdg2_ppa1_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg2_ppa1_details_result->close();

// =========================================2.3.4 Students and staff hunger interventions =============================
// SQL query to sum the total hunger interventions
$sql_sdg2_ppa2 = "SELECT SUM(total_hunger_interventions) AS sdg2_ppa2 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 2 AND created_year = 2024";

// Execute the sum query
$sdg2_ppa2_result = $conn->query($sql_sdg2_ppa2);

// Fetch results for the sum
$sdg2_ppa2 = 0;

if ($sdg2_ppa2_result && $sdg2_ppa2_result->num_rows > 0) {
    $countRow = $sdg2_ppa2_result->fetch_assoc();
    $sdg2_ppa2 = $countRow['sdg2_ppa2'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg2_ppa2_details = "SELECT pc.total_hunger_interventions,
    pc.sdg_ID, pc.created_year, pd.title,
    pd.short_description, pd.total_cost, pd.fund_source, pd.subindicator_no
    FROM tb_ppa_contents pc
    JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID 
    WHERE pc.sdg_ID = 2 AND pc.created_year = 2024 AND pd.subindicator_no = '2.3.4'";

// Initialize an array to hold details
$sdg2_ppa2_details = [];

// Execute the query
$sdg2_ppa2_details_result = $conn->query($sql_sdg2_ppa2_details);

// Check if there are results
if ($sdg2_ppa2_details_result && $sdg2_ppa2_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg2_ppa2_details_result->fetch_assoc()) {
        // Store details
        $sdg2_ppa2_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg2_ppa2_details_result->close();

// ========================================= 2.3.5 Sustainable, healthy and affordable food choices on campus =============================

// SQL query to sum the total sustainable food choices
$sql_sdg2_ppa3 = "SELECT SUM(total_ppas_sustainable_food_choices) AS sdg2_ppa3 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 2 AND created_year = 2024";

// Execute the sum query
$sdg2_ppa3_result = $conn->query($sql_sdg2_ppa3);

// Fetch results for the sum
$sdg2_ppa3 = 0;

if ($sdg2_ppa3_result && $sdg2_ppa3_result->num_rows > 0) {
    $countRow = $sdg2_ppa3_result->fetch_assoc();
    $sdg2_ppa3 = $countRow['sdg2_ppa3'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg2_ppa3_details = "SELECT pc.total_ppas_sustainable_food_choices,
    pc.sdg_ID, pc.created_year, pd.title,
    pd.short_description, pd.total_cost, pd.fund_source, pd.subindicator_no
    FROM tb_ppa_contents pc
    JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID 
    WHERE pc.sdg_ID = 2 AND pc.created_year = 2024 AND pd.subindicator_no = '2.3.5'";

// Initialize an array to hold details
$sdg2_ppa3_details = [];

// Execute the query
$sdg2_ppa3_details_result = $conn->query($sql_sdg2_ppa3_details);

// Check if there are results
if ($sdg2_ppa3_details_result && $sdg2_ppa3_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg2_ppa3_details_result->fetch_assoc()) {
        // Store details
        $sdg2_ppa3_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg2_ppa3_details_result->close();

// ========================================= 2.4.1 Access to food security knowledge =============================

// SQL query to sum the total extension activities for food security
$sql_sdg2_ppa4 = "SELECT SUM(total_extension_activities_food_security) AS sdg2_ppa4 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 2 AND created_year = 2024";

// Execute the sum query
$sdg2_ppa4_result = $conn->query($sql_sdg2_ppa4);

// Fetch results for the sum
$sdg2_ppa4 = 0;

if ($sdg2_ppa4_result && $sdg2_ppa4_result->num_rows > 0) {
    $countRow = $sdg2_ppa4_result->fetch_assoc();
    $sdg2_ppa4 = $countRow['sdg2_ppa4'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg2_ppa4_details = "SELECT pc.total_extension_activities_food_security, pc.sdg_ID, 
pc.created_year, pd.title, pd.short_description, pd.total_cost, pd.fund_source,
pd.subindicator_no FROM tb_ppa_contents pc
JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID WHERE pc.sdg_ID = 2 
AND pc.created_year = 2024 AND pd.subindicator_no = '2.4.1';";

// Initialize an array to hold details
$sdg2_ppa4_details = [];

// Execute the query
$sdg2_ppa4_details_result = $conn->query($sql_sdg2_ppa4_details);

// Check if there are results
if ($sdg2_ppa4_details_result && $sdg2_ppa4_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg2_ppa4_details_result->fetch_assoc()) {
        // Store details
        $sdg2_ppa4_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg2_ppa4_details_result->close();

// ========================================= 2.4.2 Events for local farmers and food producers =============================

// SQL query to sum the total events provided for food security
$sql_sdg2_ppa5 = "SELECT SUM(total_events_provided) AS sdg2_ppa5 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 2 AND created_year = 2024";

// Execute the sum query
$sdg2_ppa5_result = $conn->query($sql_sdg2_ppa5);

// Fetch results for the sum
$sdg2_ppa5 = 0;

if ($sdg2_ppa5_result && $sdg2_ppa5_result->num_rows > 0) {
    $countRow = $sdg2_ppa5_result->fetch_assoc();
    $sdg2_ppa5 = $countRow['sdg2_ppa5'] ?? 0;
}

// SQL query to fetch detailed data
$sql_sdg2_ppa5_details = "SELECT pc.total_events_provided, pc.sdg_ID, 
pc.created_year, pd.title, pd.short_description, pd.total_cost, pd.fund_source,
pd.subindicator_no FROM tb_ppa_contents pc
JOIN tb_ppa_details pd ON pd.ppa_contents_ID = pc.ppa_contents_ID WHERE pc.sdg_ID = 2 
AND pc.created_year = 2024 AND pd.subindicator_no = '2.4.2';";

// Initialize an array to hold details
$sdg2_ppa5_details = [];

// Execute the query
$sdg2_ppa5_details_result = $conn->query($sql_sdg2_ppa5_details);

// Check if there are results
if ($sdg2_ppa5_details_result && $sdg2_ppa5_details_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg2_ppa5_details_result->fetch_assoc()) {
        // Store details
        $sdg2_ppa5_details[] = [
            'title' => $row['title'],
            'description' => $row['short_description'],
            'cost' => $row['total_cost'],
            'fund' => $row['fund_source'],
        ];
    }
}

// Close the result set
$sdg2_ppa5_details_result->close();


// ========================================= 2.4.3 Access of local farmers and food producers to University facilities =============================

// Query for local farmers
$sql_total_farmers = "SELECT total_farmers FROM tb_local_farmers_producers WHERE created_year = 2024"; 

$result_total_farmers = $conn->query($sql_total_farmers);
$total_farmers = [];

if ($result_total_farmers && $result_total_farmers->num_rows > 0) {
    while ($row = $result_total_farmers->fetch_assoc()) {
        $total_farmers[] = $row['total_farmers'];
    }
}

if ($result_total_farmers) {
    $result_total_farmers->free();
}

// Query for male local farmers
$sql_male_farmers = "SELECT male FROM tb_local_farmers_producers WHERE created_year = 2024"; 

$result_male_farmers = $conn->query($sql_male_farmers);
$total_male_farmers = [];

if ($result_male_farmers && $result_male_farmers->num_rows > 0) {
    while ($row = $result_male_farmers->fetch_assoc()) {
        $total_male_farmers[] = $row['male'];
    }
}

if ($result_male_farmers) {
    $result_male_farmers->free();
}


// Query for female local farmers
$sql_female_farmers = "SELECT female FROM tb_local_farmers_producers WHERE created_year = 2024"; 

$result_female_farmers = $conn->query($sql_female_farmers);
$total_female_farmers = [];

if ($result_female_farmers && $result_female_farmers->num_rows > 0) {
    while ($row = $result_female_farmers->fetch_assoc()) {
        $total_female_farmers[] = $row['female'];
    }
}

if ($result_female_farmers) {
    $result_female_farmers->free();
}

// ========================================= 2.4.4 Sustainable food purchases =============================

// Query for total locally purchased food
$sql_total_locally_purchased_food = "SELECT total_locally_purchase_food FROM tb_sustainable_food WHERE created_year = 2024"; 

$result_total_locally_purchased_food = $conn->query($sql_total_locally_purchased_food);
$total_locally_purchased_food = [];

if ($result_total_locally_purchased_food && $result_total_locally_purchased_food->num_rows > 0) {
    while ($row = $result_total_locally_purchased_food->fetch_assoc()) {
        $total_locally_purchased_food[] = $row['total_locally_purchase_food'];
    }
}

if ($result_total_locally_purchased_food) {
    $result_total_locally_purchased_food->free();
}


// Query for number of local producers
$sql_number_local_producers = "SELECT number_local_producers FROM tb_sustainable_food WHERE created_year = 2024"; 

$result_number_local_producers = $conn->query($sql_number_local_producers);
$number_local_producers = [];

if ($result_number_local_producers && $result_number_local_producers->num_rows > 0) {
    while ($row = $result_number_local_producers->fetch_assoc()) {
        $number_local_producers[] = $row['number_local_producers'];
    }
}

if ($result_number_local_producers) {
    $result_number_local_producers->free();
}


// ========================================= 2.2.1 Total campus food waste =============================

// Query for total food waste
$sql_total_food_waste = "SELECT total_food_waste FROM tb_total_campus_food_waste WHERE created_year = 2024"; 

$result_total_food_waste = $conn->query($sql_total_food_waste);
$total_food_waste = [];

if ($result_total_food_waste && $result_total_food_waste->num_rows > 0) {
    while ($row = $result_total_food_waste->fetch_assoc()) {
        $total_food_waste[] = $row['total_food_waste'];
    }
}

if ($result_total_food_waste) {
    $result_total_food_waste->free();
}
// Query for January waste
$sql_jan_waste = "SELECT jan_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_jan_waste = $conn->query($sql_jan_waste);
$jan_waste = 0;
if ($result_jan_waste && $result_jan_waste->num_rows > 0) {
    $row = $result_jan_waste->fetch_assoc();
    $jan_waste = isset($row['jan_waste']) ? $row['jan_waste'] : 0; // Ensure the value is set
}
$result_jan_waste->close();

// Query for February waste
$sql_feb_waste = "SELECT feb_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_feb_waste = $conn->query($sql_feb_waste);
$feb_waste = 0;
if ($result_feb_waste && $result_feb_waste->num_rows > 0) {
    $row = $result_feb_waste->fetch_assoc();
    $feb_waste = $row['feb_waste'];
}
$result_feb_waste->close();

// Query for March waste
$sql_mar_waste = "SELECT mar_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_mar_waste = $conn->query($sql_mar_waste);
$mar_waste = 0;
if ($result_mar_waste && $result_mar_waste->num_rows > 0) {
    $row = $result_mar_waste->fetch_assoc();
    $mar_waste = $row['mar_waste'];
}
$result_mar_waste->close();

// Query for April waste
$sql_apr_waste = "SELECT apr_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_apr_waste = $conn->query($sql_apr_waste);
$apr_waste = 0;
if ($result_apr_waste && $result_apr_waste->num_rows > 0) {
    $row = $result_apr_waste->fetch_assoc();
    $apr_waste = $row['apr_waste'];
}
$result_apr_waste->close();

// Query for May waste
$sql_may_waste = "SELECT may_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_may_waste = $conn->query($sql_may_waste);
$may_waste = 0;
if ($result_may_waste && $result_may_waste->num_rows > 0) {
    $row = $result_may_waste->fetch_assoc();
    $may_waste = $row['may_waste'];
}
$result_may_waste->close();

// Query for June waste
$sql_jun_waste = "SELECT jun_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_jun_waste = $conn->query($sql_jun_waste);
$jun_waste = 0;
if ($result_jun_waste && $result_jun_waste->num_rows > 0) {
    $row = $result_jun_waste->fetch_assoc();
    $jun_waste = isset($row['jun_waste']) ? $row['jun_waste'] : 0;
}
$result_jun_waste->close();

// Query for July waste
$sql_jul_waste = "SELECT jul_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_jul_waste = $conn->query($sql_jul_waste);
$jul_waste = 0;
if ($result_jul_waste && $result_jul_waste->num_rows > 0) {
    $row = $result_jul_waste->fetch_assoc();
    $jul_waste = isset($row['jul_waste']) ? $row['jul_waste'] : 0;
}
$result_jul_waste->close();

// Query for August waste
$sql_aug_waste = "SELECT aug_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_aug_waste = $conn->query($sql_aug_waste);
$aug_waste = 0;
if ($result_aug_waste && $result_aug_waste->num_rows > 0) {
    $row = $result_aug_waste->fetch_assoc();
    $aug_waste = isset($row['aug_waste']) ? $row['aug_waste'] : 0;
}
$result_aug_waste->close();

// Query for September waste
$sql_sep_waste = "SELECT sep_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_sep_waste = $conn->query($sql_sep_waste);
$sep_waste = 0;
if ($result_sep_waste && $result_sep_waste->num_rows > 0) {
    $row = $result_sep_waste->fetch_assoc();
    $sep_waste = isset($row['sep_waste']) ? $row['sep_waste'] : 0;
}
$result_sep_waste->close();

// Query for October waste
$sql_oct_waste = "SELECT oct_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_oct_waste = $conn->query($sql_oct_waste);
$oct_waste = 0;
if ($result_oct_waste && $result_oct_waste->num_rows > 0) {
    $row = $result_oct_waste->fetch_assoc();
    $oct_waste = isset($row['oct_waste']) ? $row['oct_waste'] : 0;
}
$result_oct_waste->close();

// Query for November waste
$sql_nov_waste = "SELECT nov_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_nov_waste = $conn->query($sql_nov_waste);
$nov_waste = 0;
if ($result_nov_waste && $result_nov_waste->num_rows > 0) {
    $row = $result_nov_waste->fetch_assoc();
    $nov_waste = isset($row['nov_waste']) ? $row['nov_waste'] : 0;
}
$result_nov_waste->close();

// Query for December waste
$sql_dec_waste = "SELECT dec_waste FROM tb_total_campus_food_waste WHERE created_year = 2024";
$result_dec_waste = $conn->query($sql_dec_waste);
$dec_waste = 0;
if ($result_dec_waste && $result_dec_waste->num_rows > 0) {
    $row = $result_dec_waste->fetch_assoc();
    $dec_waste = isset($row['dec_waste']) ? $row['dec_waste'] : 0;
}
$result_dec_waste->close();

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

// ========================================= 2.3.1 Proportion of students who experience hunger =============================

// Query to count students who did not eat by gender
$sql_did_not_eat_students = "
    SELECT LOWER(p.sex) AS gender, COUNT(*) AS total_students
    FROM tb_stud_personal p
    JOIN tb_stud_medical m ON p.stud_ID = m.stud_ID
    WHERE m.did_not_eat = 'Yes'
    GROUP BY LOWER(p.sex)
";

$result_did_not_eat_students = $conn->query($sql_did_not_eat_students);

// Debugging: Check if query execution was successful
if (!$result_did_not_eat_students) {
    die("Query failed: " . $conn->error);
}

$total_male_did_not_eat = 0;
$total_female_did_not_eat = 0;

if ($result_did_not_eat_students->num_rows > 0) {
    while ($row = $result_did_not_eat_students->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_did_not_eat = $row['total_students'];
        } elseif ($row['gender'] === 'female') {
            $total_female_did_not_eat = $row['total_students'];
        }
    }
}

$result_did_not_eat_students->free();

$total_did_not_eat_students = $total_male_did_not_eat + $total_female_did_not_eat;

// Query to get total student population
$sql_total_students = "SELECT COUNT(*) AS total_students FROM tb_stud_personal";
$result_total_students = $conn->query($sql_total_students);

$total_students = 0;
if ($result_total_students && $result_total_students->num_rows > 0) {
    $row = $result_total_students->fetch_assoc();
    $total_students = $row['total_students'];
}
$result_total_students->free();

// Calculate percentage of students who experienced hunger
$percentage_hunger = ($total_students > 0) ? ($total_did_not_eat_students / $total_students) * 100 : 0;
$percentage_hunger = round($percentage_hunger, 2);


// Query to count students who lost weight by gender
$sql_lost_weight_students = "
    SELECT LOWER(p.sex) AS gender, COUNT(*) AS total_students
    FROM tb_stud_personal p
    JOIN tb_stud_medical m ON p.stud_ID = m.stud_ID
    WHERE m.lose_weight = 'Yes'
    GROUP BY LOWER(p.sex)
";

$result_lost_weight_students = $conn->query($sql_lost_weight_students);

if (!$result_lost_weight_students) {
    die("Query failed: " . $conn->error);
}

$total_male_lost_weight = 0;
$total_female_lost_weight = 0;

if ($result_lost_weight_students->num_rows > 0) {
    while ($row = $result_lost_weight_students->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_lost_weight = $row['total_students'];
        } elseif ($row['gender'] === 'female') {
            $total_female_lost_weight = $row['total_students'];
        }
    }
}

$result_lost_weight_students->free();

$total_lost_weight_students = $total_male_lost_weight + $total_female_lost_weight;

// Query to get total student population
$sql_total_students = "SELECT COUNT(*) AS total_students FROM tb_stud_personal";
$result_total_students = $conn->query($sql_total_students);

$total_students = 0;
if ($result_total_students && $result_total_students->num_rows > 0) {
    $row = $result_total_students->fetch_assoc();
    $total_students = $row['total_students'];
}
$result_total_students->free();

// Calculate percentage of students who lost weight
$percentage_lost_weight = ($total_students > 0) ? ($total_lost_weight_students / $total_students) * 100 : 0;
$percentage_lost_weight = round($percentage_lost_weight, 2);


// Query to count employees who did not eat by gender
$sql_did_not_eat_employees = "
    SELECT LOWER(p.emp_sex) AS gender, COUNT(*) AS total_employees
    FROM tb_emp_personal p
    JOIN tb_emp_medical m ON p.faculty_ID = m.faculty_ID
    WHERE m.emp_did_not_eat = 'Yes'
    GROUP BY LOWER(p.emp_sex)
";

$result_did_not_eat_employees = $conn->query($sql_did_not_eat_employees);

if (!$result_did_not_eat_employees) {
    die("Query failed: " . $conn->error);
}

$total_male_did_not_eat = 0;
$total_female_did_not_eat = 0;

if ($result_did_not_eat_employees->num_rows > 0) {
    while ($row = $result_did_not_eat_employees->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_did_not_eat = $row['total_employees'];
        } elseif ($row['gender'] === 'female') {
            $total_female_did_not_eat = $row['total_employees'];
        }
    }
}

$result_did_not_eat_employees->free();

$total_did_not_eat_employees = $total_male_did_not_eat + $total_female_did_not_eat;

// Query to get total employee population
$sql_total_employees = "SELECT COUNT(*) AS total_employees FROM tb_emp_personal";
$result_total_employees = $conn->query($sql_total_employees);

$total_employees = 0;
if ($result_total_employees && $result_total_employees->num_rows > 0) {
    $row = $result_total_employees->fetch_assoc();
    $total_employees = $row['total_employees'];
}
$result_total_employees->free();

// Calculate percentage of employees who experienced hunger
$percentage_hunger_employees = ($total_employees > 0) ? ($total_did_not_eat_employees / $total_employees) * 100 : 0;
$percentage_hunger_employees = round($percentage_hunger_employees, 2);


// Query to count employees who lost weight by gender
$sql_lose_weight_employees = "
    SELECT LOWER(p.emp_sex) AS gender, COUNT(*) AS total_employees
    FROM tb_emp_personal p
    JOIN tb_emp_medical m ON p.faculty_ID = m.faculty_ID
    WHERE m.emp_lose_weight = 'Yes'
    GROUP BY LOWER(p.emp_sex)
";

$result_lose_weight_employees = $conn->query($sql_lose_weight_employees);

if (!$result_lose_weight_employees) {
    die("Query failed: " . $conn->error);
}

$total_male_lose_weight = 0;
$total_female_lose_weight = 0;

if ($result_lose_weight_employees->num_rows > 0) {
    while ($row = $result_lose_weight_employees->fetch_assoc()) {
        if ($row['gender'] === 'male') {
            $total_male_lose_weight = $row['total_employees'];
        } elseif ($row['gender'] === 'female') {
            $total_female_lose_weight = $row['total_employees'];
        }
    }
}

$result_lose_weight_employees->free();

$total_lose_weight_employees = $total_male_lose_weight + $total_female_lose_weight;

// Query to get total employee population
$sql_total_employees = "SELECT COUNT(*) AS total_employees FROM tb_emp_personal";
$result_total_employees = $conn->query($sql_total_employees);

$total_employees = 0;
if ($result_total_employees && $result_total_employees->num_rows > 0) {
    $row = $result_total_employees->fetch_assoc();
    $total_employees = $row['total_employees'];
}
$result_total_employees->free();

// Calculate percentage of employees who lost weight
$percentage_lose_weight_employees = ($total_employees > 0) ? ($total_lose_weight_employees / $total_employees) * 100 : 0;
$percentage_lose_weight_employees = round($percentage_lose_weight_employees, 2);


?>
