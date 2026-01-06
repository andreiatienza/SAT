<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../server/conn.php';
require __DIR__ . '/sdg_shared_functions.php';

session_start();

try {
    // Check if database connection is successful
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Retrieve the campus from the session
    $sessionCampus = $_SESSION['campus'] ?? null;

    $yearData = getAvailableYears($conn);
    $years = $yearData['years'];
    $latestYear = $yearData['latestYear'];

    // Get year and campus parameters from the request
    $selectedYear = isset($_GET['year']) && !empty($_GET['year']) ? $_GET['year'] : $latestYear;
    $selectedCampus = $_GET['campus'] ?? $sessionCampus;

    // Handle empty string campus parameter
    if ($selectedCampus === '' && $sessionCampus) {
        $selectedCampus = $sessionCampus;
    }

    // Ensure a campus is always selected
    if (!$selectedCampus) {
        if ($sessionCampus === 'CSD') {
            throw new Exception("No campus selected.");
        } else {
            $selectedCampus = $sessionCampus;
        }
    }

    // Function to fetch data for a specific year and campus
    function fetchSDGData($conn, $year, $campus)
    {
        $sqlSelectPoints = "SELECT sdg_ID, SUM(COALESCE(points, 0) + COALESCE(admin_pts, 0)) AS total_points 
                            FROM tb_indicator_points 
                            WHERE sdg_ID BETWEEN 1 AND 17 AND created_year = ? AND campus = ? 
                            GROUP BY sdg_ID";
        $stmt = $conn->prepare($sqlSelectPoints);
        $stmt->bind_param("ss", $year, $campus);
        $stmt->execute();
        $result = $stmt->get_result();

        $sdgData = [];
        while ($row = $result->fetch_assoc()) {
            $sdgData[] = [
                'indicator_name' => 'SDG ' . $row['sdg_ID'],
                'points' => $row['total_points'] ? floatval($row['total_points']) : 0
            ];
        }

        return $sdgData;
    }

    // Resolve campus groups for combined selections
    $groupMap = [
        'ALANGILAN_CAMPUSES' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
        'PABLO_BORBON_CAMPUSES' => ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'],
    ];

    // Debug: Log the selected campus
    error_log("Selected campus: " . $selectedCampus);
    if (array_key_exists($selectedCampus, $groupMap)) {
        error_log("Campus group found: " . implode(', ', $groupMap[$selectedCampus]));
    }

    // If the session campus is "CSD", fetch and average SDG data across all campuses
    if ($sessionCampus === 'CSD' && $selectedCampus === 'CSD') {
        $sql = "SELECT sdg_ID, (SUM(points) + SUM(admin_pts)) AS total_points 
                FROM tb_indicator_points 
                WHERE sdg_ID BETWEEN 1 AND 17 AND created_year = ?
                GROUP BY sdg_ID";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Database prepare failed: ' . $conn->error]);
            exit();
        }
        $stmt->bind_param("s", $selectedYear);
        if (!$stmt->execute()) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Database execute failed: ' . $stmt->error]);
            exit();
        }
        $result = $stmt->get_result();

        $aggregatedData = [];
        while ($row = $result->fetch_assoc()) {
            $averagePoints = floatval($row['total_points']) / 11; // divide by number of campuses
            $aggregatedData[] = [
                'indicator_name' => 'SDG ' . $row['sdg_ID'],
                'points' => round($averagePoints, 2)
            ];
        }

        if (empty($aggregatedData)) {
                    header('Content-Type: application/json');
        $response = [
            'years' => $years,
            'latestYear' => $latestYear,
            'selectedYear' => $selectedYear,
            'selectedCampus' => 'CSD',
            'notice' => 'No available data for this year.'
        ];
        error_log("Sending CSD no-data response: " . json_encode($response));
        echo json_encode($response);
        exit();
        }

        header('Content-Type: application/json');
        $response = [
            'years' => $years,
            'latestYear' => $latestYear,
            'selectedYear' => $selectedYear,
            'selectedCampus' => 'CSD',
            'sdgData' => $aggregatedData
        ];
        error_log("Sending CSD data response: " . json_encode($response));
        echo json_encode($response);
    } else if (array_key_exists($selectedCampus, $groupMap)) {
        // Combined group selection: sum across campuses in the group (no averaging)
        $campuses = $groupMap[$selectedCampus];
        $placeholders = implode(',', array_fill(0, count($campuses), '?'));
        $types = 's' . str_repeat('s', count($campuses));
        $params = array_merge([$selectedYear], $campuses);

        $sqlSelectPoints = "SELECT sdg_ID, SUM(COALESCE(points, 0) + COALESCE(admin_pts, 0)) AS total_points 
                            FROM tb_indicator_points 
                            WHERE sdg_ID BETWEEN 1 AND 17 AND created_year = ? AND campus IN ($placeholders)
                            GROUP BY sdg_ID";
        error_log("SQL Query: " . $sqlSelectPoints);
        error_log("Parameters: " . implode(', ', $params));
        
        try {
            $stmt = $conn->prepare($sqlSelectPoints);
            if (!$stmt) {
                throw new Exception('Database prepare failed: ' . $conn->error);
            }
            $stmt->bind_param($types, ...$params);
            if (!$stmt->execute()) {
                throw new Exception('Database execute failed: ' . $stmt->error);
            }
            $result = $stmt->get_result();
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['error' => $e->getMessage()]);
            exit();
        }

        $sdgData = [];
        while ($row = $result->fetch_assoc()) {
            $sdgData[] = [
                'indicator_name' => 'SDG ' . $row['sdg_ID'],
                'points' => $row['total_points'] ? floatval($row['total_points']) : 0
            ];
        }
        error_log("Found " . count($sdgData) . " SDG records for campus group");
        
        // If no data is found, return an appropriate notice message
        if (empty($sdgData)) {
            header('Content-Type: application/json');
            $response = [
                'years' => $years,
                'latestYear' => $latestYear,
                'selectedYear' => $selectedYear,
                'selectedCampus' => $selectedCampus,
                'notice' => 'No available data for this campus group and year.'
            ];
            error_log("Sending campus group no-data response: " . json_encode($response));
            echo json_encode($response);
            exit();
        }

        // Return the data as a JSON response
        header('Content-Type: application/json');
        $response = [
            'years' => $years,
            'latestYear' => $latestYear,
            'selectedYear' => $selectedYear,
            'selectedCampus' => $selectedCampus,
            'sdgData' => $sdgData
        ];
        error_log("Sending response: " . json_encode($response));
        echo json_encode($response);
        exit();
    } else {
        // Fetch SDG data for the selected year and campus
        $sqlSelectPoints = "SELECT sdg_ID, SUM(COALESCE(points, 0) + COALESCE(admin_pts, 0)) AS total_points 
                            FROM tb_indicator_points 
                            WHERE sdg_ID BETWEEN 1 AND 17 AND created_year = ? AND campus = ?
                            GROUP BY sdg_ID";
        $stmt = $conn->prepare($sqlSelectPoints);
        if (!$stmt) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Database prepare failed: ' . $conn->error]);
            exit();
        }
        $stmt->bind_param("ss", $selectedYear, $selectedCampus);
        if (!$stmt->execute()) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Database execute failed: ' . $stmt->error]);
            exit();
        }
        $result = $stmt->get_result();

        $sdgData = [];
        while ($row = $result->fetch_assoc()) {
            $sdgData[] = [
                'indicator_name' => 'SDG ' . $row['sdg_ID'],
                'points' => $row['total_points'] ? floatval($row['total_points']) : 0
            ];
        }
        
        // If no data is found, return an appropriate notice message
        if (empty($sdgData)) {
            $noticeMessage = ($sessionCampus === 'CSD') 
                ? 'No available data for this campus and year.' 
                : 'No available data for this year.';
                
            header('Content-Type: application/json');
            $response = [
                'years' => $years,
                'latestYear' => $latestYear,
                'selectedYear' => $selectedYear,
                'selectedCampus' => $selectedCampus,
                'notice' => $noticeMessage
            ];
            error_log("Sending individual campus no-data response: " . json_encode($response));
            echo json_encode($response);
            exit();
        }

        // Return the data as a JSON response
        header('Content-Type: application/json');
        $response = [
            'years' => $years,
            'latestYear' => $latestYear,
            'selectedYear' => $selectedYear,
            'selectedCampus' => $selectedCampus,
            'sdgData' => $sdgData
        ];
        error_log("Sending individual campus data response: " . json_encode($response));
        echo json_encode($response);
    }
} catch (Exception $e) {
    error_log("Error in get_sdgs_data.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}