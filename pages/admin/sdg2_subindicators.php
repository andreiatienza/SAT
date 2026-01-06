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
        SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research on hunger' AS indicator_name
        FROM tb_research_content
        WHERE sdg_ID = 2
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Total campus food waste and Food waste per capita' AS indicator_name
        FROM tb_total_campus_food_waste
        WHERE 1=1
        $yearCondition

        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(points + admin_pts), 0), 10) AS points, 'Proportion of students who experience hunger' AS indicator_name
        FROM tb_indicator_points
        WHERE sdg_ID = 2
        AND form_version = '2.3.1'
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Student food insecurity and hunger' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_long_term_programs_student_food_security != 0 
        AND sdg_ID = 2
        $yearCondition
        
        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(points + admin_pts), 0), 10) AS points, 'Proportion of employees who experience hunger' AS indicator_name
        FROM tb_indicator_points
        WHERE sdg_ID = 2
        AND form_version = '2.3.3'
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Students and staff hunger interventions' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_ppas_sustainable_food_choices != 0 AND sdg_ID = 2
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Sustainable, healthy and affordable food choices on campus' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_ppas_sustainable_food_choices != 0 AND sdg_ID = 2
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Access to food security knowledge' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_extension_activities_food_security != 0
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Events for local farmers and food producers' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_events_provided != 0 AND sdg_ID = 2
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Access of local farmers and food producers to University facilities' AS indicator_name
        FROM tb_local_farmers_producers
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Sustainable food purchases' AS indicator_name
        FROM tb_sustainable_food
        WHERE sdg_ID = 2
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
        error_log("SQL Error in sdg2_subindicators.php: " . $conn->error);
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
    error_log("Error in sdg2_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}