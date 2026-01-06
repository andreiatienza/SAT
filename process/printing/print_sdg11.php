<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountCommunities = "SELECT SUM(research_on_sustainable_cities) AS research_on_communities 
                    FROM tb_research_content 
                    WHERE sdg_ID = 11 AND created_year = 2024";

// Execute the count queries
$countResultCommunities = $conn->query($sqlCountCommunities);


// Fetch results for the counts
$total_research_on_communities = 0;

if ($countResultCommunities && $countResultCommunities->num_rows > 0) {
    $countRow = $countResultCommunities->fetch_assoc();
    $total_research_on_communities = $countRow['research_on_communities'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg11_research = "SELECT rc.research_on_sustainable_cities,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 11 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg11_research = [];

// Execute the first query
$sdg11_research_result = $conn->query($sql_sdg11_research);

// Check if there are results
if ($sdg11_research_result && $sdg11_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg11_research_result->fetch_assoc()) {
        // Store research details
        $sdg11_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg11_research_result->close();

//totalpoints

$sql_research_communities_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '11'";

$research_communities_pts_result = $conn->query($sql_research_communities_pts);

$total_research_communities_pts = 0;

if ($research_communities_pts_result && $research_communities_pts_result->num_rows > 0) {
    $row = $research_communities_pts_result->fetch_assoc();
    $total_research_communities_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_communities_pts_result->free();

?>