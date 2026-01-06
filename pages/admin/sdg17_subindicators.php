<?php
session_start(); // Enable session usage

// Enable error reporting and logging (optional but recommended)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Include the database connection and shared functions
require '../../process/server/conn.php';
require '../../process/fetch/sdg_shared_functions.php';

try {
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Ensure campus is set in session
    $campus = isset($_SESSION['campus']) ? $_SESSION['campus'] : null;
    if (!$campus) {
        throw new Exception("Campus session not set.");
    }

    // Get available years
    $yearData = getAvailableYears($conn);
    $years = $yearData['years'];
    $latestYear = $yearData['latestYear'];

    // Get year parameter or use latest year
    $selectedYear = isset($_GET['year']) ? $_GET['year'] : $latestYear;

    // Ensure selected year is valid
    if (!in_array($selectedYear, $years)) {
        $selectedYear = $latestYear;
    }

    $selectedCampus = $campus;
    $applyCampusFilter = true;

    // Logic for CSD campus to show "ALL" campuses
    if ($campus === 'CSD') {
        if (isset($_GET['campus']) && $_GET['campus'] === 'CSD') {
            $applyCampusFilter = false; // Show data from all campuses
        } else if (isset($_GET['campus'])) {
            $selectedCampus = $_GET['campus'];
        }
    }

    // SQL conditions based on filter
    $campusCondition = $applyCampusFilter ? "AND campus = '$selectedCampus'" : "";
    $yearCondition = "AND created_year = '$selectedYear' $campusCondition";

    // Define the SQL query
    $sql = "
        SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research into partnership for the goals' AS indicator_name
        FROM tb_research_content
        WHERE sdg_ID = 17 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Relationships with regional NGOs and government for SDG policy' AS indicator_name
        FROM tb_involvement
        WHERE 1=1 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Cross sectoral dialogue about SDGs' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_cross_sectoral_sdg_dialogue != 0 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'International collaboration data gathering for SDG' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_international_collaboration_sdg_data != 0 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Collaboration for SDG best practice' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_inter_collab_best_prac != 0 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Collaboration with NGOs for SDGs' AS indicator_name
        FROM tb_collaboration
        WHERE 1=1 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Publication of SDG reports - per SDG' AS indicator_name
        FROM tb_sdg_reports
        WHERE 1=1 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Education for SDGs commitment to meaningful education' AS indicator_name
        FROM tb_education_pledges
        WHERE 1=1 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Education for SDGs: specific courses on sustainability' AS indicator_name
        FROM tb_specific_course
        WHERE 1=1 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Education for SDGs in the wider community' AS indicator_name
        FROM tb_ppa_wider_community
        WHERE 1=1 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Number of local partnerships' AS indicator_name
        FROM tb_local_partner
        WHERE 1=1 
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Number of international partnerships' AS indicator_name
        FROM tb_inter_partner
        WHERE 1=1 
        $yearCondition
    ";

    // Execute the query
    $result = $conn->query($sql);

    // Prepare an array to store the results
    $sdgData = [];
    $campusCount = 11; // Used only for averaging, assuming 11 campuses, change if necessary.

    // Check if query returned results
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $totalPoints = (float) $row['points'];

            // If CSD selects "ALL" campuses, sum the points from all campuses
            if ($campus === 'CSD' && !$applyCampusFilter) {
                // Do not average yet, collect the sum of points across campuses
                $sdgData[] = [
                    "indicator_name" => $row['indicator_name'],
                    "points" => $totalPoints
                ];
            } else {
                // For other campuses or specific campus data, just return the points
                $sdgData[] = [
                    "indicator_name" => $row['indicator_name'],
                    "points" => $totalPoints
                ];
            }
        }

        // If CSD selected "ALL", now average the points from all campuses for each subindicator
        if ($campus === 'CSD' && !$applyCampusFilter) {
            foreach ($sdgData as &$data) {
                // Average the points by dividing by the number of campuses (e.g., 11)
                $data['points'] = round($data['points'] / $campusCount, 2);
            }
        }

    } else {
        error_log("SQL Error in sdg17_subindicators.php: " . $conn->error);
        throw new Exception("Database query error");
    }

    // Close the database connection
    $conn->close();

    // Output JSON response with data, years, and selected year
    header('Content-Type: application/json');
    echo json_encode([
        'sdgData' => $sdgData,
        'years' => $years,
        'selectedYear' => $selectedYear,
        'selectedCampus' => $applyCampusFilter ? $selectedCampus : 'ALL'
    ]);

} catch (Exception $e) {
    error_log("Error in sdg17_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}