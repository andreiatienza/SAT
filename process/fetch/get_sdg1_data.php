<?php
session_start(); // Enable session

error_reporting(E_ALL);
ini_set('display_errors', 1);

require '../server/conn.php';
require '../fetch/sdg_shared_functions.php';

try {
    // Validate DB connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Retrieve campus from session and filter
    $sessionCampus = isset($_SESSION['campus']) ? $_SESSION['campus'] : null;
    $selectedCampus = isset($_GET['campus']) ? $_GET['campus'] : $sessionCampus;

    if (!$selectedCampus) {
        throw new Exception("Campus not selected.");
    }

    // Get available years using the shared function
    $yearData = getAvailableYears($conn);
    $years = $yearData['years'];
    $latestYear = $yearData['latestYear'];

    // Determine selected year
    $selectedYear = isset($_GET['year']) ? $_GET['year'] : $latestYear;
    if (!in_array($selectedYear, $years)) {
        $selectedYear = $latestYear;
    }

    // Group map for combined campus selections
    $groupMap = [
        'ALANGILAN_CAMPUSES' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
        'PABLO_BORBON_CAMPUSES' => ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'],
    ];

    $data = [];

    // Only proceed if we have a valid year
    if (!empty($selectedYear)) {
        // SDG 1 indicators for campus
        if ($selectedCampus === 'CSD' || $selectedCampus === 'All Campus') {
            // For CSD or All Campus, first sum by campus then average
            $sql = "WITH CampusIndicatorSums AS (
                SELECT 
                    i.indicator_ID,
                    i.indicator_name,
                    ip.campus,
                    SUM(CASE WHEN ip.points IS NOT NULL THEN ip.points ELSE 0 END) + 
                    SUM(CASE WHEN ip.admin_pts IS NOT NULL THEN ip.admin_pts ELSE 0 END) as campus_indicator_sum
                FROM tb_indicators i 
                LEFT JOIN tb_indicator_points ip ON i.indicator_ID = ip.indicator_id 
                    AND ip.sdg_ID = 1 
                    AND ip.created_year = ?
                WHERE i.sdg_ID = 1
                GROUP BY i.indicator_ID, i.indicator_name, ip.campus
            )
            SELECT 
                indicator_name,
                ROUND(SUM(campus_indicator_sum) / 11, 2) as points
            FROM CampusIndicatorSums
            GROUP BY indicator_ID, indicator_name
            ORDER BY indicator_ID";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $selectedYear);
        } else if (array_key_exists($selectedCampus, $groupMap)) {
            // Combined group: sum across campuses in the group
            $campuses = $groupMap[$selectedCampus];
            $placeholders = implode(',', array_fill(0, count($campuses), '?'));
            $types = 's' . str_repeat('s', count($campuses));
            $params = array_merge([$selectedYear], $campuses);

            $sql = "SELECT SUM(COALESCE(ip.points, 0) + COALESCE(ip.admin_pts, 0)) as points, i.indicator_name 
                    FROM tb_indicator_points ip
                    JOIN tb_indicators i ON ip.indicator_id = i.indicator_ID
                    WHERE ip.sdg_ID = 1 AND ip.created_year = ? AND ip.campus IN ($placeholders)
                    GROUP BY ip.indicator_id, i.indicator_name
                    ORDER BY i.indicator_ID";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
        } else {
            // For specific campus
            $sql = "SELECT SUM(COALESCE(ip.points, 0) + COALESCE(ip.admin_pts, 0)) as points, i.indicator_name 
                    FROM tb_indicator_points ip
                    JOIN tb_indicators i ON ip.indicator_id = i.indicator_ID
                    WHERE ip.sdg_ID = 1 AND ip.created_year = ? AND ip.campus = ?
                    GROUP BY ip.indicator_id, i.indicator_name
                    ORDER BY i.indicator_ID";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $selectedYear, $selectedCampus);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    "indicator_name" => $row['indicator_name'],
                    "points" => (float) $row['points']
                ];
            }
        }
    }

    // Total points for SDG 1 and campus
    if ($selectedCampus === 'CSD' || $selectedCampus === 'All Campus') {
        // For CSD or All Campus, first sum all indicators by campus, then average those sums
        $totalPointsSql = "WITH CampusTotals AS (
            SELECT 
                campus,
                SUM(CASE WHEN points IS NOT NULL THEN points ELSE 0 END) + 
                SUM(CASE WHEN admin_pts IS NOT NULL THEN admin_pts ELSE 0 END) as campus_total
            FROM tb_indicator_points
            WHERE sdg_ID = 1 AND created_year = ?
            GROUP BY campus
        )
        SELECT ROUND(SUM(campus_total) / 11, 2) as total_points
        FROM CampusTotals";
        $totalPointsStmt = $conn->prepare($totalPointsSql);
        $totalPointsStmt->bind_param("s", $selectedYear);
    } else if (array_key_exists($selectedCampus, $groupMap)) {
        // Combined group: sum across campuses in the group
        $campuses = $groupMap[$selectedCampus];
        $placeholders = implode(',', array_fill(0, count($campuses), '?'));
        $types = 's' . str_repeat('s', count($campuses));
        $params = array_merge([$selectedYear], $campuses);

        $totalPointsSql = "SELECT ROUND(SUM(COALESCE(points, 0) + COALESCE(admin_pts, 0)), 2) AS total_points
                           FROM tb_indicator_points
                           WHERE sdg_ID = 1 AND created_year = ? AND campus IN ($placeholders)";
        $totalPointsStmt = $conn->prepare($totalPointsSql);
        $totalPointsStmt->bind_param($types, ...$params);
    } else {
        // For specific campus
        $totalPointsSql = "SELECT ROUND(SUM(COALESCE(points, 0) + COALESCE(admin_pts, 0)), 2) AS total_points
                           FROM tb_indicator_points
                           WHERE sdg_ID = 1 AND created_year = ? AND campus = ?";
        $totalPointsStmt = $conn->prepare($totalPointsSql);
        $totalPointsStmt->bind_param("ss", $selectedYear, $selectedCampus);
    }

    $totalPointsStmt->execute();
    $totalPointsResult = $totalPointsStmt->get_result();
    $totalPoints = 0;

    if ($totalPointsResult && $row = $totalPointsResult->fetch_assoc()) {
        $totalPoints = (float) $row['total_points'];
    }

    $conn->close();

    $responseData = [
        'sdgData' => $data,
        'years' => $years,
        'selectedYear' => $selectedYear,
        'selectedCampus' => $selectedCampus,
        'totalPoints' => $totalPoints
    ];

    header('Content-Type: application/json');
    echo json_encode($responseData);

} catch (Exception $e) {
    error_log("Error in get_sdg1_data.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}