<?php
require_once '../server/conn.php';

try {
    // Use the existing mysqli connection from conn.php
    $conn = require_once '../server/conn.php';
    
    // Check if year parameter is provided
    $year = isset($_GET['year']) ? $_GET['year'] : null;
    
    // Base query to get distinct years from relevant tables
    $query = "
        SELECT DISTINCT created_year FROM tb_indicator_points WHERE sdg_ID BETWEEN 1 AND 17
        UNION
        SELECT DISTINCT created_year FROM tb_research_content WHERE sdg_ID BETWEEN 1 AND 17
        UNION
        SELECT DISTINCT created_year FROM tb_stud_financial
        UNION
        SELECT DISTINCT created_year FROM tb_vouchers_study_expenses
        UNION
        SELECT DISTINCT created_year FROM tb_admission_target_stud
        UNION
        SELECT DISTINCT created_year FROM tb_low_income_student_support
        UNION
        SELECT DISTINCT created_year FROM tb_student_employment
        UNION
        SELECT DISTINCT created_year FROM tb_stud_personal
        UNION
        SELECT DISTINCT created_year FROM tb_local_startup_financial
        UNION
        SELECT DISTINCT created_year FROM tb_ppa_contents
        UNION
        SELECT DISTINCT created_year FROM tb_participation_policy
        ORDER BY created_year DESC";

    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }
    
    // Fetch all unique years
    $years = [];
    while ($row = $result->fetch_assoc()) {
        $years[] = $row['created_year'];
    }
    
    // Return data as JSON
    header('Content-Type: application/json');
    echo json_encode($years);
    
} catch (Exception $e) {
    // Return error message
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}