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
        SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research on responsible consumption and production' AS indicator_name
        FROM tb_research_content
        WHERE sdg_ID = 12
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Ethical sourcing policy' AS indicator_name
        FROM tb_ethical_source
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Policy waste disposal -hazardous materials' AS indicator_name
        FROM tb_hazardous_policy
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Policy waste disposal -landfill policy' AS indicator_name
        FROM tb_landfill_policy
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Policy for minimization of plastic use' AS indicator_name
        FROM tb_min_plastics
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Policy for minimization of disposable items' AS indicator_name
        FROM tb_rec_cultural_heritage
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Disposable policy: extensions to services' AS indicator_name
        FROM tb_service_policies
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Minimization policies extended to suppliers' AS indicator_name
        FROM tb_supplier_policies
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 15) AS points, 'Waste tracking' AS indicator_name
        FROM tb_campus_waste_management
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Publication of a campus sustainability report' AS indicator_name
        FROM tb_sus_report_evidence
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Responsible consumption and production in the community' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_extension_ppas_responsible_consumption != 0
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
        error_log("SQL Error in sdg12_subindicators.php: " . $conn->error);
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
    error_log("Error in sdg12_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}