<?php
session_start();
require_once('../../process/server/conn.php');
require_once('../../process/helpers/activity_logger.php');
require_once('../../process/helpers/user_type_helper.php');

// Set proper content type for JSON response
header('Content-Type: application/json');

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check for both sr_code and campus in session
if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Debug logging
error_log("Delete indicators input: " . print_r($input, true));

if (isset($input['indicatorName'])) {
    $indicatorName = $input['indicatorName'];
    $officeName = $input['officeName'] ?? 'Unknown Office';
    $campus = $_SESSION['campus'];
    
    // Debug logging
    error_log("Indicator: $indicatorName, Office: $officeName, Campus: $campus");

    // Modified query to delete indicator for specific campus
    $deleteQuery = "DELETE si FROM tb_saved_indicators si 
                   INNER JOIN tb_saved_office so ON si.saved_officeID = so.saved_officeID 
                   WHERE si.saved_indicators = ? AND so.campus = ?";

    // Use the office name from the frontend request
    $target_office = $officeName;

    $stmt = $conn->prepare($deleteQuery);
    if ($stmt === false) {
        echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . htmlspecialchars($conn->error)]);
        exit();
    }

    $stmt->bind_param("ss", $indicatorName, $campus);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Log the deletion activity
            try {
                // Get user information from session
                $user_id = $_SESSION['sr_code'] ?? 'unknown';
                $user_name = $_SESSION['name'] ?? 'Unknown User';
                
                // Determine user type using helper function
                $user_type_info = determineUserType($campus);
                $user_type = $user_type_info['user_type'];
                $office_name = $user_type_info['office_name'];
                
                // Extract indicator code from the indicator name
                $indicator_code = '';
                if (preg_match('/^(\d+\.\d+\.\d+)/', $indicatorName, $matches)) {
                    $indicator_code = $matches[1];
                }
                
                // Create the description
                $description = "Deleted assignment of {$indicatorName} from {$target_office}";
                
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
            } catch (Exception $e) {
                error_log("Error logging deletion activity: " . $e->getMessage());
            }
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No matching indicator found for this campus']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Delete failed: ' . htmlspecialchars($stmt->error)]);
    }

    $stmt->close();
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}

$conn->close();