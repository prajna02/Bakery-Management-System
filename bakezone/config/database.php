<?php
// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Default XAMPP username
define('DB_PASS', '');          // Default XAMPP password (empty)
define('DB_NAME', 'bakezone');  // Your database name

/**
 * Singleton database connection
 */
function getDBConnection() {
    static $conn = null;
    
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            die("Database connection failed: " . $conn->connect_error);
        }
        
        // Set charset to utf8mb4 for full Unicode support
        $conn->set_charset("utf8mb4");
    }
    
    return $conn;
}