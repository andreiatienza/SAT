<?php
session_start(); // Start the session
require_once '../server/conn.php';
require_once '../helpers/activity_logger.php';
require_once '../helpers/user_type_helper.php';

// Log logout activity before destroying session
try {
    if (isset($_SESSION['sr_code']) && isset($_SESSION['name']) && isset($_SESSION['campus'])) {
        // Determine user type based on campus using helper function
        $user_type_info = determineUserType($_SESSION['campus']);
        $user_type = $user_type_info['user_type'];
        $office_name = $user_type_info['office_name'];
        logLogout($_SESSION['sr_code'], $_SESSION['name'], $user_type, $_SESSION['campus'], $office_name, $conn);
    }
} catch (Exception $e) {
    error_log("Error logging logout activity: " . $e->getMessage());
}

// Unset all of the session variables
session_unset(); 

// If the session uses cookies, remove the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to the homepage
header("Location: ../../index.php");
exit; // Ensure no further code is executed
