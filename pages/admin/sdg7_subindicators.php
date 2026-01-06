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
        SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research on clean energy' AS indicator_name
        FROM tb_research_content
        WHERE sdg_ID = 7
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Energy-efficient renovation and building' AS indicator_name
        FROM tb_emp_renovation
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Upgrade buildings to higher energy efficiency' AS indicator_name
        FROM tb_efficiency_upgrade
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Carbon reduction and emission process' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_ppas_reduce_co2_emissions != 0
        AND sdg_ID = 7
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Plan to reduce energy consumption' AS indicator_name
        FROM tb_plan_reduce_energy
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Energy wasted identification' AS indicator_name
        FROM tb_energy_waste_indetification
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 4) AS points, 'Divestment Policy' AS indicator_name
        FROM tb_divestment
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Local community outreach for energy efficiency' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_ppas_energy_efficiency_clean_energy != 0
        AND sdg_ID = 7
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, '100% renewable energy pledge' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_off_campus_water_conservation != 0
        AND sdg_ID = 7
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Energy efficiency services for industry' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_energy_efficiency_services_industry != 0
        AND sdg_ID = 7
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Policy development for clean energy technology' AS indicator_name
        FROM tb_clean_energy_tech
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Assistance to low-carbon innovation' AS indicator_name
        FROM tb_lowcarb_innovation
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
        error_log("SQL Error in sdg7_subindicators.php: " . $conn->error);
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
    error_log("Error in sdg7_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}