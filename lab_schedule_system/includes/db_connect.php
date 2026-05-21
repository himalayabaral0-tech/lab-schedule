<?php
$host     = "localhost";
$username = "root";
$password = ""; // XAMPP default
$database = "lab_schedule_system";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");
?>
