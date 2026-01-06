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
    $sql = "
        SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research on clean water and sanitation' AS indicator_name
        FROM tb_research_content
        WHERE sdg_ID = 6
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 20) AS points, 'Water consumption per capita' AS indicator_name
        FROM tb_water_consumption_capita
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Wastewater treatment' AS indicator_name
        FROM tb_wastewater_treatment
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Preventing water system pollution' AS indicator_name
        FROM tb_prevent_water_pollution
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Free drinking water provided' AS indicator_name
        FROM tb_free_drinking_water
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Water-conscious building standards' AS indicator_name
        FROM tb_ppa_contents
        WHERE sdg_ID = 6
        AND total_building_standards_water_use != 0
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Water-conscious planting' AS indicator_name
        FROM tb_campus_soil_conservation
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 1) AS points, 'Water reuse policy' AS indicator_name
        FROM tb_water_reuse_policy
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 9) AS points, 'Water reuse measurement' AS indicator_name
        FROM tb_treated_wastewater
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Water management educational opportunities' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_water_management_education != 0
        AND sdg_ID = 6
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Promoting conscious water usage' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_ppas_promote_conscious_water_usage != 0
        AND sdg_ID = 6
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Off-campus water conservation support' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_off_campus_water_conservation != 0
        AND sdg_ID = 6
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Sustainable water extraction on campus' AS indicator_name
        FROM tb_water_extract
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Cooperation on water security' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_programs_partnership_water_security != 0
        AND sdg_ID = 6
        $yearCondition
    ";

    // Execute the query
    $result = $conn->query($sql);

    // Prepare an array to store the results
    $sdgData = [];
    $campusCount = 11; // Used only for averaging, assuming 11 campuses, change if necessary.

    // Check if query returned results
    if ($result) {
        // Collecting the data from each campus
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
        error_log("SQL Error in sdg6_subindicators.php: " . $conn->error);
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
    error_log("Error in sdg6_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}