<?php
session_start(); // Enable session usage

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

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
    $yearConditionSIS = $selectedYear;

    // SQL query
    $sql = "
        SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research on health and wellbeing' AS indicator_name
        FROM tb_research_content
        WHERE sdg_ID = 3
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 15) AS points, 'Current collaborations with health institutions' AS indicator_name
        FROM tb_current_collaborations
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Health outreach programmes (extension project/activity)' AS indicator_name
        FROM tb_ppa_contents
        WHERE sdg_ID = 3
        AND total_health_outreach_programs != 0
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Shared sport facilities' AS indicator_name
        FROM tb_shared_sport_facility
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Sexual and reproductive health care services for students' AS indicator_name
        FROM tb_ppa_contents
        WHERE sdg_ID = 3
        AND total_sexual_repro_stud != 0
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Sexual and reproductive health care services for employees' AS indicator_name
        FROM tb_ppa_contents
        WHERE sdg_ID = 3
        AND total_sexual_repro_emp != 0
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Mental health support for students and employees' AS indicator_name
        FROM tb_ppa_contents
        WHERE sdg_ID = 3
        AND total_mental_health_support != 0
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Smoke/vape-free policy' AS indicator_name
        FROM tb_ppa_contents
        WHERE sdg_ID = 3
        AND total_number_policy != 0
        $yearCondition
    ";

    // Execute the query
    $result = $conn->query($sql);
    $sdgData = [];
    $campusCount = 11; // Used only for averaging, assuming 11 campuses, change if necessary.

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
        error_log("SQL Error in sdg3_subindicators.php: " . $conn->error);
        throw new Exception("Database query error");
    }

    $conn->close();

    header('Content-Type: application/json');
    echo json_encode([
        'sdgData' => $sdgData,
        'years' => $years,
        'selectedYear' => $selectedYear,
        'selectedCampus' => $applyCampusFilter ? $selectedCampus : 'ALL'
    ]);

} catch (Exception $e) {
    error_log("Error in sdg3_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}