<?php
require __DIR__ . '/../server/conn.php';

try {
    // Fetch all available years from created_year column
    $sqlYears = "SELECT DISTINCT created_year FROM tb_indicator_points ORDER BY created_year DESC";
    $yearResult = $conn->query($sqlYears);
    $years = [];

    if ($yearResult && $yearResult->num_rows > 0) {
        while ($yearRow = $yearResult->fetch_assoc()) {
            $years[] = $yearRow['created_year'];
        }
    }

} catch (Exception $e) {
    error_log("Error in get_years.php: " . $e->getMessage());
    $years = [];
}