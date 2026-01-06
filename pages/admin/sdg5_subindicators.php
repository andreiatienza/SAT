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

    // SQL query with proper grouping and point limits
    $sql = "SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research on gender equality' AS indicator_name
            FROM tb_research_content
            WHERE sdg_ID = 5
            $yearCondition

            UNION ALL

            SELECT LEAST(COALESCE(SUM(admin_pts), 0), 5) AS points, ' Proportion of First-Generation Female Students' AS indicator_name
            FROM tb_indicator_points
            WHERE sdg_ID = 5
            AND form_version = '5.2.1'
            $yearCondition

            UNION ALL

            SELECT total_points, 'Policy for women applications and entry' AS indicator_name
            FROM tb_accordance_policy_women_entry
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'Women\'s access schemes (Internal/External)' AS indicator_name
            FROM tb_women_access_scheme
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'Women\'s application in underrepresented subjects' AS indicator_name
            FROM tb_women_app_under_subject_pts
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'Proportion of applicants for graduation to total number of graduates' AS indicator_name
            FROM tb_proportion_applicants_grads
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'Policy of non-discrimination against women' AS indicator_name
            FROM tb_policy_non_dis_women
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'GAD Focal Point System' AS indicator_name
            FROM tb_gad_fps
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'Committee on Decorum and Investigation CODI' AS indicator_name
            FROM tb_ppa_contents
            WHERE sdg_ID = 5
            AND total_activities_campus_codi != 0
            $yearCondition

            UNION ALL

            SELECT total_points, 'VAW desk and officer' AS indicator_name
            FROM tb_vawc_desk_officer
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'GAD Accomplishment Report' AS indicator_name
            FROM tb_gad_accomplishment
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'Capacity Development Sessions' AS indicator_name
            FROM tb_capacity_dev_session
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'Library Resources' AS indicator_name
            FROM tb_libray_resources
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT total_points, 'Courses integrated with gender perspective' AS indicator_name
            FROM tb_courses_gender_perspective
            WHERE 1=1
            $yearCondition

            UNION ALL

            SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Extension PPAs integrated with gender perspective' AS indicator_name
            FROM tb_ppa_contents
            WHERE total_extension_ppas_gender_perspective != 0
            AND sdg_ID = 5
            $yearCondition";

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
        error_log("SQL Error in sdg5_subindicators.php: " . $conn->error);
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
    error_log("Error in sdg5_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}