<?php
ob_start(); // Start output buffering to prevent "headers already sent" error
session_start();



// Check if user is logged in and is admin
if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus']) || $_SESSION['campus'] !== 'CSD') {
    header('Location: ../../../index.php');
    exit();
}

// Set current page for sidebar
$current_page = 'lockdata.php';

// Update last activity time to prevent session timeout
$_SESSION['last_activity'] = time();

require_once '../../process/server/conn.php';
require_once '../../process/helpers/activity_logger.php';

// Create indicator_locks table if it doesn't exist
$create_table_sql = "
CREATE TABLE IF NOT EXISTS indicator_locks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    indicator VARCHAR(20) NOT NULL,
    campus VARCHAR(100) NOT NULL,
    year VARCHAR(4) NOT NULL,
    is_locked TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_indicator_campus_year (indicator, campus, year)
)";

$conn->query($create_table_sql);

// Get filter parameters
$selected_campus = $_GET['campus'] ?? $_POST['campus'] ?? 'All Campus';
$selected_year = $_GET['year'] ?? $_POST['year'] ?? date('Y');
$selected_sdg = $_GET['sdg'] ?? $_POST['sdg'] ?? 'All SDGs';

// Define all campuses (excluding CSD)
$all_campuses = [
    'ABOITIZ-LIMA',
    'ALANGILAN',
    'ARASOF-NASUGBU',
    'JPLPC-MALVAR',
    'LEMERY',
    'LIPA',
    'PABLO BORBON',
    'ROSARIO',
    'SAN JUAN',
    'LOBO',
    'MABINI',
    'BALAYAN'
];

// Get campuses that have lock records
$campuses_sql = "SELECT DISTINCT campus FROM indicator_locks WHERE campus != 'CSD' ORDER BY campus";
$campuses_result = $conn->query($campuses_sql);
$campuses_with_locks = [];
while ($row = $campuses_result->fetch_assoc()) {
    $campuses_with_locks[] = $row['campus'];
}

// Merge all campuses with those that have locks, removing duplicates
$campuses = array_unique(array_merge($all_campuses, $campuses_with_locks));
sort($campuses);

// Handle lock/unlock actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Set content type for JSON response
    header('Content-Type: application/json');
    
    try {
        // Log request for debugging
        error_log("Lock data request: " . json_encode($_POST));
        
        if (!isset($_POST['action']) || !isset($_POST['campus']) || !isset($_POST['year'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
            exit();
        }
        
        if (!in_array($_POST['action'], ['lock', 'unlock'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit();
        }
        // Get user information for logging
        $user_id = $_SESSION['sr_code'] ?? 'unknown';
        $user_name = $_SESSION['name'] ?? 'Unknown User';
        $user_type = 'CSD'; // Since only CSD can access this page
        $office_name = null;
        
        $action = $_POST['action'];
        $campus = $_POST['campus'];
        $year = $_POST['year'];
        
        // Handle SDG-level locking
        if (isset($_POST['sdg_number'])) {
            $sdg_number = $_POST['sdg_number'];
            
            // Validate SDG number
            if (!is_numeric($sdg_number) || $sdg_number < 1 || $sdg_number > 17) {
                echo json_encode(['success' => false, 'message' => 'Invalid SDG number']);
                exit();
            }
            
            // Define the indicators array here since it's needed for SDG processing
            $indicators = [
                '1.2.1' => 'SDG 1.2.1 - Tuition assistance',
                '1.3.1' => 'SDG 1.3.1 - Admission Target of Low-Income Students',
                '1.3.3' => 'SDG 1.3.3 - Financial Aid Programs',
                '1.3.4' => 'SDG 1.3.4 - Student Support Services',
                '1.3.5' => 'SDG 1.3.5 - Emergency Financial Assistance',
                '2.3.1' => 'SDG 2.3.1 - Proportion of students who experience hunger',
                '2.3.3' => 'SDG 2.3.3 - Proportion of employees who experience hunger',
                '3.2.4' => 'SDG 3.2.4 - Mental Health Services',
                '3.2.5' => 'SDG 3.2.5 - Substance Abuse Prevention',
                '3.2.6' => 'SDG 3.2.6 - Health Education Programs',
                '4.3.5' => 'SDG 4.3.5 - Lifelong Learning Programs',
                '4.4.1' => 'SDG 4.4.1 - Skills Development Programs',
                '5.2.1' => 'SDG 5.2.1 - Proportion of First-Generation Female Students',
                '5.3.4' => 'SDG 5.3.4 - Women\'s Access Schemes (Internal/External)',
                '5.3.5' => 'SDG 5.3.5 - Women\'s Application in Underrepresented Subjects',
                '5.6.5' => 'SDG 5.6.5 - Solo parent',
                '5.7.6.1' => 'SDG 5.7.6.1 - Students Abuse',
                '5.7.6.2' => 'SDG 5.7.6.2 - Employees Abuse',
                '6.1.1' => 'SDG 6.1.1 - Research on clean water and sanitation',
                '6.2.1' => 'SDG 6.2.1 - Water consumption tracking',
                '6.2.2' => 'SDG 6.2.2 - Water consumption per capita',
                '6.3.1' => 'SDG 6.3.1 - Wastewater treatment',
                '6.3.2' => 'SDG 6.3.2 - Preventing water system pollution',
                '6.3.3' => 'SDG 6.3.3 - Free drinking water provided',
                '6.3.4' => 'SDG 6.3.4 - Water-conscious building standards',
                '6.3.5' => 'SDG 6.3.5 - Water-conscious planting',
                '6.4.1' => 'SDG 6.4.1 - Water reuse policy',
                '6.4.2' => 'SDG 6.4.2 - Water reuse measurement',
                '6.5.1' => 'SDG 6.5.1 - Water management educational opportunities',
                '6.5.2' => 'SDG 6.5.2 - Promoting conscious water usage',
                '6.5.3' => 'SDG 6.5.3 - Off-campus water conservation support',
                '6.5.4' => 'SDG 6.5.4 - Sustainable water extraction on campus',
                '6.5.5' => 'SDG 6.5.5 - Cooperation on water security',
                '7.5.1' => 'SDG 7.5.1 - Number of students with access to electricity',
                '7.5.2' => 'SDG 7.5.2 - Number of employees with access to electricity',
                '8.2.2' => 'SDG 8.2.2 - Employee benefits',
                '8.2.3' => 'SDG 8.2.3 - Employment practice union',
                '8.3.1' => 'SDG 8.3.1 - Employee population',
                '8.4.1' => 'SDG 8.4.1 - Proportion of OJT students',
                '9.4.1' => 'SDG 9.4.1 - Proportion of students with access to the Internet',
                '9.4.2' => 'SDG 9.4.2 - Proportion of employees with access to the Internet',
                '10.3.1' => 'SDG 10.3.1 - Proportion of students with disabilities',
                '10.3.2' => 'SDG 10.3.2 - Proportion of employees with disabilities',
                '10.4.1' => 'SDG 10.4.1 - Proportion of students who belong to IPs',
                '10.4.2' => 'SDG 10.4.2 - Proportion of employees who belong to IPs',
                '10.5.1' => 'SDG 10.5.1 - Proportion of students who are member of LGBTQIA+ group',
                '10.5.2' => 'SDG 10.5.2 - Proportion of employees who are member of LGBTQIA+ group',
                '10.6.1' => 'SDG 10.6.1 - Proportion of students based on religion',
                '10.6.2' => 'SDG 10.6.2 - Proportion of employees based on religion',
                '10.7.1' => 'SDG 10.7.1 - Proportion of refugee students',
                '10.7.2' => 'SDG 10.7.2 - Proportion of refugee employees',
                '11.5.1.1' => 'SDG 11.5.1.1 - Student commuting practices',
                '11.5.1.2' => 'SDG 11.5.1.2 - Employee commuting practices',
                '11.5.1.3' => 'SDG 11.5.1.3 - Campus population commuting practices',
                '11.5.5' => 'SDG 11.5.5 - Affordable housing for employees',
                '11.5.6' => 'SDG 11.5.6 - Affordable housing for students',
                '12.1.1' => 'SDG 12.1.1 - Research on responsible consumption and production',
                '12.2.1' => 'SDG 12.2.1 - Ethical sourcing policy',
                '12.2.2' => 'SDG 12.2.2 - Policy waste disposal - hazardous materials',
                '12.2.3' => 'SDG 12.2.3 - Policy waste disposal - landfill policy',
                '12.2.4' => 'SDG 12.2.4 - Policy for minimization of plastic use',
                '12.2.5' => 'SDG 12.2.5 - Policy for minimization of disposable items',
                '12.2.6' => 'SDG 12.2.6 - Disposable policy: extensions to services',
                '12.2.7' => 'SDG 12.2.7 - Minimization policies extended to suppliers',
                '12.3.1' => 'SDG 12.3.1 - Waste tracking',
                '12.4.1' => 'SDG 12.4.1 - Sustainable procurement',
                '12.5.1' => 'SDG 12.5.1 - Food waste',
                '12.5.2' => 'SDG 12.5.2 - Food concessionaires',
                '12.6.1' => 'SDG 12.6.1 - Responsible consumption and production in the community',
                '13.4.3' => 'SDG 13.4.3 - Proportion of students living in disaster prone area',
                '13.4.4' => 'SDG 13.4.4 - Proportion of employees living in disaster prone area',
                '14.1.1' => 'SDG 14.1.1 - Research on life below water',
                '14.2.1' => 'SDG 14.2.1 - Fresh-water ecosystems (community outreach)',
                '14.2.2' => 'SDG 14.2.2 - Sustainable fisheries (community outreach)',
                '14.2.3' => 'SDG 14.2.3 - Overfishing (community outreach)',
                '14.3.1' => 'SDG 14.3.1 - Conservation and sustainable utilization of the oceans (events)',
                '14.3.2' => 'SDG 14.3.2 - Food from aquatic ecosystems (policy)',
                '14.3.3' => 'SDG 14.3.3 - Maintain ecosystems and their biodiversity (direct work)',
                '14.3.4' => 'SDG 14.3.4 - Technologies towards aquatic ecosystem damage prevention (direct work)',
                '14.4.1' => 'SDG 14.4.1 - Water discharge guidelines and standards',
                '14.4.2' => 'SDG 14.4.2 - Action plan to reducing plastic waste',
                '14.4.3' => 'SDG 14.4.3 - Reducing marine pollution (policy)',
                '14.5.1' => 'SDG 14.5.1 - Minimizing alteration of aquatic ecosystems (plan)',
                '14.5.2' => 'SDG 14.5.2 - Monitoring the health of aquatic ecosystems',
                '14.5.3' => 'SDG 14.5.3 - Programmes towards good aquatic stewardship practices',
                '14.5.4' => 'SDG 14.5.4 - Collaboration for shared aquatic ecosystems',
                '14.5.5' => 'SDG 14.5.5 - Watershed management strategy',
                '15.2.1.1' => 'SDG 15.2.1.1 - Students gardening space',
                '15.2.1.2' => 'SDG 15.2.1.2 - Employees gardening space',
                '16.2.2' => 'SDG 16.2.2 - Students\' organizations',
                '16.4.1' => 'SDG 16.4.1 - Number of students that are in need of legal assistance',
                '16.4.2' => 'SDG 16.4.2 - Number of employees that are in need of legal assistance',
                '17.1.1' => 'SDG 17.1.1 - Research into partnership for the goals',
                '17.2.1' => 'SDG 17.2.1 - Relationships with regional NGOs and government for SDG policy',
                '17.2.2' => 'SDG 17.2.2 - Cross sectoral dialogue about SDGs',
                '17.2.3' => 'SDG 17.2.3 - International collaboration data gathering for SDG',
                '17.2.4' => 'SDG 17.2.4 - Collaboration for SDG best practice',
                '17.2.5' => 'SDG 17.2.5 - Collaboration with NGOs for SDGs',
                '17.3.1' => 'SDG 17.3.1 - Publication of SDG reports - per SDG',
                '17.4.1' => 'SDG 17.4.1 - Education for SDGs commitment to meaningful education',
                '17.4.2' => 'SDG 17.4.2 - Education for SDGs: specific courses on sustainability',
                '17.4.3' => 'SDG 17.4.3 - Education for SDGs in the wider community',
                '17.5.1' => 'SDG 17.5.1 - Number of local partnerships',
                '17.5.2' => 'SDG 17.5.2 - Number of international partnerships'
            ];
            
            // Get all indicators for this SDG
            $sdg_indicators = [];
            foreach ($indicators as $indicator_code => $indicator_name) {
                $sdg_num = explode('.', $indicator_code)[0];
                if ($sdg_num === $sdg_number) {
                    $sdg_indicators[] = $indicator_code;
                }
            }
            
            // Check if SDG has any indicators
            if (empty($sdg_indicators)) {
                echo json_encode(['success' => false, 'message' => "No indicators found for SDG {$sdg_number}"]);
                exit();
            }
            
            if ($action === 'lock' || $action === 'unlock') {
                $status = ($action === 'lock') ? 1 : 0;
                
                foreach ($sdg_indicators as $indicator) {
                    if ($campus === 'All Campus') {
                        // Lock/unlock for all campuses
                        foreach ($all_campuses as $target_campus) {
                            // Check if record exists
                            $check_sql = "SELECT id FROM indicator_locks WHERE indicator = ? AND campus = ? AND year = ?";
                            $check_stmt = $conn->prepare($check_sql);
                            $check_stmt->bind_param("sss", $indicator, $target_campus, $year);
                            $check_stmt->execute();
                            $result = $check_stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                                // Update existing record
                                $update_sql = "UPDATE indicator_locks SET is_locked = ?, updated_at = NOW() WHERE indicator = ? AND campus = ? AND year = ?";
                                $update_stmt = $conn->prepare($update_sql);
                                $update_stmt->bind_param("isss", $status, $indicator, $target_campus, $year);
                                $update_stmt->execute();
                            } else {
                                // Insert new record
                                $insert_sql = "INSERT INTO indicator_locks (indicator, campus, year, is_locked, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())";
                                $insert_stmt = $conn->prepare($insert_sql);
                                $insert_stmt->bind_param("sssi", $indicator, $target_campus, $year, $status);
                                $insert_stmt->execute();
                            }
                        }
                    } else {
                        // Lock/unlock for specific campus
                        $check_sql = "SELECT id FROM indicator_locks WHERE indicator = ? AND campus = ? AND year = ?";
                        $check_stmt = $conn->prepare($check_sql);
                        $check_stmt->bind_param("sss", $indicator, $campus, $year);
                        $check_stmt->execute();
                        $result = $check_stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            // Update existing record
                            $update_sql = "UPDATE indicator_locks SET is_locked = ?, updated_at = NOW() WHERE indicator = ? AND campus = ? AND year = ?";
                            $update_stmt = $conn->prepare($update_sql);
                            $update_stmt->bind_param("isss", $status, $indicator, $campus, $year);
                            $update_stmt->execute();
                        } else {
                            // Insert new record
                            $insert_sql = "INSERT INTO indicator_locks (indicator, campus, year, is_locked, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())";
                            $insert_stmt = $conn->prepare($insert_sql);
                            $insert_stmt->bind_param("sssi", $indicator, $campus, $year, $status);
                            $insert_stmt->execute();
                        }
                    }
                }
                
                // Log activity
                try {
                    if ($campus === 'All Campus') {
                        logSDGLockActivity($user_id, $user_name, $user_type, $campus, $office_name, $sdg_number, $action, 'All Campus', $year, $conn);
                    } else {
                        logSDGLockActivity($user_id, $user_name, $user_type, $campus, $office_name, $sdg_number, $action, $campus, $year, $conn);
                    }
                } catch (Exception $e) {
                    error_log("Error logging activity: " . $e->getMessage());
                }
                
                echo json_encode(['success' => true, 'message' => 'SDG ' . $sdg_number . ' indicators ' . $action . 'ed successfully']);
                exit();
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No SDG specified']);
            exit();
        }
    } catch (Exception $e) {
        error_log("Error in lockdata.php: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit();
    }
}

// Get lock status for selected campus and year
if ($selected_campus === 'All Campus') {
    // For "All Campus", show status based on whether ALL campuses are locked
    $locks_sql = "SELECT indicator, 
                   SUM(CASE WHEN is_locked = 1 THEN 1 ELSE 0 END) as locked_count,
                   COUNT(*) as total_count,
                   MAX(updated_at) as latest_update
                   FROM indicator_locks 
                   WHERE campus IN (" . str_repeat('?,', count($all_campuses) - 1) . "?) 
                   AND year = ? 
                   GROUP BY indicator";
    $locks_stmt = $conn->prepare($locks_sql);
    $params = array_merge($all_campuses, [$selected_year]);
    $locks_stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $locks_stmt->execute();
    $locks_result = $locks_stmt->get_result();
    
    $lock_status = [];
    while ($row = $locks_result->fetch_assoc()) {
        $lock_status[$row['indicator']] = [
            'is_locked' => ($row['locked_count'] == $row['total_count'] && $row['total_count'] > 0),
            'updated_at' => $row['latest_update'],
            'locked_count' => $row['locked_count'],
            'total_count' => $row['total_count']
        ];
    }
} else {
    // For specific campus, show individual lock status
    $locks_sql = "SELECT indicator, is_locked, updated_at FROM indicator_locks WHERE campus = ? AND year = ? ORDER BY indicator";
    $locks_stmt = $conn->prepare($locks_sql);
    $locks_stmt->bind_param("ss", $selected_campus, $selected_year);
    $locks_stmt->execute();
    $locks_result = $locks_stmt->get_result();
    
    $lock_status = [];
    while ($row = $locks_result->fetch_assoc()) {
        $lock_status[$row['indicator']] = [
            'is_locked' => $row['is_locked'],
            'updated_at' => $row['updated_at']
        ];
    }
}

// Define the indicators that can be locked
$indicators = [
    '1.2.1' => 'SDG 1.2.1 - Tuition assistance',
    '1.3.1' => 'SDG 1.3.1 - Admission Target of Low-Income Students',
    '1.3.3' => 'SDG 1.3.3 - Financial Aid Programs',
    '1.3.4' => 'SDG 1.3.4 - Student Support Services',
    '1.3.5' => 'SDG 1.3.5 - Emergency Financial Assistance',
    '2.3.1' => 'SDG 2.3.1 - Proportion of students who experience hunger',
    '2.3.3' => 'SDG 2.3.3 - Proportion of employees who experience hunger',
    '3.2.4' => 'SDG 3.2.4 - Mental Health Services',
    '3.2.5' => 'SDG 3.2.5 - Substance Abuse Prevention',
    '3.2.6' => 'SDG 3.2.6 - Health Education Programs',
    '4.3.5' => 'SDG 4.3.5 - Lifelong Learning Programs',
    '4.4.1' => 'SDG 4.4.1 - Skills Development Programs',
    '5.2.1' => 'SDG 5.2.1 - Proportion of First-Generation Female Students',
    '5.3.4' => 'SDG 5.3.4 - Women\'s Access Schemes (Internal/External)',
    '5.3.5' => 'SDG 5.3.5 - Women\'s Application in Underrepresented Subjects',
    '5.6.5' => 'SDG 5.6.5 - Solo parent',
    '5.7.6.1' => 'SDG 5.7.6.1 - Students Abuse',
    '5.7.6.2' => 'SDG 5.7.6.2 - Employees Abuse',
    '6.1.1' => 'SDG 6.1.1 - Research on clean water and sanitation',
    '6.2.1' => 'SDG 6.2.1 - Water consumption tracking',
    '6.2.2' => 'SDG 6.2.2 - Water consumption per capita',
    '6.3.1' => 'SDG 6.3.1 - Wastewater treatment',
    '6.3.2' => 'SDG 6.3.2 - Preventing water system pollution',
    '6.3.3' => 'SDG 6.3.3 - Free drinking water provided',
    '6.3.4' => 'SDG 6.3.4 - Water-conscious building standards',
    '6.3.5' => 'SDG 6.3.5 - Water-conscious planting',
    '6.4.1' => 'SDG 6.4.1 - Water reuse policy',
    '6.4.2' => 'SDG 6.4.2 - Water reuse measurement',
    '6.5.1' => 'SDG 6.5.1 - Water management educational opportunities',
    '6.5.2' => 'SDG 6.5.2 - Promoting conscious water usage',
    '6.5.3' => 'SDG 6.5.3 - Off-campus water conservation support',
    '6.5.4' => 'SDG 6.5.4 - Sustainable water extraction on campus',
    '6.5.5' => 'SDG 6.5.5 - Cooperation on water security',
    '7.5.1' => 'SDG 7.5.1 - Number of students with access to electricity',
    '7.5.2' => 'SDG 7.5.2 - Number of employees with access to electricity',
    '8.2.2' => 'SDG 8.2.2 - Employee benefits',
    '8.2.3' => 'SDG 8.2.3 - Employment practice union',
    '8.3.1' => 'SDG 8.3.1 - Employee population',
    '8.4.1' => 'SDG 8.4.1 - Proportion of OJT students',
    '9.4.1' => 'SDG 9.4.1 - Proportion of students with access to the Internet',
    '9.4.2' => 'SDG 9.4.2 - Proportion of employees with access to the Internet',
    '10.3.1' => 'SDG 10.3.1 - Proportion of students with disabilities',
    '10.3.2' => 'SDG 10.3.2 - Proportion of employees with disabilities',
    '10.4.1' => 'SDG 10.4.1 - Proportion of students who belong to IPs',
    '10.4.2' => 'SDG 10.4.2 - Proportion of employees who belong to IPs',
    '10.5.1' => 'SDG 10.5.1 - Proportion of students who are member of LGBTQIA+ group',
    '10.5.2' => 'SDG 10.5.2 - Proportion of employees who are member of LGBTQIA+ group',
    '10.6.1' => 'SDG 10.6.1 - Proportion of students based on religion',
    '10.6.2' => 'SDG 10.6.2 - Proportion of employees based on religion',
    '10.7.1' => 'SDG 10.7.1 - Proportion of refugee students',
    '10.7.2' => 'SDG 10.7.2 - Proportion of refugee employees',
    '11.5.1.1' => 'SDG 11.5.1.1 - Student commuting practices',
    '11.5.1.2' => 'SDG 11.5.1.2 - Employee commuting practices',
    '11.5.1.3' => 'SDG 11.5.1.3 - Campus population commuting practices',
    '11.5.5' => 'SDG 11.5.5 - Affordable housing for employees',
    '11.5.6' => 'SDG 11.5.6 - Affordable housing for students',
    '12.1.1' => 'SDG 12.1.1 - Research on responsible consumption and production',
    '12.2.1' => 'SDG 12.2.1 - Ethical sourcing policy',
    '12.2.2' => 'SDG 12.2.2 - Policy waste disposal - hazardous materials',
    '12.2.3' => 'SDG 12.2.3 - Policy waste disposal - landfill policy',
    '12.2.4' => 'SDG 12.2.4 - Policy for minimization of plastic use',
    '12.2.5' => 'SDG 12.2.5 - Policy for minimization of disposable items',
    '12.2.6' => 'SDG 12.2.6 - Disposable policy: extensions to services',
    '12.2.7' => 'SDG 12.2.7 - Minimization policies extended to suppliers',
    '12.3.1' => 'SDG 12.3.1 - Waste tracking',
    '12.4.1' => 'SDG 12.4.1 - Sustainable procurement',
    '12.5.1' => 'SDG 12.5.1 - Food waste',
    '12.5.2' => 'SDG 12.5.2 - Food concessionaires',
    '12.6.1' => 'SDG 12.6.1 - Responsible consumption and production in the community',
    '13.4.3' => 'SDG 13.4.3 - Proportion of students living in disaster prone area',
    '13.4.4' => 'SDG 13.4.4 - Proportion of employees living in disaster prone area',
    '14.1.1' => 'SDG 14.1.1 - Research on life below water',
    '14.2.1' => 'SDG 14.2.1 - Fresh-water ecosystems (community outreach)',
    '14.2.2' => 'SDG 14.2.2 - Sustainable fisheries (community outreach)',
    '14.2.3' => 'SDG 14.2.3 - Overfishing (community outreach)',
    '14.3.1' => 'SDG 14.3.1 - Conservation and sustainable utilization of the oceans (events)',
    '14.3.2' => 'SDG 14.3.2 - Food from aquatic ecosystems (policy)',
    '14.3.3' => 'SDG 14.3.3 - Maintain ecosystems and their biodiversity (direct work)',
    '14.3.4' => 'SDG 14.3.4 - Technologies towards aquatic ecosystem damage prevention (direct work)',
    '14.4.1' => 'SDG 14.4.1 - Water discharge guidelines and standards',
    '14.4.2' => 'SDG 14.4.2 - Action plan to reducing plastic waste',
    '14.4.3' => 'SDG 14.4.3 - Reducing marine pollution (policy)',
    '14.5.1' => 'SDG 14.5.1 - Minimizing alteration of aquatic ecosystems (plan)',
    '14.5.2' => 'SDG 14.5.2 - Monitoring the health of aquatic ecosystems',
    '14.5.3' => 'SDG 14.5.3 - Programmes towards good aquatic stewardship practices',
    '14.5.4' => 'SDG 14.5.4 - Collaboration for shared aquatic ecosystems',
    '14.5.5' => 'SDG 14.5.5 - Watershed management strategy',
    '15.2.1.1' => 'SDG 15.2.1.1 - Students gardening space',
    '15.2.1.2' => 'SDG 15.2.1.2 - Employees gardening space',
    '16.2.2' => 'SDG 16.2.2 - Students\' organizations',
    '16.4.1' => 'SDG 16.4.1 - Number of students that are in need of legal assistance',
    '16.4.2' => 'SDG 16.4.2 - Number of employees that are in need of legal assistance',
    '17.1.1' => 'SDG 17.1.1 - Research into partnership for the goals',
    '17.2.1' => 'SDG 17.2.1 - Relationships with regional NGOs and government for SDG policy',
    '17.2.2' => 'SDG 17.2.2 - Cross sectoral dialogue about SDGs',
    '17.2.3' => 'SDG 17.2.3 - International collaboration data gathering for SDG',
    '17.2.4' => 'SDG 17.2.4 - Collaboration for SDG best practice',
    '17.2.5' => 'SDG 17.2.5 - Collaboration with NGOs for SDGs',
    '17.3.1' => 'SDG 17.3.1 - Publication of SDG reports - per SDG',
    '17.4.1' => 'SDG 17.4.1 - Education for SDGs commitment to meaningful education',
    '17.4.2' => 'SDG 17.4.2 - Education for SDGs: specific courses on sustainability',
    '17.4.3' => 'SDG 17.4.3 - Education for SDGs in the wider community',
    '17.5.1' => 'SDG 17.5.1 - Number of local partnerships',
    '17.5.2' => 'SDG 17.5.2 - Number of international partnerships'
];



// Group indicators by SDG
$sdg_groups = [];
foreach ($indicators as $indicator_code => $indicator_name) {
    $sdg_number = explode('.', $indicator_code)[0];
    if (!isset($sdg_groups[$sdg_number])) {
        $sdg_groups[$sdg_number] = [];
    }
    $sdg_groups[$sdg_number][$indicator_code] = $indicator_name;
}

// Define available SDGs for the filter dropdown
$available_sdgs = [
    '1' => 'SDG 1: No Poverty',
    '2' => 'SDG 2: Zero Hunger', 
    '3' => 'SDG 3: Good Health and Well-being',
    '4' => 'SDG 4: Quality Education',
    '5' => 'SDG 5: Gender Equality',
    '6' => 'SDG 6: Clean Water and Sanitation',
    '7' => 'SDG 7: Affordable and Clean Energy',
    '8' => 'SDG 8: Decent Work and Economic Growth',
    '9' => 'SDG 9: Industry, Innovation and Infrastructure',
    '10' => 'SDG 10: Reduced Inequalities',
    '11' => 'SDG 11: Sustainable Cities and Communities',
    '12' => 'SDG 12: Responsible Consumption and Production',
    '13' => 'SDG 13: Climate Action',
    '14' => 'SDG 14: Life Below Water',
    '15' => 'SDG 15: Life on Land',
    '16' => 'SDG 16: Peace, Justice and Strong Institutions',
    '17' => 'SDG 17: Partnerships for the Goals'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lock Edit Data - CSD</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        * {
            font-family: Poppins, Arial, Helvetica, sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: rgb(232, 236, 238) !important;
        }
        
        .main-content {
            flex-grow: 1;
            padding: 20px;
            margin-left: 250px;
            width: calc(100% - 250px);
            min-height: 100vh;
        }
        
        .page-header {
            background: linear-gradient(135deg, #800000 0%, #4A0404 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(128, 0, 0, 0.2);
        }
        
        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .page-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 300;
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }
        
        .filter-title {
            color: #800000;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            border-bottom: 2px solid #FFD700;
            padding-bottom: 10px;
        }
        
        .indicators-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        /* Card Container and Card Styles */
        .card-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
            border: none;
            animation: fadeInUp 0.6s ease forwards;
            opacity: 0;
            transform: translateY(20px);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .card-img-link {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            text-align: center;
        }
        
        .card-img-top {
            width: 60px;
            height: 60px;
            object-fit: contain;
            transition: transform 0.3s ease;
        }
        
        .card:hover .card-img-top {
            transform: scale(1.1);
        }
        
        .card-body {
            padding: 20px;
        }
        
        .card-title {
            font-size: 1rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        
        /* SDG-specific title colors */
        .card-title[data-sdg-id="1"] {
            color: #e5243b; /* SDG 1: No Poverty - Red */
        }
        
        .card-title[data-sdg-id="2"] {
            color: #DDA63A; /* SDG 2: Zero Hunger - Golden Yellow */
        }
        
        .card-title[data-sdg-id="3"] {
            color: #4C9F38; /* SDG 3: Good Health and Well-being - Green */
        }
        
        .card-title[data-sdg-id="4"] {
            color: #C5192D; /* SDG 4: Quality Education - Red */
        }
        
        .card-title[data-sdg-id="5"] {
            color: #FF3A21; /* SDG 5: Gender Equality - Orange Red */
        }
        
        .card-title[data-sdg-id="7"] {
            color: #FDB713; /* SDG 7: Affordable and Clean Energy - Yellow */
        }
        
        .card-title[data-sdg-id="8"] {
            color: #A21942; /* SDG 8: Decent Work and Economic Growth - Dark Red */
        }
        
        .card-title[data-sdg-id="9"] {
            color: #FD6925; /* SDG 9: Industry, Innovation and Infrastructure - Orange */
        }
        
        .card-title[data-sdg-id="10"] {
            color: #DD1367; /* SDG 10: Reduced Inequalities - Pink */
        }
        
        .card-title[data-sdg-id="11"] {
            color: #FD9D24; /* SDG 11: Sustainable Cities and Communities - Orange */
        }
        
        .card-title[data-sdg-id="13"] {
            color: #3F7E44; /* SDG 13: Climate Action - Dark Green */
        }
        
        .card-title[data-sdg-id="15"] {
            color: #56C02B; /* SDG 15: Life on Land - Light Green */
        }
        
        .card-title[data-sdg-id="6"] {
            color: #26BDE2; /* SDG 6: Clean Water and Sanitation - Light Blue */
        }
        
        .card-title[data-sdg-id="12"] {
            color: #BF8B2E; /* SDG 12: Responsible Consumption and Production - Brown */
        }
        
        .card-title[data-sdg-id="14"] {
            color: #0A97D9; /* SDG 14: Life Below Water - Blue */
        }
        
        .card-title[data-sdg-id="16"] {
            color: #00689D; /* SDG 16: Peace, Justice and Strong Institutions - Blue */
        }
        
        .card-title[data-sdg-id="17"] {
            color: #19486A; /* SDG 17: Partnerships for the Goals - Dark Blue */
        }
        
        .card-text {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .card-footer {
            padding: 15px 20px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }
        
        .indicator-status {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .status-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-locked {
            background: #dc3545;
            color: white;
        }
        
        .status-unlocked {
            background: #28a745;
            color: white;
        }
        
        .status-partial {
            background: #ffc107;
            color: #212529;
        }
        
        .lock-btn {
            width: 100%;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.85rem;
        }
        
        .lock-btn.lock {
            background: #dc3545;
            color: white;
        }
        
        .lock-btn.unlock {
            background: #28a745;
            color: white;
        }
        
        .lock-btn:hover {
            transform: translateY(-1px);
        }
        
        .lock-btn.lock:hover {
            background: #b02a37;
            color: white;
        }
        
        .lock-btn.unlock:hover {
            background: #1e7e34;
            color: white;
        }
        
        .last-updated {
            font-size: 0.75rem;
            color: #888;
            margin-top: 8px;
            font-style: italic;
        }
        
        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Additional card styles from admin_edit.php */
        .btn-block {
            display: block;
            width: 100%;
        }
        
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
            color: white;
        }
        
        .disabled-img {
            opacity: 0.8;
        }
        
        /* Responsive adjustments for cards */
        @media (max-width: 768px) {
            .card-container {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 15px;
            }
            
            .card-title {
                font-size: 0.9rem;
            }
            
            .card-body {
                padding: 15px;
            }
            
            .card-footer {
                padding: 12px 15px;
            }
        }
        
        @media (max-width: 576px) {
            .card-container {
                grid-template-columns: 1fr;
                gap: 15px;
            }
        }
        
        /* New SDG Card Styles */
        .indicators-list {
            margin-top: 15px;
        }
        
        .indicators-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: #555;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        

        
        .indicators-content {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            background: #f8f9fa;
            margin-top: 10px;
        }
        
        .indicator-item {
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .indicator-item:last-child {
            border-bottom: none;
        }
        
        .indicator-code {
            font-weight: 600;
            color: #333;
            font-size: 0.85rem;
        }
        
        .indicator-info small {
            font-size: 0.75rem;
            line-height: 1.3;
        }
        
        .indicator-actions {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .sdg-card {
            height: 320px;
            display: flex;
            flex-direction: column;
        }
        
        .sdg-card .card-img-link {
            flex-shrink: 0;
            padding: 15px;
        }
        
        .sdg-card .card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 15px 20px;
        }
        
        .sdg-card .card-footer {
            margin-top: auto;
            flex-shrink: 0;
        }
        

        
        .form-select, .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 10px 15px;
            transition: border-color 0.3s ease;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: #800000;
            box-shadow: 0 0 0 0.2rem rgba(128, 0, 0, 0.25);
        }
        
        .btn-filter {
            background: #800000;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-filter:hover {
            background: #4A0404;
            color: white;
            transform: translateY(-1px);
        }
        
        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
            color: white;
            transform: translateY(-1px);
        }
        
        .btn-danger:disabled {
            background-color: #6c757d;
            border-color: #6c757d;
            opacity: 0.65;
            cursor: not-allowed;
        }
        
        .btn-success {
            background-color: #28a745;
            border-color: #28a745;
            color: white;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            background-color: #218838;
            border-color: #1e7e34;
            color: white;
            transform: translateY(-1px);
        }
        
        .btn-success:disabled {
            background-color: #6c757d;
            border-color: #6c757d;
            opacity: 0.65;
            cursor: not-allowed;
        }
        
        .filter-title {
            margin-bottom: 0 !important;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 200px;
                padding: 15px;
                width: calc(100% - 200px);
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .indicator-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
        
        @media (max-width: 576px) {
            .main-content {
                margin-left: 60px;
                padding: 10px;
                width: calc(100% - 60px);
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .filter-card, .indicators-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <!-- Sidebar -->
            <?php include_once '../../components/sidebar/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title">
                        <i class="fas fa-lock me-3"></i>
                        Lock SDG Data by Year
                    </h1>
                    <p class="page-subtitle">
                        Manage data editing permissions for SDG indicators by year and campus
                    </p>
                </div>
                
                <!-- Filter Section -->
                <div class="filter-card">
                    <h3 class="filter-title">
                        <i class="fas fa-filter me-2"></i>
                        Filter Settings
                    </h3>
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="campus" class="form-label">Campus</label>
                            <select name="campus" id="campus" class="form-select">
                                <option value="All Campus" <?php echo ($selected_campus === 'All Campus') ? 'selected' : ''; ?>>All Campus</option>
                                <?php foreach ($campuses as $campus): ?>
                                    <option value="<?php echo htmlspecialchars($campus); ?>" <?php echo ($selected_campus === $campus) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($campus); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="year" class="form-label">Year</label>
                            <select name="year" id="year" class="form-select">
                                <?php for ($y = date('Y'); $y >= 2022; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ($selected_year == $y) ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-filter">
                                <i class="fas fa-search me-2"></i>
                                Apply Filter
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Indicators Section -->
                <div class="indicators-card">
                    <?php
                    // Check if all visible SDGs are fully locked
                    $all_locked = true;
                    $locked_count = 0;
                    $total_count = count($sdg_groups);
                    
                    foreach ($sdg_groups as $sdg_number => $sdg_indicators) {
                        $sdg_locked_indicators = 0;
                        $sdg_total_indicators = count($sdg_indicators);
                        
                        foreach ($sdg_indicators as $indicator_code => $indicator_name) {
                            if (isset($lock_status[$indicator_code]) && $lock_status[$indicator_code]['is_locked']) {
                                $sdg_locked_indicators++;
                            }
                        }
                        
                        if ($sdg_locked_indicators === $sdg_total_indicators && $sdg_total_indicators > 0) {
                            $locked_count++;
                        } else {
                            $all_locked = false;
                        }
                    }
                    
                    // If no SDGs are visible, don't show the button
                    $show_button = $total_count > 0;
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="filter-title mb-0">
                            <i class="fas fa-list me-2"></i>
                            SDG Year-Based Lock Status
                        </h3>
                        <?php if ($show_button): ?>
                            <button type="button" class="btn-filter" 
                                    onclick="<?php echo $all_locked ? 'unlockAllIndicators()' : 'lockAllIndicators()'; ?>" 
                                    id="lockAllBtn">
                                <i class="fas fa-<?php echo $all_locked ? 'unlock' : 'lock'; ?> me-2"></i>
                                <?php echo $all_locked ? 'Unlock All Filtered SDGs' : 'Lock All Filtered SDGs'; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted mb-4">
                        Current filter: <strong><?php echo htmlspecialchars($selected_campus); ?></strong> - <strong><?php echo $selected_year; ?></strong>
                    </p>
                    
                    <!-- SDG Cards Display -->
                    <div class="card-container">
                        <?php foreach ($sdg_groups as $sdg_number => $sdg_indicators): ?>
                            <?php 
                            // Calculate SDG-level lock status
                            $locked_indicators = 0;
                            $total_indicators = count($sdg_indicators);
                            $latest_update = null;
                            
                            foreach ($sdg_indicators as $indicator_code => $indicator_name) {
                                if (isset($lock_status[$indicator_code]) && $lock_status[$indicator_code]['is_locked']) {
                                    $locked_indicators++;
                                }
                                if (isset($lock_status[$indicator_code]['updated_at'])) {
                                    $update_time = strtotime($lock_status[$indicator_code]['updated_at']);
                                    if ($latest_update === null || $update_time > $latest_update) {
                                        $latest_update = $update_time;
                                    }
                                }
                            }
                            
                            $is_fully_locked = ($locked_indicators === $total_indicators && $total_indicators > 0);
                            $is_partially_locked = ($locked_indicators > 0 && $locked_indicators < $total_indicators);
                            
                            $sdg_image = "../../assets/images/sdg-icons/inverted{$sdg_number}.png";
                            
                            // Define SDG titles
                            $sdg_titles = [
                                '1' => 'SDG 1: No Poverty',
                                '2' => 'SDG 2: Zero Hunger',
                                '3' => 'SDG 3: Good Health and Well-being',
                                '4' => 'SDG 4: Quality Education',
                                '5' => 'SDG 5: Gender Equality',
                                '6' => 'SDG 6: Clean Water and Sanitation',
                                '7' => 'SDG 7: Affordable and Clean Energy',
                                '8' => 'SDG 8: Decent Work and Economic Growth',
                                '9' => 'SDG 9: Industry, Innovation and Infrastructure',
                                '10' => 'SDG 10: Reduced Inequalities',
                                '11' => 'SDG 11: Sustainable Cities and Communities',
                                '12' => 'SDG 12: Responsible Consumption and Production',
                                '13' => 'SDG 13: Climate Action',
                                '14' => 'SDG 14: Life Below Water',
                                '15' => 'SDG 15: Life on Land',
                                '16' => 'SDG 16: Peace, Justice and Strong Institutions',
                                '17' => 'SDG 17: Partnerships for the Goals'
                            ];
                            
                            $sdg_title = $sdg_titles[$sdg_number] ?? "SDG {$sdg_number}";
                            ?>
                            <div class="card sdg-card" data-sdg="<?php echo $sdg_number; ?>">
                                <div class="card-img-link">
                                    <img src="<?php echo $sdg_image; ?>" alt="SDG <?php echo $sdg_number; ?>" 
                                        class="card-img-top disabled-img" loading="lazy">
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title sdg-title" data-sdg-id="<?php echo $sdg_number; ?>">
                                        <?php echo htmlspecialchars($sdg_title); ?>
                                    </h5>
                                    
                                    <!-- SDG Status -->
                                    <div class="indicator-status mb-3">
                                        <?php if ($is_fully_locked): ?>
                                            <span class="status-badge status-locked">Locked</span>
                                        <?php elseif ($is_partially_locked): ?>
                                            <span class="status-badge status-partial">Partially Locked (<?php echo $locked_indicators; ?>/<?php echo $total_indicators; ?>)</span>
                                        <?php else: ?>
                                            <span class="status-badge status-unlocked">Unlocked</span>
                                        <?php endif; ?>
                                    </div>
                                    

                                    
                                    <?php if ($latest_update): ?>
                                        <div class="last-updated">
                                            <i class="fas fa-clock me-1"></i>
                                            Last updated: <?php echo date('M j, Y g:i A', $latest_update); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer">
                                    <button class="btn btn-primary btn-block lock-btn <?php echo $is_fully_locked ? 'unlock' : 'lock'; ?>" 
                                            onclick="toggleSDGLock('<?php echo $sdg_number; ?>', <?php echo $is_fully_locked ? 'false' : 'true'; ?>)">
                                        <i class="fas fa-<?php echo $is_fully_locked ? 'unlock' : 'lock'; ?>"></i>
                                        <?php echo $is_fully_locked ? 'Unlock Year ' . $selected_year : 'Lock Year ' . $selected_year; ?>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom JS -->
    <script>
        function toggleSDGLock(sdgNumber, lock) {
            const action = lock ? 'lock' : 'unlock';
            const year = '<?php echo $selected_year; ?>';
            const campus = '<?php echo $selected_campus; ?>';
            const confirmMessage = lock ? 
                `Are you sure you want to LOCK ALL indicators in SDG ${sdgNumber} for Year ${year}? This will prevent editing for all indicators in this SDG for ${campus} and ${year}.` :
                `Are you sure you want to UNLOCK ALL indicators in SDG ${sdgNumber} for Year ${year}? This will allow editing for all indicators in this SDG for ${campus} and ${year}.`;
            
            Swal.fire({
                title: lock ? `Lock SDG ${sdgNumber} - Year ${year}` : `Unlock SDG ${sdgNumber} - Year ${year}`,
                text: confirmMessage,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: lock ? '#dc3545' : '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: lock ? `Yes, Lock Year ${year}!` : `Yes, Unlock Year ${year}!`,
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    const sdgCard = document.querySelector(`[data-sdg="${sdgNumber}"]`);
                    const lockBtn = sdgCard.querySelector('.lock-btn');
                    const originalText = lockBtn.innerHTML;
                    lockBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    lockBtn.disabled = true;

                    const formData = new FormData();
                    formData.append('action', action);
                    formData.append('sdg_number', sdgNumber);
                    formData.append('campus', '<?php echo $selected_campus; ?>');
                    formData.append('year', '<?php echo $selected_year; ?>');

                    fetch('lockdata.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Update UI immediately without page refresh
                            updateSDGCardUI(sdgNumber, lock);
                            
                            Swal.fire({
                                title: 'Success!',
                                text: `SDG ${sdgNumber} indicators ${action}ed successfully for Year ${year}`,
                                icon: 'success',
                                confirmButtonColor: '#28a745'
                            });
                        } else {
                            // Restore original button state on error
                            lockBtn.innerHTML = originalText;
                            lockBtn.disabled = false;
                            
                            Swal.fire({
                                title: 'Error!',
                                text: data.message,
                                icon: 'error',
                                confirmButtonColor: '#dc3545'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        // Restore original button state on error
                        lockBtn.innerHTML = originalText;
                        lockBtn.disabled = false;
                        
                        Swal.fire({
                            title: 'Error!',
                            text: 'An error occurred while processing the request.',
                            icon: 'error',
                            confirmButtonColor: '#dc3545'
                        });
                    });
                }
            });
        }

        function updateSDGCardUI(sdgNumber, isLocked) {
            const sdgCard = document.querySelector(`[data-sdg="${sdgNumber}"]`);
            if (!sdgCard) return;

            const statusBadge = sdgCard.querySelector('.status-badge');
            const lockBtn = sdgCard.querySelector('.lock-btn');
            const lockAllBtn = document.getElementById('lockAllBtn');

            if (isLocked) {
                // Update to locked state
                statusBadge.className = 'status-badge status-locked';
                statusBadge.textContent = 'Locked';
                
                lockBtn.className = 'btn btn-primary btn-block lock-btn unlock';
                lockBtn.innerHTML = '<i class="fas fa-unlock"></i> Unlock Year <?php echo $selected_year; ?>';
                lockBtn.onclick = () => toggleSDGLock(sdgNumber, false);
            } else {
                // Update to unlocked state
                statusBadge.className = 'status-badge status-unlocked';
                statusBadge.textContent = 'Unlocked';
                
                lockBtn.className = 'btn btn-primary btn-block lock-btn lock';
                lockBtn.innerHTML = '<i class="fas fa-lock"></i> Lock Year <?php echo $selected_year; ?>';
                lockBtn.onclick = () => toggleSDGLock(sdgNumber, true);
            }

            // Re-enable the button (it was disabled during loading state)
            lockBtn.disabled = false;

				// Update last updated time (format: Sep 6, 2025 1:17 AM)
				const lastUpdated = sdgCard.querySelector('.last-updated');
				if (lastUpdated) {
					const now = new Date();
					const dateStr = now.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
					const timeStr = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
					lastUpdated.innerHTML = '<i class="fas fa-clock me-1"></i> Last updated: ' + dateStr + ' ' + timeStr;
				}

            // Check if we need to update the "Lock All" button
            updateLockAllButton();
        }

        function updateLockAllButton() {
            const lockAllBtn = document.getElementById('lockAllBtn');
            if (!lockAllBtn) return;

            const sdgCards = document.querySelectorAll('.sdg-card');
            let allLocked = true;
            let anyLocked = false;

            sdgCards.forEach(card => {
                const statusBadge = card.querySelector('.status-badge');
                if (statusBadge.classList.contains('status-locked')) {
                    anyLocked = true;
                } else {
                    allLocked = false;
                }
            });

            if (allLocked && anyLocked) {
                // All SDGs are locked
                lockAllBtn.className = 'btn btn-success';
                lockAllBtn.innerHTML = '<i class="fas fa-unlock me-2"></i> Unlock All Filtered SDGs';
                lockAllBtn.onclick = unlockAllIndicators;
            } else {
                // Some or no SDGs are locked
                lockAllBtn.className = 'btn btn-danger';
                lockAllBtn.innerHTML = '<i class="fas fa-lock me-2"></i> Lock All Filtered SDGs';
                lockAllBtn.onclick = lockAllIndicators;
            }
        }
        
        function lockAllIndicators() {
            const sdgGroups = <?php echo json_encode(array_keys($sdg_groups)); ?>;
            const campus = '<?php echo $selected_campus; ?>';
            const year = '<?php echo $selected_year; ?>';
            
            if (sdgGroups.length === 0) {
                Swal.fire({
                    title: 'No SDGs',
                    text: 'No SDGs to lock with the current filter.',
                    icon: 'info',
                    confirmButtonColor: '#6c757d'
                });
                return;
            }
            
            const confirmMessage = `Are you sure you want to LOCK ALL ${sdgGroups.length} SDGs for Year ${year}? This will prevent editing for all indicators in the filtered SDGs for ${campus} and ${year}.`;
            
            Swal.fire({
                title: `Lock All SDGs - Year ${year}`,
                text: confirmMessage,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Lock All!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                // Disable the button and show loading state
                const lockAllBtn = document.getElementById('lockAllBtn');
                const originalText = lockAllBtn.innerHTML;
                lockAllBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Locking...';
                lockAllBtn.disabled = true;
                
                // Lock all SDGs one by one
                let completed = 0;
                let errors = 0;
                
                sdgGroups.forEach((sdgNumber, index) => {
                    const formData = new FormData();
                    formData.append('action', 'lock');
                    formData.append('sdg_number', sdgNumber);
                    formData.append('campus', campus);
                    formData.append('year', year);
                    
                    fetch('lockdata.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        completed++;
                        if (!data.success) {
                            errors++;
                        }
                        
                        // Check if all requests are completed
                        if (completed === sdgGroups.length) {
                            // Re-enable the button
                            lockAllBtn.innerHTML = originalText;
                            lockAllBtn.disabled = false;
                            
                            if (errors === 0) {
                                // Update all SDG cards to locked state
                                sdgGroups.forEach(sdgNumber => {
                                    updateSDGCardUI(sdgNumber, true);
                                });
                                
                                Swal.fire({
                                    title: 'Success!',
                                    text: `Successfully locked all ${sdgGroups.length} SDGs!`,
                                    icon: 'success',
                                    confirmButtonColor: '#28a745'
                                });
                            } else {
                                // Update only the successfully locked SDGs
                                // Note: We don't track which specific SDGs failed, so we'll show partial success
                                Swal.fire({
                                    title: 'Partial Success',
                                    text: `Completed with ${errors} errors. ${completed - errors} SDGs were successfully locked.`,
                                    icon: 'warning',
                                    confirmButtonColor: '#ffc107'
                                }).then(() => {
                                    // Refresh the page to show accurate state
                                    const currentUrl = new URL(window.location);
                                    currentUrl.searchParams.set('campus', campus);
                                    currentUrl.searchParams.set('year', year);
                                    window.location.href = currentUrl.toString();
                                });
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error locking SDG:', sdgNumber, error);
                        completed++;
                        errors++;
                        
                        if (completed === sdgGroups.length) {
                            // Re-enable the button
                            lockAllBtn.innerHTML = originalText;
                            lockAllBtn.disabled = false;
                            
                            Swal.fire({
                                title: 'Partial Success',
                                text: `Completed with ${errors} errors. ${completed - errors} SDGs were successfully locked.`,
                                icon: 'warning',
                                confirmButtonColor: '#ffc107'
                            }).then(() => {
                                // Reload the page to show updated status
                                const currentUrl = new URL(window.location);
                                currentUrl.searchParams.set('campus', campus);
                                currentUrl.searchParams.set('year', year);
                                currentUrl.searchParams.set('sdg', sdg);
                                window.location.href = currentUrl.toString();
                            });
                        }
                    });
                });
                }
            });
        }
    
        
        function unlockAllIndicators() {
            const sdgGroups = <?php echo json_encode(array_keys($sdg_groups)); ?>;
            const campus = '<?php echo $selected_campus; ?>';
            const year = '<?php echo $selected_year; ?>';
            
            if (sdgGroups.length === 0) {
                Swal.fire({
                    title: 'No SDGs',
                    text: 'No SDGs to unlock with the current filter.',
                    icon: 'info',
                    confirmButtonColor: '#6c757d'
                });
                return;
            }
            
            const confirmMessage = `Are you sure you want to UNLOCK ALL ${sdgGroups.length} SDGs for Year ${year}? This will allow editing for all indicators in the filtered SDGs for ${campus} and ${year}.`;
            
            Swal.fire({
                title: `Unlock All SDGs - Year ${year}`,
                text: confirmMessage,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Unlock All!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                // Disable the button and show loading state
                const lockAllBtn = document.getElementById('lockAllBtn');
                const originalText = lockAllBtn.innerHTML;
                lockAllBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Unlocking...';
                lockAllBtn.disabled = true;
                
                // Unlock all SDGs one by one
                let completed = 0;
                let errors = 0;
                
                sdgGroups.forEach((sdgNumber, index) => {
                    const formData = new FormData();
                    formData.append('action', 'unlock');
                    formData.append('sdg_number', sdgNumber);
                    formData.append('campus', campus);
                    formData.append('year', year);
                    
                    fetch('lockdata.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        completed++;
                        if (!data.success) {
                            errors++;
                        }
                        
                        // Check if all requests are completed
                        if (completed === sdgGroups.length) {
                            // Re-enable the button
                            lockAllBtn.innerHTML = originalText;
                            lockAllBtn.disabled = false;
                            
                            if (errors === 0) {
                                // Update all SDG cards to unlocked state
                                sdgGroups.forEach(sdgNumber => {
                                    updateSDGCardUI(sdgNumber, false);
                                });
                                
                                Swal.fire({
                                    title: 'Success!',
                                    text: `Successfully unlocked all ${sdgGroups.length} SDGs!`,
                                    icon: 'success',
                                    confirmButtonColor: '#28a745'
                                });
                            } else {
                                // Update only the successfully unlocked SDGs
                                // Note: We don't track which specific SDGs failed, so we'll show partial success
                                Swal.fire({
                                    title: 'Partial Success',
                                    text: `Completed with ${errors} errors. ${completed - errors} SDGs were successfully unlocked.`,
                                    icon: 'warning',
                                    confirmButtonColor: '#ffc107'
                                }).then(() => {
                                    // Refresh the page to show accurate state
                                    const currentUrl = new URL(window.location);
                                    currentUrl.searchParams.set('campus', campus);
                                    currentUrl.searchParams.set('year', year);
                                    window.location.href = currentUrl.toString();
                                });
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error unlocking SDG:', sdgNumber, error);
                        completed++;
                        errors++;
                        
                        if (completed === sdgGroups.length) {
                            // Re-enable the button
                            lockAllBtn.innerHTML = originalText;
                            lockAllBtn.disabled = false;
                            
                            Swal.fire({
                                title: 'Partial Success',
                                text: `Completed with ${errors} errors. ${completed - errors} SDGs were successfully unlocked.`,
                                icon: 'warning',
                                confirmButtonColor: '#ffc107'
                            }).then(() => {
                                // Refresh the page to show accurate state
                                const currentUrl = new URL(window.location);
                                currentUrl.searchParams.set('campus', campus);
                                currentUrl.searchParams.set('year', year);
                                window.location.href = currentUrl.toString();
                            });
                        }
                    });
                });
            }
        });
    }
    
    document.addEventListener('DOMContentLoaded', function() {
            console.log('Lock Data page loaded');
            console.log('Current SDG filter:', '<?php echo $selected_sdg; ?>');
            console.log('Current campus filter:', '<?php echo $selected_campus; ?>');
            console.log('Current year filter:', '<?php echo $selected_year; ?>');
        });
    </script>
</body>
</html>
<?php ob_end_flush(); // Flush the output buffer ?>