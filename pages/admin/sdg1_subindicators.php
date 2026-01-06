<?php
session_start();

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

    $campus = isset($_SESSION['campus']) ? $_SESSION['campus'] : null;
    if (!$campus) {
        throw new Exception("Campus session not set.");
    }

    $yearData = getAvailableYears($conn);
    $years = $yearData['years'];
    $latestYear = $yearData['latestYear'];

    $selectedYear = isset($_GET['year']) ? $_GET['year'] : $latestYear;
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

    $sql = "
        SELECT LEAST(COALESCE(SUM(total_points), 0), 25) AS points, 'Research on Poverty' AS indicator_name
        FROM tb_research_content
        WHERE sdg_ID = 1 
        $yearCondition

        UNION ALL
        
        SELECT LEAST(COALESCE(SUM(points + admin_pts), 0), 10) AS points, 'Tuition Assistance' AS indicator_name
        FROM tb_indicator_points
        WHERE sdg_ID = 1
        AND indicator_id = 11
        $yearCondition
    
        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Vouchers for study related expenses' AS indicator_name
        FROM tb_vouchers_study_expenses
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Admission target of low-income students' AS indicator_name
        FROM tb_admit_low_studs
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Graduation/completion targets of low-income students' AS indicator_name
        FROM tb_admission_target_stud
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Low-income student support' AS indicator_name
        FROM tb_low_income_student_support_pts
        WHERE 1=1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(admin_pts), 0), 5) AS points, 'Student Employment' AS indicator_name
        FROM tb_indicator_points
        WHERE sdg_ID = 1
        AND form_version = '1.3.4'
        $yearCondition
        
        UNION ALL

        SELECT LEAST(COALESCE(SUM(admin_pts), 0), 5) AS points, 'Student support from low-income countries' AS indicator_name
        FROM tb_indicator_points
        WHERE sdg_ID = 1
        AND form_version = '1.3.5'
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Local Start-Up Assistance' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_assistance_startup != 0 
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 5) AS points, 'Local Start-up Financial Assistance' AS indicator_name
        FROM tb_local_startup_financial
        WHERE sdg_ID = 1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Programmes for services access (extension services)' AS indicator_name
        FROM tb_ppa_contents
        WHERE total_ppas_community_access != 0 AND sdg_ID = 1
        $yearCondition

        UNION ALL

        SELECT LEAST(COALESCE(SUM(total_points), 0), 10) AS points, 'Participation in policy addressing poverty' AS indicator_name
        FROM tb_participation_policy
        WHERE sdg_ID = 1
        $yearCondition
    ";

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
        error_log("SQL Error in sdg1_subindicators.php: " . $conn->error);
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
    error_log("Error in sdg1_subindicators.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}