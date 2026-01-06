<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountJustice = "SELECT SUM(research_on_peace_justice) AS research_on_justice
                    FROM tb_research_content 
                    WHERE sdg_ID = 16 AND created_year = 2024";

// Execute the count queries
$countResultJustice = $conn->query($sqlCountJustice);


// Fetch results for the counts
$total_research_on_justice = 0;

if ($countResultJustice && $countResultJustice->num_rows > 0) {
    $countRow = $countResultJustice->fetch_assoc();
    $total_research_on_justice = $countRow['research_on_justice'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg16_research = "SELECT rc.research_on_peace_justice,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 16 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg16_research = [];

// Execute the first query
$sdg16_research_result = $conn->query($sql_sdg16_research);

// Check if there are results
if ($sdg16_research_result && $sdg16_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg16_research_result->fetch_assoc()) {
        // Store research details
        $sdg16_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg16_research_result->close();


//totalpoints

$sql_research_justice_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '16'";

$research_justice_pts_result = $conn->query($sql_research_justice_pts);

$total_research_justice_pts = 0;

if ($research_justice_pts_result && $research_justice_pts_result->num_rows > 0) {
    $row = $research_justice_pts_result->fetch_assoc();
    $total_research_justice_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_justice_pts_result->free();
?>