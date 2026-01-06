<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountIndustry = "SELECT SUM(research_on_industry_innovation) AS research_on_industry 
                    FROM tb_research_content 
                    WHERE sdg_ID = 9 AND created_year = 2024";

// Execute the count queries
$countResultIndustry = $conn->query($sqlCountIndustry);


// Fetch results for the counts
$total_research_on_industry = 0;

if ($countResultIndustry && $countResultIndustry->num_rows > 0) {
    $countRow = $countResultIndustry->fetch_assoc();
    $total_research_on_industry = $countRow['research_on_industry'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg9_research = "SELECT rc.research_on_industry_innovation,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations, r.total_patents_citing
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 9 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg9_research = [];

// Execute the first query
$sdg9_research_result = $conn->query($sql_sdg9_research);

// Check if there are results
if ($sdg9_research_result && $sdg9_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg9_research_result->fetch_assoc()) {
        // Store research details
        $sdg9_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
            'patents' => $row['total_patents_citing']
        ];
    }
}

// Close the result set
$sdg9_research_result->close();


//totalpoints

$sql_research_innovation_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '9'";

$research_innovation_pts_result = $conn->query($sql_research_innovation_pts);

$total_research_innovation_pts = 0;

if ($research_innovation_pts_result && $research_innovation_pts_result->num_rows > 0) {
    $row = $research_innovation_pts_result->fetch_assoc();
    $total_research_innovation_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_innovation_pts_result->free();

?>