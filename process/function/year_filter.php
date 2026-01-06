<?php
function generateYearFilter()
{
    $startYear = 2022; // Fixed start year
    $endYear = date("Y"); // Dynamic current year
    $selectedYear = isset($_GET['year']) ? $_GET['year'] : null;

    for ($year = $endYear; $year >= $startYear; $year--) { // Descending order
        $selected = ($selectedYear == $year) ? 'selected' : '';
        echo "<option value='$year' $selected>$year</option>";
    }
}
