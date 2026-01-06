<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountProduction = "SELECT SUM(research_on_responsible_consumption) AS research_on_production
                    FROM tb_research_content 
                    WHERE sdg_ID = 12 AND created_year = 2024";

// Execute the count queries
$countResultProduction = $conn->query($sqlCountProduction);


// Fetch results for the counts
$total_research_on_production = 0;

if ($countResultProduction && $countResultProduction->num_rows > 0) {
    $countRow = $countResultProduction->fetch_assoc();
    $total_research_on_production = $countRow['research_on_production'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg12_research = "SELECT rc.research_on_responsible_consumption,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 12 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg12_research = [];

// Execute the first query
$sdg12_research_result = $conn->query($sql_sdg12_research);

// Check if there are results
if ($sdg12_research_result && $sdg12_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg12_research_result->fetch_assoc()) {
        // Store research details
        $sdg12_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg12_research_result->close();

//totalpoints

$sql_research_production_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '12'";

$research_production_pts_result = $conn->query($sql_research_production_pts);

$total_research_production_pts = 0;

if ($research_production_pts_result && $research_production_pts_result->num_rows > 0) {
    $row = $research_production_pts_result->fetch_assoc();
    $total_research_production_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_production_pts_result->free();



?>