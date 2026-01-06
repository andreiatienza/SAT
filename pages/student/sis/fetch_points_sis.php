<?php
// Ensure proper JSON headers
header('Content-Type: application/json');

// Database connection
$host = 'localhost';
$dbname = 'u506735146_satsdo';
$username = 'satSdoLiPa23';
$password = 'u506735146_sat';

// Initialize response array
$response = [
    'status' => 'error',
    'message' => 'Unknown error'
];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if total points already reached 20
    $check_sql = "SELECT SUM(points) AS total_points FROM tb_indicator_points WHERE indicator_id = 11 AND sdg_ID = 1";
    $stmt = $pdo->prepare($check_sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $current_points = $result['total_points'] ?? 0;
    
    if ($current_points < 20) {
        // Your existing SQL logic here
        $sql = "
            WITH total_low_income AS (
                SELECT COUNT(*) AS total FROM tb_stud_financial sf
                JOIN tb_students s ON sf.stud_ID = s.stud_ID
                WHERE sf.monthly_income = 'Less than Php 10,957' 
                AND sf.fund_type IN ('Private Funded', 'Government Funded', 'Both private and government', 'Individual benefactor (e.g. relatives, family friend)', 'Others')
            ),
            scholarship_counts AS (
                SELECT
                    SUM(CASE WHEN sf.fund_type = 'Private Funded' THEN 1 ELSE 0 END) AS private_funded,
                    SUM(CASE WHEN sf.fund_type = 'Government Funded' THEN 1 ELSE 0 END) AS government_funded,
                    SUM(CASE WHEN sf.fund_type = 'Both private and government' THEN 1 ELSE 0 END) AS both_scholarships,
                    SUM(CASE WHEN sf.fund_type IN ('Individual benefactor (e.g. relatives, family friend)', 'Others') THEN 1 ELSE 0 END) AS other_scholarships
                FROM tb_students s
                LEFT JOIN tb_stud_financial sf ON s.stud_ID = sf.stud_ID
                WHERE sf.stud_ID IS NOT NULL
            )
            INSERT INTO tb_indicator_points (indicator_id, sdg_ID, points, created_year)
            SELECT 11, 1, points, YEAR(CURRENT_DATE) FROM (
                SELECT CASE WHEN (private_funded / total * 100) >= 5 THEN 4 ELSE 0 END AS points FROM total_low_income, scholarship_counts UNION ALL
                SELECT CASE WHEN (government_funded / total * 100) >= 60 THEN 10 ELSE 0 END UNION ALL
                SELECT CASE WHEN (both_scholarships / total * 100) >= 5 THEN 4 ELSE 0 END UNION ALL
                SELECT CASE WHEN (other_scholarships / total * 100) >= 5 THEN 2 ELSE 0 END
            ) AS point_data
            WHERE (SELECT SUM(points) FROM tb_indicator_points WHERE indicator_id = 11 AND sdg_ID = 1 AND created_year = YEAR(CURRENT_DATE)) + points <= 20;
        ";
        
        // Execute the query
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        
        $response = [
            'status' => 'success', 
            'message' => 'Points processed', 
            'current_points' => $current_points
        ];
    } else {
        $response = [
            'status' => 'info', 
            'message' => 'Maximum points reached', 
            'current_points' => $current_points
        ];
    }
} catch (PDOException $e) {
    $response = [
        'status' => 'error', 
        'message' => $e->getMessage()
    ];
} finally {
    // Ensure JSON is always output
    echo json_encode($response);
}