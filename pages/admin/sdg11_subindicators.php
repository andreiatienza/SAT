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

    // SQL query with year filter
    $sql = "SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research on sustainable cities and communities' AS indicator_name
            FROM tb_research_content
            WHERE sdg_ID = 11
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Public access to libraries' AS indicator_name
            FROM tb_public_lib
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Public access to museums' AS indicator_name
            FROM tb_access_museum
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Public access to green spaces' AS indicator_name
            FROM tb_museum_data
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 8) AS points, 'Arts and heritage contribution' AS indicator_name
            FROM (
                SELECT total_points
                FROM tb_arts_heritage_con
                WHERE 1=1
                $yearCondition
                
                UNION ALL
                
                SELECT total_points
                FROM tb_donated_paint_sculp
                WHERE 1=1
                $yearCondition
            ) AS combined_points
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Record and preserve cultural heritage' AS indicator_name
            FROM tb_rec_cultural_heritage
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Other campus'' support for arts and heritage' AS indicator_name
            FROM tb_ppa_contents
            WHERE total_support_arts_heritage != 0
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Arts and heritage expenditure' AS indicator_name
            FROM tb_budget_expenditure
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Promote sustainable commuting' AS indicator_name
            FROM tb_ppa_contents
            WHERE total_ppas_promote_sustainable_commuting != 0
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Allow remote working' AS indicator_name
            FROM tb_ppa_contents
            WHERE total_ppas_allow_remote_working != 0
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Proportion of employees that practice remote working' AS indicator_name
            FROM tb_employee_work_arrangements
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Affordable housing for employees' AS indicator_name
            FROM tb_housing
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Affordable housing for students' AS indicator_name
            FROM tb_stud_housing
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Pedestrian priority on campus' AS indicator_name
            FROM tb_pedestrian_priority
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Local authority collaboration regarding planning and development' AS indicator_name
            FROM tb_authority_collab
            WHERE 1=1
            $yearCondition
        
            UNION ALL
        
            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Planning development-new build standards' AS indicator_name
            FROM tb_new_standards
            WHERE 1=1
            $yearCondition";
    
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
    error_log("SQL Error in sdg11_subindicators.php: " . $conn->error);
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
    error_log("Error in sdg11_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}