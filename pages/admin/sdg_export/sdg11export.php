<?php
require_once '../../../process/server/conn.php';
session_start();

// Get parameters
$sub_indicator = $_GET['sub_indicator'] ?? '';
$format = $_GET['format'] ?? 'csv';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? '';

// Function to build campus filter for SQL queries
function getCampusCondition($campus, $tableAlias = '') {
    global $conn;
    $campusColumn = $tableAlias ? "$tableAlias.campus" : "campus";
    
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        return "$campusColumn IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')";
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        return "$campusColumn IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')";
    } elseif ($campus === 'CSD') {
        return "1=1"; // No campus filter for CSD (all campuses)
    } else {
        return "$campusColumn = '" . mysqli_real_escape_string($conn, $campus) . "'";
    }
}

// Function to get sub-indicator data
function getSubIndicatorData($sub_indicator, $year, $campus) {
    global $conn;
    $campusWhere = getCampusCondition($campus);
    
    switch ($sub_indicator) {
        case '11.1.1':
            // Research on Sustainable Cities and Communities - ONLY DETAILS, NO SUMMARY
            $campusWhere = getCampusCondition($campus, 'rc');
            
            // Get research details only (no summary)
            $sql = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication as year,
                        r.total_citations as citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND rc.created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt->close();
            
            return [
                'details_only' => true,
                'details' => $details,
                'headers' => ['Title of Research', 'Author', 'Year of Publication', 'Total Number of Citations']
            ];
            
        case '11.2.1':
            // Campus Land Use
            $sql = "SELECT 
                        'Total campus land area (sqm)' as category,
                        SUM(campus_land_area) as value
                    FROM tb_campus_land_use
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total campus building area (sqm)' as category,
                        SUM(building_area) as value
                    FROM tb_campus_land_use
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total area covered in forest vegetation (sqm)' as category,
                        SUM(forest_area) as value
                    FROM tb_campus_land_use
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total area covered in planted vegetation/green spaces (sqm)' as category,
                        SUM(green_spaces) as value
                    FROM tb_campus_land_use
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total ground parking area (sqm' as category,
                        SUM(parking_area) as value
                    FROM tb_campus_land_use
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Value']
            ];
            
        case '11.2.1.2':
            // Pedestrian Paths on Campus
            $sql = "SELECT 
                        'Total number of pedestrian paths on campus' as description,
                        SUM(pedestrian_paths) as total
                    FROM tb_campus_land_use
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Total']
            ];
            
        case '11.2.1.3':
            // Campus Setting (combined across campuses)
            $sql = "SELECT 
                        GROUP_CONCAT(DISTINCT campus_setting) AS campus_setting_concat
                    FROM tb_campus_land_use
                    WHERE sdg_ID = 11 AND $campusWhere";
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $combined = '';
            if ($result && $row = $result->fetch_assoc()) {
                $concat = $row['campus_setting_concat'] ?? '';
                if (is_string($concat) && $concat !== '') {
                    $parts = array_map('trim', explode(',', $concat));
                    $normalized = [];
                    foreach ($parts as $p) {
                        if ($p === '') { continue; }
                        $tp = trim($p, " \"'[]{}");
                        if (strpos($tp, ',') !== false) {
                            foreach (explode(',', $tp) as $sub) {
                                $s = trim($sub, " \"'");
                                if ($s !== '') { $normalized[] = $s; }
                            }
                        } else {
                            $normalized[] = $tp;
                        }
                    }
                    $unique = array_values(array_unique(array_filter($normalized, function($v){ return $v !== '' && strtolower($v) !== '0'; })));
                    $combined = implode(', ', $unique);
                }
            }
            $stmt->close();
            
            return [
                'data' => [ [ 'description' => 'Campus setting', 'value' => $combined ] ],
                'headers' => ['Description', 'Value']
            ];
            
        case '11.3.1':
            // Public Access to Buildings
            $sql = "SELECT 
                        'Total number of buildings, monuments, or heritage landscapes of cultural significance' as category,
                        SUM(total_build_monument) as value
                    FROM tb_pub_access_building
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of visitors/guests' as category,
                        SUM(total_visitor) as value
                    FROM tb_pub_access_building
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Value']
            ];
            
        case '11.3.2.1':
            // Library Visitors
            $sql = "SELECT 
                        'Internal Stakeholders' as visitor_type,
                        SUM(male_internal) as male,
                        SUM(female_internal) as female,
                        SUM(internal_stakeholders) as total
                    FROM tb_public_lib
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Visitors/Guests' as visitor_type,
                        SUM(male_guests) as male,
                        SUM(female_guests) as female,
                        SUM(total_guests) as total
                    FROM tb_public_lib
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Visitor Type', 'Male', 'Female', 'Total']
            ];
            
        case '11.3.2.2':
            // Books/Publications Borrowed
            $sql = "SELECT 
                        'Internal Stakeholders' as borrower_type,
                        SUM(borrowed_by_internal) as total_borrowed
                    FROM tb_public_lib
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Visitors/Guests' as borrower_type,
                        SUM(borrowed_by_guests) as total_borrowed
                    FROM tb_public_lib
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Borrower Type', 'Total Books/Publications Borrowed']
            ];
            
        case '11.3.3':
            // Public Access to Museums
            $sql = "SELECT 
                        'Internal Stakeholders' as visitor_type,
                        SUM(int_male) as male,
                        SUM(int_female) as female,
                        SUM(int_male + int_female) as total
                    FROM tb_access_museum
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Visitors/Guests' as visitor_type,
                        SUM(male_guest) as male,
                        SUM(female_guest) as female,
                        SUM(male_guest + female_guest) as total
                    FROM tb_access_museum
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Visitor Type', 'Male', 'Female', 'Total']
            ];
            
        case '11.3.4':
            // Public Access to Green Spaces
            $sql = "SELECT 
                        'Total number of school activities' as category,
                        SUM(total_activities) as data
                    FROM tb_museum_data
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of public events' as category,
                        SUM(total_public_events) as data
                    FROM tb_museum_data
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'List of school activities' as category,
                        GROUP_CONCAT(activities_list) as data
                    FROM tb_museum_data
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'List of Participants' as category,
                        GROUP_CONCAT(activities_participants) as data
                    FROM tb_museum_data
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'List of public events' as category,
                        GROUP_CONCAT(public_events_list) as data
                    FROM tb_museum_data
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'List of Participants' as category,
                        GROUP_CONCAT(public_events_participants) as data
                    FROM tb_museum_data
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 6 UNION queries, so we need 6 year parameters
                $stmt->bind_param("iiiiii", $year, $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Data']
            ];
            
        case '11.3.5.1':
            // General Summary
            $data = [];
            
            // Get arts and heritage data
            $sql = "SELECT 
                        SUM(CAST(total_performances AS DECIMAL(10,2))) AS total_performances,
                        SUM(CAST(total_performers AS DECIMAL(10,2))) AS total_performers
                    FROM tb_arts_heritage_con 
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $heritage_row = $result->fetch_assoc();
            $stmt->close();
            
            // Get donated artworks data
            $sql = "SELECT 
                        SUM(donated_paint_scupt) AS donated_paint_scupt,
                        SUM(amount_donated_paint_sculp) AS amount_donated_paint_sculp
                    FROM tb_donated_paint_sculp 
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $donation_row = $result->fetch_assoc();
            $stmt->close();
            
            // Format data to match table structure
            $data = [
                [
                    'category' => 'Total number of performances',
                    'data' => $heritage_row['total_performances'] ?? 0
                ],
                [
                    'category' => 'Total number of performers',
                    'data' => $heritage_row['total_performers'] ?? 0
                ],
                [
                    'category' => 'Total donated paintings/sculptures',
                    'data' => $donation_row['donated_paint_scupt'] ?? 0
                ],
                [
                    'category' => 'Total value of donated artworks',
                    'data' => $donation_row['amount_donated_paint_sculp'] ?? 0
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Data']
            ];
            
        case '11.3.5.2':
            // Campus Choir Performances
            $sql = "SELECT 
                        'Internal' as type,
                        SUM(total_internal_choir) as number_performances,
                        GROUP_CONCAT(choir_events_lists) as list_events
                    FROM tb_arts_heritage_con
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'External' as type,
                        SUM(total_external_choir) as number_performances,
                        GROUP_CONCAT(choir_events_lists) as list_events
                    FROM tb_arts_heritage_con
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Type', 'Number of Performances', 'List of Events']
            ];
            
        case '11.3.5.3':
            // Campus Theater Group Performances
            $sql = "SELECT 
                        'Internal' as type,
                        SUM(total_internal_theater) as number_performances,
                        GROUP_CONCAT(theater_events_lists) as list_events
                    FROM tb_arts_heritage_con
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'External' as type,
                        SUM(total_external_theater) as number_performances,
                        GROUP_CONCAT(theater_events_lists) as list_events
                    FROM tb_arts_heritage_con
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Type', 'Number of Performances', 'List of Events']
            ];
            
        case '11.3.5.4':
            // Campus Dance Group Performances
            $sql = "SELECT 
                        'Internal' as type,
                        SUM(total_internal_dance) as number_performances,
                        GROUP_CONCAT(dance_events_lists) as list_events
                    FROM tb_arts_heritage_con
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'External' as type,
                        SUM(total_external_dance) as number_performances,
                        GROUP_CONCAT(dance_events_lists) as list_events
                    FROM tb_arts_heritage_con
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Type', 'Number of Performances', 'List of Events']
            ];
            
        case '11.3.5.5':
            // Campus Band Group Performances
            $sql = "SELECT 
                        'Internal' as type,
                        SUM(total_internal_band) as number_performances,
                        GROUP_CONCAT(band_events_lists) as list_events
                    FROM tb_arts_heritage_con
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'External' as type,
                        SUM(total_external_band) as number_performances,
                        GROUP_CONCAT(band_events_lists) as list_events
                    FROM tb_arts_heritage_con
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Type', 'Number of Performances', 'List of Events']
            ];
            
        case '11.3.6':
            // Record and Preserve Cultural Heritage - ONLY DETAILS, NO SUMMARY
            // Get PPA details only (no summary)
            $sql = "SELECT 
                        project_title as title,
                        short_description,
                        total_cost as cost,
                        fund_source as fund
                    FROM tb_cultural_heri_content
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt->close();
            
            return [
                'details_only' => true,
                'details' => $details,
                'headers' => ['Title of the PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '11.3.7':
            // Other Campus' Support for Arts and Heritage - ONLY DETAILS, NO SUMMARY
            // Get PPA details only (no summary)
            $sql = "SELECT 
                        title,
                        short_description,
                        total_cost as cost,
                        fund_source as fund
                    FROM tb_ppa_details
                    WHERE subindicator_no = '11.3.7' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt->close();
            
            return [
                'details_only' => true,
                'details' => $details,
                'headers' => ['Title of the PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '11.4.1.1':
            // Campus Expenditure on Arts and Heritage
            $sql = "SELECT 
                        'Total campus expenditure on arts and heritage' as description,
                        SUM(total_expenditure) as amount
                    FROM tb_budget_expenditure
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Description' => $row['description'],
                    'Amount' => number_format((float)$row['amount'], 2)
                ];
            }
            $stmt->close();
            
            return [
                'title' => 'Campus Expenditure on Arts and Heritage (Per Annum)',
                'data' => $data,
                'headers' => ['Description', 'Amount']
            ];
            
        case '11.4.1.2':
            // Arts and Heritage Expenditure
            $sql = "SELECT 
                        'Percentage of the total allocated budget for arts and heritage utilized' as description,
                        AVG(budget_utilized_percentage) as percentage
                    FROM tb_budget_expenditure
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Percentage of total campus expenditure allotted to arts and heritage' as description,
                        AVG(expenditure_allotted_percentage) as percentage
                    FROM tb_budget_expenditure
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Description' => $row['description'],
                    'Percentage' => number_format((float)$row['percentage'], 2)
                ];
            }
            $stmt->close();
            
            return [
                'title' => 'Arts and Heritage Expenditure',
                'data' => $data,
                'headers' => ['Description', 'Percentage']
            ];
            
        case '11.4.1':
            // Arts and Heritage Expenditure (Legacy - keeping for backward compatibility)
            $sql = "SELECT 
                        'Percentageof the total allocated budget for arts and heritage utilized' as description,
                        AVG(budget_utilized_percentage) as percentage
                    FROM tb_budget_expenditure
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Percentage of total campus expenditure allotted to arts and heritage' as description,
                        AVG(expenditure_allotted_percentage) as percentage
                    FROM tb_budget_expenditure
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage']
            ];
            
        case '11.5.1.1.1':
            // Student Commuting Population Data
            $sql = "SELECT 
                        'Total number of students who walk to school' as mode_transportation,
                        SUM(walk_male) as male,
                        SUM(walk_female) as female,
                        SUM(walk_to_school) as total
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of students who use bicycle' as mode_transportation,
                        SUM(bicycle_male) as male,
                        SUM(bicycle_female) as female,
                        SUM(bicycle) as total
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of students who commute' as mode_transportation,
                        SUM(commute_male) as male,
                        SUM(commute_female) as female,
                        SUM(commute) as total
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of students who use their own vehicle' as mode_transportation,
                        SUM(vehicle_male) as male,
                        SUM(vehicle_female) as female,
                        SUM(own_vehicle) as total
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of students who carpools' as mode_transportation,
                        SUM(carpool_male) as male,
                        SUM(carpool_female) as female,
                        SUM(carpool) as total
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Mode of Transportation', 'Male', 'Female', 'Total']
            ];
            
        case '11.5.1.1.2':
            // Student Commuting Percentage Distribution
            $sql = "SELECT 
                        'Total student population walks to school' as mode_transportation,
                        AVG(walk_percentage) as percentage
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total student population use bicycle to go to school' as mode_transportation,
                        AVG(bicycle_percentage) as percentage
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total student population commute to school' as mode_transportation,
                        AVG(commute_percentage) as percentage
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total student population use their own vehicle to go to school' as mode_transportation,
                        AVG(own_vehicle_percentage) as percentage
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total student population carpools with relatives/friends to go to school' as mode_transportation,
                        AVG(carpool_percentage) as percentage
                    FROM tb_transportation_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Mode of Transportation', 'Percentage']
            ];
            
        case '11.5.1.2.1':
            // Employee Commuting Population Data
            $sql = "SELECT 
                        'Total number of employees who walk to work' as mode_transportation,
                        SUM(walk_male) as male,
                        SUM(walk_female) as female,
                        SUM(walk_to_work) as total
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of employees who use bicycle' as mode_transportation,
                        SUM(bicycle_male) as male,
                        SUM(bicycle_female) as female,
                        SUM(bicycle_total) as total
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of employees who commute' as mode_transportation,
                        SUM(commute_male) as male,
                        SUM(commute_female) as female,
                        SUM(commute_total) as total
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of employees who use their own vehicle' as mode_transportation,
                        SUM(own_vehicle_male) as male,
                        SUM(own_vehicle_female) as female,
                        SUM(own_vehicle_total) as total
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of employees who carpools' as mode_transportation,
                        SUM(carpool_male) as male,
                        SUM(carpool_female) as female,
                        SUM(carpool_total) as total
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Mode of Transportation', 'Male', 'Female', 'Total']
            ];
            
        case '11.5.1.2.2':
            // Employee Commuting Percentage Distribution
            $sql = "SELECT 
                        'Total employee population walks to work' as mode_transportation,
                        AVG(walk_percentage) as percentage
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total employee population use bicycle to go to work' as mode_transportation,
                        AVG(bicycle_percentage) as percentage
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total employee population commute to work' as mode_transportation,
                        AVG(commute_percentage) as percentage
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total employee population use their own vehicle to go to work' as mode_transportation,
                        AVG(own_vehicle_percentage) as percentage
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total employee population carpools with relatives/friends to go to work' as mode_transportation,
                        AVG(carpool_percentage) as percentage
                    FROM tb_transportation_emp_data
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Mode of Transportation', 'Percentage']
            ];
            
        case '11.5.1.2':
            // Campus Population Commuting Practices
            $sql = "SELECT 
                        'Walk to school/work' as mode_transportation,
                        AVG(walk_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Use bicycle' as mode_transportation,
                        AVG(bicycle_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Commute (public transport)' as mode_transportation,
                        AVG(commute_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Use own vehicle' as mode_transportation,
                        AVG(own_vehicle_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Carpool' as mode_transportation,
                        AVG(carpool_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Mode of Transportation', '% of Total Campus Population']
            ];
            
        case '11.5.1.3':
            // Campus Population Commuting Practices - Percentages
            $sql = "SELECT 
                        'Total campus population walks to school' as mode_transportation,
                        AVG(walk_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total campus population use bicycle to go to school' as mode_transportation,
                        AVG(bicycle_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total campus population commute to school' as mode_transportation,
                        AVG(commute_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total campus population use their own vehicle to go to school' as mode_transportation,
                        AVG(own_vehicle_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total campus population carpools with relatives/friends to go to school' as mode_transportation,
                        AVG(carpool_percentage) as percentage
                    FROM tb_transportation_percentages
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Mode of Transportation', '% of Total Campus Population']
            ];
            
        case '11.5.2':
            // Promote Sustainable Commuting - ONLY DETAILS, NO SUMMARY
            // Get PPA details only (no summary)
            $sql = "SELECT 
                        title,
                        short_description,
                        total_cost as cost,
                        fund_source as fund
                    FROM tb_ppa_details
                    WHERE subindicator_no = '11.5.2' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt->close();
            
            return [
                'details_only' => true,
                'details' => $details,
                'headers' => ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source']
            ];
            
        case '11.5.3':
            // Allow Remote Working - ONLY DETAILS, NO SUMMARY
            // Get PPA details only (no summary)
            $sql = "SELECT 
                        title,
                        short_description,
                        total_cost as cost,
                        fund_source as fund
                    FROM tb_ppa_details
                    WHERE subindicator_no = '11.5.3' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt->close();
            
            return [
                'details_only' => true,
                'details' => $details,
                'headers' => ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source']
            ];
            
        case '11.5.4':
            // Proportion of Employees that Practice Remote Working
            $sql = "SELECT 
                        'Employees practicing flexible work' as category,
                        SUM(male_flexible_employees) as male,
                        SUM(female_flexible_employees) as female,
                        SUM(male_flexible_employees + female_flexible_employees) as total
                    FROM tb_employee_work_arrangements
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Employees working remotely' as category,
                        SUM(male_remote_employees) as male,
                        SUM(female_remote_employees) as female,
                        SUM(male_remote_employees + female_remote_employees) as total
                    FROM tb_employee_work_arrangements
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Employees practicing condensed working week' as category,
                        SUM(male_condensed_week_employees) as male,
                        SUM(female_condensed_week_employees) as female,
                        SUM(male_condensed_week_employees + female_condensed_week_employees) as total
                    FROM tb_employee_work_arrangements
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 3 UNION queries, so we need 3 year parameters
                $stmt->bind_param("iii", $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Male', 'Female', 'Total']
            ];
            
        case '11.5.5.1':
            // Employee Housing Situation
            $sql = "SELECT 
                        'Own House' as housing_type,
                        SUM(own_house_male) as male,
                        SUM(own_house_female) as female,
                        SUM(own_house) as total
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Living with Relatives' as housing_type,
                        SUM(living_with_relatives_male) as male,
                        SUM(living_with_relatives_female) as female,
                        SUM(living_relatives) as total
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Boarding House' as housing_type,
                        SUM(boarding_house_male) as male,
                        SUM(boarding_house_female) as female,
                        SUM(boarding) as total
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Apartment Rental' as housing_type,
                        SUM(apartment_rental_male) as male,
                        SUM(apartment_rental_female) as female,
                        SUM(apartment) as total
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Dormitory' as housing_type,
                        SUM(dormitory_male) as male,
                        SUM(dormitory_female) as female,
                        SUM(dormitory) as total
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Housing Type', 'Male', 'Female', 'Total']
            ];
            
        case '11.5.5.2':
            // Employee Housing Percentage Distribution
            $sql = "SELECT 
                        'Own House' as housing_type,
                        AVG(own_house_percentage) as percentage
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Living with Relatives' as housing_type,
                        AVG(living_with_relatives_percentage) as percentage
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Boarding House' as housing_type,
                        AVG(boarding_house_percentage) as percentage
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Apartment Rental' as housing_type,
                        AVG(apartment_rental_percentage) as percentage
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Dormitory' as housing_type,
                        AVG(dormitory_percentage) as percentage
                    FROM tb_housing_statistics_emp
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Housing Type', 'Percentage']
            ];
            
        case '11.5.5.3':
            // Employee PPA Summary and Details - ONLY DETAILS, NO SUMMARY
            // Get PPA details only (no summary)
            $sql = "SELECT 
                        title_ppa as title,
                        description as short_description,
                        total_cost as cost,
                        fund_source as fund
                    FROM tb_housing_content
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt->close();
            
            return [
                'details_only' => true,
                'details' => $details,
                'headers' => ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source']
            ];
            
        case '11.5.6.1':
            // Student Housing Situation
            $sql = "SELECT 
                        'Own House' as housing_type,
                        SUM(own_house_male) as male,
                        SUM(own_house_female) as female,
                        SUM(own_house) as total
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Living with Relatives' as housing_type,
                        SUM(living_with_relatives_male) as male,
                        SUM(living_with_relatives_female) as female,
                        SUM(living_relatives) as total
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Boarding House' as housing_type,
                        SUM(boarding_house_male) as male,
                        SUM(boarding_house_female) as female,
                        SUM(boarding) as total
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Apartment Rental' as housing_type,
                        SUM(apartment_rental_male) as male,
                        SUM(apartment_rental_female) as female,
                        SUM(apartment) as total
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Dormitory' as housing_type,
                        SUM(dormitory_male) as male,
                        SUM(dormitory_female) as female,
                        SUM(dormitory) as total
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Housing Type', 'Male', 'Female', 'Total']
            ];
            
        case '11.5.6.2':
            // Student Housing Percentage Distribution
            $sql = "SELECT 
                        'Own House' as housing_type,
                        AVG(own_house_percentage) as percentage
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Living with Relatives' as housing_type,
                        AVG(living_with_relatives_percentage) as percentage
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Boarding House' as housing_type,
                        AVG(boarding_house_percentage) as percentage
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Apartment Rental' as housing_type,
                        AVG(apartment_rental_percentage) as percentage
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Dormitory' as housing_type,
                        AVG(dormitory_percentage) as percentage
                    FROM tb_housing_statistics
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 5 UNION queries, so we need 5 year parameters
                $stmt->bind_param("iiiii", $year, $year, $year, $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Housing Type', 'Percentage']
            ];
            
        case '11.5.6.3':
            // Student PPA Summary and Details - ONLY DETAILS, NO SUMMARY
            // Get PPA details only (no summary)
            $sql = "SELECT 
                        title_ppa as title,
                        description as short_description,
                        total_cost as cost,
                        fund_source as fund
                    FROM tb_stud_house_content
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt->close();
            
            return [
                'details_only' => true,
                'details' => $details,
                'headers' => ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source']
            ];
            
        case '11.5.7':
            // Pedestrian Priority on Campus - ONLY DETAILS, NO SUMMARY
            // Get PPA details only (no summary)
            $sql = "SELECT 
                        title_ppa as title,
                        short_description,
                        total_cost as cost,
                        fund_source as fund
                    FROM tb_ppa_pedestrian_priority
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt->close();
            
            return [
                'details_only' => true,
                'details' => $details,
                'headers' => ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source']
            ];
            
        case '11.5.8':
            // Local Authority Collaboration Regarding Planning and Development
            $sql = "SELECT 
                        'Total number of collaborations with local authority for affordable housing for employees and students' as description,
                        SUM(collab_count) as total
                    FROM tb_authority_collab
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Total']
            ];
            
        case '11.5.9':
            // Planning Development–New Build Standards
            $sql = "SELECT 
                        'Total number of policies and/or plans adhering to sustainable standards of new builds' as description,
                        SUM(total_policy) as total
                    FROM tb_new_standards
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of campus practices for sustainable standards of new builds' as description,
                        SUM(total_campus_prac) as total
                    FROM tb_new_standards
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Total']
            ];
            
        case '11.5.10':
            // Build on Brownfield Sites
            $sql = "SELECT 
                        'Total number of policies and/or plans in building infrastructure on brownfield sites' as description,
                        SUM(total_policy) as total
                    FROM tb_brownfield
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of campus infrastructure built on brownfield sites' as description,
                        SUM(campus_infrastruct) as total
                    FROM tb_brownfield
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Total']
            ];
            
        case '11.5.10.1':
            // Build on Brownfield Sites Summary
            $sql = "SELECT 
                        'Total number of policies and/or plans in building infrastructure on brownfield sites' as description,
                        SUM(total_policy) as total
                    FROM tb_brownfield
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $sql .= " UNION ALL SELECT 
                        'Total number of campus infrastructure built on brownfield sites' as description,
                        SUM(campus_infrastruct) as total
                    FROM tb_brownfield
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                // We have 2 UNION queries, so we need 2 year parameters
                $stmt->bind_param("ii", $year, $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Total']
            ];
            
        case '11.5.10.2':
            // Total Cost
            $sql = "SELECT 
                        'Total cost of building infrastructure on brownfield sites' as description,
                        SUM(total_cost) as amount
                    FROM tb_brownfield
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Description' => $row['description'],
                    'Amount' => number_format((float)$row['amount'], 2)
                ];
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Amount']
            ];
            
        case '11.5.10.3':
            // Fund Source
            $sql = "SELECT 
                        'Fund source for building infrastructure on brownfield sites' as description,
                        GROUP_CONCAT(fund_source) as source
                    FROM tb_brownfield
                    WHERE sdg_ID = 11 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'Description' => $row['description'],
                    'Source' => $row['source'] ?: 'N/A'
                ];
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Source']
            ];
            
        default:
            return null;
    }
}

// Get data
$data = getSubIndicatorData($sub_indicator, $year, $campus);

if (!$data) {
    die("Could not identify sub-indicator: $sub_indicator");
}

// Export based on format
if ($format === 'csv') {
    header('Content-Type: text/csv');
    
    // Custom filename generation for specific sub-indicators
    $filename = '';
    if ($sub_indicator === '11.3.2.1') {
        $filename = 'sdg11_11.3.2_Library Visitors (Per Month)_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.3.2.2') {
        $filename = 'sdg11_11.3.2.2_Books/Publications Borrowed (Per Month)_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.3.5.1') {
        $filename = 'sdg11_11.3.5_General Summary_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.3.5.2') {
        $filename = 'sdg11_11.3.5_Campus Choir Performances_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.3.5.3') {
        $filename = 'sdg11_11.3.5_Campus Theater Group Performances_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.3.5.4') {
        $filename = 'sdg11_11.3.5_Campus Dance Group Performances_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.3.5.5') {
        $filename = 'sdg11_11.3.5_Campus Band Group Performances_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.1.1.1') {
        $filename = 'sdg11_11.5.1_11.5.1.1_Student Commuting Population Data_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.1.1.2') {
        $filename = 'sdg11_11.5.1_11.5.1.1_Student Commuting Percentage Distribution_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.1.2.1') {
        $filename = 'sdg11_11.5.1_11.5.1.2_Employee Commuting Population Data_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.1.2.2') {
        $filename = 'sdg11_11.5.1_11.5.1.2_Employee Commuting Percentage Distribution_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.1.2') {
        $filename = 'sdg11_11.5.1_11.5.1.2_Campus Population Commuting Practices_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.1.3') {
        $filename = 'sdg11_11.5.1_11.5.1.3_Campus Population Commuting Practices Percentages_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.5.1') {
        $filename = 'sdg11_11.5.5_Employee Housing Situation_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.5.2') {
        $filename = 'sdg11_11.5.5_Employee Housing Percentage Distribution_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.5.3') {
        $filename = 'sdg11_11.5.5_Employee PPA Summary and Details_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.6.1') {
        $filename = 'sdg11_11.5.6_Student Housing Situation_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.6.2') {
        $filename = 'sdg11_11.5.6_Student Housing Percentage Distribution_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.6.3') {
        $filename = 'sdg11_11.5.6_Student PPA Summary and Details_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.10') {
        $filename = 'sdg11_11.5.10_Build on Brownfield Sites_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.10.1') {
        $filename = 'sdg11_11.5.10_Build on Brownfield Sites Summary_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.10.2') {
        $filename = 'sdg11_11.5.10_Total Cost_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.5.10.3') {
        $filename = 'sdg11_11.5.10_Fund source_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.2.1.2') {
        $filename = 'SDG11_11.2.1_Pedestrian Paths on Campus_' . $year . '_' . $campus . '.csv';
    } elseif ($sub_indicator === '11.2.1.3') {
        $filename = 'SDG11_11.2.1_Campus Setting_' . $year . '_' . $campus . '.csv';
    } else {
        $filename = 'SDG11_' . $sub_indicator . '_' . $year . '_' . $campus . '.csv';
    }
    // Filename override: if campus is CSD, replace with ALL CAMPUSES
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus, '_ALL CAMPUSES', $filename);
    }
    
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if (isset($data['details_only'])) {
        // For 11.1.1 - Only details, no summary
        fputcsv($output, $data['headers']);
        foreach ($data['details'] as $row) {
            fputcsv($output, $row);
        }
    } elseif (isset($data['summary'])) {
        // Write summary
        fputcsv($output, ['SDG 11 - ' . $sub_indicator]);
        fputcsv($output, ['Description', 'Total']);
        fputcsv($output, [$data['summary']['description'], $data['summary']['total']]);
        fputcsv($output, []); // Empty row
        
        // Write details
        fputcsv($output, ['Details']);
        fputcsv($output, $data['headers']);
        foreach ($data['details'] as $row) {
            fputcsv($output, $row);
        }
    } else {
        // Write regular data
        fputcsv($output, $data['headers']);
        foreach ($data['data'] as $row) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
    
} elseif ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    
    // Custom filename generation for specific sub-indicators
    $filename = '';
    if ($sub_indicator === '11.3.2.1') {
        $filename = 'sdg11_11.3.2_Library Visitors (Per Month)_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.3.2.2') {
        $filename = 'sdg11_11.3.2_Books/Publications Borrowed (Per Month)_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.3.5.1') {
        $filename = 'sdg11_11.3.5_General Summary_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.3.5.2') {
        $filename = 'sdg11_11.3.5_Campus Choir Performances_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.3.5.3') {
        $filename = 'sdg11_11.3.5_Campus Theater Group Performances_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.3.5.4') {
        $filename = 'sdg11_11.3.5_Campus Dance Group Performances_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.3.5.5') {
        $filename = 'sdg11_11.3.5_Campus Band Group Performances_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.1.1.1') {
        $filename = 'sdg11_11.5.1_11.5.1.1_Student Commuting Population Data_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.1.1.2') {
        $filename = 'sdg11_11.5.1_11.5.1.1_Student Commuting Percentage Distribution_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.1.2.1') {
        $filename = 'sdg11_11.5.1_11.5.1.2_Employee Commuting Population Data_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.1.2.2') {
        $filename = 'sdg11_11.5.1_11.5.1.2_Employee Commuting Percentage Distribution_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.1.2') {
        $filename = 'sdg11_11.5.1_11.5.1.2_Campus Population Commuting Practices_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.1.3') {
        $filename = 'sdg11_11.5.1_11.5.1.3_Campus Population Commuting Practices Percentages_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.5.1') {
        $filename = 'sdg11_11.5.5_Employee Housing Situation_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.5.2') {
        $filename = 'sdg11_11.5.5_Employee Housing Percentage Distribution_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.5.3') {
        $filename = 'sdg11_11.5.5_Employee PPA Summary and Details_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.6.1') {
        $filename = 'sdg11_11.5.6_Student Housing Situation_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.6.2') {
        $filename = 'sdg11_11.5.6_Student Housing Percentage Distribution_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.6.3') {
        $filename = 'sdg11_11.5.6_Student PPA Summary and Details_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.10') {
        $filename = 'sdg11_11.5.10_Build on Brownfield Sites_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.10.1') {
        $filename = 'sdg11_11.5.10_Build on Brownfield Sites Summary_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.10.2') {
        $filename = 'sdg11_11.5.10_Total Cost_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.5.10.3') {
        $filename = 'sdg11_11.5.10_Fund source_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.2.1.2') {
        $filename = 'SDG11_11.2.1_Pedestrian Paths on Campus_' . $year . '_' . $campus . '.xls';
    } elseif ($sub_indicator === '11.2.1.3') {
        $filename = 'SDG11_11.2.1_Campus Setting_' . $year . '_' . $campus . '.xls';
    } else {
        $filename = 'SDG11_' . $sub_indicator . '_' . $year . '_' . $campus . '.xls';
    }
    // Filename override: if campus is CSD, replace with ALL CAMPUSES
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus, '_ALL CAMPUSES', $filename);
    }
    
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    echo '<table border="1">';
    
    if (isset($data['details_only'])) {
        // For 11.1.1 - Only details, no summary
        echo '<tr>';
        foreach ($data['headers'] as $header) {
            echo '<th>' . $header . '</th>';
        }
        echo '</tr>';
        foreach ($data['details'] as $row) {
            echo '<tr>';
            foreach ($row as $value) {
                echo '<td>' . htmlspecialchars($value) . '</td>';
            }
            echo '</tr>';
        }
    } elseif (isset($data['summary'])) {
        // Write summary
        echo '<tr><td colspan="2">SDG 11 - ' . $sub_indicator . '</td></tr>';
        echo '<tr><th>Description</th><th>Total</th></tr>';
        echo '<tr><td>' . $data['summary']['description'] . '</td><td>' . $data['summary']['total'] . '</td></tr>';
        echo '<tr><td colspan="2"></td></tr>'; // Empty row
        
        // Write details
        echo '<tr><td colspan="' . count($data['headers']) . '">Details</td></tr>';
        echo '<tr>';
        foreach ($data['headers'] as $header) {
            echo '<th>' . $header . '</th>';
        }
        echo '</tr>';
        foreach ($data['details'] as $row) {
            echo '<tr>';
            foreach ($row as $value) {
                echo '<td>' . htmlspecialchars($value) . '</td>';
            }
            echo '</tr>';
        }
    } else {
        // Write regular data
        echo '<tr>';
        foreach ($data['headers'] as $header) {
            echo '<th>' . $header . '</th>';
        }
        echo '</tr>';
        foreach ($data['data'] as $row) {
            echo '<tr>';
            foreach ($row as $value) {
                echo '<td>' . htmlspecialchars($value) . '</td>';
            }
            echo '</tr>';
        }
    }
    
    echo '</table>';
}
?>
