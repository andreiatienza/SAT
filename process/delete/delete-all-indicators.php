<?php
// Set up error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Define logs directory
$logsDir = __DIR__ . "/../logs";
$errorLogFile = $logsDir . "/error_log.txt";

// Create logs directory if it doesn't exist
if (!file_exists($logsDir)) {
    if (!mkdir($logsDir, 0755, true)) {
        die("Failed to create logs directory: $logsDir");
    }
}

// Enable error logging
ini_set("log_errors", true);
ini_set("error_log", $errorLogFile);

// Include database connection
require_once('../../process/server/conn.php');
require_once('../../process/helpers/activity_logger.php');
require_once('../../process/helpers/user_type_helper.php');

// Set content type to JSON
header('Content-Type: application/json');

// Initialize response array
$response = ['success' => false, 'error' => 'Unknown error occurred'];

try {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check for campus in session
    if (!isset($_SESSION['campus'])) {
        throw new Exception('Unauthorized: No campus specified');
    }

    // Get JSON data from the request
    $jsonData = file_get_contents('php://input');
    $data = json_decode($jsonData, true);

    // Check if office name is provided
    if (!isset($data['officeName']) || empty($data['officeName'])) {
        throw new Exception('Office name is required');
    }

    $officeName = $data['officeName'];
    $campus = $_SESSION['campus'];
    
    // Start transaction
    $conn->begin_transaction();

    // Modified query to get saved_officeID for this office AND campus
    $query = "SELECT saved_officeID FROM tb_saved_office 
              WHERE saved_offices = ? AND campus = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $officeName, $campus);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $savedOfficeIds = [];
    while ($row = $result->fetch_assoc()) {
        $savedOfficeIds[] = $row['saved_officeID'];
    }
    
    if (empty($savedOfficeIds)) {
        throw new Exception('No indicators found for this office in your campus');
    }
    
    // Get indicators before deletion for logging
    $indicators_to_log = [];
    foreach ($savedOfficeIds as $savedOfficeId) {
        $indicator_query = "SELECT saved_indicators FROM tb_saved_indicators WHERE saved_officeID = ?";
        $indicator_stmt = $conn->prepare($indicator_query);
        $indicator_stmt->bind_param("i", $savedOfficeId);
        $indicator_stmt->execute();
        $indicator_result = $indicator_stmt->get_result();
        while ($indicator_row = $indicator_result->fetch_assoc()) {
            $indicators_to_log[] = $indicator_row['saved_indicators'];
        }
        $indicator_stmt->close();
    }
    
    // Delete all indicators associated with this office
    $deletedCount = 0;
    foreach ($savedOfficeIds as $savedOfficeId) {
        // Delete from tb_saved_indicators
        $deleteQuery = "DELETE FROM tb_saved_indicators WHERE saved_officeID = ?";
        $deleteStmt = $conn->prepare($deleteQuery);
        $deleteStmt->bind_param("i", $savedOfficeId);
        $deleteStmt->execute();
        $deletedCount += $deleteStmt->affected_rows;
    }
    
    // Commit the transaction
    $conn->commit();
    
    // Log the deletion activity
    try {
        // Get user information from session
        $user_id = $_SESSION['sr_code'] ?? 'unknown';
        $user_name = $_SESSION['name'] ?? 'Unknown User';
        
        // Determine user type using helper function
        $user_type_info = determineUserType($campus);
        $user_type = $user_type_info['user_type'];
        $office_name = $user_type_info['office_name'];
        
        // Log each deleted indicator
        foreach ($indicators_to_log as $indicator) {
            // Extract indicator code from the indicator name
            $indicator_code = '';
            if (preg_match('/^(\d+\.\d+\.\d+)/', $indicator, $matches)) {
                $indicator_code = $matches[1];
            }
            
            // Create the description
            $description = "Deleted assignment of {$indicator} from {$officeName}";
            
            // Log the deletion activity
            logActivity(
                $user_id,
                $user_name,
                $user_type,
                $campus,
                $office_name,
                'delete_assignment',
                $description,
                null,
                $indicator_code,
                $conn
            );
        }
    } catch (Exception $e) {
        error_log("Error logging deletion activity: " . $e->getMessage());
    }
    
    // Return success response
    $response = [
        'success' => true, 
        'message' => "Successfully deleted $deletedCount indicators for $campus campus",
        'office' => $officeName,
        'campus' => $campus
    ];
    
} catch (Exception $e) {
    // Roll back the transaction in case of error
    if ($conn->ping()) {
        $conn->rollback();
    }
    
    // Set error message
    $response = [
        'success' => false,
        'error' => $e->getMessage()
    ];
    
    // Log error
    error_log("Error deleting indicators: " . $e->getMessage());
} finally {
    // Close connection
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($deleteStmt)) {
        $deleteStmt->close();
    }
}

// Return JSON response
echo json_encode($response);
exit;