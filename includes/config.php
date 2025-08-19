<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database Configuration
define('DB_HOST', '127.0.0.1'); // or 'localhost'
define('DB_USERNAME', 'root'); // your database username
define('DB_PASSWORD', ''); // your database password
define('DB_NAME', 'payroll_db'); // the database name

// Establish a database connection
$conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set character set to utf8mb4 for full Unicode support
$conn->set_charset("utf8mb4");

// Start the session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
