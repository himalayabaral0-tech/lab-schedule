<?php
// logout.php in root folder

// Check if session needs to be started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Store last login time before destroying session
if (isset($_SESSION['user_id'])) {
    require_once 'includes/config.php';
    try {
        $stmt = $conn->prepare("UPDATE user SET last_login = NOW() WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch(PDOException $e) {
        // Ignore errors during logout
    }
}

// Destroy all session data
$_SESSION = array();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page with logout message
header('Location: index.php?logout=success');
exit();
?>