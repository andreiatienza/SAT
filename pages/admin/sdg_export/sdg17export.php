<?php
session_start();
require_once '../../../process/server/conn.php';

// Check if user is logged in
if (!isset($_SESSION['campus'])) {
    die('Access denied');
}

// Get parameters
$format = $_GET['format'] ?? 'csv';
$sub_indicator = $_GET['sub_indicator'] ?? '';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? $_SESSION['campus'];

// Validate format
if (!in_array($format, ['csv', 'excel'])) {
    die('Invalid format');
}

// Validate sub-indicator
if (empty($sub_indicator)) {
    die('Sub-indicator is required');
}

// Function to combine and deduplicate SDG publication lists
function getCombinedPublicationList($conn, $year, $campusFilter = []) {
    // Build campus condition
    $campusCondition = '';
    if (!empty($campusFilter)) {
        if (count($campusFilter) > 1) {
            $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
            $campusCondition = "AND campus IN ($placeholders)";
        } else {
            $campusCondition = "AND campus = ?";
        }
    }
    
    // Get all individual campus publication lists
    $sql = "SELECT sdgs_publication_list 
            FROM tb_sdg_reports 
            WHERE sdg_ID = 17 AND created_year = ? 
            AND sdgs_publication_list IS NOT NULL 
            AND sdgs_publication_list != '' 
            AND sdgs_publication_list != 'N/A'
            $campusCondition";
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $allSdgs = [];
    
    while ($row = $result->fetch_assoc()) {
        $publicationList = $row['sdgs_publication_list'];
        
        // Split by common delimiters (comma, semicolon, newline, etc.)
        $sdgs = preg_split('/[,;\n\r]+/', $publicationList);
        
        foreach ($sdgs as $sdg) {
            $sdg = trim($sdg);
            if (!empty($sdg) && $sdg !== 'N/A') {
                // Extract SDG number (e.g., "SDG 1", "1", "SDG1" -> "1")
                if (preg_match('/SDG\s*(\d+)/i', $sdg, $matches)) {
                    $allSdgs[] = 'SDG ' . $matches[1];
                } elseif (preg_match('/^(\d+)$/', $sdg, $matches)) {
                    $allSdgs[] = 'SDG ' . $matches[1];
                } else {
                    $allSdgs[] = $sdg;
                }
            }
        }
    }
    $stmt->close();
    
    // Remove duplicates and sort
    $uniqueSdgs = array_unique($allSdgs);
    sort($uniqueSdgs, SORT_NATURAL);
    
    if (empty($uniqueSdgs)) {
        return 'No separate publications listed.';
    }
    
    return implode(', ', $uniqueSdgs);
}

// Function to calculate majority vote for publication status
function getMajorityPublicationStatus($conn, $year) {
    // Get all individual campus responses
    $sql = "SELECT campus, publications_per_sdgs 
            FROM tb_sdg_reports 
            WHERE sdg_ID = 17 AND created_year = ? 
            AND publications_per_sdgs IS NOT NULL 
            AND publications_per_sdgs != ''";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    $totalResponses = 0;
    
    while ($row = $result->fetch_assoc()) {
        $response = strtoupper(trim($row['publications_per_sdgs']));
        if ($response === 'YES' || $response === 'Y') {
            $yesCount++;
        } elseif ($response === 'NO' || $response === 'N') {
            $noCount++;
        }
        $totalResponses++;
    }
    $stmt->close();
    
    // Calculate majority
    if ($totalResponses == 0) {
        return 'N/A';
    }
    
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie - if equal, return Yes (as per requirement)
        return 'Yes';
    }
}

// Function to get majority education commitment status
function getMajorityEducationCommitmentStatus($conn, $year, $campusFilter = []) {
    $sql = "SELECT has_meaningful_sdg_commitment 
            FROM tb_education_pledges 
            WHERE sdg_ID = 17 AND created_year = ? 
            AND has_meaningful_sdg_commitment IS NOT NULL 
            AND has_meaningful_sdg_commitment != ''";
    
    // Add campus filtering if provided
    if (!empty($campusFilter)) {
        $campusPlaceholders = str_repeat('?,', count($campusFilter) - 1) . '?';
        $sql .= " AND campus IN ($campusPlaceholders)";
    }
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    $params = [$year];
    if (!empty($campusFilter)) {
        $params = array_merge($params, $campusFilter);
    }
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $yesCount = 0;
    $noCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $value = strtoupper(trim($row['has_meaningful_sdg_commitment']));
        if ($value === 'YES' || $value === 'Y') {
            $yesCount++;
        } elseif ($value === 'NO' || $value === 'N') {
            $noCount++;
        }
    }
    
    $stmt->close();
    
    // Majority voting logic: if majority says yes then yes, if majority says no then no
    // If tie, then yes. If 3 no and 2 yes then no.
    if ($yesCount > $noCount) {
        return 'Yes';
    } elseif ($noCount > $yesCount) {
        return 'No';
    } else {
        // Tie case - return Yes
        return 'Yes';
    }
}

// Function to get sub-indicator full name
function getSubIndicatorFullName($sub_indicator) {
    $sdgName = 'Partnerships for the Goals';
    $subIndicatorNames = [
        '17.1.1' => 'Research into Partnership for the Goals',
        '17.2.1' => 'Relationships with Regional NGOs and Government for SDG Policy',
        '17.2.2' => 'Cross-sectoral Dialogue About SDGs',
        '17.2.3' => 'International Collaboration – Data Gathering for SDG',
        '17.2.4' => 'Collaboration for SDG Best Practice',
        '17.2.5' => 'Collaboration with NGOs for SDGs',
        '17.3.1' => 'Publication of SDG Reports – Per SDG',
        '17.4.1' => 'Education for SDGs Commitment to Meaningful Education',
        '17.4.2' => 'Education for SDGs: Specific Courses on Sustainability',
        '17.4.3' => 'Education for SDGs in the Wider Community',
        '17.5.1' => 'Number of Local Partnerships',
        '17.5.2' => 'Number of International Partnerships'
    ];
    
    return 'SDG 17: ' . $sdgName . ' ' . $sub_indicator . ' - ' . ($subIndicatorNames[$sub_indicator] ?? $sub_indicator);
}

// Function to get data for specific sub-indicator
function getSubIndicatorData($conn, $sub_indicator, $year, $campus, $sessionCampus) {
    $data = [];
    
    // Handle campus filtering - convert campus groups to individual campuses
    $showAllCampuses = ($campus === 'CSD');
    $campusFilter = [];
    
    if (!$showAllCampuses) {
        if ($campus === 'PABLO_BORBON_CAMPUSES') {
            $campusFilter = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        } elseif ($campus === 'ALANGILAN_CAMPUSES') {
            $campusFilter = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        } else {
            $campusFilter = [$campus];
        }
    }
    
    // Helper function to create campus WHERE clause
    $createCampusWhere = function($campuses, $tableAlias = '') use ($showAllCampuses) {
        if ($showAllCampuses) {
            return "1=1"; // No campus filter
        }
        
        $campusColumn = $tableAlias ? "$tableAlias.campus" : "campus";
        
        if (count($campuses) > 1) {
            $placeholders = str_repeat('?,', count($campuses) - 1) . '?';
            return "$campusColumn IN ($placeholders)";
        } else {
            return "$campusColumn = ?";
        }
    };
    
    // Helper function to execute queries with proper parameter binding
    $executeQuery = function($conn, $sql, $additionalParams = []) use ($showAllCampuses, $campusFilter) {
        $stmt = $conn->prepare($sql);
        if ($showAllCampuses) {
            $params = $additionalParams;
        } else {
            $params = array_merge($campusFilter, $additionalParams);
        }
        if (!empty($params)) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result();
    };
    
    switch ($sub_indicator) {
        case '17.1.1':
            // Summary data - Research into Partnership for the Goals
            $campusWhereR = $createCampusWhere($campusFilter, 'r');
            $sql = "SELECT 
                        'Total number of research into partnership for the goals' as description,
                        SUM(rc.research_on_partnership_for_goals) as value
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 17 AND {$campusWhereR} AND rc.created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            // Summary data - Research co-authorship
            $sql2 = "SELECT 
                        'Total number of research co-authored with low/lower-middle income countries' as description,
                        SUM(rc.research_coauthored_with_lmic) as value
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 17 AND {$campusWhereR} AND rc.created_year = ?";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            $row2 = $result2->fetch_assoc();
            $data[] = $row2;
            
            // Detailed research data
            $sql3 = "SELECT 
                        r.title_of_research as title,
                        r.author,
                        r.year_of_publication,
                        r.total_citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 17 AND {$campusWhereR} AND rc.created_year = ? 
                    AND (rc.research_on_partnership_for_goals > 0 OR rc.research_coauthored_with_lmic > 0)";
            
            $result3 = $executeQuery($conn, $sql3, [$year]);
            
            while ($row3 = $result3->fetch_assoc()) {
                $data[] = [
                    'description' => 'Research: ' . $row3['title'],
                    'value' => $row3['total_citations'],
                    'details' => 'Author: ' . $row3['author'] . ', Year: ' . $row3['year_of_publication'],
                    'fund_source' => ''
                ];
            }
            
            // PPA Details (filter on tb_ppa_details campus)
            $campusWherePD = $createCampusWhere($campusFilter, 'pd');
            $sql4 = "SELECT 
                        pd.title,
                        pd.short_description as description,
                        pd.total_cost as cost,
                        pd.fund_source
                    FROM tb_ppa_details pd
                    WHERE {$campusWherePD} AND pd.created_year = ? AND pd.subindicator_no = '17.1.1'";
            
            $result4 = $executeQuery($conn, $sql4, [$year]);
            
            while ($row4 = $result4->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row4['title'],
                    'value' => $row4['cost'],
                    'details' => $row4['description'],
                    'fund_source' => $row4['fund_source']
                ];
            }
            break;
            
        case '17.2.1':
            // Summary data - SDG Involvement
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of SDG involvement' as description,
                        SUM(total_sdg_involve) as value
                    FROM tb_involvement
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            // PPA Details
            $sql2 = "SELECT 
                        policy_title as title,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_involvement_content
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '17.2.2':
            // Summary data - Cross-sectoral Dialogue
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of cross-sectoral dialogue' as description,
                        SUM(total_cross_sectoral_sdg_dialogue) as value
                    FROM tb_ppa_contents
                    WHERE subindicator_no = '17.2.2' AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            // PPA Details
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '17.2.2'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '17.2.3':
            // Summary data - International Collaboration
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of international collaboration' as description,
                        SUM(total_international_collaboration_sdg_data) as value
                    FROM tb_ppa_contents
                    WHERE subindicator_no = '17.2.3' AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            // PPA Details
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '17.2.3'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '17.2.4':
            // Summary data - Best Practices
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of international collaboration on best practices' as description,
                        SUM(total_inter_collab_best_prac) as value
                    FROM tb_ppa_contents
                    WHERE subindicator_no = '17.2.4' AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            // PPA Details
            $sql2 = "SELECT 
                        title,
                        short_description as description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE {$campusWhere} AND created_year = ? AND subindicator_no = '17.2.4'";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '17.2.5':
            // Summary data - NGO Collaboration
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of NGO collaboration' as description,
                        SUM(total_sdg_ngos_collaboration) as value
                    FROM tb_collaboration
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            // Additional summary data
            $sql2 = "SELECT 
                        'Total number of volunteering programmes' as description,
                        SUM(total_volunteering_programmes) as value
                    FROM tb_collaboration
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            $row2 = $result2->fetch_assoc();
            $data[] = $row2;
            
            $sql3 = "SELECT 
                        'Total number of research programmes' as description,
                        SUM(total_research_programmes) as value
                    FROM tb_collaboration
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result3 = $executeQuery($conn, $sql3, [$year]);
            $row3 = $result3->fetch_assoc();
            $data[] = $row3;
            
            $sql4 = "SELECT 
                        'Total number of educational resources' as description,
                        SUM(total_educational_resources) as value
                    FROM tb_collaboration
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result4 = $executeQuery($conn, $sql4, [$year]);
            $row4 = $result4->fetch_assoc();
            $data[] = $row4;
            
            // PPA Details
            $sql5 = "SELECT 
                        title_ppa as title,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_collaboration_content
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result5 = $executeQuery($conn, $sql5, [$year]);
            
            while ($row5 = $result5->fetch_assoc()) {
                $data[] = [
                    'description' => 'PPA: ' . $row5['title'],
                    'value' => $row5['cost'],
                    'details' => $row5['description'],
                    'fund_source' => $row5['fund_source']
                ];
            }
            break;
            
        case '17.2.5.collaboration':
            // Collaboration with NGOs for SDGs - Statistics only
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of NGO collaboration' as description,
                        SUM(total_sdg_ngos_collaboration) as value
                    FROM tb_collaboration
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            $sql2 = "SELECT 
                        'Total number of volunteering programmes' as description,
                        SUM(total_volunteering_programmes) as value
                    FROM tb_collaboration
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            $row2 = $result2->fetch_assoc();
            $data[] = $row2;
            
            $sql3 = "SELECT 
                        'Total number of research programmes' as description,
                        SUM(total_research_programmes) as value
                    FROM tb_collaboration
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result3 = $executeQuery($conn, $sql3, [$year]);
            $row3 = $result3->fetch_assoc();
            $data[] = $row3;
            
            $sql4 = "SELECT 
                        'Total number of educational resources' as description,
                        SUM(total_educational_resources) as value
                    FROM tb_collaboration
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result4 = $executeQuery($conn, $sql4, [$year]);
            $row4 = $result4->fetch_assoc();
            $data[] = $row4;
            break;
            
        case '17.2.5.ppa':
            // PPA Details - Policy Details only
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title_ppa as title,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_collaboration_content
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '17.3.1':
            // Summary data - SDG Reports (using majority voting)
            $majorityStatus = getMajorityPublicationStatus($conn, $year);
            $data[] = [
                'description' => 'Does your campus have separate publications per SDGs?',
                'value' => $majorityStatus
            ];
            break;
            
        case '17.3.1-main':
            // Summary data - SDG Reports (main table using majority voting)
            $majorityStatus = getMajorityPublicationStatus($conn, $year);
            $data[] = [
                'description' => 'Does your campus have separate publications per SDGs?',
                'value' => $majorityStatus
            ];
            break;
            
        case '17.3.1-separate':
            // Summary data - SDGs with separate publications (using combined list)
            $combinedList = getCombinedPublicationList($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'SDGs with separate publications',
                'value' => $combinedList
            ];
            break;
            
        case '17.4.1':
            // Summary data - Education Commitment (using majority voting with campus filtering)
            $majorityStatus = getMajorityEducationCommitmentStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus have a commitment to meaningful education around the SDGs that is relevant and applicable to all students?',
                'value' => $majorityStatus
            ];
            break;
            
        case '17.4.1-main':
            // Summary data - Education Commitment (main table using majority voting with campus filtering)
            $majorityStatus = getMajorityEducationCommitmentStatus($conn, $year, $campusFilter);
            $data[] = [
                'description' => 'Does your campus have a commitment to meaningful education around the SDGs that is relevant and applicable to all students?',
                'value' => $majorityStatus
            ];
            break;
            
        case '17.4.1-ppas':
            // Summary data - PPAs implemented in accordance with the commitment
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of PPAs implemented in accordance with the commitment' as description,
                        SUM(total_ppa) as value
                    FROM tb_education_pledges
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            break;
            
        case '17.4.2':
            // Summary data - Sustainability Courses
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Does your campus offer specific courses on sustainability?' as description,
                        COALESCE(NULLIF(offers_sustainability_courses, ''), 'N/A') as value
                    FROM tb_specific_course
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            break;
            
        case '17.4.2-main':
            // Summary data - Sustainability Courses (main table)
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Does your campus offer specific courses on sustainability?' as description,
                        COALESCE(NULLIF(offers_sustainability_courses, ''), 'N/A') as value
                    FROM tb_specific_course
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            break;
            
        case '17.4.2-courses':
            // Summary data - PPA Details only (removed total courses count)
            $campusWhere = $createCampusWhere($campusFilter);
            
            // Course Details
            $sql = "SELECT 
                        course_title as title,
                        course_type,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_specific_course_content
                    WHERE created_year = ?";
            
            $stmt = $conn->prepare($sql);
            if (!empty([$year])) {
                $stmt->bind_param("s", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'description' => 'Course: ' . $row['title'],
                    'value' => $row['cost'],
                    'details' => 'Type: ' . $row['course_type'] . ', Description: ' . $row['description'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '17.4.3':
            // Summary data - Wider Community
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total community outreach activities' as description,
                        SUM(community_outreach_activities) as value
                    FROM tb_ppa_wider_community
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            $sql2 = "SELECT 
                        'Total alumni outreach activities' as description,
                        SUM(alumni_outreach_activities) as value
                    FROM tb_ppa_wider_community
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            $row2 = $result2->fetch_assoc();
            $data[] = $row2;
            
            $sql3 = "SELECT 
                        'Total local residents outreach activities' as description,
                        SUM(local_residents_outreach_activities) as value
                    FROM tb_ppa_wider_community
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result3 = $executeQuery($conn, $sql3, [$year]);
            $row3 = $result3->fetch_assoc();
            $data[] = $row3;
            
            $sql4 = "SELECT 
                        'Total displaced people outreach activities' as description,
                        SUM(displaced_people_outreach_activities) as value
                    FROM tb_ppa_wider_community
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result4 = $executeQuery($conn, $sql4, [$year]);
            $row4 = $result4->fetch_assoc();
            $data[] = $row4;
            
            // Partnership Details
            $sql5 = "SELECT 
                        title_partnership as title,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_wider_community_contents
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result5 = $executeQuery($conn, $sql5, [$year]);
            
            while ($row5 = $result5->fetch_assoc()) {
                $data[] = [
                    'description' => 'Partnership: ' . $row5['title'],
                    'value' => $row5['cost'],
                    'details' => $row5['description'],
                    'fund_source' => $row5['fund_source']
                ];
            }
            break;
            
        case '17.4.3.education':
            // Education for SDGs in the Wider Community - Statistics only
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total community outreach activities' as description,
                        SUM(community_outreach_activities) as value
                    FROM tb_ppa_wider_community
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            $sql2 = "SELECT 
                        'Total alumni outreach activities' as description,
                        SUM(alumni_outreach_activities) as value
                    FROM tb_ppa_wider_community
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            $row2 = $result2->fetch_assoc();
            $data[] = $row2;
            
            $sql3 = "SELECT 
                        'Total local residents outreach activities' as description,
                        SUM(local_residents_outreach_activities) as value
                    FROM tb_ppa_wider_community
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result3 = $executeQuery($conn, $sql3, [$year]);
            $row3 = $result3->fetch_assoc();
            $data[] = $row3;
            
            $sql4 = "SELECT 
                        'Total displaced people outreach activities' as description,
                        SUM(displaced_people_outreach_activities) as value
                    FROM tb_ppa_wider_community
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result4 = $executeQuery($conn, $sql4, [$year]);
            $row4 = $result4->fetch_assoc();
            $data[] = $row4;
            break;
            
        case '17.4.3.ppa':
            // PPA Details - Partnership Details only
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        title_partnership as title,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_ppa_wider_community_contents
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cost' => $row['cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '17.5.1':
            // Summary data - Local Partnerships
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of local partnerships' as description,
                        SUM(total_local_partnership) as value
                    FROM tb_local_partner
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            // Partnership Details
            $sql2 = "SELECT 
                        title_partnership as title,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_local_partner_content
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'Partnership: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        case '17.5.2':
            // Summary data - International Partnerships
            $campusWhere = $createCampusWhere($campusFilter);
            $sql = "SELECT 
                        'Total number of international partnerships' as description,
                        SUM(total_inter_partner) as value
                    FROM tb_inter_partner
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result = $executeQuery($conn, $sql, [$year]);
            $row = $result->fetch_assoc();
            $data[] = $row;
            
            // Partnership Details
            $sql2 = "SELECT 
                        title_partnership as title,
                        description,
                        total_cost as cost,
                        fund_source
                    FROM tb_inter_partner_content
                    WHERE sdg_ID = 17 AND {$campusWhere} AND created_year = ?";
            
            $result2 = $executeQuery($conn, $sql2, [$year]);
            
            while ($row2 = $result2->fetch_assoc()) {
                $data[] = [
                    'description' => 'Partnership: ' . $row2['title'],
                    'value' => $row2['cost'],
                    'details' => $row2['description'],
                    'fund_source' => $row2['fund_source']
                ];
            }
            break;
            
        default:
            $data[] = ['description' => 'No data available for this sub-indicator', 'value' => 0];
    }
    
    return $data;
}

// Get data
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campus, $_SESSION['campus']);

// Set headers based on format
if ($format === 'csv') {
    header('Content-Type: text/csv');
    // Remove -main, -separate, -ppas, and -courses suffixes from filename
    $displaySubIndicator = str_replace(['-main', '-separate', '-ppas', '-courses'], '', $sub_indicator);
    $filename = 'SDG17_' . $displaySubIndicator . '_' . $year . '_' . $campus . '.csv';
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus . '.csv', '_ALL CAMPUSES.csv', $filename);
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    
    // Determine the appropriate header based on sub-indicator
    $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    if ($sub_indicator === '17.1.1') {
        $detailsHeader = ['Title', 'Author', 'Year of Publication', 'Total Citations'];
    } elseif ($sub_indicator === '17.3.1' || $sub_indicator === '17.3.1-main' || $sub_indicator === '17.4.1' || $sub_indicator === '17.4.1-main' || $sub_indicator === '17.4.2' || $sub_indicator === '17.4.2-main') {
        $detailsHeader = ['Question', 'Answer'];
    } elseif ($sub_indicator === '17.3.1-separate' || $sub_indicator === '17.4.1-ppas') {
        $detailsHeader = ['Description', 'Response'];
    } elseif ($sub_indicator === '17.4.2-courses') {
        $detailsHeader = ['Title of the PPA', 'Course Type', 'Short Description', 'Total Cost', 'Fund Source'];
    } elseif ($sub_indicator === '17.4.2') {
        $detailsHeader = ['Course Title', 'Course Type', 'Description', 'Cost', 'Fund Source'];
    } elseif ($sub_indicator === '17.4.3.education') {
        $detailsHeader = ['Description', 'Value'];
    } elseif ($sub_indicator === '17.4.3.ppa') {
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    } elseif ($sub_indicator === '17.2.5.collaboration') {
        $detailsHeader = ['Description', 'Value'];
    } elseif ($sub_indicator === '17.2.5.ppa') {
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    }
    
    // Write header row
    fputcsv($output, $detailsHeader);
    
    // Write data rows
    $hasData = false;
    foreach ($data as $row) {
        if ($sub_indicator === '17.1.1' && isset($row['description']) && strpos($row['description'], 'Research: ') === 0) {
            $title = str_replace('Research: ', '', $row['description']);
            $details = $row['details'];
            preg_match('/Author: (.+?), Year: (.+)/', $details, $matches);
            $author = $matches[1] ?? '';
            $yearPub = $matches[2] ?? '';
            fputcsv($output, [$title, $author, $yearPub, $row['value']]);
            $hasData = true;
        } elseif (($sub_indicator === '17.3.1' || $sub_indicator === '17.3.1-main') && isset($row['description']) && (strpos($row['description'], 'Does your campus have') === 0)) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (($sub_indicator === '17.4.1' || $sub_indicator === '17.4.1-main') && isset($row['description']) && (strpos($row['description'], 'Does your campus have') === 0)) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (($sub_indicator === '17.4.2' || $sub_indicator === '17.4.2-main') && isset($row['description']) && (strpos($row['description'], 'Does your campus offer') === 0)) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif (($sub_indicator === '17.3.1-separate' || $sub_indicator === '17.4.1-ppas') && isset($row['description']) && (strpos($row['description'], 'SDGs with') === 0 || strpos($row['description'], 'Total number of PPAs') === 0)) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif ($sub_indicator === '17.4.2-courses' && isset($row['description']) && strpos($row['description'], 'Course: ') === 0) {
            $title = str_replace('Course: ', '', $row['description']);
            $details = $row['details'];
            preg_match('/Type: (.*?), Description: (.*)/', $details, $matches);
            $type = $matches[1] ?? '';
            $desc = $matches[2] ?? '';
            fputcsv($output, [$title, $type, $desc, $row['value'], $row['fund_source']]);
            $hasData = true;
        } elseif ($sub_indicator === '17.4.2' && isset($row['description']) && strpos($row['description'], 'Course: ') === 0) {
            $title = str_replace('Course: ', '', $row['description']);
            $details = $row['details'];
            preg_match('/Type: (.*?), Description: (.*)/', $details, $matches);
            $type = $matches[1] ?? '';
            $desc = $matches[2] ?? '';
            fputcsv($output, [$title, $type, $desc, $row['value'], $row['fund_source']]);
            $hasData = true;
        } elseif (isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
            $title = str_replace('PPA: ', '', $row['description']);
            fputcsv($output, [$title, $row['details'], $row['value'], $row['fund_source']]);
            $hasData = true;
        } elseif (isset($row['description']) && strpos($row['description'], 'Partnership: ') === 0) {
            $title = str_replace('Partnership: ', '', $row['description']);
            fputcsv($output, [$title, $row['details'], $row['value'], $row['fund_source']]);
            $hasData = true;
        } elseif ($sub_indicator === '17.4.3.education' && isset($row['description']) && isset($row['value'])) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif ($sub_indicator === '17.4.3.ppa' && isset($row['title']) && isset($row['description'])) {
            fputcsv($output, [$row['title'], $row['description'], $row['cost'], $row['fund_source']]);
            $hasData = true;
        } elseif ($sub_indicator === '17.2.5.collaboration' && isset($row['description']) && isset($row['value'])) {
            fputcsv($output, [$row['description'], $row['value']]);
            $hasData = true;
        } elseif ($sub_indicator === '17.2.5.ppa' && isset($row['title']) && isset($row['description'])) {
            fputcsv($output, [$row['title'], $row['description'], $row['cost'], $row['fund_source']]);
            $hasData = true;
        }
    }
    
    // If no data available, add a single row indicating this
    if (!$hasData) {
        if ($sub_indicator === '17.1.1') {
            fputcsv($output, ['No research data available', '', '', '']);
        } elseif ($sub_indicator === '17.3.1' || $sub_indicator === '17.3.1-main' || $sub_indicator === '17.3.1-separate' || $sub_indicator === '17.4.1' || $sub_indicator === '17.4.1-main' || $sub_indicator === '17.4.1-ppas' || $sub_indicator === '17.4.2' || $sub_indicator === '17.4.2-main') {
            fputcsv($output, ['No data available', '']);
        } elseif ($sub_indicator === '17.4.2-courses') {
            fputcsv($output, ['No course data available', '', '', '', '']);
        } elseif ($sub_indicator === '17.4.2') {
            fputcsv($output, ['No course data available', '', '', '', '']);
        } else {
            fputcsv($output, ['No PPA data available', '', '', '']);
        }
    }
    
    fclose($output);

} elseif ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    // Remove -main, -separate, -ppas, and -courses suffixes from filename
    $displaySubIndicator = str_replace(['-main', '-separate', '-ppas', '-courses'], '', $sub_indicator);
    $filename = 'SDG17_' . $displaySubIndicator . '_' . $year . '_' . $campus . '.xls';
    if ($campus === 'CSD') {
        $filename = str_replace('_' . $campus . '.xls', '_ALL CAMPUSES.xls', $filename);
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo '<table border="1">';
    
    // Determine the appropriate header based on sub-indicator
    $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    if ($sub_indicator === '17.1.1') {
        $detailsHeader = ['Title', 'Author', 'Year of Publication', 'Total Citations'];
    } elseif ($sub_indicator === '17.3.1' || $sub_indicator === '17.3.1-main' || $sub_indicator === '17.4.1' || $sub_indicator === '17.4.1-main' || $sub_indicator === '17.4.2' || $sub_indicator === '17.4.2-main') {
        $detailsHeader = ['Question', 'Answer'];
    } elseif ($sub_indicator === '17.3.1-separate' || $sub_indicator === '17.4.1-ppas') {
        $detailsHeader = ['Description', 'Response'];
    } elseif ($sub_indicator === '17.4.2-courses') {
        $detailsHeader = ['Title of the PPA', 'Course Type', 'Short Description', 'Total Cost', 'Fund Source'];
    } elseif ($sub_indicator === '17.4.2') {
        $detailsHeader = ['Course Title', 'Course Type', 'Description', 'Cost', 'Fund Source'];
    } elseif ($sub_indicator === '17.4.3.education') {
        $detailsHeader = ['Description', 'Value'];
    } elseif ($sub_indicator === '17.4.3.ppa') {
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    } elseif ($sub_indicator === '17.2.5.collaboration') {
        $detailsHeader = ['Description', 'Value'];
    } elseif ($sub_indicator === '17.2.5.ppa') {
        $detailsHeader = ['Title', 'Description', 'Cost', 'Fund Source'];
    }
    
    // Write header row
    echo '<tr>';
    foreach ($detailsHeader as $h) echo '<th>' . htmlspecialchars($h) . '</th>';
    echo '</tr>';
    
    // Write data rows
    $hasData = false;
    foreach ($data as $row) {
        if ($sub_indicator === '17.1.1' && isset($row['description']) && strpos($row['description'], 'Research: ') === 0) {
            $title = str_replace('Research: ', '', $row['description']);
            $details = $row['details'];
            preg_match('/Author: (.+?), Year: (.+)/', $details, $matches);
            $author = $matches[1] ?? '';
            $yearPub = $matches[2] ?? '';
            echo '<tr>';
            echo '<td>' . htmlspecialchars($title) . '</td>';
            echo '<td>' . htmlspecialchars($author) . '</td>';
            echo '<td>' . htmlspecialchars($yearPub) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (($sub_indicator === '17.3.1' || $sub_indicator === '17.3.1-main') && isset($row['description']) && (strpos($row['description'], 'Does your campus have') === 0)) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (($sub_indicator === '17.4.1' || $sub_indicator === '17.4.1-main') && isset($row['description']) && (strpos($row['description'], 'Does your campus have') === 0)) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (($sub_indicator === '17.4.2' || $sub_indicator === '17.4.2-main') && isset($row['description']) && (strpos($row['description'], 'Does your campus offer') === 0)) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (($sub_indicator === '17.3.1-separate' || $sub_indicator === '17.4.1-ppas') && isset($row['description']) && (strpos($row['description'], 'SDGs with') === 0 || strpos($row['description'], 'Total number of PPAs') === 0)) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '17.4.2-courses' && isset($row['description']) && strpos($row['description'], 'Course: ') === 0) {
            $title = str_replace('Course: ', '', $row['description']);
            $details = $row['details'];
            preg_match('/Type: (.*?), Description: (.*)/', $details, $matches);
            $type = $matches[1] ?? '';
            $desc = $matches[2] ?? '';
            echo '<tr>';
            echo '<td>' . htmlspecialchars($title) . '</td>';
            echo '<td>' . htmlspecialchars($type) . '</td>';
            echo '<td>' . htmlspecialchars($desc) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '17.4.2' && isset($row['description']) && strpos($row['description'], 'Course: ') === 0) {
            $title = str_replace('Course: ', '', $row['description']);
            $details = $row['details'];
            preg_match('/Type: (.*?), Description: (.*)/', $details, $matches);
            $type = $matches[1] ?? '';
            $desc = $matches[2] ?? '';
            echo '<tr>';
            echo '<td>' . htmlspecialchars($title) . '</td>';
            echo '<td>' . htmlspecialchars($type) . '</td>';
            echo '<td>' . htmlspecialchars($desc) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (isset($row['description']) && strpos($row['description'], 'PPA: ') === 0) {
            $title = str_replace('PPA: ', '', $row['description']);
            echo '<tr>';
            echo '<td>' . htmlspecialchars($title) . '</td>';
            echo '<td>' . htmlspecialchars($row['details']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif (isset($row['description']) && strpos($row['description'], 'Partnership: ') === 0) {
            $title = str_replace('Partnership: ', '', $row['description']);
            echo '<tr>';
            echo '<td>' . htmlspecialchars($title) . '</td>';
            echo '<td>' . htmlspecialchars($row['details']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '17.4.3.education' && isset($row['description']) && isset($row['value'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '17.4.3.ppa' && isset($row['title']) && isset($row['description'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['title']) . '</td>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['cost']) . '</td>';
            echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '17.2.5.collaboration' && isset($row['description']) && isset($row['value'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['value']) . '</td>';
            echo '</tr>';
            $hasData = true;
        } elseif ($sub_indicator === '17.2.5.ppa' && isset($row['title']) && isset($row['description'])) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['title']) . '</td>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td>' . htmlspecialchars($row['cost']) . '</td>';
            echo '<td>' . htmlspecialchars($row['fund_source']) . '</td>';
            echo '</tr>';
            $hasData = true;
        }
    }
    
    // If no data available, add a single row indicating this
    if (!$hasData) {
        echo '<tr>';
        if ($sub_indicator === '17.1.1') {
            echo '<td colspan="4" style="text-align: center;">No research data available</td>';
        } elseif ($sub_indicator === '17.3.1' || $sub_indicator === '17.3.1-main' || $sub_indicator === '17.3.1-separate' || $sub_indicator === '17.4.1' || $sub_indicator === '17.4.1-main' || $sub_indicator === '17.4.1-ppas' || $sub_indicator === '17.4.2' || $sub_indicator === '17.4.2-main') {
            echo '<td colspan="2" style="text-align: center;">No data available</td>';
        } elseif ($sub_indicator === '17.4.2-courses') {
            echo '<td colspan="5" style="text-align: center;">No course data available</td>';
        } elseif ($sub_indicator === '17.4.2') {
            echo '<td colspan="5" style="text-align: center;">No course data available</td>';
        } else {
            echo '<td colspan="4" style="text-align: center;">No PPA data available</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
}

$conn->close();
?>
