<?php
require_once '../../process/server/conn.php';

// SQL query to count total research on poverty
$sqlCountInequalities = "SELECT SUM(research_on_reduced_inequalities) AS research_on_inequalities 
                    FROM tb_research_content 
                    WHERE sdg_ID = 10 AND created_year = 2024";

// Execute the count queries
$countResultInequalities = $conn->query($sqlCountInequalities);


// Fetch results for the counts
$total_research_on_inequalities = 0;

if ($countResultInequalities && $countResultInequalities->num_rows > 0) {
    $countRow = $countResultInequalities->fetch_assoc();
    $total_research_on_inequalities = $countRow['research_on_inequalities'] ?? 0;
}


// SQL query to fetch detailed research data
$sql_sdg10_research = "SELECT rc.research_on_reduced_inequalities,
    rc.sdg_ID, rc.created_year, r.title_of_research,
    r.author, r.year_of_publication, r.total_citations
    FROM tb_research_content rc
    JOIN tb_researches r ON rc.content_id = r.content_id
    WHERE rc.sdg_ID = 10 AND rc.created_year = 2024";

// Initialize an array to hold research details
$sdg10_research = [];

// Execute the first query
$sdg10_research_result = $conn->query($sql_sdg10_research);

// Check if there are results
if ($sdg10_research_result && $sdg10_research_result->num_rows > 0) {
    // Loop through the results
    while ($row = $sdg10_research_result->fetch_assoc()) {
        // Store research details
        $sdg10_research[] = [
            'title' => $row['title_of_research'],
            'author' => $row['author'],
            'year' => $row['year_of_publication'],
            'citations' => $row['total_citations'],
        ];
    }
}

// Close the result set
$sdg10_research_result->close();


//totalpoints

$sql_research_inequalities_pts = "SELECT LEAST(SUM(points), 25) AS total_points FROM tb_indicator_points WHERE sdg_ID = '10'";

$research_inequalities_pts_result = $conn->query($sql_research_inequalities_pts);

$total_research_inequalities_pts = 0;

if ($research_inequalities_pts_result && $research_inequalities_pts_result->num_rows > 0) {
    $row = $research_inequalities_pts_result->fetch_assoc();
    $total_research_inequalities_pts = $row['total_points']; // Corrected column name
}

// Free the result set
$research_inequalities_pts_result->free();
?>