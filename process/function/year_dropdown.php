<?php
function generateYearDropdown()
{
    $startYear = 2022; // Fixed start year
    $endYear = date("Y"); // Dynamic current year

    for ($year = $startYear; $year <= $endYear; $year++) {
        echo "<option value='$year'>$year</option>";
    }
}