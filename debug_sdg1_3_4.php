<?php
header('Content-Type: application/json');
session_start();

// Simulate session data
$_SESSION['campus'] = 'CSD';
$_SESSION['office_role'] = 'Admin';

require_once 'process/server/conn.php';

try {
    // Test basic connection
    if (!$conn) {
        throw new Exception("Database connection failed");
    }
    
    // Test table existence
    $tableCheck = "SHOW TABLES LIKE 'tb_stud_employment'";
    $result = $conn->query($tableCheck);
    if ($result->num_rows === 0) {
        throw new Exception("Table tb_stud_employment does not exist");
    }
    
    // Test table structure
    $structureCheck = "DESCRIBE tb_stud_employment";
    $result = $conn->query($structureCheck);
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    // Test basic insert
    $testYear = '2024';
    $testCampus = 'CSD';
    
    $testQuery = "INSERT INTO tb_stud_employment (total_working_stud, low_income_working, percent_low_income_working, total_stud_assist, total_amount_stiped, low_stud_assist, percent_low_stud_assist, created_year, campus) VALUES (0, 0, 0, 0, 0, 0, 0, ?, ?)";
    $stmt = $conn->prepare($testQuery);
    if (!$stmt) {
        throw new Exception("Failed to prepare test query: " . $conn->error);
    }
    
    $stmt->bind_param("ss", $testYear, $testCampus);
    if (!$stmt->execute()) {
        throw new Exception("Failed to execute test query: " . $stmt->error);
    }
    
    // Clean up test data
    $deleteQuery = "DELETE FROM tb_stud_employment WHERE created_year = ? AND campus = ?";
    $stmtDelete = $conn->prepare($deleteQuery);
    $stmtDelete->bind_param("ss", $testYear, $testCampus);
    $stmtDelete->execute();
    
    echo json_encode([
        "success" => true,
        "message" => "Database test successful",
        "columns" => $columns
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage(),
        "file" => $e->getFile(),
        "line" => $e->getLine()
    ]);
} finally {
    if (isset($conn)) $conn->close();
}
?>
