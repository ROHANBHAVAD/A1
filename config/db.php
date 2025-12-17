<?php
session_start();

// Session timeout settings (30 minutes)
$session_timeout = 1800; // 30 minutes in seconds

// Check if session needs to be expired
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $session_timeout)) {
    // Last request was more than 30 minutes ago
    session_unset();     // Unset all session variables
    session_destroy();   // Destroy the session
    header("Location: index.php?error=timeout");
    exit();
}

// Update last activity time
$_SESSION['LAST_ACTIVITY'] = time();

// Database connection
$host = 'localhost';
$dbname = 'academic_portal';
$username = 'root';
$password = '';

// Create connection
$conn = mysqli_connect($host, $username, $password, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8mb4");
?>