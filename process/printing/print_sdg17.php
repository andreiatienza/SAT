<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountGoals = "SELECT SUM(research_on_partnership_for_goals) AS research_on_goals
                    FROM tb_research_content 
                    WHERE sdg_ID = 17 AND created_year = 2024";

$sqlCountCoAuthorGoals = "SELECT SUM(research_coauthored_with_lmic) AS research_coauthored_with_goals 
                           FROM tb_research_content 
                           WHERE sdg_ID = 17 AND created_year = 2024"; 
                           
                           
// Execute the count queries
$countResultGoals = $conn->query($sqlCountGoals);
$countResultCoAuthorGoals = $conn->query($sqlCountCoAuthorGoals);

// Fetch results for the counts
$total_research_on_goals = 0;
$total_research_coauthored_with_goals = 0;

if ($countResultGoals && $countResultGoals->num_rows > 0) {
    $countRow = $countResultGoals->fetch_assoc();
    $total_research_on_goals = $countRow['research_on_goals'] ?? 0;
}


if ($countResultCoAuthorGoals && $countResultCoAuthorGoals->num_rows > 0) {
    $countRow = $countResultCoAuthorGoals->fetch_assoc();
    $total_research_coauthored_with_goals = $countRow['research_coauthored_with_goals'] ?? 0;
}

// SQL query to fetch detailed research data
$sql_sdg17_research = "SELECT rc.research_on_partnership_for_goals, rc.research_coauthored_with_lmic,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 17 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg17_research = [];

// Execute the first query
$sdg17_research_result = $conn->query($sql_sdg17_research);

// Check if there are results
if ($sdg17_research_result && $sdg17_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg17_research_result->fetch_assoc()) {
        // Store research details
        $sdg17_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg17_research_result->close();


$sql_research_goals_pts = "SELECT points FROM tb_indicator_points WHERE sdg_ID = '17'";

$research_goals_pts_result = $conn->query($sql_research_goals_pts);

$total_research_goals_pts = 0;

if ($research_goals_pts_result && $research_goals_pts_result->num_rows > 0) {
    $row = $research_goals_pts_result->fetch_assoc();
    $total_research_goals_pts = $row['points']; // Corrected column name
}

// Free the result set
$research_goals_pts_result->free();

//totalpoints

$sql_research_goals_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '17'";

$research_goalss_pts_result = $conn->query($sql_research_goals_pts);

$total_research_goals_pts = 0;

if ($research_goalss_pts_result && $research_goalss_pts_result->num_rows > 0) {
    $row = $research_goalss_pts_result->fetch_assoc();
    $total_research_goals_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_goalss_pts_result->free();

?>