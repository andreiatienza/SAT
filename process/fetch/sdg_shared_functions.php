<?php
function getAvailableYears($conn) {
    // Get current year
    $currentYear = date('Y');
    $startYear = 2022;
    $years = [];
    
    // Generate years from 2022 to current year in descending order
    for ($year = $currentYear; $year >= $startYear; $year--) {
        $years[] = (string)$year; // Convert to string to match existing format
    }

    // Latest year will be the current year
    $latestYear = (string)$currentYear;

    return [
        'years' => $years,
        'latestYear' => $latestYear
    ];
}