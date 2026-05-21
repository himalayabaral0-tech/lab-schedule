<?php
// includes/config.php

// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
$host = '127.0.0.1';
$dbname = 'lab_schedule_system';
$username = 'root'; // XAMPP default
$password = ''; // XAMPP default

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Set timezone
date_default_timezone_set('Asia/Kathmandu');

// Create uploads directory if it doesn't exist
$upload_dir = __DIR__ . '/../uploads/profile_images/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// For debugging - remove in production
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load user data into session if logged in
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $conn->prepare("SELECT full_name, email, role_id, photo FROM user WHERE user_id = ? AND status = 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['profile_image'] = $user['photo']; // Store photo in profile_image session
        }
    } catch(PDOException $e) {
        error_log("Error loading session data: " . $e->getMessage());
    }
}
?>