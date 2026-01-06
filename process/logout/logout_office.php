<?php
session_start(); // Start the session
require_once '../server/conn.php';
require_once '../helpers/activity_logger.php';

// Log logout activity before destroying session
try {
    if (isset($_SESSION['sr_code']) && isset($_SESSION['name']) && isset($_SESSION['campus'])) {
        $user_type = 'Office'; // Office logout is always Office type
        $office_name = $_SESSION['office_role'] ?? 'Office'; // Use office role if available
        logLogout($_SESSION['sr_code'], $_SESSION['name'], $user_type, $_SESSION['campus'], $office_name, $conn);
    }
} catch (Exception $e) {
    error_log("Error logging logout activity: " . $e->getMessage());
}

// Unset all of the session variables
session_unset(); // You can use this instead of $_SESSION = []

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

// Redirect to the login page (or homepage)
header("Location: ../../index.php");
exit; // Ensure no further code is executed
