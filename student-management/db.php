<?php
/**
 * db.php
 * Reusable database connection and common helpers using Procedural PHP & MySQLi.
 */

// Start session so we can store temporary success/error flash messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Turn off automatic MySQLi exceptions (PHP 8.1+) so procedural error checks work cleanly
mysqli_report(MYSQLI_REPORT_OFF);

// Default XAMPP MySQL database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'student_management';

// Create procedural MySQLi connection
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Stop execution and display a clear message if connection fails
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

// Set UTF-8 character encoding for proper text handling
mysqli_set_charset($conn, 'utf8mb4');

/**
 * Safely escape text before outputting it in HTML to prevent XSS attacks.
 *
 * @param string $value
 * @return string
 */
function escape_html($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
