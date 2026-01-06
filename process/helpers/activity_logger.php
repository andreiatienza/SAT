<?php
/**
 * Activity Logger Helper Functions
 * 
 * This file contains functions to log user activities in the activity_logs table.
 * It provides a centralized way to track all user actions across the system.
 */

/**
 * Log a user activity
 * 
 * @param string $user_id User ID (SR Code)
 * @param string $user_name User's full name
 * @param string $user_type User type (CSD, SDO, Office)
 * @param string $campus Campus name
 * @param string $office_name Office name (optional)
 * @param string $activity_type Activity type
 * @param string $activity_description Activity description
 * @param string $sdg_number SDG number (optional)
 * @param string $indicator_code Indicator code (optional)
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logActivity($user_id, $user_name, $user_type, $campus, $office_name, $activity_type, $activity_description, $sdg_number = null, $indicator_code = null, $conn = null) {
    // If no connection provided, get the global connection
    if ($conn === null) {
        require_once __DIR__ . '/../server/conn.php';
        global $conn;
        if (!isset($conn)) {
            error_log("Database connection not available for activity logging");
            return false;
        }
    }
    
    // Get IP address
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Get user agent
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    try {
        // Check if table exists, if not create it
        $check_table = "SHOW TABLES LIKE 'activity_logs'";
        $table_result = $conn->query($check_table);
        if ($table_result->num_rows == 0) {
            // Table doesn't exist, create it
            $create_table_sql = "
            CREATE TABLE IF NOT EXISTS activity_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id VARCHAR(50) NOT NULL,
                user_name VARCHAR(100) NOT NULL,
                user_type ENUM('CSD', 'SDO', 'Office') NOT NULL,
                campus VARCHAR(100) NOT NULL,
                office_name VARCHAR(100) NULL,
                activity_type ENUM('login', 'logout', 'lock_data', 'unlock_data', 'add_sdo', 'delete_sdo', 'update_sdo', 'assign_indicator', 'delete_assignment', 'add_office', 'delete_office', 'update_office', 'answer_sdg') NOT NULL,
                activity_description TEXT NOT NULL,
                sdg_number VARCHAR(10) NULL,
                indicator_code VARCHAR(20) NULL,
                ip_address VARCHAR(45) NOT NULL,
                user_agent TEXT,
                timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id),
                INDEX idx_campus (campus),
                INDEX idx_activity_type (activity_type),
                INDEX idx_timestamp (timestamp)
            )";
            $conn->query($create_table_sql);
        }
        
        $sql = "INSERT INTO activity_logs (user_id, user_name, user_type, campus, office_name, activity_type, activity_description, sdg_number, indicator_code, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Failed to prepare activity log statement: " . $conn->error);
            return false;
        }
        
        $stmt->bind_param("sssssssssss", 
            $user_id, 
            $user_name, 
            $user_type, 
            $campus, 
            $office_name, 
            $activity_type, 
            $activity_description, 
            $sdg_number, 
            $indicator_code, 
            $ip_address, 
            $user_agent
        );
        
        $result = $stmt->execute();
        if (!$result) {
            error_log("Failed to execute activity log statement: " . $stmt->error);
            return false;
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error logging activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Log login activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logLogin($user_id, $user_name, $user_type, $campus, $office_name = null, $conn = null) {
    $description = "User logged in successfully";
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'login', $description, null, null, $conn);
}

/**
 * Log logout activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logLogout($user_id, $user_name, $user_type, $campus, $office_name = null, $conn = null) {
    $description = "User logged out";
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'logout', $description, null, null, $conn);
}

/**
 * Log lock data activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param string $indicator_code Indicator code
 * @param string $target_campus Target campus
 * @param string $year Year
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logLockData($user_id, $user_name, $user_type, $campus, $office_name, $indicator_code, $target_campus, $year, $conn = null) {
    $description = "Locked indicator {$indicator_code} for {$target_campus} - {$year}";
    $sdg_number = explode('.', $indicator_code)[0];
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'lock_data', $description, $sdg_number, $indicator_code, $conn);
}

/**
 * Log unlock data activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param string $indicator_code Indicator code
 * @param string $target_campus Target campus
 * @param string $year Year
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logUnlockData($user_id, $user_name, $user_type, $campus, $office_name, $indicator_code, $target_campus, $year, $conn = null) {
    $description = "Unlocked indicator {$indicator_code} for {$target_campus} - {$year}";
    $sdg_number = explode('.', $indicator_code)[0];
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'unlock_data', $description, $sdg_number, $indicator_code, $conn);
}

/**
 * Log SDO account management activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param string $action Action (add_sdo, delete_sdo, update_sdo)
 * @param string $target_sdo Target SDO name
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logSDOActivity($user_id, $user_name, $user_type, $campus, $office_name, $action, $target_sdo, $conn = null) {
    $action_text = str_replace('_', ' ', $action);
    $description = ucfirst($action_text) . " SDO account: {$target_sdo}";
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, $action, $description, null, null, $conn);
}

/**
 * Log indicator assignment activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param string $action Action (assign_indicator, delete_assignment)
 * @param string $indicator_code Indicator code
 * @param string $target_office Target office
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logIndicatorAssignment($user_id, $user_name, $user_type, $campus, $office_name, $action, $indicator_code, $target_office, $conn = null) {
    $action_text = str_replace('_', ' ', $action);
    $description = ucfirst($action_text) . " indicator {$indicator_code} to {$target_office}";
    $sdg_number = explode('.', $indicator_code)[0];
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, $action, $description, $sdg_number, $indicator_code, $conn);
}

/**
 * Log office account management activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param string $action Action (add_office, delete_office, update_office)
 * @param string $target_office Target office name
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logOfficeActivity($user_id, $user_name, $user_type, $campus, $office_name, $action, $target_office, $conn = null) {
    $action_text = str_replace('_', ' ', $action);
    $description = ucfirst($action_text) . " office account: {$target_office}";
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, $action, $description, null, null, $conn);
}

/**
 * Log SDG answer activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param string $indicator_code Indicator code
 * @param string $action Action performed (submitted, updated)
 * @param string $year Year for the activity
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logSDGAnswer($user_id, $user_name, $user_type, $campus, $office_name, $indicator_code, $action, $year, $conn = null) {
    $description = ucfirst($action) . " data for indicator {$indicator_code} for year {$year}";
    $sdg_number = explode('.', $indicator_code)[0];
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, 'answer_sdg', $description, $sdg_number, $indicator_code, $conn);
}

/**
 * Log SDG-level lock/unlock activity
 * 
 * @param string $user_id User ID
 * @param string $user_name User name
 * @param string $user_type User type
 * @param string $campus Campus
 * @param string $office_name Office name (optional)
 * @param string $sdg_number SDG number
 * @param string $action Action (lock/unlock)
 * @param string $target_campus Target campus
 * @param string $year Year
 * @param mysqli $conn Database connection
 * @return bool Success status
 */
function logSDGLockActivity($user_id, $user_name, $user_type, $campus, $office_name, $sdg_number, $action, $target_campus, $year, $conn = null) {
    $action_text = ucfirst($action);
    $description = "{$action_text} SDG{$sdg_number} Year - {$year}";
    return logActivity($user_id, $user_name, $user_type, $campus, $office_name, $action . '_data', $description, $sdg_number, null, $conn);
}

/**
 * Get user type based on campus
 * 
 * @param string $campus Campus name
 * @return string User type (CSD, SDO, Office)
 */
function getUserTypeFromCampus($campus) {
    if ($campus === 'CSD') {
        return 'CSD';
    } elseif (in_array($campus, ['ALANGILAN', 'PABLO BORBON', 'LIPA', 'JPLPC-MALVAR', 'ARASOF-NASUGBU'])) {
        return 'SDO';
    } else {
        return 'Office';
    }
}

/**
 * Get office name based on campus and user type
 * 
 * @param string $campus Campus name
 * @param string $user_type User type
 * @return string|null Office name
 */
function getOfficeName($campus, $user_type) {
    if ($user_type === 'CSD') {
        return null;
    } elseif ($user_type === 'SDO') {
        return $campus;
    } else {
        return $campus;
    }
}
?>
