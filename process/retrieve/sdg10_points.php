<?php
session_start(); // Enable session usage

require __DIR__ . '/../server/conn.php';
require '../fetch/sdg_shared_functions.php';

try {
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    $sessionCampus = isset($_SESSION['campus']) ? $_SESSION['campus'] : null;
    $selectedCampus = isset($_GET['campus']) ? $_GET['campus'] : $sessionCampus;

    // FIXED: Handle empty string campus parameter
    if ($selectedCampus === '' && $sessionCampus) {
        $selectedCampus = $sessionCampus;
    }

    if (!$selectedCampus) {
        throw new Exception("Campus session not set.");
    }

    $yearData = getAvailableYears($conn);
    $years = $yearData['years'];
    $latestYear = $yearData['latestYear'];

    $selectedYear = isset($_GET['year']) ? $_GET['year'] : $latestYear;

    if (!in_array($selectedYear, $years)) {
        $selectedYear = $latestYear;
    }

    // Define campus count for averaging
    $campusCount = 11;

    // Group map for combined campus selections
    $groupMap = [
        'ALANGILAN_CAMPUSES' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
        'PABLO_BORBON_CAMPUSES' => ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'],
    ];

    // Get total points for SDG 10
    if ($sessionCampus === 'CSD' && $selectedCampus === 'CSD') {
        // Query to sum points across all campuses for SDG 10
        $sqlSelectPoints = "SELECT SUM(points) + SUM(admin_pts) AS total_points
                            FROM tb_indicator_points
                            WHERE sdg_ID = 10 AND created_year = ?";
        $stmt = $conn->prepare($sqlSelectPoints);
        $stmt->bind_param("s", $selectedYear);
    } else if (array_key_exists($selectedCampus, $groupMap)) {
        // Combined group: sum across campuses in the group
        $campuses = $groupMap[$selectedCampus];
        $placeholders = implode(',', array_fill(0, count($campuses), '?'));
        $types = 's' . str_repeat('s', count($campuses));
        $params = array_merge([$selectedYear], $campuses);

        $sqlSelectPoints = "SELECT SUM(points) + SUM(admin_pts) AS total_points
                            FROM tb_indicator_points
                            WHERE sdg_ID = 10 AND created_year = ? AND campus IN ($placeholders)";
        $stmt = $conn->prepare($sqlSelectPoints);
        $stmt->bind_param($types, ...$params);
    } else {
        // Query to fetch points for a specific campus
        $sqlSelectPoints = "SELECT SUM(points) + SUM(admin_pts) AS total_points
                            FROM tb_indicator_points
                            WHERE sdg_ID = 10 AND created_year = ? AND campus = ?";
        $stmt = $conn->prepare($sqlSelectPoints);
        $stmt->bind_param("ss", $selectedYear, $selectedCampus);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        $row = $result->fetch_assoc();
        $totalPoints = $row['total_points'] ? floatval($row['total_points']) : 0;

        // Apply average for CSD view
        if ($sessionCampus === 'CSD' && $selectedCampus === 'CSD') {
            $totalPoints = round($totalPoints / $campusCount, 2);
        }
    } else {
        $totalPoints = 0;
    }

    // Get detailed indicator data for SDG 10
    $sdgData = [];

    if ($sessionCampus === 'CSD' && $selectedCampus === 'CSD') {
        // Query to get indicator data across all campuses
        $sqlSelectIndicators = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                               FROM tb_indicators i
                               LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ?
                               WHERE i.sdg_ID = 10
                               GROUP BY i.indicator_ID
                               ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sqlSelectIndicators);
        $stmt->bind_param("s", $selectedYear);
    } else if (array_key_exists($selectedCampus, $groupMap)) {
        // Combined group: sum across campuses in the group
        $campuses = $groupMap[$selectedCampus];
        $placeholders = implode(',', array_fill(0, count($campuses), '?'));
        $types = 's' . str_repeat('s', count($campuses));
        $params = array_merge([$selectedYear], $campuses);

        $sqlSelectIndicators = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                               FROM tb_indicators i
                               LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus IN ($placeholders)
                               WHERE i.sdg_ID = 10
                               GROUP BY i.indicator_ID
                               ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sqlSelectIndicators);
        $stmt->bind_param($types, ...$params);
    } else {
        // Query to get indicator data for a specific campus
        $sqlSelectIndicators = "SELECT i.indicator_ID, i.indicator_name, SUM(p.points) + SUM(p.admin_pts) AS points
                               FROM tb_indicators i
                               LEFT JOIN tb_indicator_points p ON i.indicator_ID = p.indicator_ID AND p.created_year = ? AND p.campus = ?
                               WHERE i.sdg_ID = 10
                               GROUP BY i.indicator_ID
                               ORDER BY i.indicator_ID";
        $stmt = $conn->prepare($sqlSelectIndicators);
        $stmt->bind_param("ss", $selectedYear, $selectedCampus);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $points = $row['points'] ? floatval($row['points']) : 0;
        // Apply average for CSD
        if ($sessionCampus === 'CSD' && $selectedCampus === 'CSD') {
            $points = round($points / $campusCount, 2);
        }
        $sdgData[] = [
            'indicator_ID' => $row['indicator_ID'],
            'indicator_name' => $row['indicator_name'],
            'points' => $points
        ];
    }

    $conn->close();

    header('Content-Type: application/json');
    echo json_encode([
        'years' => $years,
        'totalPoints' => $totalPoints,
        'selectedYear' => $selectedYear,
        'selectedCampus' => $selectedCampus,
        'sdgData' => $sdgData
    ]);

} catch (Exception $e) {
    error_log("Error in sdg10_points.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}