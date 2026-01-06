<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountLand = "SELECT SUM(research_on_land_ecosystems) AS research_on_land
                    FROM tb_research_content 
                    WHERE sdg_ID = 15 AND created_year = 2024";

// Execute the count queries
$countResultLand = $conn->query($sqlCountLand);


// Fetch results for the counts
$total_research_on_land = 0;

if ($countResultLand && $countResultLand->num_rows > 0) {
    $countRow = $countResultLand->fetch_assoc();
    $total_research_on_land = $countRow['research_on_land'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg15_research = "SELECT rc.research_on_land_ecosystems,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 15 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg15_research = [];

// Execute the first query
$sdg15_research_result = $conn->query($sql_sdg15_research);

// Check if there are results
if ($sdg15_research_result && $sdg15_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg15_research_result->fetch_assoc()) {
        // Store research details
        $sdg15_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg15_research_result->close();

//totalpoints

$sql_research_land_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '15'";

$research_land_pts_result = $conn->query($sql_research_land_pts);

$total_research_land_pts = 0;

if ($research_land_pts_result && $research_land_pts_result->num_rows > 0) {
    $row = $research_land_pts_result->fetch_assoc();
    $total_research_land_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_land_pts_result->free();

?>