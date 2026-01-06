<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountBelowWater = "SELECT SUM(research_on_life_below_water) AS research_on_belowwater
                    FROM tb_research_content 
                    WHERE sdg_ID = 14 AND created_year = 2024";

// Execute the count queries
$countResultBelowWater = $conn->query($sqlCountBelowWater);


// Fetch results for the counts
$total_research_on_belowwater = 0;

if ($countResultBelowWater && $countResultBelowWater->num_rows > 0) {
    $countRow = $countResultBelowWater->fetch_assoc();
    $total_research_on_belowwater = $countRow['research_on_belowwater'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg14_research = "SELECT rc.research_on_life_below_water,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 14 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg14_research = [];

// Execute the first query
$sdg14_research_result = $conn->query($sql_sdg14_research);

// Check if there are results
if ($sdg14_research_result && $sdg14_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg14_research_result->fetch_assoc()) {
        // Store research details
        $sdg14_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg14_research_result->close();

//totalpoints

$sql_research_belowwater_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '14'";

$research_belowwater_pts_result = $conn->query($sql_research_belowwater_pts);

$total_research_belowwater_pts = 0;

if ($research_belowwater_pts_result && $research_belowwater_pts_result->num_rows > 0) {
    $row = $research_belowwater_pts_result->fetch_assoc();
    $total_research_belowwater_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_belowwater_pts_result->free();

?>