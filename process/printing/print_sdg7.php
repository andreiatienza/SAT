<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountEnergy = "SELECT SUM(research_on_clean_energy) AS research_on_energy 
                    FROM tb_research_content 
                    WHERE sdg_ID = 7 AND created_year = 2024";

// Execute the count queries
$countResultEnergy = $conn->query($sqlCountEnergy);


// Fetch results for the counts
$total_research_on_energy = 0;

if ($countResultEnergy && $countResultEnergy->num_rows > 0) {
    $countRow = $countResultEnergy->fetch_assoc();
    $total_research_on_energy = $countRow['research_on_energy'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg7_research = "SELECT rc.research_on_clean_energy,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 7 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg7_research = [];

// Execute the first query
$sdg7_research_result = $conn->query($sql_sdg7_research);

// Check if there are results
if ($sdg7_research_result && $sdg7_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg7_research_result->fetch_assoc()) {
        // Store research details
        $sdg7_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg7_research_result->close();


//totalpoints

$sql_research_energy_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '7'";

$research_energy_pts_result = $conn->query($sql_research_energy_pts);

$total_research_energy_pts = 0;

if ($research_energy_pts_result && $research_energy_pts_result->num_rows > 0) {
    $row = $research_energy_pts_result->fetch_assoc();
    $total_research_energy_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_energy_pts_result->free();

// ======================================== 7.2.1 Energy-efficient renovation and building ============================

// SQL query to sum the total renovation support
$sql_sdg7_renovation = "SELECT SUM(total_renovation) AS sdg7_renovation 
                        FROM tb_emp_renovation 
                        WHERE sdg_ID = 7 AND created_year = 2024";

// Execute the query
$sdg7_renovation_result = $conn->query($sql_sdg7_renovation);

// Fetch results
$sdg7_renovation = 0;

if ($sdg7_renovation_result && $sdg7_renovation_result->num_rows > 0) {
    $countRow = $sdg7_renovation_result->fetch_assoc();
    $sdg7_renovation = $countRow['sdg7_renovation'] ?? 0;
}


// SQL query to sum Energy-efficient renovation and building
$sql_sdg7_ppa1 = "SELECT SUM(total_ppa) AS sdg7_ppa1 
                    FROM tb_emp_renovation 
                    WHERE sdg_ID = 7 AND created_year = 2024";

// Execute the query
$sdg7_ppa1_result = $conn->query($sql_sdg7_ppa1);

// Fetch results
$sdg7_ppa1 = 0;

if ($sdg7_ppa1_result && $sdg7_ppa1_result->num_rows > 0) {
    $countRow = $sdg7_ppa1_result->fetch_assoc();
    $sdg7_ppa1 = $countRow['sdg7_ppa1'] ?? 0;
}

// ======================================== 7.2.3 Carbon reduction and emission process ============================

// SQL query to sum total_ppas_reduce_co2_emissions
$sql_sdg7_ppa3 = "SELECT SUM(total_ppas_reduce_co2_emissions) AS sdg7_ppa3 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 7 AND created_year = 2024";

// Execute the query
$sdg7_ppa3_result = $conn->query($sql_sdg7_ppa3);

// Fetch results
$sdg7_ppa3 = 0;

if ($sdg7_ppa3_result && $sdg7_ppa3_result->num_rows > 0) {
    $countRow = $sdg7_ppa3_result->fetch_assoc();
    $sdg7_ppa3 = $countRow['sdg7_ppa3'] ?? 0;
}


// ======================================== 7.2.4 Plan to reduce energy consumption ============================

// Query for last year consumption
$sql_last = "SELECT last_year_consumption FROM tb_plan_reduce_energy WHERE created_year = 2024";
$result_last = $conn->query($sql_last);
$last_year_consumption = ($result_last && $result_last->num_rows > 0) ? $result_last->fetch_assoc()['last_year_consumption'] : 0;
$result_last->free();

// Query for current year consumption
$sql_current = "SELECT current_year_consumption FROM tb_plan_reduce_energy WHERE created_year = 2024";
$result_current = $conn->query($sql_current);
$current_year_consumption = ($result_current && $result_current->num_rows > 0) ? $result_current->fetch_assoc()['current_year_consumption'] : 0;
$result_current->free();

// Query for percentage change
$sql_percentage = "SELECT percentage_change FROM tb_plan_reduce_energy WHERE created_year = 2024";
$result_percentage = $conn->query($sql_percentage);
$percentage_change = ($result_percentage && $result_percentage->num_rows > 0) ? $result_percentage->fetch_assoc()['percentage_change'] : 0;
$result_percentage->free();

// Query for target reduction
$sql_target = "SELECT target_reduction FROM tb_plan_reduce_energy WHERE created_year = 2024";
$result_target = $conn->query($sql_target);
$target_reduction = ($result_target && $result_target->num_rows > 0) ? $result_target->fetch_assoc()['target_reduction'] : 0;
$result_target->free();

// ======================================== 7.2.5 Energy wasted identification ============================
// SQL query to fetch energy_audit from tb_energy_waste_identification
$sql_energy_audit = "SELECT energy_audit FROM tb_energy_waste_indetification WHERE created_year = 2024";

// Execute the query
$energy_audit_result = $conn->query($sql_energy_audit);

// Fetch results
$energy_audit = "";

if ($energy_audit_result && $energy_audit_result->num_rows > 0) {
    $countRow = $energy_audit_result->fetch_assoc();
    $energy_audit = $countRow['energy_audit'] ?? "";
}

// ======================================== 7.4.1 Local community outreach for energy efficiency ============================


// SQL query to sum total_ppas_energy_efficiency_clean_energy
$sql_sdg7_ppa5 = "SELECT SUM(total_ppas_energy_efficiency_clean_energy) AS sdg7_ppa5 
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 7 AND created_year = 2024";

// Execute the query
$sdg7_ppa5_result = $conn->query($sql_sdg7_ppa5);

// Fetch results
$sdg7_ppa5 = 0;

if ($sdg7_ppa5_result && $sdg7_ppa5_result->num_rows > 0) {
    $countRow = $sdg7_ppa5_result->fetch_assoc();
    $sdg7_ppa5 = $countRow['sdg7_ppa5'] ?? 0;
}

// ======================================== 7.4.3 Energy efficiency services for industry============================

// SQL query to sum total_energy_efficiency_services_industry
$sql_sdg7_ppa7 = "SELECT SUM(total_energy_efficiency_services_industry) AS sdg7_ppa7
                    FROM tb_ppa_contents 
                    WHERE sdg_ID = 7 AND created_year = 2024";

// Execute the query
$sdg7_ppa7_result = $conn->query($sql_sdg7_ppa7);

// Fetch results
$sdg7_ppa7 = 0;

if ($sdg7_ppa7_result && $sdg7_ppa7_result->num_rows > 0) {
    $countRow = $sdg7_ppa7_result->fetch_assoc();
    $sdg7_ppa7 = $countRow['sdg7_ppa7'] ?? 0;
}

// ======================================== 7.4.4 Policy development for clean energy technology============================

// SQL query to sum total_assistance_prov
$sql_sdg7_ppa8 = "SELECT SUM(total_assistance_prov) AS sdg7_ppa8
                    FROM tb_clean_energy_tech 
                    WHERE sdg_ID = 7 AND created_year = 2024";

// Execute the query
$sdg7_ppa8_result = $conn->query($sql_sdg7_ppa8);

// Fetch results
$sdg7_ppa8 = 0;

if ($sdg7_ppa8_result && $sdg7_ppa8_result->num_rows > 0) {
    $countRow = $sdg7_ppa8_result->fetch_assoc();
    $sdg7_ppa8 = $countRow['sdg7_ppa8'] ?? 0;
}

?>
